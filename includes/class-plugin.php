<?php
/**
 * Main plugin class.
 *
 * @package RSFV
 */

namespace RSFV;

use RSFV\Settings\Register;
use RSFV\Tools\Register as Tools;
use RSFV\Compatibility\Plugin_Provider;
use RSFV\Compatibility\Theme_Provider;
use RSFV\Featuresets\Register_Featuresets as Featuresets;

/**
 * Class RSFV_featured_video
 */
final class Plugin {
	/**
	 * Class instance.
	 *
	 * @var $instance
	 */
	protected static $instance;

	/**
	 * Self Updater.
	 *
	 * @var $plugin_updater
	 */
	public $self_updater;

	/**
	 * Register instance.
	 *
	 * @var $registration_provider
	 */
	public $registration_provider;

	/**
	 * Bulk Actions instance.
	 *
	 * @var $tools_provider
	 */
	public $tools_provider;

	/**
	 * Metabox instance.
	 *
	 * @var $metabox_provider
	 */
	public $metabox_provider;

	/**
	 * Shortcode instance.
	 *
	 * @var $shortcode_provider
	 */
	public $shortcode_provider;

	/**
	 * Featuresets instance.
	 *
	 * @var $featuresets_provider
	 */
	public $featuresets_provider;

	/**
	 * Frontend instance.
	 *
	 * @var FrontEnd $frontend_provider
	 */
	public $frontend_provider;

	/**
	 * Plugin Compat Provide
	 *
	 * @var $plugin_provider
	 */
	public $plugin_provider;

	/**
	 * Theme Compat Provide
	 *
	 * @var Theme_Provider $theme_provider
	 */
	public $theme_provider;

	/**
	 * Video Studio provider.
	 *
	 * @var \RSFV\Studio\Studio $studio_provider
	 */
	public $studio_provider;

	/**
	 * Plugin constructor.
	 */
	public function __construct() {
		$this->define_constants();
		$this->includes();
		$this->register();
	}

