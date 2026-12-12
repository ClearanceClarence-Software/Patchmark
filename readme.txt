=== Patchmark – Update Review, File Diff & Integrity Check ===
Contributors: cccode
Tags: security, updates, diff, compare, integrity
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Flags risky plugin updates before you install them: file diff, changelog and code review, a log of every update, and a file integrity check.

== Description ==

**See what a plugin update changes before you install it.** Patchmark compares the new version of a plugin or theme with the one on your site and shows every changed file as a diff, the changelog between the two versions, and any new code that deserves a second look. It also checks whether the files of your installed plugins have been modified, using the checksums WordPress.org publishes.

Use it to:

* **Get warned about risky updates.** Patchmark checks each update from WordPress.org in the background and says what it found right next to the update, before you click.
* **Review plugin updates before updating.** Every update on the Plugins screen gets a **Review the changes first** link.
* **Compare two versions of a plugin or theme.** Upload a zip of something already installed and get a full file comparison in place of WordPress's small "replace current with uploaded" table.
* **Keep a log of every update.** Automatic and one-click updates are compared as they install, with an email when one has serious findings.
* **Check plugin file integrity.** Find files that were modified, added or deleted since installation, the usual sign of a hacked site or a forgotten hotfix.
* **Vet premium and custom plugins.** Zips from a vendor, a marketplace or GitHub get the same review as updates from WordPress.org.
* **Automate update checks.** WP-CLI commands for deploy scripts and CI.

No account, nothing to set up, and nothing on the front end.

= Updates are flagged before you install them =

When WordPress finds a plugin update, Patchmark checks it in the background: it downloads the new version from WordPress.org, compares it with your installed copy, and shows the result where you update:

* On the **Plugins** screen, in the update notice itself: "Patchmark found 2 serious things to read in this update", or "Patchmark checked this update and found nothing unusual".
* On **Dashboard › Updates**, as a notice listing the updates that deserve a look.
* By **email** to the site's admin address when an update has serious findings, once per version.

It only warns. No update is held back, and automatic updates install as usual. Plugins with their own update server are not downloaded ahead of time; their review starts when you click.

A plugin that has a good reason for code that looks alarming would be flagged at every release. **Don't flag this again for this plugin** on a finding turns it into a note for that plugin, and **Flag it again** undoes it. Changes to the header, such as a new update source or a different author, are always flagged.

= Review plugin updates before you install them =

Click **Review the changes first** next to any plugin update. Patchmark downloads the update package, compares it with your installed copy and opens the review with **Update** in the top bar. When there are serious findings, updating takes a second click.

= Compare a plugin or theme zip with the installed version =

Upload a zip under **Plugins › Add New › Upload Plugin** or **Appearance › Themes › Add New › Upload Theme**. When that plugin or theme is already installed, Patchmark turns WordPress's comparison screen into a review, with **Replace** and **Cancel** in the top bar. This works for upgrades, downgrades and rollbacks, and for premium plugins and themes.

= A verdict in plain words =

You don't have to read code to use Patchmark. Every review opens with one of three verdicts: **Looks like a normal update**, **Worth a look before updating**, or **Ask a developer before updating**, with a sentence on why. Each finding then says what to do: when that kind of code is normal, when it isn't, and who to ask. For plugins from WordPress.org there is a link to the plugin's support forum, and Export › Markdown gives you the findings to paste there.

The same verdict shows on the Plugins screen, on Dashboard › Updates, in a dashboard widget, in Site Health and in the emails.

= File diff viewer =

* A folder tree of every added, removed, modified, renamed and whitespace-only file, with line counts.
* Side-by-side (split) or unified diff with syntax highlighting for PHP, JavaScript, TypeScript, CSS, SCSS, JSON, HTML, YAML, SQL, Markdown and more.
* Word-level highlights, folded context you can expand, and an option to ignore whitespace.
* Before and after previews for images.
* Filter by name or status, search inside the changed files, and step through files with j and k.
* A summary in words ("11 files changed: 5 with code changes, 1 style, 1 image…"), with built and bundled files folded away.
* Mark files as viewed, with a progress bar, and jump from finding to finding with **Next finding**.

= Security review of new code =

Patchmark lists what is worth reading, most serious first, each finding linked to the exact file and line:

* **Suspicious code** that is new in this version: eval and decode-and-run, shell commands, includes and unserialize of request data, functions named by the request, obfuscated names, long encoded strings, PHP hidden inside an image or another file that isn't PHP.
* **New behavior**: code that creates users or roles or grants capabilities, new outgoing requests, new web addresses and bare IP addresses, browser beacons, file writes.
* **Unusual files**: .htaccess and .user.ini, PHP with odd extensions (.phtml, .phar, image.jpg.php), PHP in image or font folders, executables, shell scripts, bundled archives.
* **Header changes**: an older version than installed, the same version with different files, a different name or author, a new **Update URI** (future updates would come from somewhere else), new requirements, a renamed main file.
* **What it adds to the site**: new scheduled events (cron), database tables and admin screens.
* **Themes**: a missing or changed parent theme, and whether the theme is the one visitors see.

