## 0.11.5

- Fixed: with "Translate reports from the last N days" set, every report inside the window is now added to the translation queue (up to 400). Before, only the newest 50 reports were registered every 6 hours, so with a longer window, for example 90 days, older reports inside it were never translated. With the window set to 0 (all reports) the newest 50 are still taken per run, as before.
- Changed: the report check runs on the next worker run after the "Translate daily reports" or report window setting changes, and once right after updating to 0.11.5, instead of waiting up to 6 hours.

## 0.11.4

- Fixed: Chinese and Japanese translations that write large amounts with 万/萬 (10,000) or 亿/億 (100,000,000), for example 30万 for 300 000, are no longer rejected as "numbers changed". A real change of the amount is still rejected.

## 0.11.3

- Fixed: two Plugin Check warnings (non-sanitized $_POST['path'] in the page readiness tools). The path is now sanitized with sanitize_url() before it is decoded.

## 0.11.2

- Fixed: "Allow them again" for twice-rejected segments now also puts the jobs that were paused for review because of those segments back in the queue. Before, they waited until the next monthly cycle. Jobs paused for budget are not touched. The link is also shown when only such paused jobs are left.

## 0.11.1

- Fixed: translations were rejected as "numbers changed" when the target language writes thousands with a dot, comma or apostrophe (125.000, 125,000, 125'000) while the source uses a space (125 000). Number-heavy pages such as daily reports could never finish in German, Portuguese, Indonesian, Hindi, Japanese and other languages, and the same text was paid for twice.

## 0.11.0

- New: "Translate reports from the last N days" setting (0 = all reports, the default, so nothing changes until it is set). Reports older than N days are handled as if report translation were off: they are not queued or sent to Azure, the worker skips their jobs, their translated URLs redirect (301) to the original, and they are left out of the translation sitemap, the language switcher and the queue estimate. A report that ages out of the window is redirected from then on.
- Fixed: new daily reports inside the window are added to the translation inventory when they are published and every 6 hours, also with the "existing inventory" scope. Before, reports published after the first inventory were never registered.

## 0.10.3

- Fixed: the "core page re-scan" interval (12 hours by default) now actually runs. The background worker re-scans two core pages per run once their last scan is older than the interval, so text that changes without saving the page (media titles, menus, widgets) is picked up. Pages stay public during the re-scan, and a failed re-scan no longer hides a translated page. New text goes through the normal queue and budget.

## 0.10.2

- Fixed: the single-page readiness check and "Show missing source segments" now find pages whose address contains non-Latin characters (for example Cyrillic), typed either as text or percent-encoded.
- Fixed: "System pause" no longer keeps showing a daily-limit pause, and its error message, after the pause has ended.

## 0.10.1

- New: "Translate daily reports" setting (on by default). When it is off, daily reports are not queued or sent to Azure, the worker skips existing report jobs, translated report URLs redirect (301) to the original, and reports are left out of the translation sitemap and the queue estimate.

## 0.10.0

- Fixed: public page views (visitors and search engine crawlers) no longer call Azure Translator. Source-language text found on rendered translated pages is queued for the background worker instead. Before this change crawlers could use the whole monthly budget and wait up to 24 seconds per page.
- Fixed: Azure output rejected by validation is remembered per language and text; after two rejections the text is no longer sent, so the same characters are not billed again. Administrators can allow the text again.
- Fixed: cached translated pages are rebuilt after plugin, theme, menu, customizer or KOZ SEO Core settings changes, and the page cache is cleared.
- Fixed: the idle scheduled event left by earlier releases is removed; nothing is scheduled unless the background worker is enabled.
- New: daily character budget (default: monthly limit / 30) on top of the monthly limit and reserve.
- New: Azure usage by source (queue, background worker, dynamic content, connection test) for the last 30 days, and admin notices at 80% and 95% of the monthly limit.
- New: optional background worker (off by default) that processes the queue and queued page text every five minutes within the budget; the admin "Run one queue step" button works again.
- Changed: partially translated (noindex) routes keep the page title instead of an empty <title>.
- Changed: the translation sitemap lists hreflang alternates (source, x-default and every ready language) and moves to /koz-translations-sitemap.xml; /uafree-translations-sitemap.xml keeps working.
- Changed: Azure client and budget accounting moved into separate classes (first step of splitting the main class).
- Changed: site-specific behaviour is configurable: do-not-translate terms and the daily report title prefix are settings (existing installations keep their previous values), the UA FREE Donate repair routine is removed, and runtime messages are in English.
- Changed: the bundled admin translations are loaded again, so the admin screen follows the user language.
- Removed PayPal from the developer support panel and corrected the BTC and USDT TRC-20 developer wallet addresses.

# 0.9.38

- WordPress.org T3 security/compliance remediation.
- Moves cleanup/reset backups out of the uploads tree into a verified non-public temporary directory and migrates legacy plugin backups when possible.
- Validates backup download paths against the secure directory.
- Adds JSON_HEX escaping to inline JavaScript configuration data and validates the global identifier.
- Translation behavior is otherwise unchanged.

# 0.9.37

- WordPress.org review compliance release.
- Moves plugin-owned frontend CSS/JavaScript to WordPress enqueue-managed assets.
- Restricts dynamic translation REST writes/Azure calls to administrators with `manage_options` and REST nonce authentication.
- Removes automatic deactivation of the legacy plugin.
- Documents public source and Microsoft Azure Translator service terms/privacy.
- Keeps translation readiness and automatic-worker safety behavior unchanged.

## 0.9.36

- Universal readiness rule: description metadata does not block a translated page from becoming ready.
- Image alt text is also non-blocking for readiness.
- Removes site-specific readiness text matching and uses generic consent/privacy component context instead.
- Existing safety mode remains unchanged; Azure usage stays zero for local reconcile actions.

## 0.9.35

- Adds one-click preparation of the next pending dynamically detected Priority Core source.
- Can register one missing internal WordPress page into inventory, then scan only that page.
- Uses local rendered HTML and Translation Memory only; Azure usage remains zero.
- No site-specific rules, bulk rebuilds or background loops.

## 0.9.34

- Adds read-only Priority Core discovery diagnostics: menu path, source match, scan status and queue state.
- No writes or external API calls.
- No change to batch processing semantics.

## 0.9.33

- Merges internal links from multiple active navigation sources instead of selecting only one menu set.
- Keeps only the richest unassigned classic-menu fallback to avoid footer/menu noise.
- External URLs are filtered automatically and duplicates are removed by exact path.
- No UA FREE-specific logic is present.

## 0.9.32

- Universal Priority Core discovery now supports builders/themes that keep the main classic menu unassigned to a WordPress menu location.
- Adds block-theme wp_navigation fallback.
- Still uses exact internal URL paths only and contains no UA FREE-specific rules.

## 0.9.31

- Removes UA FREE-specific Priority Core hardcoding.
- Detects Priority Core from WordPress home + the active primary/main navigation menu.
- Uses exact internal path matching only; no page-title fallback.
- Keeps reports, secondary core, Azure, scans, rebuilds, cron and automatic loops out of the batch.

## 0.9.30

- Introduces explicit Priority Core classification for the eight main navigation areas.
- Secondary and legacy core URLs are no longer processed by the Priority Core batch.
- Adds per-page missing source-segment count to batch output.
- Zero Azure calls, scans, rebuilds, cron jobs or automatic loops.

## 0.9.29

- Replaces source-ID ordering with stable editorial priority for core readiness batches.
- Pinned core pages run first, then other top-level core URLs, then nested core URLs.
- Reports remain excluded; batch size remains four pages per manual click.

## 0.9.28

- Adds manual bounded reconciliation for four core pages per click.
- Cursor advances within the current admin session so incomplete pages cannot trap the batch on the same records.
- Zero Azure calls, scans, rebuilds, cron jobs or automatic batch loops.

## 0.9.27

- Adds narrow non-blocking readiness rules for the two consent descriptions and UA FREE logo alt text identified by diagnostics.
- The one-page reconcile action updates only matching segment flags and queue readiness for the selected page.
- Zero Azure requests, scans, rebuilds or background worker activity.

## 0.9.26

- Adds read-only missing-segment diagnostics for one selected source page.
- No database writes, scans, rebuilds, background workers or Azure calls.
- Diagnostic output is capped at 25 rows.

## 0.9.25

- Plugin Check compliance fixes for the one-page readiness endpoint.
- Safety-mode behavior remains unchanged from 0.9.24.

## 0.9.24

- Adds targeted one-page Translation Memory readiness reconciliation.
- Zero Azure calls, zero source scans, zero queue rebuilds.
- Removes hidden maintenance from the admin screen and makes safety-mode status explicit.

## 0.9.23

- Production stability release.
- Activation is constant-time and does not scan or rebuild translation inventory.
- Automatic and manual background translation processing is temporarily disabled.
- Existing translated routes and stored data remain available.

## 0.9.19

- Keep the language switcher visible on provisional translated routes without advertising unfinished translations.

# Changelog

## 0.9.18
- The floating language switcher now lists only fully translated routes for the current source page and stays hidden when none are ready.
- Provisional translated routes no longer render the language switcher, so unfinished language URLs are not advertised through navigation.
- No changes to Azure budget limits, translation memory, queue contents or public URL structure.

## 0.9.17
- Updated WordPress compatibility metadata for WordPress 7.1.
- No functional changes.

## 0.9.16
- Fixed retired-language queue cleanup SQL for WordPress 6.0+ by preparing only language values and avoiding the WP 6.2-only `%i` identifier placeholder.
- No change to supported languages, Azure usage, translation memory or readiness behavior.

## 0.9.15
- Fixed WordPress prepared-SQL placeholder handling for retired-language queue cleanup.
- No change to the canonical language set or translation/readiness behavior.

## 0.9.14
- Finalized the supported public language set: EN, ZH-Hans, ES, AR, ID, PT, FR, JA, DE and HI; Russian remains forbidden.
- Preserves translation memory while stopping accidental PL/IT/CS/RO queue work from the rejected 0.9.12 candidate.
- Keeps incomplete translated routes `noindex, follow` with empty translation-dependent SEO metadata until readiness is complete.
- Exposes Azure usage by every billed language code, including inactive/legacy codes, so accidental spend is visible.
- Exports an optional multilingual contract for SEO consumers while remaining independent of KOZ SEO Core.

## 0.9.9
- Adds bounded transient render caching for translated public routes to avoid repeated same-site source rendering on every request.
- Reuses source HTML captured during successful source scans and caches translated HTML by source render hash and language.
- Keeps cache entries non-autoloaded via the WordPress transient API, bounded by size and short TTL; source changes invalidate the source snapshot.
- Leaves translation data, readiness, URLs, SEO rules and queue state unchanged.

## 0.9.8
- Removes the random cache-busting query from translated-route source rendering.
- Uses a bounded browser-like same-site source request so normal origin/CDN caching can participate.
- Leaves translation tables, queue state, readiness rules and route URLs unchanged.

## 0.9.7

- Fixes the remaining English About H1 language mismatch after the 0.9.6 heading fallback.
- Rewrites only the exact confirmed Ukrainian About H1 to `About the UA FREE Foundation` on `/en/about/`.
- Leaves Donate, reports, SEO metadata, canonical, Open Graph, robots and hreflang behavior unchanged.

## 0.9.6

- Adds a guarded heading-semantics fallback for the UA FREE English Donate and About routes.
- Promotes an existing translated H2/H3 to H1 only when the rendered English DOM has no H1.
- Leaves heading text, SEO metadata, canonical, Open Graph, robots and hreflang logic unchanged.

## 0.9.5

- Adds a guarded English metadata fallback for the UA FREE production routes when provisional translations still expose Ukrainian title/description text.
- Fixes `/en/` meta description and `/en/zvit/` title/description without changing canonical, `og:url`, robots or hreflang safety logic.
- Leaves already translated English metadata untouched.

## 0.9.4

- Rewrites `og:url` to the localized self URL on translated routes, matching the localized canonical.
- Keeps translated-route hreflang discovery read-only during frontend rendering.
- Preserves the 0.9.3 safety rule: only fully translated/indexable routes are advertised via `hreflang`; provisional noindex routes remain omitted.

## 0.9.3

- Integrates source-language pages with KOZ SEO Core hreflang output.
- Advertises only fully translated language routes to crawlers; monthly-limit provisional routes remain protected by `noindex` until complete.
- Uses read-only translation coverage checks when generating source-page hreflang links.

## 0.9.2

- Standardized plugin-owned identifiers under `kozstx / KOZSTX` and `ramirkz\kozstx`.
- Added automatic migration from historical `uafree_st_*` options and translation tables.
- Preserved public sitemap compatibility and legacy Azure configuration inputs.
- Normalized KOZ Suite navigation and support-panel fallback behavior.

## 0.9.1

- Protected JSON-LD and application/json script blocks from DOM reserialization.
- Rewrote localized structured-data URLs before script protection.
- Fixed malformed JSON-LD on translated routes when site names contain quotes.

## 0.9.0

- KOZ public rebrand and KOZ Suite integration.
- Ten runtime administration languages plus English fallback.
- Enqueued administration assets and shared support panel.
- Existing translation data, queue, cron hooks and language routes preserved.
- Bundled PO/MO files removed.

## 0.8.7

- Last stable UA FREE-branded release.
