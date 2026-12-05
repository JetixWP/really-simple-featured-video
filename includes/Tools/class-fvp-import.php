<?php
/**
 * Import featured videos from Featured Video Plus.
 *
 * @package RSFV
 * @since   2.1.0
 */

namespace RSFV\Tools;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use RSFV\Plugin;
use function RSFV\Settings\get_post_types;

defined( 'ABSPATH' ) || exit;

/**
 * Reads Featured Video Plus's `_fvp_video` meta and writes RSFV's own keys.
 *
 * - The check only reads.
 * - The import skips posts that already have an RSFV video, so running it again resumes.
 * - Each imported post gets `_rsfv_imported_from` = {"from":"fvp","hash":"<sha1 of the three RSFV values>"}.
 * - Undo removes the RSFV keys only where they still match that hash. Posts edited after the import keep their video.
 * - Featured Video Plus data is never changed.
 */
class FVP_Import {
	/**
	 * REST namespace.
	 */
	const NAMESPACE = 'rsfv/v1';

	/**
	 * Featured Video Plus meta key.
	 */
	const FVP_META = '_fvp_video';

	/**
	 * RSFV's import marker.
	 */
	const MARK = '_rsfv_imported_from';

	/**
	 * Posts per request.
	 */
	const BATCH = 25;

	/**
	 * Featured Video Plus plugin file.
	 */
	const FVP_PLUGIN = 'featured-video-plus/featured-video-plus.php';

	/**
	 * Embed hosts RSFV plays.
	 */
	const HOSTS = array( 'youtube', 'vimeo', 'dailymotion', 'peertube', 'bunny', 'wistia', 'loom' );

	/**
	 * Class instance.
	 *
	 * @var FVP_Import|null
	 */
	protected static $instance;

