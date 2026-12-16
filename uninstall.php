<?php
/**
 * Uninstall: remove every option the plugin created.
 *
 * Orders are never touched: phone numbers and cities already saved on orders
 * stay as they are.
 *
 * @package AsimSaleem\PkCheckout
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Option names. Kept in sync with AsimSaleem\PkCheckout\Settings::defaults().
 *
 * @return string[]
 */
function pkwc_uninstall_option_names() {
	return array(
		'pkwc_reorder_states',
		'pkwc_city_select',
		'pkwc_city_filter_by_province',
		'pkwc_city_allow_custom',
		'pkwc_phone_validation',
		'pkwc_phone_scope',
		'pkwc_phone_format',
		'pkwc_phone_validate_shipping',
		'pkwc_cod_min_total',
		'pkwc_cod_max_total',
		'pkwc_cod_fee',
		'pkwc_cod_fee_label',
		'pkwc_cod_fee_taxable',
		'pkwc_cod_blocked_cities',
	);
}

/**
 * Delete the options on the current site.
 *
 * @return void
 */
function pkwc_uninstall_site() {
	foreach ( pkwc_uninstall_option_names() as $option ) {
		delete_option( $option );
	}
}

if ( is_multisite() ) {
	$pkwc_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $pkwc_site_ids as $pkwc_site_id ) {
		switch_to_blog( (int) $pkwc_site_id );
		pkwc_uninstall_site();
		restore_current_blog();
	}
} else {
	pkwc_uninstall_site();
}
