<?php
/**
 * Electro theme compatibility handler.
 *
 * @package RSFV
 */

namespace RSFV\Compatibility\Themes\ThirdParty\Electro;

use RSFV\Compatibility\Themes\Base_Compatibility;
use RSFV\Options;
use RSFV\Product_Video\Position;
use RSFV\Compatibility\Plugins\WooCommerce\Compatibility as BaseWooCompatibility;
use RSFV\Plugin;
use RSFV\FrontEnd;

/**
 * Class Compatibility
 *
 * @package RSFV
 */
class Compatibility extends Base_Compatibility {
	/**
	 * Class instance.
	 *
	 * @var $instance
	 */
	protected static $instance;

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct();

		$this->id = 'electro';

		$this->override_woo_templates();

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Enqueue scripts.
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
		// Register styles.
		wp_register_style( 'rsfv-electro', $this->get_current_dir_url() . 'ThirdParty/Electro/styles.css', array(), filemtime( $this->get_current_dir() . 'ThirdParty/Electro/styles.css' ) );

		// Enqueue styles.
		wp_enqueue_style( 'rsfv-electro' );

		// Add generated CSS.
		wp_add_inline_style( 'rsfv-electro', Plugin::get_instance()->frontend_provider->generate_dynamic_css() );
	}

	/**
	 * Overrides theme Woo templates.
	 *
	 * @return void
	 */
	public function override_woo_templates() {
		// The Woo engine is only loaded when WooCommerce is active and its engine is registered.
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( BaseWooCompatibility::class, false ) ) {
			return;
		}

		$options                     = Options::get_instance();
		$product_archives_visibility = $options->get( 'product_archives_visibility' );

		$base_woo_compat_instance = BaseWooCompatibility::get_instance();

		if ( ( ! $options->has( 'product_archives_visibility' ) && ! $product_archives_visibility ) || $product_archives_visibility ) {
			remove_action( 'woocommerce_before_shop_loop_item_title', array( $base_woo_compat_instance, 'get_woo_archives_video' ), 10 );
			add_filter( 'electro_template_loop_product_thumbnail', array( $this, 'set_loop_thumbnail' ), 10 );
		}

		remove_action( 'post_thumbnail_html', array( FrontEnd::get_instance(), 'get_post_video' ), 10, 5 );

		add_filter( 'electro_wc_single_product_image_thumbnail_html', array( $this, 'woo_get_video' ), 10 );
		add_filter( 'woocommerce_single_product_image_thumbnail_html', array( $this, 'last_gallery_item' ), 20, 2 );
	}

	/**
	 * Sets the loop thumbnail with video support.
	 *
	 * @param string $html The HTML markup for the thumbnail.
	 *
	 * @return string
	 */
	public function set_loop_thumbnail( $html ) {
		global $product;

		if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
			return $html;
		}

		$product_id = $product->get_id();

		$product = wc_get_product( $product_id );

		$has_video = FrontEnd::has_featured_video( $product_id );

		// Exit if no video.
		if ( ! $has_video ) {
			return $html;
		}

		$base_woo_compat_instance = BaseWooCompatibility::get_instance();

		$html = $base_woo_compat_instance->get_woo_archives_video( $product_id );

		return $html;
	}


	/**
	 * Adds featured video to WooCommerce single product thumbnails.
	 *
	 * @param string $html          The HTML markup for the thumbnail.
	 *
	 * @return string
	 */
	public function woo_get_video( $html ) {
		global $product;

		if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
			return $html;
		}

		$product_id = $product->get_id();
		$post_type  = get_post_type( $product_id ) ?? '';

		// Get enabled post types.
		$post_types = get_post_types();

		$has_video  = FrontEnd::has_featured_video( $product_id );
		$video_html = '';

		if ( ! empty( $post_types ) ) {
			if ( in_array( $post_type, $post_types, true ) ) {
				$video_html = BaseWooCompatibility::woo_video_markup( $product->get_id(), 'electro-wc-product-gallery__image', '', true );
			}
		}

		if ( ! $has_video || '' === $video_html ) {
			return $html;
		}

		$slot = Position::slot( 1, count( $product->get_gallery_image_ids() ) );

		// First goes before the main image, second after it; last is added after the last gallery image.
		if ( 0 === $slot ) {
			$html = $video_html . $html;
		} elseif ( 1 === $slot ) {
			$html .= $video_html;
		}

		return $html;
	}

	/**
	 * Adds the featured video after the last gallery image when the position is "last".
	 *
	 * @param string $html          Slide markup.
	 * @param int    $attachment_id Attachment ID.
	 * @return string
	 */
	public function last_gallery_item( $html, $attachment_id ) {
		global $product;

		if ( ! is_object( $product ) || ! method_exists( $product, 'get_gallery_image_ids' ) || ! FrontEnd::has_featured_video( $product->get_id() ) ) {
			return $html;
		}

		$gallery = $product->get_gallery_image_ids();

		if ( ! $gallery || (int) end( $gallery ) !== (int) $attachment_id || Position::slot( 1, count( $gallery ) ) <= 1 ) {
			return $html;
		}

		$post_types = get_post_types();

		if ( empty( $post_types ) || ! in_array( get_post_type( $product->get_id() ), $post_types, true ) ) {
			return $html;
		}

		return $html . BaseWooCompatibility::woo_video_markup( $product->get_id(), 'electro-wc-product-gallery__image', '', true );
	}
}
