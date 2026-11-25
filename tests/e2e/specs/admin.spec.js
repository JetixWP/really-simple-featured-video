/**
 * Admin screens: the PRO upgrade card and the Featured Video box.
 *
 * @package RSFV
 */

const { test, expect } = require( '@playwright/test' );
const { wp } = require( '../wp' );

const card = '.rsfv-upgrade-card';

test.describe.configure( { mode: 'serial' } );

test.describe( 'PRO upgrade card', () => {
	test( 'shows on Video Tools for an administrator', async ( { page } ) => {
		await page.goto( '/wp-admin/admin.php?page=rsfv-tools' );
		await expect( page.locator( card ) ).toBeVisible();
		await expect( page.locator( `${ card } a` ) ).toHaveAttribute( 'href', /utm_campaign=tools-sidebar/ );
	} );

	test( 'shows once in the Settings sidebar, with no checkout links', async ( { page } ) => {
		await page.goto( '/wp-admin/admin.php?page=rsfv-settings' );
		await expect( page.locator( card ) ).toHaveCount( 1 );
		await expect( page.locator( 'a[href*="checkout.freemius.com"]' ) ).toHaveCount( 0 );
	} );

	test( 'is not on the dashboard, plugins screen or Video Studio', async ( { page } ) => {
		for ( const url of [ '/wp-admin/', '/wp-admin/plugins.php', '/wp-admin/admin.php?page=rsfv-studio' ] ) {
			await page.goto( url );
			await expect( page.locator( card ), url ).toHaveCount( 0 );
			await expect( page.locator( '.notice, .updated, .error' ).filter( { hasText: /Featured Video|RSFV/i } ), url ).toHaveCount( 0 );
		}
	} );

	test( 'dismissing it hides it for this user on both screens', async ( { page } ) => {
		await page.goto( '/wp-admin/admin.php?page=rsfv-settings' );
		await page.locator( `${ card } .rsfv-upgrade-card__dismiss` ).click();
		await expect( page.locator( card ) ).toHaveCount( 0 );

		// WordPress saves the setting to the user on the next admin load.
		await page.goto( '/wp-admin/admin.php?page=rsfv-settings' );
		await expect( page.locator( card ) ).toHaveCount( 0 );
		await page.goto( '/wp-admin/admin.php?page=rsfv-tools' );
		await expect( page.locator( '.rsfv-sidebar' ) ).toBeVisible();
		await expect( page.locator( card ) ).toHaveCount( 0 );

		const saved = wp( [ 'user', 'meta', 'get', 'admin', 'wp_user-settings' ] );
		expect( saved ).toContain( 'rsfvupgradecard=hidden' );
	} );

	test( 'another administrator still sees it', async ( { browser, baseURL } ) => {
		try {
			wp( [ 'user', 'create', 'admin2', 'admin2@example.org', '--role=administrator', '--user_pass=password' ] );
		} catch ( e ) {
			// Already there from an earlier run.
		}

		const context = await browser.newContext( { baseURL, storageState: { cookies: [], origins: [] } } );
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
			await page.goto( '/wp-admin/admin.php?page=rsfv-settings' );
		}
		await expect( page.locator( card ) ).toHaveCount( 1 );
		await context.close();
	} );
} );

test.describe( 'Featured Video box', () => {
	test( 'is on the product edit screen', async ( { page } ) => {
		const id = wp( [ 'post', 'list', '--post_type=product', '--name=rsfv-self-hosted-product', '--field=ID' ] );
		await page.goto( `/wp-admin/post.php?post=${ id }&action=edit` );

		const box = page.locator( '#featured-video' );
		await expect( box ).toBeVisible();

		// Where it sits in the sidebar, for the readme wording.
		const order = await page.locator( '#side-sortables > .postbox' ).evaluateAll( ( boxes ) => boxes.map( ( b ) => b.id ) );
		test.info().annotations.push( { type: 'side-boxes', description: order.join( ', ' ) } );
	} );

	test( 'is in the block editor sidebar for posts', async ( { page } ) => {
		const id = wp( [ 'post', 'list', '--post_type=post', '--name=rsfv-video-post', '--field=ID' ] );
		await page.goto( `/wp-admin/post.php?post=${ id }&action=edit` );

		// Close the welcome guide if it shows.
		const guide = page.getByRole( 'button', { name: 'Close' } );
		if ( await guide.isVisible( { timeout: 3000 } ).catch( () => false ) ) {
			await guide.click();
		}

		await expect( page.locator( '#featured-video' ) ).toBeAttached( { timeout: 20000 } );
	} );
} );
