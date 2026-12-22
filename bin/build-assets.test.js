const assert = require( 'node:assert/strict' );
const { execFileSync, spawnSync } = require( 'node:child_process' );
const fs = require( 'node:fs' );
const os = require( 'node:os' );
const path = require( 'node:path' );
const { test: nodeTest } = require( 'node:test' );

const root = path.resolve( __dirname, '..' );

nodeTest( 'the build writes both admin scripts the plugin registers', ( t ) => {
	const project = fs.mkdtempSync( path.join( os.tmpdir(), 'wc-pd-build-' ) );
	t.after( () => fs.rmSync( project, { recursive: true, force: true } ) );
	// Without the workspace file, pnpm would reinstall into the linked node_modules.
	for ( const file of [
		'package.json',
		'pnpm-workspace.yaml',
		'webpack.config.js',
	] ) {
		fs.copyFileSync( path.join( root, file ), path.join( project, file ) );
	}
	fs.cpSync( path.join( root, 'src' ), path.join( project, 'src' ), {
		recursive: true,
	} );
	fs.symlinkSync(
		path.join( root, 'node_modules' ),
		path.join( project, 'node_modules' ),
		'junction'
	);

	execFileSync( 'pnpm', [ 'run', 'build:webpack' ], { cwd: project } );

	const source = path.join( project, 'src/js/wc-pd-writepanels.js' );
	const full = path.join( project, 'assets/js/wc-pd-writepanels.js' );
	const minified = path.join( project, 'assets/js/wc-pd-writepanels.min.js' );
	assert.deepEqual( fs.readdirSync( path.dirname( full ) ).sort(), [
		'wc-pd-writepanels.js',
		'wc-pd-writepanels.min.js',
	] );
	assert.deepEqual( fs.readFileSync( full ), fs.readFileSync( source ) );
	const output = fs.readFileSync( minified, 'utf8' );
	assert.match( output, /#product_dependencies_dropdown/ );
	assert.ok( output.length < fs.statSync( source ).size );

	// A broken script fails the build and leaves the last good files alone.
	fs.writeFileSync( source, 'function {' );
	const failed = spawnSync( 'pnpm', [ 'run', 'build:webpack' ], {
		cwd: project,
	} );
	assert.notEqual( failed.status, 0 );
	assert.equal( fs.readFileSync( minified, 'utf8' ), output );
} );
