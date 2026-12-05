<?php
/**
 * Consent mode with the WP Consent API.
 *
 * @package RSFV
 */

namespace RSFV\Embeds;

defined( 'ABSPATH' ) || exit;

use RSFV\Install_State;
use RSFV\Options;

/**
 * When the WP Consent API is active, third-party embeds wait for the "marketing" category.
 *
 * The check runs in the browser, so full-page caches serve the same page to everyone.
 * Self-hosted videos are never affected.
 */
class Consent {
	/**
	 * Option key (in rsfv_options).
	 */
	const OPTION = 'consent_mode';

	/**
	 * Whether the WP Consent API is present.
	 *
	 * @return bool
	 */
	public static function api_present() {
		return function_exists( 'wp_has_consent' );
	}

	/**
	 * Whether the setting is on. New installs (2.1.0+) start with it on, existing installs off,
	 * so an update never changes how embeds load on a live site.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		$options = Options::get_instance();

		return $options->has( self::OPTION ) ? (bool) $options->get( self::OPTION ) : self::default_value();
	}

	/**
	 * Default for the setting.
	 *
	 * @return bool
	 */
	public static function default_value() {
		return Install_State::is_new_install_since( '2.1.0' );
	}

	/**
	 * Whether embeds wait for consent on this site.
	 *
	 * @return bool
	 */
	public static function is_active() {
		/**
		 * Filters whether embeds wait for consent.
		 *
		 * @since 2.1.0
		 *
		 * @param bool $active True when the WP Consent API is present and the setting is on.
		 */
		return (bool) apply_filters( 'rsfv_consent_mode', self::api_present() && self::is_enabled() );
	}

	/**
	 * Tell the WP Consent API that RSFV waits for consent.
	 *
	 * @return void
	 */
	public static function register() {
		add_filter( 'wp_consent_api_registered_' . RSFV_PLUGIN_BASE, '__return_true' );
	}
}
