<?php
/**
 * Free ↔ PRO hand-over (2.0.0): aspect presets only. Video position stays in RSFV PRO.
 *
 * @package RSFV
 */

use RSFV\Pro_Gate;

/**
 * Gate tests.
 */
class Test_RSFV_Pro_Gate extends RSFV_TestCase {

	public function test_free_owns_the_presets_without_pro() {
		if ( defined( 'RSFV_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'PRO is loaded.' );
		}
		$this->assertTrue( Pro_Gate::free_owns_presets() );
	}

	public function test_gate_for_every_pro_version() {
		$this->assertFalse( Pro_Gate::legacy_pro_owns_presets( '' ) );
		$this->assertTrue( Pro_Gate::legacy_pro_owns_presets( '1.9.14' ) );
		$this->assertTrue( Pro_Gate::legacy_pro_owns_presets( '1.40.0' ) );
		$this->assertTrue( Pro_Gate::legacy_pro_owns_presets( '1.41.0' ) );
		$this->assertTrue( Pro_Gate::legacy_pro_owns_presets( '1.42.0-beta.1' ) );
		$this->assertFalse( Pro_Gate::legacy_pro_owns_presets( '1.42.0' ) );
		$this->assertFalse( Pro_Gate::legacy_pro_owns_presets( '1.43.2' ) );
		$this->assertFalse( Pro_Gate::legacy_pro_owns_presets( '2.0.0' ) );
	}

	public function test_free_never_reorders_the_gallery() {
		if ( defined( 'RSFV_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'PRO is loaded and owns position.' );
		}
		$this->assertFalse( class_exists( 'RSFV\Product_Video\Position' ) );
		$this->assertFalse( has_filter( 'rsfv_video_thumbnail_html' ) );
		$this->assertFalse( has_filter( 'rsfv_has_modified_video_thumbnail_html' ) );
		$this->assertFalse( has_filter( 'rsfv_option_value' ) );
		$this->assertFalse( has_filter( 'rsfv_option_has' ) );
	}

	public function test_no_free_position_setting() {
		if ( defined( 'RSFV_PRO_VERSION' ) || ! class_exists( 'WooCommerce' ) ) {
			$this->markTestSkipped( 'Needs WooCommerce without PRO.' );
		}
		$GLOBALS['current_section'] = ''; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$settings = new \RSFV\Compatibility\Plugins\WooCommerce\Settings();
		$ids      = wp_list_pluck( $settings->get_settings(), 'id' );

		$this->assertNotContains( 'global-woo-video-order', $ids );
		$this->assertContains( 'promo-global-woo-video-order', $ids, 'Free shows the PRO promo, as in 1.6.0.' );
	}
}
