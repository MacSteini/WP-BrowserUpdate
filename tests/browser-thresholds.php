<?php

// php tests/browser-thresholds.php /path/to/disposable/wordpress
if (PHP_SAPI !== 'cli' || !isset($argv) || count($argv) !== 2) exit(1);
$_SERVER['HTTP_HOST'] = 'localhost';
require $argv[1].'/wp-load.php';
if (!defined('WPBU_DISPOSABLE_TEST_SITE') || WPBU_DISPOSABLE_TEST_SITE !== true) {
    throw new RuntimeException('A disposable WordPress installation is required.');
}
require_once $argv[1].'/wp-admin/includes/admin.php';
require_once dirname(__DIR__).'/wp-browser-update/trunk/WP-BrowserUpdate.php';
wpbu_register_settings();

function expect_threshold($expected, $actual, $message)
{
    if ($expected !== $actual) throw new RuntimeException($message);
}

function threshold_errors()
{
    return array_column(get_settings_errors(WPBU_OPTIONS_NAME), 'code');
}

delete_option(WPBU_OPTIONS_NAME);
update_option('wp_browserupdate_browsers', '120 -2 0 17.4.1 119 0');
$input = wpbu_default_options();
$input['required']['s'] = '120-130';
$input['required']['c'] = '120,130';
$input['required']['f'] = '120 130';
$input['required']['ios'] = 'bad';
$input['required']['e'] = '121';
update_option(WPBU_OPTIONS_NAME, $input);
$saved = get_option(WPBU_OPTIONS_NAME);
foreach (array('s' => '17.4.1', 'c' => '119', 'f' => '-2', 'e' => '121', 'ios' => '0') as $key => $version) {
    expect_threshold($version, $saved['required'][$key], 'First save or legacy fallback failed for '.$key);
}
$codes = threshold_errors();
sort($codes);
expect_threshold(array('wpbu_required_c', 'wpbu_required_f', 'wpbu_required_ios', 'wpbu_required_s'), $codes, 'Expected one error per invalid field on first insert');

ob_start();
settings_errors(WPBU_OPTIONS_NAME);
$notice = ob_get_clean();
foreach (array('Apple Safari', '17.4.1', 'Google Chrome', 'Mozilla Firefox') as $label) {
    expect_threshold(true, strpos($notice, $label) !== false, 'Settings notice missing '.$label);
}

foreach (array('120-130', '120,130', '120 130', '12a3', '12\\3', '1..2', '-2.5', array('120'), true, null) as $invalid) {
    $GLOBALS['wp_settings_errors'] = array();
    $input['required'] = array('s' => $invalid, 'e' => '130');
    update_option(WPBU_OPTIONS_NAME, $input);
    $required = get_option(WPBU_OPTIONS_NAME)['required'];
    expect_threshold('17.4.1', $required['s'], 'Malformed input replaced the saved threshold');
    expect_threshold('130', $required['e'], 'Valid sibling change was lost');
    expect_threshold('119', $required['c'], 'Omitted browser lost its threshold');
    expect_threshold(array('wpbu_required_s'), threshold_errors(), 'Expected a single field error');
}
foreach (array('120', null) as $invalid_group) {
    $GLOBALS['wp_settings_errors'] = array();
    $input['required'] = $invalid_group;
    update_option(WPBU_OPTIONS_NAME, $input);
    expect_threshold($required, get_option(WPBU_OPTIONS_NAME)['required'], 'Malformed group overwrote thresholds');
    expect_threshold(array('wpbu_required'), threshold_errors(), 'Missing group error');
}

$GLOBALS['wp_settings_errors'] = array();
foreach (array(array('0', '0', 0), array('', '0', 0), array(120, '120', 120), array('-2', '-2', -2), array('17.04.1', '17.04.1', '17.04.1')) as $case) {
    $input['required'] = array('s' => $case[0]);
    update_option(WPBU_OPTIONS_NAME, $input);
    expect_threshold($case[1], get_option(WPBU_OPTIONS_NAME)['required']['s'], 'Valid threshold changed');
    expect_threshold($case[2], wpbu_get_buoop_config()['required']['s'], 'Visitor threshold changed');
}
delete_option(WPBU_OPTIONS_NAME);
update_option('wp_browserupdate_browsers', '120 -2 0 17.4.1 invalid 0');
$required = wpbu_get_options()['required'];
expect_threshold('0', $required['c'], 'Invalid legacy threshold must use automatic detection');
expect_threshold('17.4.1', $required['s'], 'Valid legacy threshold changed');
expect_threshold(array(), threshold_errors(), 'Read, migration or valid save emitted a settings error');
echo 'Browser thresholds passed on PHP '.PHP_VERSION.".\n";
