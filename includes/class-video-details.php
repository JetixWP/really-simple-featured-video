<?php
/**
 * Video details for search: the VideoObject title and description, and the "Write video details" button.
 *
 * @package RSFV
 */

namespace RSFV;

defined( 'ABSPATH' ) || exit;

use RSFV\Embeds\Meta_Cache;
use WP_Error;
use WP_Post;
use WP_REST_Request;
use WP_REST_Server;
use function RSFV\Settings\get_post_types;

/**
 * Two fields in the Featured Video box set the video's name and description in the schema.
 *
 * "Write video details" drafts both with the AI provider the site owner connected in
 * WordPress (core AI client, WordPress 7.0+). It sends only the title, the short description
 * or excerpt and the video title, and only on click. The draft is shown first; it goes into
 * the fields when the editor clicks Keep and is saved with the post. RSFV stores no AI keys.
 *
 * Stored: _rsfv_video_name and _rsfv_video_description (post meta).
 *
 * @since 2.1.0
 */
class Video_Details {
	/**
	 * Meta keys.
	 */
	const NAME_KEY        = '_rsfv_video_name';
	const DESCRIPTION_KEY = '_rsfv_video_description';

	/**
	 * Script and style handle.
	 */
	const HANDLE = 'rsfv-video-details';

	/**
	 * Draft limits (a design choice, so the draft reads well in the box; not a Google rule).
	 */
	const TITLE_MAX       = 70;
	const DESCRIPTION_MAX = 160;
	const SOURCE_MAX      = 600;

	/**
	 * Class instance.
	 *
	 * @var Video_Details|null
	 */
	protected static $instance;

	/**
	 * Get an instance of class.
	 *
	 * @return Video_Details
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
		add_action( 'init', array( $this, 'register_meta' ) );
		add_action( 'rsfv_metabox_after_source', array( $this, 'render_section' ), 20 );
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register both meta keys for every post type.
	 *
	 * @return void
	 */
	public function register_meta() {
		// Whoever can edit the post can edit its video details.
		$auth = static function ( $allowed, $meta_key, $post_id, $user_id = 0 ) {
			return $user_id ? user_can( $user_id, 'edit_post', $post_id ) : current_user_can( 'edit_post', $post_id );
		};

		register_post_meta(
			'',
			self::NAME_KEY,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => $auth,
			)
		);

