<?php
/**
 * Featured video abilities for the WordPress Abilities API (WordPress 6.9+).
 *
 * @package RSFV
 */

namespace RSFV;

defined( 'ABSPATH' ) || exit;

use WP_Error;
use WP_Post;
use function RSFV\Settings\get_post_types;

/**
 * Lets AI agents, MCP clients and the REST API read and set featured videos.
 *
 * Five abilities in the `rsfv` category. Each one runs as the signed-in user and checks
 * that user's rights on the post, the same as editing the post by hand.
 *
 * Stored data: the abilities write only the meta keys the Featured Video box already
 * writes (rsfv_source, rsfv_featured_video, rsfv_featured_embed_video, and since 2.1.0 the
 * video details _rsfv_video_name and _rsfv_video_description). Nothing is sent anywhere and
 * no URL is fetched.
 *
 * On WordPress older than 6.9 there is no Abilities API, and this class adds nothing.
 *
 * @since 2.0.0
 */
class Abilities {
	/**
	 * Ability category slug.
	 */
	const CATEGORY = 'rsfv';

	/**
	 * Ability names.
	 */
	const GET_VIDEO     = 'rsfv/get-featured-video';
	const LIST_MISSING  = 'rsfv/list-posts-without-video';
	const SET_VIDEO     = 'rsfv/set-featured-video';
	const REMOVE_VIDEO  = 'rsfv/remove-featured-video';
	const DIAGNOSE      = 'rsfv/diagnose';
	const MAX_PER_PAGE  = 100;
	const MAX_URL_CHARS = 2048;

	/**
	 * Class instance.
	 *
	 * @var Abilities|null
	 */
	protected static $instance;

	/**
	 * Get an instance of class.
	 *
	 * @return Abilities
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
		if ( ! self::is_supported() ) {
			return;
		}

		add_action( 'wp_abilities_api_categories_init', array( $this, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( $this, 'register_abilities' ) );
	}

	/**
	 * Whether this WordPress has the Abilities API (6.9+).
	 *
	 * @return bool
	 */
	public static function is_supported() {
		return function_exists( 'wp_register_ability' ) && function_exists( 'wp_register_ability_category' );
	}

	/**
	 * Ability names, in registration order.
	 *
	 * @return string[]
	 */
	public static function names() {
		return array( self::GET_VIDEO, self::LIST_MISSING, self::SET_VIDEO, self::REMOVE_VIDEO, self::DIAGNOSE );
	}

	/**
	 * Register the category.
	 *
	 * @return void
	 */
	public function register_category() {
		wp_register_ability_category(
			self::CATEGORY,
			array(
				'label'       => __( 'Featured Video', 'rsfv' ),
				'description' => __( 'Read, set and check the featured video of posts and products (Really Simple Featured Video).', 'rsfv' ),
			)
		);
	}

