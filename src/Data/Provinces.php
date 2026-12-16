<?php
/**
 * Pakistan province helpers.
 *
 * Framework-free.
 *
 * @package AsimSaleem\PkCheckout
 */

namespace AsimSaleem\PkCheckout\Data;

defined( 'ABSPATH' ) || exit;

/**
 * Province codes as used by WooCommerce (i18n/states.php, country "PK").
 *
 * The plugin does not invent codes: it keeps whatever list WooCommerce ships
 * and only changes the order. The codes below are used to tag bundled cities
 * and as a fallback when WooCommerce provides no Pakistani states at all.
 */
final class Provinces {

	const PUNJAB             = 'PB';
	const SINDH              = 'SD';
	const KHYBER_PAKHTUNKHWA = 'KP';
	const BALOCHISTAN        = 'BA';
	const ISLAMABAD          = 'IS';
	const GILGIT_BALTISTAN   = 'GB';
	const AZAD_KASHMIR       = 'JK';
	const FATA               = 'TA';

	/**
	 * Default display order: larger provinces first, then territories.
	 *
	 * @return string[]
	 */
	public static function default_order() {
		return array(
			self::PUNJAB,
			self::SINDH,
			self::KHYBER_PAKHTUNKHWA,
			self::BALOCHISTAN,
			self::ISLAMABAD,
			self::AZAD_KASHMIR,
			self::GILGIT_BALTISTAN,
			self::FATA,
		);
	}

	/**
	 * Codes that bundled cities may use. FATA was merged into Khyber
	 * Pakhtunkhwa in 2018, so former FATA towns are tagged KP.
	 *
	 * @return string[]
	 */
	public static function city_codes() {
		return array(
			self::PUNJAB,
			self::SINDH,
			self::KHYBER_PAKHTUNKHWA,
			self::BALOCHISTAN,
			self::ISLAMABAD,
			self::GILGIT_BALTISTAN,
			self::AZAD_KASHMIR,
		);
	}

	/**
	 * Reorder a code => label list. Codes listed in $order come first (in that
	 * order); any other codes keep their original relative order afterwards.
	 * Labels are never changed and no codes are added or removed.
	 *
	 * @param array<string, string> $states Code => label.
	 * @param string[]|null         $order  Preferred order; defaults to default_order().
	 * @return array<string, string>
	 */
	public static function reorder( array $states, $order = null ) {
		$order  = is_array( $order ) ? $order : self::default_order();
		$sorted = array();

		foreach ( $order as $code ) {
			$code = (string) $code;
			if ( array_key_exists( $code, $states ) && ! array_key_exists( $code, $sorted ) ) {
				$sorted[ $code ] = $states[ $code ];
			}
		}
		foreach ( $states as $code => $label ) {
			if ( ! array_key_exists( $code, $sorted ) ) {
				$sorted[ $code ] = $label;
			}
		}

		return $sorted;
	}
}
