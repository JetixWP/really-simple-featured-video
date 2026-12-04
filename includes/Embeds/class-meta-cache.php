<?php
/**
 * Video facts cached on save: title, duration, upload date and a local poster.
 *
 * @package RSFV
 */

namespace RSFV\Embeds;

defined( 'ABSPATH' ) || exit;

use RSFV\Plugin;

/**
 * Fills `_rsfv_meta_cache` in the background after a featured video is saved.
 *
 * For embeds it asks the video host's oEmbed endpoint once, and downloads the thumbnail
 * to `uploads/rsfv-posters/` as a plain file (not a Media Library item). For self-hosted
 * videos it reads the attachment's own metadata, with no remote call. The front end only
 * reads the cache; it never calls a video host.
 */
class Meta_Cache {
	/**
	 * Post meta key (JSON).
	 */
	const META = '_rsfv_meta_cache';

	/**
	 * Folder under uploads.
	 */
	const DIR = 'rsfv-posters';

	/**
	 * Cron hook.
	 */
	const CRON = 'rsfv_refresh_meta_cache';

	/**
	 * Cache format version.
	 */
	const VERSION = 1;

	/**
	 * Failed fetches are retried this many times, an hour apart.
	 */
	const MAX_ATTEMPTS = 3;

	/**
	 * The oEmbed endpoint for each host. PeerTube uses its own instance; Bunny has none.
	 */
	const OEMBED = array(
		'youtube'     => 'https://www.youtube.com/oembed',
		'vimeo'       => 'https://vimeo.com/api/oembed.json',
		'dailymotion' => 'https://www.dailymotion.com/services/oembed',
		'loom'        => 'https://www.loom.com/v1/oembed',
		'wistia'      => 'https://fast.wistia.com/oembed',
	);

	/**
	 * Class instance.
	 *
	 * @var Meta_Cache|null
	 */
	protected static $instance;

	/**
	 * Get an instance of class.
	 *
	 * @return Meta_Cache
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
		add_action( 'added_post_meta', array( $this, 'on_meta_change' ), 10, 3 );
		add_action( 'updated_post_meta', array( $this, 'on_meta_change' ), 10, 3 );
		add_action( 'deleted_post_meta', array( $this, 'on_meta_change' ), 10, 3 );
		add_action( 'before_delete_post', array( $this, 'delete_for_post' ) );
		add_action( self::CRON, array( $this, 'refresh' ) );
	}

	/**
	 * Whether anything uses the cache. With click-to-load, consent mode and schema all off, nothing is fetched.
	 *
	 * @return bool
	 */
	public static function is_needed() {
		/**
		 * Filters whether RSFV fetches video facts and posters on save.
		 *
		 * @since 2.1.0
		 *
		 * @param bool $needed True when click-to-load, consent mode or video schema is on.
		 */
		return (bool) apply_filters( 'rsfv_meta_cache_enabled', Click_To_Load::is_enabled() || Consent::is_active() || \RSFV\Video_Schema::is_enabled() );
	}

	/**
	 * Schedule a refresh when one of the video keys changes.
	 *
	 * @param int|int[] $meta_ids  Meta ID(s).
	 * @param int       $object_id Post ID.
	 * @param string    $meta_key  Meta key.
	 * @return void
	 */
	public function on_meta_change( $meta_ids, $object_id, $meta_key ) {
		if ( ! in_array( $meta_key, array( RSFV_SOURCE_META_KEY, RSFV_META_KEY, RSFV_EMBED_META_KEY ), true ) ) {
			return;
		}

		self::schedule( (int) $object_id );
	}

	/**
	 * Schedule one refresh for a post, once.
	 *
	 * @param int $post_id Post ID.
	 * @param int $delay   Seconds from now.
	 * @return void
	 */
	public static function schedule( $post_id, $delay = 0 ) {
		if ( $post_id <= 0 || false !== wp_next_scheduled( self::CRON, array( $post_id ) ) ) {
			return;
		}

		wp_schedule_single_event( time() + $delay, self::CRON, array( $post_id ) );
	}

