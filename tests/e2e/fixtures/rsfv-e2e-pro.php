<?php
/**
 * Plugin Name: RSFV e2e PRO stand-in
 * Description: Test only. Declares the class RSFV PRO's main file declares, so the free plugin sees "PRO is active" without PRO's code (PRO never goes in this repo or its CI). Copied into mu-plugins by the e2e spec and removed after it.
 *
 * @package RSFV
 */

namespace RSFV_Pro;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( __NAMESPACE__ . '\Plugin', false ) ) {
	/**
	 * Empty stand-in for RSFV PRO's main class.
	 */
	final class Plugin {}
}
