<?php
/**
 * PHPUnit bootstrap for RSFV.
 *
 * Runs inside the wp-env tests container:
 *   npm run test:php
 *
 * @package RSFV
 */

$rsfv_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $rsfv_tests_dir ) {
	$rsfv_tests_dir = '/wordpress-phpunit';
}

if ( ! file_exists( $rsfv_tests_dir . '/includes/functions.php' ) ) {
	echo "Could not find the WordPress test library in {$rsfv_tests_dir}. Run the tests with `npm run test:php`.\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit( 1 );
}

// PHPUnit and the polyfills the WordPress test library needs (tests/composer.json).
if ( ! file_exists( dirname( __DIR__ ) . '/vendor/autoload.php' ) ) {
	echo "Run `composer install -d tests` first.\n";
	exit( 1 );
}

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

require_once $rsfv_tests_dir . '/includes/functions.php';

$rsfv_plugins_dir = dirname( __DIR__, 3 );

tests_add_filter(
	'muplugins_loaded',
	static function () use ( $rsfv_plugins_dir ) {
		// WooCommerce first, as on a real site, so the Woo engine loads.
		$woo = $rsfv_plugins_dir . '/woocommerce/woocommerce.php';

		if ( '1' !== getenv( 'RSFV_TESTS_WITHOUT_WC' ) && file_exists( $woo ) ) {
			require_once $woo;
		}

		require_once dirname( __DIR__, 2 ) . '/really-simple-featured-video.php';
	}
);

tests_add_filter(
	'setup_theme',
	static function () {
		if ( class_exists( 'WC_Install' ) ) {
			WC_Install::install();
		}
	}
);

require $rsfv_tests_dir . '/includes/bootstrap.php';

require_once __DIR__ . '/class-rsfv-testcase.php';
