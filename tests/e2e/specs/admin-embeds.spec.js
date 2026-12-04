/**
 * 2.1.0 admin: the faster-embeds card and the Featured Video Plus importer, with
 * Featured Video Plus active (a test stub at its plugin path, since it left WordPress.org).
 *
 * @package RSFV
 */

const { test, expect } = require( '@playwright/test' );
const { wp, shell } = require( '../wp' );

test.describe.configure( { mode: 'serial' } );

const FVP_STUB = 'wp-content/plugins/featured-video-plus/featured-video-plus.php';
const TOOLS = '/wp-admin/admin.php?page=rsfv-tools#import';

/**
 * Post ID by slug.
 *
 * @param {string} slug Post slug.
 * @return {string} ID.
 */
const idOf = ( slug ) => wp( [ 'post', 'list', '--post_type=post,page', '--post_status=any', `--name=${ slug }`, '--field=ID' ] ).split( '\n' ).pop();

/**
 * Set the FVP data of a fixture post as valid or not.
 *
 * @param {string}  id    Post ID.
 * @param {boolean} valid Valid.
 */
const setValid = ( id, valid ) =>
	wp( [ 'eval', `$v = get_post_meta( ${ id }, '_fvp_video', true ); $v['valid'] = ${ valid ? 'true' : 'false' }; update_post_meta( ${ id }, '_fvp_video', $v );` ] );

/**
 * The element that has focus: its tag and classes.
 *
 * @param {import('@playwright/test').Page} page Page.
 */
const focused = ( page ) => page.evaluate( () => `${ document.activeElement.tagName } ${ document.activeElement.className }` );

test.describe( 'Faster embeds card', () => {
	test.beforeAll( () => {
		wp( [ 'eval', '\\RSFV\\Options::get_instance()->delete( "click_to_load_embeds" ); delete_option( "rsfv_install_version" ); delete_user_option( 1, "user-settings" );' ] );
	} );

	test.afterAll( () => {
		wp( [ 'eval', '\\RSFV\\Options::get_instance()->delete( "click_to_load_embeds" );' ] );
	} );

	test( 'a failed save keeps focus on "Try again", and a retry clears the error', async ( { page } ) => {
		await page.goto( '/wp-admin/admin.php?page=rsfv-settings' );
		const card = page.locator( '.rsfv-embeds-card' );
		await expect( card ).toBeVisible();

		await page.route( '**/admin-ajax.php', ( route ) => route.abort() );
		await card.locator( '.rsfv-embeds-card__toggle' ).focus();
		await page.keyboard.press( 'Enter' );
		await expect( card ).toHaveClass( /is-error/ );
		await expect( card.locator( '.rsfv-embeds-card__toggle' ) ).toHaveText( 'Try again' );
		await expect( card.locator( '.rsfv-embeds-card__toggle' ) ).toBeFocused();

		// The retry starts clean, then succeeds.
		await page.unroute( '**/admin-ajax.php' );
		let release;
		const held = new Promise( ( resolve ) => ( release = resolve ) );
		await page.route( '**/admin-ajax.php', async ( route ) => {
			await held;
			await route.continue();
		} );
		await page.keyboard.press( 'Enter' );
		await expect( card.locator( '.rsfv-embeds-card__toggle' ) ).toHaveText( 'Turning on…' );
		await expect( card ).not.toHaveClass( /is-error/ );
		await expect( card.locator( '.rsfv-embeds-card__err' ) ).toBeHidden();
		release();
		await expect( card ).toHaveClass( /is-done/ );
		await page.unroute( '**/admin-ajax.php' );
	} );
} );