	/**
	 * Video the post has now: source and value, or null.
	 *
	 * @param int $post_id Post ID.
	 * @return array|null { source: self|embed, value: string }
	 */
	public static function current_video( $post_id ) {
		$source = get_post_meta( $post_id, RSFV_SOURCE_META_KEY, true );
		$source = $source ? $source : 'self';

		if ( 'self' === $source ) {
			$id = absint( get_post_meta( $post_id, RSFV_META_KEY, true ) );
			return $id ? array(
				'source' => 'self',
				'value'  => (string) $id,
			) : null;
		}

		$url = trim( (string) get_post_meta( $post_id, RSFV_EMBED_META_KEY, true ) );

		return '' !== $url ? array(
			'source' => 'embed',
			'value'  => $url,
		) : null;
	}

	/**
	 * Signature of a video, so a changed video invalidates the cache.
	 *
	 * @param array $video Video from current_video().
	 * @return string
	 */
	public static function signature( $video ) {
		return sha1( $video['source'] . '|' . $video['value'] );
	}

	/**
	 * Cached facts for the post's current video, or null when missing or stale.
	 *
	 * @param int $post_id Post ID.
	 * @return array|null
	 */
	public static function get( $post_id ) {
		$video = self::current_video( $post_id );

		if ( ! $video ) {
			return null;
		}

		$cache = json_decode( (string) get_post_meta( $post_id, self::META, true ), true );

		if ( ! is_array( $cache ) || ( $cache['sig'] ?? '' ) !== self::signature( $video ) ) {
			return null;
		}

		return $cache;
	}

	/**
	 * Cached facts, scheduling a background refresh when they're missing. Never fetches.
	 *
	 * @param int $post_id Post ID.
	 * @return array|null
	 */
	public static function get_or_schedule( $post_id ) {
		$cache = self::get( $post_id );

		if ( null === $cache && self::current_video( $post_id ) && self::is_needed() ) {
			self::schedule( (int) $post_id );
		}

		return $cache;
	}

	/**
	 * Refresh the cache for a post (cron).
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public function refresh( $post_id ) {
		$post_id = absint( $post_id );
		$video   = self::current_video( $post_id );
		$old     = json_decode( (string) get_post_meta( $post_id, self::META, true ), true );
		$old     = is_array( $old ) ? $old : array();

		if ( ! $video || ! get_post( $post_id ) ) {
			self::delete_for_post( $post_id );
			return;
		}

		$sig = self::signature( $video );

		if ( ( $old['sig'] ?? '' ) === $sig && empty( $old['error'] ) ) {
			return;
		}

		if ( ! self::is_needed() ) {
			return;
		}

		$cache = 'self' === $video['source'] ? self::self_hosted_facts( (int) $video['value'] ) : self::embed_facts( $post_id, $video['value'] );

		$cache['v']       = self::VERSION;
		$cache['sig']     = $sig;
		$cache['source']  = $video['source'];
		$cache['fetched'] = time();
		$old_sig          = isset( $old['sig'] ) ? $old['sig'] : '';
		$cache['tries']   = ( $old_sig === $sig ? (int) ( $old['tries'] ?? 0 ) : 0 ) + 1;

		// The poster of a replaced video goes away with it.
		$new_poster = isset( $cache['poster'] ) ? $cache['poster'] : '';

		if ( ! empty( $old['poster'] ) && $old['poster'] !== $new_poster ) {
			self::delete_file( $old['poster'] );
		}

		update_post_meta( $post_id, self::META, wp_slash( wp_json_encode( $cache ) ) );

		if ( ! empty( $cache['error'] ) && $cache['tries'] < self::MAX_ATTEMPTS ) {
			self::schedule( $post_id, HOUR_IN_SECONDS );
		}
	}

	/**
	 * Facts for a Media Library video. No remote calls.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array
	 */
	protected static function self_hosted_facts( $attachment_id ) {
		$attachment = get_post( $attachment_id );
		$meta       = wp_get_attachment_metadata( $attachment_id );

		return array(
			'title'       => $attachment ? $attachment->post_title : '',
			'description' => $attachment ? wp_strip_all_tags( $attachment->post_content ) : '',
			'duration'    => is_array( $meta ) && ! empty( $meta['length'] ) ? (int) $meta['length'] : 0,
			'width'       => is_array( $meta ) && ! empty( $meta['width'] ) ? (int) $meta['width'] : 0,
			'height'      => is_array( $meta ) && ! empty( $meta['height'] ) ? (int) $meta['height'] : 0,
			'upload_date' => $attachment ? get_post_time( 'c', true, $attachment ) : '',
			'error'       => $attachment ? '' : 'missing-attachment',
		);
	}

