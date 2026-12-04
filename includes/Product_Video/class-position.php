<?php
/**
 * Video position in the WooCommerce product gallery: first, second or last.
 *
 * @package RSFV
 */

namespace RSFV\Product_Video;

defined( 'ABSPATH' ) || exit;

use RSFV\Options;
use RSFV\Pro_Gate;
use RSFV\Compatibility\Theme_Provider;

/**
 * Gallery position, for the whole shop (option `global-woo-video-order`) and per
 * product (post meta `_rsfv_position`).
 *
 * The option key is the one RSFV PRO used before 1.42.0, so a PRO shop keeps its
 * order. With an older PRO active, PRO still does all of this and this class only
 * shows a note in the Featured Video box.
 */
class Position {
	/**
	 * Option key, shared with RSFV PRO.
	 */
	const OPTION = 'global-woo-video-order';

	/**
	 * Per-product meta key.
	 */
	const META = '_rsfv_position';

	/**
	 * Switch for Electro's position support (2.1.0). Checked on a licensed Electro 3.8.0 copy,
	 * with and without RSFV PRO 1.42. Set to false to go back to the 2.0.0 note (video first).
	 */
	const ELECTRO_POSITION = true;

	/**
	 * Engines whose own gallery templates always put the video first in free.
	 * Key: engine id. Value: free class that ignores the position.
	 *
	 * Since 2.1.0 Woostify and Codeixer's slider place the video through slot(), and Electro
	 * does too when ELECTRO_POSITION is on. Blocksy (default engine) is handled in
	 * engine_without_position().
	 */
	const ENGINES_WITHOUT_POSITION = self::ELECTRO_POSITION ? array() : array(
		'electro' => 'RSFV\Compatibility\Themes\ThirdParty\Electro\Compatibility',
	);

	/**
	 * Themes (template slug => name) whose galleries only RSFV PRO can reorder.
	 * Without PRO, free keeps the video first there and says that position needs PRO.
	 */
	const THEMES_NEEDING_PRO = array(
		'lay'    => 'Lay',
		'avanam' => 'Avanam',
		'uncode' => 'Uncode',
	);

	/**
	 * Class instance.
	 *
	 * @var Position|null
	 */
	protected static $instance;

	/**
	 * Get an instance of class.
	 *
	 * @return Position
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
		add_action( 'rsfv_metabox_after_source', array( $this, 'render_metabox_field' ), 5 );

		if ( ! Pro_Gate::free_owns_layout() ) {
			return;
		}

		add_action( 'init', array( $this, 'register_meta' ) );
		add_action( 'save_post_product', array( $this, 'save' ) );

		add_filter( 'rsfv_has_modified_video_thumbnail_html', '__return_true' );
		add_filter( 'rsfv_video_thumbnail_html', array( $this, 'reorder' ), 10, 4 );

		add_filter( 'rsfv_option_value', array( $this, 'filter_option_value' ), 10, 2 );
		add_filter( 'rsfv_option_has', array( $this, 'filter_option_has' ), 10, 2 );
	}

	/**
	 * Allowed values.
	 *
	 * @return array Value => label.
	 */
	public static function positions() {
		return array(
			'first'  => __( 'First', 'rsfv' ),
			'second' => __( 'Second, after the main image', 'rsfv' ),
			'last'   => __( 'Last', 'rsfv' ),
		);
	}

	/**
	 * Sanitize a position value.
	 *
	 * @param mixed  $value    Raw value.
	 * @param string $fallback Value used when it isn't allowed.
	 * @return string
	 */
	public static function sanitize( $value, $fallback = 'global' ) {
		$value   = is_string( $value ) ? sanitize_key( $value ) : '';
		$allowed = array_merge( array( 'global' ), array_keys( self::positions() ) );

		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}

