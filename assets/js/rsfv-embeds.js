/**
 * RSFV click-to-load embeds and consent placeholder.
 *
 * The video host's player sits in a <template> until a visitor clicks, or until the
 * WP Consent API reports consent for "marketing". Nothing loads from the host before.
 */
( function () {
	'use strict';

	var BOX = '.rsfv-ctl';

	function hasConsent() {
		return 'function' === typeof window.wp_has_consent && !! window.wp_has_consent( 'marketing' );
	}

	function load( box, play ) {
		if ( box.hasAttribute( 'data-rsfv-loaded' ) ) {
			return;
		}

		var tpl = box.querySelector( 'template.rsfv-ctl__tpl' );
		var source = tpl && tpl.content ? tpl.content.querySelector( 'iframe' ) : null;

		if ( ! source ) {
			return;
		}

		var frame = source.cloneNode( true );
		var playSrc = frame.getAttribute( 'data-rsfv-play-src' );

		if ( play && playSrc ) {
			frame.setAttribute( 'src', playSrc );
		}

		box.setAttribute( 'data-rsfv-loaded', 'true' );
		box.setAttribute( 'aria-busy', 'true' );

		frame.addEventListener( 'load', function () {
			box.removeAttribute( 'aria-busy' );
			// The "not loaded" group label no longer fits; the player has its own title.
			box.classList.remove( 'rsfv-ctl--consent' );
			box.removeAttribute( 'role' );
			box.removeAttribute( 'aria-label' );
			Array.prototype.forEach.call( box.querySelectorAll( '.rsfv-ctl__poster, .rsfv-ctl__play, .rsfv-ctl__host, .rsfv-consent__scrim, .rsfv-consent__body, template' ), function ( el ) {
				el.parentNode.removeChild( el );
			} );
		} );

		box.appendChild( frame );

		if ( play ) {
			frame.focus();
		}
	}

	function unlock( box ) {
		if ( ! box.classList.contains( 'rsfv-ctl--consent' ) ) {
			return;
		}

		box.classList.remove( 'rsfv-ctl--consent' );
		box.removeAttribute( 'role' );
		box.removeAttribute( 'aria-label' );

		if ( 'direct' === box.getAttribute( 'data-rsfv-after' ) ) {
			load( box, false );
		}
	}

	function unlockAll() {
		Array.prototype.forEach.call( document.querySelectorAll( BOX + '.rsfv-ctl--consent' ), unlock );
	}

	// Capture phase, so the click never reaches the WooCommerce gallery's zoom or lightbox.
	document.addEventListener(
		'click',
		function ( event ) {
			var button = event.target && event.target.closest ? event.target.closest( '.rsfv-ctl__play, .rsfv-consent__btn' ) : null;
			var box = button ? button.closest( BOX ) : null;

			if ( ! box ) {
				return;
			}

			event.preventDefault();
			event.stopPropagation();

			if ( button.classList.contains( 'rsfv-consent__btn' ) ) {
				// The click is consent for this video only.
				button.disabled = true;
				box.setAttribute( 'aria-busy', 'true' );
				if ( button.dataset.loading && button.lastChild && 3 === button.lastChild.nodeType ) {
					button.lastChild.nodeValue = button.dataset.loading;
				}
			}

			load( box, true );
		},
		true
	);

	function init() {
		if ( hasConsent() ) {
			unlockAll();
		}
	}

	document.addEventListener( 'wp_listen_for_consent_change', function ( event ) {
		var changed = event && event.detail ? event.detail : {};

		if ( 'allow' === changed.marketing ) {
			unlockAll();
		}
	} );

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
