<?php
/**
 * VideoObject structured data for the featured video.
 *
 * @package RSFV
 */

namespace RSFV;

defined( 'ABSPATH' ) || exit;

use RSFV\Embeds\Meta_Cache;

/**
 * Prints one JSON-LD VideoObject on singular posts and products that have a featured video.
 *
 * Reads only saved data and the facts cached on save, so it makes no remote calls.
 * Skips itself when Yoast Video SEO or Rank Math PRO handles video schema.
 */
class Video_Schema {
	/**
	 * Option key (in rsfv_options).
	 */
	const OPTION = 'video_schema';

	/**
	 * Class instance.
	 *
	 * @var Video_Schema|null
	 */
	protected static $instance;

	/**
	 * Get an instance of class.
	 *
	 * @return Video_Schema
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
		add_action( 'wp_head', array( $this, 'print_schema' ), 30 );
	}

	/**
	 * Whether the setting is on. On by default.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		$options = Options::get_instance();

		return $options->has( self::OPTION ) ? (bool) $options->get( self::OPTION ) : true;
	}

	/**
	 * Name of a plugin that already handles video schema, or ''.
	 *
	 * @return string
	 */
	public static function other_schema_plugin() {
		if ( defined( 'WPSEO_VIDEO_VERSION' ) || class_exists( 'WPSEO_Video_Sitemap', false ) ) {
			return 'Yoast Video SEO';
		}

		if ( defined( 'RANK_MATH_PRO_VERSION' ) ) {
			return 'Rank Math PRO';
		}

		return '';
	}

	/**
	 * Print the JSON-LD.
	 *
	 * @return void
	 */
	public function print_schema() {
		if ( ! is_singular() ) {
			return;
		}

		$post   = get_queried_object();
		$schema = $post instanceof \WP_Post ? self::build( $post ) : null;

		if ( ! $schema ) {
			return;
		}

		echo "\n" . '<script type="application/ld+json" class="rsfv-video-schema">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n";
	}

	/**
	 * The VideoObject for a post, or null when it shouldn't print.
	 *
	 * @param \WP_Post $post Post.
	 * @return array|null
	 */
	public static function build( $post ) {
		$output = self::is_enabled() && '' === self::other_schema_plugin() && FrontEnd::has_featured_video( $post->ID ) && ! post_password_required( $post );

		/**
		 * Filters whether RSFV prints VideoObject schema for a post.
		 *
		 * @since 2.1.0
		 *
		 * @param bool     $output True when the setting is on, no SEO plugin handles video schema and the post has a video.
		 * @param \WP_Post $post   Post.
		 */
		if ( ! apply_filters( 'rsfv_output_video_schema', $output, $post ) ) {
			return null;
		}

		$video = Meta_Cache::current_video( $post->ID );

		if ( ! $video ) {
			return null;
		}

		$cache = Meta_Cache::get_or_schedule( $post->ID );
		$cache = is_array( $cache ) ? $cache : array();
		$name  = self::fallback_name( $post, $cache );

		// Video details for search (2.1.0): the editor's own title and description win when filled in.
		$own_name        = trim( (string) get_post_meta( $post->ID, Video_Details::NAME_KEY, true ) );
		$own_description = trim( (string) get_post_meta( $post->ID, Video_Details::DESCRIPTION_KEY, true ) );

		$schema = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'VideoObject',
			'name'        => '' !== $own_name ? wp_strip_all_tags( $own_name ) : wp_strip_all_tags( $name ),
			'description' => '' !== $own_description ? wp_strip_all_tags( $own_description ) : self::description( $post, $cache, $name ),
		);

		$thumbnail = self::thumbnail( $post, $cache );

		// Google needs a thumbnail; without one the markup isn't valid, so print nothing.
		if ( '' === $thumbnail ) {
			return null;
		}

		$schema['thumbnailUrl'] = $thumbnail;
		$schema['uploadDate']   = self::upload_date( $post, $video, $cache );