	/**
	 * Facts for an embed from the host's oEmbed endpoint, and a local copy of its thumbnail.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $url     Video URL as the user entered it.
	 * @return array
	 */
	protected static function embed_facts( $post_id, $url ) {
		$frontend = Plugin::get_instance()->frontend_provider;
		$embed    = $frontend ? $frontend->parse_embed_url( $url ) : false;
		$host     = is_array( $embed ) && isset( $embed['host'] ) ? $embed['host'] : '';
		$facts    = array(
			'host'        => $host,
			'title'       => '',
			'description' => '',
			'duration'    => 0,
			'width'       => 0,
			'height'      => 0,
			'upload_date' => '',
			'thumbnail'   => '',
			'poster'      => '',
			'error'       => '',
		);

		$endpoint = self::oembed_endpoint( $host, $embed );

		if ( '' === $endpoint ) {
			$facts['error'] = 'no-oembed';
			return $facts;
		}

		$response = wp_safe_remote_get(
			add_query_arg(
				array(
					'url'    => rawurlencode( $url ),
					'format' => 'json',
				),
				$endpoint
			),
			array(
				'timeout'     => 10,
				'redirection' => 2,
			)
		);

		$data = is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $data ) ) {
			$facts['error'] = 'oembed-failed';
			return $facts;
		}

		$facts['title']       = isset( $data['title'] ) ? sanitize_text_field( $data['title'] ) : '';
		$facts['description'] = isset( $data['description'] ) ? sanitize_textarea_field( $data['description'] ) : '';
		$facts['duration']    = isset( $data['duration'] ) ? absint( $data['duration'] ) : 0;
		$facts['width']       = isset( $data['width'] ) ? absint( $data['width'] ) : 0;
		$facts['height']      = isset( $data['height'] ) ? absint( $data['height'] ) : 0;
		$facts['upload_date'] = isset( $data['upload_date'] ) ? sanitize_text_field( $data['upload_date'] ) : '';
		$facts['thumbnail']   = isset( $data['thumbnail_url'] ) ? esc_url_raw( $data['thumbnail_url'] ) : '';

		if ( '' !== $facts['thumbnail'] ) {
			$poster = self::download_poster( $post_id, $facts['thumbnail'] );

			if ( is_wp_error( $poster ) ) {
				$facts['error'] = 'poster-failed';
			} else {
				$facts['poster'] = $poster;
			}
		}

		return $facts;
	}

	/**
	 * The oEmbed endpoint for a host, or ''.
	 *
	 * @param string      $host  Host key from parse_embed_url().
	 * @param array|false $embed Parsed embed data.
	 * @return string
	 */
	public static function oembed_endpoint( $host, $embed ) {
		if ( isset( self::OEMBED[ $host ] ) ) {
			return self::OEMBED[ $host ];
		}

		if ( 'peertube' === $host && is_array( $embed ) && ! empty( $embed['domain'] ) ) {
			return 'https://' . $embed['domain'] . '/services/oembed';
		}

		return '';
	}

	/**
	 * Absolute path of the posters folder, created when asked.
	 *
	 * @param bool $create Create it if missing.
	 * @return string '' when uploads aren't writable.
	 */
	public static function dir( $create = false ) {
		$uploads = wp_upload_dir( null, false );

		if ( ! empty( $uploads['error'] ) ) {
			return '';
		}

		$dir = trailingslashit( $uploads['basedir'] ) . self::DIR;

		if ( $create && ! wp_mkdir_p( $dir ) ) {
			return '';
		}

		return $dir;
	}

	/**
	 * Download a thumbnail into the posters folder.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $url     Thumbnail URL.
	 * @return string|\WP_Error Path relative to uploads, e.g. rsfv-posters/12-ab12cd34ef.jpg.
	 */
	protected static function download_poster( $post_id, $url ) {
		if ( ! function_exists( 'download_url' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$dir = self::dir( true );

		if ( '' === $dir ) {
			return new \WP_Error( 'rsfv_poster_dir', 'Uploads folder is not writable.' );
		}

		$tmp = download_url( $url, 15 );

		if ( is_wp_error( $tmp ) ) {
			return $tmp;
		}

		$mime  = function_exists( 'wp_get_image_mime' ) ? wp_get_image_mime( $tmp ) : '';
		$types = array(
			'image/jpeg' => 'jpg',
			'image/png'  => 'png',
			'image/webp' => 'webp',
		);

		if ( ! isset( $types[ $mime ] ) ) {
			wp_delete_file( $tmp );
			return new \WP_Error( 'rsfv_poster_type', 'Not an image.' );
		}

		$name = absint( $post_id ) . '-' . substr( md5( $url ), 0, 10 ) . '.' . $types[ $mime ];
		$path = trailingslashit( $dir ) . $name;

		global $wp_filesystem;

		if ( ! WP_Filesystem() || ! $wp_filesystem->move( $tmp, $path, true ) ) {
			wp_delete_file( $tmp );
			return new \WP_Error( 'rsfv_poster_move', 'Could not save the poster.' );
		}

		if ( file_exists( $tmp ) ) {
			wp_delete_file( $tmp );
		}

		return self::DIR . '/' . $name;
	}

	/**
	 * Local poster URL for a post: the user's poster first, then the saved thumbnail. Never a remote URL.
	 *
	 * @param int $post_id Post ID.
	 * @return array { url: string, width: int, height: int } url '' when there is none.
	 */
	public static function poster( $post_id ) {
		$poster_id = absint( get_post_meta( $post_id, RSFV_POSTER_META_KEY, true ) );

		if ( $poster_id ) {
			$image = wp_get_attachment_image_src( $poster_id, 'large' );

			if ( $image ) {
				return array(
					'url'    => $image[0],
					'width'  => (int) $image[1],
					'height' => (int) $image[2],
				);
			}
		}

		$cache = self::get_or_schedule( $post_id );

		if ( ! empty( $cache['poster'] ) ) {
			$uploads = wp_upload_dir( null, false );
			$file    = trailingslashit( $uploads['basedir'] ) . $cache['poster'];

			if ( empty( $uploads['error'] ) && file_exists( $file ) ) {
				$size = function_exists( 'wp_getimagesize' ) ? wp_getimagesize( $file ) : false;

				return array(
					'url'    => trailingslashit( $uploads['baseurl'] ) . $cache['poster'],
					'width'  => $size ? (int) $size[0] : 0,
					'height' => $size ? (int) $size[1] : 0,
				);
			}
		}

		return array(
			'url'    => '',
			'width'  => 0,
			'height' => 0,
		);
	}

	/**
	 * Delete a poster file, only inside the posters folder.
	 *
	 * @param string $relative Path relative to uploads.
	 * @return void
	 */
	public static function delete_file( $relative ) {
		$relative = (string) $relative;

		if ( 0 !== strpos( $relative, self::DIR . '/' ) || false !== strpos( $relative, '..' ) ) {
			return;
		}

		$uploads = wp_upload_dir( null, false );

		if ( empty( $uploads['error'] ) ) {
			wp_delete_file( trailingslashit( $uploads['basedir'] ) . $relative );
		}
	}

	/**
	 * Remove a post's cache and poster file.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function delete_for_post( $post_id ) {
		$cache = json_decode( (string) get_post_meta( $post_id, self::META, true ), true );

		if ( is_array( $cache ) && ! empty( $cache['poster'] ) ) {
			self::delete_file( $cache['poster'] );
		}

		delete_post_meta( $post_id, self::META );
		wp_clear_scheduled_hook( self::CRON, array( (int) $post_id ) );
	}
}
