<?php
/**
 * Local catalogue of data owners: WordPress core, common plugins and the
 * former UA FREE packages with their KOZ successors. No remote lookup.
 *
 * @package KOZ_Migration_Cleanup
 */

namespace ramirkz\kozmig;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class KOZMIG_Signatures {
	/** Core tables without the site prefix. */
	public static function core_tables(): array {
		return array( 'posts', 'postmeta', 'comments', 'commentmeta', 'terms', 'termmeta', 'term_taxonomy', 'term_relationships', 'users', 'usermeta', 'links', 'options', 'blogs', 'blogmeta', 'site', 'sitemeta', 'signups', 'registration_log' );
	}

	/** Core option names. */
	private static function core_options(): array {
		return array(
			'siteurl', 'home', 'blogname', 'blogdescription', 'users_can_register', 'admin_email', 'start_of_week', 'use_balanceTags', 'use_smilies', 'require_name_email', 'comments_notify', 'posts_per_rss', 'rss_use_excerpt', 'mailserver_url', 'mailserver_login', 'mailserver_pass', 'mailserver_port', 'default_category', 'default_comment_status', 'default_ping_status', 'default_pingback_flag', 'posts_per_page', 'date_format', 'time_format', 'links_updated_date_format', 'comment_moderation', 'moderation_notify', 'permalink_structure', 'rewrite_rules', 'hack_file', 'blog_charset', 'moderation_keys', 'active_plugins', 'category_base', 'ping_sites', 'comment_max_links', 'gmt_offset', 'default_email_category', 'recently_edited', 'template', 'stylesheet', 'comment_registration', 'html_type', 'use_trackback', 'default_role', 'db_version', 'uploads_use_yearmonth_folders', 'upload_path', 'blog_public', 'default_link_category', 'show_on_front', 'tag_base', 'show_avatars', 'avatar_rating', 'upload_url_path', 'thumbnail_size_w', 'thumbnail_size_h', 'thumbnail_crop', 'medium_size_w', 'medium_size_h', 'avatar_default', 'large_size_w', 'large_size_h', 'image_default_link_type', 'image_default_size', 'image_default_align', 'close_comments_for_old_posts', 'close_comments_days_old', 'thread_comments', 'thread_comments_depth', 'page_comments', 'comments_per_page', 'default_comments_page', 'comment_order', 'sticky_posts', 'uninstall_plugins', 'timezone_string', 'page_for_posts', 'page_on_front', 'default_post_format', 'link_manager_enabled', 'finished_splitting_shared_terms', 'site_icon', 'medium_large_size_w', 'medium_large_size_h', 'wp_page_for_privacy_policy', 'show_comments_cookies_opt_in', 'admin_email_lifespan', 'disallowed_keys', 'comment_previously_approved', 'auto_plugin_theme_update_emails', 'auto_update_core_dev', 'auto_update_core_minor', 'auto_update_core_major', 'wp_force_deactivated_plugins', 'wp_attachment_pages_enabled', 'initial_db_version', 'cron', 'recently_activated', 'fresh_site', 'can_compress_scripts', 'auto_core_update_notified', 'db_upgraded', 'nav_menu_options', 'user_count', 'recovery_keys', 'recovery_mode_email_last_sent', 'https_detection_errors', 'finished_updating_comment_type', 'site_logo', 'auto_update_' . 'plugins', 'auto_update_themes', 'wp_calendar_block_has_published_posts', 'theme_switched', 'new_admin_email', 'active_sitewide_plugins', 'WPLANG', 'category_children', 'widget_text', 'sidebars_widgets', 'current_theme', 'dismissed_update_core', 'upload_space_check_disabled', 'embed_autourls', 'embed_size_w', 'embed_size_h', 'default_post_edit_rows', 'blacklist_keys',
		);
	}

	/** Core option prefixes. */
	private static function core_option_prefixes(): array {
		return array( 'widget_', 'theme_mods_', '_wp_', 'can_compress', 'auto_updater', 'core_updater', 'recovery_mode', 'dashboard_widget', 'nav_menu', 'customize_', 'theme_switch', '_transient_doing_cron' );
	}

