<?php
/**
 * Plugin bootstrap.
 *
 * @package AsimSaleem\PkCheckout
 */

namespace AsimSaleem\PkCheckout;

use AsimSaleem\PkCheckout\Admin\SettingsTab;
use AsimSaleem\PkCheckout\Checkout\CodControls;
use AsimSaleem\PkCheckout\Checkout\PhoneValidation;
use AsimSaleem\PkCheckout\Checkout\StatesCities;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin's components into WordPress and WooCommerce.
 */
final class Plugin {

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Entry point, hooked to plugins_loaded.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'missing_woocommerce_notice' ) );
			return;
		}

		( new StatesCities() )->register();
		( new PhoneValidation() )->register();
		( new CodControls() )->register();

		if ( is_admin() ) {
			( new SettingsTab() )->register();
			add_filter( 'plugin_action_links_' . plugin_basename( PKWC_FILE ), array( __CLASS__, 'action_links' ) );
		}
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'woocommerce-pk-checkout', false, dirname( plugin_basename( PKWC_FILE ) ) . '/languages' );
	}

	/**
	 * Admin notice shown when WooCommerce is not active.
	 *
	 * @return void
	 */
	public static function missing_woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html__( 'PK Checkout for WooCommerce needs WooCommerce to be installed and active.', 'woocommerce-pk-checkout' )
		);
	}

	/**
	 * Add a "Settings" link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'admin.php?page=wc-settings&tab=' . SettingsTab::TAB_ID );
		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html__( 'Settings', 'woocommerce-pk-checkout' ) )
		);
		return $links;
	}
}
