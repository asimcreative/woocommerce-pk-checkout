<?php
/**
 * Plugin Name:          PK Checkout for WooCommerce
 * Plugin URI:           https://github.com/asimcreative/woocommerce-pk-checkout
 * Description:          Checkout improvements for Pakistani WooCommerce stores: ordered province list, searchable city dropdown, Pakistani mobile number validation and cash on delivery controls.
 * Version:              1.1.0
 * Requires at least:    6.4
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.0
 * Author:               Muhammad Asim Saleem
 * Author URI:           https://www.asimsaleem.dev
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          woocommerce-pk-checkout
 * Domain Path:          /languages
 *
 * @package AsimSaleem\PkCheckout
 */

defined( 'ABSPATH' ) || exit;

define( 'PKWC_VERSION', '1.1.0' );
define( 'PKWC_FILE', __FILE__ );
define( 'PKWC_DIR', plugin_dir_path( __FILE__ ) );
define( 'PKWC_URL', plugin_dir_url( __FILE__ ) );

/*
 * Tiny PSR-4 autoloader for the plugin's own classes. Composer is only used
 * for development tooling, so the plugin works without a vendor directory.
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'AsimSaleem\\PkCheckout\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = PKWC_DIR . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

/*
 * Declare compatibility with WooCommerce features.
 *
 * - High-Performance Order Storage: the plugin never reads or writes order
 *   tables directly, so it is compatible.
 * - Cart & Checkout blocks: declared as not fully compatible because the city
 *   dropdown and live COD fee only work on the classic (shortcode) checkout.
 *   See README for exactly what works on the block checkout.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, false );
		}
	}
);

add_action( 'plugins_loaded', array( \AsimSaleem\PkCheckout\Plugin::class, 'boot' ) );