		if ( 'self' === $video['source'] ) {
			$url = wp_get_attachment_url( (int) $video['value'] );

			if ( ! $url ) {
				return null;
			}

			$schema['contentUrl'] = $url;
		} else {
			$frontend = Plugin::get_instance()->frontend_provider;
			$embed    = $frontend ? $frontend->generate_embed_url( $video['value'] ) : '';

			if ( ! $embed ) {
				return null;
			}

			$schema['embedUrl'] = $embed;
		}

		if ( ! empty( $cache['duration'] ) ) {
			$schema['duration'] = self::iso_duration( (int) $cache['duration'] );
		}

		/**
		 * Filters the VideoObject before it prints.
		 *
		 * @since 2.1.0
		 *
		 * @param array    $schema VideoObject.
		 * @param \WP_Post $post   Post.
		 */
		return apply_filters( 'rsfv_video_schema', $schema, $post );
	}

	/**
	 * Name without the editor's own title: the video's cached title, else the post title.
	 *
	 * @param \WP_Post $post  Post.
	 * @param array    $cache Cached facts.
	 * @return string
	 */
	public static function fallback_name( $post, $cache ) {
		return ! empty( $cache['title'] ) ? (string) $cache['title'] : get_the_title( $post );
	}

	/**
	 * Description without the editor's own text.
	 *
	 * @param \WP_Post $post  Post.
	 * @param array    $cache Cached facts.
	 * @return string
	 */
	public static function fallback_description( $post, $cache ) {
		return self::description( $post, $cache, self::fallback_name( $post, $cache ) );
	}

	/**
	 * Description: the post excerpt, else the video's own, else its name.
	 *
	 * @param \WP_Post $post  Post.
	 * @param array    $cache Cached facts.
	 * @param string   $name  Video name.
	 * @return string
	 */
	protected static function description( $post, $cache, $name ) {
		$text = has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( strip_shortcodes( $post->post_content ), 40, '…' );
		$text = trim( wp_strip_all_tags( $text ) );

		if ( '' === $text && ! empty( $cache['description'] ) ) {
			$text = wp_trim_words( $cache['description'], 40, '…' );
		}

		return '' !== $text ? $text : wp_strip_all_tags( $name );
	}

	/**
	 * Thumbnail URL: the video poster, then the saved thumbnail, then the featured image, then the host's.
	 *
	 * Only a URL inside the JSON; visitors' browsers don't load it.
	 *
	 * @param \WP_Post $post  Post.
	 * @param array    $cache Cached facts.
	 * @return string
	 */
	protected static function thumbnail( $post, $cache ) {
		$poster = Meta_Cache::poster( $post->ID );

		if ( '' !== $poster['url'] ) {
			return $poster['url'];
		}

		$featured = get_the_post_thumbnail_url( $post, 'full' );

		if ( $featured ) {
			return $featured;
		}

		return ! empty( $cache['thumbnail'] ) ? esc_url_raw( $cache['thumbnail'] ) : '';
	}

	/**
	 * Upload date: the host's, else the video file's, else the post's.
	 *
	 * @param \WP_Post $post  Post.
	 * @param array    $video Current video.
	 * @param array    $cache Cached facts.
	 * @return string ISO 8601.
	 */
	protected static function upload_date( $post, $video, $cache ) {
		if ( ! empty( $cache['upload_date'] ) ) {
			$time = strtotime( $cache['upload_date'] );

			if ( $time ) {
				return gmdate( 'c', $time );
			}
		}

		if ( 'self' === $video['source'] ) {
			$attachment = get_post( (int) $video['value'] );

			if ( $attachment ) {
				return (string) get_post_time( 'c', true, $attachment );
			}
		}

		return (string) get_post_time( 'c', true, $post );
	}

	/**
	 * Seconds to ISO 8601, e.g. PT1M5S.
	 *
	 * @param int $seconds Seconds.
	 * @return string
	 */
	public static function iso_duration( $seconds ) {
		$seconds = max( 0, (int) $seconds );
		$hours   = intdiv( $seconds, 3600 );
		$minutes = intdiv( $seconds % 3600, 60 );
		$rest    = $seconds % 60;

		return 'PT' . ( $hours ? $hours . 'H' : '' ) . ( $minutes ? $minutes . 'M' : '' ) . ( $rest || ( ! $hours && ! $minutes ) ? $rest . 'S' : '' );
	}
}
