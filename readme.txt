=== Patchmark ===
Contributors: cccode
Tags: plugin update, diff, security, integrity, code review
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See what a plugin or theme zip, or an update, changes before it replaces the installed copy. Check plugins against WordPress.org.

== Description ==

When you upload a zip for a plugin or theme that is already installed, WordPress shows a small table (name, version, author, requirements) and a button to replace it. Patchmark takes over that screen and turns it into a proper review, with Cancel and Replace in its top bar. When there are serious findings, Replace takes a second click.

The same review is available in three more places:

* **Updates from WordPress.org.** Every update row on the Plugins screen gets a **Review the changes first** link. Patchmark downloads the update, compares it with what you have, and puts **Update** in its top bar.
* **Integrity check.** Tools › Patchmark checks installed plugins against the checksums WordPress.org publishes for every version it hosts, and lists files that were modified, added or deleted since installation. **See what changed** opens a full review of your copy against WordPress.org's original.
* **WP-CLI.** `wp patchmark diff`, `wp patchmark update` and `wp patchmark check` print the same findings as a table, JSON or Markdown, and exit with status 1 on serious findings, for deploy scripts and CI.

= Review =

Everything worth a second look, most serious first, each linked to the exact file and line:

* **Header changes**: older version than installed, same version with different files, a different plugin name or author, a new **Update URI** (future updates would come from somewhere else), new requirements, missing required plugins, a renamed main file (the plugin would be deactivated), a changed text domain.
* **Unusual files**: .htaccess and .user.ini, PHP files with odd extensions (.phtml, .phar, image.jpg.php), PHP in image or font folders, PHP code hidden inside an image or other file that isn't PHP, executables and shell scripts, bundled archives.
* **Risky code** that is new in the upload: eval and decode-and-run, shell commands, includes and unserialize of request data, includes of files that aren't PHP, functions named by the request or held in a variable, long encoded strings, names hidden in \x escapes, chr() chains or glued-together strings, minified PHP, code that creates users or roles or grants capabilities, browser beacons, new outgoing requests, new web addresses and bare IP addresses.
* **What it adds to the site**: new scheduled events, database tables and admin screens.
* **Themes**: a parent theme that isn't installed, a changed parent theme, and whether the theme (or its parent) is the one visitors see.

PHP is read with the tokenizer, so `$db->exec()` or "eval" in a comment is not mistaken for the real thing, and only code that was not in the installed copy of the same file is reported.

= Files =

* A folder tree of every added, removed, modified, moved and whitespace-only file, with line counts.
* Split or unified diffs with syntax highlighting (PHP, JavaScript, TypeScript, CSS, SCSS, JSON, HTML, YAML, SQL, Markdown and more), word highlights, folded context you can expand, and an option to ignore whitespace.
* Before and after previews for images.
* Filter by name or status, search inside the changed files, and step through files with j and k.
* **Download .patch**: a git-style patch of the text changes that `git apply` applies to the installed copy.

= Changelog =

The entries from readme.txt (or CHANGELOG.md) between the installed and the uploaded version, plus the Upgrade Notice for the new version. For a downgrade, the entries you would give up.

= API changes =

Functions, classes, public methods, hooks, REST routes, shortcodes, post types, blocks, scheduled events, admin screens, database tables, options and capabilities the new version adds or removes, plus Composer libraries that are added, removed or updated. Removed names are what breaks themes, snippets and other plugins that rely on them.

= Export =

Save any review as an HTML report (opens in any browser, prints to PDF), as Markdown for a ticket or pull request, or as a .patch. It is built in your browser from what is already on the page.

= Dark theme =

One click in the top bar. The choice is saved for your user and applies on every screen Patchmark shows.

= Light =

Nothing runs on the front end. On the upload screen Patchmark only steps in when the plugin or theme is already installed, and only files that changed are read. Reviews are never stored: leaving the page discards them. The only thing saved is your light or dark choice, as user meta.

A clean review is not a guarantee. Only install code from sources you trust.

== Installation ==

