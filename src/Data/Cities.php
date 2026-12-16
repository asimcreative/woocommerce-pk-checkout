<?php
/**
 * Bundled list of Pakistani cities.
 *
 * Framework-free.
 *
 * @package AsimSaleem\PkCheckout
 */

namespace AsimSaleem\PkCheckout\Data;

defined( 'ABSPATH' ) || exit;

/**
 * Well-known cities and towns, grouped by WooCommerce province code.
 *
 * The list is intentionally conservative (major cities and district
 * headquarters / large towns). Stores can add, remove or replace cities with
 * the "pkwc_cities" filter.
 */
final class Cities {

	/**
	 * Cities grouped by province code.
	 *
	 * @return array<string, string[]>
	 */
	public static function by_province() {
		return array(
			Provinces::PUNJAB             => array(
				'Ahmedpur East',
				'Arifwala',
				'Attock',
				'Bahawalnagar',
				'Bahawalpur',
				'Bhakkar',
				'Burewala',
				'Chakwal',
				'Chichawatni',
				'Chiniot',
				'Chishtian',
				'Daska',
				'Dera Ghazi Khan',
				'Faisalabad',
				'Fort Abbas',
				'Gojra',
				'Gujranwala',
				'Gujrat',
				'Hafizabad',
				'Haroonabad',
				'Hasan Abdal',
				'Hasilpur',
				'Jaranwala',
				'Jhang',
				'Jhelum',
				'Kabirwala',
				'Kamalia',
				'Kamoke',
				'Kasur',
				'Khanewal',
				'Khanpur',
				'Kharian',
				'Khushab',
				'Kot Addu',
				'Lahore',
				'Lalamusa',
				'Layyah',
				'Lodhran',
				'Mandi Bahauddin',
				'Mian Channu',
				'Mianwali',
				'Multan',
				'Muridke',
				'Murree',
				'Muzaffargarh',
				'Nankana Sahib',
				'Narowal',
				'Okara',
				'Pakpattan',
				'Pattoki',
				'Pindi Bhattian',
				'Rahim Yar Khan',
				'Rajanpur',
				'Rawalpindi',
				'Renala Khurd',
				'Sadiqabad',
				'Sahiwal',
				'Sambrial',
				'Samundri',
				'Sargodha',
				'Shakargarh',
				'Sheikhupura',
				'Sialkot',
				'Talagang',
				'Taxila',
				'Toba Tek Singh',
				'Vehari',
				'Wah Cantonment',
				'Wazirabad',
			),
			Provinces::SINDH              => array(
				'Badin',
				'Dadu',
				'Daharki',
				'Ghotki',
				'Hala',
				'Hyderabad',
				'Jacobabad',
				'Jamshoro',
				'Kandhkot',
				'Karachi',
				'Kashmore',
				'Khairpur',
				'Kotri',
				'Larkana',
				'Matiari',
				'Mehar',
				'Mirpur Khas',
				'Mithi',
				'Moro',
				'Naushahro Feroze',
				'Nawabshah',
				'Sanghar',
				'Sehwan',
				'Shahdadkot',
				'Shikarpur',
				'Sukkur',
				'Tando Adam',
				'Tando Allahyar',
				'Tando Muhammad Khan',
				'Thatta',
				'Umerkot',
			),
			Provinces::KHYBER_PAKHTUNKHWA => array(
				'Abbottabad',
				'Bannu',
				'Batkhela',
				'Battagram',
				'Charsadda',
				'Chitral',
				'Dera Ismail Khan',
				'Hangu',
				'Haripur',
				'Jamrud',
				'Karak',
				'Khar',
				'Kohat',
				'Lakki Marwat',
				'Landi Kotal',
				'Mansehra',
				'Mardan',
				'Mingora',
				'Miranshah',
				'Nowshera',
				'Parachinar',
				'Peshawar',
				'Risalpur',
				'Swabi',
				'Tank',
				'Timergara',
				'Wana',
			),
			Provinces::BALOCHISTAN        => array(
				'Chaman',
				'Dalbandin',
				'Dera Allah Yar',
				'Dera Murad Jamali',
				'Gwadar',
				'Hub',
				'Jiwani',
				'Kalat',
				'Kharan',
				'Khuzdar',
				'Loralai',
				'Mastung',
				'Nushki',
				'Ormara',
				'Panjgur',
				'Pasni',
				'Pishin',
				'Quetta',
				'Sibi',
				'Turbat',
				'Usta Muhammad',
				'Zhob',
				'Ziarat',
			),
			Provinces::ISLAMABAD          => array(
				'Islamabad',
			),
			Provinces::GILGIT_BALTISTAN   => array(
				'Chilas',
				'Gahkuch',
				'Gilgit',
				'Hunza',
				'Khaplu',
				'Skardu',
			),
			Provinces::AZAD_KASHMIR       => array(
				'Bagh',
				'Bhimber',
				'Kotli',
				'Mirpur',
				'Muzaffarabad',
				'Palandri',
				'Rawalakot',
			),
		);
	}