	/** Core cron hooks. */
	public static function core_cron(): array {
		return array( 'wp_version_check', 'wp_update_plugins', 'wp_update_themes', 'wp_scheduled_delete', 'wp_scheduled_auto_draft_delete', 'delete_expired_transients', 'wp_privacy_delete_old_export_files', 'wp_site_health_scheduled_check', 'recovery_mode_clean_expired_keys', 'wp_https_detection', 'wp_update_user_counts', 'wp_delete_temp_updater_backups', 'wp_maybe_auto_update', 'upgrader_scheduled_cleanup', 'importer_scheduled_cleanup', 'wp_split_shared_term_batch', 'publish_future_post', 'do_pings', 'wp_batch_split_terms', 'wp_cron_test' );
	}

	/**
	 * Known owners by name prefix. slug = plugin folder (when installed it is
	 * matched to its real status); successor = KOZ package that replaced it.
	 *
	 * @return array<string,array{name:string,slug:string,kind:string,successor?:string,successor_prefix?:string}>
	 */
	public static function owners(): array {
		return array(
			// Former UA FREE packages.
			'uafree_st'          => array( 'name' => 'UA FREE Static Translate (former)', 'slug' => 'ua-free-static-translate', 'kind' => 'legacy', 'successor' => 'koz-static-translate', 'successor_prefix' => 'kozstx_' ),
			'uafree_donate'      => array( 'name' => 'UA FREE Donate Stats (former)', 'slug' => 'ua-free-donate-stats', 'kind' => 'legacy', 'successor' => 'koz-donate-stats', 'successor_prefix' => 'kozdonate_' ),
			'uafree_suite_hub'   => array( 'name' => 'UA FREE Suite Hub (former)', 'slug' => 'ua-free-suite-hub', 'kind' => 'legacy', 'successor' => 'koz-suite-hub-private' ),
			'uafree_404'         => array( 'name' => 'UA FREE 404 Guard (former)', 'slug' => 'ua-free-404-guard', 'kind' => 'legacy', 'successor' => 'koz-404-guard', 'successor_prefix' => 'koz404_' ),
			'uafree_bridge'      => array( 'name' => 'UA FREE Site Bridge (former)', 'slug' => 'ua-free-site-bridge', 'kind' => 'legacy', 'successor' => 'koz-site-bridge', 'successor_prefix' => 'kozbridge_' ),
			'uafree_agb'         => array( 'name' => 'UA FREE Google Ads Builder (former)', 'slug' => 'ua-free-google-ads-campaign-builder', 'kind' => 'legacy', 'successor' => 'koz-google-ads-campaign-builder', 'successor_prefix' => 'kozgads_' ),
			'uafree_mc'          => array( 'name' => 'UA FREE Migration & Cleanup (former)', 'slug' => 'ua-free-migration-cleanup', 'kind' => 'legacy', 'successor' => 'koz-migration-cleanup', 'successor_prefix' => 'kozmig_' ),
			'uafree_seo'         => array( 'name' => 'UA FREE SEO Core (former)', 'slug' => 'ua-free-seo-core', 'kind' => 'legacy', 'successor' => 'koz-seo-core', 'successor_prefix' => 'kozseo_' ),
			'uafree_consent'     => array( 'name' => 'UA FREE Consent Manager (former)', 'slug' => 'ua-free-consent-manager', 'kind' => 'legacy', 'successor' => 'koz-consent-manager', 'successor_prefix' => 'kozconsent_' ),
			'uafree_cm'          => array( 'name' => 'UA FREE Consent Manager (former)', 'slug' => 'ua-free-consent-manager', 'kind' => 'legacy', 'successor' => 'koz-consent-manager', 'successor_prefix' => 'kozconsent_' ),
			'uafree_td'          => array( 'name' => 'UA FREE Translate Diagnostics (former)', 'slug' => 'ua-free-translate-diagnostics', 'kind' => 'legacy', 'successor' => 'koz-translate-diagnostics' ),
			'uafree_copy'        => array( 'name' => 'UA FREE Copy (former)', 'slug' => 'ua-free-copy', 'kind' => 'legacy', 'successor' => 'koz-copy-actions' ),
			'uafree_ucs'         => array( 'name' => 'UA FREE URL-Only Comment Spam (former)', 'slug' => 'ua-free-url-only-comment-spam', 'kind' => 'legacy', 'successor' => 'koz-url-only-comment-spam' ),
			'uafree_suite'       => array( 'name' => 'UA FREE Suite (former)', 'slug' => 'ua-free-analytics-dashboard', 'kind' => 'legacy', 'successor' => 'koz-suite-control-center' ),
			'uafree'             => array( 'name' => 'UA FREE packages (former)', 'slug' => '', 'kind' => 'legacy' ),
			'uafree-'            => array( 'name' => 'UA FREE packages (former)', 'slug' => '', 'kind' => 'legacy' ),
			// KOZ packages.
			'kozstx'             => array( 'name' => 'KOZ Static Translate', 'slug' => 'koz-static-translate', 'kind' => 'plugin' ),
			'koz404'             => array( 'name' => 'KOZ 404 Guard', 'slug' => 'koz-404-guard', 'kind' => 'plugin' ),
			'kozdonate'          => array( 'name' => 'KOZ Donate Stats', 'slug' => 'koz-donate-stats', 'kind' => 'plugin' ),
			'kozbridge'          => array( 'name' => 'KOZ Site Bridge', 'slug' => 'koz-site-bridge', 'kind' => 'plugin' ),
			'kozgads'            => array( 'name' => 'KOZ Google Ads Campaign Builder', 'slug' => 'koz-google-ads-campaign-builder', 'kind' => 'plugin' ),
			'kozmig'             => array( 'name' => 'KOZ Migration & Cleanup', 'slug' => 'koz-migration-cleanup', 'kind' => 'plugin' ),
			'kozseo'             => array( 'name' => 'KOZ SEO Core', 'slug' => 'koz-seo-core', 'kind' => 'plugin' ),
			'kozconsent'         => array( 'name' => 'KOZ Consent Manager', 'slug' => 'koz-consent-manager', 'kind' => 'plugin' ),
			'kozcopy'            => array( 'name' => 'KOZ Copy Actions', 'slug' => 'koz-copy-actions', 'kind' => 'plugin' ),
			'koztd'              => array( 'name' => 'KOZ Translate Diagnostics', 'slug' => 'koz-translate-diagnostics', 'kind' => 'plugin' ),
			'kozdiag'            => array( 'name' => 'KOZ Translate Diagnostics', 'slug' => 'koz-translate-diagnostics', 'kind' => 'plugin' ),
			'kozucs'             => array( 'name' => 'KOZ URL-Only Comment Spam', 'slug' => 'koz-url-only-comment-spam', 'kind' => 'plugin' ),
			'kozhub'             => array( 'name' => 'KOZ Suite Hub', 'slug' => 'koz-suite-hub-private', 'kind' => 'plugin' ),
			'kozsuite'           => array( 'name' => 'KOZ Suite Control Center', 'slug' => 'koz-suite-control-center', 'kind' => 'plugin' ),
			'koz_suite'          => array( 'name' => 'KOZ Suite', 'slug' => 'koz-suite-control-center', 'kind' => 'plugin' ),
			// Common plugins.
			'aioseo'             => array( 'name' => 'All in One SEO', 'slug' => 'all-in-one-seo-pack', 'kind' => 'plugin' ),
			'ewwwio'             => array( 'name' => 'EWWW Image Optimizer', 'slug' => 'ewww-image-optimizer', 'kind' => 'plugin' ),
			'ewww'               => array( 'name' => 'EWWW Image Optimizer', 'slug' => 'ewww-image-optimizer', 'kind' => 'plugin' ),
			'ngg'                => array( 'name' => 'NextGEN Gallery', 'slug' => 'nextgen-gallery', 'kind' => 'plugin' ),
			'photocrati'         => array( 'name' => 'NextGEN Gallery', 'slug' => 'nextgen-gallery', 'kind' => 'plugin' ),
			'pmxi'               => array( 'name' => 'WP All Import', 'slug' => 'wp-all-import', 'kind' => 'plugin' ),
			'wpai'               => array( 'name' => 'WP All Import / AI plugin', 'slug' => '', 'kind' => 'plugin' ),
			'frmt'               => array( 'name' => 'Forminator', 'slug' => 'forminator', 'kind' => 'plugin' ),
			'forminator'         => array( 'name' => 'Forminator', 'slug' => 'forminator', 'kind' => 'plugin' ),
			'actionscheduler'    => array( 'name' => 'Action Scheduler (shared library)', 'slug' => '', 'kind' => 'shared' ),
			'action_scheduler'   => array( 'name' => 'Action Scheduler (shared library)', 'slug' => '', 'kind' => 'shared' ),
			'wpseo'              => array( 'name' => 'Yoast SEO', 'slug' => 'wordpress-seo', 'kind' => 'plugin' ),
			'yoast'              => array( 'name' => 'Yoast SEO', 'slug' => 'wordpress-seo', 'kind' => 'plugin' ),
			'rank_math'          => array( 'name' => 'Rank Math', 'slug' => 'seo-by-rank-math', 'kind' => 'plugin' ),
			'wfls'               => array( 'name' => 'Wordfence', 'slug' => 'wordfence', 'kind' => 'plugin' ),
			'wordfence'          => array( 'name' => 'Wordfence', 'slug' => 'wordfence', 'kind' => 'plugin' ),
			'wf'                 => array( 'name' => 'Wordfence', 'slug' => 'wordfence', 'kind' => 'plugin' ),
			'litespeed'          => array( 'name' => 'LiteSpeed Cache', 'slug' => 'litespeed-cache', 'kind' => 'plugin' ),
			'w3tc'               => array( 'name' => 'W3 Total Cache', 'slug' => 'w3-total-cache', 'kind' => 'plugin' ),
			'wpo'                => array( 'name' => 'WP-Optimize', 'slug' => 'wp-optimize', 'kind' => 'plugin' ),
			'wp-optimize'        => array( 'name' => 'WP-Optimize', 'slug' => 'wp-optimize', 'kind' => 'plugin' ),
			'elementor'          => array( 'name' => 'Elementor', 'slug' => 'elementor', 'kind' => 'plugin' ),
			'wpforms'            => array( 'name' => 'WPForms', 'slug' => 'wpforms-lite', 'kind' => 'plugin' ),
			'woocommerce'        => array( 'name' => 'WooCommerce', 'slug' => 'woocommerce', 'kind' => 'plugin' ),
			'wc'                 => array( 'name' => 'WooCommerce', 'slug' => 'woocommerce', 'kind' => 'plugin' ),
			'mailpoet'           => array( 'name' => 'MailPoet', 'slug' => 'mailpoet', 'kind' => 'plugin' ),
			'monsterinsights'    => array( 'name' => 'MonsterInsights', 'slug' => 'google-analytics-for-wordpress', 'kind' => 'plugin' ),
			'wp-smush'           => array( 'name' => 'Smush', 'slug' => 'wp-smushit', 'kind' => 'plugin' ),
			'smush'              => array( 'name' => 'Smush', 'slug' => 'wp-smushit', 'kind' => 'plugin' ),
			'updraft'            => array( 'name' => 'UpdraftPlus', 'slug' => 'updraftplus', 'kind' => 'plugin' ),
			'redirection'        => array( 'name' => 'Redirection', 'slug' => 'redirection', 'kind' => 'plugin' ),
			'wpcf7'              => array( 'name' => 'Contact Form 7', 'slug' => 'contact-form-7', 'kind' => 'plugin' ),
			'googlesitekit'      => array( 'name' => 'Site Kit by Google', 'slug' => 'google-site-kit', 'kind' => 'plugin' ),
			'wpsupercache'       => array( 'name' => 'WP Super Cache', 'slug' => 'wp-super-cache', 'kind' => 'plugin' ),
			'wpsc'               => array( 'name' => 'WP Super Cache', 'slug' => 'wp-super-cache', 'kind' => 'plugin' ),
			'supercache'         => array( 'name' => 'WP Super Cache', 'slug' => 'wp-super-cache', 'kind' => 'plugin' ),
			'ossdl'              => array( 'name' => 'WP Super Cache', 'slug' => 'wp-super-cache', 'kind' => 'plugin' ),
			'pagelayer'          => array( 'name' => 'Pagelayer', 'slug' => 'pagelayer', 'kind' => 'plugin' ),
			'popularfx'          => array( 'name' => 'PopularFX', 'slug' => 'popularfx-templates', 'kind' => 'plugin' ),
			'wp_consent'         => array( 'name' => 'WP Consent API', 'slug' => 'wp-consent-api', 'kind' => 'plugin' ),
			'plugin_check'       => array( 'name' => 'Plugin Check', 'slug' => 'plugin-check', 'kind' => 'plugin' ),
			'jetpack'            => array( 'name' => 'Jetpack', 'slug' => 'jetpack', 'kind' => 'plugin' ),
			'akismet'            => array( 'name' => 'Akismet', 'slug' => 'akismet', 'kind' => 'plugin' ),
			'wordpress_ai'       => array( 'name' => 'AI', 'slug' => 'ai', 'kind' => 'plugin' ),
			'ctc'                => array( 'name' => 'Click to Chat', 'slug' => 'click-to-chat-for-whatsapp', 'kind' => 'plugin' ),
			'rank-math'          => array( 'name' => 'Rank Math', 'slug' => 'seo-by-rank-math', 'kind' => 'plugin' ),
			'speedycache'        => array( 'name' => 'SpeedyCache', 'slug' => 'speedycache', 'kind' => 'plugin' ),
			'woowgallery'        => array( 'name' => 'WoowGallery', 'slug' => 'woowgallery', 'kind' => 'plugin' ),
			'give'               => array( 'name' => 'GiveWP', 'slug' => 'give', 'kind' => 'plugin' ),
			'fs'                 => array( 'name' => 'Freemius SDK (shared library)', 'slug' => '', 'kind' => 'shared' ),
			'pgc_sgb'            => array( 'name' => 'SimpLy Gallery Blocks', 'slug' => 'simply-gallery-block', 'kind' => 'plugin' ),
			'pgc_simply'         => array( 'name' => 'SimpLy Gallery Blocks', 'slug' => 'simply-gallery-block', 'kind' => 'plugin' ),
			'userfeedback'       => array( 'name' => 'UserFeedback', 'slug' => 'userfeedback-lite', 'kind' => 'plugin' ),
			'siteseo'            => array( 'name' => 'SiteSEO', 'slug' => 'siteseo', 'kind' => 'plugin' ),
			'nextgen'            => array( 'name' => 'NextGEN Gallery', 'slug' => 'nextgen-gallery', 'kind' => 'plugin' ),
			'wp_plugin_check'    => array( 'name' => 'Plugin Check', 'slug' => 'plugin-check', 'kind' => 'plugin' ),
		);
	}

