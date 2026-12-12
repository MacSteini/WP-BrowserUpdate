<?php

// Run seed and verify in separate processes against the same disposable database.
if (PHP_SAPI !== 'cli' || !isset($argv) || count($argv) !== 3 || !in_array($argv[2], array('seed', 'verify'), true)) exit(1);
require __DIR__.'/bootstrap.php';
$seed = $argv[2] === 'seed';
$source = $seed ? 'tags/6.0.4' : 'trunk';
require dirname(__DIR__).'/wp-browser-update/'.$source.'/WP-BrowserUpdate.php';
wpbu_register_settings();

function expect_upgrade($condition, $message)
{
    if (!$condition) throw new RuntimeException($message);
}

if ($seed) {
    $options = wpbu_default_options();
    $options['required']['s'] = '17.4.1';
    $options['behaviour']['reminder'] = '36';
    $options['text']['overrides_json'] = '{"text_de":{"msg":"Aktualisieren"}}';
    expect_upgrade(update_option(WPBU_OPTIONS_NAME, $options), 'Could not save 6.0.4 settings');
    expect_upgrade(add_option('wpbu_test_before_upgrade', get_option(WPBU_OPTIONS_NAME)), 'Use a fresh upgrade database');
    wpbu_test_passed('Upgrade (seed 6.0.4)');
    exit(0);
}

$before = get_option('wpbu_test_before_upgrade');
expect_upgrade(is_array($before), 'Run seed before verify');
expect_upgrade(wpbu_get_options() === $before && get_option(WPBU_OPTIONS_NAME) === $before, 'Upgrade changed stored options');
$input = $before;
$input['required']['s'] = '17-18';
$input['required']['c'] = '152';
$input['behaviour']['reminder'] = '3.5';
$input['behaviour']['reminderClosed'] = '72';
$input['text']['overrides_json'] = '{';
update_option(WPBU_OPTIONS_NAME, $input);
$expected = $before;
$expected['required']['c'] = '152';
$expected['behaviour']['reminderClosed'] = '72';
expect_upgrade(get_option(WPBU_OPTIONS_NAME) === $expected, 'Mixed save changed unexpected fields');
$errors = array_column(get_settings_errors(WPBU_OPTIONS_NAME), 'code');
sort($errors);
expect_upgrade($errors === array('wpbu_behaviour_reminder', 'wpbu_required_s', 'wpbu_text_overrides'), 'Wrong validation notices');
$config = wpbu_get_buoop_config();
expect_upgrade($config['required']['s'] === '17.4.1' && $config['required']['c'] === 152, 'Wrong visitor thresholds');
expect_upgrade($config['reminder'] === 36 && $config['reminderClosed'] === 72, 'Wrong visitor reminders');
expect_upgrade($config['text_de']['msg'] === 'Aktualisieren', 'Visitor text changed');
wpbu_test_passed('Upgrade (verify trunk)');