	/**
	 * Normalise a city name for comparisons: trim, collapse inner whitespace,
	 * lowercase.
	 *
	 * @param string $name City name.
	 * @return string
	 */
	public static function normalise( $name ) {
		$name = trim( (string) preg_replace( '/\s+/', ' ', (string) $name ) );
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $name, 'UTF-8' ) : strtolower( $name );
	}

	/**
	 * Flat, alphabetically sorted list of unique city names.
	 *
	 * @param array<string, string[]>|null $grouped Grouped list; defaults to by_province().
	 * @return string[]
	 */
	public static function names( $grouped = null ) {
		$grouped = is_array( $grouped ) ? $grouped : self::by_province();
		$names   = array();
		foreach ( $grouped as $cities ) {
			foreach ( (array) $cities as $city ) {
				$names[ self::normalise( $city ) ] = (string) $city;
			}
		}
		$names = array_values( $names );
		natcasesort( $names );
		return array_values( $names );
	}

	/**
	 * Province code for a city, or null when not listed.
	 *
	 * @param string                       $city    City name (case-insensitive).
	 * @param array<string, string[]>|null $grouped Grouped list; defaults to by_province().
	 * @return string|null
	 */
	public static function province_of( $city, $grouped = null ) {
		$grouped = is_array( $grouped ) ? $grouped : self::by_province();
		$needle  = self::normalise( $city );
		if ( '' === $needle ) {
			return null;
		}
		foreach ( $grouped as $code => $cities ) {
			foreach ( (array) $cities as $candidate ) {
				if ( self::normalise( $candidate ) === $needle ) {
					return (string) $code;
				}
			}
		}
		return null;
	}

	/**
	 * Whether a city is listed, optionally within a given province.
	 *
	 * @param string                       $city     City name (case-insensitive).
	 * @param string|null                  $province Province code, or null/empty for any.
	 * @param array<string, string[]>|null $grouped  Grouped list; defaults to by_province().
	 * @return bool
	 */
	public static function exists( $city, $province = null, $grouped = null ) {
		$grouped = is_array( $grouped ) ? $grouped : self::by_province();
		if ( null !== $province && '' !== $province ) {
			if ( empty( $grouped[ $province ] ) ) {
				return false;
			}
			$grouped = array( $province => $grouped[ $province ] );
		}
		return null !== self::province_of( $city, $grouped );
	}

	/**
	 * Clean a filtered grouped list: string keys, trimmed non-empty unique
	 * names, sorted alphabetically. Safe to call on third-party filter output.
	 *
	 * @param mixed $grouped Grouped list (possibly from a filter).
	 * @return array<string, string[]>
	 */
	public static function sanitize_grouped( $grouped ) {
		$clean = array();
		if ( ! is_array( $grouped ) ) {
			return $clean;
		}
		foreach ( $grouped as $code => $cities ) {
			$code = trim( (string) $code );
			if ( '' === $code || ! is_array( $cities ) ) {
				continue;
			}
			$seen = array();
			foreach ( $cities as $city ) {
				if ( ! is_scalar( $city ) ) {
					continue;
				}
				$city = trim( (string) preg_replace( '/\s+/', ' ', (string) $city ) );
				if ( '' === $city ) {
					continue;
				}
				$seen[ self::normalise( $city ) ] = $city;
			}
			if ( $seen ) {
				$list = array_values( $seen );
				natcasesort( $list );
				$clean[ $code ] = array_values( $list );
			}
		}
		return $clean;
	}
}
