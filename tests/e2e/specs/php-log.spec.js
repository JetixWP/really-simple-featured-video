/**
 * After every other test: RSFV logged no PHP errors, warnings, notices or deprecations.
 *
 * @package RSFV
 */

const { test, expect } = require( '@playwright/test' );
const { shell } = require( '../wp' );

test( 'no PHP messages from RSFV in debug.log', async () => {
	const log = shell( 'cat wp-content/debug.log 2>/dev/null || true' );
	const ours = log.split( '\n' ).filter( ( line ) => line.includes( '/plugins/really-simple-featured-video/' ) );

	test.info().attach( 'debug.log', { body: log || '(empty)', contentType: 'text/plain' } );
	expect( ours, ours.join( '\n' ) ).toEqual( [] );
} );
