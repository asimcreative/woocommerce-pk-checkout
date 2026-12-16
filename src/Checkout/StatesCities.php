<?php
/**
 * Province ordering and searchable city field.
 *
 * @package AsimSaleem\PkCheckout
 */

namespace AsimSaleem\PkCheckout\Checkout;

use AsimSaleem\PkCheckout\Data\Cities;
use AsimSaleem\PkCheckout\Data\Provinces;
use AsimSaleem\PkCheckout\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks for the Pakistan state list and city dropdown.
 */
final class StatesCities {

	const SCRIPT_HANDLE = 'pkwc-checkout';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_states', array( $this, 'filter_states' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 20 );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_checkout_city' ), 10, 2 );
	}

	/**
	 * City list after the "pkwc_cities" filter, cleaned.
	 *
	 * @return array<string, string[]>
	 */
	public static function cities() {
		/**
		 * Filter the bundled city list.
		 *
		 * @param array<string, string[]> $cities Province code => list of city names.
		 */
		return Cities::sanitize_grouped( apply_filters( 'pkwc_cities', Cities::by_province() ) );
	}

	/**
	 * Reorder WooCommerce's Pakistan provinces.
	 *
	 * @param array $states Country code => states.
	 * @return array
	 */
	public function filter_states( $states ) {
		if ( ! is_array( $states ) ) {
			return $states;
		}

		if ( ! isset( $states['PK'] ) ) {
			// WooCommerce has shipped PK states for years; this fallback only
			// matters on very old or heavily customised installs.
			$states['PK'] = self::fallback_states();
		}

		if ( is_array( $states['PK'] ) && $states['PK'] && Settings::enabled( 'reorder_states' ) ) {
			/**
			 * Filter the preferred province order (WooCommerce state codes).
			 *
			 * @param string[] $order Codes, first shown first.
			 */
			$order        = apply_filters( 'pkwc_states_order', Provinces::default_order() );
			$states['PK'] = Provinces::reorder( $states['PK'], is_array( $order ) ? $order : null );
		}

		/**
		 * Filter the final Pakistan state list (code => label).
		 *
		 * @param array $pk_states Code => label.
		 */
		$states['PK'] = apply_filters( 'pkwc_pk_states', $states['PK'] );

		return $states;
	}

	/**
	 * Fallback list with WooCommerce's codes.
	 *
	 * @return array<string, string>
	 */
	private static function fallback_states() {
		return array(
			'JK' => __( 'Azad Kashmir', 'woocommerce-pk-checkout' ),
			'BA' => __( 'Balochistan', 'woocommerce-pk-checkout' ),
			'TA' => __( 'FATA', 'woocommerce-pk-checkout' ),
			'GB' => __( 'Gilgit Baltistan', 'woocommerce-pk-checkout' ),
			'IS' => __( 'Islamabad Capital Territory', 'woocommerce-pk-checkout' ),
			'KP' => __( 'Khyber Pakhtunkhwa', 'woocommerce-pk-checkout' ),
			'PB' => __( 'Punjab', 'woocommerce-pk-checkout' ),
			'SD' => __( 'Sindh', 'woocommerce-pk-checkout' ),
		);
	}

	/**
	 * Whether the current request renders a classic address form we enhance.
	 *
	 * @return bool
	 */
	private function is_address_form_page() {
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'edit-address' ) ) {
			return true;
		}
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return false;
		}
		if ( is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) ) {
			return false;
		}
		// The block checkout renders its own fields; the script would be a no-op there.
		if ( function_exists( 'has_block' ) && has_block( 'woocommerce/checkout' ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Enqueue the checkout script.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! $this->is_address_form_page() ) {
			return;
		}

		$city_select     = Settings::enabled( 'city_select' );
		$cod_fee         = Settings::amount( 'cod_fee' );
		$refresh_payment = is_checkout() && null !== $cod_fee && $cod_fee > 0;
		$refresh_city    = is_checkout() && array() !== Settings::blocked_cities();

		if ( ! $city_select && ! $refresh_payment && ! $refresh_city ) {
			return;
		}

		$deps = array( 'jquery' );
		if ( $city_select && wp_script_is( 'selectWoo', 'registered' ) ) {
			$deps[] = 'selectWoo';
			wp_enqueue_style( 'select2' );
		}

		wp_enqueue_script(
			self::SCRIPT_HANDLE,
			PKWC_URL . 'assets/js/pk-checkout.js',
			$deps,
			PKWC_VERSION,
			true
		);

		$data = array(
			'citySelect'       => $city_select,
			'filterByProvince' => Settings::enabled( 'city_filter_by_province' ),
			'allowCustom'      => Settings::enabled( 'city_allow_custom' ),
			'cities'           => $city_select ? self::cities() : new \stdClass(),
			'refreshOnPayment' => $refresh_payment,
			'refreshOnCity'    => $refresh_city,
			'i18n'             => array(
				'placeholder' => __( 'Select a city…', 'woocommerce-pk-checkout' ),
				'noResults'   => Settings::enabled( 'city_allow_custom' )
					? __( 'No matching city. Type the full name to use it.', 'woocommerce-pk-checkout' )
					: __( 'No matching city found.', 'woocommerce-pk-checkout' ),
			),
		);

		wp_add_inline_script(
			self::SCRIPT_HANDLE,
			'var pkwcCheckout = ' . wp_json_encode( $data ) . ';',
			'before'
		);
	}

	/**
	 * Reject unknown cities when free-text cities are not allowed.
	 *
	 * @param array     $data   Posted checkout data.
	 * @param \WP_Error $errors Validation errors.
	 * @return void
	 */
	public function validate_checkout_city( $data, $errors ) {
		if ( ! is_array( $data ) || ! ( $errors instanceof \WP_Error ) ) {
			return;
		}
		if ( ! Settings::enabled( 'city_select' ) || Settings::enabled( 'city_allow_custom' ) ) {
			return;
		}

		$cities  = self::cities();
		$by_prov = Settings::enabled( 'city_filter_by_province' );
		$groups  = array( 'billing' => __( 'Billing', 'woocommerce-pk-checkout' ) );
		if ( ! empty( $data['ship_to_different_address'] ) ) {
			$groups['shipping'] = __( 'Shipping', 'woocommerce-pk-checkout' );
		}

		foreach ( $groups as $group => $label ) {
			$country = isset( $data[ $group . '_country' ] ) ? (string) $data[ $group . '_country' ] : '';
			$city    = isset( $data[ $group . '_city' ] ) ? trim( (string) $data[ $group . '_city' ] ) : '';
			$state   = isset( $data[ $group . '_state' ] ) ? (string) $data[ $group . '_state' ] : '';

			if ( 'PK' !== $country || '' === $city ) {
				continue; // WooCommerce itself reports a missing required city.
			}

			$province = ( $by_prov && isset( $cities[ $state ] ) ) ? $state : null;
			if ( Cities::exists( $city, $province, $cities ) ) {
				continue;
			}

			if ( null !== $province && Cities::exists( $city, null, $cities ) ) {
				/* translators: 1: "Billing" or "Shipping", 2: city name entered by the customer. */
				$message = __( '%1$s city "%2$s" is not in the selected province. Please check the province and city.', 'woocommerce-pk-checkout' );
			} else {
				/* translators: 1: "Billing" or "Shipping", 2: city name entered by the customer. */
				$message = __( '%1$s city "%2$s" is not in our delivery list. Please choose a city from the dropdown.', 'woocommerce-pk-checkout' );
			}

			$errors->add(
				'validation',
				sprintf( $message, esc_html( $label ), esc_html( $city ) ),
				array( 'id' => $group . '_city' )
			);
		}
	}
}
