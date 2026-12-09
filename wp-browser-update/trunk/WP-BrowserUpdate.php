<?php
/*
Plugin Name: WP BrowserUpdate
Plugin URI: https://wpbu.steinbrecher.co/
Description: This plugin notifies website visitors to update their outdated browser in a non-intrusive way. Visit <a href="https://browserupdate.org/" title="browserupdate.org" target="_blank" rel="noopener noreferrer">browserupdate.org</a> for more information…
Version: 6.0.4
Author: Marco Steinbrecher
Author URI: https://profiles.wordpress.org/macsteini
Requires at least: 6.0
Requires PHP: 7.4
License: GPLv3 or later
License URI: http://gnu.org/licenses/gpl
*/

if (!defined('ABSPATH')) exit;

define('MIN_PHP_VERSION', '7.4');
define('WPBU_BROWSER_UPDATE_SCRIPT_FILE', 'assets/update.min.js');
define('WPBU_BROWSER_UPDATE_SHOW_SCRIPT_FILE', 'assets/update.show.wpbu.min.js');
define('WPBU_BROWSER_UPDATE_TEST_SCRIPT_FILE', 'assets/update.test.wpbu.js');
define('WPBU_BROWSER_UPDATE_STYLE_FILE', 'assets/update.show.wpbu.css');
define('WPBU_BROWSER_UPDATE_API_VERSION', 2026.01);
define('WPBU_DETECTOR_ASSET_VERSION', '6.0.3');
define('WPBU_DISPLAY_ASSET_VERSION', '4');
define('WPBU_TEXT_OVERRIDES_FORMAT', 2);
define('WPBU_OPTIONS_NAME', 'wp_browserupdate_options');

if (version_compare(PHP_VERSION, MIN_PHP_VERSION, '<')) {
add_action('admin_notices', function () {
/* translators: 1: Current PHP version, 2: minimum required PHP version, 3: download link for the older plugin. */
echo '<div class="notice notice-error"><p><strong>'.sprintf(esc_html__('Your PHP v%1$s is outdated: This plugin requires PHP v%2$s or higher. Please update your PHP version or %3$s for compatibility with older PHP versions…', 'wp-browser-update'), esc_html(PHP_VERSION), esc_html(MIN_PHP_VERSION), '<a href="https://downloads.wordpress.org/plugin/wp-browser-update.4.8.1.zip" rel="noopener noreferrer">'.esc_html__('download plugin version 4.8.1', 'wp-browser-update').'</a>').'</strong></p></div>';
});
deactivate_plugins(plugin_basename(__FILE__));
return;
}

function wpbu_browser_configs() {
return array('c' => array('name' => 'Google Chrome', 'download' => 'https://chrome.google.com/', 'url' => 'https://en.wikipedia.org/wiki/Google_Chrome', 'xpath' => "//table[contains(@class,'infobox')]//tr[th//a[text()='Stable release(s)']]/following-sibling::tr[1]//table[contains(@class, 'infobox-subbox')]//tr[th[contains(text(),'Windows')]]/td"), 'f' => array('name' => 'Mozilla Firefox', 'download' => 'https://firefox.com/', 'url' => 'https://en.wikipedia.org/wiki/Firefox', 'xpath' => "//table[contains(@class,'infobox')]//tr[th//a[text()='Stable release(s)']]/following-sibling::tr[1]//table[contains(@class, 'infobox-subbox')]//tr[th[text()='Standard']]/td", 'regex' => '/\d+(\.\d+)+/'), 's' => array('name' => 'Apple Safari', 'download' => 'https://support.apple.com/102665', 'url' => 'https://support.apple.com/100100', 'xpath' => "(//a[starts-with(normalize-space(.), 'Safari ')])[1]", 'regex' => '/\d+(?:\.\d+)+/'), 'e' => array('name' => 'Microsoft Edge', 'download' => 'https://microsoft.com/edge', 'url' => 'https://en.wikipedia.org/wiki/Microsoft_Edge', 'xpath' => "//table[contains(@class,'infobox')]//tr[th//a[text()='Stable release(s)']]/following-sibling::tr[1]//table[contains(@class, 'infobox-subbox')]//tr[th[contains(text(),'Windows')]]/td"), 'i' => array('name' => 'Microsoft Internet Explorer', 'download' => 'https://support.microsoft.com/internet-explorer/internet-explorer-help'), 'ios' => array('name' => 'iOS Safari'), 'samsung' => array('name' => 'Samsung Internet Browser', 'download' => 'https://play.google.com/store/apps/details?id=com.sec.android.app.sbrowser'), 'o' => array('name' => 'Opera', 'download' => 'https://opera.com/', 'url' => 'https://en.wikipedia.org/wiki/Opera_(web_browser)', 'xpath' => "//table[contains(@class,'infobox')]//tr[th//a[text()='Stable release']]/td"), 'o_a' => array('name' => 'Opera for Android', 'download' => 'https://opera.com/opera/android'), 'e_a' => array('name' => 'Microsoft Edge for Android', 'download' => 'https://play.google.com/store/apps/details?id=com.microsoft.emmx'), 'y' => array('name' => 'Yandex Browser', 'download' => 'https://browser.yandex.com/'), 'v' => array('name' => 'Vivaldi', 'download' => 'https://vivaldi.com/'), 'uc' => array('name' => 'UC Browser', 'download' => 'https://ucweb.com/'), 'a' => array('name' => 'Android Browser'));
}

function wpbu_browser_keys() {
return array_keys(wpbu_browser_configs());
}

function wpbu_primary_browser_keys() {
return array('c', 'f', 's', 'e', 'o');
}

