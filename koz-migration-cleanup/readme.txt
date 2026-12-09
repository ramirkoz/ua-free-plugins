=== KOZ Migration & Cleanup ===
Contributors: ramirkz
Donate link: https://github.com/ramirkoz/ua-free-plugins#support-plugin-development
Tags: migration, cleanup, diagnostics, database, snapshot
Requires at least: 6.2
Tested up to: 7.2
Stable tag: 1.0.0
Requires PHP: 8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Find and safely remove data left by deleted plugins: tables, options, cron, autoload, with dry run and backup.

== Description ==

KOZ Migration & Cleanup inventories installed plugins, WordPress database tables, scheduled hooks and autoload size. It can export privacy-safe JSON snapshots, inspect likely plugin-related leftovers, and identify migration candidates such as placeholder pages, legacy attachment links and old slugs.

Every database table, option, scheduled event and post meta key is matched to its owner: WordPress core, an installed plugin, a plugin from the built-in signature catalogue, or a former UA FREE package (with its KOZ successor). Only data whose owner is not active can be cleaned.

Scans never change anything. Every cleanup is a plan: a dry run lists the exact targets, you make a backup file (JSON or gzip SQL), tick the confirmation and type DELETE. Each action is logged, and JSON backups can be restored with one click.

The plugin was originally developed for the UA FREE charitable foundation website, which became its first production and testing environment. The software is independently owned and maintained by Tony Kozyriev (`ramirkz`).

= Part of the KOZ Suite =

KOZ Migration & Cleanup is **one focused module of the broader KOZ Suite**, a family of independent WordPress plugins that share a common KOZ administration experience and visual identity.

Each KOZ plugin remains independently installable, so site owners can use only the modules they need or combine several modules into one toolkit.

Current public KOZ plugins:

