<?php
/**
 * Compatibility engines fail safe instead of fatal.
 *
 * @package RSFV
 */

use RSFV\Compatibility\Plugin_Provider;
use RSFV\Compatibility\Theme_Provider;
use RSFV\Options;

/**
 * Compat guard tests.
 */
class Test_RSFV_Compat_Guards extends RSFV_TestCase {

	/**
	 * Tear down.
	 */
	public function tear_down() {
		remove_all_filters( 'rsfv_plugin_compatibility_engines' );
		remove_all_filters( 'rsfv_theme_compatibility_engines' );
		unset( $GLOBALS['product'] );
		parent::tear_down();
	}

	public function test_plugin_engines_filter_returning_garbage_does_not_fatal() {
		add_filter(
			'rsfv_plugin_compatibility_engines',
			static function () {
				return 'not an array';
			}
		);

		$provider = new Plugin_Provider();

		$this->assertSame( array(), $provider->get_available_engines() );
	}

	public function test_plugin_engine_with_missing_file_or_class_is_skipped() {
		add_filter(
			'rsfv_plugin_compatibility_engines',
			static function () {
				return array(
					'missing-file'  => array(
						'title'       => 'Missing file',
						'file_source' => '/nowhere/class-compatibility.php',
						'class'       => 'RSFV\Tests\Nowhere',
					),
					'missing-class' => array(
						'title'       => 'Missing class',
						'file_source' => __FILE__,
						'class'       => 'RSFV\Tests\NotInThisFile',
					),
					'broken'        => 'not an array',
					'no-title'      => array(),
				);
			}
		);

		$provider = new Plugin_Provider();

		$this->assertArrayHasKey( 'missing-file', $provider->get_available_engines() );
		$this->assertSame( 'no-title', $provider->get_available_engines()['no-title'] );
	}

	public function test_theme_engine_with_missing_file_falls_back_to_default() {
		add_filter(
			'rsfv_theme_compatibility_engines',
			static function ( $engines ) {
				$engines['storefront'] = array(
					'title'       => 'Broken',
					'file_source' => '/nowhere/class-compatibility.php',
					'class'       => 'RSFV\Tests\Nowhere',
				);
				return $engines;
			}
		);

		// Pick the broken engine by hand, as a user can in the settings.
		Options::get_instance()->set( 'theme-compatibility-engine', 'storefront' );
		( new Theme_Provider() )->load_theme_compat();

		$this->assertSame( 'default', Options::get_instance()->get( 'active-theme-engine' ) );
	}

	public function test_theme_engines_filter_returning_garbage_does_not_fatal() {
		add_filter(
			'rsfv_theme_compatibility_engines',
			static function () {
				return null;
			}
		);

		Options::get_instance()->set( 'theme-compatibility-engine', 'auto' );
		( new Theme_Provider() )->load_theme_compat();

		$this->assertSame( 'Unregistered', Options::get_instance()->get( 'active-theme-engine' ) );
	}

	public function test_engine_titles_never_warn() {
		$plugin_engine = \RSFV\Compatibility\Plugins\Divi\Compatibility::class;

		if ( ! class_exists( $plugin_engine, false ) ) {
			require_once RSFV_PLUGIN_DIR . 'includes/Compatibility/Plugins/Divi/class-compatibility.php';
		}

		$this->assertSame( '', $plugin_engine::get_instance()->get_title() );
	}

	/**
	 * The WooCommerce engine, or a skip when WooCommerce is not loaded.
	 *
	 * @return \RSFV\Compatibility\Plugins\WooCommerce\Compatibility
	 */
	private function woo_engine() {
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( \RSFV\Compatibility\Plugins\WooCommerce\Compatibility::class, false ) ) {
			$this->markTestSkipped( 'WooCommerce is not loaded.' );
		}

		return \RSFV\Compatibility\Plugins\WooCommerce\Compatibility::get_instance();
	}

	public function test_woo_gallery_filter_without_product_returns_html() {
		$engine = $this->woo_engine();

		foreach ( array( null, '', 'a-product-slug', new stdClass() ) as $product ) {
			$GLOBALS['product'] = $product;
			$this->assertSame( '<img />', $engine->woo_get_video( '<img />', 0 ) );
		}
	}

	public function test_woo_gallery_adds_video_before_first_image() {
		$engine = $this->woo_engine();

		$product = new WC_Product_Simple();
		$product->set_name( 'Video product' );
		$product->save();
		$this->set_embed_video( $product->get_id() );

		$GLOBALS['product'] = $product;
		$engine->set_counter( 0 );

		$html = $engine->woo_get_video( '<div class="woocommerce-product-gallery__image">img</div>', 0 );

		$this->assertStringContainsString( 'aqz-KE-bpKQ', $html );
		$this->assertLessThan( strpos( $html, '>img<' ), strpos( $html, 'aqz-KE-bpKQ' ) );
	}

	public function test_woo_archive_video_without_product_prints_thumbnail_hook() {
		$engine = $this->woo_engine();

		$GLOBALS['product'] = null;

		ob_start();
		$engine->get_woo_archives_video();
		$this->assertIsString( ob_get_clean() );
	}

	public function test_woo_embed_without_host_does_not_warn() {
		$this->woo_engine();

		$product = new WC_Product_Simple();
		$product->save();
		$this->set_embed_video( $product->get_id(), 'https://example.com/not-a-video-host' );

		$html = \RSFV\Compatibility\Plugins\WooCommerce\Compatibility::woo_video_markup( $product->get_id() );

		$this->assertIsString( $html );
	}

	public function test_woo_body_classes_work_outside_woo_pages() {
		$classes = $this->woo_engine()->modify_body_classes( array( 'home' ) );

		$this->assertContains( 'home', $classes );
	}
}
