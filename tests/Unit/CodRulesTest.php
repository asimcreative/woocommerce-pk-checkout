<?php
/**
 * Tests for cash on delivery rules.
 *
 * @package AsimSaleem\PkCheckout
 */

namespace AsimSaleem\PkCheckout\Tests\Unit;

use AsimSaleem\PkCheckout\Cod\CodRules;
use PHPUnit\Framework\TestCase;

final class CodRulesTest extends TestCase {

	/**
	 * @return array<string, array{0: mixed, 1: float|null}>
	 */
	public function amounts() {
		return array(
			'empty string'  => array( '', null ),
			'spaces'        => array( '  ', null ),
			'null'          => array( null, null ),
			'array'         => array( array( 1 ), null ),
			'text'          => array( 'abc', null ),
			'negative'      => array( '-5', null ),
			'negative int'  => array( -1, null ),
			'zero'          => array( '0', 0.0 ),
			'integer'       => array( '1500', 1500.0 ),
			'decimal'       => array( ' 99.50 ', 99.5 ),
			'int value'     => array( 250, 250.0 ),
			'float value'   => array( 12.25, 12.25 ),
			'infinite'      => array( INF, null ),
			'nan'           => array( NAN, null ),
		);
	}

	/**
	 * @dataProvider amounts
	 *
	 * @param mixed      $input    Input.
	 * @param float|null $expected Expected.
	 */
	public function test_parse_amount( $input, $expected ) {
		$this->assertSame( $expected, CodRules::parse_amount( $input ) );
	}

	public function test_total_allowed_without_limits() {
		$this->assertTrue( CodRules::total_allowed( 0, null, null ) );
		$this->assertTrue( CodRules::total_allowed( 1000000, null, null ) );
	}

	public function test_minimum_is_inclusive() {
		$this->assertFalse( CodRules::total_allowed( 999.99, 1000.0, null ) );
		$this->assertTrue( CodRules::total_allowed( 1000, 1000.0, null ) );
	}

	public function test_maximum_is_inclusive() {
		$this->assertTrue( CodRules::total_allowed( 50000, null, 50000.0 ) );
		$this->assertFalse( CodRules::total_allowed( 50000.01, null, 50000.0 ) );
	}

	public function test_limits_ignore_float_noise_in_the_summed_total() {
		// Items + 17% tax + shipping, as CodControls adds them up.
		$this->assertTrue( CodRules::total_allowed( 278.47 + 47.34 + 674.19, null, 1000.0 ) );
		$this->assertTrue( CodRules::total_allowed( 283.28 + 48.16 + 668.56, 1000.0, null ) );
		$this->assertFalse( CodRules::total_allowed( 278.47 + 47.34 + 674.20, null, 1000.0 ) );
	}

	public function test_zero_maximum_means_no_maximum() {
		$this->assertTrue( CodRules::total_allowed( 123456, null, 0.0 ) );
	}

	public function test_range() {
		$this->assertFalse( CodRules::total_allowed( 400, 500.0, 20000.0 ) );
		$this->assertTrue( CodRules::total_allowed( 5000, 500.0, 20000.0 ) );
		$this->assertFalse( CodRules::total_allowed( 25000, 500.0, 20000.0 ) );
	}

	public function test_limits_conflict_when_the_minimum_is_above_the_maximum() {
		$this->assertTrue( CodRules::limits_conflict( 20000.0, 500.0 ) );
		$this->assertTrue( CodRules::limits_conflict( 500.01, 500.0 ) );
		$this->assertFalse( CodRules::limits_conflict( 500.0, 20000.0 ) );
		$this->assertFalse( CodRules::limits_conflict( 500.0, 500.0 ) );
	}

	public function test_limits_do_not_conflict_when_one_is_not_set() {
		$this->assertFalse( CodRules::limits_conflict( null, null ) );
		$this->assertFalse( CodRules::limits_conflict( null, 500.0 ) );
		$this->assertFalse( CodRules::limits_conflict( 500.0, null ) );
		$this->assertFalse( CodRules::limits_conflict( 500.0, 0.0 ) );
	}

	public function test_city_blocked_is_case_and_whitespace_insensitive() {
		$blocked = array( 'Gwadar', 'Dera Ismail Khan' );
		$this->assertTrue( CodRules::city_blocked( ' gwadar ', $blocked ) );
		$this->assertTrue( CodRules::city_blocked( "dera  ismail\tkhan", $blocked ) );
		$this->assertFalse( CodRules::city_blocked( 'Karachi', $blocked ) );
		$this->assertFalse( CodRules::city_blocked( '', $blocked ) );
		$this->assertFalse( CodRules::city_blocked( 'Gwadar', array() ) );
		$this->assertFalse( CodRules::city_blocked( 'Gwadar', array( null, array( 'Gwadar' ) ) ) );
	}

	public function test_is_available_combines_rules() {
		$this->assertTrue( CodRules::is_available( 3000, 1000.0, 10000.0, 'Lahore', array( 'Gwadar' ) ) );
		$this->assertFalse( CodRules::is_available( 3000, 1000.0, 10000.0, 'Gwadar', array( 'Gwadar' ) ) );
		$this->assertFalse( CodRules::is_available( 500, 1000.0, 10000.0, 'Lahore', array( 'Gwadar' ) ) );
	}
}
