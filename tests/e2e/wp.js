/**
 * Run WP-CLI in the wp-env development container.
 *
 * @package RSFV
 */

const { execFileSync } = require( 'child_process' );
const path = require( 'path' );

const root = path.resolve( __dirname, '../..' );

/**
 * Run a WP-CLI command and return its output.
 *
 * @param {string[]} args WP-CLI arguments, without "wp".
 * @return {string} Output.
 */
function wp( args ) {
	return execFileSync( 'npx', [ 'wp-env', 'run', 'cli', 'wp', ...args ], {
		cwd: root,
		encoding: 'utf8',
		stdio: [ 'ignore', 'pipe', 'pipe' ],
	} ).trim();
}

/**
 * Run a shell command in the cli container.
 *
 * @param {string} command Command.
 * @return {string} Output.
 */
function shell( command ) {
	return execFileSync( 'npx', [ 'wp-env', 'run', 'cli', 'bash', '-c', command ], {
		cwd: root,
		encoding: 'utf8',
		stdio: [ 'ignore', 'pipe', 'pipe' ],
	} ).trim();
}

module.exports = { wp, shell };
