<?php
/**
 * Integrity tests for the bundled city list.
 *
 * @package AsimSaleem\PkCheckout
 */

namespace AsimSaleem\PkCheckout\Tests\Unit;

use AsimSaleem\PkCheckout\Data\Cities;
use AsimSaleem\PkCheckout\Data\Provinces;
use PHPUnit\Framework\TestCase;

final class CitiesTest extends TestCase {

	public function test_every_province_key_is_a_known_woocommerce_code() {
		foreach ( array_keys( Cities::by_province() ) as $code ) {
			$this->assertContains( $code, Provinces::city_codes(), "Unknown province code {$code}" );
		}
	}

	public function test_every_city_code_has_cities() {
		$grouped = Cities::by_province();
		foreach ( Provinces::city_codes() as $code ) {
			$this->assertArrayHasKey( $code, $grouped );
			$this->assertNotEmpty( $grouped[ $code ] );
		}
	}

	public function test_list_has_at_least_one_hundred_cities() {
		$this->assertGreaterThanOrEqual( 100, count( Cities::names() ) );
	}

	public function test_city_names_are_unique_across_provinces() {
		$seen = array();
		foreach ( Cities::by_province() as $code => $cities ) {
			foreach ( $cities as $city ) {
				$key = Cities::normalise( $city );
				$this->assertArrayNotHasKey( $key, $seen, "{$city} is listed in {$code} and " . ( isset( $seen[ $key ] ) ? $seen[ $key ] : '' ) );
				$seen[ $key ] = $code;
			}
		}
	}

	public function test_city_names_are_clean_strings() {
		foreach ( Cities::by_province() as $cities ) {
			foreach ( $cities as $city ) {
				$this->assertIsString( $city );
				$this->assertSame( trim( $city ), $city );
				$this->assertDoesNotMatchRegularExpression( '/\s{2,}/', $city );
				$this->assertMatchesRegularExpression( "/^[A-Z][A-Za-z' .-]+$/", $city );
			}
		}
	}

	public function test_each_province_list_is_sorted_alphabetically() {
		foreach ( Cities::by_province() as $code => $cities ) {
			$sorted = $cities;
			natcasesort( $sorted );
			$this->assertSame( array_values( $sorted ), $cities, "Cities for {$code} are not sorted" );
		}
	}

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public function knownCities() {
		return array(
			'Karachi'      => array( 'Karachi', 'SD' ),
			'Lahore'       => array( 'Lahore', 'PB' ),
			'Islamabad'    => array( 'Islamabad', 'IS' ),
			'Rawalpindi'   => array( 'Rawalpindi', 'PB' ),
			'Peshawar'     => array( 'Peshawar', 'KP' ),
			'Quetta'       => array( 'Quetta', 'BA' ),
			'Gilgit'       => array( 'Gilgit', 'GB' ),
			'Muzaffarabad' => array( 'Muzaffarabad', 'JK' ),
			'Hyderabad'    => array( 'Hyderabad', 'SD' ),
			'Multan'       => array( 'Multan', 'PB' ),
			'Hub'          => array( 'Hub', 'BA' ),
			'Mirpur'       => array( 'Mirpur', 'JK' ),
			'Mirpur Khas'  => array( 'Mirpur Khas', 'SD' ),
		);
	}

	/**
	 * @dataProvider knownCities
	 *
	 * @param string $city     City.
	 * @param string $province Expected code.
	 */
	public function test_known_cities_are_in_the_right_province( $city, $province ) {
		$this->assertSame( $province, Cities::province_of( $city ) );
		$this->assertTrue( Cities::exists( $city, $province ) );
	}

	public function test_lookup_is_case_and_whitespace_insensitive() {
		$this->assertSame( 'SD', Cities::province_of( '  kArAcHi ' ) );
		$this->assertSame( 'PB', Cities::province_of( "toba  tek\tsingh" ) );
	}

	public function test_exists_respects_the_province() {
		$this->assertFalse( Cities::exists( 'Karachi', 'PB' ) );
		$this->assertTrue( Cities::exists( 'Karachi', null ) );
		$this->assertTrue( Cities::exists( 'Karachi', '' ) );
		$this->assertFalse( Cities::exists( 'Karachi', 'XX' ) );
		$this->assertFalse( Cities::exists( 'Atlantis' ) );
		$this->assertFalse( Cities::exists( '' ) );
	}

	public function test_names_are_sorted_and_flat() {
		$names  = Cities::names();
		$sorted = $names;
		natcasesort( $sorted );
		$this->assertSame( array_values( $sorted ), $names );
		$this->assertSame( count( $names ), count( array_unique( $names ) ) );
	}

	public function test_sanitize_grouped_cleans_filter_output() {
		$dirty = array(
			'SD'  => array( ' Karachi ', 'karachi', 'Hyderabad', '', null, array( 'x' ), 'Sukkur  Barrage' ),
			''    => array( 'Nowhere' ),
			'PB'  => 'not an array',
			'XX'  => array(),
			'NEW' => array( 'Custom Town' ),
		);
		$clean = Cities::sanitize_grouped( $dirty );

		$this->assertSame(
			array(
				'SD'  => array( 'Hyderabad', 'karachi', 'Sukkur Barrage' ),
				'NEW' => array( 'Custom Town' ),
			),
			$clean
		);
		$this->assertSame( array(), Cities::sanitize_grouped( 'nope' ) );
	}

	public function test_sanitize_grouped_keeps_the_bundled_list_intact() {
		$this->assertSame( Cities::by_province(), Cities::sanitize_grouped( Cities::by_province() ) );
	}
}