function wpbu_additional_browser_keys() {
return array_values(array_diff(wpbu_browser_keys(), wpbu_primary_browser_keys()));
}

function wpbu_text_fields() {
return array('msg', 'insecure', 'msgmore', 'bupdate', 'bignore', 'remind', 'bnever');
}

function wpbu_default_text_values() {
return array('msg' => 'Your web browser ({brow_name}) is out of date.', 'insecure' => 'Your web browser ({brow_name}) has a serious security vulnerability!', 'msgmore' => 'Update your browser for more security, speed and the best experience on this site.', 'bupdate' => 'Update browser', 'bignore' => 'Ignore', 'remind' => 'You will be reminded in {days} days.', 'bnever' => 'Never show again');
}

function wpbu_default_options() {
$required = array();
foreach (wpbu_browser_keys() as $key) $required[$key] = '0';

return array('required' => $required, 'behaviour' => array('reminder' => '12', 'reminderClosed' => '168', 'test' => 'false', 'newwindow' => 'true', 'style' => 'top', 'shift_page_down' => 'true', 'notify_esr' => 'false', 'insecure' => 'true', 'unsupported' => 'true', 'mobile' => 'true', 'noclose' => 'false', 'no_permanent_hide' => 'false', 'container' => ''), 'links' => array('url' => '', 'url_permanent_hide' => '', 'burl' => ''), 'language' => array('l' => ''), 'text' => array('default' => array_fill_keys(wpbu_text_fields(), ''), 'overrides_json' => ''), 'custom_css' => '');
}

function wpbu_legacy_browser_order() {
return array('e', 'f', 'o', 's', 'c', 'i');
}

function wpbu_legacy_js_keys() {
return array('reminder', 'test', 'newwindow', 'style', 'insecure', 'unsupported', 'mobile', 'shift_page_down');
}

function wpbu_allowed_remote_hosts() {
return array('en.wikipedia.org', 'support.apple.com');
}

function wpbu_unslash_scalar($value, $default = '') {
if (is_array($value) || is_object($value)) return $default;

return (string) wp_unslash($value);
}

function wpbu_fetchurl($url) {
$host = wp_parse_url($url, PHP_URL_HOST);

if (!is_string($host) || !in_array($host, wpbu_allowed_remote_hosts(), true)) return '';

$response = wp_safe_remote_get($url, array('timeout' => 10, 'redirection' => 3, 'user-agent' => 'WP BrowserUpdate/'.WPBU_BROWSER_UPDATE_API_VERSION.'; '.home_url('/')));

if (is_wp_error($response)) return '';

$status_code = wp_remote_retrieve_response_code($response);
if ($status_code < 200 || $status_code >= 300) return '';

$body = wp_remote_retrieve_body($response);

return is_string($body) ? $body : '';
}

function wpbu_getversion($url, $xpathQuery, $regex = '/\d+(\.\d+)+/') {
if (!class_exists('DOMDocument') || !class_exists('DOMXPath')) return '';

$html = wpbu_fetchurl($url);
if (!$html) return '';

$previous_errors = libxml_use_internal_errors(true);
$dom = new DOMDocument();
$loaded = $dom->loadHTML($html, LIBXML_NONET);
libxml_clear_errors();
libxml_use_internal_errors($previous_errors);

if (!$loaded) return '';


$xpath = new DOMXPath($dom);
$nodes = $xpath->query($xpathQuery);

if ($nodes!==false && $nodes->length>0) {
$text = $nodes->item(0)->textContent;
if (preg_match($regex, $text, $match)) return trim($match[0]);
}

return '';
}

function wpbu_getversion_cached($url, $xpath, $regex = '/\d+(\.\d+)+/', $hours = 6) {
$hours = (int) apply_filters('wpbu_browser_version_cache_hours', $hours, $url, $xpath, $regex);
$hours = max(1, min(168, $hours));
$key = 'wpbu_'.md5($url.$xpath.$regex);
$version = get_transient($key);

if ($version!==false) {
// Older versions also cached these lookup failures as text.
if (!is_string($version) || in_array($version, array('Version number not found.', 'Stable release not found.'), true)) return '';
return $version;
}

$version = wpbu_getversion($url, $xpath, $regex);
if (is_string($version) && strlen($version)<255) set_transient($key, $version, $hours * HOUR_IN_SECONDS);

return $version;
}

function wpbu_format_required_version_for_buorg($value) {
$value = trim((string) $value);

if ($value==='') return 0;

if (preg_match('/^-?\d+$/', $value)) return (int) $value;
if (preg_match('/^\d+(?:\.\d+)+$/', $value)) return $value;


return 0;
}

function wpbu_parse_version_setting($value) {
if (!is_string($value) && !is_int($value) && !is_float($value)) return null;
$value = trim((string) $value, " \t\r\n");
if ($value==='') return '0';

return preg_match('/\A(?:-?[0-9]+|[0-9]+(?:\.[0-9]+)+)\z/', $value) ? $value : null;
}

function wpbu_sanitize_version_setting($value) {
return wpbu_parse_version_setting($value) ?? '0';
}

function wpbu_sanitize_bool_string($value, $default = 'false') {
$value = sanitize_text_field(wpbu_unslash_scalar($value, $default));

return in_array($value, array('true', 'false'), true) ? $value : $default;
}

function wpbu_sanitize_style_setting($value) {
$value = sanitize_text_field(wpbu_unslash_scalar($value, 'top'));

return in_array($value, array('top', 'bottom', 'corner'), true) ? $value : 'top';
}

function wpbu_parse_reminder_hours($value) {
if (!is_int($value) && !is_string($value)) return null;
$value = trim((string) $value, " \t\r\n");
if (!preg_match('/\A[0-9]+\z/', $value)) return null;
$hours = ltrim($value, '0');
if (strlen($hours)>4) return null;
return $hours==='' ? '0' : $hours;
}

