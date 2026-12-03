<?php
/**
 * Legacy "?attachment_id=N" links: which file each one points to, a dry run
 * and an optional replacement with the direct file URL (backup first, in
 * small batches, WordPress revisions kept).
 *
 * @package KOZ_Migration_Cleanup
 */

namespace ramirkz\kozmig;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class KOZMIG_Links {
	private const PATTERN = '#(?:https?://[^"\'\s<>]*?)?/?\?(?:[^"\'\s<>]*?&(?:amp;)?)?attachment_id=(\d+)[^"\'\s<>]*#i';
	private const BATCH   = 25;
	private const STATE   = 'kozmig_links_state';

	public static function init(): void {
		add_action( 'admin_post_kozmig_links_backup', array( __CLASS__, 'handle_backup' ) );
		add_action( 'wp_ajax_kozmig_links_step', array( __CLASS__, 'ajax_step' ) );
	}

	private static function where(): string {
		global $wpdb;
		return "post_status IN ('publish','private','draft','future') AND post_type NOT IN ('revision','attachment','nav_menu_item') AND post_content LIKE '%attachment\\_id=%'";
	}

	/** Dry run: posts, links, resolvable and missing targets, examples. */
	public static function report( bool $force = false ): array {
		$cached = $force ? false : get_transient( 'kozmig_links_v100' );
		if ( is_array( $cached ) ) {
			return array_merge( $cached, array( 'state' => self::state() ) );
		}
		$report = self::scan();
		set_transient( 'kozmig_links_v100', $report, 10 * MINUTE_IN_SECONDS );
		return array_merge( $report, array( 'state' => self::state() ) );
	}

	private static function scan(): array {
		global $wpdb;
		$where = self::where();
		$posts = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE {$where}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Fixed read-only query.
		$links = 0;
		$found = 0;
		$missing = 0;
		$examples = array();
		$offset = 0;
		do {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content FROM {$wpdb->posts} WHERE {$where} ORDER BY ID LIMIT %d, 200", $offset ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Read-only batch.
			foreach ( (array) $rows as $row ) {
				if ( ! preg_match_all( self::PATTERN, (string) $row['post_content'], $m ) ) {
					continue;
				}
				foreach ( $m[1] as $index => $id ) {
					$links++;
					$url = wp_get_attachment_url( (int) $id );
					if ( $url ) {
						$found++;
					} else {
						$missing++;
					}
					$from = html_entity_decode( (string) $m[0][ $index ] );
					if ( count( $examples ) < 15 && ! isset( $examples[ $from ] ) ) {
						$examples[ $from ] = array( 'post' => get_permalink( (int) $row['ID'] ) ?: '', 'from' => html_entity_decode( (string) $m[0][ $index ] ), 'to' => $url ? (string) $url : '' );
					}
				}
			}
			$offset += 200;
		} while ( ! empty( $rows ) && $offset < 20000 );
		return array( 'posts' => $posts, 'links' => $links, 'resolvable' => $found, 'missing' => $missing, 'examples' => array_values( $examples ) );
	}

	public static function state(): array {
		$state = get_option( self::STATE, array() );
		return is_array( $state ) ? $state : array();
	}

	/** Replaces resolvable links in one post's content. */
	public static function replace( string $content ): string {
		return (string) preg_replace_callback(
			self::PATTERN,
			static function ( array $m ): string {
				$url = wp_get_attachment_url( (int) $m[1] );
				return $url ? esc_url_raw( (string) $url ) : $m[0];
			},
			$content
		);
	}

	public static function handle_backup(): void {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'koz-migration-cleanup' ) );
		}
		check_admin_referer( 'kozmig_links_backup' );
		$where = self::where();
		$rows  = (array) $wpdb->get_results( "SELECT ID, post_content FROM {$wpdb->posts} WHERE {$where} ORDER BY ID", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Backup of the affected content.
		$file  = KOZMIG_Backup::write_json( 'attachment-links', array( 'plugin' => 'koz-migration-cleanup', 'created' => gmdate( 'c' ), 'site' => home_url( '/' ), 'tables' => array( $wpdb->posts => $rows ) ) );
		if ( is_wp_error( $file ) ) {
			wp_safe_redirect( KOZMIG_Admin::url( 'links', array( 'kozmig_error' => rawurlencode( $file->get_error_message() ) ) ) );
			exit;
		}
		update_option( self::STATE, array( 'backup' => $file, 'last_id' => 0, 'changed' => 0, 'created' => time() ), false );
		KOZMIG_Cleanup::log( 'backup', 'attachment links → ' . $file, count( $rows ) );
		wp_safe_redirect( KOZMIG_Admin::url( 'links', array( 'kozmig_notice' => 'links_backup' ) ) );
		exit;
	}

	public static function ajax_step(): void {
		global $wpdb;
		check_ajax_referer( 'kozmig_links', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
		}
		$state = self::state();
		if ( empty( $state['backup'] ) || '' === KOZMIG_Backup::path( (string) $state['backup'] ) || 'REPLACE' !== strtoupper( sanitize_text_field( wp_unslash( (string) ( $_POST['confirm'] ?? '' ) ) ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Make the backup first and type REPLACE.', 'koz-migration-cleanup' ) ) );
		}
		$where = self::where();
		$rows  = (array) $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content FROM {$wpdb->posts} WHERE {$where} AND ID > %d ORDER BY ID LIMIT %d", (int) $state['last_id'], self::BATCH ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Batch.
		foreach ( $rows as $row ) {
			$new = self::replace( (string) $row['post_content'] );
			if ( $new !== $row['post_content'] ) {
				wp_update_post( array( 'ID' => (int) $row['ID'], 'post_content' => wp_slash( $new ) ) );
				$state['changed']++;
			}
			$state['last_id'] = (int) $row['ID'];
		}
		update_option( self::STATE, $state, false );
		$done = count( $rows ) < self::BATCH;
		if ( $done ) {
			KOZMIG_Cleanup::log( 'links_replaced', 'attachment_id links', (int) $state['changed'] );
			KOZMIG_Environment_Scanner::clear_cache();
			KOZMIG_Ownership::clear_cache();
		}
		wp_send_json_success( array( 'done' => $done, 'changed' => (int) $state['changed'], 'last_id' => (int) $state['last_id'] ) );
	}
}
