<?php
/**
 * Variation images when the video is the first gallery slide.
 *
 * @package RSFV
 */

namespace RSFV\Product_Video;

defined( 'ABSPATH' ) || exit;

use RSFV\FrontEnd;

/**
 * Loads a small script on variable product pages with a featured video, so picking
 * a variation shows its image instead of writing it onto the video slide.
 */
class Variation_Images {
	/**
	 * Script handle.
	 */
	const HANDLE = 'rsfv-variation-image';

	/**
	 * Class instance.
	 *
	 * @var Variation_Images|null
	 */
	protected static $instance;

	/**
	 * Get an instance of class.
	 *
	 * @return Variation_Images
	 */
	public static function get_instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 20 );
	}

	/**
	 * Whether the current page needs the fix.
	 *
	 * @return bool
	 */
	public static function is_needed() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return false;
		}

		$product = function_exists( 'wc_get_product' ) ? wc_get_product( get_queried_object_id() ) : null;

		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return false;
		}

		return FrontEnd::has_featured_video( $product->get_id() );
	}

	/**
	 * Enqueue the script after WooCommerce's variation script.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! self::is_needed() ) {
			return;
		}

		/**
		 * Filters whether RSFV adjusts variation images when the video is the first slide.
		 *
		 * @since 2.0.0
		 *
		 * @param bool $enabled True by default.
		 */
		if ( ! apply_filters( 'rsfv_variation_image_fix', true ) ) {
			return;
		}

		wp_enqueue_script(
			self::HANDLE,
			RSFV_PLUGIN_URL . 'assets/js/variation-image.js',
			array( 'jquery', 'wc-add-to-cart-variation' ),
			RSFV_VERSION,
			true
		);
	}
}