1. Install and activate Patchmark.
2. Upload a zip of a plugin or theme you already have installed (**Plugins › Add New › Upload Plugin**, or **Appearance › Themes › Add New › Upload Theme**), or click **Review the changes first** next to a plugin update.
3. Read the review, then choose **Replace** or **Update**, or **Cancel**, in its top bar.
4. To check installed plugins against WordPress.org, go to **Tools › Patchmark**.

== Frequently Asked Questions ==

= Can I try it without a zip? =

Yes. Tools › Patchmark › **See a sample review** builds a review of a made-up plugin's update in a temporary folder and removes it again. Nothing is installed. The **Live Preview** button on this page opens the same sample in WordPress Playground.

= Where do I learn what everything does? =

Tools › Patchmark › **Guide** (the question mark on that screen, or the Guide link under Patchmark on the Plugins screen) explains each part. On any review, the question mark in the top bar starts a short tour of the screen you're looking at.

= Where are the settings? =

There are none. The review appears on the upload screen when it has something to compare, and the integrity check is under Tools › Patchmark.

= Does it work for themes? =

Yes, for theme zips you upload. Update reviews and the integrity check are for plugins, since WordPress.org only publishes checksums for plugins.

= Which plugins can the integrity check verify? =

Plugins hosted on WordPress.org, at a version WordPress.org still has. Premium plugins and plugins from GitHub show as "can't check"; review their updates by uploading the zip.

= How do I use it from the command line? =

    wp patchmark diff woocommerce ~/woocommerce.9.4.0.zip
    wp patchmark diff ./old-folder ./new.zip --format=markdown > review.md
    wp patchmark update akismet --fail-on=warn
    wp patchmark check --all --diff

Each side of `diff` can be a folder, a zip, or the folder name of an installed plugin or theme. `--format` is table, json or markdown. The commands exit with status 1 when there are serious findings (or, for `check`, changed plugins).

= How large a plugin can it handle? =

Plugins with up to 20,000 files. A plugin like Formidable Forms (about 1,800 files, 29 MB) is compared in well under a second. Files over 512 KB, and anything past 8 MB of changed text, are compared and checked but their contents are not shown, to keep the page light.

= Is the code check a malware scanner? =

No. It points at changes worth reading. It can't prove a plugin is safe, and it reports things that are normal in some plugins (a membership plugin creates users).

== Screenshots ==

1. The review: what changes, most serious first, linked to files and lines.
2. The file browser with a split diff and word highlights.
3. Changelog entries between the two versions, with the upgrade notice.
4. API changes: removed and added functions, hooks and routes, and bundled libraries.
5. Tools › Patchmark: installed plugins checked against WordPress.org's checksums.
6. Reviewing an update from WordPress.org before installing it, in the dark theme.
7. The guided tour, here on the sample review.
8. The guide under Tools › Patchmark › Guide.

== External services ==

Patchmark makes requests only when you ask it to, with a click or a WP-CLI command:

* **Review the changes first** downloads the update package WordPress has already found for that plugin, from the same address WordPress would install it from. For plugins hosted on WordPress.org that is `https://downloads.wordpress.org/`. For a plugin with its own updater (most premium plugins) it is that vendor's server, and the address may carry your license key, exactly as it does when WordPress installs the update. Patchmark adds nothing to the request.
* **Check** and **Check all plugins** on Tools › Patchmark download the checksum list for each plugin's installed version from `https://downloads.wordpress.org/plugin-checksums/<slug>/<version>.json`.
* **See what changed** downloads WordPress.org's zip of the installed version from `https://downloads.wordpress.org/plugin/<slug>.<version>.zip`.

Plugins that are not from WordPress.org are never looked up there: the check says so and sends nothing.

