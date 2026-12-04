/**
 * Seed content, reset RSFV UI state and log in once.
 *
 * @package RSFV
 */

const { chromium } = require( '@playwright/test' );
const { wp, shell } = require( './wp' );

module.exports = async ( config ) => {
	const { baseURL, storageState } = config.projects[ 0 ].use;

	// Freemius (in RSFV) redirects once after an activation, on admin_init. WP-CLI's plugin
	// commands run admin_init, so the next one exits early, with code 0, and does nothing.
	// "plugin list" takes that exit; "is-active" throws until both plugins really are active.
	let active = false;
	for ( let attempt = 0; attempt < 3 && ! active; attempt++ ) {
		wp( [ 'plugin', 'list', '--field=name' ] );
		wp( [ 'plugin', 'activate', 'woocommerce', 'really-simple-featured-video' ] );
		wp( [ 'plugin', 'list', '--field=name' ] );
		try {
			wp( [ 'plugin', 'is-active', 'woocommerce' ] );
			wp( [ 'plugin', 'is-active', 'really-simple-featured-video' ] );
			active = true;
		} catch ( e ) {
			// Try again.
		}
	}
	if ( ! active ) {
		throw new Error( 'WooCommerce and RSFV could not be activated.' );
	}
	wp( [ 'eval-file', 'wp-content/plugins/really-simple-featured-video/tests/e2e/seed.php' ] );

	// Fresh state for the upgrade card and the PHP log.
	wp( [ 'eval', 'delete_user_option( 1, "user-settings" ); delete_user_option( 1, "user-settings-time" );' ] );
	shell( 'rm -f wp-content/debug.log' );

	const browser = await chromium.launch();
	const page = await browser.newPage( { baseURL } );
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', 'admin' );
	await page.fill( '#user_pass', 'password' );
	await page.click( '#wp-submit' );
	await page.waitForURL( /wp-admin/ );

	// Freemius shows its opt-in screen in place of the settings on the first visit. Skip it once.
	await page.goto( '/wp-admin/admin.php?page=rsfv-settings' );
	const skip = page.locator( '#skip_activation' );
	if ( await skip.isVisible().catch( () => false ) ) {
		await skip.click();
		await page.waitForLoadState();
	}

	await page.context().storageState( { path: storageState } );
	await browser.close();
};
