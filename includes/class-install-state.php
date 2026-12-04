<?php
/**
 * New install or existing install.
 *
 * @package RSFV
 */

namespace RSFV;

defined( 'ABSPATH' ) || exit;

/**
 * Records the version RSFV was first installed with, only on a site that never had RSFV.
 *
 * New defaults (click-to-load embeds, Natural aspect ratio) apply only to such sites.
 * An existing site keeps how its videos look until the merchant changes a setting.
 */
class Install_State {
	/**
	 * Option that holds the first installed version. Missing on existing installs.
	 */
	const OPTION = 'rsfv_install_version';

	/**
	 * Store the install version when nothing shows RSFV was here before.
	 *
	 * Runs on activation, before the updater writes rsfv_db_version.
	 *
	 * @return void
	 */
	public static function on_activate() {
		if ( false !== get_option( self::OPTION, false ) || ! self::is_fresh_site() ) {
			return;
		}

		add_option( self::OPTION, RSFV_VERSION, '', false );
	}

	/**
	 * Whether the site has no trace of an earlier RSFV.
	 *
	 * @return bool
	 */
	public static function is_fresh_site() {
		global $wpdb;

		if ( false !== get_option( 'rsfv_options', false ) || false !== get_option( 'rsfv_db_version', false ) ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One indexed lookup on activation.
		$has_video = $wpdb->get_var( "SELECT 1 FROM {$wpdb->postmeta} WHERE meta_key IN ('rsfv_featured_video', 'rsfv_featured_embed_video') LIMIT 1" );

		return null === $has_video;
	}

	/**
	 * Version RSFV was first installed with, or '' on an existing install.
	 *
	 * @return string
	 */
	public static function install_version() {
		return (string) get_option( self::OPTION, '' );
	}

	/**
	 * Whether this site was installed fresh on the given version or later.
	 *
	 * @param string $version Version, e.g. 2.1.0.
	 * @return bool
	 */
	public static function is_new_install_since( $version ) {
		$installed = self::install_version();

		return '' !== $installed && version_compare( $installed, $version, '>=' );
	}
}
