<?php
/**
 * Global Settings
 *
 * @package RSFV
 */

namespace RSFV\Settings;

use RSFV\Embeds\Click_To_Load;
use RSFV\Embeds\Consent;
use RSFV\Pro_Gate;
use RSFV\Video_Schema;
use RSFV\Product_Video\Aspect_Ratio;

defined( 'ABSPATH' ) || exit;

/**
 * Global_Settings.
 */
class Global_Settings extends Settings_Page {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id    = 'global';
		$this->label = __( 'Global', 'rsfv' );

		parent::__construct();
	}

	/**
	 * Get settings array.
	 *
	 * @param string $current_section Current section ID.
	 *
	 * @return array
	 */
	public function get_settings( $current_section = '' ) {

		$settings = array(
			array(
				'title' => esc_html_x( 'Blogs & Archives', 'settings title', 'rsfv' ),
				'desc'  => '',
				'class' => 'rsfv-blog-archives-title',
				'type'  => 'content',
				'id'    => 'rsfv-blog-archives-title',
			),
			array(
				'type' => 'title',
				'id'   => 'rsfv_archives_visibilitiy',
			),
			array(
				'title'   => __( 'Show videos at Blog, Category and Tag archives', 'rsfv' ),
				'desc'    => __( 'When toggled on, it shows set videos at blog home and archives such as category, tag archives etc.', 'rsfv' ),
				'id'      => 'blog_archives_visibility',
				'default' => true,
				'type'    => 'checkbox',
			),
			array(
				'title'   => __( 'Show videos at Blog single posts', 'rsfv' ),
				'desc'    => __( 'When toggled on, it shows set videos at blog single posts.', 'rsfv' ),
				'id'      => 'blog_single_visibility',
				'default' => true,
				'type'    => 'checkbox',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'rsfv_archives_visibilitiy',
			),
		);

		if ( Pro_Gate::free_owns_presets() ) {
			$settings = array_merge(
				$settings,
				array(
					array(
						'title' => esc_html_x( 'Global Aspect Ratio', 'settings title', 'rsfv' ),
						'desc'  => __( 'Shape of all featured videos and product videos on your site.', 'rsfv' ),
						'class' => 'rsfv-aspect-ratios',
						'type'  => 'content',
						'id'    => 'rsfv-aspect-ratios',
					),
					array(
						'type' => 'title',
						'id'   => 'rsfv_aspect_ratio_title',
					),
					array(
						'title'   => __( 'Video Aspect Ratio', 'rsfv' ),
						'desc'    => null === Pro_Gate::pro_version()
							? __( 'Default keeps the 16:9 box RSFV has always used. Natural lets self-hosted videos keep their own shape; embedded videos and Shop cards stay 16:9. A custom ratio, such as 21/9, is available in RSFV PRO.', 'rsfv' )
							: __( 'Default keeps the 16:9 box RSFV has always used. Natural lets self-hosted videos keep their own shape; embedded videos and Shop cards stay 16:9.', 'rsfv' ),
						'id'      => Aspect_Ratio::OPTION,
						'default' => Aspect_Ratio::default_value(),
						'type'    => 'select',
						'options' => Aspect_Ratio::select_options(),
					),
					array(
						'type' => 'sectionend',
						'id'   => 'rsfv_aspect_ratio_title',
					),
				)
			);
		}

		$consent_desc  = __( 'With a consent plugin that supports the WP Consent API, embedded videos wait for marketing consent, and visitors can load one video with a Load video button. Self-hosted videos are not affected.', 'rsfv' );
		$consent_desc .= ' ' . ( Consent::api_present()
			? __( 'The WP Consent API is active on this site.', 'rsfv' )
			: __( 'The WP Consent API is not active on this site, so this does nothing yet.', 'rsfv' ) );

		$schema_desc  = __( 'Adds VideoObject structured data for the featured video on single posts, pages and products. Google decides whether to show a video result.', 'rsfv' );
		$schema_other = Video_Schema::other_schema_plugin();

		if ( '' !== $schema_other ) {
			/* translators: %s: SEO plugin name, e.g. Yoast Video SEO. */
			$schema_desc .= ' ' . sprintf( __( '%s already adds video schema, so RSFV leaves it to that plugin.', 'rsfv' ), $schema_other );
		}

		$settings = array_merge(
			$settings,
			array(
				array(
					'title' => esc_html_x( 'Embeds, privacy and search', 'settings title', 'rsfv' ),
					'desc'  => '',
					'class' => 'rsfv-embeds-title',
					'type'  => 'content',
					'id'    => 'rsfv-embeds-title',
				),
				array(
					'type' => 'title',
					'id'   => 'rsfv_embeds',
				),
				array(
					'title'   => __( 'Click to load embedded videos', 'rsfv' ),
					'desc'    => __( 'Show a poster and a play button, and load the YouTube, Vimeo or other player only when someone clicks. Pages load faster and keep their layout. Videos set to autoplay or autoplay on hover load as before.', 'rsfv' ),
					'id'      => Click_To_Load::OPTION,
					'default' => Click_To_Load::default_value(),
					'type'    => 'checkbox',
				),
				array(
					'title'   => __( 'Wait for cookie consent', 'rsfv' ),
					'desc'    => $consent_desc,
					'id'      => Consent::OPTION,
					'default' => Consent::default_value(),
					'type'    => 'checkbox',
				),
				array(
					'title'   => __( 'Video schema for search engines', 'rsfv' ),
					'desc'    => $schema_desc,
					'id'      => Video_Schema::OPTION,
					'default' => true,
					'type'    => 'checkbox',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'rsfv_embeds',
				),
			)
		);

		$settings = apply_filters(
			'rsfv_global_settings',
			$settings
		);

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

return new Global_Settings();