	/**
	 * Get an instance of class.
	 *
	 * @return FVP_Import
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
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_filter( 'rsfv_tools_localized_data', array( $this, 'localize' ) );
	}

	/**
	 * Whether the Import tab should show: FVP data or imported posts exist.
	 *
	 * @return bool
	 */
	public static function has_data() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One indexed lookup on the Video Tools screen.
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->postmeta} WHERE meta_key IN (%s, %s) LIMIT 1", self::FVP_META, self::MARK ) );
	}

	/**
	 * Add the tab's data to the Tools app.
	 *
	 * @param array $data Localized data.
	 * @return array
	 */
	public function localize( $data ) {
		$data['fvp'] = array(
			'available'  => current_user_can( 'edit_others_posts' ) && self::has_data(),
			'pluginsUrl' => admin_url( 'plugins.php' ),
			'fvpActive'  => self::fvp_active(),
			'batch'      => self::BATCH,
		);

		return $data;
	}

	/**
	 * Whether Featured Video Plus is active.
	 *
	 * @return bool
	 */
	public static function fvp_active() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		return is_plugin_active( self::FVP_PLUGIN );
	}

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$ids = array(
			'ids' => array(
				'required'          => true,
				'type'              => 'array',
				'items'             => array( 'type' => 'integer' ),
				'sanitize_callback' => static function ( $value ) {
					return array_slice( array_values( array_filter( array_map( 'absint', (array) $value ) ) ), 0, self::BATCH );
				},
			),
		);

		$cursor = array(
			'after' => array(
				'type'              => 'integer',
				'default'           => 0,
				'sanitize_callback' => 'absint',
			),
		);

		register_rest_route(
			self::NAMESPACE,
			'/fvp/summary',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'summary' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/fvp/check',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'check' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => $cursor,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/fvp/import',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'import' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => $ids,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/fvp/undo',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'undo' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => $cursor,
			)
		);
	}

	/**
	 * Editors and above.
	 *
	 * @return bool|WP_Error
	 */
	public function check_permission() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			return new WP_Error( 'rest_forbidden', __( 'You do not have permission to access this endpoint.', 'rsfv' ), array( 'status' => 403 ) );
		}

		return true;
	}

	/**
	 * Post IDs with a meta key, after a cursor.
	 *
	 * @param string $key   Meta key.
	 * @param int    $after Return IDs greater than this.
	 * @param int    $limit Limit, 0 for all.
	 * @return int[]
	 */
	protected static function post_ids( $key, $after = 0, $limit = self::BATCH ) {
		global $wpdb;

		$sql = "SELECT DISTINCT pm.post_id FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND pm.post_id > %d AND p.post_status NOT IN ('trash', 'auto-draft', 'inherit') ORDER BY pm.post_id ASC";

		if ( $limit > 0 ) {
			$sql .= ' LIMIT ' . absint( $limit );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Prepared right here; LIMIT is an int.
		return array_map( 'absint', $wpdb->get_col( $wpdb->prepare( $sql, $key, $after ) ) );
	}

	/**
	 * Counts for the start screen.
	 *
	 * @return WP_REST_Response
	 */
	public function summary() {
		return new WP_REST_Response(
			array(
				'total'     => count( self::post_ids( self::FVP_META, 0, 0 ) ),
				'imported'  => count( self::post_ids( self::MARK, 0, 0 ) ),
				'fvpActive' => self::fvp_active(),
			)
		);
	}

	/**
	 * Read-only check of the next batch.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function check( WP_REST_Request $request ) {
		$ids  = self::post_ids( self::FVP_META, (int) $request->get_param( 'after' ) );
		$rows = array_map( array( __CLASS__, 'classify' ), $ids );

		return new WP_REST_Response(
			array(
				'rows' => $rows,
				'next' => $ids ? max( $ids ) : 0,
				'done' => count( $ids ) < self::BATCH,
			)
		);
	}

	/**
	 * Read FVP's data for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return array|null
	 */
	public static function fvp_data( $post_id ) {
		$data = get_post_meta( $post_id, self::FVP_META, true );
		$data = is_string( $data ) ? maybe_unserialize( $data ) : $data;

		return is_array( $data ) ? $data : null;
	}

	/**
	 * Whether the post already has an RSFV video.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function has_rsfv_video( $post_id ) {
		return absint( get_post_meta( $post_id, RSFV_META_KEY, true ) ) > 0 || '' !== trim( (string) get_post_meta( $post_id, RSFV_EMBED_META_KEY, true ) );
	}

	/**
	 * What the import would do for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return array { id, title, type, fvp: { host, value }, set: self|embed|'', value, status: ready|skipped|cant, reason }
	 */
	public static function classify( $post_id ) {
		$post = get_post( $post_id );
		$type = $post ? get_post_type_object( $post->post_type ) : null;
		$data = self::fvp_data( $post_id );
		$row  = array(
			'id'     => (int) $post_id,
			'title'  => $post ? html_entity_decode( get_the_title( $post ), ENT_QUOTES ) : '',
			'type'   => $type ? $type->labels->singular_name : '',
			'fvp'    => array(
				'host'  => '',
				'value' => '',
			),
			'set'    => '',
			'value'  => '',
			'status' => 'cant',
			'reason' => '',
		);

		if ( ! $post || ! $data ) {
			$row['reason'] = __( 'The Featured Video Plus data couldn\'t be read.', 'rsfv' );
			return $row;
		}

		$provider            = isset( $data['provider'] ) ? sanitize_key( $data['provider'] ) : '';
		$full                = isset( $data['full'] ) ? trim( (string) $data['full'] ) : '';
		$row['fvp']['host']  = $provider;
		$row['fvp']['value'] = 'local' === $provider ? wp_basename( $full ) : $full;

		if ( self::has_rsfv_video( $post_id ) ) {
			$row['status'] = 'skipped';
			$row['reason'] = __( 'Already has an RSFV video.', 'rsfv' );
			return $row;
		}

		if ( ! in_array( $post->post_type, get_post_types(), true ) ) {
			$row['reason'] = sprintf(
				/* translators: %s: post type plural name, e.g. Pages. */
				__( 'RSFV is off for %s. Turn it on under Settings › General › Enable Post Types Support.', 'rsfv' ),
				$type ? $type->labels->name : $post->post_type
			);
			return $row;
		}

		if ( 'local' === $provider ) {
			$attachment = isset( $data['id'] ) ? absint( $data['id'] ) : 0;
			$mime       = $attachment ? (string) get_post_mime_type( $attachment ) : '';

			if ( ! $attachment || 0 !== strpos( $mime, 'video/' ) ) {
				$row['reason'] = __( 'The video file is no longer in the Media Library.', 'rsfv' );
				return $row;
			}

			$row['set']    = 'self';
			$row['value']  = (string) $attachment;
			$row['status'] = 'ready';
			return $row;
		}

		if ( isset( $data['valid'] ) && false === $data['valid'] ) {
			$row['reason'] = __( 'Featured Video Plus couldn\'t play this link either. Check it in the post.', 'rsfv' );
			return $row;
		}

		if ( 'raw' === $provider ) {
			$row['reason'] = __( 'It\'s embed code, not a link. Add the video again in RSFV.', 'rsfv' );
			return $row;
		}

		$frontend = Plugin::get_instance()->frontend_provider;
		$embed    = '' === $full || ! $frontend ? false : $frontend->parse_embed_url( $full );

		if ( ! is_array( $embed ) || ! in_array( $embed['host'] ?? '', self::HOSTS, true ) || ! $frontend->generate_embed_url( $full ) ) {
			$row['reason'] = __( 'The link isn\'t from a host RSFV supports (YouTube, Vimeo, Dailymotion, PeerTube, Bunny Stream, Wistia, Loom) or a Media Library file.', 'rsfv' );
			return $row;
		}

		$row['fvp']['host'] = $embed['host'];
		$row['set']         = 'embed';
		$row['value']       = esc_url_raw( $full );
		$row['status']      = 'ready';

		return $row;
	}

	/**
	 * Hash of the three RSFV values, as written.
	 *
	 * @param string $source Source.
	 * @param string $video  Attachment ID or ''.
	 * @param string $embed  Embed URL or ''.
	 * @return string
	 */
	public static function hash( $source, $video, $embed ) {
		return sha1( wp_json_encode( array( (string) $source, (string) $video, (string) $embed ) ) );
	}

	/**
	 * Hash of the RSFV values a post has now.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function current_hash( $post_id ) {
		return self::hash(
			(string) get_post_meta( $post_id, RSFV_SOURCE_META_KEY, true ),
			(string) get_post_meta( $post_id, RSFV_META_KEY, true ),
			(string) get_post_meta( $post_id, RSFV_EMBED_META_KEY, true )
		);
	}

	/**
	 * Import one post.
	 *
	 * @param int $post_id Post ID.
	 * @return array { id, title, status: imported|failed|skipped, reason }
	 */
	public static function import_one( $post_id ) {
		$row = self::classify( $post_id );

		if ( 'ready' !== $row['status'] ) {
			return array(
				'id'     => $row['id'],
				'title'  => $row['title'],
				'status' => 'skipped' === $row['status'] ? 'skipped' : 'failed',
				'reason' => $row['reason'],
			);
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return array(
				'id'     => $row['id'],
				'title'  => $row['title'],
				'status' => 'failed',
				'reason' => __( 'You can\'t edit this post.', 'rsfv' ),
			);
		}

		$video = 'self' === $row['set'] ? $row['value'] : '';
		$embed = 'embed' === $row['set'] ? $row['value'] : '';

		update_post_meta( $post_id, RSFV_SOURCE_META_KEY, $row['set'] );

		if ( '' !== $video ) {
			update_post_meta( $post_id, RSFV_META_KEY, $video );
		}

		if ( '' !== $embed ) {
			update_post_meta( $post_id, RSFV_EMBED_META_KEY, $embed );
		}

		update_post_meta(
			$post_id,
			self::MARK,
			wp_slash(
				wp_json_encode(
					array(
						'from' => 'fvp',
						'hash' => self::current_hash( $post_id ),
					)
				)
			)
		);

		return array(
			'id'     => $row['id'],
			'title'  => $row['title'],
			'status' => 'imported',
			'reason' => '',
		);
	}

	/**
	 * Import a batch.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function import( WP_REST_Request $request ) {
		return new WP_REST_Response( array( 'rows' => array_map( array( __CLASS__, 'import_one' ), (array) $request->get_param( 'ids' ) ) ) );
	}

	/**
	 * Undo one imported post.
	 *
	 * @param int $post_id Post ID.
	 * @return string removed|kept|skipped
	 */
	public static function undo_one( $post_id ) {
		$mark = json_decode( (string) get_post_meta( $post_id, self::MARK, true ), true );

		if ( ! is_array( $mark ) || 'fvp' !== ( $mark['from'] ?? '' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return 'skipped';
		}

		if ( ( $mark['hash'] ?? '' ) !== self::current_hash( $post_id ) ) {
			return 'kept';
		}

		delete_post_meta( $post_id, RSFV_SOURCE_META_KEY );
		delete_post_meta( $post_id, RSFV_META_KEY );
		delete_post_meta( $post_id, RSFV_EMBED_META_KEY );
		delete_post_meta( $post_id, self::MARK );

		return 'removed';
	}

	/**
	 * Undo the next batch of imported posts.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function undo( WP_REST_Request $request ) {
		$ids     = self::post_ids( self::MARK, (int) $request->get_param( 'after' ) );
		$removed = 0;
		$kept    = array();

		foreach ( $ids as $id ) {
			$result = self::undo_one( $id );

			if ( 'removed' === $result ) {
				++$removed;
			} elseif ( 'kept' === $result ) {
				$kept[] = array(
					'id'    => $id,
					'title' => html_entity_decode( get_the_title( $id ), ENT_QUOTES ),
				);
			}
		}

		return new WP_REST_Response(
			array(
				'removed' => $removed,
				'kept'    => $kept,
				'next'    => $ids ? max( $ids ) : 0,
				'done'    => count( $ids ) < self::BATCH,
			)
		);
	}
}