PHP is read with the tokenizer, so `$db->exec()` or "eval" in a comment is not mistaken for the real thing. Only code that was not in the installed copy of the same file is reported, which keeps the list short.

= Changelog between versions =

The entries from readme.txt or CHANGELOG.md between your version and the new one, plus the Upgrade Notice. For a downgrade, the entries you would give up.

= API and breaking changes =

Functions, classes, public methods, hooks (actions and filters), REST routes, shortcodes, post types, blocks, options and capabilities the new version adds or removes, plus Composer libraries that were added, removed or updated. Removed names are what breaks themes, snippets and other plugins that rely on them.

= Update log: every update, reviewed as it installs =

Most updates are never read first: they install automatically, in bulk, or with one click. Patchmark compares every plugin and theme update with the copy it replaces, in the moment WordPress installs it, and keeps the result under **Tools › Patchmark › Update log**:

* When it was updated, from which version to which, and how: automatically, by hand, with WP-CLI or from an uploaded zip.
* The findings, the changelog entries and the list of changed files.
* An email to the site's admin address when an update has serious findings: right away, as one summary a week, or never.
* **See the full diff** for plugins from WordPress.org: both versions are downloaded again and opened as a complete review.

There is nothing to configure. The log keeps the newest 500 updates and never stores file contents.

= Plugin file integrity check =

**Tools › Patchmark** verifies installed plugins against the official WordPress.org checksums (SHA-256 or MD5) and lists files that were modified, added or are missing. **See what changed** opens a diff of your copy against the original from WordPress.org, so you can see exactly what was altered.

= WP-CLI =

`wp patchmark diff`, `wp patchmark update` and `wp patchmark check` print the same findings as a table, JSON or Markdown, and exit with status 1 on serious findings. `wp patchmark log` prints the update log, and `wp patchmark precheck` checks the updates on offer right now.

= Export and share =

Save a review as an HTML report (opens in any browser, prints to PDF), as Markdown for a ticket or pull request, or as a git-style .patch that `git apply` applies to the installed copy.

= Also included =

* A dark theme, saved per user.
* A sample review and a guided tour, so you can try everything without a zip. The **Live Preview** button on this page opens it in WordPress Playground.
* Translation-ready.

= Light and private =

Nothing loads on the front end. Patchmark only steps in when there is something to compare, and only files that changed are read. Full reviews are never stored: leaving the page discards them. What is saved in your database is the update log and the result of checking each update on offer (findings and file names, never file contents), the findings you set aside, two on/off settings, and your light or dark choice. All of it is removed when you delete the plugin.

A clean review is not a guarantee. Only install code from sources you trust.

== Installation ==

1. Install and activate Patchmark.
2. Upload a zip of a plugin or theme you already have installed (**Plugins › Add New › Upload Plugin**, or **Appearance › Themes › Add New › Upload Theme**), or click **Review the changes first** next to a plugin update.
3. Read the review, then choose **Replace** or **Update**, or **Cancel**, in its top bar.
4. To check installed plugins against WordPress.org, go to **Tools › Patchmark**.

== Frequently Asked Questions ==

= How do I see what changed in a plugin update? =

Go to the Plugins screen and click **Review the changes first** under the update notice. You get the changed files as a diff, the changelog between the two versions, and a list of new code worth reading. Then click **Update**, or leave the page to skip the update.

= How do I check whether a plugin's files have been modified or hacked? =

Go to **Tools › Patchmark** and click **Check all plugins**. Each plugin from WordPress.org is compared with the official checksums for its version. Changed plugins list the modified, added and missing files, and **See what changed** shows the differences line by line.

= Can I compare two versions of a plugin without installing either? =

Yes, with WP-CLI: `wp patchmark diff old.zip new.zip`. Each side can be a zip, a folder, or the folder name of an installed plugin or theme.

= Does it work with premium plugins and themes? =

Yes. Upload the new zip under Plugins › Add New (or Appearance › Themes › Add New) and Patchmark compares it with the installed copy. Premium plugins with their own updater usually get the **Review the changes first** link too, as long as WordPress has a download for the update. Only the integrity check needs WordPress.org, since that is where the checksums come from.

= Can I use it to roll back or downgrade a plugin safely? =

Patchmark shows what a downgrade would change and which changelog entries you would give up before you replace the installed copy. Replacing the files is done by WordPress, as usual.

= How do I see what an automatic update changed? =

Open **Tools › Patchmark › Update log**. Every update since Patchmark was activated is listed with its findings, changelog and changed files. For plugins from WordPress.org, **See the full diff** shows the changes line by line.

= Will I be warned before I install a risky update? =

Yes. Updates from WordPress.org are checked in the background as soon as WordPress finds them. The Plugins screen and Dashboard › Updates then say what was found, and the site's admin address gets an email when an update has serious findings, such as code that decodes and runs text or a new update source. Turn the check off, or choose between an email right away, one summary a week and no email, under Tools › Patchmark › Settings. The `patchmark_notify_recipients` filter changes who is emailed.

= Does Patchmark block updates? =

No. It warns and leaves the decision to you. Automatic updates install as usual, and are recorded in the update log with what they changed.

