<?php
/**
 * Minimal WordPress function stubs for the uninstall test.
 *
 * @package AsimSaleem\PkCheckout
 */

if ( ! function_exists( 'is_multisite' ) ) {
	function is_multisite() {
		return false;
	}
}

if ( ! function_exists( 'delete_option' ) ) {
	function delete_option( $option ) {
		$GLOBALS['pkwc_test_deleted_options'][] = $option;
		return true;
	}
}
