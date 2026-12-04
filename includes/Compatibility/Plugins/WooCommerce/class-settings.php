<?php
/**
 * WooCommerce Settings
 *
 * @package RSFV
 */

namespace RSFV\Compatibility\Plugins\WooCommerce;

use RSFV\Plugin;
use RSFV\Pro_Gate;
use RSFV\Product_Video\Position;
use RSFV\Settings\Settings_Page;
use RSFV\Settings\Admin_Settings;

if ( ! class_exists( '\RSFV\Settings\Admin_Settings' ) ) {
	return;
}

defined( 'ABSPATH' ) || exit;

/**
 * Integrations controls.
 */
class Settings extends Settings_Page {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id    = 'woocommerce';
		$this->label = __( 'WooCommerce', 'rsfv' );

		parent::__construct();
	}

	/**
	 * Get sections.
	 *
	 * @return array
	 */
	public function get_sections() {
		return apply_filters( 'rsfv_get_sections_' . $this->id, array() );
	}

	/**
	 * Get settings array.
	 *
	 * @param string $current_section Current section ID.
	 *
	 * @return array
	 */
	public function get_settings( $current_section = '' ) {
		global $current_section;

		$settings = array();

		if ( '' === $current_section ) {
			$settings = array(
				array(
					'type' => 'title',
					'id'   => 'rsfv_woocommerce_title',
				),
				array(
					'title'   => __( 'Show videos at Shop/Category pages', 'rsfv' ),
					'desc'    => __( 'When toggled on, it shows set videos at product archives such as Shop and Category pages etc.', 'rsfv' ),
					'id'      => 'product_archives_visibility',
					'default' => true,
					'type'    => 'checkbox',
				),
				array(
					'title'   => __( 'Show videos from external URLs (External Products)', 'rsfv' ),
					'desc'    => __( 'When toggled on, it fetches supported video URLs from external URLs for External Products.', 'rsfv' ),
					'id'      => 'product_video_external_url',
					'default' => false,
					'type'    => 'checkbox',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'rsfv_woocommerce_title',
				),
			);

			if ( Pro_Gate::free_owns_layout() ) {
				$position_desc = __( 'Where the video sits in the product gallery on single product pages. You can change it per product in the Featured Video box.', 'rsfv' );
				$engine        = Position::engine_without_position();

				if ( $engine ) {
					$position_desc .= ' ' . Position::engine_note( $engine );
				}

				$settings = array_merge(
					$settings,
					array(
						array(
							'type' => 'title',
							'id'   => 'rsfv_woo_video_position',
						),
						array(
							'title'   => __( 'Video position in product gallery', 'rsfv' ),
							'desc'    => $position_desc,
							'id'      => Position::OPTION,
							'default' => 'first',
							'type'    => 'select',
							'css'     => 'min-width: 16em;',
							'options' => array(
								'first'  => __( 'First (default)', 'rsfv' ),
								'second' => __( 'Second, after the main image', 'rsfv' ),
								'last'   => __( 'Last', 'rsfv' ),
							),
						),
						array(
							'type' => 'sectionend',
							'id'   => 'rsfv_woo_video_position',
						),
					)
				);
			}

			if ( ! Plugin::get_instance()->has_pro_active() ) {
				$settings = array_merge(
					$settings,
					array(
						array(
							'type' => 'title',
							'id'   => 'rsfv_pro_change_default_gallery_thumb',
						),
						array(
							'title'   => __( 'Default Gallery Thumb', 'rsfv' ),
							'desc'    => __( 'Use your own image as the video\'s thumbnail in the product gallery. Available in RSFV PRO.', 'rsfv' ),
							'id'      => 'promo-default-woo-gallery-video-thumb',
							'default' => RSFV_PLUGIN_URL . 'assets/images/video_frame.png',
							'type'    => 'promo-media-image',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'rsfv_pro_change_default_gallery_thumb',
						),
					)
				);
			}

			$settings = apply_filters(
				'rsfv_' . $this->id . '_settings',
				$settings
			);
		}

		return apply_filters( 'rsfv_get_settings_' . $this->id, $settings );
	}

	/**
	 * Save settings.
	 */
	public function save() {
		global $current_section;

		$settings = $this->get_settings( $current_section );

		Admin_Settings::save_fields( $settings );
		if ( $current_section ) {
			do_action( 'rsfv_update_options_' . $this->id . '_' . $current_section );
		}
	}
}

return new Settings();
