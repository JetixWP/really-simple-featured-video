<?php
/**
 * Shortcode handler.
 *
 * @package RSFV
 */

namespace RSFV;

use RSFV\Embeds\Click_To_Load;
use RSFV\Featuresets\Hover_Autoplay\Init as Hover_Autoplay;
use RSFV\Featuresets\Hover_Autoplay\Utils as Hover_Utils;
use function RSFV\Settings\get_post_types;
use function RSFV\Settings\get_video_controls;

/**
 * Class Shortcode
 */
class Shortcode {
	/**
	 * Class instance.
	 *
	 * @var $instance
	 */
	protected static $instance;

	/**
	 * Shortcode constructor.
	 */
	public function __construct() {
		// Shortcode to display the video on pages, or posts.
		add_shortcode( 'rsfv', array( $this, 'show_video' ) );

		// Shortcode to display using post id.
		add_shortcode( 'rsfv_by_postid', array( $this, 'show_video_by_post_id' ) );

		// Initialize hover functionality.
		$this->init_hover_support();
	}

	/**
	 * Get an instance of class.
	 *
	 * @return Shortcode
	 */
	public static function get_instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Attributes both shortcodes accept, all empty so a global setting is kept unless one is set.
	 *
	 * @return array
	 */
	private function get_default_atts() {
		return array(
			'controls' => '',
			'autoplay' => '',
			'loop'     => '',
			'mute'     => '',
			'pip'      => '',
			'download' => '',
			'hover'    => '',
		);
	}

	/**
	 * Show video on posts & pages.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function show_video( $atts = array() ) {
		global $post;

		if ( ! $post || empty( $post->ID ) ) {
			return '';
		}

		$args = shortcode_atts( $this->get_default_atts(), $atts, 'rsfv' );

		// The post being displayed, so the same rules as the featured image apply.
		$args['restrict'] = false;

		return Renderer::render( $post->ID, $args );
	}

	/**
	 * Show video by post id.
	 *
	 * @param array $atts Shortcode attributes.
	 *
	 * @return string
	 */
	public function show_video_by_post_id( $atts ) {
		if ( ! is_array( $atts ) || ! isset( $atts['post_id'] ) ) {
			return esc_html__( 'Please add a post id!', 'rsfv' );
		}

		$post = get_post( absint( $atts['post_id'] ) );

		if ( ! $post ) {
			return esc_html__( 'Post not found!', 'rsfv' );
		}

		$args = shortcode_atts(
			array_merge( $this->get_default_atts(), array( 'post_id' => '' ) ),
			$atts,
			'rsfv_by_postid'
		);

		unset( $args['post_id'] );

		// Another post, so it has to be visible to the current viewer.
		return Renderer::render( $post->ID, $args );
	}

	/**
	 * Initialize hover autoplay support
	 */
	private function init_hover_support() {
		// Ensure hover autoplay class exists.
		if ( class_exists( 'RSFV\\Featuresets\\Hover_Autoplay\\Init' ) ) {
			add_filter( 'rsfv_video_html5_attributes', array( $this, 'enhance_html5_attributes' ), 10, 2 );
			add_filter( 'rsfv_video_iframe_src', array( $this, 'enhance_iframe_src' ), 10, 3 );
			add_filter( 'rsfv_video_container_class', array( $this, 'add_hover_container_class' ), 10, 2 );
			add_filter( 'rsfv_shortcode_video_output', array( $this, 'handle_shortcode_output_filter' ), 10, 2 );
			add_filter( 'rsfv_video_container_attributes', array( $this, 'add_container_attributes' ), 10, 2 );
		}
	}

