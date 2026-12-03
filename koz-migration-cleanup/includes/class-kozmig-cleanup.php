<?php
/**
 * Cleanup in three steps: plan (dry run with the exact targets), backup of
 * those targets, and execution after an explicit confirmation. Nothing is
 * removed without a backup file and the administrator's confirmation.
 *
 * @package KOZ_Migration_Cleanup
 */

namespace ramirkz\kozmig;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class KOZMIG_Cleanup {
	public const PLANS_OPTION = 'kozmig_plans';
	public const LOG_OPTION   = 'kozmig_log';
	private const LIMIT       = 5000;
	private const POST_LIMIT  = 500;
	private const PLAN_TTL    = 3 * HOUR_IN_SECONDS;

	public static function init(): void {
		add_action( 'admin_post_kozmig_plan', array( __CLASS__, 'handle_plan' ) );
		add_action( 'admin_post_kozmig_backup', array( __CLASS__, 'handle_backup' ) );
		add_action( 'admin_post_kozmig_execute', array( __CLASS__, 'handle_execute' ) );
		add_action( 'admin_post_kozmig_cancel', array( __CLASS__, 'handle_cancel' ) );
		add_action( 'wp_ajax_kozmig_dump_step', array( __CLASS__, 'ajax_dump_step' ) );
	}

	/** Core cleanup categories: id => [label, description]. */
	public static function categories(): array {
		return array(
			'expired_transients'   => array( __( 'Expired transients', 'koz-migration-cleanup' ), __( 'Temporary cached values whose expiry time has passed. WordPress recreates them when needed.', 'koz-migration-cleanup' ) ),
			'orphan_postmeta'      => array( __( 'Orphaned post meta', 'koz-migration-cleanup' ), __( 'Meta rows whose post no longer exists.', 'koz-migration-cleanup' ) ),
			'orphan_commentmeta'   => array( __( 'Orphaned comment meta', 'koz-migration-cleanup' ), __( 'Meta rows whose comment no longer exists.', 'koz-migration-cleanup' ) ),
			'orphan_termmeta'      => array( __( 'Orphaned term meta', 'koz-migration-cleanup' ), __( 'Meta rows whose term no longer exists.', 'koz-migration-cleanup' ) ),
			'orphan_relationships' => array( __( 'Orphaned term relationships', 'koz-migration-cleanup' ), __( 'Category and tag links to posts that no longer exist.', 'koz-migration-cleanup' ) ),
			'oembed_cache'         => array( __( 'oEmbed cache', 'koz-migration-cleanup' ), __( 'Cached embed HTML in post meta. WordPress fetches it again when a post is viewed.', 'koz-migration-cleanup' ) ),
			'auto_drafts'          => array( __( 'Auto-drafts older than 7 days', 'koz-migration-cleanup' ), __( 'Empty drafts WordPress creates when the editor is opened.', 'koz-migration-cleanup' ) ),
			'trash_posts'          => array( __( 'Trashed posts older than 30 days', 'koz-migration-cleanup' ), __( 'Posts and pages in the trash.', 'koz-migration-cleanup' ) ),
			'revisions'            => array( __( 'Revisions beyond the newest 5 per post', 'koz-migration-cleanup' ), __( 'Older revisions; the 5 newest of every post are kept.', 'koz-migration-cleanup' ) ),
			'spam_comments'        => array( __( 'Spam comments', 'koz-migration-cleanup' ), __( 'Comments marked as spam.', 'koz-migration-cleanup' ) ),
			'trash_comments'       => array( __( 'Trashed comments', 'koz-migration-cleanup' ), __( 'Comments in the trash.', 'koz-migration-cleanup' ) ),
		);
	}

	/* ---------------- Target selection (dry run) ---------------- */

