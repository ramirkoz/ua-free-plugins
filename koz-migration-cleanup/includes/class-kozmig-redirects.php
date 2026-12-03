<?php
/**
 * Old-slug redirect candidates checked against the live site and KOZ 404
 * Guard: what happens today at the old URL, how often it was requested, and an
 * optional 301 rule in 404 Guard created after confirmation.
 *
 * @package KOZ_Migration_Cleanup
 */

namespace ramirkz\kozmig;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class KOZMIG_Redirects {
	private const RULES = '\\ramirkz\\koz404\\KOZ404_Rules';
	private const LOG   = '\\ramirkz\\koz404\\KOZ404_Log';
	private const CACHE = 'kozmig_redirect_check';

	public static function init(): void {
		add_action( 'admin_post_kozmig_redirect_check', array( __CLASS__, 'handle_check' ) );
		add_action( 'admin_post_kozmig_redirect_create', array( __CLASS__, 'handle_create' ) );
	}

	public static function guard_available(): bool {
		return class_exists( self::RULES ) && method_exists( self::RULES, 'save_redirect' );
	}

	/** Candidates from the content scanner, with the last live check. */
	public static function candidates(): array {
		$map    = KOZMIG_Content_Migration_Scanner::report()['old_slug_redirect_map'];
		$checks = get_option( self::CACHE, array() );
		$checks = is_array( $checks ) ? $checks : array();
		$out    = array();
		foreach ( (array) $map['items'] as $item ) {
			$source = (string) $item['source_path'];
			if ( '' === $source ) {
				continue;
			}
			$out[] = array_merge( $item, array( 'check' => $checks[ $source ] ?? null, 'rule' => self::guard_available() && call_user_func( array( self::RULES, 'has_redirect_source' ), $source ) ) );
		}
		return $out;
	}

	/** Requests of the old path in the 404 Guard log. */
	private static function hits( string $path ): int {
		if ( ! class_exists( self::LOG ) || ! method_exists( self::LOG, 'query' ) ) {
			return 0;
		}
		$result = call_user_func( array( self::LOG, 'query' ), array( 'view' => 'all', 'search' => untrailingslashit( $path ), 'per_page' => 10, 'show_ignored' => true ) );
		$hits   = 0;
		foreach ( (array) ( $result['rows'] ?? array() ) as $row ) {
			if ( untrailingslashit( (string) ( $row['path'] ?? '' ) ) === untrailingslashit( $path ) ) {
				$hits += (int) ( $row['hits'] ?? 0 );
			}
		}
		return $hits;
	}

	public static function handle_check(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'koz-migration-cleanup' ) );
		}
		check_admin_referer( 'kozmig_redirect_check' );
		$checks = array();
		foreach ( array_slice( self::candidates(), 0, 60 ) as $item ) {
			$source   = (string) $item['source_path'];
			$response = wp_safe_remote_head( home_url( $source ), array( 'timeout' => 8, 'redirection' => 0, 'user-agent' => 'KOZ-Migration-Cleanup/' . KOZMIG_VERSION ) );
			$status   = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
			$location = is_wp_error( $response ) ? '' : (string) wp_remote_retrieve_header( $response, 'location' );
			$target   = untrailingslashit( (string) wp_parse_url( $location, PHP_URL_PATH ) );
			$checks[ $source ] = array(
				'status'  => $status,
				'to'      => $target,
				'ok'      => in_array( $status, array( 301, 308 ), true ) && mb_strtolower( rawurldecode( untrailingslashit( (string) $item['target_path'] ) ) ) === mb_strtolower( rawurldecode( $target ) ),
				'hits'    => self::hits( $source ),
				'checked' => current_time( 'mysql' ),
			);
		}
		update_option( self::CACHE, $checks, false );
		wp_safe_redirect( KOZMIG_Admin::url( 'redirects', array( 'kozmig_notice' => 'checked' ) ) );
		exit;
	}

	/** A rule may be created only when the old URL was checked and really returns 404 or 410. */
	public static function creatable( array $item ): bool {
		return ! $item['rule'] && is_array( $item['check'] ) && in_array( (int) $item['check']['status'], array( 404, 410 ), true );
	}

	public static function handle_create(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'koz-migration-cleanup' ) );
		}
		check_admin_referer( 'kozmig_redirect_create' );
		if ( ! self::guard_available() || empty( $_POST['confirm'] ) ) {
			wp_safe_redirect( KOZMIG_Admin::url( 'redirects', array( 'kozmig_error' => rawurlencode( __( 'KOZ 404 Guard 2.2 or newer is required, and the confirmation must be ticked.', 'koz-migration-cleanup' ) ) ) ) );
			exit;
		}
		$selected = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['sources'] ?? array() ) );
		$created  = 0;
		foreach ( self::candidates() as $item ) {
			if ( ! in_array( (string) $item['source_path'], $selected, true ) || ! self::creatable( $item ) ) {
				continue;
			}
			$error = call_user_func( array( self::RULES, 'save_redirect' ), array( 'source' => $item['source_path'], 'target' => home_url( (string) $item['target_path'] ), 'status' => 301, 'type' => 'exact', 'origin' => 'kozmig' ) );
			$created += '' === $error ? 1 : 0;
		}
		KOZMIG_Cleanup::log( 'redirects_created', __( 'Old-slug redirects in KOZ 404 Guard', 'koz-migration-cleanup' ), $created );
		wp_safe_redirect( KOZMIG_Admin::url( 'redirects', array( 'kozmig_notice' => 'redirects', 'count' => $created ) ) );
		exit;
	}
}