function wpbu_sanitize_language_setting($value) {
$value = strtolower(sanitize_text_field(wpbu_unslash_scalar($value)));

return preg_match('/^[a-z]{2}(?:-[a-z0-9]{2,3})?$/', $value) ? $value : '';
}

function wpbu_sanitize_url_setting($value) {
$value = trim(wpbu_unslash_scalar($value));

return $value==='' ? '' : esc_url_raw($value);
}

function wpbu_sanitize_container_selector($value) {
$value = trim(sanitize_text_field(wpbu_unslash_scalar($value)));

return strlen($value) <= 255 ? $value : '';
}

// The Settings API already unslashes form input. Stored options and decoded JSON also contain literal text.
function wpbu_scalar_string($value) {
return is_scalar($value) ? (string) $value : '';
}

function wpbu_sanitize_custom_css($css) {
$css = sanitize_textarea_field(wpbu_scalar_string($css));

return trim(wp_strip_all_tags($css));
}

function wpbu_sanitize_text_value($value) {
if (is_array($value)) {
$output = array();
foreach (wpbu_text_fields() as $field) $output[$field] = sanitize_textarea_field(wpbu_scalar_string($value[$field] ?? ''));

return $output;
}

return sanitize_textarea_field(wpbu_scalar_string($value));
}

function wpbu_sanitize_text_overrides_json($value) {
return wpbu_normalize_text_overrides($value, false);
}

function wpbu_has_legacy_text_overrides($text) {
if (isset($text['overrides_format'])) return $text['overrides_format']<WPBU_TEXT_OVERRIDES_FORMAT;
if (empty($text['overrides_json']) || !doing_filter('sanitize_option_'.WPBU_OPTIONS_NAME)) return false;

// An Options API caller may resave the old JSON while changing another setting.
$stored = get_option(WPBU_OPTIONS_NAME);
return !isset($stored['text']['overrides_format']) && ($stored['text']['overrides_json'] ?? null)===$text['overrides_json'];
}

function wpbu_mark_legacy_text_format($options) {
if (is_array($options) && is_array($options['text'] ?? null) && !isset($options['text']['overrides_format'])) $options['text']['overrides_format'] = 1;

return $options;
}

function wpbu_prepare_settings_form_save($action, $result) {
// Core has checked the settings capability and this form's nonce before updating its options.
if ($result && $action==='wp_browserupdate-options' && did_action('load-options.php')) {
add_filter('sanitize_option_'.WPBU_OPTIONS_NAME, 'wpbu_mark_legacy_text_format', 9);
}
}

