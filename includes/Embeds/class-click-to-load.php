<?php
/**
 * Click-to-load embeds: a local poster and a play button until the visitor clicks.
 *
 * @package RSFV
 */

namespace RSFV\Embeds;

defined( 'ABSPATH' ) || exit;

use RSFV\Install_State;
use RSFV\Options;
use RSFV\Product_Video\Aspect_Ratio;

/**
 * Turns an embed iframe into a poster box with the iframe kept in a <template>.
 *
 * The box reserves the video's aspect ratio, so swapping in the player moves nothing.
 * Embeds set to autoplay or hover autoplay render as before.
 */
class Click_To_Load {
	/**
	 * Option key (in rsfv_options).
	 */
	const OPTION = 'click_to_load_embeds';

	/**
	 * Script handle.
	 */
	const HANDLE = 'rsfv-embeds';

	/**
	 * Host names for the chip and labels.
	 */
	const HOSTS = array(
		'youtube'     => 'YouTube',
		'vimeo'       => 'Vimeo',
		'dailymotion' => 'Dailymotion',
		'loom'        => 'Loom',
		'wistia'      => 'Wistia',
		'bunny'       => 'Bunny Stream',
		'peertube'    => 'PeerTube',
	);

	/**
	 * Whether the CSS was printed on this page.
	 *
	 * @var bool
	 */
	protected static $css_printed = false;

	/**
	 * Whether a product-gallery poster was printed (the first one loads eagerly).
	 *
	 * @var bool
	 */
	protected static $gallery_poster_printed = false;

	/**
	 * Box counter for unique IDs.
	 *
	 * @var int
	 */
	protected static $count = 0;

	/**
	 * Whether click-to-load is on. New installs (2.1.0+) start with it on, existing installs off.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		$options = Options::get_instance();

		if ( $options->has( self::OPTION ) ) {
			return (bool) $options->get( self::OPTION );
		}

		return self::default_value();
	}

	/**
	 * Default for the setting.
	 *
	 * @return bool
	 */
	public static function default_value() {
		return Install_State::is_new_install_since( '2.1.0' );
	}

	/**
	 * Host label.
	 *
	 * @param string $host Host key.
	 * @return string
	 */
	public static function host_label( $host ) {
		return self::HOSTS[ $host ] ?? __( 'Video', 'rsfv' );
	}

	/**
	 * CSS aspect-ratio value for the box, from the aspect setting. Embeds keep 16:9 for Default and Natural.
	 *
	 * @return string e.g. "16 / 9".
	 */
	public static function ratio() {
		$ratio  = '16/9';
		$preset = class_exists( Aspect_Ratio::class ) ? Aspect_Ratio::active_preset() : '';

		if ( '' !== $preset ) {
			$presets = Aspect_Ratio::presets();
			$ratio   = $presets[ $preset ] ?? $ratio;
		} elseif ( 'custom' === Options::get_instance()->get( Aspect_Ratio::OPTION ) ) {
			$custom = trim( (string) Options::get_instance()->get( 'custom-global-aspect-ratio', '' ) );

			if ( preg_match( '#^\d+(\.\d+)?\s*/\s*\d+(\.\d+)?$#', $custom ) ) {
				$ratio = $custom;
			}
		}

		/**
		 * Filters the aspect ratio of the click-to-load box.
		 *
		 * @since 2.1.0
		 *
		 * @param string $ratio Ratio such as 16/9.
		 */
		$ratio = (string) apply_filters( 'rsfv_click_to_load_ratio', $ratio );

		return preg_match( '#^\d+(\.\d+)?\s*/\s*\d+(\.\d+)?$#', $ratio ) ? str_replace( '/', ' / ', preg_replace( '/\s+/', '', $ratio ) ) : '16 / 9';
	}

	/**
	 * Add the host's autoplay parameter to a player URL.
	 *
	 * @param string $src  Player URL.
	 * @param string $host Host key.
	 * @return string
	 */
	public static function autoplay_src( $src, $host ) {
		$params = array(
			'wistia' => array( 'autoPlay' => 'true' ),
			'bunny'  => array( 'autoplay' => 'true' ),
		);

		return add_query_arg( $params[ $host ] ?? array( 'autoplay' => '1' ), $src );
	}

