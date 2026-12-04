<?php
/**
 * Plugin Name: Featured Video & Product Video for WooCommerce, Posts & Pages (RSFV)
 * Plugin URI:  https://jetixwp.com/plugins/really-simple-featured-video
 * Description: Adds featured videos to WordPress posts, pages & WooCommerce products, shows them with a block or shortcode, and auto generates them from templates with Video Studio.
 * Version:     2.1.0
 * Author:      JetixWP Plugins
 * Author URI:  https://jetixwp.com
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: rsfv
 * Domain Path: /languages/
 * Requires at least: 6.3
 * Requires PHP: 8.0
 * WC tested up to: 11.3
 *
 * @package RSFV
 */

defined( 'ABSPATH' ) || exit;

define( 'RSFV_VERSION', '2.1.0' );
define( 'RSFV_PLUGIN_FILE', __FILE__ );
define( 'RSFV_PLUGIN_URL', plugin_dir_url( RSFV_PLUGIN_FILE ) );
define( 'RSFV_PLUGIN_DIR', plugin_dir_path( RSFV_PLUGIN_FILE ) );
define( 'RSFV_PLUGIN_BASE', plugin_basename( RSFV_PLUGIN_FILE ) );
define( 'RSFV_PLUGIN_PRO_URL', 'https://jetixwp.com/plugins/really-simple-featured-video' );
define( 'RSFV_PLUGIN_DEFAULT_PRIORITY', 10 );

// Third party dependencies.
$vendor_file = __DIR__ . '/vendor/autoload.php';

if ( is_readable( $vendor_file ) ) {
	require_once $vendor_file;
}

if ( ! function_exists( 'rsfv_fs' ) ) {
	/**
	 * Create a helper function for easy SDK access.
	 */
	function rsfv_fs() {
		global $rsfv_fs;

		if ( ! function_exists( 'fs_dynamic_init' ) && file_exists( __DIR__ . '/vendor/freemius/wordpress-sdk/start.php' ) ) {
			require_once __DIR__ . '/vendor/freemius/wordpress-sdk/start.php';
		}

		if ( ! isset( $rsfv_fs ) && function_exists( 'fs_dynamic_init' ) ) {
			$rsfv_fs = fs_dynamic_init(
				array(
					'id'             => '7560',
					'slug'           => 'really-simple-featured-video',
					'type'           => 'plugin',
					'public_key'     => 'pk_6d1ecdde5701fc2158193cf7eab45',
					'is_premium'     => false,
					'has_addons'     => true,
					'has_paid_plans' => false,
					'menu'           => array(
						'slug'       => 'rsfv-settings',
						'first-path' => 'admin.php?page=rsfv-settings',
						'support'    => false,
						'contact'    => false,
						'account'    => false,
						'parent'     => array(
							'slug' => 'jetixwp',
						),
					),
				)
			);
		}

		return $rsfv_fs;
	}

	// Init Freemius.
	rsfv_fs();
	// Signal that SDK was initiated.
	do_action( 'rsfv_fs_loaded' );
}

/**
 * Create analytics tables on activation. Updates run from the DB routine instead.
 */
register_activation_hook(
	RSFV_PLUGIN_FILE,
	static function () {
		require_once RSFV_PLUGIN_DIR . 'includes/Analytics/class-install.php';
		\RSFV\Analytics\Install::activate();

		// Before the updater writes rsfv_db_version, so a fresh site can still be told apart.
		require_once RSFV_PLUGIN_DIR . 'includes/class-install-state.php';
		\RSFV\Install_State::on_activate();
	}
);

/**
 * Stop the analytics cleanup cron. Stored counts stay until uninstall.
 */
register_deactivation_hook(
	RSFV_PLUGIN_FILE,
	static function () {
		require_once RSFV_PLUGIN_DIR . 'includes/Analytics/class-install.php';
		\RSFV\Analytics\Install::deactivate();
	}
);

/**
 * RSFV does not read or write orders, carts or checkouts, so it works with
 * WooCommerce order storage (HPOS) and the Cart and Checkout blocks.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', RSFV_PLUGIN_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', RSFV_PLUGIN_FILE, true );
		}
	}
);

/**
 * Fire up plugin instance.
 */
add_action(
	'plugins_loaded',
	static function () {
		require_once RSFV_PLUGIN_DIR . 'includes/class-plugin.php';

		// Main instance.
		\RSFV\Plugin::get_instance();
	}
);
