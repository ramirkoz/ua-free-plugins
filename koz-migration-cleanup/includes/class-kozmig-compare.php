<?php
/**
 * Compares an uploaded environment snapshot with the current site.
 *
 * @package KOZ_Migration_Cleanup
 */

namespace ramirkz\kozmig;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class KOZMIG_Compare {
	private const RESULT = 'kozmig_compare_result';

	public static function init(): void {
		add_action( 'admin_post_kozmig_compare', array( __CLASS__, 'handle' ) );
	}

	public static function diff( array $old, array $new ): array {
		$plugins = static function ( array $report ): array {
			$out = array();
			foreach ( (array) ( $report['plugins'] ?? array() ) as $plugin ) {
				$out[ (string) $plugin['file'] ] = array( 'name' => (string) $plugin['name'], 'version' => (string) $plugin['version'], 'status' => (string) $plugin['status'] );
			}
			return $out;
		};
		$tables = static function ( array $report ): array {
			$out = array();
			foreach ( (array) ( $report['database']['tables'] ?? array() ) as $table ) {
				$out[ (string) $table['name'] ] = (int) ( $table['data_bytes'] ?? 0 ) + (int) ( $table['index_bytes'] ?? 0 );
			}
			return $out;
		};
		$po = $plugins( $old );
		$pn = $plugins( $new );
		$to = $tables( $old );
		$tn = $tables( $new );
		$changed = array();
		foreach ( $pn as $file => $plugin ) {
			if ( isset( $po[ $file ] ) && ( $po[ $file ]['version'] !== $plugin['version'] || $po[ $file ]['status'] !== $plugin['status'] ) ) {
				$changed[] = $plugin['name'] . ': ' . $po[ $file ]['version'] . ' (' . $po[ $file ]['status'] . ') → ' . $plugin['version'] . ' (' . $plugin['status'] . ')';
			}
		}
		$grown = array();
		foreach ( $tn as $name => $bytes ) {
			if ( isset( $to[ $name ] ) && abs( $bytes - $to[ $name ] ) > MB_IN_BYTES ) {
				$grown[] = $name . ': ' . size_format( $to[ $name ] ) . ' → ' . size_format( $bytes );
			}
		}
		$cron_old = (array) ( $old['cron']['hooks'] ?? array() );
		$cron_new = (array) ( $new['cron']['hooks'] ?? array() );
		return array(
			'old_generated'    => (string) ( $old['generated_at'] ?? '' ),
			'plugins_added'    => array_values( array_map( static fn( array $p ): string => $p['name'] . ' ' . $p['version'], array_diff_key( $pn, $po ) ) ),
			'plugins_removed'  => array_values( array_map( static fn( array $p ): string => $p['name'] . ' ' . $p['version'], array_diff_key( $po, $pn ) ) ),
			'plugins_changed'  => $changed,
			'tables_added'     => array_keys( array_diff_key( $tn, $to ) ),
			'tables_removed'   => array_keys( array_diff_key( $to, $tn ) ),
			'tables_changed'   => $grown,
			'database_before'  => array_sum( $to ),
			'database_after'   => array_sum( $tn ),
			'autoload_before'  => (int) ( $old['database']['autoload_bytes'] ?? 0 ),
			'autoload_after'   => (int) ( $new['database']['autoload_bytes'] ?? 0 ),
			'cron_added'       => array_values( array_diff( $cron_new, $cron_old ) ),
			'cron_removed'     => array_values( array_diff( $cron_old, $cron_new ) ),
		);
	}

	public static function result(): array {
		$result = get_transient( self::RESULT );
		return is_array( $result ) ? $result : array();
	}

	public static function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'koz-migration-cleanup' ) );
		}
		check_admin_referer( 'kozmig_compare' );
		$file = $_FILES['snapshot'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated below; only the temporary file is read.
		$tmp  = is_array( $file ) ? (string) ( $file['tmp_name'] ?? '' ) : '';
		if ( '' === $tmp || ! is_uploaded_file( $tmp ) || (int) ( $file['size'] ?? 0 ) > 20 * MB_IN_BYTES ) {
			wp_safe_redirect( KOZMIG_Admin::url( 'compare', array( 'kozmig_error' => rawurlencode( __( 'Upload a JSON snapshot exported by this plugin (up to 20 MB).', 'koz-migration-cleanup' ) ) ) ) );
			exit;
		}
		$old = json_decode( (string) file_get_contents( $tmp ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads the uploaded temporary file.
		if ( ! is_array( $old ) || empty( $old['plugins'] ) ) {
			wp_safe_redirect( KOZMIG_Admin::url( 'compare', array( 'kozmig_error' => rawurlencode( __( 'This is not an environment snapshot of KOZ Migration & Cleanup.', 'koz-migration-cleanup' ) ) ) ) );
			exit;
		}
		set_transient( self::RESULT, self::diff( $old, KOZMIG_Environment_Scanner::environment( true ) ), HOUR_IN_SECONDS );
		wp_safe_redirect( KOZMIG_Admin::url( 'compare', array( 'kozmig_notice' => 'compared' ) ) );
		exit;
	}
}
