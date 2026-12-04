<?php
/**
 * Aspect ratio presets for featured videos and product videos.
 *
 * @package RSFV
 */

namespace RSFV\Product_Video;

defined( 'ABSPATH' ) || exit;

use RSFV\Options;
use RSFV\Pro_Gate;

/**
 * Sitewide aspect ratio, option `global-aspect-ratio` (shared with RSFV PRO).
 *
 * Free sites default to "natural": no aspect CSS, so nothing changes shape until
 * the merchant picks a ratio. With RSFV PRO 1.42+ active, an unset option means
 * 16:9, as PRO printed before. "custom" is PRO's: free prints nothing for it.
 */
class Aspect_Ratio {
	/**
	 * Option key, shared with RSFV PRO.
	 */
	const OPTION = 'global-aspect-ratio';

	/**
	 * Class instance.
	 *
	 * @var Aspect_Ratio|null
	 */
	protected static $instance;

	/**
	 * Get an instance of class.
	 *
	 * @return Aspect_Ratio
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
		if ( ! Pro_Gate::free_owns_layout() ) {
			return;
		}

		add_filter( 'rsfv_generated_dynamic_css', array( $this, 'add_site_css' ) );
		add_filter( 'rsfv_woo_generated_dynamic_css', array( $this, 'add_woo_css' ) );
	}

	/**
	 * Presets: option value => CSS ratio.
	 *
	 * @return array
	 */
	public static function presets() {
		return array(
			'sixteen-nine' => '16/9',
			'nine-sixteen' => '9/16',
			'one-one'      => '1/1',
			'four-three'   => '4/3',
			'three-two'    => '3/2',
		);
	}

	/**
	 * Select options for the Global tab.
	 *
	 * @return array
	 */
	public static function select_options() {
		return array(
			'natural'      => __( 'Natural (theme default)', 'rsfv' ),
			'sixteen-nine' => __( '16:9 widescreen', 'rsfv' ),
			'nine-sixteen' => __( '9:16 vertical (Shorts, Reels)', 'rsfv' ),
			'one-one'      => __( '1:1 square', 'rsfv' ),
			'four-three'   => '4:3',
			'three-two'    => '3:2',
		);
	}

	/**
	 * Default value of the select: natural without PRO, 16:9 with PRO (as before).
	 *
	 * @return string
	 */
	public static function default_value() {
		return null === Pro_Gate::pro_version() ? 'natural' : 'sixteen-nine';
	}

	/**
	 * Preset that applies now, or '' for none (natural, custom, unknown).
	 *
	 * @return string Preset key.
	 */
	public static function active_preset() {
		$options = Options::get_instance();
		$value   = $options->has( self::OPTION ) ? (string) $options->get( self::OPTION ) : self::default_value();

		return array_key_exists( $value, self::presets() ) ? $value : '';
	}

	/**
	 * Sitewide CSS, the same bytes RSFV PRO 1.41 printed.
	 *
	 * @param string $css CSS so far.
	 * @return string
	 */
	public function add_site_css( $css ) {
		$preset = self::active_preset();

		return $preset ? $css . self::site_css( self::presets()[ $preset ] ) : $css;
	}

	/**
	 * WooCommerce CSS, the same bytes RSFV PRO 1.41 printed.
	 *
	 * @param string $css CSS so far.
	 * @return string
	 */
	public function add_woo_css( $css ) {
		$preset = self::active_preset();

		return $preset ? $css . self::woo_css( self::presets()[ $preset ], 'sixteen-nine' === $preset ) : $css;
	}

	/**
	 * Sitewide rule.
	 *
	 * @param string $ratio CSS ratio, e.g. 16/9.
	 * @return string
	 */
	public static function site_css( $ratio ) {
		$pad = str_repeat( ' ', 24 );

		return ".rsfv-has-video video.rsfv-video,\n{$pad}.rsfv-has-video iframe.rsfv-video \n{$pad}{width: 100% !important; height: auto; aspect-ratio: {$ratio};}";
	}

	/**
	 * WooCommerce rule.
	 *
	 * @param string $ratio    CSS ratio, e.g. 16/9.
	 * @param bool   $is_16_9  PRO's 16:9 rule had one space less on its second line; kept so pages stay byte-identical.
	 * @return string
	 */
	public static function woo_css( $ratio, $is_16_9 = false ) {
		$pad  = str_repeat( ' ', 24 );
		$pad2 = $is_16_9 ? str_repeat( ' ', 23 ) : $pad;

		return ".woocommerce .rsfv-has-video video.rsfv-video,\n{$pad2}.woocommerce .rsfv-has-video iframe.rsfv-video \n{$pad}{width: 100% !important; height: auto; aspect-ratio: {$ratio} !important;}";
	}
}
