/**
 * "Video details for search" and "Write video details" in the Featured Video box (2.1.0).
 *
 * No AI provider is connected on test sites: tests/e2e/fixtures/rsfv-e2e-ai.php stands in for one
 * and returns fixed example text. Covers DSGN's accessibility checklist (ai-writing-spec §6) and
 * that the block editor and the classic editor save the fields after Keep.
 *
 * @package
 */

const { test, expect } = require( '@playwright/test' );
const { wp, shell } = require( '../wp' );

const NAME = '_rsfv_video_name';
const DESC = '_rsfv_video_description';
const DRAFT_URL = /video-details(%2F|\/)draft/;
const DRAFT = {
	title: 'Example draft title',
	description: 'Example draft description for the e2e test.',
};

test.describe.configure( { mode: 'serial' } );

function id( type, name ) {
	return wp( [
		'post',
		'list',
		`--post_type=${ type }`,
		`--name=${ name }`,
		'--post_status=any',
		'--field=ID',
	] );
}

function meta( postId, key ) {
	return wp( [
		'eval',
		`echo get_post_meta( ${ postId }, '${ key }', true );`,
	] );
}

function mode( value ) {
	wp( [ 'option', 'update', 'rsfv_e2e_ai', value ] );
}

function clear( postId ) {
	wp( [
		'eval',
		`delete_post_meta( ${ postId }, '${ NAME }' ); delete_post_meta( ${ postId }, '${ DESC }' );`,
	] );
}

async function openBlockEditor( page, postId ) {
	await page.goto( `/wp-admin/post.php?post=${ postId }&action=edit` );
	const guide = page
		.getByRole( 'dialog' )
		.getByRole( 'button', { name: 'Close', exact: true } );
	if ( await guide.isVisible( { timeout: 3000 } ).catch( () => false ) ) {
		await guide.click();
	}
	// Side meta boxes sit at the end of the Post settings sidebar.
	const box = page.locator( '#featured-video' );
	await expect( box ).toBeAttached( { timeout: 20000 } );
	const settings = page
		.getByRole( 'button', { name: 'Settings', exact: true } )
		.first();
	await expect( settings ).toBeVisible( { timeout: 20000 } );
	await expect( async () => {
		if ( ! ( await box.isVisible() ) ) {
			if (
				'true' !== ( await settings.getAttribute( 'aria-expanded' ) )
			) {
				await settings.click();
			}
			await page
				.getByRole( 'tab', { name: 'Post', exact: true } )
				.click( { timeout: 2000 } );
		}
		await expect( box ).toBeVisible( { timeout: 2000 } );
	} ).toPass( { timeout: 20000 } );
	await box.scrollIntoViewIfNeeded();
	if (
		'false' ===
		( await box
			.locator( '.handlediv, .hndle' )
			.first()
			.getAttribute( 'aria-expanded' ) )
	) {
		await box.locator( '.handlediv' ).first().click();
	}
}

let post;
let product;
let plain;

test.beforeAll( () => {
	shell(
		'mkdir -p wp-content/mu-plugins && cp wp-content/plugins/really-simple-featured-video/tests/e2e/fixtures/rsfv-e2e-ai.php wp-content/mu-plugins/rsfv-e2e-ai.php'
	);
	mode( 'ok' );
	post = id( 'post', 'rsfv-video-post' );
	product = id( 'product', 'rsfv-youtube-product' );
	plain = id( 'product', 'rsfv-plain-product' );
	clear( post );
	clear( product );
} );

test.afterAll( () => {
	shell( 'rm -f wp-content/mu-plugins/rsfv-e2e-ai.php' );
	wp( [ 'option', 'delete', 'rsfv_e2e_ai' ] );
	clear( post );
	clear( product );
} );