	/**
	 * Get a class instance.
	 *
	 * @return Plugin
	 */
	public static function get_instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
			/**
			 * RSFV loaded.
			 *
			 * Fires when RSFV is fully loaded and instantiated.
			 *
			 * @since 0.6.0
			 */
			do_action( 'rsfv_loaded' );
		}

		return self::$instance;
	}

	/**
	 * Defines constants.
	 *
	 * @retun void
	 */
	public function define_constants() {
		define( 'RSFV_SOURCE_META_KEY', 'rsfv_source' );
		define( 'RSFV_META_KEY', 'rsfv_featured_video' );
		define( 'RSFV_EMBED_META_KEY', 'rsfv_featured_embed_video' );
		define( 'RSFV_POSTER_META_KEY', 'rsfv_featured_poster' );
	}

	/**
	 * Registers plugin classes & translation.
	 *
	 * @return void
	 */
	public function register() {
		// Load translation.
		add_action( 'init', array( $this, 'load_plugin_textdomain' ) );

		// Load classes.
		// Let's call these providers.
		\RSFV\Analytics\Load::get_instance();

		$this->registration_provider = Register::get_instance();
		$this->tools_provider        = Tools::get_instance();
		$this->metabox_provider      = Metabox::get_instance();
		$this->featuresets_provider  = Featuresets::get_instance();
		$this->shortcode_provider    = Shortcode::get_instance();
		$this->frontend_provider     = FrontEnd::get_instance();
		$this->studio_provider       = \RSFV\Studio\Studio::get_instance();

		// Blocks.
		\RSFV\Blocks\REST_API::get_instance();
		\RSFV\Blocks\Featured_Video::get_instance();

		// Load compatibility.
		$this->plugin_provider = Plugin_Provider::get_instance();
		$this->theme_provider  = Theme_Provider::get_instance();

		// Product video. Free or an older RSFV PRO prints the aspect presets, never both (see Pro_Gate).
		\RSFV\Product_Video\Aspect_Ratio::get_instance();
		Diagnostics::get_instance();
		\RSFV\Embeds\Load::init();
		Video_Schema::get_instance();

		// Abilities for AI agents and MCP clients; adds nothing before WordPress 6.9.
		Abilities::get_instance();

		// Video details for search; the AI button shows only with a connected provider (WordPress 7.0+).
		Video_Details::get_instance();

		if ( class_exists( 'WooCommerce' ) ) {
			\RSFV\Product_Video\Variation_Images::get_instance();
		}

		// Updates.
		$this->self_updater = new Updater();

		add_action( 'admin_init', array( $this->self_updater, 'init' ) );

		// Register action links.
		add_filter( 'network_admin_plugin_action_links_really-simple-featured-video/really-simple-featured-video.php', array( $this, 'filter_plugin_action_links' ) );
		add_filter( 'plugin_action_links_really-simple-featured-video/really-simple-featured-video.php', array( $this, 'filter_plugin_action_links' ) );

		add_filter( 'admin_footer_text', array( $this, 'admin_footer_text' ) );
	}

	/**
	 *
	 * Load translation domain & files.
	 *
	 * @return void
	 */
	public function load_plugin_textdomain() {
		load_plugin_textdomain( 'rsfv', false, dirname( RSFV_PLUGIN_BASE ) . '/languages/' );
	}

	/**
	 * Include plugin files.
	 *
	 * @return void
	 */
	public function includes() {
		// Core.
		require_once RSFV_PLUGIN_DIR . 'includes/class-options.php';
		require_once RSFV_PLUGIN_DIR . 'includes/class-pro-gate.php';
		require_once RSFV_PLUGIN_DIR . 'includes/class-install-state.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Settings/class-register.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Tools/class-register.php';
		require_once RSFV_PLUGIN_DIR . 'includes/class-metabox.php';
		require_once RSFV_PLUGIN_DIR . 'includes/class-upgrade-card.php';

		// Core overrides.
		require_once RSFV_PLUGIN_DIR . 'includes/class-filterable-scripts.php';

		// Frontend loaders.
		require_once RSFV_PLUGIN_DIR . 'includes/Featuresets/class-register-featuresets.php';
		require_once RSFV_PLUGIN_DIR . 'includes/class-renderer.php';
		require_once RSFV_PLUGIN_DIR . 'includes/class-shortcode.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Blocks/class-rest-api.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Blocks/class-featured-video.php';
		require_once RSFV_PLUGIN_DIR . 'includes/class-frontend.php';

		// Product video: aspect presets and variation images.
		require_once RSFV_PLUGIN_DIR . 'includes/Product_Video/class-aspect-ratio.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Product_Video/class-variation-images.php';
		require_once RSFV_PLUGIN_DIR . 'includes/class-diagnostics.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Embeds/class-meta-cache.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Embeds/class-consent.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Embeds/class-click-to-load.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Embeds/class-embeds-card.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Embeds/class-load.php';
		require_once RSFV_PLUGIN_DIR . 'includes/class-video-schema.php';

		// Abilities API (WordPress 6.9+): AI agents and MCP clients.
		require_once RSFV_PLUGIN_DIR . 'includes/class-abilities.php';

		// Video details for search and "Write video details" (2.1.0).
		require_once RSFV_PLUGIN_DIR . 'includes/class-video-details.php';

		// Plugin compatibility.
		require_once RSFV_PLUGIN_DIR . 'includes/Compatibility/Plugins/class-base-compatibility.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Compatibility/class-plugin-provider.php';

		// Theme compatibility.
		require_once RSFV_PLUGIN_DIR . 'includes/Compatibility/Themes/class-base-compatibility.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Compatibility/class-theme-provider.php';

		// Analytics. Loaded before the updater so 0.90.0 can create its tables.
		require_once RSFV_PLUGIN_DIR . 'includes/Analytics/class-install.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Analytics/class-registry.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Analytics/class-stats.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Analytics/class-sync.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Analytics/class-stamp.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Analytics/class-rest-api.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Analytics/class-tracker.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Analytics/class-load.php';

		// Video Studio.
		require_once RSFV_PLUGIN_DIR . 'includes/Studio/class-registry.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Studio/class-post-fields.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Studio/class-composition.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Studio/class-rest-api.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Studio/class-admin-page.php';
		require_once RSFV_PLUGIN_DIR . 'includes/Studio/class-studio.php';

		// Database upgraders.
		require_once RSFV_PLUGIN_DIR . 'includes/class-updater.php';
	}

	/**
	 * Add settings link at plugins page action links.
	 *
	 * @param array $actions Action links.
	 *
	 * @return array
	 */
	public function filter_plugin_action_links( array $actions ) {
		$settings_url = admin_url( 'admin.php?page=rsfv-settings' );

		$manage_videos_url = admin_url( 'admin.php?page=rsfv-tools#manage' );

		return array_merge(
			array(
				'manage_videos' => "<a href='{$manage_videos_url}'>" . esc_html__( 'Manage Featured Videos', 'rsfv' ) . '</a>',
				'settings'      => "<a href='{$settings_url}'>" . esc_html__( 'Settings', 'rsfv' ) . '</a>',
			),
			$actions
		);
	}

	/**
	 * Checks if pro addon is active.
	 *
	 * @return bool
	 */
	public function has_pro_active() {
		return defined( 'RSFV_PRO_VERSION' );
	}

	/**
	 * Modifies admin footer text.
	 *
	 * @param string $html Existing html markup.
	 * @return mixed
	 */
	public function admin_footer_text( $html ) {
		// Exit early if the function doesn't load for some reason.
		if ( ! function_exists( 'get_current_screen' ) ) {
			return $html;
		}

		$screen     = get_current_screen();
		$page_slugs = array(
			'jetixwp_page_rsfv-settings',
		);

		if ( in_array( $screen->id, $page_slugs, true ) ) {
			// Modified html goes here.
			return sprintf(
			/* translators: %1$s is a link to RSFV's plugin page, %2$s is a link to JetixWP's website, and %3$s is the existing html,. */
				__( '%1$s is developed and maintained by %2$s. %3$s', 'rsfv' ),
				'<a href="https://jetixwp.com/plugins/really-simple-featured-video">Really Simple Featured Video</a>',
				'<a href="https://jetixwp.com/" target="_blank">JetixWP Plugins</a>',
				$html
			);
		} else {
			return $html;
		}
	}
}
