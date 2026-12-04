<?php
/**
 * Video position in the WooCommerce gallery (2.0.0).
 *
 * @package RSFV
 */

use RSFV\Options;
use RSFV\Pro_Gate;
use RSFV\Product_Video\Position;

/**
 * Position tests.
 */
class Test_RSFV_Position extends RSFV_TestCase {

	/**
	 * Admin user ID.
	 *
	 * @var int
	 */
	private $admin;

	/**
	 * Set up.
	 */
	public function set_up() {
		parent::set_up();

		if ( ! class_exists( 'WC_Product_Simple' ) ) {
			$this->markTestSkipped( 'WooCommerce is not loaded.' );
		}

		$this->admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		Options::get_instance()->delete( Position::OPTION );
	}

	/**
	 * Tear down.
	 */
	public function tear_down() {
		unset( $GLOBALS['product'] );
		Options::get_instance()->delete( Position::OPTION );
		parent::tear_down();
	}

	/**
	 * A product with a number of gallery images.
	 *
	 * @param int $gallery Number of gallery images.
	 * @return WC_Product_Simple
	 */
	private function product( $gallery = 2 ) {
		$product = new WC_Product_Simple();
		$product->set_name( 'RSFV position test' );
		$product->set_status( 'publish' );
		$ids = array();
		for ( $i = 0; $i < $gallery; $i++ ) {
			$ids[] = self::factory()->attachment->create( array( 'post_mime_type' => 'image/jpeg' ) );
		}
		$product->set_gallery_image_ids( $ids );
		$product->save();

		return $product;
	}

	/**
	 * Run the gallery filter over the main image and every gallery image.
	 *
	 * @param WC_Product $product Product.
	 * @return string Order, e.g. "I0 V I1 I2".
	 */
	private function gallery_order( $product ) {
		$position = Position::get_instance();
		$slides   = array();
		$total    = count( $product->get_gallery_image_ids() );

		for ( $counter = 0; $counter <= $total; $counter++ ) {
			$html     = $position->reorder( "[I{$counter}]", '[V]', $counter, $product );
			$slides[] = $html;
		}

		return trim( str_replace( array( '][', '[', ']' ), array( ' ', '', '' ), implode( '', $slides ) ) );
	}

