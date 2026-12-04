<?php
/**
 * Render diagnostics in the admin bar, for users who can edit the post.
 *
 * @package RSFV
 */

namespace RSFV;

defined( 'ABSPATH' ) || exit;

use RSFV\Product_Video\Position;
use function RSFV\Settings\get_post_types;

/**
 * Tells editors, on the front end, when a post's featured video isn't on the page.
 *
 * Three cases, one admin-bar item:
 * - post type off: the post has a video, but its post type is off in Settings (server-side, shown at once);
 * - position not applied: the theme engine always shows the product video first (server-side);
 * - not shown: the page finished loading without the video (checked in the browser, hidden until then).
 *
 * Nothing is stored and nothing is sent anywhere. Visitors get no markup and no script.
 */
class Diagnostics {
	/**
	 * Admin-bar node ID.
	 */
	const NODE = 'rsfv-diagnostics';

	/**
	 * Script and style handle.
	 */
	const HANDLE = 'rsfv-diagnostics';

	/**
	 * Support forum URL.
	 */
	const FORUM_URL = 'https://wordpress.org/support/plugin/really-simple-featured-video/';

	/**
	 * Class instance.
	 *
	 * @var Diagnostics|null
	 */
	protected static $instance;

	/**
	 * Case for this request, resolved once.
	 *
	 * @var array|null|false False when not resolved yet.
	 */
	protected $case = false;

	/**
	 * Get an instance of class.
	 *
	 * @return Diagnostics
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
		add_action( 'admin_bar_menu', array( $this, 'add_node' ), 100 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 20 );
	}

	/**
	 * Forget the resolved case (tests).
	 *
	 * @return void
	 */
	public function reset() {
		$this->case = false;
	}

	/**
	 * Whether a post has a featured video saved, whatever its post type settings.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function has_video_meta( $post_id ) {
		$source = get_post_meta( $post_id, RSFV_SOURCE_META_KEY, true );
		$source = $source ? $source : 'self';

		if ( 'self' === $source ) {
			return absint( get_post_meta( $post_id, RSFV_META_KEY, true ) ) > 0;
		}

		return '' !== trim( (string) get_post_meta( $post_id, RSFV_EMBED_META_KEY, true ) );
	}

	/**
	 * The case to report on this page, or null.
	 *
	 * @return array|null { type: post_type_off|position|not_shown, post: WP_Post }
	 */
	public function get_case() {
		if ( false === $this->case ) {
			$this->case = $this->resolve_case();
		}

		return $this->case;
	}

	/**
	 * Work out the case for the current request.
	 *
	 * @return array|null
	 */
	protected function resolve_case() {
		if ( is_admin() || ! is_singular() || is_customize_preview() || ! is_admin_bar_showing() ) {
			return null;
		}

		$post = get_queried_object();

		if ( ! $post instanceof \WP_Post || ! current_user_can( 'edit_post', $post->ID ) ) {
			return null;
		}

		/**
		 * Filters whether RSFV checks this page for a missing featured video.
		 *
		 * @since 2.0.0
		 *
		 * @param bool     $enabled True by default.
		 * @param \WP_Post $post    Post being viewed.
		 */
		if ( ! apply_filters( 'rsfv_render_diagnostics', true, $post ) ) {
			return null;
		}

		if ( post_password_required( $post ) || ! self::has_video_meta( $post->ID ) ) {
			return null;
		}

		if ( ! in_array( $post->post_type, get_post_types(), true ) ) {
			return array(
				'type' => 'post_type_off',
				'post' => $post,
			);
		}

		$options = Options::get_instance();

		if ( 'product' === $post->post_type ) {
			if ( class_exists( Position::class ) && Pro_Gate::free_owns_layout() && '' !== Position::engine_without_position() ) {
				$order = $options->has( Position::OPTION ) ? (string) $options->get( Position::OPTION ) : 'first';

				if ( 'first' !== $order ) {
					return array(
						'type' => 'position',
						'post' => $post,
					);
				}
			}
		} elseif ( is_single() && $options->has( 'blog_single_visibility' ) && ! $options->get( 'blog_single_visibility' ) ) {
			// The merchant turned off videos on single posts; that's a choice, not a fault.
			return null;
		}

		return array(
			'type' => 'not_shown',
			'post' => $post,
		);
	}

	/**
	 * Theme engine label for the meta row.
	 *
	 * @return string
	 */
	public static function engine_label() {
		$active = (string) Options::get_instance()->get( 'active-theme-engine', '' );

		if ( '' === $active || 'default' === $active ) {
			return __( 'Default (no engine for your theme)', 'rsfv' );
		}

		$plugin  = Plugin::get_instance();
		$engines = isset( $plugin->theme_provider ) && is_object( $plugin->theme_provider ) ? $plugin->theme_provider->get_selectable_engine_options() : array();

		return isset( $engines[ $active ] ) ? (string) $engines[ $active ] : $active;
	}

