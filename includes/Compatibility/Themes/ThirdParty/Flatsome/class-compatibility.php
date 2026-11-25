<?php
/**
 * Flatsome theme compatibility handler.
 *
 * @package RSFV
 */

namespace RSFV\Compatibility\Themes\ThirdParty\Flatsome;

use RSFV\Compatibility\Themes\Base_Compatibility;
use RSFV\Options;
use RSFV\Compatibility\Plugins\WooCommerce\Compatibility as BaseWooCompatibility;
use RSFV\Plugin;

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

		$this->id = 'flatsome';

		$this->override_woo_templates();

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Enqueue scripts.
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
		// Register dummy styles.
		wp_register_style( 'rsfv-flatsome', false ); // phpcs:ignore.

		// Enqueue styles.
		wp_enqueue_style( 'rsfv-flatsome' );

		// Add generated CSS.
		wp_add_inline_style( 'rsfv-flatsome', Plugin::get_instance()->frontend_provider->generate_dynamic_css() );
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

			add_action( 'flatsome_woocommerce_shop_loop_images', array( $base_woo_compat_instance, 'get_woo_archives_video' ), 10 );

			remove_action( 'flatsome_woocommerce_shop_loop_images', 'woocommerce_template_loop_product_thumbnail' );
			remove_action( 'flatsome_woocommerce_shop_loop_images', 'flatsome_woocommerce_get_alt_product_thumbnail', 11 );

			add_action(
				'rsfv_woo_archives_product_thumbnails',
				function () {
					if ( function_exists( 'flatsome_woocommerce_get_alt_product_thumbnail' ) ) {
						flatsome_woocommerce_get_alt_product_thumbnail();
					}
				}
			);
		}

		add_filter( 'wc_get_template', array( $this, 'override_woocommerce_template' ), 10, 2 );
		add_filter( 'wc_get_template_part', array( $this, 'override_woocommerce_template_part' ), 10, 3 );
	}

	/**
	 * Overrides Woo templates with available ones.
	 *
	 * @param string $template Template path absolute url.
	 * @param string $template_name Template name.
	 * @return string
	 */
	public function override_woocommerce_template( $template, $template_name ) {
		$template_directory = untrailingslashit( plugin_dir_path( __FILE__ ) ) . '/templates/';
		$path               = $template_directory . $template_name;

		return file_exists( $path ) ? $path : $template;
	}

	/**
	 * Overrides Woo template parts with available ones.
	 *
	 * @param string $template Template path absolute url.
	 * @param string $slug Template slug.
	 * @param string $name Template name.
	 * @return string
	 */
	public function override_woocommerce_template_part( $template, $slug, $name ) {
		$template_directory = untrailingslashit( plugin_dir_path( __FILE__ ) ) . '/templates/woocommerce/';
		$path               = $template_directory . $slug;

		if ( $name ) {
			$path = $path . '-' . $name;
		}

		$path = $path . '.php';

		return file_exists( $path ) ? $path : $template;
	}
}