	public function test_free_owns_layout_without_pro() {
		if ( defined( 'RSFV_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'PRO is loaded.' );
		}
		$this->assertTrue( Pro_Gate::free_owns_layout() );
		$this->assertNotFalse( has_filter( 'rsfv_video_thumbnail_html', array( Position::get_instance(), 'reorder' ) ) );
	}

	public function test_gate_for_every_pro_version() {
		$this->assertFalse( Pro_Gate::legacy_pro_owns_layout( '' ) );
		$this->assertTrue( Pro_Gate::legacy_pro_owns_layout( '1.9.14' ) );
		$this->assertTrue( Pro_Gate::legacy_pro_owns_layout( '1.40.0' ) );
		$this->assertTrue( Pro_Gate::legacy_pro_owns_layout( '1.41.0' ) );
		$this->assertTrue( Pro_Gate::legacy_pro_owns_layout( '1.42.0-beta.1' ) );
		$this->assertFalse( Pro_Gate::legacy_pro_owns_layout( '1.42.0' ) );
		$this->assertFalse( Pro_Gate::legacy_pro_owns_layout( '1.43.2' ) );
		$this->assertFalse( Pro_Gate::legacy_pro_owns_layout( '2.0.0' ) );
	}

	public function test_unset_option_puts_video_first() {
		$this->assertSame( 'V I0 I1 I2', $this->gallery_order( $this->product( 2 ) ) );
	}

	public function test_first() {
		Options::get_instance()->set( Position::OPTION, 'first' );
		$this->assertSame( 'V I0 I1 I2', $this->gallery_order( $this->product( 2 ) ) );
	}

	public function test_second() {
		Options::get_instance()->set( Position::OPTION, 'second' );
		$this->assertSame( 'I0 V I1 I2', $this->gallery_order( $this->product( 2 ) ) );
	}

	public function test_last() {
		Options::get_instance()->set( Position::OPTION, 'last' );
		$this->assertSame( 'I0 I1 I2 V', $this->gallery_order( $this->product( 2 ) ) );
	}

	public function test_second_and_last_without_gallery_images_follow_the_main_image() {
		$product = $this->product( 0 );

		Options::get_instance()->set( Position::OPTION, 'second' );
		$this->assertSame( 'I0 V', $this->gallery_order( $product ) );

		Options::get_instance()->set( Position::OPTION, 'last' );
		$this->assertSame( 'I0 V', $this->gallery_order( $product ) );
	}

	public function test_per_product_position_overrides_the_store_default_on_the_front_end() {
		Options::get_instance()->set( Position::OPTION, 'last' );
		$product = $this->product( 2 );
		update_post_meta( $product->get_id(), Position::META, 'second' );

		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->assertSame( 'second', Options::get_instance()->get( Position::OPTION ) );
		$this->assertSame( 'I0 V I1 I2', $this->gallery_order( $product ) );

		// Another product still follows the store default.
		$other              = $this->product( 2 );
		$GLOBALS['product'] = $other; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->assertSame( 'I0 I1 I2 V', $this->gallery_order( $other ) );
	}

	public function test_per_product_position_counts_as_set_when_the_option_is_unset() {
		$product = $this->product( 2 );
		update_post_meta( $product->get_id(), Position::META, 'last' );

		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->assertTrue( Options::get_instance()->has( Position::OPTION ) );
		$this->assertSame( 'I0 I1 I2 V', $this->gallery_order( $product ) );
	}

	public function test_per_product_position_is_ignored_in_admin() {
		Options::get_instance()->set( Position::OPTION, 'first' );
		$product = $this->product( 2 );
		update_post_meta( $product->get_id(), Position::META, 'last' );
		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		set_current_screen( 'jetixwp_page_rsfv-settings' );
		$this->assertSame( 'first', Options::get_instance()->get( Position::OPTION ) );
		set_current_screen( 'front' );
	}

	public function test_saving_settings_never_writes_a_per_product_value_into_the_store_default() {
		Options::get_instance()->set( Position::OPTION, 'first' );
		$product = $this->product( 2 );
		update_post_meta( $product->get_id(), Position::META, 'last' );
		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		// Saving any other option goes through Options::set().
		Options::get_instance()->set( 'product_archives_visibility', true );
		$stored = get_option( Options::OPTION_KEY );
		$this->assertSame( 'first', $stored[ Position::OPTION ] );

		// The Settings screen saves through Admin_Settings::save_fields().
		require_once RSFV_PLUGIN_DIR . 'includes/Settings/class-admin-settings.php';
		$fields = array(
			array(
				'id'      => 'product_archives_visibility',
				'type'    => 'checkbox',
				'default' => true,
			),
		);
		\RSFV\Settings\Admin_Settings::save_fields( $fields, array( 'product_archives_visibility' => '1' ) );
		$stored = get_option( Options::OPTION_KEY );
		$this->assertSame( 'first', $stored[ Position::OPTION ] );
	}

	public function test_metabox_saves_a_valid_position_and_drops_global() {
		wp_set_current_user( $this->admin );
		$product = $this->product( 1 );
		$id      = $product->get_id();

		$_POST = array(
			'rsfv_inner_custom_box_nonce' => wp_create_nonce( 'rsfv_inner_custom_box' ),
			Position::META                => 'second',
		);
		Position::get_instance()->save( $id );
		$this->assertSame( 'second', get_post_meta( $id, Position::META, true ) );

		$_POST[ Position::META ] = 'sideways';
		Position::get_instance()->save( $id );
		$this->assertFalse( metadata_exists( 'post', $id, Position::META ), 'An unknown value means the store default.' );

		$_POST[ Position::META ] = 'last';
		Position::get_instance()->save( $id );
		$_POST[ Position::META ] = 'global';
		Position::get_instance()->save( $id );
		$this->assertFalse( metadata_exists( 'post', $id, Position::META ) );
	}

	public function test_metabox_save_needs_the_nonce_and_edit_rights() {
		$product = $this->product( 1 );
		$id      = $product->get_id();

		$subscriber = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber );
		$_POST = array(
			'rsfv_inner_custom_box_nonce' => wp_create_nonce( 'rsfv_inner_custom_box' ),
			Position::META                => 'last',
		);
		Position::get_instance()->save( $id );
		$this->assertFalse( metadata_exists( 'post', $id, Position::META ) );

		wp_set_current_user( $this->admin );
		$_POST = array(
			'rsfv_inner_custom_box_nonce' => 'bad',
			Position::META                => 'last',
		);
		Position::get_instance()->save( $id );
		$this->assertFalse( metadata_exists( 'post', $id, Position::META ) );
	}

	public function test_meta_is_registered_for_rest_with_edit_rights() {
		// The test case resets registered meta between tests, so register it as init does.
		Position::get_instance()->register_meta();
		$registered = get_registered_meta_keys( 'post', 'product' );
		$this->assertArrayHasKey( Position::META, $registered );
		$this->assertSame( array( 'global', 'first', 'second', 'last' ), $registered[ Position::META ]['show_in_rest']['schema']['enum'] );

		$product = $this->product( 0 );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$this->assertFalse( current_user_can( 'edit_post_meta', $product->get_id(), Position::META ) );
		wp_set_current_user( $this->admin );
		$this->assertTrue( current_user_can( 'edit_post_meta', $product->get_id(), Position::META ) );
	}