function wpbu_normalize_text_overrides($value, $legacy_overrides) {
$value = trim(wpbu_scalar_string($value));
if ($value==='') return '';


$decoded = json_decode($value, true);
if (!is_array($decoded)) return '';


$allowed = '/^text(?:_(?:in_)?[a-z]{2}(?:-[a-z0-9]{2,3})?|_for_[a-z0-9_]+(?:_in_[a-z]{2}(?:-[a-z0-9]{2,3})?)?)$/';
$output = array();
$fields = wpbu_text_fields();

foreach ($decoded as $key => $text) {
if (!is_string($key) || !preg_match($allowed, $key)) continue;

if (!is_array($text)) {
$output[$key] = wpbu_sanitize_text_value($text);
continue;
}

// Older saves added empty strings for all missing fields in every override object.
$padded = $legacy_overrides && !array_diff($fields, array_keys($text));
$override = array();
foreach ($fields as $field) {
$raw = $text[$field] ?? null;
if (!is_scalar($raw)) continue;
$clean = wpbu_sanitize_text_value($raw);
if ($clean!=='' || (!$padded && $raw==='')) $override[$field] = $clean;
}
if ($override) $output[$key] = $override;
}

return empty($output) ? '' : wp_json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

// Check the complete submitted document before the legacy-compatible normaliser filters any fields.
function wpbu_validate_text_overrides($value) {
if (is_string($value) && trim($value, " \t\r\n")==='') return null;
$decoded = is_string($value) ? json_decode($value) : null;
if (!is_object($decoded)) return new WP_Error('format', __('Enter a JSON object for the text overrides, or clear the field to remove them.', 'wp-browser-update'));

// Silk and the catch-all browser can receive custom text without a configurable threshold.
$browsers = implode('|', array_merge(wpbu_browser_keys(), array('silk', 'x')));
$locale = '[a-z]{2}(?:-[a-z0-9]{2,3})?';
$allowed = '/\Atext(?:_(?:in_)?'.$locale.'|_for_(?:'.$browsers.')(?:_in_'.$locale.')?)?\z/';
$fields = wpbu_text_fields();
foreach ($decoded as $key => $text) {
if (!preg_match($allowed, $key)) return wpbu_unknown_text_key($key);
if (is_string($text)) continue;
if (!is_object($text)) return new WP_Error('type', __('Use a text string or an object of text fields for each override.', 'wp-browser-update'));
foreach ($text as $field => $raw) {
if (!in_array($field, $fields, true)) return wpbu_unknown_text_key($field);
if (!is_string($raw)) return new WP_Error('type', __('Enter a text string for each field in the text overrides.', 'wp-browser-update'));
}
}
return null;
}

function wpbu_unknown_text_key($key) {
/* translators: %s: Unrecognised JSON key in the text overrides. */
return new WP_Error('key', sprintf(__('Unknown text override key “%s”. Check its spelling.', 'wp-browser-update'), $key));
}

function wpbu_migrate_legacy_options() {
$options = wpbu_default_options();

$legacy_browsers = explode(' ', get_option('wp_browserupdate_browsers', ''));
$legacy_browsers = array_pad($legacy_browsers, count(wpbu_legacy_browser_order()), '0');
foreach (wpbu_legacy_browser_order() as $index => $key) $options['required'][$key] = wpbu_sanitize_version_setting($legacy_browsers[$index] ?? '0');


$legacy_js = explode(' ', get_option('wp_browserupdate_js', ''));
$legacy_js = array_pad($legacy_js, count(wpbu_legacy_js_keys()), null);
foreach (wpbu_legacy_js_keys() as $index => $key) {
if ($legacy_js[$index]!==null && $legacy_js[$index]!=='') $options['behaviour'][$key] = $legacy_js[$index];
}

$options['custom_css'] = get_option('wp_browserupdate_css_buorg', '');

return wpbu_sanitize_options($options);
}

function wpbu_sanitize_options($value) {
return wpbu_normalize_options($value, null);
}

function wpbu_normalize_options($value, $previous) {
$defaults = wpbu_default_options();
$value = is_array($value) ? $value : array();
$output = $defaults;

$required = array_key_exists('required', $value) ? $value['required'] : array();
if (!is_array($required)) {
if ($previous!==null) add_settings_error(WPBU_OPTIONS_NAME, 'wpbu_required', esc_html__('Invalid browser version settings. Review the minimum version for each browser and save again.', 'wp-browser-update'));
$required = array();
}
foreach (wpbu_browser_configs() as $key => $browser) {
$present = array_key_exists($key, $required);
$version = $present ? wpbu_parse_version_setting($required[$key]) : null;
if ($version===null) {
$version = wpbu_sanitize_version_setting($previous['required'][$key] ?? '0');
if ($present && $previous!==null) {
/* translators: 1: Browser name. 2: Retained threshold, or 0 for automatic detection. */
add_settings_error(WPBU_OPTIONS_NAME, 'wpbu_required_'.$key, sprintf(esc_html__('Invalid minimum version for %1$s. The setting is %2$s. Enter 0 for automatic detection, a version such as 120 or 17.4.1, or an offset such as -2.', 'wp-browser-update'), esc_html($browser['name']), esc_html($version)));
}
}
$output['required'][$key] = $version;
}

$behaviour = is_array($value['behaviour'] ?? null) ? $value['behaviour'] : array();
foreach (array('reminder', 'reminderClosed') as $key) {
$present = array_key_exists($key, $behaviour);
$hours = $present ? wpbu_parse_reminder_hours($behaviour[$key]) : null;
if ($hours===null) {
$hours = wpbu_parse_reminder_hours($previous['behaviour'][$key] ?? null) ?? $defaults['behaviour'][$key];
if ($present && $previous!==null) {
$label = wpbu_behaviour_field_configs()[$key]['label'];
/* translators: 1: Reminder interval field label. 2: Retained number of hours. */
add_settings_error(WPBU_OPTIONS_NAME, 'wpbu_behaviour_'.$key, sprintf(esc_html__('%1$s must be a whole number from 0 to 9999. The setting is %2$s hours.', 'wp-browser-update'), esc_html($label), esc_html($hours)));
}
}
$output['behaviour'][$key] = $hours;
}
$output['behaviour']['style'] = wpbu_sanitize_style_setting($behaviour['style'] ?? $defaults['behaviour']['style']);

foreach (array('test', 'newwindow', 'shift_page_down', 'notify_esr', 'insecure', 'unsupported', 'mobile', 'noclose', 'no_permanent_hide') as $key) {
$output['behaviour'][$key] = wpbu_sanitize_bool_string($behaviour[$key] ?? $defaults['behaviour'][$key], $defaults['behaviour'][$key]);
}
$output['behaviour']['container'] = wpbu_sanitize_container_selector($behaviour['container'] ?? '');

foreach (array('url', 'url_permanent_hide', 'burl') as $key) {
$output['links'][$key] = wpbu_sanitize_url_setting($value['links'][$key] ?? '');
}

$output['language']['l'] = wpbu_sanitize_language_setting($value['language']['l'] ?? '');
$text = is_array($value['text'] ?? null) ? $value['text'] : array();
$output['text']['default'] = wpbu_sanitize_text_value($text['default'] ?? array());
$save_overrides = array_key_exists('overrides_json', $text);
if ($previous!==null && $save_overrides) {
$error = wpbu_validate_text_overrides($text['overrides_json']);
if (is_wp_error($error)) {
/* translators: %s: Explanation of the text override validation error. */
add_settings_error(WPBU_OPTIONS_NAME, 'wpbu_text_overrides', sprintf(esc_html__('Text overrides were not updated. %s', 'wp-browser-update'), esc_html($error->get_error_message())));
$save_overrides = false;
}
}
$source_text = $save_overrides ? $text : ($previous['text'] ?? array());
$output['text']['overrides_json'] = wpbu_normalize_text_overrides($source_text['overrides_json'] ?? '', wpbu_has_legacy_text_overrides($source_text));
$output['text']['overrides_format'] = WPBU_TEXT_OVERRIDES_FORMAT;

$output['custom_css'] = wpbu_sanitize_custom_css($value['custom_css'] ?? '');

return $output;
}

function wpbu_get_options() {
$options = get_option(WPBU_OPTIONS_NAME, null);

if (!is_array($options)) {
$options = wpbu_migrate_legacy_options();
update_option(WPBU_OPTIONS_NAME, $options);
}

return wpbu_sanitize_options(wpbu_mark_legacy_text_format($options));
}

function wpbu_build_text_config($text_options) {
$config = array();
$default = array();

foreach (wpbu_text_fields() as $field) {
if (!empty($text_options['default'][$field])) $default[$field] = $text_options['default'][$field];
}

if (!empty($default)) $config['text'] = $default;

if (!empty($text_options['overrides_json'])) {
$decoded = json_decode($text_options['overrides_json'], true);
if (is_array($decoded)) {
foreach ($decoded as $key => $text) $config[$key] = $text;
}
}

return $config;
}

function wpbu_runtime_config() {
return array('jsshowurl' => add_query_arg('ver', WPBU_DISPLAY_ASSET_VERSION, plugins_url(WPBU_BROWSER_UPDATE_SHOW_SCRIPT_FILE, __FILE__)), 'domain' => untrailingslashit(dirname(plugins_url(WPBU_BROWSER_UPDATE_TEST_SCRIPT_FILE, __FILE__))), 'api' => WPBU_BROWSER_UPDATE_API_VERSION);
}

function wpbu_get_buoop_config() {
$options = wpbu_get_options();
$config = array_merge(array('required' => array(), 'reminder' => (int) $options['behaviour']['reminder'], 'reminderClosed' => (int) $options['behaviour']['reminderClosed'], 'test' => $options['behaviour']['test']==='true', 'newwindow' => $options['behaviour']['newwindow']==='true', 'style' => $options['behaviour']['style'], 'shift_page_down' => $options['behaviour']['shift_page_down']==='true', 'notify_esr' => $options['behaviour']['notify_esr']==='true', 'insecure' => $options['behaviour']['insecure']==='true', 'unsupported' => $options['behaviour']['unsupported']==='true', 'mobile' => $options['behaviour']['mobile']==='true', 'noclose' => $options['behaviour']['noclose']==='true', 'no_permanent_hide' => $options['behaviour']['no_permanent_hide']==='true'), wpbu_runtime_config());

foreach (wpbu_browser_keys() as $key) $config['required'][$key] = wpbu_format_required_version_for_buorg($options['required'][$key] ?? '0');

foreach (array('url', 'url_permanent_hide', 'burl') as $key) {
if (!empty($options['links'][$key])) $config[$key] = $options['links'][$key];
}

if (!empty($options['language']['l'])) $config['l'] = $options['language']['l'];
if (!empty($options['behaviour']['container'])) $config['_wpbu_container'] = $options['behaviour']['container'];

$config = array_merge($config, wpbu_build_text_config($options['text']));

return $config;
}

function wpbu_enqueue_browserupdate() {
wp_enqueue_style('wp-browser-update-browserupdate', plugins_url(WPBU_BROWSER_UPDATE_STYLE_FILE, __FILE__), array(), WPBU_DISPLAY_ASSET_VERSION);
if (wpbu_get_custom_css()!=='') wp_enqueue_style('wp-browser-update-custom', add_query_arg('action', 'wpbu_custom_css', admin_url('admin-ajax.php')), array('wp-browser-update-browserupdate'), WPBU_BROWSER_UPDATE_API_VERSION);
wp_enqueue_script('wp-browser-update-config', add_query_arg('action', 'wpbu_config_js', admin_url('admin-ajax.php')), array(), WPBU_BROWSER_UPDATE_API_VERSION, true);
wp_enqueue_script('wp-browser-update-browserupdate', plugins_url(WPBU_BROWSER_UPDATE_SCRIPT_FILE, __FILE__), array('wp-browser-update-config'), WPBU_DETECTOR_ASSET_VERSION, true);
}

function wpbu_render_config_js() {
$config = wpbu_get_buoop_config();
$container = isset($config['_wpbu_container']) ? $config['_wpbu_container'] : '';
unset($config['_wpbu_container']);

header('Content-Type: application/javascript; charset='.get_option('blog_charset'));
echo 'window.$buoop = '.wp_json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).';';

if ($container!=='') {
echo "\n(function(config, selector) {";
echo 'try{var el=document.querySelector(selector);if(el){config.container=el;}}catch(e){}})(window.$buoop, '.wp_json_encode($container, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).');';
}

exit;
}

