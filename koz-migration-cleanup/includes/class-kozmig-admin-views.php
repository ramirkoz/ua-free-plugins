<?php
/**
 * Views of the new tabs: database owners, cleanup, autoload, cron, redirects,
 * links, compare, log and the plan screen.
 *
 * @package KOZ_Migration_Cleanup
 */

namespace ramirkz\kozmig;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class KOZMIG_Admin_Views {
	private static function status_label( array $group ): string {
		$labels = array(
			'core'          => __( 'WordPress core', 'koz-migration-cleanup' ),
			'active'        => __( 'Active plugin', 'koz-migration-cleanup' ),
			'inactive'      => __( 'Inactive plugin', 'koz-migration-cleanup' ),
			'not_installed' => __( 'Plugin not installed', 'koz-migration-cleanup' ),
			'shared'        => __( 'Shared library', 'koz-migration-cleanup' ),
			'unknown'       => __( 'Owner not found', 'koz-migration-cleanup' ),
		);
		return $labels[ $group['status'] ] ?? $group['status'];
	}

	private static function plan_form( string $action, string $target, string $label, string $return_tab, string $class = 'button' ): void {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="kozmig-inline">
			<?php wp_nonce_field( 'kozmig_plan' ); ?>
			<input type="hidden" name="action" value="kozmig_plan">
			<input type="hidden" name="plan_action" value="<?php echo esc_attr( $action ); ?>">
			<input type="hidden" name="plan_target" value="<?php echo esc_attr( $target ); ?>">
			<input type="hidden" name="return_tab" value="<?php echo esc_attr( $return_tab ); ?>">
			<button class="<?php echo esc_attr( $class ); ?> button-small"><?php echo esc_html( $label ); ?></button>
		</form>
		<?php
	}