* [KOZ SEO Core](https://wordpress.org/plugins/koz-seo-core/) — technical SEO, schema, sitemaps, AI discovery and OpenAI Vision image ALT.
* [KOZ Copy Actions](https://wordpress.org/plugins/koz-copy-actions/) — accessible copy-to-clipboard actions for selected WordPress content.
* [KOZ URL-Only Comment Spam](https://wordpress.org/plugins/koz-url-only-comment-spam/) — privacy-first local moderation for URL-only comment spam.
* [KOZ Static Translate](https://wordpress.org/plugins/koz-static-translate/) — AI-powered multilingual translation with Microsoft Azure AI Translator and static language routes.
* [KOZ Translate Diagnostics](https://wordpress.org/plugins/koz-translate-diagnostics/) — read-only health checks and privacy-safe diagnostic reports for KOZ Static Translate.
* [KOZ 404 Guard & URL Intelligence](https://wordpress.org/plugins/koz-404-guard/) — privacy-safe 404/410 diagnostics, controlled same-site redirects and URL intelligence.
* [KOZ Consent Manager](https://wordpress.org/plugins/koz-consent-manager/) — privacy-first visitor consent, optional script control and Google Consent Mode v2 synchronization.
* [KOZ Donate Stats & Conversions](https://wordpress.org/plugins/koz-donate-stats/) — local donation-journey analytics and consent-aware conversion events for WordPress.
* [KOZ Site Bridge](https://wordpress.org/plugins/koz-site-bridge/) — secure read-only WordPress diagnostics, controlled same-site probes and authenticated REST automation.
* KOZ Migration & Cleanup — privacy-safe inventory, ownership analysis and administrator-controlled cleanup.

= Main features =

* Database owners report: data of removed, inactive and unknown plugins grouped by owner, with sizes.
* Local signature catalogue of common plugins and of former UA FREE packages and their KOZ successors.
* The 50 largest options, autoload size and fragmented tables (more than 10 MB of unused space).
* Routine cleanup: expired transients, orphaned post/comment/term meta and relationships, oEmbed cache, old auto-drafts, old trash, extra revisions (the 5 newest are kept), spam and trashed comments.
* Safe cleanup flow: dry run with exact targets, JSON or step-by-step SQL backup, explicit confirmation, action log, restore.
* Turn off autoload for options of removed or inactive plugins; reversible.
* Cron events without a handler, grouped by owner.
* Old-slug redirects: checks what every old URL really returns, shows KOZ 404 Guard hits and, on confirmation, creates 301 rules in KOZ 404 Guard only for old URLs that return 404 or 410.
* Replace legacy `?attachment_id=` links with direct file URLs, in batches, after a backup; WordPress keeps a revision of every changed post.
* Compare the current site with an exported snapshot: plugins, tables, autoload and cron.
* Site Health test and the read-only `kozmig_public_status` filter.
* Privacy-safe environment snapshot export without option values or personal data.
* No telemetry and no remote services.

= Privacy =

Exports omit option values and personal data. The plugin does not add telemetry. The only network requests are the optional old-URL check, which requests your own site. Backup files are stored in `wp-content/uploads/koz-migration-backups` with web access denied.

= Support =

Developer support and charitable donations to UA FREE are displayed as separate optional destinations in the administration panel. No feature is restricted by payment.

== Installation ==

1. Upload and activate KOZ Migration & Cleanup.
2. Open KOZ Suite > Migration & Cleanup and review the Database tab.
3. If the former UA FREE Migration & Cleanup package is still active, deactivate it after checking the KOZ version.

== Frequently Asked Questions ==

= Does the plugin delete anything by itself? =

No. Scans are read-only. Data is removed only when you prepare a plan, make the backup, tick the confirmation and type DELETE.

= Can it remove data of an active plugin? =

No. Data of WordPress core, active plugins and shared libraries such as Action Scheduler is never offered for cleanup.

= How do I undo a cleanup? =

Open Backups & log. JSON backups (options, cron, meta, posts, comments, autoload) restore with one click. SQL backups of dropped tables are gzip files that you import with phpMyAdmin or WP-CLI.

= Will replacing attachment links change my posts? =

Yes, the post content changes, and WordPress keeps a revision. If KOZ Static Translate is active, changed posts may be translated again.

= Are option values or personal data included in exports? =

No. The exported inventory contains names, counts, sizes, status information and hashes, but not option values or personal data.

= Is this an official UA FREE foundation plugin? =

No. It originated from production work for the foundation website but is independently owned and maintained by Tony Kozyriev.

== Changelog ==

= 1.0.0 =
* New: database owners report with a local signature catalogue, including former UA FREE packages and their KOZ successors.
* New: the 50 largest options, autoload size and fragmented tables.
* New: safe cleanup with dry run, JSON or SQL backup, DELETE confirmation, action log and restore.
* New: routine cleanup of transients, orphaned meta, oEmbed cache, auto-drafts, trash, revisions and spam.
* New: autoload off for options of removed plugins, cron events without a handler.
* New: old-slug redirect check and 301 rules in KOZ 404 Guard; `?attachment_id=` link replacement.
* New: snapshot comparison, Site Health test, `kozmig_public_status` filter.
* Changed: faster SQL scanning of post content; activation no longer deactivates the former package.
* Changed: crypto-only support panel with corrected wallet addresses; Ukrainian translation.

= 0.9.7 =
* Updated WordPress compatibility metadata for WordPress 7.1.
* No functional changes.

= 0.9.5 =
* Added read-only placeholder-page detection for migration cleanup.
* Added privacy-safe inventory of legacy `?attachment_id=` links without exporting raw attachment IDs.
* Added a suggested old-slug redirect map based on WordPress `_wp_old_slug` history; automatic redirects remain disabled.
* Added migration-candidate counts to the Overview screen and environment snapshot.

= 0.9.4 =
* Moved plugin-owned PHP symbols, admin actions, cache keys, asset handles and JavaScript globals to the unique `kozmig / KOZMIG` prefix.
* Added the `ramirkz\kozmig` namespace and a plugin-specific KOZ Suite fallback menu identifier.
* Preserved the stable `koz-migration-cleanup` admin page and legacy package detection without changing scan or export behavior.
* Normalized the standalone support panel and prevented duplication when a shared KOZ support panel is already active.

= 0.9.3 =
* Removed the redundant About & Support tab.
* Kept the shared support panel below the functional tabs.
* Removed obsolete tab-only scripts and styles.

= 0.9.2 =
* Rebuilt the About & Support tab as a single compact WordPress-native panel.
* Removed duplicated support blocks and the extra shared footer on that tab.
* Added localized copy controls through enqueued assets.

= 0.9.1 =
* Rebranded the public package as KOZ Migration & Cleanup.
* Added KOZ Suite navigation and current package status detection.
* Added bundled runtime administration dictionaries for ten languages with English fallback.
* Preserved legacy internal identifiers required for migration compatibility.
* Moved administration styling and the shared support panel to enqueued assets.
* Added safe deactivation of the former package without deleting its files or data.

= 0.8.10 =
* Last stable release under the former UA FREE public branding.

== Upgrade Notice ==

= 0.9.7 =
WordPress 7.1 compatibility metadata update; plugin behavior remains unchanged.

= 0.9.5 =
Adds read-only legacy content and redirect-map diagnostics; no content or redirects are changed automatically.

= 0.9.4 =
Strict WordPress.org prefix re-audit release; scan and export behavior remains read-only.

= 0.9.3 =
Removes the duplicate support tab without changing scan data or settings.

= 0.9.2 =
Updates the About & Support layout without changing scan data or settings.

= 0.9.1 =
The public plugin folder and slug changed. Verify the KOZ package before removing the former UA FREE package.
