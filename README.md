# Media Usage Checker

**Version:** 1.11.0

WordPress plugin (PHP ≥ 7.4, WordPress ≥ 5.8). Lists all media that are not attached to a post and shows **where each file is still used**. The **scan is strictly read-only**. Files are only changed on an explicit click: first into a **quarantine** (restorable), then optionally deleted permanently. Moving old, unused media can optionally run automatically (see “Access date”); nothing is ever deleted automatically.

## Installation

1. Upload the ZIP under *Plugins → Add New → Upload Plugin* (or copy the folder `wp-media-usage-checker` to `wp-content/plugins/`).
2. Activate it.
3. Open *Media → Usage Checker* and **start the scan**.

If you are upgrading from the old folder `medien-verwendungspruefer`, deactivate and delete that version first; your settings and the quarantine are kept.

## What is searched?

| Source | Examples |
| --- | --- |
| Posts, pages, custom post types | content, excerpt, Enfold layout builder shortcodes, Gutenberg blocks, custom CSS |
| Post meta | featured image, Enfold layout builder data, ACF/plugin fields |
| Options | Enfold theme options, `theme_mods_*`, widgets, site icon, SEO plugins |
| Term meta | category / product category images |
| User meta | avatars |
| Frontend (optional) | rendered output of all public pages, term/author/date/post-type archives and the stylesheets found there (incl. `@import`), so media used only by theme or plugin output are found; own host only, publicly visible content only, no JavaScript rendering |

References are recognized by **file name/URL** (including size variants such as `-300x200`, `-scaled`, `@2x`, `image.jpg.webp`) and by **attachment ID** (`wp-image-123`, `"id":123`, `attachment='123'`, `ids="1,2,3"`, featured image and more).

## Limits

The optional frontend scan (checkbox before the scan) fetches pages via HTTP, so it is slower and cannot see content behind a login or Basic Auth; failed requests are counted in the summary. Filters: `mvp_frontend_request_args`, `mvp_frontend_is_local_url`.

“No usage found” is a **hint, not proof**. Not detected: references from theme/plugin files, from external sites, from newsletters, or files that exist only on the server. Always take a backup before deleting and check candidates on the frontend first. Matching by file name ignores the directory, so same-named files from different month folders both count as “used” (a false alarm in the safe direction).

## Quarantine

Recommended workflow: **backup → scan → candidates to quarantine → test the site for a few days → delete permanently**.

- Selected candidates are moved (original, all sizes, `original_image`, backup sizes and existing WebP/AVIF companions) to `wp-content/uploads/mvp-quarantine/<ID>/…`, locked via `.htaccess`. The media library entry stays in the database.
- *Restore selection* moves everything back; nothing is overwritten if the target path is taken. *Delete selection permanently* removes the entry and the quarantine files and **cannot be undone**; it only works for media in quarantine.
- **Duplicates:** several library IDs pointing to the same file form a group. The file is moved once and the group is restored or deleted together. If one of the IDs is still used or attached, the file is **not** moved.
- Only media that counted as “not attached” without usage in the last scan are moved. Rescan after larger changes to the site. The quarantine folder is **not** removed on uninstall: restore or delete first.

## Access log analysis

Shows whether files are still requested – for example by podcast apps, newsletters or other sites. Download the access logs from your host (Apache/nginx combined format; `.log`, `.txt` or `.gz`), choose them under “Access log (optional)” and click “Analyze log”. The table gets a sortable, filterable “Requests” column. Logs are read **in the browser**; only aggregated rows (path, referrer host, bot yes/no, count, period) go to the server. No IP addresses, user agents or full referrer URLs are stored.

**Download, then delete:** in the quarantine view this button packs the selected media (originals, sizes, backups) into a ZIP (max. 500 per download, needs the PHP `zip` extension), starts the download and asks once more before permanently deleting. If the download does not start, nothing is deleted.

## Non-movable media

Two kinds of candidates cannot be selected and are skipped by “Select all” and by the automatic run: **duplicate of #X** (the same file belongs to an entry that is attached or used) and **file missing** (the entry exists, the file does not). *Delete entry only* (per row) or *Delete non-movable entries (N)* removes just the library entry; for duplicates the shared file is kept. This is permanent (no quarantine step).

## UpdraftPlus

If UpdraftPlus is active, the result area offers a button that starts a backup of the **uploads folder only** (recommended before permanently deleting media). It runs in the background via WP-Cron with your UpdraftPlus storage settings; progress and result are shown by UpdraftPlus. You can also exclude the quarantine folder from UpdraftPlus backups there.

## Access date and automatic cleanup

Adds the question “when was the file last accessed?”. Settings: threshold in months (default 12) and date basis (newest of access/modification time, atime only, mtime only, or upload date). The result list gets a sortable “Last access” column and an “Access” filter. The optional **automatic run** (WP-Cron, daily or weekly) scans server-side in resumable steps (strict mode) and moves at most “Max. files per run” media without usage and with a last access before the threshold to quarantine.

Access times are not reliable everywhere: servers with `noatime` keep old dates (the box warns via a sample), backups/virus scanners refresh dates, and behind a CDN the origin server does not see reads. Choose “modification date” or “upload date” in those cases, or use the access log analysis.

## Options

- **Include revisions:** also search revisions (more thorough, slower).
- **Strict mode:** treats every number in meta/options as a possible media ID (more hits, more false alarms).

## Updates

The plugin checks this repository for new releases via the bundled [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) (backend and cron only). Optional: `define( 'MVP_GITHUB_TOKEN', 'github_pat_...' );` in `wp-config.php` against rate limits.

## Languages

English (source), German, Danish, Italian, French, Spanish, Portuguese (Brazil), Dutch, Polish, Japanese, Chinese (`languages/`).

## Versioning

[Semantic Versioning](https://semver.org/) (`major.minor.patch`). The version is set by hand in the plugin header, `MVP_VERSION`, this file, `wp-media-usage-checker.md` and all readmes; `./release.sh` only reads it, checks consistency and publishes. More in [wp-media-usage-checker.md](wp-media-usage-checker.md).

## Uninstall

Deleting the plugin removes the stored scan data and settings (`mvp_index`, `mvp_refs`, `mvp_state`, `mvp_version`, `mvp_logstats`, `mvp_settings`, `mvp_auto_progress`, `mvp_auto_last`) and the cron events. Files in `uploads/mvp-quarantine` are kept.

## License

GPL-2.0-or-later. The bundled Plugin Update Checker has its own license, see [lib/plugin-update-checker/license.txt](lib/plugin-update-checker/license.txt).