test.describe( 'Featured Video Plus importer, with Featured Video Plus active', () => {
	let ids;

	test.beforeAll( () => {
		shell( `mkdir -p $(dirname ${ FVP_STUB }) && printf '%s\\n' '<?php' '/**' ' * Plugin Name: Featured Video Plus (RSFV test stub)' ' */' > ${ FVP_STUB }` );
		wp( [ 'plugin', 'activate', 'featured-video-plus' ] );
		wp( [ 'eval-file', 'wp-content/plugins/really-simple-featured-video/tests/e2e/fixtures/fvp-seed.php' ] );
		ids = {
			youtube: idOf( 'fvp-youtube' ),
			vimeo: idOf( 'fvp-vimeo' ),
			local: idOf( 'fvp-local' ),
		};
	} );

	test.afterAll( () => {
		wp( [ 'eval', 'foreach ( get_posts( array( "post_type" => array( "post", "page" ), "post_status" => "any", "posts_per_page" => -1, "meta_key" => "_rsfv_fvp_fixture", "fields" => "ids" ) ) as $id ) { wp_delete_post( $id, true ); }' ] );
		wp( [ 'plugin', 'deactivate', 'featured-video-plus' ] );
		shell( `rm -rf $(dirname ${ FVP_STUB })` );
	} );

	test( 'failed rows, retry failed, the deactivate line and focus on the outcome', async ( { page } ) => {
		await page.goto( TOOLS );
		await page.getByRole( 'button', { name: /^Check \d+ posts?$/ } ).click();
		await expect( page.getByRole( 'button', { name: 'Import 3 videos' } ) ).toBeVisible();

		// Between the check and the import, one post's link stops being valid: that row fails.
		setValid( ids.vimeo, false );
		await page.getByRole( 'button', { name: 'Import 3 videos' } ).click();

		const notice = page.locator( '.rsfv-fvp-msg.is-success' );
		await expect( notice ).toContainText( 'Imported 2 videos.' );
		await expect( notice ).toContainText( '1 failed.' );
		await expect( notice ).toHaveAttribute( 'role', 'status' );
		await expect( notice ).toBeFocused();
		await expect( notice ).toContainText( 'Now deactivate Featured Video Plus, so videos don\'t show twice.' );
		await expect( notice.getByRole( 'link', { name: 'Go to Plugins' } ) ).toHaveAttribute( 'href', /plugins\.php/ );
		await expect( page.locator( '.rsfv-fvp table' ) ).toContainText( 'Fvp Vimeo' );
		await expect( page.locator( '.rsfv-fvp table' ) ).toContainText( 'couldn\'t play this link' );

		// Fix it and retry only the failed row.
		setValid( ids.vimeo, true );
		await page.getByRole( 'button', { name: 'Retry failed' } ).click();
		await expect( notice ).toContainText( 'Imported 1 video.' );
		await expect( notice ).toContainText( '0 failed.' );
		await expect( notice ).toBeFocused();
		expect( wp( [ 'post', 'meta', 'get', ids.vimeo, 'rsfv_featured_embed_video' ] ) ).toBe( 'https://vimeo.com/76979871' );
	} );

	test( 'undo moves focus to its outcome', async ( { page } ) => {
		await page.goto( TOOLS );
		await page.getByRole( 'button', { name: 'Undo import…' } ).click();
		await expect( page.getByRole( 'heading', { name: 'Undo the import?' } ) ).toBeFocused();
		await page.getByRole( 'button', { name: 'Undo import', exact: true } ).click();
		const done = page.locator( '.rsfv-fvp-msg.is-success' );
		await expect( done ).toContainText( 'Removed 3 imported videos.' );
		await expect( done ).toBeFocused();
	} );

	test( 'a connection error stops the import, keeps what was imported, and Resume picks up the rest', async ( { page } ) => {
		await page.goto( TOOLS );
		await page.getByRole( 'button', { name: /^Check \d+ posts?$/ } ).click();
		await expect( page.getByRole( 'button', { name: 'Import 3 videos' } ) ).toBeVisible();

		await page.route( '**/rsfv/v1/fvp/import**', ( route ) => route.abort() );
		await page.route( '**rest_route=%2Frsfv%2Fv1%2Ffvp%2Fimport**', ( route ) => route.abort() );
		await page.getByRole( 'button', { name: 'Import 3 videos' } ).click();
		await expect( page.locator( '.rsfv-fvp-msg.is-error' ) ).toContainText( 'The import stopped at 0 of 3.' );
		await expect( page.locator( '.rsfv-fvp-msg.is-error' ) ).toHaveAttribute( 'role', 'alert' );

		await page.unroute( '**/rsfv/v1/fvp/import**' );
		await page.unroute( '**rest_route=%2Frsfv%2Fv1%2Ffvp%2Fimport**' );
		await page.getByRole( 'button', { name: 'Resume' } ).click();
		await page.getByRole( 'button', { name: 'Import 3 videos' } ).click();
		await expect( page.locator( '.rsfv-fvp-msg.is-success' ) ).toContainText( 'Imported 3 videos.' );

		// Undo, so the fixtures end clean.
		await page.getByRole( 'button', { name: 'Undo import…' } ).click();
		await page.getByRole( 'button', { name: 'Undo import', exact: true } ).click();
		await expect( page.locator( '.rsfv-fvp-msg.is-success' ) ).toContainText( 'Removed 3 imported videos.' );
	} );
} );
