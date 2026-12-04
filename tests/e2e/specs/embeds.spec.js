/**
 * 2.1.0, per theme: click-to-load embeds, consent placeholder, shop card titles and VideoObject schema.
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
test.use( { storageState: { cookies: [], origins: [] } } );

// The shop-title check needs themes whose loop cards stack media over the title.
const TITLE_THEMES = [ 'storefront', 'twentytwentyfive' ];
const VIDEO_HOSTS = /youtube\.com|ytimg\.com|vimeo\.com|vimeocdn\.com|googlevideo\.com/;

/**
 * Set or delete one RSFV option.
 *
 * @param {string}      key   Option key.
 * @param {*}           value Value, or null to delete.
 */
function setOption( key, value ) {
	const php = null === value
		? `\\RSFV\\Options::get_instance()->delete( ${ JSON.stringify( key ) } );`
		: `\\RSFV\\Options::get_instance()->set( ${ JSON.stringify( key ) }, ${ JSON.stringify( value ) } );`;
	wp( [ 'eval', php ] );
}

/**
 * Collect layout shifts inside video boxes.
 *
 * @param {import('@playwright/test').Page} page Page.
 */
async function watchShifts( page ) {
	await page.addInitScript( () => {
		window.rsfvShifts = [];
		new PerformanceObserver( ( list ) => {
			for ( const entry of list.getEntries() ) {
				if ( entry.hadRecentInput ) {
					continue;
				}
				for ( const source of entry.sources || [] ) {
					if ( source.node && source.node.closest && source.node.closest( '[data-rsfv-video]' ) ) {
						window.rsfvShifts.push( entry.value );
					}
				}
			}
		} ).observe( { type: 'layout-shift', buffered: true } );
	} );
}

// A consent banner in opt-in mode: without one, the Consent API treats consent as given.
const consentApi = () => 'optin' === wp( [ 'eval', 'echo function_exists( "wp_get_consent_type" ) ? wp_get_consent_type() : "";' ] );

test.beforeAll( async ( { theme } ) => {
	wp( [ 'theme', 'activate', theme ] );
	setOption( 'click_to_load_embeds', true );
	setOption( 'consent_mode', false );
	// Fill the cache (oEmbed facts and local posters) the way the save hook's cron job would.
	wp( [ 'eval', 'foreach ( get_posts( array( "post_type" => "any", "posts_per_page" => -1, "meta_key" => "rsfv_source", "meta_value" => "embed", "fields" => "ids" ) ) as $id ) { do_action( "rsfv_refresh_meta_cache", $id ); }' ] );
} );

test.afterAll( async () => {
	setOption( 'click_to_load_embeds', null );
	setOption( 'consent_mode', null );
} );

test( 'click-to-load: poster first, player after the click, no shift', async ( { context } ) => {
	for ( const path of [ '/product/rsfv-youtube-product/', '/rsfv-shortcode-page/' ] ) {
		// A fresh tab per page, so the last page's player can't add requests to this one.
		const page = await context.newPage();
		const hosts = [];
		page.on( 'request', ( r ) => VIDEO_HOSTS.test( new URL( r.url() ).host ) && hosts.push( r.url() ) );
		await watchShifts( page );
		await page.goto( path, { waitUntil: 'load' } );

		// WooCommerce's gallery stacks every slide until its slider starts; measure after that.
		await page.waitForFunction( () => {
			const gallery = document.querySelector( '.woocommerce-product-gallery' );
			return ! gallery || '1' === getComputedStyle( gallery ).opacity;
		} );

		const box = page.locator( '.rsfv-ctl' ).first();
		await expect( box ).toBeVisible();
		await expect( page.locator( '[data-rsfv-video] iframe' ) ).toHaveCount( 0 );
		expect( hosts, `${ path }: nothing loads from the video host before the click` ).toEqual( [] );

		const before = await box.boundingBox();
		await box.getByRole( 'button', { name: /^Play video: / } ).focus();
		await page.keyboard.press( 'Enter' );

		const frame = box.locator( 'iframe' );
		await expect( frame ).toBeAttached();
		expect( await frame.getAttribute( 'src' ) ).toMatch( /autoplay=1/ );
		await expect( box.locator( '.rsfv-ctl__poster, .rsfv-ctl__play' ) ).toHaveCount( 0 );
		const after = await box.boundingBox();
		expect( Math.abs( after.height - before.height ), path ).toBeLessThan( 1 );
		expect( await page.evaluate( () => window.rsfvShifts.reduce( ( a, b ) => a + b, 0 ) ), path ).toBe( 0 );
		// The play click must not open the WooCommerce lightbox.
		await expect( page.locator( '.pswp--open' ) ).toHaveCount( 0 );
		await page.close();
	}
} );