	/**
	 * Creates video markup for showing at frontend.
	 *
	 * @param int    $post_id   Post ID.
	 * @param string $post_type Post type.
	 * @param array  $args      Optional cleaned render arguments, see Renderer::normalize_args().
	 * @return string
	 */
	public function get_video_markup( $post_id, $post_type, $args = array() ) {
		// Get enabled post types.
		$post_types = get_post_types();

		if ( empty( $post_types ) || ! in_array( $post_type, $post_types, true ) ) {
			return '';
		}

		// Get video source.
		$video_source = get_post_meta( $post_id, RSFV_SOURCE_META_KEY, true ) ? get_post_meta( $post_id, RSFV_SOURCE_META_KEY, true ) : 'self';

		// Get video controls.
		$video_controls = 'self' !== $video_source ? get_video_controls( 'embed' ) : get_video_controls();
		$video_controls = Renderer::apply_control_overrides( $video_controls, $args );

		// Prepare video data for hover functionality.
		$video_data = array(
			'post_id'   => $post_id,
			'post_type' => $post_type,
			'source'    => $video_source,
			'controls'  => $video_controls,
			'args'      => $args,
		);

		if ( 'self' === $video_source ) {
			$markup = $this->get_self_hosted_video( $post_id, $video_controls, $video_data );
		} else {
			$markup = $this->get_embed_video( $post_id, $video_controls, $video_data );
		}

		if ( class_exists( '\RSFV\Analytics\Stamp' ) ) {
			$markup = \RSFV\Analytics\Stamp::decorate( $markup, $post_id, \RSFV\Analytics\Stamp::current_surface() );
		}

		return $markup;
	}

	/**
	 * Generate self-hosted video markup
	 *
	 * @param int   $post_id Post ID.
	 * @param array $video_controls Video control settings.
	 * @param array $video_data Video data for hover functionality.
	 * @return string
	 */
	private function get_self_hosted_video( $post_id, $video_controls, $video_data ) {
		$video_id = get_post_meta( $post_id, RSFV_META_KEY, true );

		if ( ! $video_id ) {
			return '';
		}

		$video_url = wp_get_attachment_url( $video_id );

		if ( ! $video_url ) {
			return '';
		}

		// Get poster image.
		$poster_id  = get_post_meta( $post_id, RSFV_POSTER_META_KEY, true );
		$poster_url = $poster_id ? wp_get_attachment_url( $poster_id ) : '';

		// Prepare video attributes.
		$attributes = self::get_html5_video_attributes( $video_controls );

		// Apply hover enhancements to attributes.
		$attributes = apply_filters( 'rsfv_video_html5_attributes', $attributes, $video_data );

		// Build video element.
		$video_html = sprintf(
			'<video id="rsfv-video-%d" class="rsfv-video" src="%s"%s%s></video>',
			esc_attr( $post_id ),
			esc_url( $video_url ),
			$poster_url ? ' poster="' . esc_url( $poster_url ) . '"' : '',
			$this->build_attributes_string( $attributes )
		);

		// Wrap in container with hover support.
		$container_class      = apply_filters( 'rsfv_video_container_class', 'rsfv-video-wrapper', $video_data );
		$container_attributes = apply_filters( 'rsfv_video_container_attributes', array(), $video_data );

		$container_attrs_string = $this->build_attributes_string( $container_attributes );

		return sprintf(
			'<div class="%s"%s>%s</div>',
			esc_attr( $container_class ),
			$container_attrs_string,
			$video_html
		);
	}

