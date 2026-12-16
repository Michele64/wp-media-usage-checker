=== Media Usage Checker ===
Contributors: michelechesi
Tags: media, unused media, cleanup, media library, quarantine
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.11.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lists unattached media, shows where they are still used and optionally moves unused files to a quarantine.

== Description ==

Lists all media that are not attached to a post and shows where each file is still used (content, meta, options, Enfold and more). The scan is read-only; files are only changed on an explicit click.

* Quarantine: move candidates to a locked folder, restore them or delete them permanently.
* Access date and optional automatic cleanup of media that are unused and have not been accessed for X months (never deletes automatically).
* Access log analysis in the browser: shows whether media are still requested (no IP addresses or user agents are stored).
* Duplicates and entries without a file are recognized and protected.

“No usage found” is a hint, not proof. Always take a backup before deleting.

== Installation ==

1. Upload the ZIP under Plugins → Add New → Upload Plugin and activate it.
2. Open Media → Usage Checker and start the scan.
3. If you upgrade from the old folder medien-verwendungspruefer, deactivate and delete that version first; settings and quarantine are kept.

== Changelog ==

= 1.11.0 =
* New “Download, then delete permanently” button in the quarantine view: packs the selected media (originals, sizes and backups) into a ZIP, starts the download and asks once more before deleting.

= 1.10.1 =
* Before permanently deleting media, a hint reminds you to create an uploads backup first if UpdraftPlus is installed.

= 1.10.0 =
* If UpdraftPlus is active, a new button starts a backup of the uploads folder only (recommended before permanently deleting media). It runs in the background via WP-Cron with your UpdraftPlus storage settings; a link opens the UpdraftPlus page.

= 1.9.0 =
* Optional frontend scan: fetches all public post types, term/author/date archives and the stylesheets found there (including @import) and searches the rendered output for media. Finds media used only by theme or plugin output. The automatic cleanup repeats the frontend scan if the last manual scan used it.

= 1.8.2 =
* Added translations: Spanish, Portuguese (Brazil), Dutch, Polish, Japanese and Chinese (Simplified).

= 1.8.1 =
* Added a “Settings” link in the plugin list that opens the plugin page.

= 1.8.0 =
* Automatic updates via GitHub releases (Plugin Update Checker 6.x) with a localized “View details” popup; English is now the source language (German, Danish, Italian and French as translations); display name “Media Usage Checker”; slug, folder and text domain renamed to wp-media-usage-checker.

= 1.7.0 =
* Non-movable candidates (duplicates of used entries, missing files) are recognized and marked; new actions to delete only the entry; the automatic run skips them.

= 1.6.1 =
* The summary tiles are shown in one row on wide screens.

= 1.6.0 =
* The tile “Candidates” counts live only unused media not in quarantine; new tile “Quarantine size”.

= 1.5.0 =
* Merged with “Medien-Aufräumer”: access date, “Last access” column and filter, settings box and optional automatic run via WP-Cron (moves to quarantine only, never deletes).

= 1.4.0 =
* Option to exclude the quarantine folder from UpdraftPlus backups.

= 1.3.2 =
* Fix: large selections with duplicates no longer report “not a candidate” for media already moved via their duplicate group.

= 1.3.1 =
* Fix: “Select all” now selects all hits of the current filter; bulk actions run in batches of 25.

= 1.3.0 =
* Access log analysis (in the browser), “Requests” column and filter, additional warning before quarantine, CSV columns.

= 1.2.2 =
* Fix: duplicates are handled as a group when moving to quarantine; a file still used by another entry is no longer moved.

= 1.2.1 =
* Fix: clearer message with the expected path; missing files are marked “File missing”.

= 1.2.0 =
* Sortable table headers (server-side across all hits), keyboard accessible.

= 1.1.0 =
* Quarantine with restore and permanent delete, filter “In quarantine”, bulk actions, safety checks.

= 1.0.0 =
* First version: scan, filters, search, pagination, CSV export, read-only.

