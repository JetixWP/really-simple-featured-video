<?php
/**
 * Aspect ratio presets (2.0.0).
 *
 * @package RSFV
 */

use RSFV\Options;
use RSFV\Product_Video\Aspect_Ratio;

/**
 * Aspect ratio tests.
 */
class Test_RSFV_Aspect_Ratio extends RSFV_TestCase {

	/**
	 * Set up.
	 */
	public function set_up() {
		parent::set_up();

		if ( defined( 'RSFV_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'PRO is loaded.' );
		}

		Options::get_instance()->delete( Aspect_Ratio::OPTION );
	}

	/**
	 * Tear down.
	 */
	public function tear_down() {
		Options::get_instance()->delete( Aspect_Ratio::OPTION );
		parent::tear_down();
	}

	public function test_free_default_keeps_the_16_9_box_and_prints_nothing() {
		$this->assertSame( 'default', Aspect_Ratio::default_value() );
		$this->assertSame( '', Aspect_Ratio::active_preset() );
		$this->assertFalse( Aspect_Ratio::is_natural() );
		$this->assertSame( 'base', apply_filters( 'rsfv_generated_dynamic_css', 'base' ) );
		$this->assertStringNotContainsString( '.woocommerce .rsfv-has-video', Aspect_Ratio::get_instance()->add_woo_css( '' ) );
	}

	public function test_default_natural_and_custom_print_no_preset_css_without_pro() {
		foreach ( array( 'default', 'natural', 'custom', 'nonsense' ) as $value ) {
			Options::get_instance()->set( Aspect_Ratio::OPTION, $value );
			$this->assertSame( '', Aspect_Ratio::active_preset(), $value );
			$this->assertSame( '', Aspect_Ratio::get_instance()->add_site_css( '' ), $value );
		}
	}

	public function test_natural_lets_self_hosted_videos_keep_their_shape() {
		Options::get_instance()->set( Aspect_Ratio::OPTION, 'natural' );
		$this->assertTrue( Aspect_Ratio::is_natural() );

		$css = Aspect_Ratio::natural_css();
		$this->assertStringContainsString( 'video.rsfv-video{aspect-ratio:auto!important', $css );
		$this->assertStringContainsString( 'ul.products li.product video.rsfv-video{aspect-ratio:16/9!important}', $css );
		$this->assertStringNotContainsString( 'iframe', $css, 'Embeds keep 16:9.' );

		Aspect_Ratio::get_instance()->enqueue_natural_css();
		$this->assertTrue( wp_style_is( 'rsfv-natural', 'enqueued' ) );
		wp_dequeue_style( 'rsfv-natural' );
	}

	public function test_each_preset_prints_its_ratio_for_posts_and_woo() {
		foreach ( Aspect_Ratio::presets() as $key => $ratio ) {
			Options::get_instance()->set( Aspect_Ratio::OPTION, $key );

			$site = apply_filters( 'rsfv_generated_dynamic_css', '' );
			$woo  = Aspect_Ratio::get_instance()->add_woo_css( '' );

			$this->assertStringContainsString( "aspect-ratio: {$ratio};", $site, $key );
			$this->assertStringContainsString( '.rsfv-has-video video.rsfv-video,', $site, $key );
			$this->assertStringContainsString( "aspect-ratio: {$ratio} !important;", $woo, $key );
			$this->assertStringContainsString( '.woocommerce .rsfv-has-video iframe.rsfv-video', $woo, $key );
		}
	}

	public function test_css_is_byte_identical_to_rsfv_pro_1_41() {
		// Copied from rsfv-pro 1.41.0 includes/Compatibility/Plugins/class-extend-woocommerce.php (16:9) and includes/class-extend-frontend.php (9:16).
		$pad           = str_repeat( ' ', 24 );
		$pro_woo_16_9  = ".woocommerce .rsfv-has-video video.rsfv-video,\n" . str_repeat( ' ', 23 ) . ".woocommerce .rsfv-has-video iframe.rsfv-video \n{$pad}{width: 100% !important; height: auto; aspect-ratio: 16/9 !important;}";
		$pro_site_9_16 = ".rsfv-has-video video.rsfv-video,\n{$pad}.rsfv-has-video iframe.rsfv-video \n{$pad}{width: 100% !important; height: auto; aspect-ratio: 9/16;}";

		$this->assertSame( $pro_woo_16_9, Aspect_Ratio::woo_css( '16/9', true ) );
		$this->assertSame( $pro_site_9_16, Aspect_Ratio::site_css( '9/16' ) );
	}

	public function test_select_offers_default_natural_and_the_five_presets() {
		$this->assertSame(
			array( 'default', 'natural', 'sixteen-nine', 'nine-sixteen', 'one-one', 'four-three', 'three-two' ),
			array_keys( Aspect_Ratio::select_options() )
		);
	}
}