test( 'block editor: keyboard draft, Keep, then Save stores both fields (checklist 1 and 6)', async ( {
	page,
} ) => {
	let requests = 0;
	let release;
	const gate = new Promise( ( resolve ) => ( release = resolve ) );
	await page.route( DRAFT_URL, async ( route ) => {
		requests++;
		await gate;
		await route.continue();
	} );

	await openBlockEditor( page, post );
	const section = page.locator( '.rsfv-details' );
	await expect( section ).toBeVisible();
	expect( requests, 'no request on page load' ).toBe( 0 );

	const button = section.locator( '.rsfv-details__button' );
	await expect( button ).toHaveText( 'Write video details' );
	await button.focus();
	await page.keyboard.press( 'Enter' );

	// Writing: focus stays on the button, which is aria-disabled, never disabled.
	await expect( button ).toHaveText( 'Writing…' );
	await expect( button ).toHaveAttribute( 'aria-disabled', 'true' );
	expect(
		await button.evaluate( ( b ) => b.disabled ),
		'never the disabled attribute'
	).toBe( false );
	await expect( button ).toBeFocused();
	await expect( section ).toHaveAttribute( 'aria-busy', 'true' );
	await page.keyboard.press( 'Enter' );
	release();

	const head = section.locator( '#rsfv-draft-head' );
	await expect( head ).toBeFocused();
	expect( requests, 'a second Enter while writing sends nothing' ).toBe( 1 );
	await expect( section.locator( '.rsfv-draft__title' ) ).toHaveText(
		DRAFT.title
	);
	await expect( section.locator( '.rsfv-draft__description' ) ).toHaveText(
		DRAFT.description
	);

	await page.keyboard.press( 'Tab' );
	await expect(
		section.getByRole( 'button', { name: 'Keep' } )
	).toBeFocused();
	await page.keyboard.press( 'Enter' );

	const name = page.locator( '#rsfv-video-name' );
	await expect( name ).toBeFocused();
	await expect( name ).toHaveValue( DRAFT.title );
	await expect( page.locator( '#rsfv-video-description' ) ).toHaveValue(
		DRAFT.description
	);
	await expect( section.locator( '.rsfv-details__live' ) ).toHaveText(
		'Added to the fields. Save the post to apply them.'
	);

	// Nothing is saved until the post is.
	expect( meta( post, NAME ) ).toBe( '' );
	expect( meta( post, DESC ) ).toBe( '' );

	// The block editor counts the post as changed, so Save is on; the meta box posts with the save.
	const metaBoxSave = page.waitForResponse(
		( r ) =>
			'POST' === r.request().method() &&
			r.url().includes( 'meta-box-loader=1' )
	);
	await page.keyboard.press( 'ControlOrMeta+s' );
	await metaBoxSave;
	await expect.poll( () => meta( post, NAME ) ).toBe( DRAFT.title );
	expect( meta( post, DESC ) ).toBe( DRAFT.description );

	// And they load back.
	await openBlockEditor( page, post );
	await expect( page.locator( '#rsfv-video-name' ) ).toHaveValue(
		DRAFT.title
	);
	await expect( page.locator( '#rsfv-video-description' ) ).toHaveValue(
		DRAFT.description
	);
	expect( requests ).toBe( 1 );
} );

test( 'block editor: a hand edit counts as a change and saves with the shortcut, also without AI', async ( {
	page,
} ) => {
	mode( 'noai' );
	await openBlockEditor( page, post );
	await expect( page.locator( '.rsfv-details__button' ) ).toHaveCount( 0 );
	await page.locator( '#rsfv-video-name' ).fill( 'Typed by hand' );
	await expect
		.poll( () =>
			page.evaluate( () =>
				window.wp.data.select( 'core/editor' ).isEditedPostDirty()
			)
		)
		.toBe( true );
	const metaBoxSave = page.waitForResponse(
		( r ) =>
			'POST' === r.request().method() &&
			r.url().includes( 'meta-box-loader=1' )
	);
	await page.keyboard.press( 'ControlOrMeta+s' );
	await metaBoxSave;
	await expect.poll( () => meta( post, NAME ) ).toBe( 'Typed by hand' );
	expect( meta( post, DESC ) ).toBe( DRAFT.description );
	mode( 'ok' );
} );

test( 'Escape discards: focus back on the button, fields unchanged (checklist 2)', async ( {
	page,
} ) => {
	await page.goto( `/wp-admin/post.php?post=${ product }&action=edit` );
	const section = page.locator( '.rsfv-details' );
	await page.locator( '#rsfv-video-name' ).fill( 'Mine' );

	const button = section.locator( '.rsfv-details__button' );
	await expect( button ).toHaveText( 'Write video details' );
	await button.focus();
	await page.keyboard.press( 'Enter' );
	await expect( section.locator( '#rsfv-draft-head' ) ).toBeFocused();
	await expect( section.locator( '.rsfv-draft__hint' ) ).toBeVisible();

	await page.keyboard.press( 'Escape' );
	await expect( section.locator( '.rsfv-draft' ) ).toHaveCount( 0 );
	await expect( button ).toBeFocused();
	await expect( page.locator( '#rsfv-video-name' ) ).toHaveValue( 'Mine' );
	await expect( page.locator( '#rsfv-video-description' ) ).toHaveValue( '' );
} );