	/**
	 * Wrap an embed iframe for click-to-load and/or consent, or return it as is.
	 *
	 * @param string $iframe_html Iframe markup (may include RSFV's own wrappers).
	 * @param int    $post_id     Post ID the video belongs to.
	 * @param string $host        Host key from parse_embed_url().
	 * @param array  $context     { autoplay: bool, hover: bool, gallery: bool }.
	 * @return string
	 */
	public static function wrap( $iframe_html, $post_id, $host, $context = array() ) {
		$context = wp_parse_args(
			$context,
			array(
				'autoplay' => false,
				'hover'    => false,
				'gallery'  => false,
			)
		);

		$consent = Consent::is_active();
		$direct  = $context['autoplay'] || $context['hover'];
		$ctl     = self::is_enabled() && ! $direct;

		/**
		 * Filters whether this embed waits for a click.
		 *
		 * @since 2.1.0
		 *
		 * @param bool  $ctl     True when click-to-load applies.
		 * @param int   $post_id Post ID.
		 * @param array $context Render context.
		 */
		$ctl = (bool) apply_filters( 'rsfv_click_to_load', $ctl, $post_id, $context );

		if ( ! $ctl && ! $consent ) {
			return $iframe_html;
		}

		if ( ! preg_match( '#<iframe\b[^>]*>\s*</iframe>#i', $iframe_html, $match ) ) {
			return $iframe_html;
		}

		$iframe = self::prepare_iframe( $match[0], $host, (int) $post_id );
		$box    = self::box( $iframe, (int) $post_id, $host, $consent, $ctl ? 'ctl' : 'direct', (bool) $context['gallery'] );

		self::enqueue();

		return str_replace( $match[0], $box, $iframe_html );
	}

	/**
	 * Add what the player needs after a click: permission to autoplay, a title and the autoplay URL.
	 *
	 * @param string $iframe  Iframe markup.
	 * @param string $host    Host key.
	 * @param int    $post_id Post ID.
	 * @return string
	 */
	protected static function prepare_iframe( $iframe, $host, $post_id ) {
		if ( ! preg_match( '#\ssrc="([^"]*)"#i', $iframe, $src ) ) {
			return $iframe;
		}

		$play  = self::autoplay_src( html_entity_decode( $src[1], ENT_QUOTES ), $host );
		$extra = ' data-rsfv-play-src="' . esc_url( $play ) . '"';

		if ( ! preg_match( '#\sallow="#i', $iframe ) ) {
			$extra .= ' allow="autoplay; fullscreen; picture-in-picture"';
		}

		if ( ! preg_match( '#\stitle="#i', $iframe ) ) {
			/* translators: %s: post title. */
			$extra .= ' title="' . esc_attr( sprintf( __( 'Video: %s', 'rsfv' ), get_the_title( $post_id ) ) ) . '"';
		}

		// Lazy loading would delay the player that the visitor just asked for.
		$iframe = preg_replace( '#\sloading="lazy"#i', '', $iframe );

		return preg_replace( '#^<iframe\b#i', '<iframe' . $extra, $iframe );
	}

