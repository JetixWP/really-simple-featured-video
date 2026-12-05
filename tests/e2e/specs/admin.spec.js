/**
 * Admin screens: the PRO upgrade card, the Limited Time Offer box and the Featured Video box.
 *
 * @package
 */

const { test, expect } = require( '@playwright/test' );
const { wp, shell } = require( '../wp' );

const card = '.rsfv-upgrade-card';

test.describe.configure( { mode: 'serial' } );

const offer = '.rsfv-bf';
const checkout = 'a[href*="checkout.freemius.com"]';

/**
 * Log in as another administrator in a fresh context.
 *
 * @param {import('@playwright/test').Browser} browser Browser.
 * @param {string}                             baseURL Site URL.
 * @return {Promise<import('@playwright/test').BrowserContext>} Context with one logged-in page.
 */
async function loginAsAdmin2( browser, baseURL ) {
	try {
		wp( [
			'user',
			'create',
			'admin2',
			'admin2@example.org',
			'--role=administrator',
			'--user_pass=password',
		] );
	} catch ( e ) {
		// Already there from an earlier run.
	}

	const context = await browser.newContext( {
		baseURL,
		storageState: { cookies: [], origins: [] },
	} );
	const page = await context.newPage();
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', 'admin2' );
	await page.fill( '#user_pass', 'password' );
	await page.click( '#wp-submit' );
	await page.waitForURL( /wp-admin/ );
	await page.goto( '/wp-admin/admin.php?page=rsfv-settings' );
	const skip = page.locator( '#skip_activation' );
	if ( await skip.isVisible().catch( () => false ) ) {
		await skip.click();
	}
	return context;
}

test.describe( 'PRO upgrade card', () => {
	test( 'shows on Video Tools for an administrator', async ( { page } ) => {
		await page.goto( '/wp-admin/admin.php?page=rsfv-tools' );
		await expect( page.locator( card ) ).toBeVisible();
		await expect( page.locator( `${ card } a` ) ).toHaveAttribute(
			'href',
			/utm_campaign=tools-sidebar/
		);
		await expect( page.locator( offer ) ).toHaveCount( 0 );
		await expect( page.locator( checkout ) ).toHaveCount( 0 );
	} );

	test( 'is not on the dashboard, plugins screen or Video Studio', async ( {
		page,
	} ) => {
		for ( const url of [
			'/wp-admin/',
			'/wp-admin/plugins.php',
			'/wp-admin/admin.php?page=rsfv-studio',
		] ) {
			await page.goto( url );
			await expect( page.locator( card ), url ).toHaveCount( 0 );
			await expect( page.locator( offer ), url ).toHaveCount( 0 );
			await expect( page.locator( checkout ), url ).toHaveCount( 0 );
			await expect(
				page
					.locator( '.notice, .updated, .error' )
					.filter( { hasText: /Featured Video|RSFV/i } ),
				url
			).toHaveCount( 0 );
		}
	} );
} );

