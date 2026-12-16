<?php
/**
 * Cash on delivery controls.
 *
 * @package AsimSaleem\PkCheckout
 */

namespace AsimSaleem\PkCheckout\Checkout;

use AsimSaleem\PkCheckout\Cod\CodRules;
use AsimSaleem\PkCheckout\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Minimum / maximum totals, COD fee and per-city COD hiding.
 */
final class CodControls {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'filter_gateways' ) );
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'add_fee' ) );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_checkout' ), 10, 2 );
	}

	/**
	 * Payment gateway ID treated as cash on delivery.
	 *
	 * @return string
	 */
	private function gateway_id() {
		/**
		 * Filter the gateway ID the COD rules apply to (default: WooCommerce's "cod").
		 *
		 * @param string $gateway_id Gateway ID.
		 */
		return (string) apply_filters( 'pkwc_cod_gateway_id', 'cod' );
	}

	/**
	 * Whether any rule is configured at all (avoids work on every request).
	 *
	 * @return bool
	 */
	private function has_rules() {
		return null !== Settings::amount( 'cod_min_total' )
			|| null !== Settings::amount( 'cod_max_total' )
			|| array() !== Settings::blocked_cities();
	}

	/**
	 * Total used for the min / max rules: items after discounts plus
	 * shipping, including tax, excluding fees (so the COD fee never affects
	 * eligibility).
	 *
	 * @return float
	 */
	private function cart_total() {
		$cart  = WC()->cart;
		$total = (float) $cart->get_cart_contents_total()
			+ (float) $cart->get_cart_contents_tax()
			+ (float) $cart->get_shipping_total()
			+ (float) $cart->get_shipping_tax();

		/**
		 * Filter the order total the COD min / max rules compare against.
		 *
		 * @param float    $total Total.
		 * @param \WC_Cart $cart  Cart.
		 */
		return (float) apply_filters( 'pkwc_cod_order_total', $total, $cart );
	}

	/**
	 * Delivery city from the customer session (shipping first, then billing).
	 *
	 * @return string
	 */
	private function session_city() {
		$customer = WC()->customer;
		if ( ! $customer ) {
			return '';
		}
		$city = (string) $customer->get_shipping_city();
		return '' !== trim( $city ) ? $city : (string) $customer->get_billing_city();
	}

	/**
	 * Whether COD is allowed for the current cart.
	 *
	 * @param string|null $city Delivery city; defaults to the session city.
	 * @return bool
	 */
	public function is_available( $city = null ) {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return true;
		}

		$city    = null === $city ? $this->session_city() : (string) $city;
		$total   = $this->cart_total();
		$allowed = CodRules::is_available(
			$total,
			Settings::amount( 'cod_min_total' ),
			Settings::amount( 'cod_max_total' ),
			$city,
			Settings::blocked_cities()
		);

		/**
		 * Filter whether cash on delivery is available.
		 *
		 * @param bool   $allowed Result of the built-in rules.
		 * @param float  $total   Total used for min / max.
		 * @param string $city    Delivery city.
		 */
		return (bool) apply_filters( 'pkwc_cod_is_available', $allowed, $total, $city );
	}

	/**
	 * Hide COD when the rules say so.
	 *
	 * @param array $gateways Available gateways.
	 * @return array
	 */
	public function filter_gateways( $gateways ) {
		if ( ! is_array( $gateways ) || ( is_admin() && ! wp_doing_ajax() ) ) {
			return $gateways;
		}
		$id = $this->gateway_id();
		if ( ! isset( $gateways[ $id ] ) || ! $this->has_rules() ) {
			return $gateways;
		}
		// The order-pay page has no cart; leave existing orders alone.
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-pay' ) ) {
			return $gateways;
		}
		if ( ! $this->is_available() ) {
			unset( $gateways[ $id ] );
		}
		return $gateways;
	}

	/**
	 * Add the COD fee when COD is the chosen method.
	 *
	 * @param \WC_Cart $cart Cart.
	 * @return void
	 */
	public function add_fee( $cart ) {
		if ( ( is_admin() && ! wp_doing_ajax() ) || ! is_checkout() || ! is_object( $cart ) ) {
			return;
		}

		$fee = Settings::amount( 'cod_fee' );
		if ( null === $fee || $fee <= 0 ) {
			return;
		}

		$id     = $this->gateway_id();
		$chosen = WC()->session ? (string) WC()->session->get( 'chosen_payment_method' ) : '';
		if ( $chosen !== $id ) {
			return;
		}

		$gateways = WC()->payment_gateways() ? WC()->payment_gateways()->get_available_payment_gateways() : array();
		if ( ! isset( $gateways[ $id ] ) ) {
			return;
		}

		/**
		 * Filter the COD fee amount. Return 0 to skip the fee.
		 *
		 * @param float    $fee  Fee from settings.
		 * @param \WC_Cart $cart Cart.
		 */
		$fee = (float) apply_filters( 'pkwc_cod_fee_amount', $fee, $cart );
		if ( $fee <= 0 ) {
			return;
		}

		$label = trim( (string) Settings::get( 'cod_fee_label' ) );
		if ( '' === $label ) {
			$label = __( 'Cash on delivery fee', 'woocommerce-pk-checkout' );
		}

		$cart->add_fee( $label, $fee, Settings::enabled( 'cod_fee_taxable' ) );
	}

	/**
	 * Final server-side check when the order is placed with COD.
	 *
	 * @param array     $data   Posted data.
	 * @param \WP_Error $errors Errors.
	 * @return void
	 */
	public function validate_checkout( $data, $errors ) {
		if ( ! is_array( $data ) || ! ( $errors instanceof \WP_Error ) || ! $this->has_rules() ) {
			return;
		}
		if ( ! isset( $data['payment_method'] ) || $this->gateway_id() !== $data['payment_method'] ) {
			return;
		}
		// WooCommerce already reports "Invalid payment method" when COD was filtered out.
		if ( $errors->get_error_messages( 'payment' ) ) {
			return;
		}

		$city = '';
		if ( ! empty( $data['ship_to_different_address'] ) && ! empty( $data['shipping_city'] ) ) {
			$city = (string) $data['shipping_city'];
		} elseif ( ! empty( $data['billing_city'] ) ) {
			$city = (string) $data['billing_city'];
		}

		if ( ! $this->is_available( $city ) ) {
			$errors->add(
				'payment',
				esc_html__( 'Cash on delivery is not available for this order. Please choose another payment method.', 'woocommerce-pk-checkout' )
			);
		}
	}
}
