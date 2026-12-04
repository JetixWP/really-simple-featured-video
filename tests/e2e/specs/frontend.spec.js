/**
 * Front end, per theme: product gallery, shop, posts, block and shortcode.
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

test.beforeAll( async ( { theme } ) => {
	wp( [ 'theme', 'activate', theme ] );
} );

// Visitors, not the admin: the front end as shoppers see it.
test.use( { storageState: { cookies: [], origins: [] } } );

test( 'product gallery shows the self-hosted video', async ( { page } ) => {
	await page.goto( '/product/rsfv-self-hosted-product/' );
	const video = page.locator( 'video.rsfv-video' ).first();
	await expect( video ).toBeAttached();
	await expect( video ).toHaveAttribute( 'src', /rsfv-test.*\.mp4/ );
} );

test( 'product gallery shows the YouTube video', async ( { page } ) => {
	await page.goto( '/product/rsfv-youtube-product/' );
	await expect( page.locator( 'iframe.rsfv-video[src*="youtube"]' ).first() ).toBeAttached();
} );

test( 'product without a video keeps its image', async ( { page } ) => {
	await page.goto( '/product/rsfv-plain-product/' );
	// Related products below may have videos; only the product's own gallery counts.
	await expect( page.locator( '.woocommerce-product-gallery .rsfv-video' ) ).toHaveCount( 0 );
	await expect( page.locator( 'img[src*="rsfv-red"]' ).first() ).toBeAttached();
} );

test( 'shop page shows the product video', async ( { page } ) => {
	await page.goto( '/shop/' );
	await expect( page.locator( 'video.rsfv-video[src*="rsfv-test"]' ).first() ).toBeAttached();
} );

test( 'single post shows its featured video', async ( { page, theme } ) => {
	await page.goto( '/rsfv-video-post/' );
	const video = page.locator( 'video.rsfv-video[src*="rsfv-test"]' );
	const image = page.locator( 'img[src*="rsfv-red"]' );

	// The video goes where the theme shows the featured image. Some themes (Astra, Blocksy)
	// show none on single posts by default; then there is nothing to replace.
	if ( 0 === ( await video.count() ) && 0 === ( await image.count() ) ) {
		test.skip( true, `${ theme } shows no featured image on single posts by default` );
	}

	await expect( video.first() ).toBeAttached();
	await expect( image ).toHaveCount( 0 );
} );

test( 'blog archive shows the featured video', async ( { page } ) => {
	await page.goto( '/' );
	await expect( page.locator( 'video.rsfv-video[src*="rsfv-test"]' ).first() ).toBeAttached();
} );

test( 'Featured Video block renders', async ( { page } ) => {
	await page.goto( '/rsfv-block-page/' );
	await expect( page.locator( '.wp-block-rsfv-featured-video video[src*="rsfv-test"]' ) ).toBeAttached();
} );

test( 'shortcode renders the other post\'s Vimeo video', async ( { page } ) => {
	await page.goto( '/rsfv-shortcode-page/' );
	await expect( page.locator( 'iframe[src*="vimeo"]' ).first() ).toBeAttached();
} );
