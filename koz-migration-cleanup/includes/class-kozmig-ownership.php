<?php
/**
 * Finds the owner of options, tables, cron hooks and post meta keys and groups
 * them, so that leftovers of removed plugins become visible. Names, sizes and
 * counts only; option values are never read into the report.
 *
 * @package KOZ_Migration_Cleanup
 */

namespace ramirkz\kozmig;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class KOZMIG_Ownership {
	private const CACHE_KEY = 'kozmig_ownership_v101';
	private const CACHE_TTL = 15 * MINUTE_IN_SECONDS;

	/** @var array<string,array{name:string,status:string,tokens:string[]}>|null */
	private static ?array $installed = null;

	/** Installed plugins with the name tokens their data usually starts with. */
	private static function installed(): array {
		if ( null !== self::$installed ) {
			return self::$installed;
		}
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		self::$installed = array();
		foreach ( get_plugins() as $file => $data ) {
			$slug   = dirname( (string) $file );
			$slug   = '.' === $slug ? basename( (string) $file, '.php' ) : $slug;
			$tokens = array( $slug, str_replace( '-', '_', $slug ), str_replace( '-', '', $slug ) );
			if ( ! empty( $data['TextDomain'] ) ) {
				$tokens[] = strtolower( (string) $data['TextDomain'] );
				$tokens[] = str_replace( '-', '_', strtolower( (string) $data['TextDomain'] ) );
			}
			self::$installed[ $slug ] = array(
				'name'   => wp_strip_all_tags( (string) ( $data['Name'] ?? $slug ) ),
				'status' => ( is_plugin_active( (string) $file ) || ( is_multisite() && is_plugin_active_for_network( (string) $file ) ) ) ? 'active' : 'inactive',
				'tokens' => array_values( array_unique( array_filter( $tokens, static fn( string $token ): bool => strlen( $token ) >= 3 ) ) ),
			);
		}
		return self::$installed;
	}

	public static function plugin_status( string $slug ): string {
		$installed = self::installed();
		return isset( $installed[ $slug ] ) ? $installed[ $slug ]['status'] : 'not_installed';
	}

	/**
	 * Owner of one item.
	 *
	 * @param string $type option|table|cron|postmeta
	 * @return array{id:string,name:string,kind:string,status:string,slug:string,successor:string,successor_status:string}
	 */
	public static function resolve( string $name, string $type ): array {
		global $wpdb;
		$key = strtolower( $name );
		if ( 'table' === $type ) {
			$key = str_starts_with( $key, strtolower( $wpdb->prefix ) ) ? substr( $key, strlen( $wpdb->prefix ) ) : $key;
			if ( in_array( $key, KOZMIG_Signatures::core_tables(), true ) ) {
				return self::owner( 'core', 'WordPress', 'core', 'core' );
			}
		} elseif ( 'option' === $type ) {
			$key = (string) preg_replace( '/^_(site_)?transient_(timeout_)?/', '', $key );
			if ( KOZMIG_Signatures::is_core_option( $name ) || ( null === KOZMIG_Signatures::match( $key ) && KOZMIG_Signatures::is_core_key( $key ) ) ) {
				return self::owner( 'core', 'WordPress', 'core', 'core' );
			}
		} elseif ( 'cron' === $type && in_array( $name, KOZMIG_Signatures::core_cron(), true ) ) {
			return self::owner( 'core', 'WordPress', 'core', 'core' );
		} elseif ( 'postmeta' === $type ) {
			$key = ltrim( $key, '_' );
			if ( preg_match( '/^(wp_|edit_|menu_item_|thumbnail_id|oembed|encloseme|pingme|trackbackme)/', $key ) ) {
				return self::owner( 'core', 'WordPress', 'core', 'core' );
			}
		}

		$signature = KOZMIG_Signatures::match( $key );
		if ( null !== $signature ) {
			$slug   = (string) $signature['slug'];
			$status = '' !== $slug ? self::plugin_status( $slug ) : ( 'shared' === $signature['kind'] ? 'shared' : 'not_installed' );
			$owner  = self::owner( 'sig:' . $signature['prefix'], (string) $signature['name'], (string) $signature['kind'], $status, $slug );
			if ( ! empty( $signature['successor'] ) ) {
				$owner['successor']        = (string) $signature['successor'];
				$owner['successor_status'] = self::plugin_status( (string) $signature['successor'] );
				$owner['successor_prefix'] = (string) ( $signature['successor_prefix'] ?? '' );
			}
			return $owner;
		}

		foreach ( self::installed() as $slug => $plugin ) {
			foreach ( $plugin['tokens'] as $token ) {
				if ( str_starts_with( ltrim( $key, '_' ), $token ) ) {
					$next = substr( ltrim( $key, '_' ), strlen( $token ), 1 );
					if ( '' === $next || '_' === $next || '-' === $next ) {
						return self::owner( 'plugin:' . $slug, $plugin['name'], 'plugin', $plugin['status'], $slug );
					}
				}
			}
		}

		$prefix = (string) ( preg_split( '/[_\-]/', ltrim( $key, '_' ) )[0] ?? $key );
		if ( 'table' === $type && preg_match( '/^([a-z0-9]+)_(.+)$/', $key, $parts ) && null !== KOZMIG_Signatures::match( $parts[2] ) ) {
			/* translators: %s: table prefix. */
			return self::owner( 'unknown:prefix-' . $parts[1], sprintf( __( 'Tables with the extra prefix %s (copy of plugin tables)', 'koz-migration-cleanup' ), $wpdb->prefix . $parts[1] . '_' ), 'unknown', 'unknown' );
		}
		return self::owner( 'unknown:' . $prefix, $prefix, 'unknown', 'unknown' );
	}

