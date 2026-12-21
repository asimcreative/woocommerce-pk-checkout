<?php
/**
 * Cash on delivery eligibility rules.
 *
 * Framework-free.
 *
 * @package AsimSaleem\PkCheckout
 */

namespace AsimSaleem\PkCheckout\Cod;

use AsimSaleem\PkCheckout\Data\Cities;

defined( 'ABSPATH' ) || exit;

/**
 * Pure helpers used by the COD integration.
 */
final class CodRules {

	/**
	 * Parse a stored amount. Empty, non-numeric and negative values mean
	 * "not set" and return null.
	 *
	 * @param mixed $value Raw value.
	 * @return float|null
	 */
	public static function parse_amount( $value ) {
		if ( is_int( $value ) || is_float( $value ) ) {
			$number = (float) $value;
		} else {
			$value = trim( (string) ( is_scalar( $value ) ? $value : '' ) );
			if ( '' === $value || ! is_numeric( $value ) ) {
				return null;
			}
			$number = (float) $value;
		}
		if ( ! is_finite( $number ) || $number < 0 ) {
			return null;
		}
		return $number;
	}

	/**
	 * Whether a total is inside the optional [min, max] range (inclusive).
	 *
	 * @param float      $total Order total.
	 * @param float|null $min   Minimum, or null for none.
	 * @param float|null $max   Maximum, or null for none.
	 * @return bool
	 */
	public static function total_allowed( $total, $min, $max ) {
		// The total is a sum of floats (items, tax, shipping), so 1000 can
		// arrive as 999.9999999999999. Round away that noise so both limits
		// stay inclusive; no currency uses more than four decimals.
		$total = round( (float) $total, 6 );
		if ( null !== $min && $total < round( (float) $min, 6 ) ) {
			return false;
		}
		if ( null !== $max && (float) $max > 0 && $total > round( (float) $max, 6 ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Whether no total can satisfy both limits, so that COD is never offered.
	 *
	 * @param float|null $min Minimum, or null for none.
	 * @param float|null $max Maximum, or null or 0 for none.
	 * @return bool
	 */
	public static function limits_conflict( $min, $max ) {
		return null !== $min && ! self::total_allowed( $min, null, $max );
	}

	/**
	 * Whether a city is in the blocked list (case and whitespace insensitive).
	 *
	 * @param string   $city    City entered by the customer.
	 * @param string[] $blocked Blocked city names.
	 * @return bool
	 */
	public static function city_blocked( $city, array $blocked ) {
		$needle = Cities::normalise( $city );
		if ( '' === $needle ) {
			return false;
		}
		foreach ( $blocked as $candidate ) {
			if ( is_scalar( $candidate ) && Cities::normalise( (string) $candidate ) === $needle ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Combined eligibility check.
	 *
	 * @param float      $total   Order total used for the rules.
	 * @param float|null $min     Minimum total.
	 * @param float|null $max     Maximum total.
	 * @param string     $city    Delivery city.
	 * @param string[]   $blocked Blocked cities.
	 * @return bool
	 */
	public static function is_available( $total, $min, $max, $city, array $blocked ) {
		return self::total_allowed( $total, $min, $max ) && ! self::city_blocked( $city, $blocked );
	}
}