	public static function database(): void {
		$report = KOZMIG_Ownership::report();
		$totals = $report['totals'];
		?>
		<div class="kozmig-grid" style="margin-top:18px">
			<div class="kozmig-card"><div class="kozmig-kpi"><?php echo esc_html( size_format( $totals['orphan_bytes'] ) ); ?></div><p><?php esc_html_e( 'Data of removed or inactive plugins', 'koz-migration-cleanup' ); ?></p></div>
			<div class="kozmig-card"><div class="kozmig-kpi"><?php echo esc_html( (string) $totals['orphan_tables'] ); ?></div><p><?php esc_html_e( 'Tables without an active owner', 'koz-migration-cleanup' ); ?></p></div>
			<div class="kozmig-card"><div class="kozmig-kpi"><?php echo esc_html( (string) $totals['orphan_options'] ); ?></div><p><?php esc_html_e( 'Options without an active owner', 'koz-migration-cleanup' ); ?></p></div>
			<div class="kozmig-card"><div class="kozmig-kpi"><?php echo esc_html( size_format( $totals['legacy_bytes'] ) ); ?></div><p><?php esc_html_e( 'Former UA FREE packages', 'koz-migration-cleanup' ); ?></p></div>
		</div>
		<p class="kozmig-muted"><?php echo esc_html( sprintf( /* translators: %s: date. */ __( 'Scanned %s. Names and sizes only; option values are not read.', 'koz-migration-cleanup' ), $report['generated_at'] ) ); ?> <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=kozmig_rescan' ), 'kozmig_rescan' ) ); ?>"><?php esc_html_e( 'Refresh', 'koz-migration-cleanup' ); ?></a></p>

		<div class="kozmig-card" style="margin-top:16px">
			<h2><?php esc_html_e( 'Owners of database data', 'koz-migration-cleanup' ); ?></h2>
			<p><?php esc_html_e( 'Each group is matched to WordPress, an installed plugin, a known plugin or a former UA FREE package. Only data whose owner is not active can be cleaned, after a backup and a confirmation.', 'koz-migration-cleanup' ); ?></p>
			<table class="widefat striped kozmig-table">
				<thead><tr><th><?php esc_html_e( 'Owner', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Status', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Size', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Tables', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Options', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Cron', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Post meta', 'koz-migration-cleanup' ); ?></th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $report['groups'] as $id => $group ) : ?>
					<?php if ( $group['bytes'] < 1024 && empty( $group['tables'] ) && empty( $group['cron'] ) ) { continue; } ?>
					<tr>
						<td><strong><?php echo esc_html( $group['name'] ); ?></strong>
							<?php if ( '' !== $group['successor'] ) : ?>
								<br><span class="kozmig-muted"><?php echo esc_html( sprintf( /* translators: 1: successor plugin, 2: status. */ __( 'Replaced by %1$s (%2$s)', 'koz-migration-cleanup' ), $group['successor'], $group['successor_status'] ) ); ?></span>
							<?php endif; ?>
							<?php if ( ! empty( $group['tables'] ) ) : ?>
								<details><summary class="kozmig-muted"><?php esc_html_e( 'Tables', 'koz-migration-cleanup' ); ?></summary><code><?php echo esc_html( implode( ', ', array_map( static fn( array $t ): string => $t['name'] . ' (' . number_format_i18n( $t['rows'] ) . ', ' . size_format( $t['bytes'] ) . ')', $group['tables'] ) ) ); ?></code></details>
							<?php endif; ?>
							<?php if ( 'unknown' === $group['kind'] && ! empty( $group['options'] ) ) : ?>
								<details><summary class="kozmig-muted"><?php esc_html_e( 'Options', 'koz-migration-cleanup' ); ?></summary><code><?php echo esc_html( implode( ', ', array_map( static fn( array $o ): string => (string) $o['name'], array_slice( $group['options'], 0, 50 ) ) ) ); ?></code></details>
							<?php endif; ?>
						</td>
						<td><span class="kozmig-status kozmig-status-<?php echo esc_attr( $group['status'] ); ?>"><?php echo esc_html( self::status_label( $group ) ); ?></span><?php echo $group['legacy_safe'] ? '<br><span class="kozmig-muted">' . esc_html__( 'Successor is active', 'koz-migration-cleanup' ) . '</span>' : ''; ?></td>
						<td><?php echo esc_html( size_format( $group['bytes'] ) ); ?></td>
						<td><?php echo esc_html( (string) count( $group['tables'] ) ); ?></td>
						<td><?php echo esc_html( (string) count( $group['options'] ) ); ?><?php echo $group['autoload_bytes'] > 0 ? '<br><span class="kozmig-muted">autoload ' . esc_html( size_format( $group['autoload_bytes'] ) ) . '</span>' : ''; ?></td>
						<td><?php echo esc_html( (string) count( $group['cron'] ) ); ?></td>
						<td><?php echo esc_html( (string) count( $group['postmeta'] ) ); ?></td>
						<td>
							<?php if ( $group['cleanable'] ) : ?>
								<?php if ( ! empty( $group['tables'] ) ) { self::plan_form( 'group_tables', (string) $id, __( 'Drop tables…', 'koz-migration-cleanup' ), 'database' ); } ?>
								<?php if ( ! empty( $group['options'] ) ) { self::plan_form( 'group_options', (string) $id, __( 'Delete options…', 'koz-migration-cleanup' ), 'database' ); } ?>
								<?php if ( ! empty( array_filter( $group['cron'], static fn( array $h ): bool => empty( $h['callback'] ) ) ) ) { self::plan_form( 'group_cron', (string) $id, __( 'Remove cron…', 'koz-migration-cleanup' ), 'database' ); } ?>
							<?php elseif ( 'unknown' === $group['kind'] ) : ?>
								<span class="kozmig-muted"><?php esc_html_e( 'Check manually; not offered for cleanup.', 'koz-migration-cleanup' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<div class="kozmig-card" style="margin-top:16px">
			<h2><?php esc_html_e( 'Largest options', 'koz-migration-cleanup' ); ?></h2>
			<table class="widefat striped kozmig-table">
				<thead><tr><th><?php esc_html_e( 'Option', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Size', 'koz-migration-cleanup' ); ?></th><th>Autoload</th><th><?php esc_html_e( 'Owner', 'koz-migration-cleanup' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( array_slice( $report['top_options'], 0, 30 ) as $option ) : ?>
					<tr><td><code><?php echo esc_html( $option['name'] ); ?></code></td><td><?php echo esc_html( size_format( $option['bytes'] ) ); ?></td><td><?php echo esc_html( $option['autoload'] ); ?></td><td><?php echo esc_html( $option['owner'] . ' · ' . $option['owner_status'] ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<?php $fragmented = array_filter( KOZMIG_Ownership::tables(), static fn( array $t ): bool => $t['free'] > 10 * MB_IN_BYTES ); ?>
		<div class="kozmig-card" style="margin-top:16px">
			<h2><?php esc_html_e( 'Fragmented tables', 'koz-migration-cleanup' ); ?></h2>
			<?php if ( empty( $fragmented ) ) : ?>
				<p class="kozmig-muted"><?php esc_html_e( 'No table has more than 10 MB of unused space.', 'koz-migration-cleanup' ); ?></p>
			<?php else : ?>
				<p><?php echo esc_html( implode( ', ', array_map( static fn( array $t ): string => $t['name'] . ' (' . size_format( $t['free'] ) . ' ' . __( 'unused', 'koz-migration-cleanup' ) . ')', $fragmented ) ) ); ?></p>
				<?php self::plan_form( 'optimize', 'all', __( 'Optimize these tables…', 'koz-migration-cleanup' ), 'database' ); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function cleanup(): void {
		$counts = KOZMIG_Cleanup::category_counts( isset( $_GET['refresh'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only recount.
		?>
		<div class="kozmig-card" style="margin-top:18px">
			<h2><?php esc_html_e( 'Routine cleanup', 'koz-migration-cleanup' ); ?> <a class="button button-small" href="<?php echo esc_url( KOZMIG_Admin::url( 'cleanup', array( 'refresh' => 1 ) ) ); ?>"><?php esc_html_e( 'Refresh', 'koz-migration-cleanup' ); ?></a></h2>
			<p><?php esc_html_e( 'Counts are a dry run. "Prepare" freezes the exact rows (up to 5,000 per run), then you make a backup and confirm.', 'koz-migration-cleanup' ); ?></p>
			<table class="widefat striped kozmig-table">
				<thead><tr><th><?php esc_html_e( 'Category', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Found', 'koz-migration-cleanup' ); ?></th><th></th></tr></thead>
				<tbody>
				<?php foreach ( KOZMIG_Cleanup::categories() as $id => $category ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $category[0] ); ?></strong><br><span class="kozmig-muted"><?php echo esc_html( $category[1] ); ?></span></td>
						<td><?php echo esc_html( number_format_i18n( (int) $counts[ $id ] ) ); ?></td>
						<td><?php if ( $counts[ $id ] > 0 ) { self::plan_form( 'category', $id, __( 'Prepare…', 'koz-migration-cleanup' ), 'cleanup' ); } ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function autoload(): void {
		$report = KOZMIG_Ownership::report();
		$rows   = array();
		foreach ( $report['groups'] as $group ) {
			foreach ( $group['options'] as $option ) {
				if ( KOZMIG_Ownership::is_autoload( $option['autoload'] ) && $option['bytes'] >= 2048 ) {
					$rows[] = array_merge( $option, array( 'owner' => $group['name'], 'status' => $group['status'], 'cleanable' => $group['cleanable'] ) );
				}
			}
		}
		usort( $rows, static fn( array $a, array $b ): int => $b['bytes'] <=> $a['bytes'] );
		?>
		<div class="kozmig-card" style="margin-top:18px">
			<h2><?php echo esc_html( sprintf( /* translators: %s: size. */ __( 'Autoloaded options: %s in total', 'koz-migration-cleanup' ), size_format( $report['autoload_bytes'] ) ) ); ?></h2>
			<p><?php esc_html_e( 'WordPress loads these options on every request. Options of removed or inactive plugins can stop loading automatically; the change can be undone from the backup.', 'koz-migration-cleanup' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'kozmig_plan' ); ?>
				<input type="hidden" name="action" value="kozmig_plan"><input type="hidden" name="plan_action" value="autoload_off"><input type="hidden" name="return_tab" value="autoload">
				<table class="widefat striped kozmig-table">
					<thead><tr><th></th><th><?php esc_html_e( 'Option', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Size', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Owner', 'koz-migration-cleanup' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( array_slice( $rows, 0, 60 ) as $row ) : ?>
						<tr><td><?php if ( $row['cleanable'] ) : ?><input type="checkbox" name="options[]" value="<?php echo esc_attr( $row['name'] ); ?>"><?php endif; ?></td><td><code><?php echo esc_html( $row['name'] ); ?></code></td><td><?php echo esc_html( size_format( $row['bytes'] ) ); ?></td><td><?php echo esc_html( $row['owner'] . ' · ' . $row['status'] ); ?></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p><button class="button"><?php esc_html_e( 'Prepare: turn off autoload for the selected options…', 'koz-migration-cleanup' ); ?></button></p>
			</form>
		</div>
		<?php
	}

	public static function cron(): void {
		$report = KOZMIG_Ownership::report();
		?>
		<div class="kozmig-card" style="margin-top:18px">
			<h2><?php esc_html_e( 'Scheduled events', 'koz-migration-cleanup' ); ?></h2>
			<p><?php esc_html_e( '"No handler" means no active plugin listens to the hook: the event runs and does nothing. Such events of removed plugins can be removed after a backup.', 'koz-migration-cleanup' ); ?></p>
			<table class="widefat striped kozmig-table">
				<thead><tr><th><?php esc_html_e( 'Hook', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Events', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Next run', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Handler', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Owner', 'koz-migration-cleanup' ); ?></th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $report['groups'] as $id => $group ) : ?>
					<?php foreach ( $group['cron'] as $hook ) : ?>
						<tr>
							<td><code><?php echo esc_html( $hook['hook'] ); ?></code><br><span class="kozmig-muted"><?php echo esc_html( implode( ', ', $hook['schedules'] ) ); ?></span></td>
							<td><?php echo esc_html( (string) $hook['events'] ); ?></td>
							<td><?php echo esc_html( $hook['next'] < time() ? __( 'overdue', 'koz-migration-cleanup' ) . ' · ' . human_time_diff( $hook['next'] ) : human_time_diff( $hook['next'] ) ); ?></td>
							<td><?php echo $hook['callback'] ? esc_html__( 'yes', 'koz-migration-cleanup' ) : '<strong>' . esc_html__( 'no handler', 'koz-migration-cleanup' ) . '</strong>'; ?></td>
							<td><?php echo esc_html( $group['name'] . ' · ' . self::status_label( $group ) ); ?></td>
							<td><?php if ( $group['cleanable'] && empty( $hook['callback'] ) ) { self::plan_form( 'group_cron', (string) $id, __( 'Remove…', 'koz-migration-cleanup' ), 'cron' ); } ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function redirects(): void {
		$items = KOZMIG_Redirects::candidates();
		?>
		<div class="kozmig-card" style="margin-top:18px">
			<h2><?php esc_html_e( 'Old-slug redirects', 'koz-migration-cleanup' ); ?></h2>
			<p><?php esc_html_e( 'WordPress already redirects most old post slugs itself. The check requests every old URL and shows what really happens, and how often KOZ 404 Guard saw it. A rule can be created only for old URLs that return 404 or 410.', 'koz-migration-cleanup' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="kozmig-inline"><?php wp_nonce_field( 'kozmig_redirect_check' ); ?><input type="hidden" name="action" value="kozmig_redirect_check"><button class="button"><?php esc_html_e( 'Check old URLs now', 'koz-migration-cleanup' ); ?></button></form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'kozmig_redirect_create' ); ?><input type="hidden" name="action" value="kozmig_redirect_create">
				<table class="widefat striped kozmig-table" style="margin-top:10px">
					<thead><tr><th></th><th><?php esc_html_e( 'Old URL', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Current URL', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Today', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( '404 Guard hits', 'koz-migration-cleanup' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $items as $item ) : ?>
						<?php $check = $item['check']; ?>
						<tr>
							<td><?php if ( KOZMIG_Redirects::creatable( $item ) ) : ?><input type="checkbox" name="sources[]" value="<?php echo esc_attr( $item['source_path'] ); ?>"><?php endif; ?></td>
							<td><code><?php echo esc_html( rawurldecode( $item['source_path'] ) ); ?></code></td>
							<td><code><?php echo esc_html( rawurldecode( $item['target_path'] ) ); ?></code></td>
							<td><?php
							if ( $item['rule'] ) {
								esc_html_e( 'rule in 404 Guard', 'koz-migration-cleanup' );
							} elseif ( is_array( $check ) ) {
								echo esc_html( $check['ok'] ? __( '301 to the current URL (OK)', 'koz-migration-cleanup' ) : 'HTTP ' . $check['status'] . ( '' !== $check['to'] ? ' → ' . rawurldecode( $check['to'] ) : '' ) );
								if ( 200 === (int) $check['status'] ) {
									echo '<br><span class="kozmig-muted">' . esc_html__( 'Another page uses this URL now; no redirect is offered.', 'koz-migration-cleanup' ) . '</span>';
								}
							} else {
								esc_html_e( 'not checked', 'koz-migration-cleanup' );
							}
							?></td>
							<td><?php echo esc_html( is_array( $check ) ? (string) $check['hits'] : '—' ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<?php if ( KOZMIG_Redirects::guard_available() ) : ?>
					<p><label><input type="checkbox" name="confirm" value="1"> <?php esc_html_e( 'Create 301 rules in KOZ 404 Guard for the selected old URLs', 'koz-migration-cleanup' ); ?></label> <button class="button"><?php esc_html_e( 'Create rules', 'koz-migration-cleanup' ); ?></button></p>
				<?php else : ?>
					<p class="kozmig-muted"><?php esc_html_e( 'Install KOZ 404 Guard 2.2 or newer to create redirect rules from here.', 'koz-migration-cleanup' ); ?></p>
				<?php endif; ?>
			</form>
		</div>
		<?php
	}

	public static function links(): void {
		$report = KOZMIG_Links::report( isset( $_GET['refresh'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only rescan.
		$state  = $report['state'];
		?>
		<div class="kozmig-card" style="margin-top:18px">
			<h2><?php esc_html_e( 'Legacy attachment links', 'koz-migration-cleanup' ); ?> <a class="button button-small" href="<?php echo esc_url( KOZMIG_Admin::url( 'links', array( 'refresh' => 1 ) ) ); ?>"><?php esc_html_e( 'Refresh', 'koz-migration-cleanup' ); ?></a></h2>
			<p><?php echo esc_html( sprintf( /* translators: 1: links, 2: posts, 3: resolvable, 4: missing. */ __( '%1$s links in %2$s posts: %3$s point to an existing file, %4$s to a deleted attachment.', 'koz-migration-cleanup' ), number_format_i18n( $report['links'] ), number_format_i18n( $report['posts'] ), number_format_i18n( $report['resolvable'] ), number_format_i18n( $report['missing'] ) ) ); ?></p>
			<p class="kozmig-danger-note"><?php esc_html_e( 'Replacing changes post content. Every changed post gets a WordPress revision, and KOZ Static Translate may translate changed posts again, which uses Azure characters.', 'koz-migration-cleanup' ); ?></p>
			<?php if ( ! empty( $report['examples'] ) ) : ?>
				<table class="widefat striped kozmig-table"><thead><tr><th><?php esc_html_e( 'Link now', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Will become', 'koz-migration-cleanup' ); ?></th></tr></thead><tbody>
				<?php foreach ( $report['examples'] as $example ) : ?>
					<tr><td><code><?php echo esc_html( $example['from'] ); ?></code></td><td><code><?php echo esc_html( '' !== $example['to'] ? $example['to'] : __( 'unchanged (attachment deleted)', 'koz-migration-cleanup' ) ); ?></code></td></tr>
				<?php endforeach; ?>
				</tbody></table>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px"><?php wp_nonce_field( 'kozmig_links_backup' ); ?><input type="hidden" name="action" value="kozmig_links_backup"><button class="button"><?php esc_html_e( '1. Back up the affected posts', 'koz-migration-cleanup' ); ?></button>
				<?php if ( ! empty( $state['backup'] ) ) : ?><span class="kozmig-muted"><?php echo esc_html( $state['backup'] ); ?></span><?php endif; ?></form>
			<?php if ( ! empty( $state['backup'] ) ) : ?>
				<p style="margin-top:12px"><label><?php esc_html_e( '2. Type REPLACE to confirm:', 'koz-migration-cleanup' ); ?> <input type="text" data-kozmig-links-confirm size="10"></label> <button type="button" class="button button-primary" data-kozmig-links><?php esc_html_e( 'Replace links', 'koz-migration-cleanup' ); ?></button> <span data-kozmig-links-status class="kozmig-muted"><?php echo esc_html( sprintf( /* translators: %d: posts. */ __( 'Changed so far: %d', 'koz-migration-cleanup' ), (int) ( $state['changed'] ?? 0 ) ) ); ?></span></p>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function compare(): void {
		$result = KOZMIG_Compare::result();
		?>
		<div class="kozmig-card" style="margin-top:18px">
			<h2><?php esc_html_e( 'Compare with an earlier snapshot', 'koz-migration-cleanup' ); ?></h2>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'kozmig_compare' ); ?><input type="hidden" name="action" value="kozmig_compare"><input type="file" name="snapshot" accept=".json" required> <button class="button"><?php esc_html_e( 'Compare', 'koz-migration-cleanup' ); ?></button></form>
			<?php if ( ! empty( $result ) ) : ?>
				<table class="widefat striped kozmig-table" style="margin-top:12px"><tbody>
					<tr><th><?php esc_html_e( 'Snapshot from', 'koz-migration-cleanup' ); ?></th><td><?php echo esc_html( $result['old_generated'] ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Database size', 'koz-migration-cleanup' ); ?></th><td><?php echo esc_html( size_format( $result['database_before'] ) . ' → ' . size_format( $result['database_after'] ) ); ?></td></tr>
					<tr><th>Autoload</th><td><?php echo esc_html( size_format( $result['autoload_before'] ) . ' → ' . size_format( $result['autoload_after'] ) ); ?></td></tr>
					<?php foreach ( array( 'plugins_added' => __( 'Plugins added', 'koz-migration-cleanup' ), 'plugins_removed' => __( 'Plugins removed', 'koz-migration-cleanup' ), 'plugins_changed' => __( 'Plugins changed', 'koz-migration-cleanup' ), 'tables_added' => __( 'Tables added', 'koz-migration-cleanup' ), 'tables_removed' => __( 'Tables removed', 'koz-migration-cleanup' ), 'tables_changed' => __( 'Tables changed by more than 1 MB', 'koz-migration-cleanup' ), 'cron_added' => __( 'Cron hooks added', 'koz-migration-cleanup' ), 'cron_removed' => __( 'Cron hooks removed', 'koz-migration-cleanup' ) ) as $key => $label ) : ?>
						<tr><th><?php echo esc_html( $label ); ?></th><td><?php echo esc_html( implode( ', ', (array) $result[ $key ] ) ?: '—' ); ?></td></tr>
					<?php endforeach; ?>
				</tbody></table>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function log(): void {
		?>
		<div class="kozmig-card" style="margin-top:18px">
			<h2><?php esc_html_e( 'Backups', 'koz-migration-cleanup' ); ?></h2>
			<table class="widefat striped kozmig-table"><thead><tr><th><?php esc_html_e( 'File', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Size', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Created', 'koz-migration-cleanup' ); ?></th><th></th></tr></thead><tbody>
			<?php foreach ( KOZMIG_Backup::files() as $file ) : ?>
				<tr><td><code><?php echo esc_html( $file['name'] ); ?></code></td><td><?php echo esc_html( size_format( $file['size'] ) ); ?></td><td><?php echo esc_html( wp_date( 'Y-m-d H:i', $file['time'] ) ); ?></td>
				<td class="kozmig-actions">
					<a class="button button-small" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=kozmig_backup_download&file=' . rawurlencode( $file['name'] ) ), 'kozmig_backup_download' ) ); ?>"><?php esc_html_e( 'Download', 'koz-migration-cleanup' ); ?></a>
					<?php if ( preg_match( '/\.json_?\.gz$/', $file['name'] ) ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="kozmig-inline" data-kozmig-confirm="<?php esc_attr_e( 'Restore the rows from this backup?', 'koz-migration-cleanup' ); ?>"><?php wp_nonce_field( 'kozmig_backup_restore' ); ?><input type="hidden" name="action" value="kozmig_backup_restore"><input type="hidden" name="file" value="<?php echo esc_attr( $file['name'] ); ?>"><button class="button button-small"><?php esc_html_e( 'Restore', 'koz-migration-cleanup' ); ?></button></form>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="kozmig-inline" data-kozmig-confirm="<?php esc_attr_e( 'Delete this backup file?', 'koz-migration-cleanup' ); ?>"><?php wp_nonce_field( 'kozmig_backup_delete' ); ?><input type="hidden" name="action" value="kozmig_backup_delete"><input type="hidden" name="file" value="<?php echo esc_attr( $file['name'] ); ?>"><button class="button button-small button-link-delete"><?php esc_html_e( 'Delete', 'koz-migration-cleanup' ); ?></button></form>
				</td></tr>
			<?php endforeach; ?>
			</tbody></table>
		</div>
		<div class="kozmig-card" style="margin-top:16px">
			<h2><?php esc_html_e( 'Action log', 'koz-migration-cleanup' ); ?></h2>
			<table class="widefat striped kozmig-table"><thead><tr><th><?php esc_html_e( 'Time', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Action', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Details', 'koz-migration-cleanup' ); ?></th><th><?php esc_html_e( 'Items', 'koz-migration-cleanup' ); ?></th></tr></thead><tbody>
			<?php foreach ( array_slice( KOZMIG_Cleanup::log_entries(), 0, 100 ) as $entry ) : ?>
				<tr><td><?php echo esc_html( $entry['time'] ); ?></td><td><?php echo esc_html( $entry['action'] ); ?></td><td><?php echo esc_html( $entry['detail'] ); ?></td><td><?php echo esc_html( (string) $entry['count'] ); ?></td></tr>
			<?php endforeach; ?>
			</tbody></table>
		</div>
		<?php
	}

	public static function plan( string $id ): void {
		$plan = KOZMIG_Cleanup::plan( $id );
		if ( null === $plan ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The plan has expired. Prepare it again.', 'koz-migration-cleanup' ) . '</p></div>';
			return;
		}
		$dump        = KOZMIG_Cleanup::needs_dump( $plan );
		$no_backup   = KOZMIG_Cleanup::no_backup_needed( $plan );
		$has_backup  = '' !== $plan['backup'];
		?>
		<div class="kozmig-card" style="margin-top:18px">
			<h2><?php echo esc_html( sprintf( /* translators: %s: plan label. */ __( 'Plan: %s', 'koz-migration-cleanup' ), $plan['label'] ) ); ?></h2>
			<p><?php echo esc_html( sprintf( /* translators: 1: items in this run, 2: total found. */ __( 'This run: %1$s item(s) of %2$s found. Nothing has been changed yet.', 'koz-migration-cleanup' ), number_format_i18n( count( $plan['items'] ) ), number_format_i18n( max( (int) $plan['total'], count( $plan['items'] ) ) ) ) ); ?></p>
			<details open><summary><?php esc_html_e( 'Exact targets', 'koz-migration-cleanup' ); ?></summary><code class="kozmig-targets"><?php echo esc_html( implode( ', ', array_slice( array_map( 'strval', $plan['items'] ), 0, 300 ) ) . ( count( $plan['items'] ) > 300 ? ' …' : '' ) ); ?></code></details>

			<h3><?php esc_html_e( 'Step 1. Backup', 'koz-migration-cleanup' ); ?></h3>
			<?php if ( $no_backup ) : ?>
				<p class="kozmig-muted"><?php esc_html_e( 'No data is removed by this action; no backup is needed.', 'koz-migration-cleanup' ); ?></p>
			<?php elseif ( $has_backup ) : ?>
				<p class="kozmig-good-note"><?php echo esc_html( sprintf( /* translators: %s: file name. */ __( 'Backup ready: %s', 'koz-migration-cleanup' ), $plan['backup'] ) ); ?> <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=kozmig_backup_download&file=' . rawurlencode( $plan['backup'] ) ), 'kozmig_backup_download' ) ); ?>"><?php esc_html_e( 'Download', 'koz-migration-cleanup' ); ?></a></p>
			<?php elseif ( $dump ) : ?>
				<p><?php esc_html_e( 'The tables are dumped to a gzip SQL file in steps. Keep this page open.', 'koz-migration-cleanup' ); ?></p>
				<p><button type="button" class="button button-primary" data-kozmig-dump="<?php echo esc_attr( $plan['id'] ); ?>"><?php esc_html_e( 'Make SQL backup', 'koz-migration-cleanup' ); ?></button> <span data-kozmig-dump-status class="kozmig-muted"></span></p>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'kozmig_backup' ); ?><input type="hidden" name="action" value="kozmig_backup"><input type="hidden" name="plan" value="<?php echo esc_attr( $plan['id'] ); ?>"><button class="button button-primary"><?php esc_html_e( 'Make backup', 'koz-migration-cleanup' ); ?></button></form>
			<?php endif; ?>

			<h3><?php esc_html_e( 'Step 2. Confirm', 'koz-migration-cleanup' ); ?></h3>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-kozmig-confirm="<?php esc_attr_e( 'Run this cleanup now?', 'koz-migration-cleanup' ); ?>">
				<?php wp_nonce_field( 'kozmig_execute' ); ?><input type="hidden" name="action" value="kozmig_execute"><input type="hidden" name="plan" value="<?php echo esc_attr( $plan['id'] ); ?>">
				<p><label><input type="checkbox" name="confirm_backup" value="1" <?php disabled( ! $has_backup && ! $no_backup ); ?>> <?php esc_html_e( 'I have the backup and want to run this action', 'koz-migration-cleanup' ); ?></label></p>
				<p><label><?php esc_html_e( 'Type DELETE:', 'koz-migration-cleanup' ); ?> <input type="text" name="confirm_word" size="10" autocomplete="off"></label></p>
				<p><button class="button button-primary button-link-delete" <?php disabled( ! $has_backup && ! $no_backup ); ?>><?php esc_html_e( 'Run', 'koz-migration-cleanup' ); ?></button></p>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'kozmig_cancel' ); ?><input type="hidden" name="action" value="kozmig_cancel"><input type="hidden" name="plan" value="<?php echo esc_attr( $plan['id'] ); ?>"><button class="button-link"><?php esc_html_e( 'Cancel plan', 'koz-migration-cleanup' ); ?></button></form>
		</div>
		<?php
	}
}
