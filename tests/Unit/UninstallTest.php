<?php
/**
 * Checks that uninstall.php removes exactly the plugin's options.
 *
 * Uses tiny global stubs instead of WordPress.
 *
 * @package AsimSaleem\PkCheckout
 */

namespace AsimSaleem\PkCheckout\Tests\Unit;

use AsimSaleem\PkCheckout\Settings;
use PHPUnit\Framework\TestCase;

final class UninstallTest extends TestCase {

	public function test_uninstall_deletes_every_registered_option() {
		require_once dirname( __DIR__ ) . '/stubs/uninstall-stubs.php';

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'woocommerce-pk-checkout/woocommerce-pk-checkout.php' );
		}

		$GLOBALS['pkwc_test_deleted_options'] = array();
		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$deleted = $GLOBALS['pkwc_test_deleted_options'];
		sort( $deleted );
		$expected = Settings::option_names();
		sort( $expected );

		$this->assertSame( $expected, $deleted );
	}
}