test.describe( 'Limited Time Offer box', () => {
	test( 'shows once in the Settings sidebar instead of the card, with the coupon on every checkout link', async ( {
		page,
	} ) => {
		await page.goto( '/wp-admin/admin.php?page=rsfv-settings' );
		const box = page.locator( `.sidebar ${ offer }` );
		await expect( box ).toHaveCount( 1 );
		await expect( box ).toBeVisible();
		await expect( page.locator( card ) ).toHaveCount( 0 );

		await expect( box.locator( '.rsfv-bf__eyebrow' ) ).toHaveText(
			'Limited Time Offer'
		);
		await expect( box ).not.toContainText( /Black Friday|Ends December/ );
		await expect(
			box.locator( '.screen-reader-text', { hasText: 'Offer price' } )
		).toHaveCount( 2 );
		await expect( box ).toContainText(
			'video position in the gallery, custom aspect ratio, gallery thumbnail'
		);
		await expect( box ).toContainText( 'Krishna' );
		await expect(
			box.getByRole( 'link', { name: /Compare free vs PRO/ } )
		).toBeVisible();
		await expect( box.locator( 'button' ) ).toHaveCount( 0 );

		const links = await page
			.locator( checkout )
			.evaluateAll( ( els ) => els.map( ( a ) => a.href ) );
		expect( links ).toHaveLength( 3 );
		for ( const href of links ) {
			expect( href ).toMatch(
				/^https:\/\/checkout\.freemius\.com\/plugin\/8537\/plan\/37071\/licenses\/(1|unlimited)\/\?billing_cycle=lifetime&coupon=BLACKFRIDAY26&hide_coupon=true$/
			);
		}
	} );

	test( 'is on other Settings tabs but not the Upgrade tab', async ( {
		page,
	} ) => {
		await page.goto( '/wp-admin/admin.php?page=rsfv-settings&tab=help' );
		await expect( page.locator( offer ) ).toHaveCount( 1 );
		await page.goto( '/wp-admin/admin.php?page=rsfv-settings&tab=upgrade' );
		await expect(
			page.locator( '.nav-tab-upgrade.nav-tab-active' )
		).toBeVisible();
		await expect( page.locator( offer ) ).toHaveCount( 0 );
		await expect( page.locator( checkout ) ).toHaveCount( 0 );
	} );

	test( 'dismissing the card on Video Tools leaves the offer box on Settings', async ( {
		page,
	} ) => {
		await page.goto( '/wp-admin/admin.php?page=rsfv-tools' );
		await page.locator( `${ card } .rsfv-upgrade-card__dismiss` ).click();
		await expect( page.locator( card ) ).toHaveCount( 0 );

		// WordPress saves the setting to the user on the next admin load.
		await page.goto( '/wp-admin/admin.php?page=rsfv-settings' );
		await expect( page.locator( offer ) ).toHaveCount( 1 );
		await page.goto( '/wp-admin/admin.php?page=rsfv-tools' );
		await expect( page.locator( '.rsfv-sidebar' ) ).toBeVisible();
		await expect( page.locator( card ) ).toHaveCount( 0 );

		const saved = wp( [
			'user',
			'meta',
			'get',
			'admin',
			'wp_user-settings',
		] );
		expect( saved ).toContain( 'rsfvupgradecard=hidden' );
	} );

	test( 'another administrator still sees the card and the box', async ( {
		browser,
		baseURL,
	} ) => {
		const context = await loginAsAdmin2( browser, baseURL );
		const page = context.pages()[ 0 ];
		await page.goto( '/wp-admin/admin.php?page=rsfv-settings' );
		await expect( page.locator( offer ) ).toHaveCount( 1 );
		await page.goto( '/wp-admin/admin.php?page=rsfv-tools' );
		await expect( page.locator( card ) ).toHaveCount( 1 );
		await context.close();
	} );

	test( 'neither shows when PRO is active', async ( { page } ) => {
		shell(
			'mkdir -p wp-content/mu-plugins && cp wp-content/plugins/really-simple-featured-video/tests/e2e/fixtures/rsfv-e2e-pro.php wp-content/mu-plugins/rsfv-e2e-pro.php'
		);
		try {
			await page.goto( '/wp-admin/admin.php?page=rsfv-settings' );
			await expect(
				page.locator( '.rsfv-wrapper .sidebar' )
			).toBeAttached();
			await expect( page.locator( offer ) ).toHaveCount( 0 );
			await expect( page.locator( checkout ) ).toHaveCount( 0 );
			await expect( page.locator( card ) ).toHaveCount( 0 );
		} finally {
			shell( 'rm -f wp-content/mu-plugins/rsfv-e2e-pro.php' );
		}
	} );
} );

test.describe( 'Featured Video box', () => {
	test( 'is on the product edit screen', async ( { page } ) => {
		const id = wp( [
			'post',
			'list',
			'--post_type=product',
			'--name=rsfv-self-hosted-product',
			'--field=ID',
		] );
		await page.goto( `/wp-admin/post.php?post=${ id }&action=edit` );

		const box = page.locator( '#featured-video' );
		await expect( box ).toBeVisible();

		// Where it sits in the sidebar, for the readme wording.
		const order = await page
			.locator( '#side-sortables > .postbox' )
			.evaluateAll( ( boxes ) => boxes.map( ( b ) => b.id ) );
		test.info().annotations.push( {
			type: 'side-boxes',
			description: order.join( ', ' ),
		} );
	} );

	test( 'is in the block editor sidebar for posts', async ( { page } ) => {
		const id = wp( [
			'post',
			'list',
			'--post_type=post',
			'--name=rsfv-video-post',
			'--field=ID',
		] );
		await page.goto( `/wp-admin/post.php?post=${ id }&action=edit` );

		// Close the welcome guide if it shows.
		const guide = page.getByRole( 'button', { name: 'Close' } );
		if ( await guide.isVisible( { timeout: 3000 } ).catch( () => false ) ) {
			await guide.click();
		}

		await expect( page.locator( '#featured-video' ) ).toBeAttached( {
			timeout: 20000,
		} );
	} );
} );