The requests to WordPress.org carry the plugin slug and version in the address, and the headers WordPress sends with every request it makes (including your site's address in the user agent). Nothing about your site's content or users is sent. WordPress.org's terms of service: https://wordpress.org/about/tos/ and privacy policy: https://wordpress.org/about/privacy/

== Development ==

The files in build/ are compiled from TypeScript and SCSS but not minified, so you can read them as they are.

The source code and build setup are on GitHub: https://github.com/ClearanceClarence-Software/Patchmark

To build it yourself you need Node 20 or newer:

    npm ci
    npm run build

`npm run zip` makes the same plugin zip that's published here.

== Credits ==

Patchmark bundles the Bricolage Grotesque font (Copyright 2022 The Bricolage Grotesque Project Authors) and the Atkinson Hyperlegible Next and Atkinson Hyperlegible Mono fonts (Copyright 2020-2024 The Atkinson Hyperlegible Next / Mono Project Authors), all licensed under the SIL Open Font License 1.1. The license texts are in the licenses/ folder. The fonts are served from the plugin folder, not from Google.

Syntax highlighting uses Prism (https://prismjs.com), MIT license, bundled with the plugin.

== Changelog ==

= 1.2.1 =
* Security: every folder in the new copy is now compared. Folders named like working-copy clutter (node_modules, .git, .idea and others) used to be skipped, so code placed there was not shown or scanned. They are now only left out of the installed copy, and only when the new copy has no such folder. The integrity check skips nothing.
* New checks: PHP code inside an image or another file that isn't PHP, includes of such files or of an address, functions named by the request, functions held in a variable and fed request data, function names glued together from strings, callbacks passed to call_user_func() and similar, and bare IP addresses.
* New checks: file_get_contents(), fopen() and curl_init() with an address count as outgoing requests; fwrite(), unlink(), rename() and copy() count as file changes.
* Fixed: the integrity check no longer compares a plugin that isn't from WordPress.org with a WordPress.org plugin that happens to use the same folder name.
* Fixed: the .patch download left out a file whose only change was the newline at its end.
* Changed: the integrity check uses SHA-256 when WordPress.org provides it.
* Changed: temporary folders are removed when a request times out or fails, and leftovers are swept up after an hour.
* Changed: large plugins get more time and memory to compare.
* Changed: an error in one file or tab no longer blanks the whole review.
* Changed: deleting Patchmark removes each user's saved light or dark theme.
* Changed: the status for a moved file is called Renamed everywhere, matching its R badge.

= 1.2.0 =
* New: a guide under Tools › Patchmark › Guide that explains every part of Patchmark.
* New: a guided tour of the review. Start it with the question mark in the top bar, or from the guide on the sample review.
* New: the sample review is a much fuller example: a major update with renamed and removed functions, hooks and shortcodes, a new block, REST route and libraries, and the kind of changes Patchmark exists to catch.
* New: blocks registered from block.json are listed in API changes.
* Changed: the header comparison lists changed fields first, as old → new with a tag (Upgrade, Downgrade, Raised, Lowered, Added, Removed, Changed), and folds the unchanged ones away.
* Changed: new solid file status badges, easier to tell apart in both themes. The file tree shows the letter (A, M, D, R, W), the diff header shows letter and word (A | Added), and the file filters are color-coded tags.
* Fixed: the Export and theme buttons in the top bar line up with the other buttons.

= 1.1.0 =
* New: themes. Uploading a zip for an installed theme gets the same review, with checks for a missing or changed parent theme and the active theme.
* New: review updates from WordPress.org before installing them, from a link in each update row on the Plugins screen.
* New: Tools › Patchmark checks installed plugins against WordPress.org's checksums, and compares a changed plugin with WordPress.org's original.
* New: WP-CLI commands `wp patchmark diff`, `update` and `check`, with table, JSON and Markdown output and an exit status for CI.
* New: export a review as an HTML report or Markdown, next to the .patch download.
* New: dark theme, saved per user.
* New checks: names hidden in escapes or chr() chains, minified PHP, preg_replace /e, strrev, add_cap(), navigator.sendBeacon(), and new scheduled events, database tables and admin screens.
* API changes now also list scheduled events, admin screens, database tables, options and capabilities.
* New: a sample review under Tools › Patchmark, and a Live Preview in WordPress Playground.
* A translation template is included, ready for translate.wordpress.org.

= 1.0.0 =
* First release: takes over the "already installed" upload screen with a review, a file browser with split and unified diffs, the changelog in between and API changes.