	/**
	 * Settings URL.
	 *
	 * @param string $tab Tab ID.
	 * @return string
	 */
	protected static function settings_url( $tab = '' ) {
		return admin_url( 'admin.php?page=rsfv-settings' . ( $tab ? '&tab=' . $tab : '' ) );
	}

	/**
	 * Add the admin-bar item.
	 *
	 * @param \WP_Admin_Bar $wp_admin_bar Admin bar.
	 * @return void
	 */
	public function add_node( $wp_admin_bar ) {
		$case = $this->get_case();

		if ( ! $case ) {
			return;
		}

		$post   = $case['post'];
		$type   = get_post_type_object( $post->post_type );
		$plural = $type ? $type->labels->name : $post->post_type;
		$single = $type ? $type->labels->singular_name : $post->post_type;
		$icon   = '<span class="ab-icon" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Warning:', 'rsfv' ) . ' </span>';
		$meta   = sprintf(
			/* translators: 1: theme name, 2: compatibility engine name, e.g. Astra. */
			__( 'Theme: %1$s · Engine: %2$s', 'rsfv' ),
			wp_get_theme()->get( 'Name' ),
			self::engine_label()
		);

		if ( 'post_type_off' === $case['type'] ) {
			$wp_admin_bar->add_node(
				array(
					'id'    => self::NODE,
					/* translators: %s: post type plural name, e.g. Pages. */
					'title' => $icon . '<span class="ab-label">' . esc_html( sprintf( __( 'Featured video off for %s', 'rsfv' ), $plural ) ) . '</span>',
					'href'  => false,
					'meta'  => array(
						'class'    => 'rsfv-diag',
						'tabindex' => 0, // No link, so core prints a div: let keyboard users reach the dropdown.
					),
				)
			);
			$this->add_text(
				$wp_admin_bar,
				'header',
				/* translators: 1: post type singular name in lowercase, e.g. page. 2: post type plural name, e.g. Pages. */
				sprintf( __( 'This %1$s has a video, but %2$s are off', 'rsfv' ), function_exists( 'mb_strtolower' ) ? mb_strtolower( $single ) : strtolower( $single ), $plural ),
				'rsfv-diag-header'
			);
			$this->add_link(
				$wp_admin_bar,
				'post-types',
				/* translators: %s: post type plural name, e.g. Pages. */
				sprintf( __( 'Turn on %s in Settings →', 'rsfv' ), $plural ),
				self::settings_url( 'general' )
			);
			return;
		}

		if ( 'position' === $case['type'] ) {
			$wp_admin_bar->add_node(
				array(
					'id'    => self::NODE,
					'title' => $icon . '<span class="ab-label">' . esc_html__( 'Video position not applied', 'rsfv' ) . '</span>',
					'href'  => false,
					'meta'  => array(
						'class'    => 'rsfv-diag',
						'tabindex' => 0, // No link, so core prints a div: let keyboard users reach the dropdown.
					),
				)
			);
			$this->add_text( $wp_admin_bar, 'header', __( 'Your gallery always shows the video first', 'rsfv' ), 'rsfv-diag-header' );
			$this->add_text( $wp_admin_bar, 'meta', $meta, 'rsfv-diag-meta' );
			$this->add_link( $wp_admin_bar, 'forum', __( 'Ask on the support forum', 'rsfv' ), self::FORUM_URL );
			return;
		}