	/**
	 * Register the per-product meta.
	 *
	 * @return void
	 */
	public function register_meta() {
		register_post_meta(
			'product',
			self::META,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => 'global',
				'show_in_rest'      => array(
					'schema' => array(
						'type' => 'string',
						'enum' => array( 'global', 'first', 'second', 'last' ),
					),
				),
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			)
		);
	}

	/**
	 * Store-wide position as saved, without any per-product value.
	 *
	 * @return string first|second|last
	 */
	public static function global_position() {
		$stored = get_option( Options::OPTION_KEY );
		$value  = is_array( $stored ) && isset( $stored[ self::OPTION ] ) ? $stored[ self::OPTION ] : 'first';

		return array_key_exists( $value, self::positions() ) ? $value : 'first';
	}

	/**
	 * A product's own position.
	 *
	 * @param int $product_id Product ID.
	 * @return string|null first|second|last, or null when it follows the store default.
	 */
	public static function product_position( $product_id ) {
		if ( ! $product_id ) {
			return null;
		}

		$value = self::sanitize( get_post_meta( $product_id, self::META, true ) );

		return 'global' === $value ? null : $value;
	}

	/**
	 * Product being rendered on the front end, or 0.
	 *
	 * Never in wp-admin (except AJAX, for quick view), REST or WP-CLI, so settings
	 * screens and saves only ever see the stored option.
	 *
	 * @return int
	 */
	protected function current_product_id() {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return 0;
		}

		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return 0;
		}

		global $product;

		if ( is_object( $product ) && is_a( $product, 'WC_Product' ) ) {
			return (int) $product->get_id();
		}

		if ( function_exists( 'is_product' ) && did_action( 'wp' ) && is_product() ) {
			return (int) get_queried_object_id();
		}

		return 0;
	}

	/**
	 * Read the product's own position in place of the store default.
	 *
	 * @param mixed  $value Option value.
	 * @param string $key   Option key.
	 * @return mixed
	 */
	public function filter_option_value( $value, $key ) {
		if ( self::OPTION !== $key ) {
			return $value;
		}

		$own = self::product_position( $this->current_product_id() );

		return null === $own ? $value : $own;
	}

	/**
	 * A product with its own position counts as having the option set.
	 *
	 * @param bool   $has Whether the option is stored.
	 * @param string $key Option key.
	 * @return bool
	 */
	public function filter_option_has( $has, $key ) {
		if ( $has || self::OPTION !== $key ) {
			return $has;
		}

		return null !== self::product_position( $this->current_product_id() );
	}

	/**
	 * Put the video first, second or last in the gallery.
	 *
	 * Same rules as RSFV PRO 1.41, so PRO shops look the same after the hand-over.
	 * "second" with no gallery images puts the video right after the main image.
	 *
	 * @param string $html       Markup of the current gallery image.
	 * @param string $video_html Video slide markup.
	 * @param int    $counter    Index of the current gallery image, 0 = main image.
	 * @param object $product    Product.
	 * @return string
	 */
	public function reorder( $html, $video_html, $counter, $product ) {
		// Engines that can't place the video elsewhere keep it first, as before 2.0.0.
		if ( '' !== self::engine_without_position() ) {
			return 0 === $counter ? $video_html . $html : $html;
		}

		$options = Options::get_instance();

		$has_order_change = $options->has( self::OPTION );
		$order            = $options->get( self::OPTION, 'first' );
		$common_markup    = $video_html . $html;

		if ( ! $has_order_change ) {
			return 0 === $counter ? $common_markup : $html;
		}

		$total_product_thumbnails = is_object( $product ) && method_exists( $product, 'get_gallery_image_ids' ) ? count( $product->get_gallery_image_ids() ) : 0;

		switch ( $order ) {
			case 'second':
				if ( 0 === $counter || 0 === $total_product_thumbnails ) {
					$html = $html . $video_html;
				}
				break;
			case 'last':
				if ( $total_product_thumbnails === $counter ) {
					$html = $html . $video_html;
				}
				break;
			case 'first':
			default:
				if ( 0 === $counter ) {
					$html = $common_markup;
				}
				break;
		}

		return $html;
	}

	/**
	 * Where the video goes among an engine's own slides.
	 *
	 * For engines that build their gallery themselves. Uses the same rules as
	 * reorder(): "second" goes after the main image, "last" after the last gallery
	 * image, and with no gallery both land after the main image.
	 *
	 * @param int $main    1 when the gallery shows the main image, else 0.
	 * @param int $gallery Number of gallery images.
	 * @return int Index of the video among the slides, 0 = before everything.
	 */
	public static function slot( $main, $gallery ) {
		$main    = $main ? 1 : 0;
		$gallery = max( 0, (int) $gallery );

		// While RSFV PRO older than 1.42.0 owns layout, free engines keep the video first.
		if ( ! Pro_Gate::free_owns_layout() || '' !== self::engine_without_position() ) {
			return 0;
		}

		$options = Options::get_instance();
		$order   = $options->has( self::OPTION ) ? (string) $options->get( self::OPTION, 'first' ) : 'first';

		switch ( $order ) {
			case 'second':
				return $main;
			case 'last':
				return $main + $gallery;
			default:
				return 0;
		}
	}

	/**
	 * Title of an active engine that always shows the video first, or ''.
	 *
	 * @return string
	 */
	public static function engine_without_position() {
		$options = Options::get_instance();
		$active  = (string) $options->get( 'active-theme-engine', '' );

		// Blocksy builds its own gallery and calls WooCommerce's slide filter for the main
		// image only, so "second" lands outside the slider and "last" never shows.
		if ( 'blocksy' === get_template() && in_array( $active, array( '', 'default' ), true ) ) {
			return 'Blocksy';
		}

		$theme = self::theme_needing_pro();
		if ( '' !== $theme ) {
			return $theme;
		}

		foreach ( self::ENGINES_WITHOUT_POSITION as $engine_id => $free_class ) {
			if ( ! class_exists( $free_class, false ) ) {
				continue;
			}

			if ( $active === $engine_id ) {
				$engines = class_exists( Theme_Provider::class, false ) ? Theme_Provider::get_instance()->get_theme_engines() : array();
				$entry   = isset( $engines[ $engine_id ] ) ? $engines[ $engine_id ] : array();

				// RSFV PRO replaces some of these engines with its own, which handles position.
				if ( isset( $entry['class'] ) && $entry['class'] !== $free_class ) {
					continue;
				}

				return isset( $entry['title'] ) ? (string) $entry['title'] : $engine_id;
			}
		}

		return '';
	}

	/**
	 * Name of the active theme when only RSFV PRO can reorder its gallery and PRO isn't active, or ''.
	 *
	 * Detected by template slug, so child themes count too.
	 *
	 * @return string
	 */
	public static function theme_needing_pro() {
		if ( null !== Pro_Gate::pro_version() ) {
			return '';
		}

		$template = (string) get_template();

		return isset( self::THEMES_NEEDING_PRO[ $template ] ) ? self::THEMES_NEEDING_PRO[ $template ] : '';
	}

	/**
	 * Sentence for an engine that always shows the video first.
	 *
	 * @param string $engine Engine title.
	 * @return string
	 */
	public static function engine_note( $engine ) {
		if ( '' !== self::theme_needing_pro() ) {
			return __( 'Video position needs RSFV PRO on this theme.', 'rsfv' );
		}

		return sprintf(
			/* translators: %s: compatibility engine name, e.g. Electro. */
			__( 'Your theme\'s engine (%s) always shows the video first, so the position setting doesn\'t apply to it.', 'rsfv' ),
			$engine
		);
	}

	/**
	 * Position select in the Featured Video box, products only.
	 *
	 * @param \WP_Post $post Post being edited.
	 * @return void
	 */
	public function render_metabox_field( $post ) {
		if ( ! $post instanceof \WP_Post || 'product' !== $post->post_type ) {
			return;
		}

		$settings_url = admin_url( 'admin.php?page=rsfv-settings&tab=woocommerce' );

		echo '<style>.rsfv-position{border-top:1px solid #dcdcde;margin:12px -12px 0;padding:12px 12px 4px}.rsfv-position select{width:100%}.rsfv-position__note{display:flex;gap:6px;color:#50575e;margin:0}</style>';

		if ( ! Pro_Gate::free_owns_layout() ) {
			echo '<div class="rsfv-position"><p class="post-attributes-label-wrapper"><span class="post-attributes-label">' . esc_html__( 'Position in product gallery', 'rsfv' ) . '</span></p>';
			echo '<p class="rsfv-position__note"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><span>' . esc_html__( 'RSFV PRO sets the position for all products. Update RSFV PRO to 1.42 or later to choose it per product.', 'rsfv' ) . '</span></p></div>';
			return;
		}

		$value     = self::sanitize( get_post_meta( $post->ID, self::META, true ) );
		$positions = self::positions();
		$global    = self::global_position();
		$labels    = array(
			'first'  => __( 'First', 'rsfv' ),
			'second' => __( 'Second', 'rsfv' ),
			'last'   => __( 'Last', 'rsfv' ),
		);
		$has_video = $this->has_saved_video( $post->ID );
		$engine    = self::engine_without_position();

		$help_video = sprintf(
			/* translators: %s: link to the WooCommerce settings tab. */
			__( 'Where the video sits among this product\'s images. Change the store default in %s.', 'rsfv' ),
			'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'rsfv' ) . '</a>'
		);

		?>
		<div class="rsfv-position">
			<label class="post-attributes-label" for="rsfv-position"><?php esc_html_e( 'Position in product gallery', 'rsfv' ); ?></label>
			<select id="rsfv-position" name="<?php echo esc_attr( self::META ); ?>" aria-describedby="rsfv-position-help" <?php disabled( ! $has_video ); ?>>
				<option value="global" <?php selected( 'global', $value ); ?>>
					<?php
					/* translators: %s: store-wide video position, e.g. First. */
					echo esc_html( sprintf( __( 'Store default (%s)', 'rsfv' ), $labels[ $global ] ) );
					?>
				</option>
				<?php foreach ( $positions as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<p class="description" id="rsfv-position-help">
				<span class="rsfv-position__has-video"<?php echo $has_video ? '' : ' hidden'; ?>><?php echo wp_kses( $help_video, array( 'a' => array( 'href' => array() ) ) ); ?></span>
				<span class="rsfv-position__no-video"<?php echo $has_video ? ' hidden' : ''; ?>><?php esc_html_e( 'Add a video above, then choose where it goes.', 'rsfv' ); ?></span>
			</p>
			<?php if ( $engine ) : ?>
				<p class="rsfv-position__note"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><span><?php echo esc_html( self::engine_note( $engine ) ); ?></span></p>
			<?php endif; ?>
		</div>
		<script>
		( function () {
			var select = document.getElementById( 'rsfv-position' );
			if ( ! select ) { return; }
			var withVideo = document.querySelector( '.rsfv-position__has-video' );
			var noVideo = document.querySelector( '.rsfv-position__no-video' );
			function hasVideo() {
				var source = document.querySelector( 'input[name="<?php echo esc_js( RSFV_SOURCE_META_KEY ); ?>"]:checked' );
				var self = document.getElementById( '<?php echo esc_js( RSFV_META_KEY ); ?>' );
				var embed = document.getElementById( '<?php echo esc_js( RSFV_EMBED_META_KEY ); ?>' );
				if ( source && 'embed' === source.value ) {
					return !! ( embed && embed.value.trim() );
				}
				return !! ( self && self.value && '0' !== self.value );
			}
			function sync() {
				var on = hasVideo();
				select.disabled = ! on;
				withVideo.hidden = ! on;
				noVideo.hidden = on;
			}
			var box = document.getElementById( 'featured-video' ) || document;
			box.addEventListener( 'change', sync );
			box.addEventListener( 'input', sync );
		}() );
		</script>
		<?php
	}

	/**
	 * Whether the product has a video saved.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	protected function has_saved_video( $post_id ) {
		$source = get_post_meta( $post_id, RSFV_SOURCE_META_KEY, true );

		if ( 'embed' === $source ) {
			return '' !== trim( (string) get_post_meta( $post_id, RSFV_EMBED_META_KEY, true ) );
		}

		return absint( get_post_meta( $post_id, RSFV_META_KEY, true ) ) > 0;
	}

	/**
	 * Save the per-product position with the Featured Video box.
	 *
	 * @param int $post_id Product ID.
	 * @return void
	 */
	public function save( $post_id ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$nonce = isset( $_POST['rsfv_inner_custom_box_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['rsfv_inner_custom_box_nonce'] ) ) : '';

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'rsfv_inner_custom_box' ) ) {
			return;
		}

		// A disabled select (no video yet) isn't submitted, so the saved value stays.
		if ( ! isset( $_POST[ self::META ] ) ) {
			return;
		}

		$value = self::sanitize( sanitize_key( wp_unslash( $_POST[ self::META ] ) ) );

		if ( 'global' === $value ) {
			delete_post_meta( $post_id, self::META );
		} else {
			update_post_meta( $post_id, self::META, $value );
		}
	}
}
