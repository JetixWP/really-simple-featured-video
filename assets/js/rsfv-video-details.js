/**
 * "Write video details" in the Featured Video box (RSFV 2.1.0).
 *
 * Asks the site's AI provider for a draft title and description, shows it, and copies it
 * into the two fields only when the editor clicks Keep. The request itself saves nothing.
 */
( function () {
	'use strict';

	const cfg = window.rsfvVideoDetails;
	const section = document.querySelector( '.rsfv-details' );
	const nameInput = document.getElementById( 'rsfv-video-name' );
	const descInput = document.getElementById( 'rsfv-video-description' );

	if ( ! cfg || ! section || ! nameInput || ! descInput ) {
		return;
	}

	// The block editor saves meta boxes with the post, but only counts the post as changed
	// (Save shortcut, unsaved-changes warning) after an edit it knows about.
	function markBlockEditorDirty( name, description ) {
		const data = window.wp && window.wp.data;
		const editor = data && data.select && data.select( 'core/editor' );

		if (
			! editor ||
			typeof editor.getEditedPostAttribute !== 'function' ||
			! editor.getCurrentPostId ||
			! editor.getCurrentPostId()
		) {
			return;
		}

		const meta = editor.getEditedPostAttribute( 'meta' );
		if (
			meta &&
			Object.prototype.hasOwnProperty.call( meta, '_rsfv_video_name' )
		) {
			data.dispatch( 'core/editor' ).editPost( {
				meta: {
					_rsfv_video_name: name,
					_rsfv_video_description: description,
				},
			} );
		}
	}

	function syncFields() {
		markBlockEditorDirty( nameInput.value, descInput.value );
	}

	nameInput.addEventListener( 'input', syncFields );
	descInput.addEventListener( 'input', syncFields );

	if ( ! cfg.canWrite || ! window.wp || ! window.wp.apiFetch ) {
		return;
	}

	const t = cfg.i18n;
	const button = section.querySelector( '.rsfv-details__button' );
	const row = section.querySelector( '.rsfv-details__write' );
	const slot = section.querySelector( '.rsfv-details__slot' );

	if ( ! button || ! row || ! slot ) {
		return;
	}

	const live = section.querySelector( '.rsfv-details__live' );
	let busy = false;
	let draft = null;

	function el( tag, attrs, text ) {
		const node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( key ) {
			node.setAttribute( key, attrs[ key ] );
		} );
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}

	function announce( text ) {
		if ( live ) {
			live.textContent = '';
			window.setTimeout( function () {
				live.textContent = text;
			}, 50 );
		}
	}

	function clearSlot() {
		while ( slot.firstChild ) {
			slot.removeChild( slot.firstChild );
		}
	}

	function setBusy( on ) {
		busy = on;
		button.classList.toggle( 'is-busy', on );
		if ( on ) {
			button.setAttribute( 'aria-disabled', 'true' );
			section.setAttribute( 'aria-busy', 'true' );
			button.textContent = t.writing;
		} else {
			button.removeAttribute( 'aria-disabled' );
			section.removeAttribute( 'aria-busy' );
		}
	}

	// What's on screen now: unsaved edits win over saved values.
	function screenValues() {
		const data = {};
		const editor =
			window.wp.data &&
			window.wp.data.select &&
			window.wp.data.select( 'core/editor' );

		if (
			editor &&
			typeof editor.getEditedPostAttribute === 'function' &&
			editor.getCurrentPostId &&
			editor.getCurrentPostId()
		) {
			data.title = editor.getEditedPostAttribute( 'title' ) || '';
			data.excerpt = editor.getEditedPostAttribute( 'excerpt' ) || '';
			return data;
		}

		const title = document.getElementById( 'title' );
		if ( title ) {
			data.title = title.value;
		}

		const mce =
			window.tinymce &&
			window.tinymce.get &&
			window.tinymce.get( 'excerpt' );
		const excerpt = document.getElementById( 'excerpt' );
		if ( mce && ! mce.isHidden() ) {
			data.excerpt = mce.getContent();
		} else if ( excerpt ) {
			data.excerpt = excerpt.value;
		}

		return data;
	}

	function showError( reason ) {
		const box = el( 'div', { class: 'rsfv-msg is-error', role: 'alert' } );

		if ( 'no_provider' === reason ) {
			button.textContent = t.write;
			box.appendChild( el( 'p', {} ) ).appendChild(
				el( 'strong', {}, t.noProvider )
			);
			const line = el( 'p', {} );
			if ( cfg.connect ) {
				const parts = t.connectAdmin.split( '%s' );
				line.appendChild( document.createTextNode( parts[ 0 ] || '' ) );
				line.appendChild(
					el( 'a', { href: cfg.connect }, t.connectLabel )
				);
				line.appendChild( document.createTextNode( parts[ 1 ] || '' ) );
			} else {
				line.textContent = t.connectOthers;
			}
			box.appendChild( line );
		} else if ( 'nothing' === reason ) {
			button.textContent = t.write;
			box.appendChild( el( 'p', {} ) ).appendChild(
				el( 'strong', {}, t.failed )
			);
			box.appendChild( el( 'p', {}, t.nothing ) );
		} else {
			button.textContent = t.retry;
			box.appendChild( el( 'p', {} ) ).appendChild(
				el( 'strong', {}, t.failed )
			);
			box.appendChild(
				el( 'p', {}, t.reasons[ reason ] || t.reasons.other )
			);
		}

		clearSlot();
		slot.appendChild( box );
	}

	function closeDraft() {
		draft = null;
		clearSlot();
		row.hidden = false;
		button.textContent = t.write;
	}

	function showDraft( data ) {
		draft = data;
		row.hidden = true;
		clearSlot();

		const hasText =
			'' !== nameInput.value.trim() || '' !== descInput.value.trim();
		const panel = el( 'div', {
			class: 'rsfv-draft',
			role: 'group',
			'aria-labelledby': 'rsfv-draft-head',
		} );
		panel.appendChild(
			el(
				'p',
				{
					class: 'rsfv-draft__head',
					id: 'rsfv-draft-head',
					tabindex: '-1',
				},
				t.draft
			)
		);
		panel.appendChild(
			el(
				'p',
				{ class: 'rsfv-draft__hint' },
				hasText ? t.hintReplace : t.hintEmpty
			)
		);

		const list = el( 'dl', {} );
		list.appendChild( el( 'dt', {}, t.title ) );
		list.appendChild(
			el( 'dd', { class: 'rsfv-draft__title' }, data.title )
		);
		list.appendChild( el( 'dt', {}, t.description ) );
		list.appendChild(
			el( 'dd', { class: 'rsfv-draft__description' }, data.description )
		);
		panel.appendChild( list );

		const actions = el( 'div', { class: 'rsfv-draft__actions' } );
		const keep = el(
			'button',
			{ type: 'button', class: 'button button-primary rsfv-draft__keep' },
			t.keep
		);
		const discard = el(
			'button',
			{ type: 'button', class: 'button rsfv-draft__discard' },
			t.discard
		);
		actions.appendChild( keep );
		actions.appendChild( discard );
		panel.appendChild( actions );

		keep.addEventListener( 'click', onKeep );
		discard.addEventListener( 'click', onDiscard );
		panel.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key ) {
				event.preventDefault();
				event.stopPropagation();
				onDiscard();
			}
		} );

		slot.appendChild( panel );
		panel.querySelector( '.rsfv-draft__head' ).focus();
		announce( t.ready );
	}

	function setField( input, value ) {
		input.value = value;
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		input.classList.add( 'is-kept' );
		window.setTimeout( function () {
			input.classList.remove( 'is-kept' );
		}, 2000 );
	}

	function onKeep() {
		if ( ! draft ) {
			return;
		}
		const kept = draft;
		closeDraft();
		setField( nameInput, kept.title );
		setField( descInput, kept.description );
		markBlockEditorDirty( kept.title, kept.description );

		const msg = el( 'div', { class: 'rsfv-msg is-success' } );
		msg.innerHTML =
			'<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M16.7 7.1l-6.3 8.5-3.3-2.5-.9 1.2 4.5 3.4L17.9 7.9z"></path></svg>';
		msg.appendChild( el( 'p', {}, t.kept ) );
		slot.appendChild( msg );

		nameInput.focus();
		announce( t.kept );
	}

	function onDiscard() {
		closeDraft();
		button.focus();
		announce( t.discarded );
	}

	button.addEventListener( 'click', function ( event ) {
		event.preventDefault();

		if ( busy ) {
			return;
		}

		// A retry drops the old notice and its alert role at once.
		clearSlot();
		setBusy( true );
		announce( t.writingLive );

		const controller =
			typeof AbortController === 'function'
				? new AbortController()
				: null;
		const timer = window.setTimeout( function () {
			if ( controller ) {
				controller.abort();
			}
		}, cfg.timeoutMs );

		const request = Object.assign(
			{ post_id: cfg.postId },
			screenValues()
		);

		window.wp
			.apiFetch( {
				path: cfg.path,
				method: 'POST',
				data: request,
				signal: controller ? controller.signal : undefined,
			} )
			.then( function ( data ) {
				window.clearTimeout( timer );
				setBusy( false );
				if ( ! data || ! data.title || ! data.description ) {
					showError( 'unusable' );
					return;
				}
				showDraft( data );
			} )
			.catch( function ( error ) {
				window.clearTimeout( timer );
				setBusy( false );
				let reason = 'other';
				if ( error && 'AbortError' === error.name ) {
					reason = 'network';
				} else if ( error && error.data && error.data.reason ) {
					reason = error.data.reason;
				} else if ( error && 'fetch_error' === error.code ) {
					reason = 'network';
				}
				showError( reason );
			} );
	} );
} )();
