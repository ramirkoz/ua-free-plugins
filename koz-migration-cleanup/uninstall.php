<?php
/**
 * KOZ Migration & Cleanup intentionally preserves diagnostic data on uninstall.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'kozmig_plans' );
delete_option( 'kozmig_links_state' );
delete_option( 'kozmig_redirect_check' );
delete_transient( 'kozmig_ownership_v101' );
delete_transient( 'kozmig_environment_scan_v095' );
delete_transient( 'kozmig_compare_result' );
delete_transient( 'kozmig_counts_v100' );
delete_transient( 'kozmig_links_v100' );
// The action log (kozmig_log) and the backup files in uploads/koz-migration-backups are kept on purpose.
