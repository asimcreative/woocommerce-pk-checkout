<?php
/**
 * Tests for the phone number parser.
 *
 * @package AsimSaleem\PkCheckout
 */

namespace AsimSaleem\PkCheckout\Tests\Unit;

use AsimSaleem\PkCheckout\Phone\PhoneNumber;
use PHPUnit\Framework\TestCase;

final class PhoneNumberTest extends TestCase {

	/**
	 * @return array<string, array{0: string}>
	 */
	public function validNumbers() {
		return array(
			'local'                    => array( '03001234567' ),
			'local with dash'          => array( '0300-1234567' ),
			'international with space' => array( '+92 300 1234567' ),
			'country code no plus'     => array( '923001234567' ),
			'double zero prefix'       => array( '00923001234567' ),
			'international compact'    => array( '+923001234567' ),
			'parentheses'              => array( '(0300) 123-4567' ),
			'dots'                     => array( '0300.123.4567' ),
			'surrounding whitespace'   => array( "  0300 1234567 \t" ),
			'non-breaking space'       => array( "0300\u{00A0}1234567" ),
			'other network prefix'     => array( '0345-6789012' ),
			'mixed separators'         => array( '+92-(321) 765.4321' ),
			'direction marks'          => array( "\u{202A}+92 300 1234567\u{202C}" ),
			'isolates'                 => array( "\u{2066}+92 300 1234567\u{2069}" ),
			'zero-width space'         => array( "0300\u{200B}1234567" ),
			'en dash'                  => array( "0300\u{2013}1234567" ),
			'non-breaking hyphen'      => array( "+92\u{2011}300\u{2011}1234567" ),
		);
	}

	/**
	 * @dataProvider validNumbers
	 *
	 * @param string $input Input.
	 */
	public function test_valid_numbers_are_accepted( $input ) {
		$this->assertTrue( PhoneNumber::is_valid( $input ) );
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public function invalidNumbers() {
		return array(
			'empty'                  => array( '' ),
			'whitespace only'        => array( '   ' ),
			'landline karachi'       => array( '0213456789' ),
			'landline with code'     => array( '+92 21 34567890' ),
			'too short'              => array( '0300123456' ),
			'too long'               => array( '030012345678' ),
			'missing leading zero'   => array( '3001234567' ),
			'wrong country code'     => array( '+913001234567' ),
			'not starting with 3'    => array( '04001234567' ),
			'letters'                => array( '0300-ABCDEFG' ),
			'plus in the middle'     => array( '0300+1234567' ),
			'plus 92 then zero'      => array( '+9203001234567' ),
			'trailing newline'       => array( "03001234567\n" . 'x' ),
			'slash separator'        => array( '0300/1234567' ),
			'arabic indic digits'    => array( '٠٣٠٠١٢٣٤٥٦٧' ),
			'invalid utf8'           => array( "0300\xB1234567" ),
		);
	}

	/**
	 * @dataProvider invalidNumbers
	 *
	 * @param string $input Input.
	 */
	public function test_invalid_numbers_are_rejected( $input ) {
		$this->assertFalse( PhoneNumber::is_valid( $input ) );
		$this->assertNull( PhoneNumber::format( $input ) );
	}

	public function test_trailing_newline_alone_is_trimmed_and_accepted() {
		// trim() removes it before matching; the D modifier guards the regex itself.
		$this->assertSame( '+923001234567', PhoneNumber::format( "03001234567\n" ) );
	}

	public function test_regex_does_not_match_before_trailing_newline() {
		$this->assertSame( 0, preg_match( PhoneNumber::PATTERN, "03001234567\n" ) );
	}

	/**
	 * @dataProvider validNumbers
	 *
	 * @param string $input Input.
	 */
	public function test_international_format_is_canonical( $input ) {
		$formatted = PhoneNumber::format( $input, PhoneNumber::FORMAT_INTERNATIONAL );
		$this->assertMatchesRegularExpression( '/^\+923\d{9}$/', $formatted );
	}

	/**
	 * @dataProvider validNumbers
	 *
	 * @param string $input Input.
	 */
	public function test_local_format_is_canonical( $input ) {
		$formatted = PhoneNumber::format( $input, PhoneNumber::FORMAT_LOCAL );
		$this->assertMatchesRegularExpression( '/^03\d{9}$/', $formatted );
	}

	public function test_all_spec_examples_normalise_to_the_same_number() {
		$inputs = array( '03001234567', '0300-1234567', '+92 300 1234567', '923001234567', '00923001234567' );
		foreach ( $inputs as $input ) {
			$this->assertSame( '+923001234567', PhoneNumber::format( $input ), $input );
			$this->assertSame( '03001234567', PhoneNumber::format( $input, PhoneNumber::FORMAT_LOCAL ), $input );
		}
	}

	public function test_as_entered_keeps_the_original_trimmed_text() {
		$this->assertSame( '0300-1234567', PhoneNumber::format( ' 0300-1234567 ', PhoneNumber::FORMAT_AS_ENTERED ) );
	}

	public function test_as_entered_drops_what_the_customer_cannot_see() {
		$this->assertSame( '+92 300 1234567', PhoneNumber::format( "\u{202A}+92 300 1234567\u{202C}", PhoneNumber::FORMAT_AS_ENTERED ) );
		$this->assertSame( '0300-1234567', PhoneNumber::format( "0300\u{2013}1234567", PhoneNumber::FORMAT_AS_ENTERED ) );
	}

	public function test_unknown_format_falls_back_to_international() {
		$this->assertSame( '+923001234567', PhoneNumber::format( '03001234567', 'nonsense' ) );
	}

	public function test_subscriber_part() {
		$this->assertSame( '3001234567', PhoneNumber::subscriber( '+92 300 1234567' ) );
		$this->assertNull( PhoneNumber::subscriber( 'abc' ) );
	}

	public function test_strip_removes_only_allowed_separators() {
		$this->assertSame( '+923001234567', PhoneNumber::strip( ' +92 (300) 123-45.67 ' ) );
		$this->assertSame( '0300/1234567', PhoneNumber::strip( '0300/1234567' ) );
	}

	public function test_formats_list() {
		$this->assertSame( array( 'international', 'local', 'as_entered' ), PhoneNumber::formats() );
	}
}