function wpbu_get_custom_css() {
$options = wpbu_get_options();

return $options['custom_css'];
}

function wpbu_render_custom_css() {
header('Content-Type: text/css; charset='.get_option('blog_charset'));
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The getter strips HTML tags on read. This response serves the administrator’s stylesheet as text/css.
echo wpbu_get_custom_css();
exit;
}

function wpbu_sanitize_settings_update($value) {
$stored = get_option(WPBU_OPTIONS_NAME);
if (!is_array($stored)) $stored = wpbu_migrate_legacy_options();
foreach (array('required', 'behaviour', 'text') as $group) {
if (!is_array($stored[$group] ?? null)) $stored[$group] = array();
}
return wpbu_normalize_options($value, wpbu_mark_legacy_text_format($stored));
}

function wpbu_register_settings() {
register_setting('wp_browserupdate', WPBU_OPTIONS_NAME, 'wpbu_sanitize_settings_update');
add_settings_section('wpbu_primary_browser_versions', __('Regular Browser Versions', 'wp-browser-update'), 'wpbu_render_primary_browser_versions_section', 'wp-browserupdate');
foreach (wpbu_primary_browser_keys() as $key) {
$browser = wpbu_browser_configs()[$key];
add_settings_field('wpbu_required_'.$key, wpbu_browser_settings_title($browser), 'wpbu_render_browser_version_field', 'wp-browserupdate', 'wpbu_primary_browser_versions', array('key' => $key));
}
add_settings_section('wpbu_additional_browser_versions', __('Additional Browser Targets', 'wp-browser-update'), 'wpbu_render_additional_browser_versions_section', 'wp-browserupdate');
foreach (wpbu_additional_browser_keys() as $key) {
$browser = wpbu_browser_configs()[$key];
add_settings_field('wpbu_required_'.$key, wpbu_browser_settings_title($browser), 'wpbu_render_browser_version_field', 'wp-browserupdate', 'wpbu_additional_browser_versions', array('key' => $key));
}
add_settings_section('wpbu_behaviour', __('Notification Behavior', 'wp-browser-update'), 'wpbu_render_behaviour_section', 'wp-browserupdate');
foreach (wpbu_behaviour_field_configs() as $key => $field) {
add_settings_field('wpbu_behaviour_'.$key, $field['label'], 'wpbu_render_behaviour_field', 'wp-browserupdate', 'wpbu_behaviour', array('key' => $key, 'label_for' => 'wpbu_behaviour_'.$key));
}
add_settings_section('wpbu_links', __('Links', 'wp-browser-update'), 'wpbu_render_links_section', 'wp-browserupdate');
foreach (wpbu_link_field_configs() as $key => $field) {
add_settings_field('wpbu_link_'.$key, $field['label'], 'wpbu_render_link_field', 'wp-browserupdate', 'wpbu_links', array('key' => $key, 'label_for' => 'wpbu_link_'.$key));
}
add_settings_section('wpbu_language_text', __('Language and Text', 'wp-browser-update'), 'wpbu_render_language_text_section', 'wp-browserupdate');
add_settings_field('wpbu_language', __('Fixed language', 'wp-browser-update'), 'wpbu_render_language_field', 'wp-browserupdate', 'wpbu_language_text', array('label_for' => 'wpbu_language'));
foreach (wpbu_text_fields() as $field) {
/* translators: %s: Notification message key, such as bupdate or remind. */
add_settings_field('wpbu_text_'.$field, sprintf(esc_html__('Message text: %s', 'wp-browser-update'), esc_html($field)), 'wpbu_render_text_field', 'wp-browserupdate', 'wpbu_language_text', array('key' => $field, 'label_for' => 'wpbu_text_'.$field));
}
add_settings_field('wpbu_text_overrides', __('Language/browser text overrides JSON', 'wp-browser-update'), 'wpbu_render_text_overrides_field', 'wp-browserupdate', 'wpbu_language_text', array('label_for' => 'wpbu_text_overrides'));
add_settings_section('wpbu_custom_css', __('Custom CSS', 'wp-browser-update'), 'wpbu_render_custom_css_section', 'wp-browserupdate');
add_settings_field('wpbu_custom_css_field', __('Custom CSS', 'wp-browser-update'), 'wpbu_render_custom_css_field', 'wp-browserupdate', 'wpbu_custom_css');
}

