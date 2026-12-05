<?php
/**
 * "Try faster video embeds" card for existing installs, on RSFV Settings only.
 *
 * @package RSFV
 */

namespace RSFV\Embeds;

defined( 'ABSPATH' ) || exit;

use RSFV\Install_State;
use RSFV\Options;

/**
 * Offers click-to-load once to sites that had RSFV before 2.1.0 and use embeds.
 *
 * Dismissal uses WordPress's per-user UI settings, as the 1.6.0 upgrade card does.
 * The one-click switch saves the same setting as the Global tab.
 */
class Embeds_Card {
	/**
	 * Per-user UI setting name (letters only).
	 */
	const SETTING = 'rsfvembedscard';

	/**
	 * AJAX action.
	 */
	const ACTION = 'rsfv_click_to_load_toggle';

	/**
	 * Transient that remembers whether any post has an embed.
	 */
	const TRANSIENT = 'rsfv_has_embed_posts';

	/**
	 * Start.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rsfv_before_settings_content', array( __CLASS__, 'render' ) );
		add_action( 'wp_ajax_' . self::ACTION, array( __CLASS__, 'ajax_toggle' ) );
	}

	/**
	 * Whether any post uses an embedded featured video. One indexed query, cached for 12 hours.
	 *
	 * @return bool
	 */
	public static function has_embed_posts() {
		$cached = get_transient( self::TRANSIENT );

		if ( false !== $cached ) {
			return 'yes' === $cached;
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Cached in a transient right below.
		$found = (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s LIMIT 1", RSFV_SOURCE_META_KEY, 'embed' ) );

		set_transient( self::TRANSIENT, $found ? 'yes' : 'no', 12 * HOUR_IN_SECONDS );

		return $found;
	}

	/**
	 * Whether the current user sees the card.
	 *
	 * @return bool
	 */
	public static function is_visible() {
		$visible = '' === Install_State::install_version()
			&& ! Options::get_instance()->has( Click_To_Load::OPTION )
			&& current_user_can( 'manage_options' )
			&& 'hidden' !== get_user_setting( self::SETTING, '' )
			&& self::has_embed_posts();

		/**
		 * Filters whether the "Try faster video embeds" card shows.
		 *
		 * @since 2.1.0
		 *
		 * @param bool $visible Whether the card shows.
		 */
		return (bool) apply_filters( 'rsfv_show_embeds_card', $visible );
	}

	/**
	 * Print the card.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! self::is_visible() ) {
			return;
		}

		$settings_url = admin_url( 'admin.php?page=rsfv-settings&tab=global' );
		$help_url     = 'https://wordpress.org/plugins/really-simple-featured-video/#why%20does%20my%20video%20show%20a%20play%20button%20before%20it%20loads%3F';
		$strings      = array(
			'busy'     => __( 'Turning on…', 'rsfv' ),
			'busyOff'  => __( 'Turning off…', 'rsfv' ),
			'doneOn'   => __( 'Faster embeds are on', 'rsfv' ),
			'doneOff'  => __( 'Faster embeds are off', 'rsfv' ),
			'turnOn'   => __( 'Turn on faster embeds', 'rsfv' ),
			'turnOff'  => __( 'Turn off again', 'rsfv' ),
			'error'    => __( 'The setting wasn\'t saved. Check your connection and try again.', 'rsfv' ),
			'tryAgain' => __( 'Try again', 'rsfv' ),
		);
		?>
		<style>
			.rsfv-embeds-card{position:relative;display:flex;gap:18px;align-items:flex-start;background:#fff;border:1px solid #c3c4c7;border-left:4px solid #72aee6;padding:16px 44px 16px 16px;margin:0 0 18px;max-width:760px;box-shadow:0 1px 1px rgba(0,0,0,.04)}
			.rsfv-embeds-card.is-done{border-left-color:#00a32a}
			.rsfv-embeds-card.is-error{border-left-color:#d63638}
			.rsfv-embeds-card__art{flex:0 0 112px;aspect-ratio:16/9;border-radius:3px;background:linear-gradient(135deg,#c9d3db,#8c9aa6);position:relative}
			.rsfv-embeds-card__art::after{content:"";position:absolute;left:50%;top:50%;width:26px;height:26px;margin:-13px 0 0 -13px;border-radius:50%;background:rgba(0,0,0,.8);box-shadow:0 0 0 1.5px rgba(255,255,255,.9)}
			.rsfv-embeds-card__art::before{content:"";position:absolute;left:50%;top:50%;margin:-5px 0 0 -2px;border-left:8px solid #fff;border-top:5px solid transparent;border-bottom:5px solid transparent;z-index:1}
			.rsfv-embeds-card__title{font-size:15px;font-weight:600;margin:0 0 4px}
			.rsfv-embeds-card__title:focus{outline:none}
			.rsfv-embeds-card__check{color:#00a32a}
			.rsfv-embeds-card__text{margin:0 0 12px;color:#3c434a;max-width:52em}
			.rsfv-embeds-card__err{color:#b32d2e;margin:0 0 12px}
			.rsfv-embeds-card__actions{display:flex;align-items:center;gap:14px}
			.rsfv-embeds-card__dismiss{position:absolute;top:8px;right:8px;width:28px;height:28px;display:flex;align-items:center;justify-content:center;color:#787c82;background:none;border:0;cursor:pointer;padding:0}
			.rsfv-embeds-card__dismiss:hover,.rsfv-embeds-card__dismiss:focus{color:#d63638}
			.rsfv-embeds-card__dismiss:focus{box-shadow:0 0 0 2px #2271b1;border-radius:2px;outline:2px solid transparent}
			@media (max-width:600px){.rsfv-embeds-card__art{display:none}}
		</style>
		<div class="rsfv-embeds-card" role="region" aria-labelledby="rsfv-embeds-card-title" data-nonce="<?php echo esc_attr( wp_create_nonce( self::ACTION ) ); ?>" data-strings="<?php echo esc_attr( wp_json_encode( $strings ) ); ?>">
			<div class="rsfv-embeds-card__art" aria-hidden="true"></div>
			<div>
				<p class="rsfv-embeds-card__title" id="rsfv-embeds-card-title" tabindex="-1"><?php esc_html_e( 'Try faster video embeds', 'rsfv' ); ?></p>
				<p class="rsfv-embeds-card__text"><?php esc_html_e( 'Pages show a poster image with a play button instead of loading the YouTube or Vimeo player. The player loads when a visitor clicks, so pages open faster and nothing jumps. Videos set to autoplay load as they do now.', 'rsfv' ); ?></p>
				<p class="rsfv-embeds-card__text rsfv-embeds-card__done" hidden>
					<?php
					printf(
						/* translators: %s: link to Settings › Global. */
						esc_html__( 'Open a page with a YouTube or Vimeo video to see it. You can change this any time in %s.', 'rsfv' ),
						'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings › Global', 'rsfv' ) . '</a>'
					);
					?>
				</p>
				<p class="rsfv-embeds-card__err" hidden></p>
				<div class="rsfv-embeds-card__actions">
					<button type="button" class="button button-primary rsfv-embeds-card__toggle" data-mode="on"><?php esc_html_e( 'Turn on faster embeds', 'rsfv' ); ?></button>
					<a class="rsfv-embeds-card__help" href="<?php echo esc_url( $help_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'What changes', 'rsfv' ); ?></a>
				</div>
			</div>
			<button type="button" class="rsfv-embeds-card__dismiss"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Not now', 'rsfv' ); ?></span></button>
		</div>
		<script>
		( function () {
			var card = document.querySelector( '.rsfv-embeds-card' );
			if ( ! card ) { return; }
			var s = JSON.parse( card.getAttribute( 'data-strings' ) );
			var toggle = card.querySelector( '.rsfv-embeds-card__toggle' );
			var title = card.querySelector( '.rsfv-embeds-card__title' );
			var err = card.querySelector( '.rsfv-embeds-card__err' );
			var done = card.querySelector( '.rsfv-embeds-card__done' );
			var intro = card.querySelector( '.rsfv-embeds-card__text:not(.rsfv-embeds-card__done)' );
			var help = card.querySelector( '.rsfv-embeds-card__help' );
			card.querySelector( '.rsfv-embeds-card__dismiss' ).addEventListener( 'click', function () {
				if ( 'function' === typeof window.setUserSetting ) { window.setUserSetting( '<?php echo esc_js( self::SETTING ); ?>', 'hidden' ); }
				card.parentNode.removeChild( card );
			} );
			toggle.addEventListener( 'click', function () {
				var mode = toggle.getAttribute( 'data-mode' );
				var failed = false;
				toggle.disabled = true;
				// A retry starts clean: no red border or error line next to "Turning on…".
				card.classList.remove( 'is-error' );
				card.removeAttribute( 'role' );
				err.hidden = true;
				card.setAttribute( 'aria-busy', 'true' );
				toggle.textContent = 'on' === mode ? s.busy : s.busyOff;
				var body = new FormData();
				body.append( 'action', '<?php echo esc_js( self::ACTION ); ?>' );
				body.append( 'nonce', card.getAttribute( 'data-nonce' ) );
				body.append( 'mode', mode );
				fetch( window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: body } )
					.then( function ( r ) { return r.json(); } )
					.then( function ( r ) {
						if ( ! r || ! r.success ) { throw new Error(); }
						var on = 'on' === mode;
						card.classList.remove( 'is-error' );
						card.classList.toggle( 'is-done', on );
						card.setAttribute( 'role', 'status' );
						err.hidden = true;
						intro.hidden = on;
						done.hidden = ! on;
						help.hidden = on;
						title.innerHTML = on ? '<span class="rsfv-embeds-card__check" aria-hidden="true">✓</span> ' : '';
						title.appendChild( document.createTextNode( on ? s.doneOn : s.doneOff ) );
						toggle.setAttribute( 'data-mode', on ? 'off' : 'on' );
						toggle.textContent = on ? s.turnOff : s.turnOn;
						toggle.className = on ? 'button rsfv-embeds-card__toggle' : 'button button-primary rsfv-embeds-card__toggle';
						title.focus();
					} )
					.catch( function () {
						card.classList.add( 'is-error' );
						card.setAttribute( 'role', 'alert' );
						err.textContent = s.error;
						err.hidden = false;
						toggle.textContent = s.tryAgain;
						failed = true;
					} )
					.then( function () {
						toggle.disabled = false;
						card.removeAttribute( 'aria-busy' );
						// Focus can only move to the button once it is enabled again.
						if ( failed ) { toggle.focus(); }
					} );
			} );
		}() );
		</script>
		<?php
	}

	/**
	 * Save the switch.
	 *
	 * @return void
	 */
	public static function ajax_toggle() {
		check_ajax_referer( self::ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}

		$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';

		if ( ! in_array( $mode, array( 'on', 'off' ), true ) ) {
			wp_send_json_error( null, 400 );
		}

		Options::get_instance()->set( Click_To_Load::OPTION, 'on' === $mode );

		wp_send_json_success( array( 'enabled' => 'on' === $mode ) );
	}
}
