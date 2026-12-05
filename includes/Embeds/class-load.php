<?php
/**
 * Wires up click-to-load, consent mode and the video facts cache.
 *
 * @package RSFV
 */

namespace RSFV\Embeds;

defined( 'ABSPATH' ) || exit;

/**
 * Loader.
 */
class Load {
	/**
	 * Start.
	 *
	 * @return void
	 */
	public static function init() {
		Meta_Cache::get_instance();
		Consent::register();
		Embeds_Card::init();
		add_filter( 'rsfv_allowed_html', array( __CLASS__, 'allowed_html' ) );
	}

	/**
	 * Tags and attributes the box needs, for places that run video markup through wp_kses.
	 *
	 * @param array $allowed Allowed HTML.
	 * @return array
	 */
	public static function allowed_html( $allowed ) {
		$allowed['div'] = array_merge(
			$allowed['div'] ?? array(),
			array(
				'data-rsfv-after'  => array(),
				'data-rsfv-loaded' => array(),
				'aria-busy'        => array(),
			)
		);

		$allowed['iframe'] = array_merge(
			$allowed['iframe'] ?? array(),
			array(
				'title'              => array(),
				'data-rsfv-play-src' => array(),
			)
		);

		$allowed['img'] = array_merge(
			$allowed['img'] ?? array(),
			array(
				'decoding'      => array(),
				'fetchpriority' => array(),
			)
		);

		$allowed['p'] = array_merge( $allowed['p'] ?? array(), array( 'id' => array() ) );

		$allowed['template'] = array( 'class' => array() );
		$allowed['style']    = array( 'id' => array() );
		$allowed['button']   = array(
			'type'             => array(),
			'class'            => array(),
			'aria-label'       => array(),
			'aria-describedby' => array(),
			'disabled'         => array(),
			'data-loading'     => array(),
		);
		$allowed['svg']      = array(
			'viewbox'     => array(),
			'aria-hidden' => array(),
			'focusable'   => array(),
		);
		$allowed['path']     = array(
			'd'    => array(),
			'fill' => array(),
		);

		return $allowed;
	}
}