function wpbu_admin_options() {
static $options = null;
if ($options===null) $options = wpbu_get_options();

return $options;
}

function wpbu_browser_settings_title($browser) {
$name = isset($browser['name']) ? (string) $browser['name'] : '';
$download = isset($browser['download']) ? (string) $browser['download'] : '';
if ($download==='') return esc_html($name);

return '<a href="'.esc_url($download).'" target="_blank" rel="noopener noreferrer">'.esc_html($name).'</a>';
}

function wpbu_render_primary_browser_versions_section() {
echo '<p>'.esc_html__('Configure the required version for the regular desktop browser targets.', 'wp-browser-update').'</p><p>'.esc_html__('Use 0 for default detection, a major version such as 137, an exact dotted version such as 137.0.3912.63, or a negative whole number such as -2 for latest minus 2 major versions.', 'wp-browser-update').'</p>';
}

function wpbu_render_additional_browser_versions_section() {
echo '<p>'.esc_html__('These targets are supported by the bundled runtime but are less common or legacy-specific. Leave them at 0 unless you intentionally want to configure them separately.', 'wp-browser-update').'</p>';
}

function wpbu_render_browser_version_field($args) {
$key = $args['key'] ?? '';
$options = wpbu_admin_options();
$configs = wpbu_browser_configs();
if (!isset($configs[$key])) return;

$browser = $configs[$key];
$field_id = 'wpbu_required_'.$key;
$description_id = $field_id.'_description';
$selected = $options['required'][$key] ?? '0';
$required_version = wpbu_format_required_version_for_buorg($selected);
$latest_version = '';
if (!empty($browser['url']) && !empty($browser['xpath'])) {
$regex = isset($browser['regex']) ? $browser['regex'] : '/\d+(\.\d+)+/';
$latest_version = wpbu_getversion_cached($browser['url'], $browser['xpath'], $regex);
}

echo '<input type="text" class="regular-text code" pattern="(?:-?[0-9]+|[0-9]+(?:\.[0-9]+)+)" name="'.esc_attr(WPBU_OPTIONS_NAME).'[required]['.esc_attr($key).']" id="'.esc_attr($field_id).'" value="'.esc_attr($selected).'" aria-label="'.esc_attr($browser['name']).'" aria-describedby="'.esc_attr($description_id).'" title="'.esc_attr__('Use a whole number, a positive dotted version, or a negative whole number.', 'wp-browser-update').'" />';
echo '<p class="description" id="'.esc_attr($description_id).'">';
if ($required_version===0) {
echo esc_html__('Detection: show all outdated versions (default)', 'wp-browser-update');
} elseif (is_int($required_version) && $required_version<0) {
/* translators: %d: Number of major versions behind the latest release. */
echo esc_html(sprintf(__('Detection: latest minus %d major versions', 'wp-browser-update'), abs($required_version)));
} elseif (is_string($required_version)) {
/* translators: %s: Exact browser version, such as 137.0.3912.63. */
echo sprintf(esc_html__('Detection uses exact version: %s', 'wp-browser-update'), esc_html($required_version));
} else {
/* translators: %s: Browser major version, such as 137. */
echo sprintf(esc_html__('Detection uses major version: %s', 'wp-browser-update'), esc_html($required_version));
}
if ($latest_version!=='') echo ' '.esc_html__('– Current version:', 'wp-browser-update').' '.esc_html($latest_version);
echo '</p>';
}

