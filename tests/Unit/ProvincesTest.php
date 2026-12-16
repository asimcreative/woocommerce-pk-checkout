<?php
/**
 * Tests for province ordering.
 *
 * @package AsimSaleem\PkCheckout
 */

namespace AsimSaleem\PkCheckout\Tests\Unit;

use AsimSaleem\PkCheckout\Data\Provinces;
use PHPUnit\Framework\TestCase;

final class ProvincesTest extends TestCase {

	/**
	 * WooCommerce's list (alphabetical by label).
	 *
	 * @return array<string, string>
	 */
	private function woocommerce_states() {
		return array(
			'JK' => 'Azad Kashmir',
			'BA' => 'Balochistan',
			'TA' => 'FATA',
			'GB' => 'Gilgit Baltistan',
			'IS' => 'Islamabad Capital Territory',
			'KP' => 'Khyber Pakhtunkhwa',
			'PB' => 'Punjab',
			'SD' => 'Sindh',
		);
	}

	public function test_default_order() {
		$this->assertSame(
			array( 'PB', 'SD', 'KP', 'BA', 'IS', 'JK', 'GB', 'TA' ),
			array_keys( Provinces::reorder( $this->woocommerce_states() ) )
		);
	}

	public function test_reorder_keeps_labels_and_codes() {
		$states    = $this->woocommerce_states();
		$reordered = Provinces::reorder( $states );
		$this->assertEqualsCanonicalizing( $states, $reordered );
		foreach ( $states as $code => $label ) {
			$this->assertSame( $label, $reordered[ $code ] );
		}
	}

	public function test_unknown_codes_are_kept_at_the_end_in_original_order() {
		$states = array(
			'ZZ' => 'Custom Z',
			'SD' => 'Sindh',
			'AA' => 'Custom A',
			'PB' => 'Punjab',
		);
		$this->assertSame( array( 'PB', 'SD', 'ZZ', 'AA' ), array_keys( Provinces::reorder( $states ) ) );
	}

	public function test_codes_missing_from_states_are_not_added() {
		$this->assertSame( array( 'SD' => 'Sindh' ), Provinces::reorder( array( 'SD' => 'Sindh' ) ) );
	}

	public function test_custom_order_with_duplicates() {
		$order = array( 'SD', 'SD', 'GB', 'NOPE' );
		$this->assertSame(
			array( 'SD', 'GB', 'JK', 'BA', 'TA', 'IS', 'KP', 'PB' ),
			array_keys( Provinces::reorder( $this->woocommerce_states(), $order ) )
		);
	}

	public function test_empty_states() {
		$this->assertSame( array(), Provinces::reorder( array() ) );
	}

	public function test_city_codes_are_a_subset_of_default_order() {
		foreach ( Provinces::city_codes() as $code ) {
			$this->assertContains( $code, Provinces::default_order() );
		}
		$this->assertNotContains( 'TA', Provinces::city_codes(), 'Former FATA towns are tagged KP.' );
	}
}
