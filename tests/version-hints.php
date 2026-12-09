<?php

// Run in an isolated checkout with a disposable WordPress installation.
// Define WPBU_DISPOSABLE_TEST_SITE as true in that installation's wp-config.php.
// Run save first, then dom or no-dom in a fresh process against the same database.
// php tests/version-hints.php /path/to/wordpress {save|no-dom|dom}
if (PHP_SAPI !== 'cli' || !isset($argv) || count($argv) !== 3 || !in_array($argv[2], array('save', 'no-dom', 'dom'), true)) {
    exit(1);
}

$_SERVER['HTTP_HOST'] = 'localhost';
require $argv[1].'/wp-load.php';
if (!defined('WPBU_DISPOSABLE_TEST_SITE') || WPBU_DISPOSABLE_TEST_SITE !== true) {
    throw new RuntimeException('A disposable WordPress installation is required.');
}

require_once $argv[1].'/wp-admin/includes/admin.php';
require_once dirname(__DIR__).'/wp-browser-update/trunk/WP-BrowserUpdate.php';
wp_set_current_user(1);
wpbu_register_settings();

function expect_hint_result($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

if ($argv[2] === 'save') {
    $settings = wpbu_get_options();
    $settings['required']['s'] = '17.4.1';
    update_option(WPBU_OPTIONS_NAME, $settings);
    expect_hint_result(get_option(WPBU_OPTIONS_NAME)['required']['s'] === '17.4.1', 'Threshold save failed');
    exit(0);
}

$has_dom = extension_loaded('dom');
expect_hint_result($has_dom === ($argv[2] === 'dom'), 'Unexpected PHP DOM configuration');
$browser = wpbu_browser_configs()['s'];
$url = $browser['url'];
$xpath = $browser['xpath'];
$regex = $browser['regex'];
$key = 'wpbu_'.md5($url.$xpath.$regex);
$requests = 0;
$response = array('response' => array('code' => 200), 'body' => '<a>Safari 19.2</a>');
add_filter('pre_http_request', function () use (&$requests, &$response) {
    ++$requests;
    return $response;
});

foreach (wpbu_browser_configs() as $config) {
    if (isset($config['xpath'])) {
        delete_transient('wpbu_'.md5($config['url'].$config['xpath'].($config['regex'] ?? '/\d+(\.\d+)+/')));
    }
}

// The WordPress admin bootstrap normally sets the current plugin page before rendering.
$GLOBALS['plugin_page'] = 'wp-browserupdate';
ob_start();
wpbu_administration();
$page = ob_get_clean();
$hint_label = esc_html__('– Current version:', 'wp-browser-update');
expect_hint_result(strpos($page, 'id="wpbu_required_s" value="17.4.1"') !== false, 'Saved threshold missing on reload');
expect_hint_result(strpos($page, 'type="submit"') !== false, 'Settings form did not finish rendering');
if (!$has_dom) {
    expect_hint_result($requests === 0 && strpos($page, $hint_label) === false, 'DOM-less lookup fetched or displayed a hint');
} else {
    expect_hint_result(strpos($page, $hint_label.' 19.2') !== false, 'Parsed hint missing');
    $before = $requests;
    expect_hint_result(wpbu_getversion_cached($url, $xpath, $regex) === '19.2' && $requests === $before, 'Cache was bypassed');
    foreach (array(new WP_Error('offline'), array('response' => array('code' => 503), 'body' => '<a>Safari 99.1</a>')) as $response) {
        delete_transient($key);
        expect_hint_result(wpbu_getversion_cached($url, $xpath, $regex) === '', 'HTTP failure produced a hint');
    }
    foreach (array('', '<bad <', '<p>Safari 99.1</p>', '<a>Safari unknown</a>') as $body) {
        $response = array('response' => array('code' => 200), 'body' => $body);
        delete_transient($key);
        expect_hint_result(wpbu_getversion_cached($url, $xpath, $regex) === '', 'Unusable markup produced a hint');
    }
    $response['body'] = '<bad <';
    foreach (array(false, true) as $error_mode) {
        libxml_use_internal_errors($error_mode);
        wpbu_getversion($url, $xpath, $regex);
        expect_hint_result(libxml_use_internal_errors() === $error_mode, 'Lookup changed libxml error handling');
    }
    $before = $requests;
    expect_hint_result(wpbu_getversion('https://example.test/', $xpath, $regex) === '' && $requests === $before, 'Unexpected HTTP host');
}

$before = $requests;
foreach (array('19.2' => '19.2', 'Version number not found.' => '', 'Stable release not found.' => '') as $cached => $expected) {
    set_transient($key, $cached, HOUR_IN_SECONDS);
    expect_hint_result(wpbu_getversion_cached($url, $xpath, $regex) === $expected && $requests === $before, 'Invalid cached result');
}
echo 'Version hints passed on PHP '.PHP_VERSION.' ('.$argv[2].").\n";