function wpbu_render_behaviour_section() {
echo '<p>'.esc_html__('These fields map to the documented bundled-runtime behavior options.', 'wp-browser-update').'</p>';
}

function wpbu_behaviour_field_configs() {
return array('style' => array('label' => __('Notification position', 'wp-browser-update'), 'type' => 'select', 'options' => array('top' => __('Top', 'wp-browser-update'), 'bottom' => __('Bottom', 'wp-browser-update'), 'corner' => __('Corner', 'wp-browser-update'))), 'container' => array('label' => __('Notification container', 'wp-browser-update'), 'type' => 'text', 'description' => __('Optional CSS selector for the element that should receive the notification. Leave blank to use the bundled runtime default placement.', 'wp-browser-update')), 'reminder' => array('label' => __('Reappearance interval in hours', 'wp-browser-update'), 'type' => 'number'), 'reminderClosed' => array('label' => __('Reappearance interval after explicit close in hours', 'wp-browser-update'), 'type' => 'number'), 'test' => array('label' => __('Testing mode', 'wp-browser-update'), 'type' => 'boolean'), 'newwindow' => array('label' => __('Open update link in a new tab', 'wp-browser-update'), 'type' => 'boolean'), 'shift_page_down' => array('label' => __('Shift page down', 'wp-browser-update'), 'type' => 'boolean'), 'notify_esr' => array('label' => __('Notify Firefox ESR', 'wp-browser-update'), 'type' => 'boolean'), 'insecure' => array('label' => __('Notify insecure browsers', 'wp-browser-update'), 'type' => 'boolean'), 'unsupported' => array('label' => __('Notify unsupported browsers', 'wp-browser-update'), 'type' => 'boolean'), 'mobile' => array('label' => __('Notify mobile browsers', 'wp-browser-update'), 'type' => 'boolean'), 'noclose' => array('label' => __('Hide ignore button', 'wp-browser-update'), 'type' => 'boolean'), 'no_permanent_hide' => array('label' => __('Disable permanent hide option', 'wp-browser-update'), 'type' => 'boolean'));
}

function wpbu_render_yes_no_select($id, $name, $value) {
echo '<select id="'.esc_attr($id).'" name="'.esc_attr($name).'"><option value="true"'.selected($value, 'true', false).'>'.esc_html__('Yes', 'wp-browser-update').'</option><option value="false"'.selected($value, 'false', false).'>'.esc_html__('No', 'wp-browser-update').'</option></select>';
}

function wpbu_render_behaviour_field($args) {
$key = $args['key'] ?? '';
$fields = wpbu_behaviour_field_configs();
if (!isset($fields[$key])) return;

$options = wpbu_admin_options();
$behaviour = $options['behaviour'];
$base = WPBU_OPTIONS_NAME.'[behaviour]';
$field = $fields[$key];
$field_id = 'wpbu_behaviour_'.$key;
$name = $base.'['.$key.']';

if ($field['type']==='select') {
echo '<select id="'.esc_attr($field_id).'" name="'.esc_attr($name).'">';
foreach ($field['options'] as $value => $label) echo '<option value="'.esc_attr($value).'"'.selected($behaviour['style'], $value, false).'>'.esc_html($label).'</option>';
echo '</select>';
} elseif ($field['type']==='number') echo '<input type="number" class="small-text" min="0" max="9999" step="1" required id="'.esc_attr($field_id).'" name="'.esc_attr($name).'" value="'.esc_attr($behaviour[$key]).'" />';
elseif ($field['type']==='text') echo '<input type="text" class="regular-text code" id="'.esc_attr($field_id).'" name="'.esc_attr($name).'" value="'.esc_attr($behaviour[$key]).'" placeholder="body" />';
else wpbu_render_yes_no_select($field_id, $name, $behaviour[$key]);
if (!empty($field['description'])) echo '<p class="description">'.esc_html($field['description']).'</p>';
}

function wpbu_render_links_section() {
echo '<p>'.esc_html__('Optional update-link options. Leave blank to use the bundled runtime defaults.', 'wp-browser-update').'</p>';
}

function wpbu_link_field_configs() {
return array('url' => array('label' => __('Update URL', 'wp-browser-update'), 'description' => __('Use this only when the update button should open your own support, intranet, or software-management page instead of the runtime default.', 'wp-browser-update')), 'url_permanent_hide' => array('label' => __('Permanent-hide URL', 'wp-browser-update'), 'description' => __('Optional target for the permanent-hide action. Leave blank unless you have a dedicated policy or support page for this workflow.', 'wp-browser-update')), 'burl' => array('label' => __('Base update URL', 'wp-browser-update'), 'description' => __('Optional base URL for custom browser update links. Most sites should leave this empty.', 'wp-browser-update')));
}

function wpbu_render_link_field($args) {
$key = $args['key'] ?? '';
$fields = wpbu_link_field_configs();
if (!isset($fields[$key])) return;

$options = wpbu_admin_options();
$base = WPBU_OPTIONS_NAME.'[links]';
$description_id = 'wpbu_link_'.$key.'_description';
echo '<input type="url" class="large-text code" id="wpbu_link_'.esc_attr($key).'" name="'.esc_attr($base).'['.esc_attr($key).']" value="'.esc_attr($options['links'][$key]).'" aria-describedby="'.esc_attr($description_id).'" /><p class="description" id="'.esc_attr($description_id).'">'.esc_html($fields[$key]['description']).'</p>';
}

