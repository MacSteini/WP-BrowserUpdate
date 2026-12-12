<?php

// WordPress can terminate the process before the assertions, even with exit code 0.
if (PHP_SAPI !== 'cli' || !isset($argv[1])) exit(1);
register_shutdown_function(function () {
    if (!defined('WPBU_TEST_COMPLETE')) {
        fwrite(STDERR, "Test ended before the final assertion.\n");
        exit(1);
    }
});

function wpbu_test_passed($name)
{
    define('WPBU_TEST_COMPLETE', true);
    echo $name.' passed on PHP '.PHP_VERSION.".\n";
}

$_SERVER['HTTP_HOST'] = 'localhost';
require $argv[1].'/wp-load.php';
if (!defined('WPBU_DISPOSABLE_TEST_SITE') || WPBU_DISPOSABLE_TEST_SITE !== true) {
    throw new RuntimeException('A disposable WordPress installation is required.');
}
require_once $argv[1].'/wp-admin/includes/admin.php';
if (function_exists('wpbu_get_options')) {
    throw new RuntimeException('Leave WP BrowserUpdate inactive on the test site.');
}