= A plugin I trust is flagged at every update. Can I stop that? =

Yes. Open the review and click **Don't flag this again for this plugin** on the finding. It stays listed as a note, but no longer counts as a warning for that plugin. Header changes, such as a new update source, can't be set aside.

= Does it slow down my site? =

No. Nothing loads on the front end, and in wp-admin Patchmark only runs on its own screens. Comparing an update as it installs adds about a second for a large plugin.

= Can I try it without a zip? =

Yes. Tools › Patchmark › **See a sample review** builds a review of a made-up plugin's update in a temporary folder and removes it again. Nothing is installed. The **Live Preview** button on this page opens the same sample in WordPress Playground.

= Where do I learn what everything does? =

Tools › Patchmark › **Guide** (the question mark on that screen, or the Guide link under Patchmark on the Plugins screen) explains each part. On any review, the question mark in the top bar starts a short tour of the screen you're looking at.

= I'm not a developer. Is this for me? =

Yes. The top of every review tells you in plain words whether the update looks normal, deserves a look, or should be shown to a developer first, and each finding says what to do about it. You never have to open the Files tab.

= Where are the settings? =

There are two, under Tools › Patchmark › Settings: checking updates ahead of time, and how often you are emailed. The review appears on the upload screen when it has something to compare, and the integrity check and the update log are under Tools › Patchmark.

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
9. The update log: every update compared as it installed, here one with serious findings.
10. The Plugins screen: each update flagged with what Patchmark found, before you install it.

== External services ==

One thing happens in the background, and you can turn it off:

* **Checking updates before they are installed.** When WordPress has found plugin updates, Patchmark downloads each update package that comes from `https://downloads.wordpress.org/` and compares it with the installed copy. These are the same files WordPress itself downloads when it installs the update. Packages from any other server (plugins with their own updater) are never downloaded ahead of time. The checkbox under Tools › Patchmark › Settings turns this off.

Everything else happens only when you ask, with a click or a WP-CLI command:

* **Review the changes first** downloads the update package WordPress has already found for that plugin, from the same address WordPress would install it from. For plugins hosted on WordPress.org that is `https://downloads.wordpress.org/`. For a plugin with its own updater (most premium plugins) it is that vendor's server, and the address may carry your license key, exactly as it does when WordPress installs the update. Patchmark adds nothing to the request.
* **Check** and **Check all plugins** on Tools › Patchmark download the checksum list for each plugin's installed version from `https://downloads.wordpress.org/plugin-checksums/<slug>/<version>.json`.
* **See what changed** downloads WordPress.org's zip of the installed version from `https://downloads.wordpress.org/plugin/<slug>.<version>.zip`.

* **See the full diff** in the update log downloads the two versions of that plugin from `https://downloads.wordpress.org/plugin/{slug}.{version}.zip`. It is only offered for plugins from WordPress.org.

Recording an update in the update log sends nothing anywhere: it compares the files WordPress has already downloaded. The email about serious findings is sent by your own site, like every other WordPress email.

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

= 1.3.0 =
* New: the update log. Every plugin and theme update is compared with the copy it replaces as WordPress installs it, whether it runs automatically, by hand, from WP-CLI or from an uploaded zip. Tools › Patchmark › Update log lists each one with its findings, changelog and changed files.
* New: an email to the site's admin address when an update has serious findings, with a link to the record. Choose between right away, one summary a week and never under Settings; the `patchmark_notify_recipients` filter changes who gets it.
* New: "See the full diff" on a recorded update of a WordPress.org plugin downloads both versions again and opens the complete review.
* New: `wp patchmark log` prints the update log as a table or JSON.
* New: updates are flagged before you install them. Plugin updates from WordPress.org are checked in the background, and the Plugins screen, Dashboard › Updates and Tools › Patchmark say what was found. An email goes out once per version when an update has serious findings. It only warns; no update is held back.
* New: "Don't flag this again for this plugin" turns a finding into a note for that plugin, for code you have read and accept. Header changes are always flagged.
* New: `wp patchmark precheck` checks the updates on offer now.
* New: filters `patchmark_record_updates` (turn recording off), `patchmark_log_keep` (how many updates are kept, 500 by default), `patchmark_precheck_enabled` and `patchmark_precheck_package` (which packages are downloaded ahead of time).
* New: a plain verdict at the top of every review: "Looks like a normal update", "Worth a look before updating" or "Ask a developer before updating". The flags and emails use the same words.
* New: every finding says what to do: when it is normal, when it is not, and who to ask. Reviews of WordPress.org plugins link to the plugin's support forum.
* New: a welcome notice after activation, a dashboard widget, and a Site Health test, so you don't have to know where Patchmark's screens are.
* New: tabs across Patchmark's screens (Plugin check, Update log, Settings, Guide), and a Settings screen.
* New: the Files tab says what changed in words, folds built and bundled files away, marks files as viewed with a progress bar, and steps through the findings with "Next finding".
* Fixed: the "Update to …" button on an update review led to an error page instead of installing the update.
* Changed: Patchmark now stores data: the update log and the results of the background check in two tables of its own, and a few options. All of it is removed when the plugin is deleted.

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
