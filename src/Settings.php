<?php
/**
 * Option names, defaults and typed accessors.
 *
 * @package AsimSaleem\PkCheckout
 */

namespace AsimSaleem\PkCheckout;

use AsimSaleem\PkCheckout\Cod\CodRules;
use AsimSaleem\PkCheckout\Phone\PhoneNumber;

defined( 'ABSPATH' ) || exit;

/**
 * Central place for the plugin's options.
 *
 * Every option is stored on its own (WooCommerce settings API style) using the
 * "pkwc_" prefix. Checkboxes are stored as "yes" / "no".
 */
final class Settings {

	const PREFIX = 'pkwc_';

	/**
	 * Default values, keyed by option name without the prefix.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'reorder_states'          => 'yes',
			'city_select'             => 'yes',
			'city_filter_by_province' => 'yes',
			'city_allow_custom'       => 'yes',
			'phone_validation'        => 'yes',
			'phone_scope'             => 'pakistan',
			'phone_format'            => PhoneNumber::FORMAT_INTERNATIONAL,
			'phone_validate_shipping' => 'yes',
			'cod_min_total'           => '',
			'cod_max_total'           => '',
			'cod_fee'                 => '',
			'cod_fee_label'           => '',
			'cod_fee_taxable'         => 'no',
			'cod_blocked_cities'      => array(),
		);
	}

	/**
	 * Full option names (with prefix), used by uninstall and the settings tab.
	 *
	 * @return string[]
	 */
	public static function option_names() {
		$names = array();
		foreach ( array_keys( self::defaults() ) as $key ) {
			$names[] = self::PREFIX . $key;
		}
		return $names;
	}

	/**
	 * Raw option value with default fallback.
	 *
	 * @param string $key Option key without prefix.
	 * @return mixed
	 */
	public static function get( $key ) {
		$defaults = self::defaults();
		$default  = array_key_exists( $key, $defaults ) ? $defaults[ $key ] : '';
		return get_option( self::PREFIX . $key, $default );
	}

	/**
	 * Whether a yes/no option is enabled.
	 *
	 * @param string $key Option key without prefix.
	 * @return bool
	 */
	public static function enabled( $key ) {
		return 'yes' === self::get( $key );
	}

	/**
	 * Amount option as float, or null when empty / invalid.
	 *
	 * @param string $key Option key without prefix.
	 * @return float|null
	 */
	public static function amount( $key ) {
		return CodRules::parse_amount( self::get( $key ) );
	}

	/**
	 * Selected phone output format.
	 *
	 * @return string
	 */
	public static function phone_format() {
		$format = (string) self::get( 'phone_format' );
		return in_array( $format, PhoneNumber::formats(), true ) ? $format : PhoneNumber::FORMAT_INTERNATIONAL;
	}

	/**
	 * Cities where COD is hidden.
	 *
	 * @return string[]
	 */
	public static function blocked_cities() {
		$value = self::get( 'cod_blocked_cities' );
		return is_array( $value ) ? array_values( array_filter( array_map( 'strval', $value ) ) ) : array();
	}
}
