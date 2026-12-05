<?php
/**
 * Metabox handler.
 *
 * @package RSFV
 */

namespace RSFV;

use function RSFV\Settings\get_post_types;
use function RSFV\Settings\get_video_controls;

/**
 * Class Metabox
 */
class Metabox {
	/**
	 * Class instance.
	 *
	 * @var $instance
	 */
	protected static $instance;

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Adding meta box for featured video.
		add_action( 'add_meta_boxes', array( $this, 'add_metabox' ) );

		// Loading Admin scripts here.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

		// Saving post by updating "featured_video_uploading" meta key.
		add_action( 'save_post', array( $this, 'save_video' ), 10, 1 );

		// Attachment IDs in these keys get resolved to file URLs, so the Custom Fields box needs the same limit as the media picker.
		add_filter( 'auth_post_meta_' . RSFV_META_KEY, array( $this, 'can_edit_attachment_meta' ), 10, 4 );
		add_filter( 'auth_post_meta_' . RSFV_POSTER_META_KEY, array( $this, 'can_edit_attachment_meta' ), 10, 4 );

		// Allows display property at style attribute for wp_kses.
		add_filter(
			'safe_style_css',
			function ( $styles ) {
				$styles[] = 'display';
				return $styles;
			}
		);
	}

	/**
	 * Get an instance of class.
	 *
	 * @return Metabox
	 */
	public static function get_instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Limit Custom Fields edits of attachment meta to people who can use the media library.
	 *
	 * @param bool   $allowed  Whether the user can edit this meta.
	 * @param string $meta_key Meta key.
	 * @param int    $post_id  Post ID.
	 * @param int    $user_id  User ID.
	 *
	 * @return bool
	 */
	public function can_edit_attachment_meta( $allowed, $meta_key, $post_id, $user_id ) {
		return $allowed && user_can( $user_id, 'upload_files' );
	}

	/**
	 * Whether the current user can set an attachment as a post's video or poster.
	 *
	 * Without this anyone who can edit a post could read the file URL of any
	 * attachment by ID. A value that is already stored stays allowed, so posts keep
	 * saving whatever they hold today.
	 *
	 * @since 1.2.0
	 *
	 * @param int        $post_id       Post being edited.
	 * @param string     $meta_key      Meta key the ID is stored in.
	 * @param int|string $attachment_id Submitted attachment ID.
	 * @param string     $type          Expected type, video or image.
	 *
	 * @return bool
	 */
	public static function can_use_attachment( $post_id, $meta_key, $attachment_id, $type ) {
		$attachment_id = absint( $attachment_id );

		if ( ! $attachment_id || absint( get_post_meta( $post_id, $meta_key, true ) ) === $attachment_id ) {
			return true;
		}

		$attachment = get_post( $attachment_id );

		// The media library shows inherit status files to anyone with upload_files.
		$allowed = $attachment
			&& 'attachment' === $attachment->post_type
			&& 0 === strpos( (string) $attachment->post_mime_type, $type . '/' )
			&& ( current_user_can( 'read_post', $attachment_id ) || ( current_user_can( 'upload_files' ) && 'inherit' === $attachment->post_status ) );

		/**
		 * Filters whether an attachment can be set as a post's video or poster.
		 *
		 * For plugins that serve media from another site, where the ID has no local attachment.
		 *
		 * @since 1.2.0
		 *
		 * @param bool   $allowed       Whether the current user can use the attachment.
		 * @param int    $attachment_id Attachment ID.
		 * @param int    $post_id       Post being edited.
		 * @param string $type          Expected type, video or image.
		 */
		return (bool) apply_filters( 'rsfv_can_use_attachment', $allowed, $attachment_id, $post_id, $type );
	}

	/**
	 * Register Featured Video metabox.
	 *
	 * @return void
	 */
	public function add_metabox() {
		// Get enabled post types.
		$post_types = get_post_types();
		if ( ! empty( $post_types ) ) {
			add_meta_box( 'featured-video', __( 'Featured Video', 'rsfv' ), array( $this, 'upload_video' ), $post_types, 'side', 'low' );
		}
	}

	/**
	 * Enqueues scripts required for media uploader.
	 *
	 * @retun void
	 */
	public function enqueue_scripts() {
		global $pagenow;

		if ( 'post.php' === $pagenow || 'post-new.php' === $pagenow ) {
			// Enqueue all necessary WP Media APIs.
			wp_enqueue_media();
			// Enqueue plugin script.
			wp_enqueue_script( 'rsfv_custom_script', RSFV_PLUGIN_URL . 'assets/js/rsfv-media.js', array( 'jquery' ), RSFV_VERSION, true );

			wp_localize_script(
				'rsfv_custom_script',
				'RSFV',
				array(
					'uploader_title'    => __( 'Insert Video', 'rsfv' ),
					'uploader_btn_text' => __( 'Use this video', 'rsfv' ),
					'meta_poster_key'   => RSFV_POSTER_META_KEY,
				)
			);
		}
	}


	/**
	 * Uploads the video.
	 *
	 * @param object $post Post object which holds post data.
	 * @return void
	 */
	public function upload_video( $post ) {

		// Generate nonce field.
		wp_nonce_field( 'rsfv_inner_custom_box', 'rsfv_inner_custom_box_nonce' );

		// What was saved when this screen opened, so saving it later doesn't
		// undo a video set meanwhile somewhere else (Video Studio, Video
		// Tools, another tab).
		foreach ( self::loaded_keys() as $rsfv_field => $rsfv_key ) {
			printf(
				'<input type="hidden" name="rsfv_loaded[%1$s]" value="%2$s" />',
				esc_attr( $rsfv_field ),
				esc_attr( (string) get_post_meta( $post->ID, $rsfv_key, true ) )
			);
		}

		// Get the meta value of video source.
		$video_source = get_post_meta( $post->ID, RSFV_SOURCE_META_KEY, true );
		$video_source = $video_source ? $video_source : 'self';

		// Get the meta value of video attachment.
		$video_id = get_post_meta( $post->ID, RSFV_META_KEY, true );

		// Get the meta value of video embed url.
		$embed_url = get_post_meta( $post->ID, RSFV_EMBED_META_KEY, true );

		$image     = ' button">' . __( 'Upload Video', 'rsfv' );
		$display   = 'none';
		$video_url = wp_get_attachment_url( $video_id );

		$video_controls = get_video_controls();

		// Get autoplay option.
		$is_autoplay = ( is_array( $video_controls ) && isset( $video_controls['autoplay'] ) ) && $video_controls['autoplay'];
		$is_autoplay = $is_autoplay ? 'autoplay' : '';

		// Get loop option.
		$is_loop = ( is_array( $video_controls ) && isset( $video_controls['loop'] ) ) && $video_controls['loop'];
		$is_loop = $is_loop ? 'loop' : '';

		// Get mute option.
		$is_muted = ( is_array( $video_controls ) && isset( $video_controls['mute'] ) ) && $video_controls['mute'];
		$is_muted = $is_muted ? 'muted' : '';

		// Get PictureInPicture option.
		$is_pip = ( is_array( $video_controls ) && isset( $video_controls['pip'] ) ) && $video_controls['pip'];
		$is_pip = $is_pip ? 'autopictureinpicture' : 'disablepictureinpicture';

		// Get video controls option.
		$has_controls = ( is_array( $video_controls ) && isset( $video_controls['controls'] ) ) && $video_controls['controls'];
		$has_controls = $has_controls ? 'controls' : '';

		if ( $video_url ) {
			$image   = '"><video src="' . esc_url( $video_url ) . '" style="max-width:95%;display:block;" ' . esc_attr( $has_controls ) . ' ' . esc_attr( $is_autoplay ) . ' ' . esc_attr( $is_loop ) . ' ' . esc_attr( $is_muted ) . ' ' . esc_attr( $is_pip ) . '></video>';
			$display = 'inline-block';
		}

		$poster_html = '';
		if ( 'self' === $video_source ) {
			$poster_id  = get_post_meta( $post->ID, RSFV_POSTER_META_KEY, true );
			$poster_url = $poster_id ? wp_get_attachment_image_url( $poster_id, 'medium' ) : '';
			$style_img  = $poster_url ? 'display:block;' : 'display:none;';
			$style_btn  = $poster_url ? 'display:inline-block;' : 'display:none;';

			$poster_html  = '<div class="rsfv-poster" style="padding:10px 0;">';
			$poster_html .= sprintf(
				'<img id="rsfv-poster-preview" src="%1$s" style="max-width:95%%;%2$s" />',
				esc_url( $poster_url ),
				esc_attr( $style_img )
			);
			$poster_html .= sprintf(
				'<input type="hidden" name="%1$s" id="%1$s" value="%2$s" />',
				RSFV_POSTER_META_KEY,
				esc_attr( $poster_id )
			);
			$poster_html .= sprintf(
				'<a href="#" class="button rsfv-set-poster">%s</a> ',
				__( 'Set Poster Image', 'rsfv' )
			);
			$poster_html .= sprintf(
				'<a href="#" class="button rsfv-remove-poster" style="%s">%s</a>',
				esc_attr( $style_btn ),
				__( 'Remove Poster', 'rsfv' )
			);
			$poster_html .= '</div>';
		}

		$uploader_markup = sprintf(
			'<div class="rsfv-self"><a href="#" class="rsfv-upload-video-btn%1$s</a><input type="hidden" name="%2$s" id="%2$s" value="%3$s" /><a href="#" class="remove-video" style="display:%4$s;">%5$s</a>%6$s</div>',
			$image,
			RSFV_META_KEY,
			esc_attr( $video_id ),
			esc_attr( $display ),
			__( 'Remove Video', 'rsfv' ),
			$poster_html
		);

		$embed_markup = sprintf(
			'<div class="rsfv-embed"><input type="url" name="%1$s" id="%1$s" value="%2$s" placeholder="%3$s" /><span><br><br>%4$s</span></div>',
			RSFV_EMBED_META_KEY,
			esc_attr( $embed_url ),
			__( 'Video url goes here', 'rsfv' ),
			__( 'Directly copy &amp; paste video urls from YouTube, Vimeo, Dailymotion, PeerTube, Bunny Stream, Wistia &amp; Loom.', 'rsfv' )
		);

		$self_input = sprintf(
			'<div class="rsfv-radio-wrap"><input type="radio" id="self" name="%1$s" value="self" %2$s><label for="self">%3$s</label></div>%4$s',
			RSFV_SOURCE_META_KEY,
			checked( 'self', $video_source, false ),
			__( 'Self', 'rsfv' ),
			$uploader_markup
		);

		$embed_input = sprintf(
			'<div class="rsfv-radio-wrap"><input type="radio" id="embed" name="%1$s" value="embed" %2$s><label for="embed">%3$s</label></div>%4$s',
			RSFV_SOURCE_META_KEY,
			checked( 'embed', $video_source, false ),
			__( 'Embed', 'rsfv' ),
			$embed_markup
		);

		$select_source = sprintf(
			'<div><p>%1$s</p>%2$s%3$s<p><a href="%4$s">%5$s</a></p></div>',
			__( 'Please select a video source', 'rsfv' ),
			$self_input,
			$embed_input,
			get_admin_url() . 'admin.php?page=rsfv-tools#manage',
			__( 'Set & Manage Videos from One Place', 'rsfv' ),
		);

		$styles = '<style>.rsfv-self, .rsfv-embed { padding: 10px 0; } .remove-video { margin-top: 6px; } .rsfv-poster { margin: 8px 0 !important; } .rsfv-set-poster { margin: 4px 0 !important; }</style>';

		echo wp_kses( $select_source, $this->get_allowed_html() );
		echo wp_kses( $styles, $this->get_allowed_html() );

		/**
		 * Fires after the video source fields in the Featured Video box.
		 *
		 * @since 1.0.0
		 *
		 * @param \WP_Post $post Post being edited.
		 */
		do_action( 'rsfv_metabox_after_source', $post );
	}

	/**
	 * Saves selected video.
	 *
	 * @param string $post_id Holds post id.
	 * @return string
	 */
	public function save_video( $post_id ) {
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return $post_id;
		}

		$nonce = isset( $_POST['rsfv_inner_custom_box_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['rsfv_inner_custom_box_nonce'] ) ) : '';

		// Check if nonce is set.
		if ( empty( $nonce ) ) {
			return $post_id;
		}

		// Verify that the nonce is valid.
		if ( ! wp_verify_nonce( $nonce, 'rsfv_inner_custom_box' ) ) {
			return $post_id;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return $post_id;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per field below.
		$loaded = isset( $_POST['rsfv_loaded'] ) && is_array( $_POST['rsfv_loaded'] ) ? wp_unslash( $_POST['rsfv_loaded'] ) : null;

		if ( isset( $_POST[ RSFV_SOURCE_META_KEY ] ) ) {
			$source = sanitize_key( wp_unslash( $_POST[ RSFV_SOURCE_META_KEY ] ) );
			$source = in_array( $source, array( 'self', 'embed' ), true ) ? $source : 'self';
			// The box shows Self when no source was saved yet.
			$shown = isset( $loaded['source'] ) && '' !== $loaded['source'] ? sanitize_key( $loaded['source'] ) : 'self';
			if ( ! self::changed_elsewhere( $post_id, 'source', $loaded, $source, $shown ) ) {
				update_post_meta( $post_id, RSFV_SOURCE_META_KEY, $source );
			}
		}

		if ( isset( $_POST[ RSFV_META_KEY ] ) ) {
			$video_id = absint( wp_unslash( $_POST[ RSFV_META_KEY ] ) );
			$shown    = isset( $loaded['video'] ) ? absint( $loaded['video'] ) : 0;
			if ( ! self::changed_elsewhere( $post_id, 'video', $loaded, $video_id, $shown ) && self::can_use_attachment( $post_id, RSFV_META_KEY, $video_id, 'video' ) ) {
				update_post_meta( $post_id, RSFV_META_KEY, $video_id );
			}
		}

		if ( isset( $_POST[ RSFV_EMBED_META_KEY ] ) ) {
			$embed = esc_url_raw( wp_unslash( $_POST[ RSFV_EMBED_META_KEY ] ) );
			$shown = isset( $loaded['embed'] ) ? esc_url_raw( $loaded['embed'] ) : '';
			if ( ! self::changed_elsewhere( $post_id, 'embed', $loaded, $embed, $shown ) ) {
				update_post_meta( $post_id, RSFV_EMBED_META_KEY, $embed );
			}
		}

		if ( isset( $_POST[ RSFV_POSTER_META_KEY ] ) ) {
			$poster_id = absint( wp_unslash( $_POST[ RSFV_POSTER_META_KEY ] ) );
			$shown     = isset( $loaded['poster'] ) ? absint( $loaded['poster'] ) : 0;
			if ( ! self::changed_elsewhere( $post_id, 'poster', $loaded, $poster_id, $shown ) && self::can_use_attachment( $post_id, RSFV_POSTER_META_KEY, $poster_id, 'image' ) ) {
				update_post_meta( $post_id, RSFV_POSTER_META_KEY, $poster_id );
			}
		}

		// Video details for search (2.1.0). Only sent when the section shows; otherwise saved values stay.
		$details = array(
			'name'        => array( Video_Details::NAME_KEY, 'sanitize_text_field' ),
			'description' => array( Video_Details::DESCRIPTION_KEY, 'sanitize_textarea_field' ),
		);
		foreach ( $details as $field => list( $key, $sanitize ) ) {
			if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
				continue;
			}
			$value = call_user_func( $sanitize, wp_unslash( $_POST[ $key ] ) );
			$shown = isset( $loaded[ $field ] ) ? call_user_func( $sanitize, $loaded[ $field ] ) : '';
			if ( self::changed_elsewhere( $post_id, $field, $loaded, $value, $shown ) ) {
				continue;
			}
			if ( '' === $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $value );
			}
		}

		return $post_id;
	}

	/**
	 * Featured Video box fields and their meta keys.
	 *
	 * @return array Field => meta key.
	 */
	protected static function loaded_keys() {
		return array(
			'source'      => RSFV_SOURCE_META_KEY,
			'video'       => RSFV_META_KEY,
			'embed'       => RSFV_EMBED_META_KEY,
			'poster'      => RSFV_POSTER_META_KEY,
			'name'        => Video_Details::NAME_KEY,
			'description' => Video_Details::DESCRIPTION_KEY,
		);
	}

	/**
	 * Whether a field was changed somewhere else after this screen opened,
	 * and left as it was here. Saving it would put the old value back.
	 *
	 * @param int        $post_id   Post ID.
	 * @param string     $field     Field (see loaded_keys()).
	 * @param array|null $loaded    Values saved when the screen opened.
	 * @param mixed      $submitted Value sent now.
	 * @param mixed      $shown     Value the box showed when it opened.
	 *
	 * @return bool
	 */
	protected static function changed_elsewhere( $post_id, $field, $loaded, $submitted, $shown ) {
		if ( ! is_array( $loaded ) || ! isset( $loaded[ $field ] ) ) {
			return false;
		}
		$keys    = self::loaded_keys();
		$current = (string) get_post_meta( $post_id, $keys[ $field ], true );

		return $current !== (string) $loaded[ $field ] && (string) $submitted === (string) $shown;
	}

	/**
	 * Get a list of allowed html elements.
	 *
	 * @return array Allowed html elements.
	 */
	public function get_allowed_html() {
		return array(
			'video' => array(
				'src'                  => array(),
				'style'                => array(),
				'loop'                 => array(),
				'muted'                => array(),
				'autopictureinpicture' => array(),
				'autoplay'             => array(),
				'controls'             => array(),
				'controlslist'         => array(),
			),
			'input' => array(
				'type'        => array(),
				'id'          => array(),
				'name'        => array(),
				'value'       => array(),
				'placeholder' => array(),
				'checked'     => array(),
			),
			'label' => array(
				'for' => array(),
			),
			'div'   => array(
				'class' => array(),
			),
			'a'     => array(
				'href'  => array(),
				'class' => array(),
				'style' => array(),
			),
			'p'     => array(),
			'span'  => array(),
			'br'    => array(),
			'i'     => array(),
			'style' => array(),
			'img'   => array(
				'id'    => array(),
				'src'   => array(),
				'style' => array(),
			),
		);
	}
}