	/**
	 * Generate embed video markup
	 *
	 * @param int   $post_id Post ID.
	 * @param array $video_controls Video control settings.
	 * @param array $video_data Video data for hover functionality.
	 * @return string
	 */
	private function get_embed_video( $post_id, $video_controls, $video_data ) {
		$input_url = esc_url( get_post_meta( $post_id, RSFV_EMBED_META_KEY, true ) );

		if ( ! $input_url ) {
			return '';
		}

		// Parse embed data to get video type.
		$frontend   = Plugin::get_instance()->frontend_provider;
		$embed_data = $frontend->parse_embed_url( $input_url );
		$video_type = is_array( $embed_data ) ? $embed_data['host'] : 'unknown';

		// Add video type to video data.
		$video_data['embed_type'] = $video_type;
		$video_data['embed_data'] = $embed_data;

		// Generate base embed URL.
		$embed_url = $frontend->generate_embed_url( $input_url );

		if ( empty( $embed_url ) ) {
			return '';
		}

		// Build URL parameters.
		$url_params = $this->get_embed_url_parameters( $video_controls, $embed_data );

		// Apply hover enhancements to iframe src.
		$final_embed_url = apply_filters( 'rsfv_video_iframe_src', $embed_url, $url_params, $video_data );

		// Determine the correct URL concatenation method.
		$final_embed_url_with_params = false !== strpos( $final_embed_url, '?' )
		? $final_embed_url . '&' . $url_params
		: $final_embed_url . '?' . $url_params;

		// Apply filter to final embed URL with parameters.
		$final_embed_url_with_params = apply_filters( 'rsfv_final_embed_url_with_params', $final_embed_url_with_params );

		// Older cached copies of the Frontend class may not have this method during an update.
		$sandbox = method_exists( $frontend, 'get_iframe_sandbox' ) ? $frontend::get_iframe_sandbox( $video_type ) : '';

		// Build iframe.
		$iframe_html = sprintf(
			'<iframe class="rsfv-video" width="100%%" height="540" src="%s" frameborder="0" allowfullscreen%s></iframe>',
			esc_url( $final_embed_url_with_params ),
			$sandbox ? ' sandbox="' . esc_attr( $sandbox ) . '"' : ''
		);

		// Poster and play button until a click, and/or a consent placeholder (2.1.0).
		$iframe_html = Click_To_Load::wrap(
			$iframe_html,
			$post_id,
			$video_type,
			array(
				'autoplay' => ! empty( $video_controls['autoplay'] ),
				'hover'    => self::hover_enabled(),
			)
		);

		// Wrap in responsive container.
		$iframe_html = $this->wrap_in_responsive_container( $iframe_html, $video_data );

		// Wrap in container with hover support.
		$container_class      = apply_filters( 'rsfv_video_container_class', 'rsfv-video-wrapper', $video_data );
		$container_attributes = apply_filters( 'rsfv_video_container_attributes', array(), $video_data );

		$container_attrs_string = $this->build_attributes_string( $container_attributes );

		return sprintf(
			'<div class="%s"%s>%s</div>',
			esc_attr( $container_class ),
			$container_attrs_string,
			$iframe_html
		);
	}

	/**
	 * Whether hover autoplay is on for this render (global setting or block/shortcode override).
	 *
	 * @return bool
	 */
	public static function hover_enabled() {
		if ( ! class_exists( Hover_Autoplay::class ) ) {
			return false;
		}

		$settings = Hover_Autoplay::get_settings();

		return ! empty( $settings['enable_hover_autoplay'] );
	}

	/**
	 * Get HTML5 video attributes
	 *
	 * @param array $video_controls Video control settings.
	 * @return array
	 */
	public static function get_html5_video_attributes( $video_controls ) {
		$attributes = array(
			'style' => 'max-width:100%;display:block;',
		);

		// Add control attributes based on settings.
		if ( ! empty( $video_controls['controls'] ) ) {
			$attributes['controls'] = true;

			if ( empty( $video_controls['download'] ) ) {
				$attributes['controlslist'] = 'nodownload';
			}
		}

		if ( ! empty( $video_controls['autoplay'] ) ) {
			$attributes['autoplay']    = true;
			$attributes['playsinline'] = true;
		}

		if ( ! empty( $video_controls['loop'] ) ) {
			$attributes['loop'] = true;
		}

		if ( ! empty( $video_controls['mute'] ) ) {
			$attributes['muted'] = true;
		}

		if ( ! empty( $video_controls['pip'] ) ) {
			$attributes['autopictureinpicture'] = true;
		} else {
			$attributes['disablepictureinpicture'] = true;
		}

		/**
		 * Filters the preload hint for self-hosted videos.
		 *
		 * "metadata" loads only the size, duration and first frame until the video
		 * plays. Without a hint each browser decides: Chrome and Firefox already
		 * load metadata, Safari loads the whole file. Autoplay videos load in full
		 * either way. Return "auto" to load the whole file or an empty string to
		 * leave the attribute out, as before 1.5.0.
		 *
		 * @param string $preload        One of "auto", "metadata", "none" or "".
		 * @param array  $video_controls Video control settings.
		 */
		$preload = apply_filters( 'rsfv_video_preload', 'metadata', $video_controls );

		if ( in_array( $preload, array( 'auto', 'metadata', 'none' ), true ) ) {
			$attributes['preload'] = $preload;
		}

		return $attributes;
	}

