<?php
/**
 * Decides whether free or an older RSFV PRO prints the aspect ratio presets.
 *
 * @package RSFV
 */

namespace RSFV;

defined( 'ABSPATH' ) || exit;

/**
 * Free ↔ PRO hand-over.
 *
 * Free 2.0 took over the aspect ratio presets from PRO. PRO 1.42.0 and later step
 * aside for them when free is 2.0.0 or later. Older PRO versions still print them,
 * so free steps aside for those. Both sides read the same option key, so nothing is
 * migrated in either direction.
 *
 * Video position isn't part of the hand-over: it stays in RSFV PRO, and free never
 * reorders the product gallery.
 */
class Pro_Gate {
	/**
	 * First PRO version that leaves the aspect presets to free.
	 */
	const PRO_HANDS_OVER = '1.42.0';

	/**
	 * Active PRO version, or null when PRO isn't active.
	 *
	 * PRO defines RSFV_PRO_VERSION when its main file loads, before free boots on plugins_loaded.
	 *
	 * @return string|null
	 */
	public static function pro_version() {
		return defined( 'RSFV_PRO_VERSION' ) ? (string) RSFV_PRO_VERSION : null;
	}

	/**
	 * Whether an older PRO still prints the aspect preset CSS itself.
	 *
	 * @param string|null $pro_version PRO version, defaults to the active one.
	 * @return bool
	 */
	public static function legacy_pro_owns_presets( $pro_version = null ) {
		$version = null === $pro_version ? self::pro_version() : $pro_version;

		return null !== $version && '' !== $version && version_compare( $version, self::PRO_HANDS_OVER, '<' );
	}

	/**
	 * Whether free prints the aspect presets.
	 *
	 * @return bool
	 */
	public static function free_owns_presets() {
		/**
		 * Filters whether free prints the aspect presets.
		 *
		 * @since 2.0.0
		 *
		 * @param bool        $owns        True unless an older PRO still does it.
		 * @param string|null $pro_version Active PRO version, or null.
		 */
		return (bool) apply_filters( 'rsfv_free_owns_presets', ! self::legacy_pro_owns_presets(), self::pro_version() );
	}
}
