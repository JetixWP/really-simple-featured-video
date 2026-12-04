/**
 * 2.0.0, per theme: video position, variation image, aspect presets and the admin-bar check.
 *
 * @package RSFV
 */

const base = require( '@playwright/test' );
const { wp } = require( '../wp' );

const test = base.test.extend( {
	theme: [ 'twentytwentyfive', { option: true } ],
} );
const { expect } = base;

test.describe.configure( { mode: 'serial' } );

const visitor = { cookies: [], origins: [] };

// Themes whose gallery always shows the video first (the setting says so).
const FIRST_ONLY = [ 'blocksy' ];

/**
 * Set or delete one RSFV option.
 *
 * @param {string}      key   Option key.
 * @param {string|null} value Value, or null to delete.
 */
function setOption( key, value ) {
	const php = null === value
		? `\\RSFV\\Options::get_instance()->delete( ${ JSON.stringify( key ) } );`
		: `\\RSFV\\Options::get_instance()->set( ${ JSON.stringify( key ) }, ${ JSON.stringify( value ) } );`;
	wp( [ 'eval', php ] );
}

/**
 * Main gallery order: V for the video, else the image's base name (red, blue, green).
 *
 * @param {import('@playwright/test').Page} page Page.
 * @return {Promise<string>} Order, e.g. "red V blue green".
 */
async function galleryOrder( page ) {
	return page.evaluate( () => {
		const gallery = document.querySelector( '.product .woocommerce-product-gallery, .product .images' );
		if ( ! gallery ) {
			return 'no gallery';
		}
		const out = [];
		gallery.querySelectorAll( '.rsfv-video, img' ).forEach( ( el ) => {
			if ( el.closest( '.flex-control-nav, .flexy-pills, .ct-thumbs' ) ) {
				return;
			}
			if ( el.classList.contains( 'rsfv-video' ) ) {
				out.push( 'V' );
				return;
			}
			const name = ( el.getAttribute( 'src' ) || '' ).split( '/' ).pop();
			const color = ( name.match( /rsfv-(red|blue|green)/ ) || [] )[ 1 ];
			if ( color ) {
				out.push( color );
			}
		} );
		return out.filter( ( x, i, a ) => x !== a[ i - 1 ] ).join( ' ' );
	} );
}

/**
 * Width / height of the first gallery video.
 *
 * @param {import('@playwright/test').Page} page Page.
 * @return {Promise<number>} Ratio.
 */
async function videoRatio( page ) {
	const video = page.locator( '.woocommerce-product-gallery video.rsfv-video, .product .images video.rsfv-video' ).first();
	await expect( video ).toBeVisible();
	return video.evaluate( ( el ) => {
		const r = el.getBoundingClientRect();
		return r.width / r.height;
	} );
}

test.beforeAll( async ( { theme } ) => {
	wp( [ 'theme', 'activate', theme ] );
	setOption( 'global-woo-video-order', null );
	setOption( 'global-aspect-ratio', null );
} );

test.afterAll( async () => {
	setOption( 'global-woo-video-order', null );
	setOption( 'global-aspect-ratio', null );
} );