	/**
	 * Player settings for providers that do not use the common autoplay=1 style parameters.
	 *
	 * @param array       $video_controls Video control settings.
	 * @param array|false $embed_data     Parsed embed data.
	 * @return string|null Query string, or null to use the common parameters.
	 */
	public static function get_provider_embed_parameters( $video_controls, $embed_data ) {
		$host   = is_array( $embed_data ) && isset( $embed_data['host'] ) ? $embed_data['host'] : '';
		$params = array();

		if ( 'wistia' === $host ) {
			// Wistia embed options: https://docs.wistia.com/docs/embed-options-and-plugins .
			$params[] = 'autoPlay=' . ( empty( $video_controls['autoplay'] ) ? 'false' : 'true' );

			if ( ! empty( $video_controls['mute'] ) ) {
				$params[] = 'muted=true';
			}

			if ( ! empty( $video_controls['loop'] ) ) {
				$params[] = 'endVideoBehavior=loop';
			}

			// The big play button stays so a video without autoplay can still start.
			if ( empty( $video_controls['controls'] ) ) {
				$params[] = 'controlsVisibleOnLoad=false&playbar=false&smallPlayButton=false&volumeControl=false&fullscreenButton=false&settingsControl=false';
			}

			return implode( '&', $params );
		}

		if ( 'loom' === $host ) {
			// Loom has no option to hide its controls.
			$params[] = 'autoplay=' . ( empty( $video_controls['autoplay'] ) ? '0' : '1' );

			if ( ! empty( $video_controls['mute'] ) ) {
				$params[] = 'muted=1&mute_video=true';
			}

			if ( ! empty( $video_controls['loop'] ) ) {
				$params[] = 'loop_video=true';
			}

			return implode( '&', $params );
		}

		return null;
	}

	/**
	 * Loop parameter for an embed. YouTube only loops a single video when it is also named as the playlist.
	 *
	 * @param array|false $embed_data Parsed embed data.
	 * @return string
	 */
	public static function get_embed_loop_parameter( $embed_data ) {
		if ( is_array( $embed_data ) && isset( $embed_data['host'], $embed_data['id'] ) && 'youtube' === $embed_data['host'] && $embed_data['id'] ) {
			return 'loop=1&playlist=' . rawurlencode( $embed_data['id'] );
		}

		return 'loop=1';
	}

	/**
	 * Get embed URL parameters
	 *
	 * @param array       $video_controls Video control settings.
	 * @param array|false $embed_data     Parsed embed data.
	 * @return string
	 */
	private function get_embed_url_parameters( $video_controls, $embed_data = false ) {
		$provider_params = self::get_provider_embed_parameters( $video_controls, $embed_data );

		if ( null !== $provider_params ) {
			return $provider_params;
		}

		$params = array();

		$params[] = ! empty( $video_controls['autoplay'] ) ? 'autoplay=1' : 'autoplay=0';
		$params[] = ! empty( $video_controls['controls'] ) ? 'controls=1' : 'controls=0';

		if ( ! empty( $video_controls['loop'] ) ) {
			$params[] = self::get_embed_loop_parameter( $embed_data );
		}

		if ( ! empty( $video_controls['mute'] ) ) {
			$params[] = 'mute=1&muted=1';
		}

		if ( ! empty( $video_controls['pip'] ) ) {
			$params[] = 'picture-in-picture=1';
		}

		return implode( '&', array_filter( $params ) );
	}

	/**
	 * Wrap iframe in responsive container
	 *
	 * @param string $iframe_html Iframe HTML.
	 * @param array  $video_data Video data.
	 * @return string
	 */
	private function wrap_in_responsive_container( $iframe_html, $video_data ) {
		// Default aspect ratio.
		$aspect_ratio = '16:9';

		$aspect_ratio = apply_filters( 'rsfv_video_aspect_ratio', $aspect_ratio, $video_data );

		return sprintf(
			'<div class="rsfv-iframe-wrapper" data-aspect-ratio="%s">%s</div>',
			esc_attr( $aspect_ratio ),
			$iframe_html
		);
	}