	/** @return int[] */
	private static function ids( string $sql ): array {
		global $wpdb;
		return array_map( 'intval', (array) $wpdb->get_col( $sql ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Fixed queries over core tables with integer limits.
	}

	private static function count( string $sql ): int {
		global $wpdb;
		return (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Fixed count queries over core tables.
	}

	/**
	 * SQL for a category: [count SQL, id SQL, table, key].
	 *
	 * @return array{0:string,1:string,2:string,3:string}
	 */
	private static function category_sql( string $category ): array {
		global $wpdb;
		$p     = $wpdb->posts;
		$limit = self::LIMIT;
		$plim  = self::POST_LIMIT;
		$now   = time();
		switch ( $category ) {
			case 'expired_transients':
				$where = "(option_name LIKE '\\_transient\\_timeout\\_%' OR option_name LIKE '\\_site\\_transient\\_timeout\\_%') AND option_value < {$now}";
				return array( "SELECT COUNT(*) FROM {$wpdb->options} WHERE {$where}", "SELECT option_id FROM {$wpdb->options} WHERE {$where} LIMIT {$limit}", $wpdb->options, 'option_id' );
			case 'orphan_postmeta':
				return array( "SELECT COUNT(*) FROM {$wpdb->postmeta} pm LEFT JOIN {$p} p ON p.ID = pm.post_id WHERE p.ID IS NULL", "SELECT pm.meta_id FROM {$wpdb->postmeta} pm LEFT JOIN {$p} p ON p.ID = pm.post_id WHERE p.ID IS NULL LIMIT {$limit}", $wpdb->postmeta, 'meta_id' );
			case 'orphan_commentmeta':
				return array( "SELECT COUNT(*) FROM {$wpdb->commentmeta} cm LEFT JOIN {$wpdb->comments} c ON c.comment_ID = cm.comment_id WHERE c.comment_ID IS NULL", "SELECT cm.meta_id FROM {$wpdb->commentmeta} cm LEFT JOIN {$wpdb->comments} c ON c.comment_ID = cm.comment_id WHERE c.comment_ID IS NULL LIMIT {$limit}", $wpdb->commentmeta, 'meta_id' );
			case 'orphan_termmeta':
				return array( "SELECT COUNT(*) FROM {$wpdb->termmeta} tm LEFT JOIN {$wpdb->terms} t ON t.term_id = tm.term_id WHERE t.term_id IS NULL", "SELECT tm.meta_id FROM {$wpdb->termmeta} tm LEFT JOIN {$wpdb->terms} t ON t.term_id = tm.term_id WHERE t.term_id IS NULL LIMIT {$limit}", $wpdb->termmeta, 'meta_id' );
			case 'orphan_relationships':
				// Link categories point to links, not posts.
				$from = "{$wpdb->term_relationships} tr JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id LEFT JOIN {$p} p ON p.ID = tr.object_id WHERE p.ID IS NULL AND tt.taxonomy <> 'link_category'";
				return array( "SELECT COUNT(*) FROM {$from}", "SELECT tr.object_id FROM {$from} LIMIT {$limit}", $wpdb->term_relationships, 'object_id' );
			case 'oembed_cache':
				$where = "meta_key LIKE '\\_oembed\\_%'";
				return array( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE {$where}", "SELECT meta_id FROM {$wpdb->postmeta} WHERE {$where} LIMIT {$limit}", $wpdb->postmeta, 'meta_id' );
			case 'auto_drafts':
				$where = "post_status = 'auto-draft' AND post_modified_gmt < UTC_TIMESTAMP() - INTERVAL 7 DAY";
				return array( "SELECT COUNT(*) FROM {$p} WHERE {$where}", "SELECT ID FROM {$p} WHERE {$where} LIMIT {$plim}", $p, 'ID' );
			case 'trash_posts':
				$where = "post_status = 'trash' AND post_modified_gmt < UTC_TIMESTAMP() - INTERVAL 30 DAY";
				return array( "SELECT COUNT(*) FROM {$p} WHERE {$where}", "SELECT ID FROM {$p} WHERE {$where} LIMIT {$plim}", $p, 'ID' );
			case 'revisions':
				$inner = "SELECT r.ID FROM {$p} r WHERE r.post_type = 'revision' AND (SELECT COUNT(*) FROM {$p} n WHERE n.post_type = 'revision' AND n.post_parent = r.post_parent AND (n.post_date > r.post_date OR (n.post_date = r.post_date AND n.ID > r.ID))) >= 5";
				return array( "SELECT COUNT(*) FROM ({$inner}) x", "{$inner} LIMIT {$plim}", $p, 'ID' );
			case 'spam_comments':
				return array( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = 'spam'", "SELECT comment_ID FROM {$wpdb->comments} WHERE comment_approved = 'spam' LIMIT {$limit}", $wpdb->comments, 'comment_ID' );
			case 'trash_comments':
				return array( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = 'trash'", "SELECT comment_ID FROM {$wpdb->comments} WHERE comment_approved = 'trash' LIMIT {$limit}", $wpdb->comments, 'comment_ID' );
		}
		return array( '', '', '', '' );
	}

	/** Counts for the Cleanup tab (dry run, nothing is changed). */
	/** Counts are cached for 10 minutes: on large databases they take several seconds. */
	public static function category_counts( bool $force = false ): array {
		$cached = $force ? false : get_transient( 'kozmig_counts_v100' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$out = array();
		foreach ( array_keys( self::categories() ) as $category ) {
			$sql              = self::category_sql( $category );
			$out[ $category ] = '' !== $sql[0] ? self::count( $sql[0] ) : 0;
		}
		set_transient( 'kozmig_counts_v100', $out, 10 * MINUTE_IN_SECONDS );
		return $out;
	}

	/* ---------------- Plans ---------------- */

	public static function plans(): array {
		$plans = get_option( self::PLANS_OPTION, array() );
		$plans = is_array( $plans ) ? $plans : array();
		return array_filter( $plans, static fn( $plan ): bool => is_array( $plan ) && (int) ( $plan['created'] ?? 0 ) > time() - self::PLAN_TTL );
	}

	public static function plan( string $id ): ?array {
		return self::plans()[ $id ] ?? null;
	}

	private static function save_plan( array $plan ): void {
		$plans                = self::plans();
		$plans[ $plan['id'] ] = $plan;
		update_option( self::PLANS_OPTION, array_slice( $plans, -10, null, true ), false );
	}

	private static function drop_plan( string $id ): void {
		$plans = self::plans();
		unset( $plans[ $id ] );
		update_option( self::PLANS_OPTION, $plans, false );
	}

	/**
	 * Builds a plan with the exact targets.
	 *
	 * @return array|\WP_Error
	 */
	public static function build( string $action, string $target ) {
		global $wpdb;
		$plan = array( 'id' => strtolower( wp_generate_password( 10, false, false ) ), 'action' => $action, 'target' => $target, 'created' => time(), 'backup' => '', 'dump' => array(), 'items' => array(), 'label' => '', 'total' => 0 );
		switch ( $action ) {
			case 'category':
				if ( ! isset( self::categories()[ $target ] ) ) {
					return new \WP_Error( 'bad_target', 'Unknown category.' );
				}
				$sql            = self::category_sql( $target );
				$plan['items']  = self::ids( $sql[1] );
				$plan['total']  = self::count( $sql[0] );
				$plan['label']  = self::categories()[ $target ][0];
				break;
			case 'group_options':
			case 'group_tables':
			case 'group_cron':
				$group = KOZMIG_Ownership::group( $target );
				if ( null === $group || ! $group['cleanable'] ) {
					return new \WP_Error( 'not_cleanable', __( 'This data belongs to WordPress, an active plugin, a shared library or an unknown owner and is not cleaned.', 'koz-migration-cleanup' ) );
				}
				$plan['label'] = $group['name'];
				if ( 'group_options' === $action ) {
					$plan['items'] = array_values( array_filter( wp_list_pluck( $group['options'], 'name' ), static fn( string $name ): bool => ! KOZMIG_Signatures::is_core_option( $name ) ) );
				} elseif ( 'group_tables' === $action ) {
					$existing      = array_map( 'strval', (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only table list.
					$core          = array_map( static fn( string $table ): string => $wpdb->prefix . $table, KOZMIG_Signatures::core_tables() );
					$plan['items'] = array_values( array_filter( wp_list_pluck( $group['tables'], 'name' ), static fn( string $name ): bool => in_array( $name, $existing, true ) && ! in_array( $name, $core, true ) && (bool) preg_match( '/^[A-Za-z0-9_]+$/', $name ) ) );
				} else {
					$plan['items'] = array_values( wp_list_pluck( array_filter( $group['cron'], static fn( array $hook ): bool => empty( $hook['callback'] ) ), 'hook' ) );
				}
				$plan['total'] = count( $plan['items'] );
				break;
			case 'autoload_off':
				$names         = array_filter( array_map( 'sanitize_text_field', explode( ',', $target ) ) );
				$plan['items'] = array_values( array_filter( $names, static fn( string $name ): bool => ! KOZMIG_Signatures::is_core_option( $name ) && KOZMIG_Ownership::cleanable( KOZMIG_Ownership::resolve( $name, 'option' ) ) ) );
				$plan['total'] = count( $plan['items'] );
				$plan['label'] = __( 'Turn off autoload', 'koz-migration-cleanup' );
				break;
			case 'optimize':
				$plan['items'] = array_values( array_filter( wp_list_pluck( array_filter( KOZMIG_Ownership::tables(), static fn( array $table ): bool => $table['free'] > 10 * MB_IN_BYTES ), 'name' ), static fn( string $name ): bool => (bool) preg_match( '/^[A-Za-z0-9_]+$/', $name ) ) );
				$plan['total'] = count( $plan['items'] );
				$plan['label'] = __( 'Optimize fragmented tables', 'koz-migration-cleanup' );
				break;
			default:
				return new \WP_Error( 'bad_action', 'Unknown action.' );
		}
		if ( empty( $plan['items'] ) ) {
			return new \WP_Error( 'nothing', __( 'Nothing to clean.', 'koz-migration-cleanup' ) );
		}
		self::save_plan( $plan );
		return $plan;
	}

	/** Whether the plan needs a stepwise SQL dump instead of a JSON backup. */
	public static function needs_dump( array $plan ): bool {
		return 'group_tables' === $plan['action'];
	}

	/** Whether the plan can run without a backup (no data is removed). */
	public static function no_backup_needed( array $plan ): bool {
		return 'optimize' === $plan['action'];
	}

	/** JSON backup of exactly the planned targets. @return string|\WP_Error */
	public static function backup_plan( array $plan ) {
		global $wpdb;
		$payload = array( 'plugin' => 'koz-migration-cleanup', 'version' => KOZMIG_VERSION, 'site' => home_url( '/' ), 'created' => gmdate( 'c' ), 'plan' => array( 'action' => $plan['action'], 'target' => $plan['target'] ), 'tables' => array() );
		$items   = $plan['items'];
		switch ( $plan['action'] ) {
			case 'category':
				$sql = self::category_sql( $plan['target'] );
				if ( 'expired_transients' === $plan['target'] ) {
					$timeouts = KOZMIG_Backup::rows( $wpdb->options, 'option_id', $items );
					$names    = array();
					foreach ( $timeouts as $row ) {
						$names[] = str_replace( array( '_transient_timeout_', '_site_transient_timeout_' ), array( '_transient_', '_site_transient_' ), (string) $row['option_name'] );
					}
					$values = array();
					foreach ( array_chunk( $names, 500 ) as $chunk ) {
						$in     = implode( ',', array_fill( 0, count( $chunk ), '%s' ) );
						$values = array_merge( $values, (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->options} WHERE option_name IN ({$in})", $chunk ), ARRAY_A ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Prepared IN list.
					}
					$payload['tables'][ $wpdb->options ] = array_merge( $timeouts, $values );
				} elseif ( 'orphan_relationships' === $plan['target'] ) {
					$in = implode( ',', array_map( 'absint', $items ) );
					$payload['tables'][ $wpdb->term_relationships ] = (array) $wpdb->get_results( "SELECT * FROM {$wpdb->term_relationships} WHERE object_id IN ({$in})", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Integer IN list.
				} elseif ( in_array( $plan['target'], array( 'auto_drafts', 'trash_posts', 'revisions' ), true ) ) {
					$payload['tables'][ $wpdb->posts ] = KOZMIG_Backup::rows( $wpdb->posts, 'ID', $items );
					$in = implode( ',', array_map( 'absint', $items ) );
					$payload['tables'][ $wpdb->postmeta ] = (array) $wpdb->get_results( "SELECT * FROM {$wpdb->postmeta} WHERE post_id IN ({$in})", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Integer IN list.
				} elseif ( in_array( $plan['target'], array( 'spam_comments', 'trash_comments' ), true ) ) {
					$payload['tables'][ $wpdb->comments ] = KOZMIG_Backup::rows( $wpdb->comments, 'comment_ID', $items );
					$in = implode( ',', array_map( 'absint', $items ) );
					$payload['tables'][ $wpdb->commentmeta ] = (array) $wpdb->get_results( "SELECT * FROM {$wpdb->commentmeta} WHERE comment_id IN ({$in})", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Integer IN list.
				} else {
					$payload['tables'][ $sql[2] ] = KOZMIG_Backup::rows( $sql[2], $sql[3], $items );
				}
				break;
			case 'group_options':
				$rows = array();
				foreach ( array_chunk( $items, 500 ) as $chunk ) {
					$in   = implode( ',', array_fill( 0, count( $chunk ), '%s' ) );
					$rows = array_merge( $rows, (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->options} WHERE option_name IN ({$in})", $chunk ), ARRAY_A ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Prepared IN list.
				}
				$payload['tables'][ $wpdb->options ] = $rows;
				break;
			case 'group_cron':
				$payload['cron'] = array();
				foreach ( (array) _get_cron_array() as $timestamp => $hooks ) {
					foreach ( (array) $hooks as $hook => $events ) {
						if ( in_array( (string) $hook, $items, true ) ) {
							foreach ( (array) $events as $event ) {
								$payload['cron'][] = array( 'hook' => (string) $hook, 'timestamp' => (int) $timestamp, 'schedule' => (string) ( $event['schedule'] ?? '' ), 'args' => (array) ( $event['args'] ?? array() ) );
							}
						}
					}
				}
				break;
			case 'autoload_off':
				$payload['autoload'] = array();
				foreach ( $items as $name ) {
					$payload['autoload'][ $name ] = (string) $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Previous autoload flag for undo.
				}
				break;
		}
		return KOZMIG_Backup::write_json( sanitize_key( $plan['action'] . '-' . $plan['target'] ), $payload );
	}

	/** Runs a plan. @return int|\WP_Error Number of removed or changed items. */
	public static function execute( array $plan ) {
		global $wpdb;
		$items = $plan['items'];
		$done  = 0;
		switch ( $plan['action'] ) {
			case 'category':
				$target = $plan['target'];
				if ( in_array( $target, array( 'auto_drafts', 'trash_posts', 'revisions' ), true ) ) {
					foreach ( $items as $id ) {
						$done += wp_delete_post( (int) $id, true ) ? 1 : 0;
					}
				} elseif ( in_array( $target, array( 'spam_comments', 'trash_comments' ), true ) ) {
					foreach ( $items as $id ) {
						$done += wp_delete_comment( (int) $id, true ) ? 1 : 0;
					}
				} elseif ( 'expired_transients' === $target ) {
					foreach ( KOZMIG_Backup::rows( $wpdb->options, 'option_id', $items ) as $row ) {
						$name  = (string) $row['option_name'];
						$value = str_replace( array( '_transient_timeout_', '_site_transient_timeout_' ), array( '_transient_', '_site_transient_' ), $name );
						delete_option( $value );
						$done += delete_option( $name ) ? 1 : 0;
					}
				} elseif ( 'orphan_relationships' === $target ) {
					$in    = implode( ',', array_map( 'absint', $items ) );
					$done += (int) $wpdb->query( "DELETE tr FROM {$wpdb->term_relationships} tr LEFT JOIN {$wpdb->posts} p ON p.ID = tr.object_id JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE p.ID IS NULL AND tt.taxonomy <> 'link_category' AND tr.object_id IN ({$in})" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Integer IN list; condition repeated to stay safe.
				} else {
					$sql = self::category_sql( $target );
					foreach ( array_chunk( array_map( 'absint', $items ), 500 ) as $chunk ) {
						$in    = implode( ',', $chunk );
						$done += (int) $wpdb->query( "DELETE FROM `{$sql[2]}` WHERE `{$sql[3]}` IN ({$in})" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Fixed core table and key; integer IN list.
					}
				}
				break;
			case 'group_options':
				foreach ( $items as $name ) {
					if ( ! KOZMIG_Signatures::is_core_option( (string) $name ) ) {
						$done += delete_option( (string) $name ) ? 1 : 0;
					}
				}
				break;
			case 'group_tables':
				foreach ( $items as $table ) {
					if ( preg_match( '/^[A-Za-z0-9_]+$/', (string) $table ) && str_starts_with( (string) $table, $wpdb->prefix ) ) {
						$done += false !== $wpdb->query( "DROP TABLE IF EXISTS `{$table}`" ) ? 1 : 0; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Validated orphan table, dumped to the backup first, confirmed by the administrator.
					}
				}
				break;
			case 'group_cron':
				foreach ( $items as $hook ) {
					$done += (int) wp_unschedule_hook( (string) $hook );
				}
				break;
			case 'autoload_off':
				foreach ( $items as $name ) {
					$done += false !== $wpdb->update( $wpdb->options, array( 'autoload' => 'off' ), array( 'option_name' => (string) $name ) ) ? 1 : 0; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Autoload flag change, undo kept in the backup.
				}
				wp_cache_delete( 'alloptions', 'options' );
				break;
			case 'optimize':
				foreach ( $items as $table ) {
					if ( preg_match( '/^[A-Za-z0-9_]+$/', (string) $table ) ) {
						$done += false !== $wpdb->query( "OPTIMIZE TABLE `{$table}`" ) ? 1 : 0; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Validated table name.
					}
				}
				break;
		}
		wp_cache_flush();
		KOZMIG_Ownership::clear_cache();
		KOZMIG_Environment_Scanner::clear_cache();
		return $done;
	}

	/* ---------------- Handlers ---------------- */

	private static function guard( string $action ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'koz-migration-cleanup' ) );
		}
		check_admin_referer( $action );
	}

	private static function back( string $tab, array $args ): void {
		wp_safe_redirect( KOZMIG_Admin::url( $tab, $args ) );
		exit;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Every handler below verifies its nonce in guard() or check_ajax_referer().
	public static function handle_plan(): void {
		self::guard( 'kozmig_plan' );
		$action = sanitize_key( wp_unslash( (string) ( $_POST['plan_action'] ?? '' ) ) );
		$target = sanitize_text_field( wp_unslash( (string) ( $_POST['plan_target'] ?? '' ) ) );
		if ( 'autoload_off' === $action && isset( $_POST['options'] ) ) {
			$target = implode( ',', array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['options'] ) ) );
		}
		$tab  = sanitize_key( wp_unslash( (string) ( $_POST['return_tab'] ?? 'cleanup' ) ) );
		$plan = self::build( $action, $target );
		if ( is_wp_error( $plan ) ) {
			self::back( $tab, array( 'kozmig_error' => rawurlencode( $plan->get_error_message() ) ) );
		}
		self::back( 'plan', array( 'plan' => $plan['id'] ) );
	}

	public static function handle_backup(): void {
		self::guard( 'kozmig_backup' );
		$plan = self::plan( sanitize_key( wp_unslash( (string) ( $_POST['plan'] ?? '' ) ) ) );
		if ( null === $plan || self::needs_dump( $plan ) ) {
			self::back( 'cleanup', array( 'kozmig_error' => rawurlencode( __( 'The plan has expired. Prepare it again.', 'koz-migration-cleanup' ) ) ) );
		}
		$file = self::backup_plan( $plan );
		if ( is_wp_error( $file ) ) {
			self::back( 'plan', array( 'plan' => $plan['id'], 'kozmig_error' => rawurlencode( $file->get_error_message() ) ) );
		}
		$plan['backup'] = $file;
		self::save_plan( $plan );
		self::log( 'backup', $plan['label'] . ' → ' . $file, count( $plan['items'] ) );
		self::back( 'plan', array( 'plan' => $plan['id'] ) );
	}

	public static function ajax_dump_step(): void {
		check_ajax_referer( 'kozmig_dump', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
		}
		$plan = self::plan( sanitize_key( wp_unslash( (string) ( $_POST['plan'] ?? '' ) ) ) );
		if ( null === $plan || ! self::needs_dump( $plan ) ) {
			wp_send_json_error( array( 'message' => __( 'The plan has expired. Prepare it again.', 'koz-migration-cleanup' ) ) );
		}
		$step = KOZMIG_Backup::dump_step( $plan['items'], (array) $plan['dump'] );
		if ( is_wp_error( $step ) ) {
			wp_send_json_error( array( 'message' => $step->get_error_message() ) );
		}
		$plan['dump'] = $step['state'];
		if ( $step['done'] ) {
			$plan['backup'] = (string) $step['state']['file'];
			self::log( 'backup', $plan['label'] . ' → ' . $plan['backup'], (int) $step['rows'] );
		}
		self::save_plan( $plan );
		wp_send_json_success( array( 'done' => $step['done'], 'rows' => $step['rows'], 'table' => $step['table'], 'index' => (int) $step['state']['index'], 'tables' => count( $plan['items'] ) ) );
	}

	public static function handle_execute(): void {
		self::guard( 'kozmig_execute' );
		$plan = self::plan( sanitize_key( wp_unslash( (string) ( $_POST['plan'] ?? '' ) ) ) );
		if ( null === $plan ) {
			self::back( 'cleanup', array( 'kozmig_error' => rawurlencode( __( 'The plan has expired. Prepare it again.', 'koz-migration-cleanup' ) ) ) );
		}
		$confirmed = ! empty( $_POST['confirm_backup'] ) && 'DELETE' === strtoupper( trim( sanitize_text_field( wp_unslash( (string) ( $_POST['confirm_word'] ?? '' ) ) ) ) );
		$has_backup = self::no_backup_needed( $plan ) || ( '' !== $plan['backup'] && '' !== KOZMIG_Backup::path( (string) $plan['backup'] ) );
		if ( ! $confirmed || ! $has_backup ) {
			self::back( 'plan', array( 'plan' => $plan['id'], 'kozmig_error' => rawurlencode( __( 'Make the backup first, tick the confirmation and type DELETE.', 'koz-migration-cleanup' ) ) ) );
		}
		$done = self::execute( $plan );
		self::log( $plan['action'], $plan['label'] . ( '' !== $plan['backup'] ? ' (backup ' . $plan['backup'] . ')' : '' ), (int) $done );
		self::drop_plan( $plan['id'] );
		self::back( 'log', array( 'kozmig_notice' => 'executed', 'count' => (int) $done ) );
	}

	public static function handle_cancel(): void {
		self::guard( 'kozmig_cancel' );
		self::drop_plan( sanitize_key( wp_unslash( (string) ( $_POST['plan'] ?? '' ) ) ) );
		self::back( 'cleanup', array() );
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	/* ---------------- Log ---------------- */

	public static function log( string $action, string $detail, int $count ): void {
		$log   = get_option( self::LOG_OPTION, array() );
		$log   = is_array( $log ) ? $log : array();
		$log[] = array( 'time' => current_time( 'mysql' ), 'user' => get_current_user_id(), 'action' => sanitize_key( $action ), 'detail' => sanitize_text_field( $detail ), 'count' => $count );
		update_option( self::LOG_OPTION, array_slice( $log, -200 ), false );
	}

	public static function log_entries(): array {
		$log = get_option( self::LOG_OPTION, array() );
		return array_reverse( is_array( $log ) ? $log : array() );
	}
}
