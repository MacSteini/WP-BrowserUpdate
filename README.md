# WP BrowserUpdate

![GitHub Release](https://img.shields.io/github/v/release/macsteini/wp-browserupdate?label=Release&color=red)
![Static Badge](https://img.shields.io/badge/PHP_>=-v7.4-red)
![Static Badge](https://img.shields.io/badge/WordPress_>=-v6.0-blue)
![Static Badge](https://img.shields.io/badge/WordPress_Tested_Up_To-v7.2-blue)
![Static Badge](https://img.shields.io/badge/WordPress_Compatible_Up_To-v7.2-blue)
[![Licence: GPL3](https://img.shields.io/badge/License-GPL3-green)](LICENSE)

WP BrowserUpdate is a WordPress plugin that shows a clear update notice when a visitor uses a browser older than the versions a site owner wants to support.

WP BrowserUpdate uses the browser-update.org detection logic, but bundles the visitor-facing runtime with the plugin. A site can show the notice without loading scripts, styles, or default notification links from browser-update.org at display time.

## What it does

- Detects outdated browsers through the bundled browser-update.org runtime.
- Lets site owners define supported browser versions from the WordPress admin area.
- Supports defaults, major versions, negative offsets, and exact dotted versions such as `137.0.3912.63`.
- Keeps Microsoft Edge and legacy Internet Explorer as separate browser targets.
- Lets administrators configure notice text, links, language, placement, reminder timing, mobile handling, unsupported-browser handling, and trusted custom CSS.
- Provides a test mode so administrators can force the notice during setup.
- Loads the visitor-facing runtime from the WordPress site instead of from browser-update.org.
- Documents the bundled upstream runtime files with retrieval dates and SHA-256 hashes.

## Why WP BrowserUpdate bundles the runtime

Older WP BrowserUpdate versions depended on browser-update.org at display time. Version 6 moves the required browser-update.org runtime and WP BrowserUpdate adapters into the plugin package.

This matters for sites that use stricter security or privacy controls:

- Content Security Policies do not need to allow runtime scripts from `browser-update.org`.
- Tracker blockers are less likely to block the notice runtime.
- Reviewers can inspect runtime files as part of the plugin package.
- Future upstream refreshes can use the recorded source URLs and hashes for comparison.

browser-update.org remains the credited upstream project for browser detection and notification behaviour.

## Requirements

- WordPress 6.0 or newer.
- PHP 7.4 or newer.
- A modern WordPress installation that can enqueue the bundled plugin scripts and styles.

Servers running older PHP versions should stay on WP BrowserUpdate 4.8.1 until the hosting provider upgrades the environment.

## Installation

### Normal WordPress installation

Install WP BrowserUpdate from the WordPress plugin directory:

1. Open **Plugins > Add New** in the WordPress admin area.
2. Search for **WP BrowserUpdate**.
3. Install and activate the plugin.
4. Open **Settings > WP BrowserUpdate**.
5. Adjust the browser thresholds and notice behaviour for the site.

The WordPress plugin directory remains the recommended installation and update channel for normal sites.

### Source review from GitHub

Use this repository to inspect the source, compare release snapshots and review the bundled runtime assets.

The active development package lives in `wp-browser-update/trunk/`. Released WordPress snapshots live under `wp-browser-update/tags/<version>/`.

## Repository layout

```text
wp-browser-update/trunk/ - current plugin package
wp-browser-update/tags/ - released WordPress snapshots
tests/ - WordPress and Chromium regression tests
site/ - static project page
README.md - GitHub-facing project overview
LICENSE - project license
```

GitHub source archives are intentionally scoped through `.gitattributes` so release source downloads contain the plugin package rather than the full repository workspace.

## Runtime asset provenance

[`wp-browser-update/trunk/assets/README.md`](wp-browser-update/trunk/assets/README.md "browser-update.org runtime asset notes") documents the bundled browser-update.org files.

That file records:

- upstream source URLs
- retrieval date
- SHA-256 hashes for retrieved upstream files
- shipped filenames
- the local-only WP BrowserUpdate adapter expectations
- the update workflow for future runtime refreshes

## Development notes

The plugin package has no front-end build step. The WordPress plugin source is plain PHP, CSS, and JavaScript.

Before changing runtime or admin behaviour, check the relevant files in `wp-browser-update/trunk/` and keep the WordPress.org readme in sync when user-facing behaviour changes.

Useful local checks include:

```sh
php -l wp-browser-update/trunk/WP-BrowserUpdate.php
php -l wp-browser-update/trunk/uninstall.php
node --check wp-browser-update/trunk/assets/update.test.wpbu.js
```

### Regression tests

The [regression workflow](.github/workflows/regression-tests.yml) runs on pull requests and pushes to `main` with WordPress 6.0 on PHP 7.4 and WordPress 7.2 on PHP 8.6. Weekly and manual runs also test WordPress 7.2 on PHP 7.4 and every PHP series from 8.0 to 8.5. Each run checks the settings upgrade once on PHP 8.6 and runs Chromium once. The workflow uses temporary MariaDB databases and needs no SVN credentials.

Run the following commands from the root of a disposable clone. Release source archives exclude the tests. The PHP tests **overwrite settings**. Prepare four fresh WordPress installations with separate disposable databases, an administrator with ID 1 and WP BrowserUpdate inactive. Define `WPBU_DISPOSABLE_TEST_SITE` as `true` in each `wp-config.php`. Replace the example paths below with your own.

```sh
php tests/browser-thresholds.php /path/to/thresholds
php tests/settings-validation.php /path/to/settings
php tests/version-hints.php /path/to/hints save
php tests/version-hints.php /path/to/hints dom
/path/to/php-without-dom tests/version-hints.php /path/to/hints no-dom
php tests/upgrade.php /path/to/upgrade seed
php tests/upgrade.php /path/to/upgrade verify
```

Keep the same database for all three hint commands and another for both upgrade commands. The upgrade test saves settings with the 6.0.4 snapshot, then reads and updates them with trunk. If a step fails, check its output and run `php -m` with each interpreter to confirm the DOM and database extensions. Restart the affected sequence with a fresh database.

For visitor notices, use Node.js 22 and npm. These tests check keyboard actions, dismissal and return visits, cookies and local assets under a Content Security Policy.

```sh
npm install --prefix . --no-save --no-package-lock --ignore-scripts playwright-core@1.66.0
node_modules/.bin/playwright-core install --only-shell chromium
node tests/dismissal.cjs
```

If Chromium fails to start, check the browser installation and any `CHROME_PATH` override. Leave it unset to use Playwright’s matching Chromium. On Linux, the workflow adds `--with-deps` to install system libraries.

## Changelog

[`wp-browser-update/trunk/readme.txt`](wp-browser-update/trunk/readme.txt "WordPress.org readme") maintains the WordPress.org changelog.

Trunk version: **6.0.5**.

Recent highlights:

- 6.0.5 preserves the previous valid setting when a browser minimum, reminder interval or text override is invalid. The settings page identifies the error and saves other valid changes.
- 6.0.4 keeps browser thresholds editable when version hints are unavailable. Hiding “Ignore” on the standard notice leaves “Never show again” available unless you also disable permanent hiding.
- 6.0.3 applies site-specific browser minimums above the bundled versions, preserves backslashes in custom CSS and notice text, and offers “Never show again” directly in the notice.
- 6.0.2 adds WordPress 7.2 compatibility metadata and improves translation support for admin messages.
- 6.0.1 corrects the original plugin source strings to en-US so WordPress.org translations can provide locale-specific variants.
- 6.0.0 introduces the structured settings model and bundles the visitor-facing browser-update.org runtime for CSP-friendly local loading.
- 5.0.0 requires PHP 7.4.

## Project links

- [WordPress.org plugin page](https://wordpress.org/plugins/wp-browser-update/ "WP BrowserUpdate on WordPress.org")
- [Project page source](site/index.html "WP BrowserUpdate project page source")
- [GitHub releases](https://github.com/MacSteini/wp-browserupdate/releases "WP BrowserUpdate releases")
- [browser-update.org](https://browserupdate.org/ "browser-update.org")
- [WordPress Translation Project](https://translate.wordpress.org/projects/wp-plugins/wp-browser-update "WP BrowserUpdate translations")

## Contributing

Bug reports, focused fixes, documentation improvements, and translation help are welcome.

For plugin text translations, use the [WordPress Translation Project](https://translate.wordpress.org/projects/wp-plugins/wp-browser-update/ "WP BrowserUpdate translations"). For source changes, keep pull requests narrow and include the checks or manual verification that match the touched area.

## Licence

WP BrowserUpdate uses the [GNU General Public Licence v3 or later](LICENSE "GNU General Public Licence v3 or later").

The bundled browser-update.org runtime remains credited to browser-update.org and keeps its upstream notice, as documented in the runtime asset notes.
