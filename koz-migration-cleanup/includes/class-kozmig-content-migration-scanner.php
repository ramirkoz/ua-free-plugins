<?php
namespace ramirkz\kozmig;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read-only content migration diagnostics.
 *
 * This scanner only identifies candidates. It never edits content, creates
 * redirects or changes attachment state.
 */
final class KOZMIG_Content_Migration_Scanner {
	private const SAMPLE_LIMIT = 100;

	public static function report(): array {
		return array(
			'placeholder_pages'       => self::placeholder_pages(),
			'legacy_attachment_links' => self::legacy_attachment_links(),
			'old_slug_redirect_map'   => self::old_slug_redirect_map(),
			'safety'                  => array(
				'read_only'          => true,
				'content_changes'    => false,
				'redirects_created'  => false,
				'attachment_changes' => false,
				'manual_verify'      => true,
			),
		);
	}

	/** Published posts and pages whose title or content contains any of the words (SQL search, in batches). */
	private static function matching_rows( array $needles, array $types ): array {
		global $wpdb;
		$like   = array();
		$args   = array();
		foreach ( $needles as $needle ) {
			$like[] = 'post_content LIKE %s OR post_title LIKE %s';
			$args[] = '%' . $wpdb->esc_like( $needle ) . '%';
			$args[] = '%' . $wpdb->esc_like( $needle ) . '%';
		}
		$in   = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		$args = array_merge( $types, $args );
		$sql  = "SELECT ID, post_type, post_title, post_content FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ({$in}) AND (" . implode( ' OR ', $like ) . ') ORDER BY ID LIMIT 5000';
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared read-only search; the report is cached.
		return is_array( $rows ) ? $rows : array();
	}

	private static function placeholder_pages(): array {
		$markers = array( 'lorem ipsum', 'dolor sit amet', 'dummy text', 'placeholder content', 'this is a sample page' );
		$items   = array();
		$total   = 0;
		foreach ( self::matching_rows( $markers, array( 'page' ) ) as $row ) {
			$haystack = strtolower( remove_accents( wp_strip_all_tags( strip_shortcodes( (string) $row['post_title'] . ' ' . (string) $row['post_content'] ) ) ) );
			$matched  = '';
			foreach ( $markers as $marker ) {
				if ( str_contains( $haystack, $marker ) ) {
					$matched = $marker;
					break;
				}
			}
			if ( '' === $matched ) {
				continue;
			}
			++$total;
			if ( count( $items ) < self::SAMPLE_LIMIT ) {
				$items[] = array( 'path' => self::post_path( (int) $row['ID'] ), 'title' => wp_strip_all_tags( (string) $row['post_title'] ), 'marker' => $matched );
			}
		}
		return array( 'count' => $total, 'items' => $items, 'truncated' => $total > count( $items ) );
	}

	private static function legacy_attachment_links(): array {
		$total_links  = 0;
		$source_count = 0;
		$items        = array();
		foreach ( self::matching_rows( array( 'attachment_id=' ), array( 'page', 'post' ) ) as $row ) {
			if ( ! preg_match_all( '/(?:\?|&amp;|&)attachment_id=(\d+)/i', (string) $row['post_content'], $matches ) ) {
				continue;
			}
			$total_links += count( $matches[1] );
			++$source_count;
			foreach ( array_values( array_unique( array_map( 'intval', $matches[1] ) ) ) as $attachment_id ) {
				if ( count( $items ) >= self::SAMPLE_LIMIT ) {
					break;
				}
				$items[] = array( 'source_path' => self::post_path( (int) $row['ID'] ), 'post_type' => (string) $row['post_type'], 'attachment_fingerprint' => self::fingerprint( (string) $attachment_id ) );
			}
		}
		$attachment_counts = wp_count_posts( 'attachment' );
		return array(
			'attachment_posts' => isset( $attachment_counts->inherit ) ? (int) $attachment_counts->inherit : 0,
			'query_link_count' => $total_links,
			'source_count'     => $source_count,
			'items'            => $items,
			'truncated'        => $total_links > count( $items ),
		);
	}

	private static function old_slug_redirect_map(): array {
		$post_ids = get_posts(
			array(
				'post_type'              => array( 'page', 'post' ),
				'post_status'            => 'publish',
				'posts_per_page'         => -1,
				'fields'                 => 'ids',
				'meta_key'               => '_wp_old_slug', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Manual read-only migration inventory.
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);
		$items = array();
		$total = 0;

		foreach ( is_array( $post_ids ) ? $post_ids : array() as $post_id ) {
			$post = get_post( (int) $post_id );
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			$old_slugs = array_values( array_unique( array_filter( array_map( 'sanitize_title', (array) get_post_meta( (int) $post_id, '_wp_old_slug', false ) ) ) ) );
			$target_path = self::post_path( (int) $post_id );

			foreach ( $old_slugs as $old_slug ) {
				if ( '' === $old_slug || $old_slug === (string) $post->post_name ) {
					continue;
				}
				++$total;
				if ( count( $items ) >= self::SAMPLE_LIMIT ) {
					continue;
				}
				$items[] = array(
					'source_path'      => self::replace_final_slug( $target_path, (string) $post->post_name, $old_slug ),
					'old_slug'         => $old_slug,
					'target_path'      => $target_path,
					'post_type'        => (string) $post->post_type,
					'post_fingerprint' => self::fingerprint( (string) $post_id ),
					'confidence'       => 'wordpress_old_slug',
					'auto_apply'       => false,
				);
			}
		}

		return array(
			'count'     => $total,
			'items'     => $items,
			'truncated' => $total > count( $items ),
			'note'      => __( 'Redirect candidates are inventory only. Verify traffic, backlinks and destination content before creating any 301 redirect.', 'koz-migration-cleanup' ),
		);
	}

	private static function post_path( int $post_id ): string {
		$url = get_permalink( $post_id );
		if ( ! is_string( $url ) || '' === $url ) {
			return '';
		}
		$path = wp_parse_url( $url, PHP_URL_PATH );
		return is_string( $path ) ? $path : '';
	}

	private static function replace_final_slug( string $target_path, string $current_slug, string $old_slug ): string {
		$trimmed = trim( $target_path, '/' );
		if ( '' === $trimmed ) {
			return '';
		}
		$segments = explode( '/', $trimmed );
		$last = array_pop( $segments );
		// Non-Latin slugs are stored percent-encoded in post_name, so both sides are compared decoded.
		if ( mb_strtolower( rawurldecode( (string) $last ) ) !== mb_strtolower( rawurldecode( $current_slug ) ) ) {
			return '';
		}
		$segments[] = rawurlencode( rawurldecode( $old_slug ) );
		return '/' . implode( '/', $segments ) . '/';
	}

	private static function fingerprint( string $value ): string {
		return substr( hash_hmac( 'sha256', $value, wp_salt( 'auth' ) ), 0, 16 );
	}
}
