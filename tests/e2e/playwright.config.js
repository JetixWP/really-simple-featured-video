/**
 * Playwright config for RSFV end-to-end tests.
 *
 * Needs a running wp-env (npm run env:start). Themes to test come from
 * RSFV_E2E_THEMES (comma separated), all six by default.
 *
 * @package RSFV
 */

const { defineConfig } = require( '@playwright/test' );

const themes = ( process.env.RSFV_E2E_THEMES || 'twentytwentyfive,storefront,astra,kadence,blocksy,oceanwp' )
	.split( ',' )
	.map( ( t ) => t.trim() )
	.filter( Boolean );

module.exports = defineConfig( {
	testDir: './specs',
	// One WordPress, one active theme at a time.
	workers: 1,
	fullyParallel: false,
	retries: process.env.CI ? 1 : 0,
	timeout: 60_000,
	reporter: process.env.CI ? [ [ 'list' ], [ 'html', { open: 'never', outputFolder: '../../playwright-report' } ] ] : [ [ 'list' ] ],
	outputDir: '../../test-results',
	globalSetup: require.resolve( './global-setup.js' ),
	use: {
		baseURL: process.env.WP_BASE_URL || 'http://localhost:8888',
		storageState: __dirname + '/.auth/admin.json',
		trace: 'retain-on-failure',
	},
	projects: [
		{
			name: 'admin',
			testMatch: /admin(-embeds|-video-details)?\.spec\.js/,
		},
		...themes.map( ( theme ) => ( {
			name: `front-${ theme }`,
			testMatch: /[\\/](frontend|stage1|embeds)\.spec\.js$/,
			use: { theme },
		} ) ),
		{
			name: 'php-log',
			testMatch: /php-log\.spec\.js/,
			dependencies: [ 'admin', ...themes.map( ( theme ) => `front-${ theme }` ) ],
		},
	],
} );