	public static function is_core_option( string $name ): bool {
		static $core = null;
		if ( null === $core ) {
			$core = array_flip( self::core_options() );
		}
		if ( isset( $core[ $name ] ) || str_ends_with( $name, 'user_roles' ) ) {
			return true;
		}
		foreach ( self::core_option_prefixes() as $prefix ) {
			if ( '' !== $prefix && str_starts_with( $name, $prefix ) ) {
				return true;
			}
		}
		return false;
	}

	/** Core transients and caches by their name without the transient prefix. */
	public static function is_core_key( string $key ): bool {
		return 1 === preg_match( '/^(wp_|update_(core|plugins|themes)|available_translations|dirsize_cache|theme_roots|browser_|php_check_|health-check|community-events|feed_|dash_|doing_cron|global_styles|settings_errors|poptags_|plugin_slugs|wporg_|can_compress_scripts|users_can_register)/', $key );
	}

	/** Longest catalogue prefix that the name starts with (followed by _ - or the end). */
	public static function match( string $name ): ?array {
		$name  = strtolower( ltrim( $name, '_' ) );
		$best  = null;
		$best_length = 0;
		foreach ( self::owners() as $prefix => $owner ) {
			$length = strlen( $prefix );
			if ( $length <= $best_length || ! str_starts_with( $name, $prefix ) ) {
				continue;
			}
			$next = substr( $name, $length, 1 );
			if ( '' === $next || '_' === $next || '-' === $next || str_ends_with( $prefix, '-' ) || str_ends_with( $prefix, '_' ) ) {
				$best        = array_merge( $owner, array( 'prefix' => $prefix ) );
				$best_length = $length;
			}
		}
		return $best;
	}
}
