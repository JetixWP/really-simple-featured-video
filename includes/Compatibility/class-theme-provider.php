<?php
/**
 * Theme compatibility handler.
 *
 * @package RSFV
 */

namespace RSFV\Compatibility;

use RSFV\Plugin;
use RSFV\Compatibility\Themes\Base_Compatibility;
use RSFV\Options;

/**
 * Class Theme_Provider
 *
 * @package RSFV
 */
class Theme_Provider {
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
		add_action( 'after_setup_theme', array( $this, 'load_theme_compat' ) );
	}

	/**
	 * Get a class instance.
	 *
	 * @return Object
	 */
	public static function get_instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Get theme engines.
	 *
	 * @return array
	 */
	public function get_theme_engines() {
		$engines = apply_filters(
			'rsfv_theme_compatibility_engines',
			array(
				'default'           => array(
					'title'       => __( 'Default', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/Fallback/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\Fallback\Compatibility',
				),

				// Core.
				'twentytwenty'      => array(
					'title'       => __( 'Twenty Twenty', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/Core/Twentytwenty/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\Core\Twentytwenty\Compatibility',
				),
				'twentytwentyone'   => array(
					'title'       => __( 'Twenty Twenty-One', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/Core/Twentytwenty_One/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\Core\Twentytwenty_One\Compatibility',
				),
				'twentytwentytwo'   => array(
					'title'       => __( 'Twenty Twenty-Two', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/Core/Twentytwenty_Two/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\Core\Twentytwenty_Two\Compatibility',
				),
				'twentytwentythree' => array(
					'title'       => __( 'Twenty Twenty-Three', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/Core/Twentytwenty_Three/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\Core\Twentytwenty_Three\Compatibility',
				),
				'twentytwentyfour'  => array(
					'title'       => __( 'Twenty Twenty-Four', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/Core/Twentytwenty_Four/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\Core\Twentytwenty_Four\Compatibility',
				),
				'twentytwentyfive'  => array(
					'title'       => __( 'Twenty Twenty-Five', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/Core/Twentytwenty_Five/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\Core\Twentytwenty_Five\Compatibility',
				),
				'storefront'        => array(
					'title'       => __( 'Storefront', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/Core/Storefront/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\Core\Storefront\Compatibility',
				),

				// Third-Party.
				'divi'              => array(
					'title'       => __( 'Divi (Free)', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/ThirdParty/Divi/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\ThirdParty\Divi\Compatibility',
				),
				'neve'              => array(
					'title'       => __( 'Neve', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/ThirdParty/Neve/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\ThirdParty\Neve\Compatibility',
				),
				'generatepress'     => array(
					'title'       => __( 'GeneratePress', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/ThirdParty/GeneratePress/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\ThirdParty\GeneratePress\Compatibility',
				),
				'astra'             => array(
					'title'       => __( 'Astra', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/ThirdParty/Astra/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\ThirdParty\Astra\Compatibility',
				),
				'go'                => array(
					'title'       => __( 'Go', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/ThirdParty/Go/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\ThirdParty\Go\Compatibility',
				),
				'kadence'           => array(
					'title'       => __( 'Kadence', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/ThirdParty/Kadence/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\ThirdParty\Kadence\Compatibility',
				),
				'hestia'            => array(
					'title'       => __( 'Hestia', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/ThirdParty/Hestia/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\ThirdParty\Hestia\Compatibility',
				),
				'flatsome'          => array(
					'title'       => __( 'Flatsome', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/ThirdParty/Flatsome/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\ThirdParty\Flatsome\Compatibility',
				),
				'dt-the7'           => array(
					'title'       => __( 'The7', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/ThirdParty/The7/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\ThirdParty\The7\Compatibility',
				),
				'savoy'             => array(
					'title'       => __( 'Savoy', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/ThirdParty/Savoy/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\ThirdParty\Savoy\Compatibility',
				),
				'ollie'             => array(
					'title'       => __( 'Ollie', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/ThirdParty/Ollie/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\ThirdParty\Ollie\Compatibility',
				),
				'electro'           => array(
					'title'       => __( 'Electro', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/ThirdParty/Electro/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\ThirdParty\Electro\Compatibility',
				),
				'woostify'          => array(
					'title'       => __( 'Woostify', 'rsfv' ),
					'file_source' => RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/ThirdParty/Woostify/class-compatibility.php',
					'class'       => 'RSFV\Compatibility\Themes\ThirdParty\Woostify\Compatibility',
				),
			)
		);

		// A third-party filter may return something other than an array.
		return is_array( $engines ) ? $engines : array();
	}

	/**
	 * Load theme compatibility.
	 *
	 * @return void
	 */
	public function load_theme_compat() {
		$theme      = wp_get_theme();
		$theme_slug = strtolower( $theme->get_stylesheet() );
		$options    = Options::get_instance();

		$compatibility_engine = $options->get( 'theme-compatibility-engine' );

		// For when there is an engine set.
		if ( 'disabled' === $compatibility_engine ) {
			// Exits early.
			$options->set( 'active-theme-engine', $compatibility_engine );
			$options->delete( 'automatic-theme-engine' );
			return;
		} elseif ( $compatibility_engine && 'auto' !== $compatibility_engine ) {
			$theme_slug = $compatibility_engine;
		}

		$theme_compat = null;

		$theme_engines = $this->get_theme_engines();

		// To make sure child themes don't escape parents.
		if ( str_contains( $theme_slug, '-child' ) ) {
			$theme_slug = str_replace( '-child', '', $theme_slug );
		}

		if ( ! in_array( $theme_slug, array_keys( $theme_engines ), true ) || ! $this->is_engine_loadable( $theme_engines[ $theme_slug ] ) ) {
			$theme_slug = 'default';
		}

		// The default engine can still be removed or broken by a third-party filter.
		if ( ! isset( $theme_engines[ $theme_slug ] ) || ! $this->is_engine_loadable( $theme_engines[ $theme_slug ] ) ) {
			$options->set( 'theme-engine-error', __( 'Failed at registration', 'rsfv' ) );
			$options->set( 'active-theme-engine', __( 'Unregistered', 'rsfv' ) );
			return;
		}

		$engine_class = $theme_engines[ $theme_slug ]['class'];

		if ( ! class_exists( $engine_class, false ) ) {
			require_once $theme_engines[ $theme_slug ]['file_source'];
		}

		if ( class_exists( $engine_class, false ) && is_callable( array( $engine_class, 'get_instance' ) ) ) {
			$theme_compat = $engine_class::get_instance();
		}

		if ( ! $theme_compat instanceof Base_Compatibility ) {
			$options->set( 'theme-engine-error', __( 'Failed at registration', 'rsfv' ) );
			$options->set( 'active-theme-engine', __( 'Unregistered', 'rsfv' ) );
			return;
		}

		// For when it defaults to auto.
		if ( ! $compatibility_engine || 'auto' === $compatibility_engine ) {
			$options->set( 'automatic-theme-engine', $theme_compat->get_id() );
		}

		// Stores the final engine active.
		$options->set( 'active-theme-engine', $theme_compat->get_id() );
	}

	/**
	 * Whether an engine entry has a class that is loaded or a file that can load it.
	 *
	 * @param mixed $engine_data Engine entry from the engines list.
	 *
	 * @return bool
	 */
	private function is_engine_loadable( $engine_data ) {
		if ( ! is_array( $engine_data ) || empty( $engine_data['class'] ) ) {
			return false;
		}

		if ( class_exists( $engine_data['class'], false ) ) {
			return true;
		}

		return ! empty( $engine_data['file_source'] ) && is_readable( $engine_data['file_source'] );
	}

	/**
	 * Get registered engines id and title.
	 *
	 * @return array
	 */
	public function get_available_engines() {
		$registered_engines = array();
		$theme_engines      = $this->get_theme_engines();

		foreach ( $theme_engines as $engine_id => $engine_data ) {
			$registered_engines[ $engine_id ] = $engine_data['title'] ?? $engine_id;
		}

		return $registered_engines;
	}

	/**
	 * Get selectable engines for user settings.
	 *
	 * @return array
	 */
	public function get_selectable_engine_options() {
		$selectable_engines = array(
			'disabled' => __( 'Disabled (Legacy)', 'rsfv' ),
			'auto'     => __( 'Auto (Do it for me)', 'rsfv' ),
		);

		$theme_engines = $this->get_theme_engines();

		foreach ( $theme_engines as $engine_id => $engine_data ) {
			$selectable_engines[ $engine_id ] = $engine_data['title'] ?? $engine_id;
		}

		if ( ! Plugin::get_instance()->has_pro_active() ) {

			// Pro theme Engines for promo.
			$pro_selectable_engines = $this->get_selectable_pro_engine_options_promo();

			// Include promo engines.
			foreach ( $pro_selectable_engines as $engine_id => $engine_label ) {
				if ( ! array_key_exists( $engine_id, $selectable_engines ) ) {
					$selectable_engines[ $engine_id ] = $engine_label;
				}
			}
		}

		return $selectable_engines;
	}

	/**
	 * Returns the list of theme engines available in PRO plugin.
	 *
	 * @return array
	 */
	public function get_selectable_pro_engine_options_promo() {
		return array(
			'oceanwp'  => __( 'OceanWP (PRO)', 'rsfv' ),
			'jupiterx' => __( 'Jupiter X (PRO)', 'rsfv' ),
			'flatsome' => __( 'Flatsome (PRO)', 'rsfv' ),
			'wellco'   => __( 'Wellco (PRO)', 'rsfv' ),
			'avanam'   => __( 'Avanam (PRO)', 'rsfv' ),
			'divi-pro' => __( 'Divi Builder (PRO)', 'rsfv' ),
			'avada'    => __( 'Avada (PRO)', 'rsfv' ),
			'konte'    => __( 'Konte (PRO)', 'rsfv' ),
			'lay'      => __( 'Lay (PRO)', 'rsfv' ),
			'uncode'   => __( 'Uncode (PRO)', 'rsfv' ),
			'bravada'  => __( 'Bravada (PRO)', 'rsfv' ),
			'lodestar' => __( 'Lodestar (PRO)', 'rsfv' ),
		);
	}
}