function wpbu_render_language_text_section() {
echo '<p>'.esc_html__('Set a fixed language or override the bundled notification text. Text override JSON may contain keys such as text_de, text_for_i, or text_for_i_in_de.', 'wp-browser-update').'</p>';
}

function wpbu_render_language_field() {
$options = wpbu_admin_options();
echo '<input type="text" class="small-text code" id="wpbu_language" name="'.esc_attr(WPBU_OPTIONS_NAME).'[language][l]" value="'.esc_attr($options['language']['l']).'" placeholder="en" />';
}

function wpbu_render_text_field($args) {
$key = $args['key'] ?? '';
if (!in_array($key, wpbu_text_fields(), true)) return;

$options = wpbu_admin_options();
$base = WPBU_OPTIONS_NAME.'[text][default]';
$defaults = wpbu_default_text_values();
$description_id = 'wpbu_text_'.$key.'_description';
/* translators: %s: Default notification text for this message field. */
echo '<input type="text" class="large-text" id="wpbu_text_'.esc_attr($key).'" name="'.esc_attr($base).'['.esc_attr($key).']" value="'.esc_attr($options['text']['default'][$key]).'" aria-describedby="'.esc_attr($description_id).'" /><p class="description" id="'.esc_attr($description_id).'">'.sprintf(esc_html__('Default: %s', 'wp-browser-update'), esc_html($defaults[$key] ?? '')).'</p>';
}

function wpbu_render_text_overrides_field() {
$options = wpbu_admin_options();
echo '<input type="hidden" name="'.esc_attr(WPBU_OPTIONS_NAME).'[text][overrides_format]" value="'.esc_attr((string) WPBU_TEXT_OVERRIDES_FORMAT).'" />';
echo '<textarea class="large-text code" rows="8" id="wpbu_text_overrides" name="'.esc_attr(WPBU_OPTIONS_NAME).'[text][overrides_json]">'.esc_textarea($options['text']['overrides_json']).'</textarea>';
}

function wpbu_render_custom_css_section() {
echo '<p>'.esc_html__('Optional trusted CSS overrides for the bundled notification.', 'wp-browser-update').'</p>';
}

function wpbu_render_custom_css_field() {
$options = wpbu_admin_options();
/* translators: 1: Opening link tag for the CSS documentation, 2: closing link tag. */
echo '<textarea id="wpbu_custom_css" name="'.esc_attr(WPBU_OPTIONS_NAME).'[custom_css]" rows="15" cols="45" class="large-text code" aria-describedby="wpbu_custom_css_description">'.esc_textarea($options['custom_css']).'</textarea><p class="description" id="wpbu_custom_css_description">'.sprintf(esc_html__('Override the default CSS with your own rules (%1$sread more%2$s). Leave blank to use the default.', 'wp-browser-update'), '<a href="https://browserupdate.org/customize.html" target="_blank" rel="noopener noreferrer">', '</a>').'</p>';
}

function wpbu_render_settings_page() {
echo '<div class="wrap"><h1>'.esc_html(get_admin_page_title()).'</h1><form action="options.php" method="post">';
settings_fields('wp_browserupdate');
do_settings_sections('wp-browserupdate');
submit_button(__('Save Settings', 'wp-browser-update'));
echo '</form></div>';
}

function wpbu_administration() {
if (!current_user_can('manage_options')) wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'wp-browser-update'));

wpbu_render_settings_page();
}

function wpbu_admin() {
add_options_page('WP BrowserUpdate', 'WP BrowserUpdate', 'manage_options', 'wp-browserupdate', 'wpbu_administration');
}

function wpbu_settings_link($links) {
return array_merge(array('settings' => '<a href="'.esc_url(admin_url('options-general.php?page=wp-browserupdate')).'">'.esc_html__('Settings', 'wp-browser-update').'</a>'), $links);
}

function wpbu_plugin_links($links, $file) {
if ($file===plugin_basename(__FILE__)) {
$links[] = '<a target="_blank" rel="noopener noreferrer" href="https://wordpress.org/support/plugin/wp-browser-update" title="'.esc_attr__('Get help', 'wp-browser-update').'">'.esc_html__('Support', 'wp-browser-update').'</a> | <a target="_blank" rel="noopener noreferrer" href="https://wpbu.steinbrecher.co/" title="'.esc_attr__('Plugin Homepage', 'wp-browser-update').'">'.esc_html__('Plugin Homepage', 'wp-browser-update').'</a> | <a target="_blank" rel="noopener noreferrer" href="https://wordpress.org/support/plugin/wp-browser-update/reviews/#new-post" title="'.esc_attr__('Rate this plugin. Thanks for your support!', 'wp-browser-update').'">'.esc_html__('Rate this plugin', 'wp-browser-update').'</a>';
}

return $links;
}

add_filter('plugin_action_links_'.basename(dirname(__FILE__)).'/'.basename(__FILE__), 'wpbu_settings_link');
add_filter('plugin_row_meta', 'wpbu_plugin_links', 10, 2);
add_action('wp_enqueue_scripts', 'wpbu_enqueue_browserupdate');
add_action('wp_ajax_wpbu_config_js', 'wpbu_render_config_js');
add_action('wp_ajax_nopriv_wpbu_config_js', 'wpbu_render_config_js');
add_action('wp_ajax_wpbu_custom_css', 'wpbu_render_custom_css');
add_action('wp_ajax_nopriv_wpbu_custom_css', 'wpbu_render_custom_css');
add_action('admin_init', 'wpbu_register_settings');
add_action('check_admin_referer', 'wpbu_prepare_settings_form_save', 10, 2);
add_action('admin_menu', 'wpbu_admin');