test( 'no poster (download blocked): a play card with the host chip, same size, still plays', async ( { context } ) => {
	// A product whose poster download fails, as on hosts that block outgoing requests or in Playground.
	const out = wp( [
		'eval',
		`$p = new WC_Product_Simple();
		$p->set_name( 'RSFV No Poster Product' );
		$p->set_slug( 'rsfv-noposter-product' );
		$p->set_status( 'publish' );
		$id = $p->save();
		update_post_meta( $id, '_rsfv_e2e', 1 );
		update_post_meta( $id, RSFV_SOURCE_META_KEY, 'embed' );
		update_post_meta( $id, RSFV_EMBED_META_KEY, 'https://vimeo.com/76979871' );
		add_filter( 'pre_http_request', function ( $pre, $args, $url ) {
			return false !== strpos( $url, 'vimeocdn.com' ) ? new WP_Error( 'blocked', 'Blocked for the test.' ) : $pre;
		}, 10, 3 );
		do_action( \\RSFV\\Embeds\\Meta_Cache::CRON, $id );
		wp_clear_scheduled_hook( \\RSFV\\Embeds\\Meta_Cache::CRON, array( $id ) );
		echo $id . ' ' . \\RSFV\\Embeds\\Meta_Cache::get( $id )['error'];`,
	] ).split( '\n' ).pop();
	const [ id, cacheError ] = out.split( ' ' );
	try {
		expect( cacheError ).toBe( 'poster-failed' );

		const page = await context.newPage();
		const hosts = [];
		page.on( 'request', ( r ) => VIDEO_HOSTS.test( new URL( r.url() ).host ) && hosts.push( r.url() ) );
		await watchShifts( page );
		await page.goto( '/product/rsfv-noposter-product/', { waitUntil: 'load' } );
		await page.waitForFunction( () => {
			const gallery = document.querySelector( '.woocommerce-product-gallery' );
			return ! gallery || '1' === getComputedStyle( gallery ).opacity;
		} );

		const box = page.locator( '.rsfv-ctl.no-poster' ).first();
		await expect( box ).toBeVisible();
		await expect( box.locator( 'img' ) ).toHaveCount( 0 );
		await expect( box.getByRole( 'button', { name: /^Play video: / } ) ).toBeVisible();
		await expect( box.locator( '.rsfv-ctl__host' ) ).toHaveText( 'Vimeo video' );
		await expect( box.locator( '.rsfv-ctl__host' ) ).toBeVisible();
		// A card, not a black hole: a light neutral background.
		const bg = await box.evaluate( ( el ) => getComputedStyle( el ).backgroundColor );
		expect( bg ).toBe( 'rgb(240, 240, 241)' );
		const before = await box.boundingBox();
		expect( before.width / before.height ).toBeCloseTo( 16 / 9, 1 );
		expect( hosts ).toEqual( [] );

		await box.getByRole( 'button', { name: /^Play video: / } ).click();
		await expect( box.locator( 'iframe' ) ).toBeAttached();
		const after = await box.boundingBox();
		expect( Math.abs( after.height - before.height ) ).toBeLessThan( 1 );
		expect( await page.evaluate( () => window.rsfvShifts.reduce( ( a, b ) => a + b, 0 ) ) ).toBe( 0 );
		await page.close();
	} finally {
		wp( [ 'post', 'delete', id, '--force' ] );
	}
} );

test( 'shop: titles under video cards line up with image cards', async ( { page, theme } ) => {
	test.skip( ! TITLE_THEMES.includes( theme ), `${ theme } lays out shop cards differently` );

	for ( const ctl of [ true, false ] ) {
		setOption( 'click_to_load_embeds', ctl );
		await page.goto( '/shop/' );
		const offsets = await page.evaluate( () => [ ...document.querySelectorAll( 'li.product' ) ].map( ( li ) => {
			const title = li.querySelector( '.woocommerce-loop-product__title, .wp-block-post-title, h2, h3' );
			return {
				embed: !! li.querySelector( 'iframe, .rsfv-ctl' ),
				self: !! li.querySelector( 'video' ),
				top: Math.round( title.getBoundingClientRect().top - li.getBoundingClientRect().top ),
			};
		} ) );
		const embed = offsets.filter( ( o ) => o.embed ).map( ( o ) => o.top );
		const self = offsets.filter( ( o ) => o.self ).map( ( o ) => o.top );
		expect( embed.length ).toBeGreaterThan( 0 );
		expect( self.length ).toBeGreaterThan( 0 );
		// Same 16:9 box: an embed card's title sits where a self-hosted card's does.
		for ( const top of embed ) {
			expect( Math.abs( top - self[ 0 ] ), `click-to-load ${ ctl ? 'on' : 'off' }` ).toBeLessThanOrEqual( 1 );
		}
	}
	setOption( 'click_to_load_embeds', true );
} );

test( 'one VideoObject on a video product, none on a plain one', async ( { page } ) => {
	await page.goto( '/product/rsfv-youtube-product/' );
	const blocks = page.locator( 'script.rsfv-video-schema' );
	await expect( blocks ).toHaveCount( 1 );
	const schema = JSON.parse( await blocks.textContent() );
	expect( schema[ '@type' ] ).toBe( 'VideoObject' );
	expect( schema.embedUrl ).toContain( 'youtube.com/embed/' );
	expect( schema.thumbnailUrl ).toBeTruthy();

	await page.goto( '/product/rsfv-plain-product/' );
	await expect( page.locator( 'script.rsfv-video-schema' ) ).toHaveCount( 0 );
} );

test( 'consent: placeholder until "Load video", nothing from the host before', async ( { page } ) => {
	test.skip( ! consentApi(), 'Needs the WP Consent API plugin and a consent banner in opt-in mode' );
	setOption( 'consent_mode', true );

	const hosts = [];
	page.on( 'request', ( r ) => VIDEO_HOSTS.test( new URL( r.url() ).host ) && hosts.push( r.url() ) );
	await page.goto( '/product/rsfv-youtube-product/' );

	const box = page.locator( '.rsfv-ctl--consent' ).first();
	await expect( box ).toBeVisible();
	const load = box.getByRole( 'button', { name: 'Load video' } );
	await expect( load ).toBeVisible();
	expect( hosts ).toEqual( [] );

	await load.click();
	await expect( page.locator( '[data-rsfv-video] iframe' ).first() ).toBeAttached();
	await expect( page.locator( '[data-rsfv-video][aria-label$="not loaded"]' ) ).toHaveCount( 0 );
	setOption( 'consent_mode', false );
} );
