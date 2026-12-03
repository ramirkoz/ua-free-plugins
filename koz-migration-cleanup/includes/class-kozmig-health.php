<?php
/**
 * Site Health tests and the public read-only status.
 *
 * @package KOZ_Migration_Cleanup
 */

namespace ramirkz\kozmig;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class KOZMIG_Health {
	public static function init(): void {
		add_filter( 'site_status_tests', array( __CLASS__, 'register' ) );
		add_filter( 'kozmig_public_status', array( __CLASS__, 'status' ) );
	}

	public static function status( $value = null ): array {
		$report = KOZMIG_Ownership::report();
		$legacy = 0;
		foreach ( $report['groups'] as $group ) {
			$legacy += 'legacy' === $group['kind'] ? count( $group['tables'] ) : 0;
		}
		return array(
			'version'        => KOZMIG_VERSION,
			'autoload_bytes' => (int) $report['autoload_bytes'],
			'orphan_bytes'   => (int) $report['totals']['orphan_bytes'],
			'orphan_tables'  => (int) $report['totals']['orphan_tables'],
			'orphan_options' => (int) $report['totals']['orphan_options'],
			'legacy_tables'  => $legacy,
			'scanned_at'     => (string) $report['generated_at'],
		);
	}

	public static function register( array $tests ): array {
		$tests['direct']['kozmig_database'] = array(
			'label' => __( 'Database leftovers', 'koz-migration-cleanup' ),
			'test'  => array( __CLASS__, 'run' ),
		);
		return $tests;
	}

	public static function run(): array {
		$status   = self::status();
		$problems = array();
		if ( $status['autoload_bytes'] > 800 * KB_IN_BYTES ) {
			/* translators: %s: size. */
			$problems[] = sprintf( __( 'Autoloaded options take %s; more than 800 KB slows every page.', 'koz-migration-cleanup' ), size_format( $status['autoload_bytes'] ) );
		}
		if ( $status['orphan_bytes'] > 50 * MB_IN_BYTES ) {
			/* translators: %s: size. */
			$problems[] = sprintf( __( 'Data of removed or inactive plugins takes %s.', 'koz-migration-cleanup' ), size_format( $status['orphan_bytes'] ) );
		}
		if ( $status['legacy_tables'] > 0 ) {
			/* translators: %d: number of tables. */
			$problems[] = sprintf( __( '%d tables of former UA FREE packages are still in the database.', 'koz-migration-cleanup' ), $status['legacy_tables'] );
		}
		$description = '<p>' . esc_html__( 'Checks autoloaded options and data left by removed plugins.', 'koz-migration-cleanup' ) . '</p>';
		if ( ! empty( $problems ) ) {
			$description .= '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $problems ) ) . '</li></ul>';
		}
		return array(
			'label'       => empty( $problems ) ? __( 'No significant database leftovers', 'koz-migration-cleanup' ) : __( 'The database has leftovers of removed plugins', 'koz-migration-cleanup' ),
			'status'      => empty( $problems ) ? 'good' : 'recommended',
			'badge'       => array( 'label' => __( 'Performance', 'koz-migration-cleanup' ), 'color' => empty( $problems ) ? 'blue' : 'orange' ),
			'description' => $description,
			'actions'     => '<p><a href="' . esc_url( KOZMIG_Admin::url( 'database' ) ) . '">' . esc_html__( 'Open Migration & Cleanup', 'koz-migration-cleanup' ) . '</a></p>',
			'test'        => 'kozmig_database',
		);
	}
}