		register_post_meta(
			'',
			self::DESCRIPTION_KEY,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_textarea_field',
				'auth_callback'     => $auth,
			)
		);
	}

	/**
	 * Whether the section shows for a post: it has a featured video and RSFV prints the schema.
	 *
	 * @param WP_Post $post Post.
	 * @return bool
	 */
	public static function shows_section( WP_Post $post ) {
		return Meta_Cache::current_video( $post->ID )
			&& in_array( $post->post_type, get_post_types(), true )
			&& Video_Schema::is_enabled()
			&& '' === Video_Schema::other_schema_plugin();
	}

	/**
	 * Whether "Write video details" can run for this user and post.
	 *
	 * Needs WordPress's AI support (7.0+) and a connected provider that writes text.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function can_write( $post_id ) {
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return false;
		}

		$available = function_exists( 'wp_supports_ai' ) && function_exists( 'wp_ai_client_prompt' ) && wp_supports_ai() && true === wp_ai_client_prompt( 'x' )->is_supported_for_text_generation();

		/**
		 * Filters whether the "Write video details" button shows.
		 *
		 * @since 2.1.0
		 *
		 * @param bool $available True when WordPress supports AI and a provider can write text.
		 * @param int  $post_id   Post ID.
		 */
		return (bool) apply_filters( 'rsfv_write_video_details_available', $available, $post_id );
	}

	/**
	 * "short description" on products, "excerpt" elsewhere.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	protected static function source_word( WP_Post $post ) {
		return 'product' === $post->post_type ? __( 'short description', 'rsfv' ) : __( 'excerpt', 'rsfv' );
	}

	/**
	 * Print the section at the end of the Featured Video box.
	 *
	 * @param WP_Post $post Post being edited.
	 * @return void
	 */
	public function render_section( $post ) {
		if ( ! $post instanceof WP_Post || ! self::shows_section( $post ) ) {
			return;
		}

		$cache       = Meta_Cache::get( $post->ID );
		$cache       = is_array( $cache ) ? $cache : array();
		$name        = (string) get_post_meta( $post->ID, self::NAME_KEY, true );
		$description = (string) get_post_meta( $post->ID, self::DESCRIPTION_KEY, true );
		$source      = self::source_word( $post );
		$can_write   = self::can_write( $post->ID );

		wp_enqueue_style( self::HANDLE, RSFV_PLUGIN_URL . 'assets/css/rsfv-video-details.css', array(), RSFV_VERSION );

		// The block editor needs the script even without AI: it marks the post changed when the fields are typed in.
		$screen       = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$block_editor = $screen && method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor();

		if ( $can_write || $block_editor ) {
			wp_enqueue_script( self::HANDLE, RSFV_PLUGIN_URL . 'assets/js/rsfv-video-details.js', $can_write ? array( 'wp-api-fetch', 'wp-a11y' ) : array(), RSFV_VERSION, true );
			wp_localize_script( self::HANDLE, 'rsfvVideoDetails', $can_write ? self::script_data( $post ) : array( 'canWrite' => false ) );
		}
		?>
		<div class="rsfv-details" data-post-id="<?php echo esc_attr( $post->ID ); ?>">
			<span class="rsfv-details__label" id="rsfv-details-label"><?php esc_html_e( 'Video details for search', 'rsfv' ); ?></span>
			<p class="description">
				<?php
				/* translators: %s: "short description" on products, "excerpt" on other post types. */
				echo esc_html( sprintf( __( 'Google may show these in video results. Leave them empty to use the video\'s own title and the %s.', 'rsfv' ), $source ) );
				?>
			</p>
			<div class="rsfv-details__field">
				<label for="rsfv-video-name"><?php esc_html_e( 'Title', 'rsfv' ); ?></label>
				<input type="text" class="widefat" id="rsfv-video-name" name="<?php echo esc_attr( self::NAME_KEY ); ?>" value="<?php echo esc_attr( $name ); ?>" placeholder="<?php echo esc_attr( wp_html_excerpt( Video_Schema::fallback_name( $post, $cache ), 40, '…' ) ); ?>" />
			</div>
			<div class="rsfv-details__field">
				<label for="rsfv-video-description"><?php esc_html_e( 'Description', 'rsfv' ); ?></label>
				<textarea class="widefat" rows="3" id="rsfv-video-description" name="<?php echo esc_attr( self::DESCRIPTION_KEY ); ?>" placeholder="<?php echo esc_attr( wp_html_excerpt( Video_Schema::fallback_description( $post, $cache ), 60, '…' ) ); ?>"><?php echo esc_textarea( $description ); ?></textarea>
			</div>
			<?php if ( $can_write ) : ?>
				<div class="rsfv-details__write">
					<button type="button" class="button rsfv-details__button"><?php esc_html_e( 'Write video details', 'rsfv' ); ?></button>
					<p class="description rsfv-details__help">
						<?php
						/* translators: %s: "short description" on products, "excerpt" on other post types. */
						echo esc_html( sprintf( __( 'Drafts both fields with your site\'s AI provider from the title, %s and video title. Nothing changes until you click Keep.', 'rsfv' ), $source ) );
						?>
					</p>
				</div>
				<div class="rsfv-details__slot"></div>
				<div class="screen-reader-text rsfv-details__live" role="status" aria-live="polite"></div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Strings and settings for the script.
	 *
	 * @param WP_Post $post Post.
	 * @return array
	 */
	protected static function script_data( WP_Post $post ) {
		$admin = current_user_can( 'manage_options' );

		return array(
			'canWrite'  => true,
			'path'      => '/rsfv/v1/video-details/draft',
			'postId'    => $post->ID,
			'timeoutMs' => 30000,
			'connect'   => $admin ? admin_url( 'options-connectors.php' ) : '',
			'i18n'      => array(
				'write'         => __( 'Write video details', 'rsfv' ),
				'writing'       => __( 'Writing…', 'rsfv' ),
				'writingLive'   => __( 'Writing video details…', 'rsfv' ),
				'retry'         => __( 'Try again', 'rsfv' ),
				'draft'         => __( 'Draft', 'rsfv' ),
				'hintEmpty'     => __( 'Check it before you keep it.', 'rsfv' ),
				'hintReplace'   => __( 'Keep replaces the title and description above.', 'rsfv' ),
				'title'         => __( 'Title', 'rsfv' ),
				'description'   => __( 'Description', 'rsfv' ),
				'keep'          => __( 'Keep', 'rsfv' ),
				'discard'       => __( 'Discard', 'rsfv' ),
				'ready'         => __( 'Draft ready.', 'rsfv' ),
				'kept'          => __( 'Added to the fields. Save the post to apply them.', 'rsfv' ),
				'discarded'     => __( 'Draft discarded.', 'rsfv' ),
				'noProvider'    => __( 'No AI provider is connected.', 'rsfv' ),
				/* translators: %s: link to Settings > Connectors. */
				'connectAdmin'  => __( 'Connect one in %s, then try again.', 'rsfv' ),
				'connectLabel'  => __( 'Settings › Connectors', 'rsfv' ),
				'connectOthers' => __( 'Ask a site admin to connect one in Settings › Connectors.', 'rsfv' ),
				'failed'        => __( 'Couldn\'t write the details.', 'rsfv' ),
				'nothing'       => __( 'Add a title first, so there\'s something to write from.', 'rsfv' ),
				'reasons'       => array(
					'network'  => __( 'The AI provider didn\'t respond. Try again in a moment.', 'rsfv' ),
					'denied'   => $admin
						? __( 'The AI provider turned the request down. Check its connection in Settings › Connectors.', 'rsfv' )
						: __( 'The AI provider turned the request down. Ask a site admin to check its connection.', 'rsfv' ),
					'limit'    => __( 'The AI provider\'s limit was reached. Try again later.', 'rsfv' ),
					'upstream' => __( 'The AI provider had a problem. Try again in a moment.', 'rsfv' ),
					'unusable' => __( 'The answer couldn\'t be used. Try again.', 'rsfv' ),
					'other'    => __( 'Something went wrong. Try again.', 'rsfv' ),
				),
			),
		);
	}

	/**
	 * REST route for the draft.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			'rsfv/v1',
			'/video-details/draft',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'rest_draft' ),
				'permission_callback' => array( $this, 'rest_permission' ),
				'args'                => array(
					'post_id' => array(
						'required'          => true,
						'type'              => 'integer',
						'minimum'           => 1,
						'sanitize_callback' => 'absint',
					),
					'title'   => array(
						'type'              => 'string',
						'maxLength'         => 1000,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'excerpt' => array(
						'type'              => 'string',
						'maxLength'         => 5000,
						'sanitize_callback' => 'sanitize_textarea_field',
					),
				),
			)
		);
	}

	/**
	 * Permission: the user can edit the post.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function rest_permission( $request ) {
		$post_id = absint( $request->get_param( 'post_id' ) );

		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error( 'rest_forbidden', __( 'You can\'t edit this post.', 'rsfv' ), array( 'status' => rest_authorization_required_code() ) );
		}

		return true;
	}

	/**
	 * Draft the title and description. Writes nothing.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function rest_draft( $request ) {
		$post = get_post( absint( $request->get_param( 'post_id' ) ) );

		if ( ! $post instanceof WP_Post ) {
			return self::failure( 'rsfv_post_not_found', 'other', 404 );
		}

		if ( ! self::can_write( $post->ID ) ) {
			return self::failure( 'rsfv_no_provider', 'no_provider', 400 );
		}

		// Unsaved edits on screen win over saved values: the editor drafts from what they see.
		$title   = null !== $request->get_param( 'title' ) ? (string) $request->get_param( 'title' ) : null;
		$excerpt = null !== $request->get_param( 'excerpt' ) ? (string) $request->get_param( 'excerpt' ) : null;
		$inputs  = self::inputs( $post, $title, $excerpt );

		if ( '' === $inputs['title'] && '' === $inputs['text'] && '' === $inputs['video_title'] ) {
			return self::failure( 'rsfv_nothing_to_write', 'nothing', 400 );
		}

		return self::draft( $post, $inputs );
	}

	/**
	 * What goes to the provider: title, short description or excerpt, video title. Nothing else.
	 *
	 * @param WP_Post     $post    Post.
	 * @param string|null $title   Title on screen, or null for the saved one.
	 * @param string|null $excerpt Short description or excerpt on screen, or null for the saved one.
	 * @return array { title, text, video_title }
	 */
	public static function inputs( WP_Post $post, $title = null, $excerpt = null ) {
		$cache = Meta_Cache::get( $post->ID );
		$video = Meta_Cache::current_video( $post->ID );

		$video_title = is_array( $cache ) && ! empty( $cache['title'] ) ? (string) $cache['title'] : '';
		if ( '' === $video_title && $video && 'self' === $video['source'] ) {
			$video_title = get_the_title( (int) $video['value'] );
		}

		$clean = static function ( $text, $max ) {
			$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' ) ) ) );
			return self::cut( $text, $max );
		};

		return array(
			'title'       => $clean( null !== $title ? $title : $post->post_title, 200 ),
			'text'        => $clean( null !== $excerpt ? $excerpt : $post->post_excerpt, self::SOURCE_MAX ),
			'video_title' => $clean( $video_title, 200 ),
		);
	}

	/**
	 * Ask the provider and clean the answer.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $inputs From inputs().
	 * @return array|WP_Error { title, description }
	 */
	public static function draft( WP_Post $post, array $inputs ) {
		$instruction = self::instruction( $post );
		$prompt      = (string) wp_json_encode(
			array(
				'type'        => 'product' === $post->post_type ? 'product' : 'post',
				'title'       => $inputs['title'],
				'product' === $post->post_type ? 'short_description' : 'excerpt' => $inputs['text'],
				'video_title' => $inputs['video_title'],
			),
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		);

		/**
		 * Short-circuits the AI request, for tests or a custom writer.
		 *
		 * Return the provider's raw answer as a string, or a WP_Error. Null runs the request.
		 *
		 * @since 2.1.0
		 *
		 * @param string|WP_Error|null $answer      Null by default.
		 * @param array                $inputs      Title, text and video title sent.
		 * @param string               $instruction System instruction.
		 * @param WP_Post              $post        Post.
		 */
		$answer = apply_filters( 'rsfv_write_video_details_pre_draft', null, $inputs, $instruction, $post );

		if ( null === $answer ) {
			$answer = wp_ai_client_prompt( $prompt )->using_system_instruction( $instruction )->generate_text();
		}

		if ( is_wp_error( $answer ) ) {
			return self::failure( 'rsfv_ai_failed', self::reason( $answer ), 502 );
		}

		$parsed = self::parse( (string) $answer );

		if ( ! $parsed ) {
			return self::failure( 'rsfv_ai_failed', 'unusable', 502 );
		}

		return $parsed;
	}

	/**
	 * System instruction.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	protected static function instruction( WP_Post $post ) {
		// Only "post" or "product" goes out, as the privacy note says; never a custom post type's name.
		$type   = 'product' === $post->post_type ? 'product' : 'post';
		$source = 'product' === $type ? 'short_description' : 'excerpt';

		return implode(
			"\n",
			array(
				'You write the title and description of a video for search engines\' video results.',
				'The input is JSON with the ' . $type . '\'s title, its ' . $source . ' and the video\'s own title.',
				'Use only facts stated in the input. Do not add claims, prices, discounts, urgency words, emoji or hashtags.',
				'Do not start with "In this video". Do not wrap the text in quotes.',
				'Write in the language of the locale ' . get_locale() . '.',
				'title: up to ' . self::TITLE_MAX . ' characters, says what the video shows.',
				'description: one or two sentences, up to ' . self::DESCRIPTION_MAX . ' characters.',
				'Answer with JSON only: {"title": "...", "description": "..."}',
			)
		);
	}

	/**
	 * Parse and clean the answer: strip tags, collapse spaces, cut at the limits on a word boundary.
	 *
	 * @param string $answer Raw answer.
	 * @return array|null { title, description }, or null when it can't be used.
	 */
	public static function parse( $answer ) {
		// Models sometimes wrap JSON in a code fence or a sentence; take the first object.
		if ( ! preg_match( '/\{.*\}/s', $answer, $match ) ) {
			return null;
		}

		$data = json_decode( $match[0], true );

		if ( ! is_array( $data ) || ! isset( $data['title'], $data['description'] ) || ! is_string( $data['title'] ) || ! is_string( $data['description'] ) ) {
			return null;
		}

		$clean = static function ( $text, $max ) {
			$text = wp_strip_all_tags( $text );
			$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
			// One pair of quotes around the whole text.
			$text = trim( preg_replace( '/^(["\'“”‘’])(.*)\1$/u', '$2', $text ) );
			$text = trim( preg_replace( '/^["“](.*)["”]$/u', '$1', $text ) );
			return self::cut( $text, $max );
		};

		$title       = sanitize_text_field( $clean( $data['title'], self::TITLE_MAX ) );
		$description = sanitize_textarea_field( $clean( $data['description'], self::DESCRIPTION_MAX ) );

		if ( '' === $title || '' === $description ) {
			return null;
		}

		return array(
			'title'       => $title,
			'description' => $description,
		);
	}

	/**
	 * Cut text at a word boundary.
	 *
	 * @param string $text Text.
	 * @param int    $max  Max characters.
	 * @return string
	 */
	public static function cut( $text, $max ) {
		if ( mb_strlen( $text ) <= $max ) {
			return $text;
		}

		$cut   = mb_substr( $text, 0, $max + 1 );
		$space = mb_strrpos( $cut, ' ' );
		$cut   = false !== $space && $space > $max / 2 ? mb_substr( $cut, 0, $space ) : mb_substr( $text, 0, $max );

		return rtrim( $cut, " \t,;:-–—" );
	}

	/**
	 * Reason key for a core AI client error.
	 *
	 * @param WP_Error $error Error.
	 * @return string network|denied|limit|upstream|no_provider|other
	 */
	public static function reason( WP_Error $error ) {
		$data   = $error->get_error_data();
		$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 0;

		switch ( $error->get_error_code() ) {
			case 'prompt_network_error':
				return 'network';
			case 'prompt_client_error':
				if ( 401 === $status || 403 === $status ) {
					return 'denied';
				}
				return 429 === $status ? 'limit' : 'other';
			case 'prompt_token_limit_reached':
				return 'limit';
			case 'prompt_upstream_server_error':
				return 'upstream';
			case 'prompt_prevented':
				return 'no_provider';
		}

		return 'other';
	}

	/**
	 * Error with a reason key for the script.
	 *
	 * @param string $code   Code.
	 * @param string $reason Reason key.
	 * @param int    $status HTTP status.
	 * @return WP_Error
	 */
	protected static function failure( $code, $reason, $status ) {
		return new WP_Error(
			$code,
			$reason,
			array(
				'status' => $status,
				'reason' => $reason,
			)
		);
	}
}