	public function test_blocksy_keeps_the_video_first_and_says_why() {
		$blocksy = static function () {
			return 'blocksy';
		};
		add_filter( 'template', $blocksy );

		$this->assertSame( 'Blocksy', Position::engine_without_position() );
		foreach ( array( 'second', 'last' ) as $order ) {
			Options::get_instance()->set( Position::OPTION, $order );
			$this->assertSame( 'V I0 I1 I2', $this->gallery_order( $this->product( 2 ) ), $order );
		}

		remove_filter( 'template', $blocksy );
		$this->assertSame( '', Position::engine_without_position() );
	}

	public function test_store_default_label_in_the_box_ignores_the_product_value() {
		Options::get_instance()->set( Position::OPTION, 'second' );
		$product = $this->product( 1 );
		update_post_meta( $product->get_id(), Position::META, 'last' );
		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$this->assertSame( 'second', Position::global_position() );
	}

	public function test_slot_for_engines_with_their_own_gallery() {
		if ( defined( 'RSFV_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'PRO is loaded.' );
		}

		$options = Options::get_instance();
		$options->delete( Position::OPTION );
		$this->assertSame( 0, Position::slot( 1, 3 ), 'No saved position means first.' );

		$options->set( Position::OPTION, 'second' );
		$this->assertSame( 1, Position::slot( 1, 3 ) );
		$this->assertSame( 0, Position::slot( 0, 3 ), 'Without a main image, second is first.' );

		$options->set( Position::OPTION, 'last' );
		$this->assertSame( 4, Position::slot( 1, 3 ) );
		$this->assertSame( 1, Position::slot( 1, 0 ), 'With no gallery, last lands after the main image.' );

		$options->set( Position::OPTION, 'first' );
		$this->assertSame( 0, Position::slot( 1, 3 ) );
	}

	public function test_only_electro_ignores_position_while_its_switch_is_off() {
		$expected = Position::ELECTRO_POSITION ? array() : array( 'electro' );
		$this->assertSame( $expected, array_keys( Position::ENGINES_WITHOUT_POSITION ) );
	}

	public function test_electro_keeps_the_video_first_and_says_why() {
		if ( Position::ELECTRO_POSITION || defined( 'RSFV_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'Electro position is switched on, or PRO is loaded.' );
		}

		require_once RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/ThirdParty/Electro/class-compatibility.php';
		$options = Options::get_instance();
		$options->set( 'active-theme-engine', 'electro' );
		$options->set( Position::OPTION, 'last' );

		$this->assertNotSame( '', Position::engine_without_position() );
		$this->assertSame( 0, Position::slot( 1, 3 ), 'Electro puts the video first.' );

		$options->set( 'active-theme-engine', 'default' );
		$this->assertSame( '', Position::engine_without_position() );
		$this->assertSame( 4, Position::slot( 1, 3 ) );
	}

	public function test_lay_avanam_and_uncode_keep_the_video_first_and_say_position_needs_pro() {
		if ( defined( 'RSFV_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'PRO is loaded.' );
		}

		$options = Options::get_instance();
		foreach ( array(
			'lay'    => 'Lay',
			'avanam' => 'Avanam',
			'uncode' => 'Uncode',
		) as $slug => $name ) {
			$template = static function () use ( $slug ) {
				return $slug;
			};
			add_filter( 'template', $template );

			$this->assertSame( $name, Position::theme_needing_pro(), $slug );
			$this->assertSame( $name, Position::engine_without_position(), $slug );
			$this->assertSame( 'Video position needs RSFV PRO on this theme.', Position::engine_note( $name ), $slug );
			foreach ( array( 'second', 'last' ) as $order ) {
				$options->set( Position::OPTION, $order );
				$this->assertSame( 'V I0 I1 I2', $this->gallery_order( $this->product( 2 ) ), "$slug $order" );
				$this->assertSame( 0, Position::slot( 1, 3 ), "$slug $order slot" );
			}

			remove_filter( 'template', $template );
		}

		$this->assertSame( '', Position::theme_needing_pro() );
		$this->assertSame( '', Position::engine_without_position() );
		$this->assertStringStartsWith( 'Your theme', Position::engine_note( 'Blocksy' ) );
	}

	public function test_themes_needing_pro_have_no_free_engine() {
		$engines = \RSFV\Compatibility\Theme_Provider::get_instance()->get_theme_engines();
		foreach ( array_keys( Position::THEMES_NEEDING_PRO ) as $slug ) {
			$class = isset( $engines[ $slug ]['class'] ) ? $engines[ $slug ]['class'] : 'RSFV_Pro\\ (none registered)';
			$this->assertStringStartsWith( 'RSFV_Pro\\', $class, "$slug engine comes only from PRO" );
		}
	}
}
