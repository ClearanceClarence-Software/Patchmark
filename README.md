<p align="center">
  <img src=".wordpress-org/banner-1544x500.png" alt="Patchmark: see exactly what a plugin or theme update changes before it replaces the installed copy, by CC Software" width="772">
</p>

Patchmark is a WordPress plugin for the moment just before you replace a plugin or theme with a new version. When you upload a plugin or theme that is already installed, WordPress shows a five-row table and a **Replace current with uploaded** button. Patchmark adds what that table leaves out: every file that changed, line by line; anything in the new code that deserves a second look; the changelog between the two versions; and the functions, hooks and routes the upload adds or removes.

It is built for anyone who updates plugins by hand: premium plugins delivered as zips, client sites where a vendor emails "the fixed version", your own plugins between releases, or a zip from a forum that you would rather read before you run.

The same review also covers:

- **Updates from WordPress.org**: a **Review the changes first** link in every update row on the Plugins screen downloads the update and compares it with what you have, with **Update** in the top bar.
- **Integrity**: Tools › Patchmark checks installed plugins against WordPress.org's checksums and shows what changed since installation, file by file.
- **WP-CLI**: `wp patchmark diff | update | check`, with table, JSON or Markdown output and a failing exit status for CI.

Reviews export as an HTML report, Markdown or a `.patch`, and there's a dark theme. **Tools › Patchmark › Guide** explains every part, and the question mark on any review starts a guided tour of it. To see it without a zip, **Tools › Patchmark › See a sample review** builds a review of a made-up plugin's update (it's also the landing page of the [Playground blueprint](.wordpress-org/blueprints/blueprint.json) behind the Live Preview button on WordPress.org).

Requires WordPress 6.6+ and PHP 7.4+. Free and GPL. Nothing to set up; Update packages from WordPress.org are downloaded in the background to check them before they are installed (one checkbox turns that off); everything else that contacts WordPress.org happens only when you ask. The only data stored is the update log.

<p align="center">
  <img src=".wordpress-org/screenshot-1.png" alt="The review: four serious findings, each linked to the file and line" width="900">
</p>

## Contents

- [What it shows](#what-it-shows)
- [Updates, integrity and WP-CLI](#updates-integrity-and-wp-cli)
- [How it works](#how-it-works)
- [Limits](#limits)
- [Install](#install)
- [For developers](#for-developers)
- [Development](#development)
- [Brand](#brand)
- [Credits](#credits)
- [License](#license)

## What it shows

Patchmark takes over the "already installed" screen. Its top bar carries the brand, the zip you are reviewing, and WordPress's own **Cancel and go back** and **Replace current with uploaded** buttons. When the review has serious findings, Replace turns red and takes a second click. If WordPress refuses the replacement (PHP or WordPress too old), its reasons are shown at the top and Replace is disabled. Below the bar, a header gives the plugin, the version change (upgrade, downgrade or same version), a verdict and how many files changed. Four tabs hold the rest.

WordPress's heading, progress lines, comparison table and buttons are hidden, not removed: the script switches the layout on, so without JavaScript the regular screen (with the extra header rows) still works. Notices from other plugins stay visible.

### Review

Findings, most serious first, followed by the full plugin header side by side (everything WordPress's table showed, plus description, URIs, Update URI, text domain and required plugins, with changed fields marked) and WordPress's reminder to back up first. Each finding says what was found, why it matters, and links to the file and line, which opens in the file browser with the line highlighted.

**Header and environment**

| Finding | Level |
| --- | --- |
| The upload sets a new **Update URI**: future updates would come from that address instead of WordPress.org | Serious |
| The plugin **name** is different (possibly a different plugin using the same folder) | Serious |
| The **main file** is renamed while the plugin is active (WordPress would deactivate it) | Serious |
| Needs a PHP or WordPress version this site doesn't have | Serious |
| **Older version** than the one installed | Check |
| **Same version number**, different files | Check |
| Different **author** | Check |
| **Requires Plugins** lists plugins that aren't active | Check |
| Becomes network-only | Check |
| Minimum PHP raised, text domain changed, Plugin or Author URI moved to another host, readme Stable tag doesn't match Version | Note |

**Files**

| Finding | Level |
| --- | --- |
| Adds or changes `.htaccess`, `.user.ini`, `php.ini` or `web.config` | Serious |
| PHP with unusual extensions (`.phtml`, `.phar`, `.php7`) or double extensions (`logo.jpg.php`) | Serious |
| PHP in folders meant for images, fonts, styles, uploads or languages | Check |
| Executables and scripts (`.exe`, `.so`, `.sh`, `.bat`, `.ps1`, `.jar`) | Check |
| Almost nothing shared with the installed copy (a rewrite, or a different plugin) | Check |
| Bundled archives, new hidden files | Note |

**Code that is new in the upload**

| Finding | Level |
| --- | --- |
| `eval()`, and the decode-and-run combination with `base64_decode()` and friends | Serious |
| Shell commands: `exec()`, `shell_exec()`, `system()`, `passthru()`, `proc_open()`, `popen()`, backticks | Serious |
| `include` / `require` of a path taken from `$_GET`, `$_POST`, `$_REQUEST` or `$_COOKIE` | Serious |
| `unserialize()` of request data | Serious |
| PHP code (`<?php`) inside an image, font or other file that isn't PHP | Serious |
| `include` / `require` of a file that isn't PHP or a template, or of an address | Serious |
| A function named by the request: `$_GET['f']( … )`, `call_user_func( $_POST['f'] )` | Serious |
| A function held in a variable and fed request data: `$f( $_POST['x'] )` | Check |
| Risky functions passed by name: `call_user_func( 'system', … )`, `array_map( 'assert', … )` | As the function |
| Long base64 strings | Serious |
| `create_function()`, `assert()` | Check |
| Creating users, adding roles, setting login cookies | Check |
| Decoding: `base64_decode()`, `gzinflate()`, `str_rot13()`, `hex2bin()` | Check |
| Names spelled in `\x65\x76…` escapes or `chr(101).chr(118)…` chains, or glued together: `'sys' . 'tem'` | Serious |
| `preg_replace()` with the `/e` modifier | Serious |
| Minified PHP (thousands of characters and dozens of statements on one line) | Check |
| `add_cap()`: roles get new capabilities | Check |
| `navigator.sendBeacon()` in JavaScript | Check |
| New web addresses in the code | Check or note |
| A bare IP address in the code | Check |
| New outgoing requests (also `file_get_contents()`, `fopen()` and `curl_init()` with an address), new file writes, moves and deletions | Note |
| New scheduled events, database tables and admin screens | Note |

**Themes**

| Finding | Level |
| --- | --- |
| The new version names a parent theme (`Template`) that isn't installed | Serious |
| The parent theme changes | Check |
| It's the active theme, or the parent of the active theme | Note |

### Files

<p align="center">
  <img src=".wordpress-org/screenshot-2.png" alt="The file browser: folder tree with line counts, and a split diff with word highlights" width="900">
</p>

- **Folder tree** of every added, removed, modified, moved and whitespace-only file, with line counts. Single-child folders are compacted (`vendor/composer`).
- **Split or unified diffs** with **syntax highlighting** and word-level highlights on top of it, unchanged runs folded behind "Show 12 unchanged lines", and an **Ignore whitespace** switch. Your layout choice is remembered.
- **Moves** are detected: a removed file whose exact contents appear under a new name is shown once, as moved.
- **Whitespace-only** changes (line endings, trailing spaces) are told apart from real ones.
- **Images** are shown side by side, installed and uploaded, on a checkerboard.
- **Filter** by file name or status, or **search inside** the changed files. `j` and `k` step through files.
- **Download .patch**: a git-style patch of the text changes. `git apply` turns the installed copy into the upload, line endings and missing final newlines included. Binary files are listed at the top of the patch.

### Changelog

<p align="center">
  <img src=".wordpress-org/screenshot-3.png" alt="Changelog entries between the installed and uploaded versions, with the upgrade notice" width="900">
</p>

The entries between the installed and the uploaded version, read from the upload's `readme.txt` (`= 1.2.0 =` headings) or `CHANGELOG.md` (`## [1.2.0] - 2026-10-20`, with `### Added` groups). The **Upgrade Notice** for the new version is shown on top. For a downgrade, the entries come from the installed copy: the changes you would give up. `code`, **bold** and links are rendered; nothing else from the readme is.

### API changes

<p align="center">
  <img src=".wordpress-org/screenshot-4.png" alt="Removed and added functions, methods, hooks and REST routes, and bundled libraries" width="900">
</p>

What the upload adds and removes, read from the PHP with the tokenizer:

- functions, classes, interfaces, traits and enums (with namespaces)
- public methods (private and protected ones are left out; methods of a removed class are covered by the class)
- hooks the plugin fires (`do_action`, `apply_filters` and their variants; dynamic names are shown as written, `save_{$post_type}`)
- REST routes, shortcodes, post types and blocks
- scheduled events (`wp_schedule_event`, `wp_schedule_single_event`), admin screens (`add_menu_page` and friends, by slug), database tables (`CREATE TABLE`, with the `$wpdb->prefix` part left out), options (`add_option`, `update_option`) and capabilities (`add_cap`)
- Composer packages in `vendor/composer/installed.json` or `composer.lock`: added, removed and updated, with versions

Removed names are the ones that break a theme, a snippet or another plugin that relies on them.

## Updates, integrity and WP-CLI

**Update reviews.** On the Plugins screen, every plugin with an update gets **Review the changes first** next to "update now". It opens Tools › Patchmark with the plugin named in the address; the page asks the server (`POST patchmark/v1/review`) to download the package WordPress already found, unpack it to a temporary folder, build the review against the installed copy and delete the folder. The top bar then has **Update to x.y** (WordPress's own update link) and **Back to Plugins**. Premium plugins whose update has no package (usually no license) get no link.

**Integrity check.** Tools › Patchmark lists installed plugins. **Check all plugins** asks for one at a time (`POST patchmark/v1/integrity`): the server downloads `downloads.wordpress.org/plugin-checksums/<slug>/<version>.json` and compares every file's SHA-256 (or MD5, when that is all WordPress.org has) with it. Nothing in the plugin folder is skipped. Files that differ, files WordPress.org's copy doesn't have, and files that are missing are listed. **See what changed** downloads WordPress.org's zip of the same version and opens the regular review with WordPress.org on the left and your copy on the right. Plugins that aren't on WordPress.org, or at a version it no longer has, show as "can't check". A plugin with its own Update URI, or one WordPress.org didn't recognize at the last update check, is never looked up there, so a premium plugin isn't compared with a WordPress.org plugin that shares its folder name.

**Flags before an update is installed.** `Precheck` runs after WordPress's own update check (the `wp_update_plugins` event, and when the Plugins and Updates screens load): when the stored update data holds an update that has no result yet, it schedules a single cron event 30 seconds out. The event downloads each pending package, builds the same review against the installed copy, and saves a short result in `{prefix}patchmark_checks` (one row per plugin: version, counts, findings). At most five packages or 90 seconds per run; the rest waits for the next run. Results for updates that are no longer on offer are removed.

Only packages from `downloads.wordpress.org` are downloaded ahead of time; `patchmark_precheck_package` changes that per package, and `patchmark_precheck_enabled` or the checkbox under Settings turns the whole check off. The result shows in three places: the update notice on the Plugins screen (`in_plugin_update_message-{file}`), a notice on Dashboard › Updates, and the "Review update" button on Tools › Patchmark. Serious findings are emailed once per plugin version. Nothing is held back: this only warns.

**Plain words.** `Advice` holds what a site owner needs that a developer doesn't: one of three verdicts for a set of findings (`ok`, `look`, `ask`: "Looks like a normal update", "Worth a look before updating", "Ask a developer before updating") and, per finding ID, when that kind of code is normal and what to do. `Report::build()` attaches the advice to every finding and, for WordPress.org plugins, the address of the plugin's support forum. The viewer shows the verdict above the findings; the flags, the widget, Site Health and the emails use `Advice::sentence()`.

`Status` adds the places a site owner looks without knowing where Patchmark lives: a welcome notice shown once after activation, a dashboard widget (updates waiting, which are worth reading first, the last updates installed) and a Site Health test. `Digest` sends one summary a week when the email setting is `weekly`, and nothing in a week without updates.

**Don't flag this again.** `Ignore` keeps, per plugin folder, the finding IDs the site's owner has read and accepted (`patchmark_ignored` option). `Report::build()` turns those findings into notes (`ignored: true`, `was: danger`) for that plugin, so they stop counting everywhere: the verdict, the second click before updating, the flags, the update log and the emails. Only findings about code and files can be set aside; header findings cannot.

**Update log.** Most updates are never reviewed first, so every plugin and theme update is also compared as WordPress installs it. `Recorder` hooks `upgrader_source_selection` at priority 1000, the moment the new copy is unpacked and the old one is still there, builds the same review, and keeps a short record of it: versions, how the update ran (automatic, by hand, WP-CLI, uploaded zip), who ran it, the findings, the changelog entries and the list of changed files. The record is saved on `upgrader_install_package_result`, and only when the installation succeeded. Tools › Patchmark › **Update log** lists the records; `wp patchmark log` prints them.

When an update has serious findings, the site's admin address gets a plain-text email with a link to the record. For plugins from WordPress.org, **See the full diff** downloads both versions again (`POST patchmark/v1/review` with `source: entry`) and opens the regular review.

Recording must never get in the way of an update: every step is wrapped, a failure only means that update has no record, and nothing is sent anywhere. Records live in one table, `{prefix}patchmark_log` (the network's base prefix on multisite), at most 500 of them, without file contents. Both tables and the options (`patchmark_db`, `patchmark_notify`, `patchmark_precheck`, `patchmark_ignored`) are removed on uninstall.

**WP-CLI.**

```sh
# Each side is a folder, a zip, or an installed plugin or theme folder name.
wp patchmark diff woocommerce ~/woocommerce.9.4.0.zip
wp patchmark diff ./release/1.4 ./release/1.5.zip --format=markdown > review.md

# The update WordPress found for a plugin.
wp patchmark update akismet --fail-on=warn

# Checksums, and a Markdown review with a unified diff for each changed plugin.
wp patchmark check --all --diff

# The update log, or one recorded update with its findings.
wp patchmark log --limit=50
wp patchmark log 12 --format=json

# Check the updates on offer now; exits with 1 when one has serious findings.
wp patchmark precheck
```

`--format` is `table` (default), `json` (the full report, without file contents) or `markdown`. `diff` and `update` exit with status 1 when there are serious findings (`--fail-on=warn` includes "check" findings, `--fail-on=none` never fails); `check` exits with 1 when a plugin was changed.

## How it works

WordPress unpacks an uploaded zip into `wp-content/upgrade/`, runs `upgrader_source_selection`, notices that the plugin folder already exists, **deletes the unpacked files**, and then shows the comparison screen. So there is one short window where both copies are on disk.

Patchmark hooks `upgrader_source_selection` at priority 999 (after core's own package check and after plugins that rename GitHub-style folders) and does all its work there:

1. **List** both folders and hash every file with `md5_file()`, without loading it. Everything in the new copy is listed, so code can't hide in a folder the review skips. Working-copy clutter (`.git`, `.svn`, `.hg`, `.idea`, `.vscode`, `node_modules`, `__MACOSX`) is left out of the installed copy only, and only where the new copy has no such folder. `.DS_Store` and `Thumbs.db` are skipped on both sides.
2. **Compare** by hash. Only files whose hash differs are read: to tell whitespace-only changes from real ones, to scan the code, and to send the contents to the viewer.
3. **Scan** both versions of each changed file. Findings are reported only when a signal appears more often in the upload than in the installed copy of the same file, so a plugin that has always used `base64_decode()` isn't flagged for it.
4. **Hand over** the review through `install_plugin_overwrite_comparison`. The data travels as JSON with the script, which prints in the footer; nothing is written to the database.

The viewer is a small React app (`@wordpress/element`, already loaded in wp-admin). Diffs are computed in the browser with Myers' algorithm on lines, then on words for paired lines, so the page carries the two texts once instead of pre-rendered HTML for every file.

If anything in the review throws, the upload screen shows a one-line notice and WordPress carries on as usual. The review never stands between you and the upload.

Theme uploads work the same way, through `install_theme_overwrite_comparison`.

Nothing loads on the front end. The stylesheet loads only on the upload screens and Tools › Patchmark, and the script only when there is something to show. Two filters on the upgrader are registered on every request (automatic updates run from cron), and do nothing until an update is installed. What is saved: the update log, the results of the background check, the findings set aside, two on/off settings, and the light or dark choice as the `patchmark_theme` user meta.

## Limits

| | |
| --- | --- |
| Files per package | 20,000 (the rest are not compared, and the review says so) |
| File contents shown in the viewer | up to 512 KB per file, 8 MB of text in total, modified files first |
| Image previews | up to 256 KB per image |
| Code scanned | up to 2 MB per file, 40 MB in total per side |
| Changelog entries shown | 25 |

Files over a limit are still compared by hash and listed. Formidable Forms (1,841 files, 29 MB) with 46 changed files is compared and scanned in about 0.4 seconds.

Single-file plugins (a lone `.php` in `wp-content/plugins`) aren't covered. Update reviews and the integrity check are for plugins; themes are reviewed when you upload a zip.

The code checks point at changes worth reading. They are not a malware scanner, they can't prove a plugin is safe, and some findings are normal for some plugins (a membership plugin creates users). Only install code from sources you trust.

## Install

From a release zip: **Plugins › Add New › Upload Plugin**, choose `patchmark-<version>.zip`, activate.

From source: see [Development](#development).

Then upload any plugin or theme you already have installed, or click **Review the changes first** next to a plugin update. The integrity check is under **Tools › Patchmark**.

## For developers

**Filters**

`patchmark_ignore` changes which file and folder names are left out of both copies (by default `.DS_Store` and `Thumbs.db`). Anything named here is invisible to the review, so add names with care.

```php
add_filter( 'patchmark_ignore', function ( $names ) {
	$names[] = 'tests';
	return $names;
} );
```

`patchmark_record_updates` turns the update log's recording off, `patchmark_log_keep` changes how many updates are kept (500), and `patchmark_notify_recipients` changes who is emailed about an update with serious findings (an empty array sends nothing).

```php
add_filter( 'patchmark_notify_recipients', function ( $to, $record ) {
	$to[] = 'security@example.com';
	return $to;
}, 10, 2 );
```

**REST routes** (all under `patchmark/v1`, for users who can `update_plugins`, except preferences):

| Route | Does |
| --- | --- |
| `POST /review` `{plugin, source: update\|original}` | Downloads, compares and returns a review |
| `POST /review` `{entry, source: entry}` | The full review of a recorded update of a WordPress.org plugin |
| `GET /log` `{page, per_page}` | A page of the update log, newest first, with counts for the whole log |
| `GET /log/<id>` | One recorded update with its findings, changelog and changed files |
| `DELETE /log` | Empties the update log |
| `POST /settings` `{notify?: each\|weekly\|off, precheck?: bool}` | How the admin is emailed about serious findings, and whether updates are checked in the background |
| `POST /ignore` `{plugin, id, ignored: bool}` | Sets a finding aside for one plugin, or flags it again |
| `POST /integrity` `{plugin}` | Checks one plugin against WordPress.org's checksums |
| `POST /preferences` `{theme: light\|dark}` | Saves the viewer theme for the current user |

**Translations.** `languages/patchmark.pot` is generated with `wp i18n make-pot . languages/patchmark.pot --exclude=node_modules,app,tests,scripts,languages` (the unminified `build/index.js` carries the viewer's strings). Translations are delivered by translate.wordpress.org.

**Engine checks**

`tests/check.php` builds an installed and an uploaded copy of a small plugin in a temporary folder (the upload with planted problems), runs the review and checks 115 results: counts, moves, whitespace, every finding type, API changes, changelog ranges, downgrades, identical copies, themes, the integrity labels and checksum comparison, the Markdown and unified diff WP-CLI prints, a hostile update that uses every hiding trick the scanner knows, who may call the REST routes, the cleanup of temporary folders, the background check of updates on offer (what is downloaded, the flags, the one email, findings set aside), and the update log with real upgrader runs (a failed update, a clean one, one with serious findings and its email, an install over an installed copy, a theme, paging, limits and the filters). The suspicious code is written at test time, so it never sits in the repository as PHP.

```bash
wp eval-file tests/check.php
```

## Development

The admin app is TypeScript and SCSS, built with `@wordpress/scripts`, the same setup as [Routemark](https://github.com/ClearanceClarence-Software/Routemark) and [Unified Blocklist](https://github.com/ClearanceClarence-Software/Unified-Blocklist). The build is not minified, so `build/` is readable as it ships.

```bash
npm install
npm start          # watch build while developing
npm run typecheck
npm run lint:js
npm run lint:css
npm test           # unit tests for the diff, patch and file-grouping code (tests/js)
npm run zip        # build + dist/patchmark-<version>.zip
```

PHP follows the WordPress Coding Standards; `phpcs.xml.dist` is included.

| Folder | What's in it |
| --- | --- |
| `src/` | PHP: capture and screen (`Plugin`), file listing (`Package`), comparison (`Comparison`), findings and API changes (`Review`), tokenizer scan (`CodeScan`), changelog (`Changelog`), the update log (`Recorder`, `Log`, `Notify`), flags before installing (`Precheck`, `Ignore`), plain words and status (`Advice`, `Status`, `Digest`) |
| `app/` | The viewer: React + TypeScript, with the diff and patch code in `app/lib` and the styles, one file per part, in `app/styles` |
| `build/` | Compiled viewer (generated, not committed) |
| `tests/` | Engine checks (`check.php`) and unit tests for the viewer's diff and patch code (`js/`) |
| `licenses/` | Font licenses (Bricolage Grotesque, Atkinson Hyperlegible Next and Mono, OFL) |
| `.wordpress-org/` | Icon, banners and screenshots for the plugin directory |

The repository doesn't hold `build/`, so GitHub's "Download ZIP" is not an installable plugin. Use the zip from `npm run zip`, or the one attached to a release.

## Brand

<img src=".wordpress-org/icon-128x128.png" alt="Patchmark icon" width="64" align="right">

Patchmark is a CC Software plugin, a sibling of [Routemark](https://github.com/ClearanceClarence-Software/Routemark) and [Unified Blocklist](https://github.com/ClearanceClarence-Software/Unified-Blocklist), and uses the same look. The name is one word with a capital P. In the wordmark, "Patch" is in the text color and "mark" is in blue, as in Routemark.

The mark is the CC Software hex well with a diff inside it: a removed line in red, an added line in green that ends in Routemark's marker, and an unchanged line in light blue. The well is always graphite, so the same mark works on light and dark backgrounds.

| | |
| --- | --- |
| Blue `#3B82F6` | Outer hex |
| Graphite `#16181B` | Hex well, banner background |
| Dark blue `#1E40AF` | "mark" on light backgrounds, marker center |
| Light blue `#93C5FD` | Unchanged line, "mark" on dark backgrounds |
| Red `#F87171` | Removed line |
| Green `#4ADE80` | Added line |

The review sits inside a core WordPress screen, so, like Routemark's light theme, it has no palette of its own: wp-admin's grays and the user's admin color scheme (`--wp-admin-theme-color`), with the usual green and red for additions and removals. A brand bar with the mark, wordmark and version tops the review, as Routemark's top bar does.

The wordmark is set in Bricolage Grotesque. Everything else uses Atkinson Hyperlegible Next, and code uses Atkinson Hyperlegible Mono, which keeps `l`, `I`, `1`, `O` and `0` apart; that matters when a change is one character. All three are bundled under the OFL.

Patchmark was called Upload Diff during development. Same plugin, new name.

## Credits

Bricolage Grotesque (Copyright 2022 The Bricolage Grotesque Project Authors) and Atkinson Hyperlegible Next and Mono (Copyright 2020-2024 The Atkinson Hyperlegible Next / Mono Project Authors), all under the SIL Open Font License 1.1. Bundled in `build/fonts`, licenses in `licenses/`. Served from the plugin folder, never from Google.

Syntax highlighting is [Prism](https://prismjs.com) (MIT), bundled. Each version of a file is highlighted as a whole, so comments and strings that span several lines are colored correctly, and the colors are then merged with the word-level change marks. Files over 400 KB, or with lines over 3,000 characters (minified bundles), are shown without colors.

The line diff is Eugene W. Myers' O(ND) algorithm ("An O(ND) Difference Algorithm and Its Variations", 1986).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

Made by [CC Software](https://github.com/ClearanceClarence-Software).
