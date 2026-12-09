<?php

// php tests/settings-validation.php /path/to/disposable/wordpress
if (PHP_SAPI !== 'cli' || !isset($argv) || count($argv) !== 2) exit(1);
$_SERVER['HTTP_HOST'] = 'localhost';
require $argv[1].'/wp-load.php';
if (!defined('WPBU_DISPOSABLE_TEST_SITE') || WPBU_DISPOSABLE_TEST_SITE !== true) {
    throw new RuntimeException('A disposable WordPress installation is required.');
}
require_once $argv[1].'/wp-admin/includes/admin.php';
require_once dirname(__DIR__).'/wp-browser-update/trunk/WP-BrowserUpdate.php';

function expect_setting($expected, $actual, $message)
{
    if ($expected !== $actual) {
        throw new RuntimeException($message.' (expected '.var_export($expected, true).', got '.var_export($actual, true).')');
    }
}

function save_settings($input, $expected_errors)
{
    $GLOBALS['wp_settings_errors'] = array();
    update_option(WPBU_OPTIONS_NAME, $input);
    $codes = array_column(get_settings_errors(WPBU_OPTIONS_NAME), 'code');
    sort($codes);
    sort($expected_errors);
    expect_setting($expected_errors, $codes, 'Unexpected settings notices');
    return get_option(WPBU_OPTIONS_NAME);
}

// Seed the exact old storage shape before registering the Settings API callback.
delete_option(WPBU_OPTIONS_NAME);
$legacy = wpbu_default_options();
$padded = array_fill_keys(wpbu_text_fields(), '');
$padded['msg'] = 'Keep this message';
$legacy['text']['overrides_json'] = wp_json_encode(array('text_de' => $padded));
update_option(WPBU_OPTIONS_NAME, $legacy);
wpbu_register_settings();
$json_error = 'wpbu_text_overrides';
$hours_errors = array('wpbu_behaviour_reminder', 'wpbu_behaviour_reminderClosed');
expect_setting(array('msg' => 'Keep this message'), wpbu_get_buoop_config()['text_de'], 'Legacy padding became explicit empty fields');
expect_setting(array(), get_settings_errors(WPBU_OPTIONS_NAME), 'Reading legacy data produced a notice');
$saved = save_settings(array('text' => array('overrides_json' => 'broken', 'overrides_format' => 2)), array($json_error));
expect_setting(array('text_de' => array('msg' => 'Keep this message')), json_decode($saved['text']['overrides_json'], true), 'Fallback used submitted format to interpret legacy padding');

delete_option(WPBU_OPTIONS_NAME);
delete_option('wp_browserupdate_js');
$invalid = array('behaviour' => array('reminder' => '12abc', 'reminderClosed' => '7.5'), 'text' => array('overrides_json' => '['));
$saved = save_settings($invalid, array_merge($hours_errors, array($json_error)));
expect_setting('12', $saved['behaviour']['reminder'], 'First insert lost the default reminder interval');
expect_setting('168', $saved['behaviour']['reminderClosed'], 'First insert lost the default close interval');
expect_setting('', $saved['text']['overrides_json'], 'First insert stored invalid JSON');

$partial = array('msg' => 'Path C:\\Example', 'bignore' => '');
$overrides = array('text_de' => $partial, 'text_for_i_in_en' => 'Update {brow_name}', 'text_for_silk' => 'Silk', 'text_for_x' => 'Other');
$json = wp_json_encode($overrides);
$valid = array('behaviour' => array('reminder' => '48', 'reminderClosed' => 72), 'text' => array('overrides_json' => $json, 'overrides_format' => 2));
$saved = save_settings($valid, array());
$previous_json = $saved['text']['overrides_json'];
expect_setting($overrides, json_decode($previous_json, true), 'Valid templates, backslashes or explicit empty text changed');

// Global text has its own settings fields. A bare "text" key makes the whole JSON submission invalid.
foreach (array('{"text":"Update now"}', '{"text":"Update now","text_de":{"msg":"Changed"}}') as $global_text) {
    $saved = save_settings(array('text' => array('overrides_json' => $global_text)), array($json_error));
    expect_setting($previous_json, $saved['text']['overrides_json'], 'Global key replaced the saved language overrides');
    expect_setting($partial, wpbu_get_buoop_config()['text_de'], 'Rejected JSON changed the visitor text');
}