	/**
	 * Register the five abilities.
	 *
	 * @return void
	 */
	public function register_abilities() {
		$post_id_only = array(
			'type'                 => 'object',
			'properties'           => array(
				'post_id' => self::post_id_schema(),
			),
			'required'             => array( 'post_id' ),
			'additionalProperties' => false,
		);

		$this->register(
			self::GET_VIDEO,
			array(
				'label'         => __( 'Get featured video', 'rsfv' ),
				'description'   => __( 'Returns the featured video of one post or product: source (self-hosted file or embed link), attachment ID or embed URL, poster, aspect ratio, and the title and description set for search.', 'rsfv' ),
				'input_schema'  => $post_id_only,
				'output_schema' => self::video_schema(),
				'execute'       => array( $this, 'execute_get' ),
				'permission'    => array( $this, 'can_edit_target' ),
				'annotations'   => array(
					'readonly'    => true,
					'destructive' => false,
					'idempotent'  => true,
				),
			)
		);

		$this->register(
			self::LIST_MISSING,
			array(
				'label'         => __( 'List posts without a featured video', 'rsfv' ),
				'description'   => __( 'Lists posts and products with no featured video, from the post types that have featured videos turned on in RSFV settings. Paged, at most 100 per page.', 'rsfv' ),
				'input_schema'  => array(
					'type'                 => 'object',
					'properties'           => array(
						'post_type' => array(
							'type'        => 'string',
							'description' => __( 'One post type slug, such as product or post. Leave out for all enabled post types.', 'rsfv' ),
							'pattern'     => '^[a-z0-9_-]{1,20}$',
						),
						'page'      => array(
							'type'        => 'integer',
							'description' => __( 'Page number, from 1.', 'rsfv' ),
							'minimum'     => 1,
							'default'     => 1,
						),
						'per_page'  => array(
							'type'        => 'integer',
							'description' => __( 'Results per page, 1 to 100.', 'rsfv' ),
							'minimum'     => 1,
							'maximum'     => self::MAX_PER_PAGE,
							'default'     => 20,
						),
					),
					'additionalProperties' => false,
					'default'              => array(),
				),
				'output_schema' => array(
					'type'       => 'object',
					'properties' => array(
						'posts'       => array(
							'type'  => 'array',
							'items' => array(
								'type'       => 'object',
								'properties' => array(
									'post_id'   => array( 'type' => 'integer' ),
									'title'     => array( 'type' => 'string' ),
									'post_type' => array( 'type' => 'string' ),
									'status'    => array( 'type' => 'string' ),
									'edit_link' => array( 'type' => 'string' ),
								),
							),
						),
						'post_types'  => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
						'page'        => array( 'type' => 'integer' ),
						'per_page'    => array( 'type' => 'integer' ),
						'total'       => array( 'type' => 'integer' ),
						'total_pages' => array( 'type' => 'integer' ),
					),
				),
				'execute'       => array( $this, 'execute_list' ),
				'permission'    => array( $this, 'can_edit_posts' ),
				'annotations'   => array(
					'readonly'    => true,
					'destructive' => false,
					'idempotent'  => true,
				),
			)
		);

		$this->register(
			self::SET_VIDEO,
			array(
				'label'         => __( 'Set featured video', 'rsfv' ),
				'description'   => __( 'Sets the featured video of one post or product. Give post_id and exactly one of: attachment_id (a video in the media library) or url (an https link from YouTube, Vimeo, Dailymotion, Bunny Stream, PeerTube, Loom or Wistia). Replaces the current video. The link is saved as given; nothing is downloaded. Optional video_name and video_description set the title and description used in the video schema for search.', 'rsfv' ),
				'input_schema'  => array(
					'type'                 => 'object',
					'properties'           => array(
						'post_id'           => self::post_id_schema(),
						'attachment_id'     => array(
							'type'        => 'integer',
							'description' => __( 'ID of a video in the media library.', 'rsfv' ),
							'minimum'     => 1,
						),
						'url'               => array(
							'type'        => 'string',
							'description' => __( 'https link to the video on YouTube, Vimeo, Dailymotion, Bunny Stream, PeerTube, Loom or Wistia.', 'rsfv' ),
							'minLength'   => 12,
							'maxLength'   => self::MAX_URL_CHARS,
						),
						'video_name'        => array(
							'type'        => 'string',
							'description' => __( 'Optional. The video title for search (Video details for search). An empty string clears it.', 'rsfv' ),
							'maxLength'   => 1000,
						),
						'video_description' => array(
							'type'        => 'string',
							'description' => __( 'Optional. The video description for search. An empty string clears it.', 'rsfv' ),
							'maxLength'   => 5000,
						),
					),
					'required'             => array( 'post_id' ),
					// Exactly one of attachment_id or url.
					'oneOf'                => array(
						array(
							'type'     => 'object',
							'required' => array( 'attachment_id' ),
						),
						array(
							'type'     => 'object',
							'required' => array( 'url' ),
						),
					),
					'additionalProperties' => false,
				),
				'output_schema' => self::video_schema(),
				'execute'       => array( $this, 'execute_set' ),
				'permission'    => array( $this, 'can_edit_target' ),
				'annotations'   => array(
					'readonly'    => false,
					'destructive' => false,
					'idempotent'  => true,
				),
			)
		);

		$this->register(
			self::REMOVE_VIDEO,
			array(
				'label'         => __( 'Remove featured video', 'rsfv' ),
				'description'   => __( 'Removes the featured video from one post or product. The video file stays in the media library.', 'rsfv' ),
				'input_schema'  => $post_id_only,
				'output_schema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'   => array( 'type' => 'integer' ),
						'removed'   => array(
							'type'        => 'boolean',
							'description' => __( 'True when the post had a video before this call.', 'rsfv' ),
						),
						'has_video' => array( 'type' => 'boolean' ),
					),
				),
				'execute'       => array( $this, 'execute_remove' ),
				'permission'    => array( $this, 'can_edit_target' ),
				'annotations'   => array(
					'readonly'    => false,
					'destructive' => true,
					'idempotent'  => true,
				),
			)
		);

		$this->register(
			self::DIAGNOSE,
			array(
				'label'         => __( 'Diagnose featured video', 'rsfv' ),
				'description'   => __( 'Explains why a featured video may not show on a post: no video saved, its post type is off in RSFV settings, or videos are hidden on single posts. When none applies, the theme may be hiding it: open the post while signed in. If the admin bar shows "Featured video not shown", it lists what to try.', 'rsfv' ),
				'input_schema'  => $post_id_only,
				'output_schema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'      => array( 'type' => 'integer' ),
						'status'       => array(
							'type' => 'string',
							'enum' => array( 'no_video', 'post_type_off', 'hidden_on_single_posts', 'check_page' ),
						),
						'message'      => array( 'type' => 'string' ),
						'has_video'    => array( 'type' => 'boolean' ),
						'post_type'    => array( 'type' => 'string' ),
						'theme_engine' => array( 'type' => 'string' ),
						'fix_url'      => array( 'type' => 'string' ),
					),
				),
				'execute'       => array( $this, 'execute_diagnose' ),
				'permission'    => array( $this, 'can_edit_target' ),
				'annotations'   => array(
					'readonly'    => true,
					'destructive' => false,
					'idempotent'  => true,
				),
			)
		);
	}

	/**
	 * Register one ability with RSFV's shared settings.
	 *
	 * @param string $name Ability name.
	 * @param array  $args Label, description, schemas, callbacks and annotations.
	 * @return void
	 */
	protected function register( $name, array $args ) {
		/**
		 * Filters whether an RSFV ability is offered to clients: the REST API, MCP and AI agents.
		 *
		 * Return false to keep RSFV's abilities on the site but hide them from those clients.
		 *
		 * @since 2.0.0
		 *
		 * @param bool   $public True by default.
		 * @param string $name   Ability name, such as rsfv/set-featured-video.
		 */
		$public = (bool) apply_filters( 'rsfv_abilities_public', true, $name );

		wp_register_ability(
			$name,
			array(
				'label'               => $args['label'],
				'description'         => $args['description'],
				'category'            => self::CATEGORY,
				'input_schema'        => $args['input_schema'],
				'output_schema'       => $args['output_schema'],
				'execute_callback'    => $args['execute'],
				'permission_callback' => $args['permission'],
				'meta'                => array(
					'annotations'  => $args['annotations'],
					'public'       => $public,
					// WordPress 6.9 reads show_in_rest only; later versions take it from public.
					'show_in_rest' => $public,
					// The WordPress MCP adapter lists abilities marked public here.
					'mcp'          => array(
						'public' => $public,
					),
				),
			)
		);
	}

	/**
	 * Schema for a post ID.
	 *
	 * @return array
	 */
	protected static function post_id_schema() {
		return array(
			'type'        => 'integer',
			'description' => __( 'ID of the post or product.', 'rsfv' ),
			'minimum'     => 1,
		);
	}

	/**
	 * Output schema for one post's video.
	 *
	 * @return array
	 */
	protected static function video_schema() {
		return array(
			'type'       => 'object',
			'properties' => array(
				'post_id'           => array( 'type' => 'integer' ),
				'post_type'         => array( 'type' => 'string' ),
				'has_video'         => array( 'type' => 'boolean' ),
				'source'            => array(
					'type'        => 'string',
					'enum'        => array( 'self', 'embed', 'none' ),
					'description' => __( 'self: a file from the media library. embed: a link to a video host. none: no video.', 'rsfv' ),
				),
				'attachment_id'     => array( 'type' => 'integer' ),
				'video_url'         => array( 'type' => 'string' ),
				'embed_url'         => array( 'type' => 'string' ),
				'embed_host'        => array( 'type' => 'string' ),
				'poster_id'         => array( 'type' => 'integer' ),
				'poster_url'        => array( 'type' => 'string' ),
				'aspect'            => array(
					'type'        => 'string',
					'description' => __( 'Sitewide video shape, such as 16:9, 9:16, 1:1, natural (the video\'s own shape) or custom (set in RSFV PRO).', 'rsfv' ),
				),
				'post_type_enabled' => array(
					'type'        => 'boolean',
					'description' => __( 'Whether featured videos are turned on for this post type in RSFV settings.', 'rsfv' ),
				),
				'video_name'        => array(
					'type'        => 'string',
					'description' => __( 'Video title for search, set in Video details for search. Empty: the schema uses the video\'s own title.', 'rsfv' ),
				),
				'video_description' => array(
					'type'        => 'string',
					'description' => __( 'Video description for search. Empty: the schema uses the short description or excerpt.', 'rsfv' ),
				),
			),
		);
	}

	/**
	 * Permission: the user can edit this post, and the post can hold a featured video.
	 *
	 * @param mixed $input Ability input.
	 * @return bool
	 */
	public function can_edit_target( $input = null ) {
		$post = self::target_post( $input );

		return $post instanceof WP_Post && current_user_can( 'edit_post', $post->ID );
	}

	/**
	 * Permission: the user can edit posts.
	 *
	 * @return bool
	 */
	public function can_edit_posts() {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * The post named in the input, when it can hold a featured video.
	 *
	 * @param mixed $input Ability input.
	 * @return WP_Post|null
	 */
	protected static function target_post( $input ) {
		$post_id = is_array( $input ) && isset( $input['post_id'] ) && is_numeric( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
		$post    = $post_id ? get_post( $post_id ) : null;

		if ( ! $post instanceof WP_Post ) {
			return null;
		}

		// Posts and products only; not media, revisions, menus or templates.
		$type = get_post_type_object( $post->post_type );
		if ( ! $type || ! $type->show_ui || in_array( $post->post_type, array( 'attachment', 'revision', 'nav_menu_item', 'wp_block', 'wp_template', 'wp_template_part', 'wp_navigation', 'wp_global_styles', 'wp_font_family', 'wp_font_face' ), true ) ) {
			return null;
		}

		return $post;
	}

	/**
	 * Execute: get the video.
	 *
	 * @param array $input Ability input.
	 * @return array|WP_Error
	 */
	public function execute_get( $input ) {
		$post = self::target_post( $input );

		if ( ! $post ) {
			return self::error( 'rsfv_post_not_found', __( 'Post not found.', 'rsfv' ), 404 );
		}

		return self::describe( $post );
	}

	/**
	 * Execute: list posts without a video.
	 *
	 * @param array|null $input Ability input.
	 * @return array|WP_Error
	 */
	public function execute_list( $input = null ) {
		$input    = is_array( $input ) ? $input : array();
		$page     = isset( $input['page'] ) ? max( 1, absint( $input['page'] ) ) : 1;
		$per_page = isset( $input['per_page'] ) ? min( self::MAX_PER_PAGE, max( 1, absint( $input['per_page'] ) ) ) : 20;
		$enabled  = array_values( array_filter( get_post_types(), 'post_type_exists' ) );

		if ( isset( $input['post_type'] ) && '' !== $input['post_type'] ) {
			$wanted = sanitize_key( $input['post_type'] );
			if ( ! in_array( $wanted, $enabled, true ) ) {
				return self::error(
					'rsfv_post_type_not_enabled',
					/* translators: %s: comma-separated post type slugs. */
					sprintf( __( 'That post type does not have featured videos turned on. Turned on: %s.', 'rsfv' ), implode( ', ', $enabled ) ),
					400
				);
			}
			$enabled = array( $wanted );
		}

		// Only post types this user can edit; only their own posts where they can't edit others'.
		$types     = array();
		$own_posts = false;
		foreach ( $enabled as $slug ) {
			$object = get_post_type_object( $slug );
			if ( ! $object || ! current_user_can( $object->cap->edit_posts ) ) {
				continue;
			}
			$types[] = $slug;
			if ( ! current_user_can( $object->cap->edit_others_posts ) ) {
				$own_posts = true;
			}
		}

		$result = array(
			'posts'       => array(),
			'post_types'  => $types,
			'page'        => $page,
			'per_page'    => $per_page,
			'total'       => 0,
			'total_pages' => 0,
		);

		if ( empty( $types ) ) {
			return $result;
		}

		$args = array(
			'post_type'              => $types,
			'post_status'            => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'posts_per_page'         => $per_page,
			'paged'                  => $page,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'ignore_sticky_posts'    => true,
			'update_post_term_cache' => false,
			// Same rules as Video Tools > Manage, "Without video".
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'meta_query'             => self::without_video_meta_query(),
		);

		if ( $own_posts ) {
			$args['author'] = get_current_user_id();
		}

		$query = new \WP_Query( $args );

		foreach ( $query->posts as $post ) {
			if ( ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}
			$result['posts'][] = array(
				'post_id'   => (int) $post->ID,
				'title'     => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
				'post_type' => $post->post_type,
				'status'    => $post->post_status,
				'edit_link' => admin_url( 'post.php?post=' . $post->ID . '&action=edit' ),
			);
		}

		$result['total']       = (int) $query->found_posts;
		$result['total_pages'] = (int) $query->max_num_pages;

		return $result;
	}

	/**
	 * Execute: set the video.
	 *
	 * @param array $input Ability input.
	 * @return array|WP_Error
	 */
	public function execute_set( $input ) {
		$post = self::target_post( $input );

		if ( ! $post ) {
			return self::error( 'rsfv_post_not_found', __( 'Post not found.', 'rsfv' ), 404 );
		}

		$has_attachment = isset( $input['attachment_id'] );
		$has_url        = isset( $input['url'] );

		if ( $has_attachment === $has_url ) {
			return self::error( 'rsfv_invalid_input', __( 'Give exactly one of attachment_id or url.', 'rsfv' ), 400 );
		}

		if ( $has_attachment ) {
			$attachment_id = absint( $input['attachment_id'] );
			$attachment    = $attachment_id ? get_post( $attachment_id ) : null;

			if ( ! $attachment || 'attachment' !== $attachment->post_type || 0 !== strpos( (string) $attachment->post_mime_type, 'video/' ) ) {
				return self::error( 'rsfv_not_a_video', __( 'That attachment is not a video in the media library.', 'rsfv' ), 400 );
			}

			// Same rule as the Featured Video box: no reading other people's files by ID.
			if ( ! Metabox::can_use_attachment( $post->ID, RSFV_META_KEY, $attachment_id, 'video' ) ) {
				return self::error( 'rsfv_attachment_forbidden', __( 'You can\'t use that video file.', 'rsfv' ), 403 );
			}

			update_post_meta( $post->ID, RSFV_SOURCE_META_KEY, 'self' );
			update_post_meta( $post->ID, RSFV_META_KEY, $attachment_id );
			delete_post_meta( $post->ID, RSFV_EMBED_META_KEY );

			return self::finish_set( $post, $input );
		}

		$url = self::supported_url( $input['url'] );

		if ( is_wp_error( $url ) ) {
			return $url;
		}

		update_post_meta( $post->ID, RSFV_SOURCE_META_KEY, 'embed' );
		update_post_meta( $post->ID, RSFV_EMBED_META_KEY, $url );
		delete_post_meta( $post->ID, RSFV_META_KEY );

		return self::finish_set( $post, $input );
	}

	/**
	 * Save the optional video details, then describe the post.
	 *
	 * @param WP_Post $post  Post.
	 * @param array   $input Ability input.
	 * @return array
	 */
	protected static function finish_set( WP_Post $post, array $input ) {
		$fields = array(
			'video_name'        => array( Video_Details::NAME_KEY, 'sanitize_text_field' ),
			'video_description' => array( Video_Details::DESCRIPTION_KEY, 'sanitize_textarea_field' ),
		);

		foreach ( $fields as $field => list( $key, $sanitize ) ) {
			if ( ! isset( $input[ $field ] ) || ! is_string( $input[ $field ] ) ) {
				continue;
			}
			$value = call_user_func( $sanitize, $input[ $field ] );
			if ( '' === $value ) {
				delete_post_meta( $post->ID, $key );
			} else {
				update_post_meta( $post->ID, $key, $value );
			}
		}

		return self::describe( $post );
	}

	/**
	 * Execute: remove the video.
	 *
	 * @param array $input Ability input.
	 * @return array|WP_Error
	 */
	public function execute_remove( $input ) {
		$post = self::target_post( $input );

		if ( ! $post ) {
			return self::error( 'rsfv_post_not_found', __( 'Post not found.', 'rsfv' ), 404 );
		}

		$had_video = Diagnostics::has_video_meta( $post->ID );

		delete_post_meta( $post->ID, RSFV_SOURCE_META_KEY );
		delete_post_meta( $post->ID, RSFV_META_KEY );
		delete_post_meta( $post->ID, RSFV_EMBED_META_KEY );

		return array(
			'post_id'   => (int) $post->ID,
			'removed'   => $had_video,
			'has_video' => Diagnostics::has_video_meta( $post->ID ),
		);
	}

	/**
	 * Execute: diagnose.
	 *
	 * Server-side checks from 2.0.0's diagnostics. Whether the theme shows the video can
	 * only be seen on the page itself, so that case points to the admin-bar check.
	 *
	 * @param array $input Ability input.
	 * @return array|WP_Error
	 */
	public function execute_diagnose( $input ) {
		$post = self::target_post( $input );

		if ( ! $post ) {
			return self::error( 'rsfv_post_not_found', __( 'Post not found.', 'rsfv' ), 404 );
		}

		$has_video = Diagnostics::has_video_meta( $post->ID );
		$result    = array(
			'post_id'      => (int) $post->ID,
			'has_video'    => $has_video,
			'post_type'    => $post->post_type,
			'theme_engine' => Diagnostics::engine_label(),
			'fix_url'      => '',
		);

		if ( ! $has_video ) {
			return array_merge(
				$result,
				array(
					'status'  => 'no_video',
					'message' => __( 'This post has no featured video. Set one with rsfv/set-featured-video or in the Featured Video box.', 'rsfv' ),
					'fix_url' => admin_url( 'post.php?post=' . $post->ID . '&action=edit' ),
				)
			);
		}

		if ( ! in_array( $post->post_type, get_post_types(), true ) ) {
			$label = get_post_type_object( $post->post_type );
			return array_merge(
				$result,
				array(
					'status'  => 'post_type_off',
					/* translators: %s: post type name, such as Pages. */
					'message' => sprintf( __( 'This post has a video, but featured videos are off for %s in RSFV settings.', 'rsfv' ), $label ? $label->labels->name : $post->post_type ),
					'fix_url' => admin_url( 'admin.php?page=rsfv-settings' ),
				)
			);
		}

		$options = Options::get_instance();

		// The setting covers single posts of any type except products and pages (is_single()).
		if ( ! in_array( $post->post_type, array( 'product', 'page' ), true ) && $options->has( 'blog_single_visibility' ) && ! $options->get( 'blog_single_visibility' ) ) {
			return array_merge(
				$result,
				array(
					'status'  => 'hidden_on_single_posts',
					'message' => __( 'Videos are turned off on single posts in RSFV settings, so single post pages don\'t show the video.', 'rsfv' ),
					'fix_url' => admin_url( 'admin.php?page=rsfv-settings' ),
				)
			);
		}

		return array_merge(
			$result,
			array(
				'status'  => 'check_page',
				'message' => __( 'The video is saved and its post type is on. If it still doesn\'t show, the theme may be hiding it: open the post while signed in. If the admin bar shows "Featured video not shown", it lists what to try.', 'rsfv' ),
				'fix_url' => (string) get_permalink( $post ),
			)
		);
	}

	/**
	 * Check an embed link: https, a supported host and a video ID. No request is made.
	 *
	 * @param mixed $raw Submitted URL.
	 * @return string|WP_Error Clean URL or error.
	 */
	public static function supported_url( $raw ) {
		$url    = is_string( $raw ) ? trim( $raw ) : '';
		$parsed = '' !== $url ? wp_parse_url( $url ) : false;

		$unsupported = self::error(
			'rsfv_unsupported_url',
			__( 'Use an https link to a video on YouTube, Vimeo, Dailymotion, Bunny Stream, PeerTube, Loom or Wistia.', 'rsfv' ),
			400
		);

		if ( ! is_array( $parsed ) || empty( $parsed['scheme'] ) || 'https' !== strtolower( $parsed['scheme'] ) || empty( $parsed['host'] ) ) {
			return $unsupported;
		}

		// No credentials in the link, and no control characters or spaces.
		if ( isset( $parsed['user'] ) || isset( $parsed['pass'] ) || preg_match( '/[\s\x00-\x1f\x7f]/', $url ) ) {
			return $unsupported;
		}

		$clean = esc_url_raw( $url, array( 'https' ) );
		if ( '' === $clean ) {
			return $unsupported;
		}

		$plugin = Plugin::get_instance();
		$data   = ! empty( $plugin->frontend_provider ) ? $plugin->frontend_provider->parse_embed_url( $clean ) : false;

		if ( ! is_array( $data ) || empty( $data['id'] ) ) {
			return $unsupported;
		}

		return $clean;
	}

	/**
	 * Describe a post's video.
	 *
	 * @param WP_Post $post Post.
	 * @return array
	 */
	public static function describe( WP_Post $post ) {
		$source    = (string) get_post_meta( $post->ID, RSFV_SOURCE_META_KEY, true );
		$video_id  = absint( get_post_meta( $post->ID, RSFV_META_KEY, true ) );
		$embed_url = (string) get_post_meta( $post->ID, RSFV_EMBED_META_KEY, true );

		// The player treats a missing source as self-hosted.
		$source    = 'embed' === $source ? 'embed' : 'self';
		$has_video = Diagnostics::has_video_meta( $post->ID );

		$data = array(
			'post_id'           => (int) $post->ID,
			'post_type'         => $post->post_type,
			'has_video'         => $has_video,
			'source'            => $has_video ? $source : 'none',
			'attachment_id'     => 0,
			'video_url'         => '',
			'embed_url'         => '',
			'embed_host'        => '',
			'poster_id'         => 0,
			'poster_url'        => '',
			'aspect'            => self::aspect(),
			'post_type_enabled' => in_array( $post->post_type, get_post_types(), true ),
			'video_name'        => (string) get_post_meta( $post->ID, Video_Details::NAME_KEY, true ),
			'video_description' => (string) get_post_meta( $post->ID, Video_Details::DESCRIPTION_KEY, true ),
		);

		if ( ! $has_video ) {
			return $data;
		}

		if ( 'self' === $source ) {
			$data['attachment_id'] = $video_id;
			$data['video_url']     = (string) wp_get_attachment_url( $video_id );

			$poster_id = absint( get_post_meta( $post->ID, RSFV_POSTER_META_KEY, true ) );
			if ( $poster_id ) {
				$data['poster_id']  = $poster_id;
				$data['poster_url'] = (string) wp_get_attachment_url( $poster_id );
			}
		} else {
			$data['embed_url'] = esc_url_raw( $embed_url );

			$plugin = Plugin::get_instance();
			$parsed = ! empty( $plugin->frontend_provider ) ? $plugin->frontend_provider->parse_embed_url( $embed_url ) : false;
			if ( is_array( $parsed ) && ! empty( $parsed['host'] ) ) {
				$data['embed_host'] = (string) $parsed['host'];
			}
		}

		return $data;
	}

	/**
	 * Sitewide video shape.
	 *
	 * @return string
	 */
	protected static function aspect() {
		$options = Options::get_instance();
		$option  = \RSFV\Product_Video\Aspect_Ratio::OPTION;
		$value   = $options->has( $option ) ? (string) $options->get( $option ) : \RSFV\Product_Video\Aspect_Ratio::default_value();
		$presets = \RSFV\Product_Video\Aspect_Ratio::presets();

		if ( 'default' === $value || '' === $value ) {
			return '16:9';
		}

		if ( 'natural' === $value ) {
			return 'natural';
		}

		if ( isset( $presets[ $value ] ) ) {
			return str_replace( '/', ':', $presets[ $value ] );
		}

		return 'custom';
	}

	/**
	 * Meta query for posts with no featured video (same rules as Video Tools > Manage).
	 *
	 * @return array
	 */
	protected static function without_video_meta_query() {
		return array(
			'relation' => 'OR',
			array(
				'relation' => 'AND',
				array(
					'relation' => 'OR',
					array(
						'key'     => RSFV_SOURCE_META_KEY,
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => RSFV_SOURCE_META_KEY,
						'value'   => 'embed',
						'compare' => '!=',
					),
				),
				array(
					'relation' => 'OR',
					array(
						'key'     => RSFV_META_KEY,
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => RSFV_META_KEY,
						'value'   => array( '', '0' ),
						'compare' => 'IN',
					),
				),
			),
			array(
				'relation' => 'AND',
				array(
					'key'   => RSFV_SOURCE_META_KEY,
					'value' => 'embed',
				),
				array(
					'relation' => 'OR',
					array(
						'key'     => RSFV_EMBED_META_KEY,
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'   => RSFV_EMBED_META_KEY,
						'value' => '',
					),
				),
			),
		);
	}

	/**
	 * Error with an HTTP status.
	 *
	 * @param string $code    Error code.
	 * @param string $message Message.
	 * @param int    $status  HTTP status.
	 * @return WP_Error
	 */
	protected static function error( $code, $message, $status ) {
		return new WP_Error( $code, $message, array( 'status' => $status ) );
	}
}