test.describe( 'as a visitor', () => {
	test.use( { storageState: visitor } );

	test( 'video position: first, second and last', async ( { page, theme } ) => {
		const expected = FIRST_ONLY.includes( theme )
			? { first: 'V red blue green', second: 'V red blue green', last: 'V red blue green' }
			: { first: 'V red blue green', second: 'red V blue green', last: 'red blue green V' };

		for ( const order of [ 'first', 'second', 'last' ] ) {
			setOption( 'global-woo-video-order', order );
			await page.goto( '/product/rsfv-self-hosted-product/' );
			await expect.poll( () => galleryOrder( page ), { message: order } ).toBe( expected[ order ] );
		}
		setOption( 'global-woo-video-order', null );
	} );

	test( 'picking a variation shows its image and keeps the video', async ( { page } ) => {
		const errors = [];
		page.on( 'pageerror', ( e ) => errors.push( String( e ) ) );
		await page.goto( '/product/rsfv-variable-product/' );

		const gallery = page.locator( '.product .woocommerce-product-gallery, .product .images' ).first();
		await expect( gallery.locator( '.rsfv-video' ).first() ).toBeAttached();

		const select = page.locator( 'form.variations_form select' ).first();
		await select.selectOption( { label: 'Blue' } );
		await expect.poll( () => galleryOrder( page ) ).toMatch( /^V blue\b/ );
		await expect( gallery.locator( '.rsfv-video' ).first() ).toBeAttached();

		await select.selectOption( '' );
		await expect.poll( () => galleryOrder( page ) ).toMatch( /^V red\b/ );
		expect( errors ).toEqual( [] );
	} );

	test( 'aspect: Default keeps 16:9, 9:16 and Natural show the vertical video tall', async ( { page } ) => {
		await page.goto( '/product/rsfv-vertical-product/' );
		expect( await videoRatio( page ) ).toBeCloseTo( 16 / 9, 1 );

		for ( const preset of [ 'nine-sixteen', 'natural' ] ) {
			setOption( 'global-aspect-ratio', preset );
			await page.goto( '/product/rsfv-vertical-product/' );
			expect( await videoRatio( page ), preset ).toBeCloseTo( 9 / 16, 1 );
		}
		setOption( 'global-aspect-ratio', null );
	} );

	test( 'visitors get no diagnostics item or script', async ( { page } ) => {
		await page.goto( '/product/rsfv-self-hosted-product/' );
		await expect( page.locator( '#wp-admin-bar-rsfv-diagnostics' ) ).toHaveCount( 0 );
		expect( await page.content() ).not.toContain( 'rsfv-diag' );
	} );
} );

test.describe( 'as an editor', () => {
	test( 'diagnostics stay hidden when the video is on the page', async ( { page } ) => {
		await page.goto( '/product/rsfv-self-hosted-product/' );
		const node = page.locator( '#wp-admin-bar-rsfv-diagnostics' );
		await expect( node ).toBeAttached();
		await page.waitForTimeout( 1500 );
		await expect( node ).toBeHidden();
	} );

	test( 'diagnostics name the cause when the post type is off', async ( { page } ) => {
		const id = wp( [ 'eval', 'echo wp_insert_post( array( "post_type" => "page", "post_status" => "publish", "post_title" => "RSFV Diag Page", "post_name" => "rsfv-diag-page", "meta_input" => array( "_rsfv_e2e" => 1, "rsfv_source" => "embed", "rsfv_featured_embed_video" => "https://vimeo.com/76979871" ) ) );' ] );
		try {
			await page.goto( '/rsfv-diag-page/' );
			const node = page.locator( '#wp-admin-bar-rsfv-diagnostics' );
			await expect( node ).toBeVisible();
			await expect( node ).toContainText( 'Featured video off for Pages' );

			// Keyboard: Tab reaches the item, Enter opens it, the next Tab lands on its link.
			let reached = false;
			for ( let i = 0; i < 60 && ! reached; i++ ) {
				await page.keyboard.press( 'Tab' );
				reached = await page.evaluate( () => !! document.activeElement?.closest( '#wp-admin-bar-rsfv-diagnostics' ) );
			}
			expect( reached, 'Tab reaches the diagnostics item' ).toBe( true );
			await page.keyboard.press( 'Enter' );
			await expect( node.locator( '.ab-sub-wrapper' ) ).toBeVisible();
			await page.keyboard.press( 'Tab' );
			expect( await page.evaluate( () => ( document.activeElement?.closest( '#wp-admin-bar-rsfv-diagnostics .ab-sub-wrapper' ) ? document.activeElement.tagName : '' ) ) ).toBe( 'A' );
		} finally {
			wp( [ 'post', 'delete', id.split( '\n' ).pop(), '--force' ] );
		}
	} );
} );