$invalid['required'] = array('s' => '120-130', 'e' => '121');
$saved = save_settings($invalid, array_merge($hours_errors, array($json_error, 'wpbu_required_s')));
expect_setting($previous_json, $saved['text']['overrides_json'], 'Invalid JSON replaced previous overrides');
expect_setting('48', $saved['behaviour']['reminder'], 'Malformed reminder interval replaced previous value');
expect_setting('72', $saved['behaviour']['reminderClosed'], 'Fractional close interval replaced previous value');
$config = wpbu_get_buoop_config();
expect_setting(121, $config['required']['e'], 'Valid neighbouring change was lost');
expect_setting(48, $config['reminder'], 'Wrong visitor reminder interval');
expect_setting(72, $config['reminderClosed'], 'Wrong visitor close interval');
expect_setting($partial, $config['text_de'], 'Wrong visitor text');

foreach (array('', -1, '10000', '7.5', '1e2', '12abc', true, null, array('12')) as $bad_hours) {
    $saved = save_settings(array('behaviour' => array('reminder' => $bad_hours, 'reminderClosed' => $bad_hours)), $hours_errors);
    expect_setting('48', $saved['behaviour']['reminder'], 'Invalid reminder interval accepted');
    expect_setting('72', $saved['behaviour']['reminderClosed'], 'Invalid close interval accepted');
    expect_setting($previous_json, $saved['text']['overrides_json'], 'Omitted overrides were cleared');
}
foreach (array('0', '9999') as $boundary) {
    $saved = save_settings(array('behaviour' => array('reminder' => $boundary, 'reminderClosed' => $boundary)), array());
    expect_setting($boundary, $saved['behaviour']['reminder'], 'Valid reminder boundary rejected');
    expect_setting($boundary, $saved['behaviour']['reminderClosed'], 'Valid close boundary rejected');
}

$unknown = 'unexpected<&>';
$bad_key = wp_json_encode(array('text_de' => 'Changed', $unknown => 'Another'));
foreach (array('{', '[]', 'null', '"text"', false, array(), '{"text_for_typo":"Update"}', '{"text_de":false}', '{"text_de":[]}', '{"text_de":{"msg":5}}', '{"text_de":{"msg":"Changed","typo":"Bad"}}', $bad_key) as $bad_json) {
    $saved = save_settings(array('text' => array('overrides_json' => $bad_json)), array($json_error));
    expect_setting($previous_json, $saved['text']['overrides_json'], 'Invalid part of JSON replaced previous text');
    expect_setting('9999', $saved['behaviour']['reminder'], 'Omitted reminder changed');
    expect_setting('9999', $saved['behaviour']['reminderClosed'], 'Omitted close interval changed');
}
ob_start();
settings_errors(WPBU_OPTIONS_NAME);
$notice = ob_get_clean();
expect_setting(true, strpos($notice, esc_html($unknown)) !== false, 'Notice did not name the escaped unknown key');
expect_setting(false, strpos($notice, $unknown) !== false, 'Raw unknown key appeared in notice');
foreach (array('', '{}') as $clear) {
    save_settings($valid, array());
    $saved = save_settings(array('text' => array('overrides_json' => $clear)), array());
    expect_setting('', $saved['text']['overrides_json'], 'Deliberate clear failed');
    expect_setting(false, array_key_exists('text_de', wpbu_get_buoop_config()), 'Cleared visitor override remained');
}

delete_option(WPBU_OPTIONS_NAME);
update_option('wp_browserupdate_js', '36 true true top true true true true');
expect_setting(36, wpbu_get_buoop_config()['reminder'], 'Legacy interval lost in migration');
expect_setting(array(), get_settings_errors(WPBU_OPTIONS_NAME), 'Migration produced a notice');
echo 'Settings validation passed on PHP '.PHP_VERSION.".\n";
