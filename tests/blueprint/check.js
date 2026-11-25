/**
 * Checks the wp.org Live Preview blueprint against the demo folder:
 * every demo file is fetched, every fetched file exists, the JSON is valid,
 * and the demo stays small enough for Playground.
 *
 *   node tests/blueprint/check.js
 *
 * @package RSFV
 */

const fs = require( 'fs' );
const path = require( 'path' );

const root = path.resolve( __dirname, '../..' );
const blueprint = JSON.parse( fs.readFileSync( path.join( root, '.wordpress-org/blueprints/blueprint.json' ), 'utf8' ) );
const prefix = 'https://raw.githubusercontent.com/JetixWP/really-simple-featured-video/develop/';
const errors = [];

const fetched = blueprint.steps
	.filter( ( s ) => 'writeFile' === s.step && s.data && 'url' === s.data.resource )
	.map( ( s ) => s.data.url );

for ( const url of fetched ) {
	if ( ! url.startsWith( prefix ) ) {
		errors.push( `Unexpected source: ${ url }` );
		continue;
	}
	if ( ! fs.existsSync( path.join( root, url.slice( prefix.length ) ) ) ) {
		errors.push( `Missing in repo: ${ url.slice( prefix.length ) }` );
	}
}

const demoFiles = [ 'demo/import.php', ...fs.readdirSync( path.join( root, 'demo/media' ) ).map( ( f ) => `demo/media/${ f }` ) ];
for ( const file of demoFiles ) {
	if ( ! fetched.includes( prefix + file ) ) {
		errors.push( `Not fetched by the blueprint: ${ file }` );
	}
}

const bytes = demoFiles.reduce( ( sum, f ) => sum + fs.statSync( path.join( root, f ) ).size, 0 );
if ( bytes > 15 * 1024 * 1024 ) {
	errors.push( `Demo is ${ ( bytes / 1048576 ).toFixed( 1 ) } MB, over the 15 MB target` );
}

if ( ! blueprint.landingPage ) {
	errors.push( 'No landingPage' );
}

if ( errors.length ) {
	console.error( errors.join( '\n' ) );
	process.exit( 1 );
}

console.log( `Blueprint OK: ${ fetched.length } files, ${ ( bytes / 1048576 ).toFixed( 1 ) } MB, lands on ${ blueprint.landingPage }` );