	/**
	 * Box markup.
	 *
	 * @param string $iframe  Prepared iframe.
	 * @param int    $post_id Post ID.
	 * @param string $host    Host key.
	 * @param bool   $consent Whether the box waits for consent first.
	 * @param string $after   What happens after consent: ctl (show the play button) or direct (load).
	 * @param bool   $gallery Whether it is in a single product gallery.
	 * @return string
	 */
	protected static function box( $iframe, $post_id, $host, $consent, $after, $gallery ) {
		++self::$count;

		$label   = self::host_label( $host );
		$poster  = Meta_Cache::poster( $post_id );
		$classes = array( 'rsfv-ctl' );

		if ( $consent ) {
			$classes[] = 'rsfv-ctl--consent';
		}

		if ( '' === $poster['url'] ) {
			$classes[] = 'no-poster';
		}

		$html = self::css();

		$html .= sprintf(
			'<div class="%1$s" style="--rsfv-ratio: %2$s; aspect-ratio: %2$s" data-rsfv-video="true" data-rsfv-source="embed" data-rsfv-type="%3$s" data-rsfv-after="%4$s"%5$s>',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( self::ratio() ),
			esc_attr( $host ),
			esc_attr( $after ),
			/* translators: %s: video host, e.g. YouTube. */
			$consent ? ' role="group" aria-label="' . esc_attr( sprintf( __( '%s video, not loaded', 'rsfv' ), $label ) ) . '"' : ''
		);

		if ( '' !== $poster['url'] ) {
			$eager = $gallery && ! self::$gallery_poster_printed;

			if ( $gallery ) {
				self::$gallery_poster_printed = true;
			}

			$html .= sprintf(
				'<img class="rsfv-ctl__poster" src="%1$s" alt=""%2$s%3$s decoding="async"%4$s>',
				esc_url( $poster['url'] ),
				$poster['width'] ? ' width="' . esc_attr( $poster['width'] ) . '"' : '',
				$poster['height'] ? ' height="' . esc_attr( $poster['height'] ) . '"' : '',
				$eager ? ' loading="eager" fetchpriority="high"' : ' loading="lazy"'
			);
		}

		$html .= sprintf(
			'<button type="button" class="rsfv-ctl__play" aria-label="%s"><svg viewBox="0 0 12 14" aria-hidden="true" focusable="false"><path d="M0 0l12 7-12 7z" fill="#fff"/></svg></button>',
			/* translators: %s: post title. */
			esc_attr( sprintf( __( 'Play video: %s', 'rsfv' ), wp_strip_all_tags( get_the_title( $post_id ) ) ) )
		);

		$html .= '' === $poster['url']
			/* translators: %s: video host, e.g. YouTube. */
			? '<span class="rsfv-ctl__host" aria-hidden="true">' . esc_html( sprintf( __( '%s video', 'rsfv' ), $label ) ) . '</span>'
			: '<span class="rsfv-ctl__host" aria-hidden="true">' . esc_html( $label ) . '</span>';

		if ( $consent ) {
			$text_id = 'rsfv-consent-' . self::$count;

			$html .= '<div class="rsfv-consent__scrim"></div><div class="rsfv-consent__body">';
			$html .= sprintf(
				'<p class="rsfv-consent__title"><span class="long">%1$s</span><span class="short">%2$s</span></p>',
				/* translators: %s: video host, e.g. YouTube. */
				esc_html( sprintf( __( 'This video is hosted on %s', 'rsfv' ), $label ) ),
				/* translators: %s: video host, e.g. YouTube. */
				esc_html( sprintf( __( '%s video', 'rsfv' ), $label ) )
			);
			$html .= sprintf(
				'<p class="rsfv-consent__text" id="%1$s">%2$s</p>',
				esc_attr( $text_id ),
				/* translators: %s: video host, e.g. YouTube. */
				esc_html( sprintf( __( 'Playing it loads content from %s, which may set cookies. Only this video will load.', 'rsfv' ), $label ) )
			);
			$html .= sprintf(
				'<button type="button" class="rsfv-consent__btn" aria-describedby="%1$s" data-loading="%3$s"><svg viewBox="0 0 12 14" aria-hidden="true" focusable="false"><path d="M0 0l12 7-12 7z" fill="currentColor"/></svg>%2$s</button>',
				esc_attr( $text_id ),
				esc_html__( 'Load video', 'rsfv' ),
				esc_attr__( 'Loading…', 'rsfv' )
			);
			$html .= '</div>';
		}

		$html .= '<template class="rsfv-ctl__tpl">' . $iframe . '</template></div>';

		return $html;
	}

	/**
	 * The box CSS, once per page, right before the first box so it applies before paint.
	 *
	 * @return string
	 */
	protected static function css() {
		if ( self::$css_printed ) {
			return '';
		}

		self::$css_printed = true;

		$file = RSFV_PLUGIN_DIR . 'assets/css/rsfv-embeds.css';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin file.
		$css = is_readable( $file ) ? (string) file_get_contents( $file ) : '';
		$css = preg_replace( '#/\*.*?\*/#s', '', $css );

		return '<style id="rsfv-embeds-css">' . wp_strip_all_tags( $css ) . '</style>';
	}

	/**
	 * Reset per-page state (tests).
	 *
	 * @return void
	 */
	public static function reset() {
		self::$css_printed            = false;
		self::$gallery_poster_printed = false;
		self::$count                  = 0;
	}

	/**
	 * Enqueue the small script in the footer.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( wp_script_is( self::HANDLE, 'enqueued' ) ) {
			return;
		}

		$deps = Consent::is_active() && wp_script_is( 'wp-consent-api', 'registered' ) ? array( 'wp-consent-api' ) : array();

		wp_enqueue_script( self::HANDLE, RSFV_PLUGIN_URL . 'assets/js/rsfv-embeds.js', $deps, RSFV_VERSION, true );
	}
}