	private static function owner( string $id, string $name, string $kind, string $status, string $slug = '' ): array {
		return array( 'id' => $id, 'name' => $name, 'kind' => $kind, 'status' => $status, 'slug' => $slug, 'successor' => '', 'successor_status' => '', 'successor_prefix' => '' );
	}

	/** True when the plugin cleanup may touch data of this owner. */
	public static function cleanable( array $owner ): bool {
		return ! in_array( $owner['kind'], array( 'core', 'shared', 'unknown' ), true ) && 'active' !== $owner['status'];
	}

	/** @return array<int,array{name:string,bytes:int,autoload:string}> */
	public static function options(): array {
		global $wpdb;
		$rows = $wpdb->get_results( "SELECT option_name, LENGTH(option_value) AS bytes, autoload FROM {$wpdb->options}", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only size inventory; values are not selected.
		return array_map( static fn( array $row ): array => array( 'name' => (string) $row['option_name'], 'bytes' => (int) $row['bytes'], 'autoload' => (string) $row['autoload'] ), is_array( $rows ) ? $rows : array() );
	}

	/** @return array<int,array{name:string,rows:int,bytes:int,free:int,engine:string}> */
	public static function tables(): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only table inventory.
		$out  = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$out[] = array(
				'name'   => (string) $row['Name'],
				'rows'   => (int) ( $row['Rows'] ?? 0 ),
				'bytes'  => (int) ( $row['Data_length'] ?? 0 ) + (int) ( $row['Index_length'] ?? 0 ),
				'free'   => (int) ( $row['Data_free'] ?? 0 ),
				'engine' => (string) ( $row['Engine'] ?? '' ),
			);
		}
		return $out;
	}

	/** @return array<string,array{events:int,next:int,callback:bool,schedules:string[]}> */
	public static function cron(): array {
		$out = array();
		foreach ( (array) _get_cron_array() as $timestamp => $hooks ) {
			foreach ( (array) $hooks as $hook => $events ) {
				$hook = (string) $hook;
				if ( ! isset( $out[ $hook ] ) ) {
					$out[ $hook ] = array( 'events' => 0, 'next' => (int) $timestamp, 'callback' => has_action( $hook ) !== false, 'schedules' => array() );
				}
				$out[ $hook ]['events'] += count( (array) $events );
				$out[ $hook ]['next']    = min( $out[ $hook ]['next'], (int) $timestamp );
				foreach ( (array) $events as $event ) {
					$out[ $hook ]['schedules'][] = (string) ( $event['schedule'] ?? 'single' );
				}
				$out[ $hook ]['schedules'] = array_values( array_unique( $out[ $hook ]['schedules'] ) );
			}
		}
		ksort( $out );
		return $out;
	}

	/** @return array<int,array{key:string,rows:int,bytes:int}> */
	public static function postmeta_keys(): array {
		global $wpdb;
		$rows = $wpdb->get_results( "SELECT meta_key, COUNT(*) AS c, SUM(LENGTH(meta_value)) AS b FROM {$wpdb->postmeta} GROUP BY meta_key", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only meta key inventory.
		return array_map( static fn( array $row ): array => array( 'key' => (string) $row['meta_key'], 'rows' => (int) $row['c'], 'bytes' => (int) $row['b'] ), is_array( $rows ) ? $rows : array() );
	}

	/**
	 * Owner groups with their options, tables, cron hooks and meta keys.
	 *
	 * @return array{generated_at:string,groups:array<string,array>,top_options:array,autoload_bytes:int,totals:array}
	 */
	public static function report( bool $force = false ): array {
		if ( ! $force ) {
			$cached = get_transient( self::CACHE_KEY );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}
		$groups   = array();
		$add      = static function ( array $owner, string $type, array $item ) use ( &$groups ): void {
			$id = $owner['id'];
			if ( ! isset( $groups[ $id ] ) ) {
				$groups[ $id ] = array_merge( $owner, array( 'options' => array(), 'tables' => array(), 'cron' => array(), 'postmeta' => array(), 'bytes' => 0, 'autoload_bytes' => 0 ) );
			}
			$groups[ $id ][ $type ][] = $item;
			$groups[ $id ]['bytes']  += (int) ( $item['bytes'] ?? 0 );
			if ( 'options' === $type && self::is_autoload( (string) $item['autoload'] ) ) {
				$groups[ $id ]['autoload_bytes'] += (int) $item['bytes'];
			}
		};
		$options  = self::options();
		$autoload = 0;
		foreach ( $options as $option ) {
			$add( self::resolve( $option['name'], 'option' ), 'options', $option );
			$autoload += self::is_autoload( $option['autoload'] ) ? $option['bytes'] : 0;
		}
		foreach ( self::tables() as $table ) {
			$add( self::resolve( $table['name'], 'table' ), 'tables', $table );
		}
		foreach ( self::cron() as $hook => $info ) {
			$add( self::resolve( $hook, 'cron' ), 'cron', array_merge( array( 'hook' => $hook ), $info ) );
		}
		foreach ( self::postmeta_keys() as $meta ) {
			$add( self::resolve( $meta['key'], 'postmeta' ), 'postmeta', $meta );
		}
		foreach ( $groups as &$group ) {
			usort( $group['options'], static fn( array $a, array $b ): int => $b['bytes'] <=> $a['bytes'] );
			usort( $group['tables'], static fn( array $a, array $b ): int => $b['bytes'] <=> $a['bytes'] );
			$group['cleanable'] = self::cleanable( $group );
			$group['legacy_safe'] = 'legacy' === $group['kind'] && 'active' === $group['successor_status'];
		}
		unset( $group );
		uasort( $groups, static fn( array $a, array $b ): int => $b['bytes'] <=> $a['bytes'] );

		usort( $options, static fn( array $a, array $b ): int => $b['bytes'] <=> $a['bytes'] );
		$top = array();
		foreach ( array_slice( $options, 0, 50 ) as $option ) {
			$owner = self::resolve( $option['name'], 'option' );
			$top[] = array_merge( $option, array( 'owner' => $owner['name'], 'owner_status' => $owner['status'], 'owner_kind' => $owner['kind'] ) );
		}
		$report = array(
			'generated_at'   => current_time( 'mysql' ),
			'groups'         => $groups,
			'top_options'    => $top,
			'autoload_bytes' => $autoload,
			'totals'         => self::totals( $groups ),
		);
		set_transient( self::CACHE_KEY, $report, self::CACHE_TTL );
		return $report;
	}

	public static function clear_cache(): void {
		delete_transient( self::CACHE_KEY );
		delete_transient( 'kozmig_counts_v100' );
		delete_transient( 'kozmig_links_v100' );
	}

	public static function is_autoload( string $value ): bool {
		return in_array( $value, array( 'yes', 'on', 'auto', 'auto-on' ), true );
	}

	/** Size of data whose owner is not an active plugin or core. */
	private static function totals( array $groups ): array {
		$out = array( 'orphan_bytes' => 0, 'orphan_tables' => 0, 'orphan_options' => 0, 'orphan_cron' => 0, 'legacy_bytes' => 0 );
		foreach ( $groups as $group ) {
			if ( ! $group['cleanable'] ) {
				continue;
			}
			$out['orphan_bytes']   += $group['bytes'];
			$out['orphan_tables']  += count( $group['tables'] );
			$out['orphan_options'] += count( $group['options'] );
			$out['orphan_cron']    += count( $group['cron'] );
			$out['legacy_bytes']   += 'legacy' === $group['kind'] ? $group['bytes'] : 0;
		}
		return $out;
	}

	/** Group by id from a fresh report (used before an action). */
	public static function group( string $id ): ?array {
		$report = self::report( true );
		return $report['groups'][ $id ] ?? null;
	}
}
