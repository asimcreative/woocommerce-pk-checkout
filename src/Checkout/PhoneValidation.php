<?php
/**
 * Pakistani mobile number validation and normalisation.
 *
 * @package AsimSaleem\PkCheckout
 */

namespace AsimSaleem\PkCheckout\Checkout;

use AsimSaleem\PkCheckout\Phone\PhoneNumber;
use AsimSaleem\PkCheckout\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Validates billing (and optionally shipping) phone numbers.
 */
final class PhoneValidation {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! Settings::enabled( 'phone_validation' ) ) {
			return;
		}

		// Classic checkout.
		add_filter( 'woocommerce_checkout_posted_data', array( $this, 'normalise_posted_data' ) );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_checkout' ), 10, 2 );

		// My Account > Addresses.
		add_filter( 'woocommerce_process_myaccount_field_billing_phone', array( $this, 'normalise_account_billing_phone' ) );
		add_filter( 'woocommerce_process_myaccount_field_shipping_phone', array( $this, 'normalise_account_shipping_phone' ) );
		add_action( 'woocommerce_after_save_address_validation', array( $this, 'validate_account_address' ), 10, 4 );

		// Block checkout (Store API). Best effort, see README.
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'validate_store_api_order' ) );
	}

	/**
	 * Phone field => country field pairs that are checked.
	 *
	 * @return array<string, string>
	 */
	private function fields() {
		$fields = array( 'billing_phone' => 'billing_country' );
		if ( Settings::enabled( 'phone_validate_shipping' ) ) {
			$fields['shipping_phone'] = 'shipping_country';
		}
		return $fields;
	}

	/**
	 * Whether validation applies for a country.
	 *
	 * @param string $country Country code.
	 * @return bool
	 */
	private function applies_to( $country ) {
		if ( 'always' === Settings::get( 'phone_scope' ) ) {
			return true;
		}
		return 'PK' === strtoupper( (string) $country );
	}

	/**
	 * Validity check, filterable.
	 *
	 * @param string $value Phone number.
	 * @param string $field Field key.
	 * @return bool
	 */
	private function is_valid( $value, $field ) {
		/**
		 * Filter whether a phone number is accepted.
		 *
		 * @param bool   $valid Result of the built-in check.
		 * @param string $value Phone number as submitted (after normalisation, if any).
		 * @param string $field Field key, e.g. "billing_phone".
		 */
		return (bool) apply_filters( 'pkwc_phone_is_valid', PhoneNumber::is_valid( $value ), $value, $field );
	}

	/**
	 * Normalise a valid number to the configured format.
	 *
	 * @param string $value Phone number.
	 * @return string Formatted number, or the original value if invalid.
	 */
	private function normalise( $value ) {
		$format    = Settings::phone_format();
		$formatted = PhoneNumber::format( $value, $format );
		if ( null === $formatted ) {
			return $value;
		}
		/**
		 * Filter the normalised phone number.
		 *
		 * @param string $formatted Normalised number.
		 * @param string $value     Number as entered.
		 * @param string $format    "international", "local" or "as_entered".
		 */
		return (string) apply_filters( 'pkwc_normalized_phone', $formatted, $value, $format );
	}

	/**
	 * Error message for a field.
	 *
	 * @param string $field Field key.
	 * @return string
	 */
	private function message( $field ) {
		$message = 'shipping_phone' === $field
			? __( 'Please enter a valid Pakistani mobile number for the shipping phone, e.g. 0300 1234567 or +92 300 1234567.', 'woocommerce-pk-checkout' )
			: __( 'Please enter a valid Pakistani mobile number, e.g. 0300 1234567 or +92 300 1234567.', 'woocommerce-pk-checkout' );

		/**
		 * Filter the invalid phone error message.
		 *
		 * @param string $message Message (plain text).
		 * @param string $field   Field key.
		 */
		return (string) apply_filters( 'pkwc_phone_error_message', $message, $field );
	}

	/**
	 * Normalise phone numbers in posted checkout data.
	 *
	 * @param array $data Posted data.
	 * @return array
	 */
	public function normalise_posted_data( $data ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}
		foreach ( $this->fields() as $field => $country_field ) {
			if ( empty( $data[ $field ] ) || ! is_string( $data[ $field ] ) ) {
				continue;
			}
			$country = isset( $data[ $country_field ] ) ? (string) $data[ $country_field ] : '';
			if ( $this->applies_to( $country ) ) {
				$data[ $field ] = $this->normalise( $data[ $field ] );
			}
		}
		return $data;
	}

	/**
	 * Add checkout errors for invalid numbers.
	 *
	 * @param array     $data   Posted data.
	 * @param \WP_Error $errors Errors.
	 * @return void
	 */
	public function validate_checkout( $data, $errors ) {
		if ( ! is_array( $data ) || ! ( $errors instanceof \WP_Error ) ) {
			return;
		}
		foreach ( $this->fields() as $field => $country_field ) {
			if ( 'shipping_phone' === $field && empty( $data['ship_to_different_address'] ) ) {
				continue;
			}
			$value = isset( $data[ $field ] ) ? trim( (string) $data[ $field ] ) : '';
			if ( '' === $value ) {
				continue; // Required-field checks are WooCommerce's job.
			}
			$country = isset( $data[ $country_field ] ) ? (string) $data[ $country_field ] : '';
			if ( $this->applies_to( $country ) && ! $this->is_valid( $value, $field ) ) {
				$errors->add( 'validation', esc_html( $this->message( $field ) ), array( 'id' => $field ) );
			}
		}
	}

	/**
	 * Country submitted on the My Account address form.
	 *
	 * WooCommerce verifies the "woocommerce-edit-address" nonce before these
	 * hooks run (WC_Form_Handler::save_address), so the value is only read and
	 * sanitised here.
	 *
	 * @param string $group "billing" or "shipping".
	 * @return string
	 */
	private function posted_account_country( $group ) {
		$key = $group . '_country';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by WooCommerce in WC_Form_Handler::save_address().
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	/**
	 * Normalise My Account billing phone.
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	public function normalise_account_billing_phone( $value ) {
		if ( is_string( $value ) && '' !== $value && $this->applies_to( $this->posted_account_country( 'billing' ) ) ) {
			return $this->normalise( $value );
		}
		return $value;
	}

	/**
	 * Normalise My Account shipping phone.
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	public function normalise_account_shipping_phone( $value ) {
		if ( ! Settings::enabled( 'phone_validate_shipping' ) ) {
			return $value;
		}
		if ( is_string( $value ) && '' !== $value && $this->applies_to( $this->posted_account_country( 'shipping' ) ) ) {
			return $this->normalise( $value );
		}
		return $value;
	}

	/**
	 * Validate the My Account address form.
	 *
	 * @param int          $user_id      User ID.
	 * @param string       $load_address "billing" or "shipping".
	 * @param array        $address      Address fields.
	 * @param \WC_Customer $customer     Customer (WooCommerce 3.6+).
	 * @return void
	 */
	public function validate_account_address( $user_id, $load_address, $address = array(), $customer = null ) {
		$field = $load_address . '_phone';
		if ( ! array_key_exists( $field, $this->fields() ) ) {
			return;
		}

		$value = '';
		if ( $customer instanceof \WC_Customer && is_callable( array( $customer, 'get_' . $field ) ) ) {
			$value = (string) call_user_func( array( $customer, 'get_' . $field ) );
		}
		$value = trim( $value );
		if ( '' === $value ) {
			return;
		}

		if ( $this->applies_to( $this->posted_account_country( $load_address ) ) && ! $this->is_valid( $value, $field ) ) {
			wc_add_notice( esc_html( $this->message( $field ) ), 'error', array( 'id' => $field ) );
		}
	}

	/**
	 * Validate and normalise the billing phone on the block checkout.
	 *
	 * Runs on "woocommerce_store_api_checkout_update_order_from_request"; the
	 * order is saved by WooCommerce right after this action.
	 *
	 * @param \WC_Order $order Draft order (the request argument is not needed).
	 * @return void
	 *
	 * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException When the number is invalid.
	 */
	public function validate_store_api_order( $order ) {
		if ( ! ( $order instanceof \WC_Order ) ) {
			return;
		}

		$phone = trim( (string) $order->get_billing_phone() );
		if ( '' === $phone || ! $this->applies_to( (string) $order->get_billing_country() ) ) {
			return;
		}

		if ( ! $this->is_valid( $phone, 'billing_phone' ) ) {
			if ( class_exists( \Automattic\WooCommerce\StoreApi\Exceptions\RouteException::class ) ) {
				// Sent as JSON and rendered as plain text by the block checkout, so HTML entities would show literally.
				throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
					'pkwc_invalid_phone',
					wp_strip_all_tags( $this->message( 'billing_phone' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
					400
				);
			}
			return;
		}

		$order->set_billing_phone( $this->normalise( $phone ) );
	}
}