	/**
	 * Build attributes string from array
	 *
	 * @param array $attributes Attributes array.
	 * @return string
	 */
	private function build_attributes_string( $attributes ) {
		if ( empty( $attributes ) ) {
			return '';
		}

		$attr_string = '';
		foreach ( $attributes as $key => $value ) {
			if ( is_bool( $value ) ) {
				if ( $value ) {
					$attr_string .= ' ' . esc_attr( $key );
				}
			} else {
				$attr_string .= ' ' . esc_attr( $key ) . '="' . esc_attr( $value ) . '"';
			}
		}

		return $attr_string;
	}

	/**
	 * Enhance HTML5 video attributes for hover functionality
	 *
	 * @param array $attributes Current attributes.
	 * @param array $video_data Video data.
	 * @return array
	 */
	public function enhance_html5_attributes( $attributes, $video_data ) {
		$hover_settings = Hover_Autoplay::get_settings();

		if ( ! $hover_settings['enable_hover_autoplay'] ) {
			return $attributes;
		}

		// Add hover-specific attributes.
		$attributes['preload']     = 'metadata';
		$attributes['playsinline'] = true;

		// Ensure muted for autoplay compatibility.
		if ( ! isset( $attributes['muted'] ) ) {
			$attributes['muted'] = true;
		}

		return $attributes;
	}

	/**
	 * Enhance iframe src for hover functionality
	 *
	 * @param string $embed_url Base embed URL.
	 * @param string $url_params URL parameters.
	 * @param array  $video_data Video data.
	 * @return string
	 */
	public function enhance_iframe_src( $embed_url, $url_params, $video_data ) {
		if ( ! isset( $video_data['embed_type'] ) ) {
			return $embed_url;
		}

		$video_type = $video_data['embed_type'];

		// Use enhanced mobile iframe src method.
		if ( method_exists( '\\RSFV\\Featuresets\\Hover_Autoplay\\Utils', 'enhance_iframe_src' ) ) {
			$embed_url = Hover_Utils::enhance_iframe_src( $embed_url, $video_type );
		}

		return $embed_url;
	}

	/**
	 * Add hover container class
	 *
	 * @param string $class Current container class.
	 * @param array  $video_data Video data.
	 * @return string
	 */
	public function add_hover_container_class( $class, $video_data ) {
		$hover_settings = Hover_Autoplay::get_settings();

		if ( ! $hover_settings['enable_hover_autoplay'] ) {
			return $class;
		}

		return $class . ' rsfv-hover-enabled';
	}

	/**
	 * Handle shortcode video output filter
	 *
	 * @param string $video_markup Video HTML markup.
	 * @param array  $video_data Video data.
	 * @return string
	 */
	public function handle_shortcode_output_filter( $video_markup, $video_data ) {
		// Add hover attributes to container.
		$video_markup = Hover_Utils::add_hover_attributes( $video_markup, $video_data );

		// Add play overlay.
		$video_markup = Hover_Utils::add_play_overlay( $video_markup );

		// Add accessibility attributes.
		$video_markup = Hover_Utils::add_accessibility_attributes( $video_markup );

		return $video_markup;
	}

	/**
	 * Add container attributes for hover functionality
	 *
	 * @param array $attributes Current attributes.
	 * @param array $video_data Video data.
	 * @return array
	 */
	public function add_container_attributes( $attributes, $video_data ) {
		$hover_settings = Hover_Autoplay::get_settings();

		if ( ! $hover_settings['enable_hover_autoplay'] ) {
			return $attributes;
		}

		$attributes['data-rsfv-video']         = 'true';
		$attributes['data-rsfv-hover-enabled'] = 'true';

		if ( isset( $video_data['source'] ) ) {
			$attributes['data-rsfv-source'] = $video_data['source'];
		}

		if ( isset( $video_data['embed_type'] ) ) {
			$attributes['data-rsfv-type'] = $video_data['embed_type'];
		}

		return $attributes;
	}
}
