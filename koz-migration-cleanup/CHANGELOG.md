# Changelog

## 1.0.0
- Database owners report: tables, options, cron and post meta grouped by owner (core, active, inactive, not installed, shared, unknown) using a local signature catalogue, including former UA FREE packages and their KOZ successors.
- The 50 largest options, autoload size, fragmented tables.
- Safe cleanup plans: dry run with exact targets, JSON or step-by-step gzip SQL backup, DELETE confirmation, action log, one-click restore of JSON backups.
- Routine cleanup categories: expired transients, orphaned post/comment/term meta and relationships, oEmbed cache, auto-drafts, old trash, revisions beyond 5, spam and trashed comments.
- Autoload off for options of removed or inactive owners; cron events without a handler.
- Old-slug redirect check (HEAD, no redirects followed) with KOZ 404 Guard hits; 301 rules created in KOZ 404 Guard on confirmation, only for old URLs that return 404/410. Fixed empty old URLs for non-Latin (percent-encoded) slugs.
- `?attachment_id=` link replacement in batches of 25 after a JSON backup.
- Snapshot comparison; Site Health test `kozmig_database`; `kozmig_public_status` filter.
- Content scans use SQL LIKE queries instead of loading every post.
- Activation no longer deactivates the former package; an admin notice is shown instead.
- Support panel: PayPal removed, wallet addresses corrected. Ukrainian translation of all new strings.

## 0.9.7
- Updated WordPress compatibility metadata for WordPress 7.1.
- No functional changes.

## 0.9.6

- Normalized WordPress.org `Tested up to` metadata from patch-level `7.0.4` to the accepted major.minor value `7.0`.
- No runtime behavior changes from 0.9.5.

## 0.9.5

- Added read-only placeholder-page detection.
- Added privacy-safe inventory of legacy `?attachment_id=` links without exporting raw attachment IDs.
- Added suggested old-slug redirect mappings from WordPress `_wp_old_slug` history; no redirects are created automatically.
- Added migration-candidate counts to the Overview screen and environment snapshot.

## 0.9.4

- Standardized plugin-owned runtime identifiers under `kozmig / KOZMIG` and `ramirkz\kozmig`.
- Preserved the stable admin page and read-only scanner behavior.
- Added a plugin-specific KOZ Suite fallback page and normalized support-panel fallback behavior.
- Removed obsolete shared runtime/global class definitions from this package.

## 0.9.3

- Removed the redundant About & Support tab.
- Kept the shared support panel below Overview and Environment.
- Removed obsolete tab-only scripts and styles.

## 0.9.2

- Rebuilt the About & Support tab as one compact, native WordPress panel.
- Removed the duplicated three-card section and suppressed the shared footer panel on this tab.
- Added localized copy controls without inline scripts or styles.

## 0.9.1

- KOZ public rebrand and current KOZ Suite integration.
- Ten runtime administration languages plus English fallback.
- Enqueued administration and support-panel assets.
- Legacy internal identifiers preserved for migration compatibility.
- Former package safely deactivated on activation without deleting files or data.

## 0.8.10

- Last stable UA FREE-branded release.