		$wp_admin_bar->add_node(
			array(
				'id'    => self::NODE,
				'title' => $icon . '<span class="ab-label">' . esc_html__( 'Featured video not shown', 'rsfv' ) . '</span>',
				'href'  => false,
				'meta'  => array(
					'class'    => 'rsfv-diag rsfv-diag-hidden',
					'tabindex' => 0,
					'title'    => __( 'This post has a featured video, but it isn\'t on this page. Only you and other editors see this note.', 'rsfv' ),
				),
			)
		);
		$this->add_text( $wp_admin_bar, 'header', __( 'Your theme didn\'t show this video', 'rsfv' ), 'rsfv-diag-header' );
		$this->add_text( $wp_admin_bar, 'meta', $meta, 'rsfv-diag-meta' );
		$this->add_link( $wp_admin_bar, 'help', __( 'Show it with the block or [rsfv] →', 'rsfv' ), self::settings_url( 'help' ) . '#rsfv-not-shown' );
		$this->add_link( $wp_admin_bar, 'engine', __( 'Pick a theme engine in Settings', 'rsfv' ), self::settings_url( 'general' ) );
		$this->add_link( $wp_admin_bar, 'forum', __( 'Ask on the support forum', 'rsfv' ), self::FORUM_URL );
	}

	/**
	 * Add a non-link row.
	 *
	 * @param \WP_Admin_Bar $wp_admin_bar Admin bar.
	 * @param string        $id           Child ID suffix.
	 * @param string        $text         Plain text.
	 * @param string        $css_class    Row class.
	 * @return void
	 */
	protected function add_text( $wp_admin_bar, $id, $text, $css_class ) {
		$wp_admin_bar->add_node(
			array(
				'parent' => self::NODE,
				'id'     => self::NODE . '-' . $id,
				'title'  => esc_html( $text ),
				'href'   => false,
				'meta'   => array( 'class' => $css_class ),
			)
		);
	}

	/**
	 * Add a link row.
	 *
	 * @param \WP_Admin_Bar $wp_admin_bar Admin bar.
	 * @param string        $id           Child ID suffix.
	 * @param string        $text         Plain text.
	 * @param string        $url          URL.
	 * @return void
	 */
	protected function add_link( $wp_admin_bar, $id, $text, $url ) {
		$external = 0 !== strpos( $url, admin_url() );

		$wp_admin_bar->add_node(
			array(
				'parent' => self::NODE,
				'id'     => self::NODE . '-' . $id,
				'title'  => esc_html( $text ),
				'href'   => esc_url( $url ),
				'meta'   => $external ? array(
					'target' => '_blank',
					'rel'    => 'noopener noreferrer',
				) : array(),
			)
		);
	}

	/**
	 * Admin-bar CSS for the item.
	 *
	 * @return string
	 */
	public static function css() {
		return '#wpadminbar .rsfv-diag-hidden{display:none!important}'
			. '#wpadminbar #wp-admin-bar-rsfv-diagnostics>.ab-item .ab-icon:before{content:"\f534";color:#f0b849;top:2px}'
			. '#wpadminbar #wp-admin-bar-rsfv-diagnostics .rsfv-diag-header>.ab-item{color:#fff}'
			. '#wpadminbar #wp-admin-bar-rsfv-diagnostics .rsfv-diag-meta>.ab-item{color:#c3c4c7}'
			. '@media screen and (max-width:782px){'
			. '#wpadminbar #wp-admin-bar-rsfv-diagnostics{display:block;position:static}'
			. '#wpadminbar #wp-admin-bar-rsfv-diagnostics .ab-sub-wrapper{left:0;right:0;width:auto}'
			. '#wpadminbar #wp-admin-bar-rsfv-diagnostics .ab-submenu .ab-item{white-space:normal;height:auto;min-height:32px}'
			. '#wpadminbar #wp-admin-bar-rsfv-diagnostics>.ab-item{width:46px;padding:0;text-align:center}'
			. '#wpadminbar #wp-admin-bar-rsfv-diagnostics>.ab-item .ab-icon{margin:0;padding:0;width:46px;height:46px}'
			. '#wpadminbar #wp-admin-bar-rsfv-diagnostics>.ab-item .ab-icon:before{font-size:32px;line-height:46px;top:0;width:46px;text-align:center}'
			. '#wpadminbar #wp-admin-bar-rsfv-diagnostics>.ab-item .ab-label{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(1px,1px,1px,1px);white-space:nowrap}'
			. '}';
	}

	/**
	 * Browser check: show the item when the page finished loading without the video.
	 *
	 * @return string
	 */
	public static function script() {
		return '(function(){'
			. 'function check(){'
			. 'var node=document.getElementById("wp-admin-bar-' . self::NODE . '");'
			. 'if(!node||document.querySelector(".rsfv-video,[data-rsfv-video],.rsfv-shortcode-wrapper")){return;}'
			. 'node.classList.remove("rsfv-diag-hidden");'
			. '}'
			. 'function later(){window.setTimeout(check,1000);}'
			. 'if("complete"===document.readyState){later();}else{window.addEventListener("load",later);}'
			. '})();';
	}

	/**
	 * Print CSS for any case, and the browser check for "not shown".
	 *
	 * @return void
	 */
	public function enqueue() {
		$case = $this->get_case();

		if ( ! $case ) {
			return;
		}

		wp_register_style( self::HANDLE, false, array( 'admin-bar' ), RSFV_VERSION );
		wp_enqueue_style( self::HANDLE );
		wp_add_inline_style( self::HANDLE, self::css() );

		if ( 'not_shown' === $case['type'] ) {
			wp_register_script( self::HANDLE, false, array(), RSFV_VERSION, true );
			wp_enqueue_script( self::HANDLE );
			wp_add_inline_script( self::HANDLE, self::script() );
		}
	}
}
