<?php
namespace ramirkz\kozmig;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class KOZMIG_Plugin {
	public static function init(): void {
		KOZMIG_Admin::init();
		KOZMIG_Health::init();
	}

	/** Activation keeps every other plugin as it is; the former package is only reported. */
	public static function activate(): void {
		delete_transient( 'kozmig_environment_scan_v095' );
	}
}