test( 'classic editor: Keep, then Update stores both fields', async ( {
	page,
} ) => {
	await page.goto( `/wp-admin/post.php?post=${ product }&action=edit` );
	const section = page.locator( '.rsfv-details' );
	await section.locator( '.rsfv-details__button' ).click();
	await section.getByRole( 'button', { name: 'Keep' } ).click();
	await expect( page.locator( '#rsfv-video-name' ) ).toHaveValue(
		DRAFT.title
	);
	expect( meta( product, NAME ) ).toBe( '' );

	await page.locator( '#publish' ).click();
	await page.waitForURL( /message=1/ );
	expect( meta( product, NAME ) ).toBe( DRAFT.title );
	expect( meta( product, DESC ) ).toBe( DRAFT.description );
} );

test( 'aborted request: Try again has focus and an alert; Enter clears it at once (checklist 3)', async ( {
	page,
} ) => {
	await page.goto( `/wp-admin/post.php?post=${ product }&action=edit` );
	const section = page.locator( '.rsfv-details' );
	const button = section.locator( '.rsfv-details__button' );

	await page.route( DRAFT_URL, ( route ) => route.abort() );
	await button.focus();
	await page.keyboard.press( 'Enter' );

	await expect( button ).toHaveText( 'Try again' );
	await expect( button ).toBeFocused();
	const alert = section.getByRole( 'alert' );
	await expect( alert ).toBeVisible();
	await expect( alert ).toContainText( "Couldn't write the details." );

	let release;
	const gate = new Promise( ( resolve ) => ( release = resolve ) );
	await page.unroute( DRAFT_URL );
	await page.route( DRAFT_URL, async ( route ) => {
		await gate;
		await route.continue();
	} );
	await page.keyboard.press( 'Enter' );
	await expect( section.getByRole( 'alert' ) ).toHaveCount( 0 );
	await expect( button ).toHaveText( 'Writing…' );
	release();
	await expect( section.locator( '#rsfv-draft-head' ) ).toBeFocused();
} );

test( 'provider errors show the mapped reason', async ( { page } ) => {
	mode( 'fail' );
	await page.goto( `/wp-admin/post.php?post=${ product }&action=edit` );
	const section = page.locator( '.rsfv-details' );
	await section.locator( '.rsfv-details__button' ).click();
	await expect( section.getByRole( 'alert' ) ).toContainText(
		'limit was reached'
	);
	await expect( section.locator( '.rsfv-details__button' ) ).toHaveText(
		'Try again'
	);

	mode( 'gone' );
	await page.reload();
	await section.locator( '.rsfv-details__button' ).click();
	const alert = section.getByRole( 'alert' );
	await expect( alert ).toContainText( 'No AI provider is connected.' );
	// The administrator gets the Connectors link.
	await expect( alert.getByRole( 'link' ) ).toHaveAttribute(
		'href',
		/options-connectors\.php/
	);
	await expect( section.locator( '.rsfv-details__button' ) ).toHaveText(
		'Write video details'
	);
	mode( 'ok' );
} );

test( 'no AI support: no button, no help line, fields stay (checklist 4)', async ( {
	page,
} ) => {
	mode( 'noai' );
	await page.goto( `/wp-admin/post.php?post=${ product }&action=edit` );
	const section = page.locator( '.rsfv-details' );
	await expect( section ).toBeVisible();
	await expect( section.locator( '.rsfv-details__button' ) ).toHaveCount( 0 );
	await expect( section.locator( '.rsfv-details__write' ) ).toHaveCount( 0 );
	await expect( page.locator( '#rsfv-video-name' ) ).toBeVisible();
	await expect( page.locator( '#rsfv-video-description' ) ).toBeVisible();
	mode( 'ok' );
} );

test( 'no section without a video or with Yoast Video SEO (checklist 5)', async ( {
	page,
} ) => {
	await page.goto( `/wp-admin/post.php?post=${ plain }&action=edit` );
	await expect( page.locator( '#featured-video' ) ).toBeVisible();
	await expect( page.locator( '.rsfv-details' ) ).toHaveCount( 0 );

	mode( 'yoast' );
	await page.goto( `/wp-admin/post.php?post=${ product }&action=edit` );
	await expect( page.locator( '#featured-video' ) ).toBeVisible();
	await expect( page.locator( '.rsfv-details' ) ).toHaveCount( 0 );
	mode( 'ok' );
} );
