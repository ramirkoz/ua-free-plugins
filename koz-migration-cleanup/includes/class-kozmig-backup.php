<?php
/**
 * Backups made before any cleanup: gzip JSON with the exact rows that will be
 * removed, and gzip SQL dumps (written in steps) for tables that will be
 * dropped. Files live in a protected uploads folder with random names.
 *
 * @package KOZ_Migration_Cleanup
 */

namespace ramirkz\kozmig;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class KOZMIG_Backup {
	private const DIR        = 'koz-migration-backups';
	private const DUMP_CHUNK = 2000;

	public static function init(): void {
		add_action( 'admin_post_kozmig_backup_download', array( __CLASS__, 'download' ) );
		add_action( 'admin_post_kozmig_backup_delete', array( __CLASS__, 'delete' ) );
		add_action( 'admin_post_kozmig_backup_restore', array( __CLASS__, 'restore' ) );
	}

	/** @return string|\WP_Error */
	public static function dir() {
		$upload = wp_upload_dir();
		if ( ! empty( $upload['error'] ) ) {
			return new \WP_Error( 'upload_error', (string) $upload['error'] );
		}
		$dir = trailingslashit( (string) $upload['basedir'] ) . self::DIR;
		if ( ! wp_mkdir_p( $dir ) ) {
			return new \WP_Error( 'backup_dir', __( 'The backup folder could not be created.', 'koz-migration-cleanup' ) );
		}
		foreach ( array( 'index.php' => "<?php\n// Silence is golden.\n", '.htaccess' => "Require all denied\nDeny from all\n", 'web.config' => '<?xml version="1.0"?><configuration><system.webServer><authorization><deny users="*" /></authorization></system.webServer></configuration>' ) as $file => $content ) {
			if ( ! file_exists( trailingslashit( $dir ) . $file ) ) {
				file_put_contents( trailingslashit( $dir ) . $file, $content ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Protection files for the private backup folder.
			}
		}
		return $dir;
	}

	private static function new_name( string $label, string $extension ): string {
		// sanitize_file_name() would turn the double extension into json_.gz, so the name is built from safe characters only.
		$label = trim( (string) preg_replace( '/[^a-z0-9_]+/', '-', strtolower( $label ) ), '-' );
		return 'kozmig-' . substr( $label, 0, 60 ) . '-' . gmdate( 'Ymd-His' ) . '-' . strtolower( wp_generate_password( 12, false, false ) ) . '.' . $extension;
	}

	/** @return string|\WP_Error File name. */
	public static function write_json( string $label, array $payload ) {
		$dir = self::dir();
		if ( is_wp_error( $dir ) ) {
			return $dir;
		}
		$name = self::new_name( $label, 'json.gz' );
		$data = gzencode( (string) wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), 6 );
		if ( false === $data || false === file_put_contents( trailingslashit( $dir ) . $name, $data ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Private backup file.
			return new \WP_Error( 'backup_write', __( 'The backup file could not be written.', 'koz-migration-cleanup' ) );
		}
		return $name;
	}

	public static function path( string $name ): string {
		$dir  = self::dir();
		$name = basename( $name );
		if ( is_wp_error( $dir ) || ! preg_match( '/^kozmig-[a-z0-9._-]+\.(json|sql)_?\.gz$/i', $name ) ) {
			return '';
		}
		$path = trailingslashit( $dir ) . $name;
		return is_file( $path ) ? $path : '';
	}

	/** Rows of a table selected by a primary-key list, for the JSON backup. */
	public static function rows( string $table, string $key, array $ids ): array {
		global $wpdb;
		$ids = array_values( array_filter( array_map( 'absint', $ids ) ) );
		if ( empty( $ids ) ) {
			return array();
		}
		$out = array();
		foreach ( array_chunk( $ids, 500 ) as $chunk ) {
			$in   = implode( ',', $chunk );
			$rows = $wpdb->get_results( "SELECT * FROM `{$table}` WHERE `{$key}` IN ({$in})", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table and key are fixed core names; IDs are integers.
			$out  = array_merge( $out, is_array( $rows ) ? $rows : array() );
		}
		return $out;
	}

	/* ---------------- SQL dump in steps ---------------- */

	private static function primary_key( string $table ): string {
		global $wpdb;
		$keys = $wpdb->get_results( "SHOW KEYS FROM `{$table}` WHERE Key_name = 'PRIMARY'", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name is validated by the caller.
		if ( ! is_array( $keys ) || 1 !== count( $keys ) ) {
			return '';
		}
		$column = (string) $keys[0]['Column_name'];
		$type   = $wpdb->get_row( $wpdb->prepare( "SHOW COLUMNS FROM `{$table}` LIKE %s", $column ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- See above.
		return is_array( $type ) && preg_match( '/int/i', (string) $type['Type'] ) ? $column : '';
	}

	/**
	 * Writes the next part of the dump. State: file, table index, cursor.
	 *
	 * @return array{state:array,done:bool,rows:int,table:string}|\WP_Error
	 */
	public static function dump_step( array $tables, array $state ) {
		global $wpdb;
		$dir = self::dir();
		if ( is_wp_error( $dir ) ) {
			return $dir;
		}
		if ( empty( $state['file'] ) ) {
			$state = array( 'file' => self::new_name( 'tables', 'sql.gz' ), 'index' => 0, 'cursor' => 0, 'rows' => 0, 'started' => false );
		}
		$path = trailingslashit( $dir ) . basename( (string) $state['file'] );
		$gz   = gzopen( $path, 'ab6' );
		if ( false === $gz ) {
			return new \WP_Error( 'dump_open', __( 'The backup file could not be written.', 'koz-migration-cleanup' ) );
		}
		$table = (string) ( $tables[ $state['index'] ] ?? '' );
		if ( '' === $table ) {
			gzclose( $gz );
			return array( 'state' => $state, 'done' => true, 'rows' => (int) $state['rows'], 'table' => '' );
		}
		if ( empty( $state['started'] ) ) {
			$create = $wpdb->get_row( "SHOW CREATE TABLE `{$table}`", ARRAY_N ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Validated table name.
			gzwrite( $gz, "\n-- KOZ Migration & Cleanup backup of {$table}\nDROP TABLE IF EXISTS `{$table}`;\n" . (string) ( $create[1] ?? '' ) . ";\n" );
			$state['started'] = true;
			$state['cursor']  = 0;
		}
		$pk = self::primary_key( $table );
		if ( '' !== $pk ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$table}` WHERE `{$pk}` > %d ORDER BY `{$pk}` ASC LIMIT %d", (int) $state['cursor'], self::DUMP_CHUNK ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Validated table and key.
		} else {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$table}` LIMIT %d, %d", (int) $state['cursor'], self::DUMP_CHUNK ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Validated table.
		}
		$rows = is_array( $rows ) ? $rows : array();
		foreach ( array_chunk( $rows, 200 ) as $chunk ) {
			$values = array();
			foreach ( $chunk as $row ) {
				$values[] = '(' . implode( ',', array_map( static fn( $value ): string => null === $value ? 'NULL' : "'" . $wpdb->_real_escape( (string) $value ) . "'", $row ) ) . ')';
			}
			$columns = '`' . implode( '`,`', array_keys( $chunk[0] ) ) . '`';
			gzwrite( $gz, "INSERT INTO `{$table}` ({$columns}) VALUES\n" . implode( ",\n", $values ) . ";\n" );
		}
		gzclose( $gz );
		$state['rows'] += count( $rows );
		if ( count( $rows ) < self::DUMP_CHUNK ) {
			$state['index']++;
			$state['started'] = false;
			$state['cursor']  = 0;
		} else {
			$state['cursor'] = '' !== $pk ? (int) end( $rows )[ $pk ] : (int) $state['cursor'] + self::DUMP_CHUNK;
		}
		return array( 'state' => $state, 'done' => ! isset( $tables[ $state['index'] ] ), 'rows' => (int) $state['rows'], 'table' => $table );
	}

	/* ---------------- List, download, delete, restore ---------------- */

	/** @return array<int,array{name:string,size:int,time:int}> */
	public static function files(): array {
		$dir = self::dir();
		if ( is_wp_error( $dir ) ) {
			return array();
		}
		$out = array();
		foreach ( (array) glob( trailingslashit( $dir ) . 'kozmig-*.gz' ) as $file ) {
			$out[] = array( 'name' => basename( (string) $file ), 'size' => (int) filesize( (string) $file ), 'time' => (int) filemtime( (string) $file ) );
		}
		usort( $out, static fn( array $a, array $b ): int => $b['time'] <=> $a['time'] );
		return $out;
	}

	private static function guard( string $action ): string {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'koz-migration-cleanup' ) );
		}
		check_admin_referer( $action );
		$name = isset( $_REQUEST['file'] ) ? basename( sanitize_text_field( wp_unslash( (string) $_REQUEST['file'] ) ) ) : '';
		$path = self::path( $name );
		if ( '' === $path ) {
			wp_die( esc_html__( 'The backup file was not found.', 'koz-migration-cleanup' ) );
		}
		return $path;
	}

	public static function download(): void {
		$path = self::guard( 'kozmig_backup_download' );
		nocache_headers();
		header( 'Content-Type: application/gzip' );
		header( 'Content-Disposition: attachment; filename="' . basename( $path ) . '"' );
		header( 'Content-Length: ' . (string) filesize( $path ) );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Streams the private backup to an administrator.
		exit;
	}

	public static function delete(): void {
		$path = self::guard( 'kozmig_backup_delete' );
		wp_delete_file( $path );
		KOZMIG_Cleanup::log( 'backup_deleted', basename( $path ), 1 );
		wp_safe_redirect( KOZMIG_Admin::url( 'log', array( 'kozmig_notice' => 'backup_deleted' ) ) );
		exit;
	}

	/** Puts the rows of a JSON backup back (REPLACE INTO), reschedules cron events and resets autoload. */
	public static function restore(): void {
		global $wpdb;
		$path = self::guard( 'kozmig_backup_restore' );
		if ( ! preg_match( '/\.json_?\.gz$/', $path ) ) {
			wp_die( esc_html__( 'Only JSON backups can be restored here. Import SQL backups with phpMyAdmin or WP-CLI.', 'koz-migration-cleanup' ) );
		}
		$data = json_decode( (string) gzdecode( (string) file_get_contents( $path ) ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads the private backup.
		if ( ! is_array( $data ) ) {
			wp_die( esc_html__( 'The backup file could not be read.', 'koz-migration-cleanup' ) );
		}
		$restored = 0;
		$allowed  = array( $wpdb->options, $wpdb->postmeta, $wpdb->posts, $wpdb->comments, $wpdb->commentmeta, $wpdb->termmeta, $wpdb->term_relationships );
		foreach ( (array) ( $data['tables'] ?? array() ) as $table => $rows ) {
			if ( ! in_array( $table, $allowed, true ) ) {
				continue;
			}
			foreach ( (array) $rows as $row ) {
				$restored += false !== $wpdb->replace( $table, (array) $row ) ? 1 : 0; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Restores rows from the administrator's backup.
			}
		}
		foreach ( (array) ( $data['cron'] ?? array() ) as $event ) {
			$hook = (string) ( $event['hook'] ?? '' );
			$args = (array) ( $event['args'] ?? array() );
			$time = max( time() + 60, (int) ( $event['timestamp'] ?? 0 ) );
			if ( '' === $hook || wp_next_scheduled( $hook, $args ) ) {
				continue;
			}
			$schedule = (string) ( $event['schedule'] ?? '' );
			$restored += ( '' !== $schedule ? wp_schedule_event( $time, $schedule, $hook, $args ) : wp_schedule_single_event( $time, $hook, $args ) ) ? 1 : 0;
		}
		foreach ( (array) ( $data['autoload'] ?? array() ) as $name => $value ) {
			$restored += false !== $wpdb->update( $wpdb->options, array( 'autoload' => sanitize_key( (string) $value ) ), array( 'option_name' => (string) $name ) ) ? 1 : 0; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Restores the previous autoload flag.
		}
		wp_cache_flush();
		KOZMIG_Ownership::clear_cache();
		KOZMIG_Cleanup::log( 'backup_restored', basename( $path ), $restored );
		wp_safe_redirect( KOZMIG_Admin::url( 'log', array( 'kozmig_notice' => 'restored', 'count' => $restored ) ) );
		exit;
	}
}
