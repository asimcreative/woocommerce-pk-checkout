<?php
/**
 * Pakistani mobile number parsing and formatting.
 *
 * Framework-free: no WordPress or WooCommerce functions are used here, so the
 * class is covered by plain PHPUnit tests.
 *
 * @package AsimSaleem\PkCheckout
 */

namespace AsimSaleem\PkCheckout\Phone;

defined( 'ABSPATH' ) || exit;

/**
 * Validates and normalises Pakistani mobile numbers.
 *
 * Accepted inputs (after removing spaces, dashes, parentheses, dots and
 * invisible characters):
 * 03001234567, +923001234567, 923001234567 and 00923001234567.
 */
final class PhoneNumber {

	const FORMAT_INTERNATIONAL = 'international';
	const FORMAT_LOCAL         = 'local';
	const FORMAT_AS_ENTERED    = 'as_entered';

	/**
	 * Mobile pattern. Group 1 is the 10 digit subscriber number starting with 3.
	 * The D modifier stops "$" from matching before a trailing newline.
	 */
	const PATTERN = '/^(?:\+92|0092|92|0)(3\d{9})$/D';

	/**
	 * Supported output formats.
	 *
	 * @return string[]
	 */
	public static function formats() {
		return array( self::FORMAT_INTERNATIONAL, self::FORMAT_LOCAL, self::FORMAT_AS_ENTERED );
	}

	/**
	 * Remove invisible characters and turn typographic dashes into "-".
	 *
	 * Numbers copied from a contact card, a chat or a PDF often carry text
	 * direction marks, zero-width characters or an en dash. The customer cannot
	 * see them, so they must not make a correct number invalid.
	 *
	 * @param string $raw Raw input.
	 * @return string
	 */
	public static function tidy( $raw ) {
		$clean = preg_replace(
			array( '/[\x{00AD}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}\x{2066}-\x{2069}\x{FEFF}]+/u', '/[\x{2010}-\x{2015}\x{2212}]/u' ),
			array( '', '-' ),
			(string) $raw
		);
		// preg_replace() returns null for invalid UTF-8; treat that as empty.
		return null === $clean ? '' : trim( $clean );
	}

	/**
	 * Remove spaces (including non-breaking spaces), dashes, parentheses and dots.
	 *
	 * @param string $raw Raw input.
	 * @return string
	 */
	public static function strip( $raw ) {
		$clean = preg_replace( '/[\s\x{00A0}\-().]+/u', '', self::tidy( $raw ) );
		// preg_replace() returns null for invalid UTF-8; treat that as empty.
		return null === $clean ? '' : $clean;
	}

	/**
	 * The 10 digit subscriber part (e.g. "3001234567"), or null if invalid.
	 *
	 * @param string $raw Raw input.
	 * @return string|null
	 */
	public static function subscriber( $raw ) {
		$clean = self::strip( $raw );
		if ( '' === $clean ) {
			return null;
		}
		return 1 === preg_match( self::PATTERN, $clean, $matches ) ? $matches[1] : null;
	}

	/**
	 * Whether the input is a valid Pakistani mobile number.
	 *
	 * @param string $raw Raw input.
	 * @return bool
	 */
	public static function is_valid( $raw ) {
		return null !== self::subscriber( $raw );
	}

	/**
	 * Format a number, or return null when it is not a valid mobile number.
	 *
	 * @param string $raw    Raw input.
	 * @param string $format One of the FORMAT_* constants.
	 * @return string|null
	 */
	public static function format( $raw, $format = self::FORMAT_INTERNATIONAL ) {
		$subscriber = self::subscriber( $raw );
		if ( null === $subscriber ) {
			return null;
		}

		switch ( $format ) {
			case self::FORMAT_LOCAL:
				return '0' . $subscriber;
			case self::FORMAT_AS_ENTERED:
				return self::tidy( $raw );
			case self::FORMAT_INTERNATIONAL:
			default:
				return '+92' . $subscriber;
		}
	}
}
