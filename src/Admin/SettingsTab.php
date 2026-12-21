<?php
/**
 * WooCommerce > Settings > PK Checkout tab.
 *
 * @package AsimSaleem\PkCheckout
 */

namespace AsimSaleem\PkCheckout\Admin;

use AsimSaleem\PkCheckout\Checkout\StatesCities;
use AsimSaleem\PkCheckout\Cod\CodRules;
use AsimSaleem\PkCheckout\Data\Cities;
use AsimSaleem\PkCheckout\Phone\PhoneNumber;
use AsimSaleem\PkCheckout\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Settings tab built on the WooCommerce settings API.
 *
 * WooCommerce renders and saves the fields. Saving happens in
 * WC_Admin_Settings::save(), which verifies the "woocommerce-settings" nonce;
 * the settings screen itself requires the manage_woocommerce capability, and
 * save() below checks it again.
 */
final class SettingsTab {

	const TAB_ID = 'pk_checkout';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_settings_tabs_array', array( $this, 'add_tab' ), 50 );
		add_action( 'woocommerce_settings_tabs_' . self::TAB_ID, array( $this, 'render' ) );
		add_action( 'woocommerce_update_options_' . self::TAB_ID, array( $this, 'save' ) );

		foreach ( array( 'cod_min_total', 'cod_max_total', 'cod_fee' ) as $key ) {
			add_filter( 'woocommerce_admin_settings_sanitize_option_' . Settings::PREFIX . $key, array( $this, 'sanitize_amount' ) );
		}
		add_filter( 'woocommerce_admin_settings_sanitize_option_' . Settings::PREFIX . 'phone_format', array( $this, 'sanitize_phone_format' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option_' . Settings::PREFIX . 'phone_scope', array( $this, 'sanitize_phone_scope' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option_' . Settings::PREFIX . 'cod_blocked_cities', array( $this, 'sanitize_blocked_cities' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option_' . Settings::PREFIX . 'cod_fee_label', array( $this, 'sanitize_label' ) );
	}

	/**
	 * Add the tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public function add_tab( $tabs ) {
		$tabs[ self::TAB_ID ] = __( 'PK Checkout', 'woocommerce-pk-checkout' );
		return $tabs;
	}

	/**
	 * Render the tab.
	 *
	 * @return void
	 */
	public function render() {
		woocommerce_admin_fields( $this->fields() );
	}

	/**
	 * Save the tab.
	 *
	 * @return void
	 */
	public function save() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		woocommerce_update_options( $this->fields() );

		if ( CodRules::limits_conflict( Settings::amount( 'cod_min_total' ), Settings::amount( 'cod_max_total' ) ) ) {
			// WooCommerce shows errors instead of its "settings saved" message, so say both.
			\WC_Admin_Settings::add_error( __( 'Your settings have been saved, but the minimum order total for cash on delivery is higher than the maximum, so cash on delivery is never offered.', 'woocommerce-pk-checkout' ) );
		}
	}

	/**
	 * Sanitize an amount: empty, or a non-negative decimal.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public function sanitize_amount( $value ) {
		$value  = is_scalar( $value ) ? wc_format_decimal( $value ) : '';
		$amount = CodRules::parse_amount( $value );
		return null === $amount ? '' : (string) $value;
	}

	/**
	 * Sanitize the phone format.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public function sanitize_phone_format( $value ) {
		return in_array( $value, PhoneNumber::formats(), true ) ? $value : PhoneNumber::FORMAT_INTERNATIONAL;
	}

	/**
	 * Sanitize the phone scope.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public function sanitize_phone_scope( $value ) {
		return in_array( $value, array( 'pakistan', 'always' ), true ) ? $value : 'pakistan';
	}

	/**
	 * Keep only cities that are in the (filtered) list.
	 *
	 * @param mixed $value Value.
	 * @return string[]
	 */
	public function sanitize_blocked_cities( $value ) {
		$known = array();
		foreach ( Cities::names( StatesCities::cities() ) as $name ) {
			$known[ Cities::normalise( $name ) ] = $name;
		}
		$clean = array();
		foreach ( (array) $value as $city ) {
			$key = Cities::normalise( is_scalar( $city ) ? (string) $city : '' );
			if ( isset( $known[ $key ] ) ) {
				$clean[ $key ] = $known[ $key ];
			}
		}
		return array_values( $clean );
	}

	/**
	 * Sanitize the fee label.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public function sanitize_label( $value ) {
		return sanitize_text_field( is_scalar( $value ) ? (string) $value : '' );
	}

	/**
	 * Field definitions.
	 *
	 * @return array
	 */
	private function fields() {
		$p        = Settings::PREFIX;
		$defaults = Settings::defaults();
		$cities   = array();
		foreach ( Cities::names( StatesCities::cities() ) as $name ) {
			$cities[ $name ] = $name;
		}
		$currency = function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) : '';

		$fields = array(
			array(
				'title' => __( 'Provinces and cities', 'woocommerce-pk-checkout' ),
				'type'  => 'title',
				'desc'  => __( 'Applies when the customer selects Pakistan as the country.', 'woocommerce-pk-checkout' ),
				'id'    => $p . 'section_address',
			),
			array(
				'title'   => __( 'Province order', 'woocommerce-pk-checkout' ),
				'desc'    => __( 'List Punjab, Sindh, Khyber Pakhtunkhwa and Balochistan first instead of alphabetically', 'woocommerce-pk-checkout' ),
				'id'      => $p . 'reorder_states',
				'type'    => 'checkbox',
				'default' => $defaults['reorder_states'],
			),
			array(
				'title'   => __( 'City dropdown', 'woocommerce-pk-checkout' ),
				'desc'    => __( 'Replace the Town / City text box with a searchable dropdown of Pakistani cities', 'woocommerce-pk-checkout' ),
				'id'      => $p . 'city_select',
				'type'    => 'checkbox',
				'default' => $defaults['city_select'],
			),
			array(
				'title'   => __( 'Filter by province', 'woocommerce-pk-checkout' ),
				'desc'    => __( 'Only show cities of the selected province', 'woocommerce-pk-checkout' ),
				'id'      => $p . 'city_filter_by_province',
				'type'    => 'checkbox',
				'default' => $defaults['city_filter_by_province'],
			),
			array(
				'title'    => __( 'Other cities', 'woocommerce-pk-checkout' ),
				'desc'     => __( 'Let customers type a city that is not in the list', 'woocommerce-pk-checkout' ),
				'desc_tip' => __( 'When disabled, orders with a city outside the list are rejected at checkout.', 'woocommerce-pk-checkout' ),
				'id'       => $p . 'city_allow_custom',
				'type'     => 'checkbox',
				'default'  => $defaults['city_allow_custom'],
			),
			array(
				'type' => 'sectionend',
				'id'   => $p . 'section_address',
			),

			array(
				'title' => __( 'Mobile number', 'woocommerce-pk-checkout' ),
				'type'  => 'title',
				'desc'  => __( 'Accepts 03001234567, 0300-1234567, +92 300 1234567, 923001234567 and 00923001234567.', 'woocommerce-pk-checkout' ),
				'id'    => $p . 'section_phone',
			),
			array(
				'title'   => __( 'Validate phone', 'woocommerce-pk-checkout' ),
				'desc'    => __( 'Require a valid Pakistani mobile number', 'woocommerce-pk-checkout' ),
				'id'      => $p . 'phone_validation',
				'type'    => 'checkbox',
				'default' => $defaults['phone_validation'],
			),
			array(
				'title'   => __( 'When to validate', 'woocommerce-pk-checkout' ),
				'id'      => $p . 'phone_scope',
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'default' => $defaults['phone_scope'],
				'options' => array(
					'pakistan' => __( 'Only when the address country is Pakistan', 'woocommerce-pk-checkout' ),
					'always'   => __( 'Always (Pakistan-only stores)', 'woocommerce-pk-checkout' ),
				),
			),
			array(
				'title'   => __( 'Save numbers as', 'woocommerce-pk-checkout' ),
				'id'      => $p . 'phone_format',
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'default' => $defaults['phone_format'],
				'options' => array(
					PhoneNumber::FORMAT_INTERNATIONAL => __( 'International: +923001234567', 'woocommerce-pk-checkout' ),
					PhoneNumber::FORMAT_LOCAL         => __( 'Local: 03001234567', 'woocommerce-pk-checkout' ),
					PhoneNumber::FORMAT_AS_ENTERED    => __( 'As entered by the customer', 'woocommerce-pk-checkout' ),
				),
			),
			array(
				'title'   => __( 'Shipping phone', 'woocommerce-pk-checkout' ),
				'desc'    => __( 'Also validate the shipping phone field when your store shows it', 'woocommerce-pk-checkout' ),
				'id'      => $p . 'phone_validate_shipping',
				'type'    => 'checkbox',
				'default' => $defaults['phone_validate_shipping'],
			),
			array(
				'type' => 'sectionend',
				'id'   => $p . 'section_phone',
			),

			array(
				'title' => __( 'Cash on delivery', 'woocommerce-pk-checkout' ),
				'type'  => 'title',
				'desc'  => __( 'Rules for the "Cash on delivery" payment method. Order total means items after discounts plus shipping, including tax, excluding fees. Leave a field empty to disable that rule.', 'woocommerce-pk-checkout' ),
				'id'    => $p . 'section_cod',
			),
			array(
				/* translators: %s: currency symbol. */
				'title'       => sprintf( __( 'Minimum order total (%s)', 'woocommerce-pk-checkout' ), $currency ),
				'desc_tip'    => __( 'Hide COD below this total.', 'woocommerce-pk-checkout' ),
				'id'          => $p . 'cod_min_total',
				'type'        => 'text',
				'class'       => 'wc_input_price short',
				'default'     => $defaults['cod_min_total'],
				'placeholder' => __( 'No minimum', 'woocommerce-pk-checkout' ),
			),
			array(
				/* translators: %s: currency symbol. */
				'title'       => sprintf( __( 'Maximum order total (%s)', 'woocommerce-pk-checkout' ), $currency ),
				'desc_tip'    => __( 'Hide COD above this total. 0 or empty means no maximum.', 'woocommerce-pk-checkout' ),
				'id'          => $p . 'cod_max_total',
				'type'        => 'text',
				'class'       => 'wc_input_price short',
				'default'     => $defaults['cod_max_total'],
				'placeholder' => __( 'No maximum', 'woocommerce-pk-checkout' ),
			),
			array(
				/* translators: %s: currency symbol. */
				'title'       => sprintf( __( 'COD fee (%s)', 'woocommerce-pk-checkout' ), $currency ),
				'desc_tip'    => __( 'Fixed fee added to the order when the customer chooses cash on delivery.', 'woocommerce-pk-checkout' ),
				'id'          => $p . 'cod_fee',
				'type'        => 'text',
				'class'       => 'wc_input_price short',
				'default'     => $defaults['cod_fee'],
				'placeholder' => __( 'No fee', 'woocommerce-pk-checkout' ),
			),
			array(
				'title'       => __( 'COD fee label', 'woocommerce-pk-checkout' ),
				'id'          => $p . 'cod_fee_label',
				'type'        => 'text',
				'default'     => $defaults['cod_fee_label'],
				'placeholder' => __( 'Cash on delivery fee', 'woocommerce-pk-checkout' ),
			),
			array(
				'title'   => __( 'Taxable fee', 'woocommerce-pk-checkout' ),
				'desc'    => __( 'Apply tax to the COD fee', 'woocommerce-pk-checkout' ),
				'id'      => $p . 'cod_fee_taxable',
				'type'    => 'checkbox',
				'default' => $defaults['cod_fee_taxable'],
			),
			array(
				'title'             => __( 'Hide COD in these cities', 'woocommerce-pk-checkout' ),
				'desc_tip'          => __( 'Matched against the delivery city (shipping city, or billing city when shipping to the billing address).', 'woocommerce-pk-checkout' ),
				'id'                => $p . 'cod_blocked_cities',
				'type'              => 'multiselect',
				'class'             => 'wc-enhanced-select',
				'css'               => 'min-width: 350px;',
				'default'           => $defaults['cod_blocked_cities'],
				'options'           => $cities,
				'custom_attributes' => array(
					'data-placeholder' => __( 'Select cities…', 'woocommerce-pk-checkout' ),
				),
			),
			array(
				'type' => 'sectionend',
				'id'   => $p . 'section_cod',
			),
		);

		/**
		 * Filter the settings fields shown on the PK Checkout tab.
		 *
		 * @param array $fields WooCommerce settings API field definitions.
		 */
		return apply_filters( 'pkwc_settings_fields', $fields );
	}
}
