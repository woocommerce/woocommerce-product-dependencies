/**
 * External dependencies
 */
const path = require( 'node:path' );
const { defineConfig, devices } = require( '@playwright/test' );
const playwrightDefaults = require( '@woocommerce/extension-tooling/playwright-defaults' );

const checkout = { ...devices[ 'Desktop Chrome' ] };

const defaults = playwrightDefaults( {
	htmlReport: path.join( __dirname, 'test-results/playwright-report' ),
	jsonReport: path.join( __dirname, 'test-results/results.json' ),
} );

module.exports = defineConfig( defaults, {
	testDir: './specs',
	outputDir: './test-results/artifacts',
	// Cart and checkout mode is a WordPress setting shared by all tests.
	fullyParallel: false,
	workers: 1,
	projects: [
		{
			name: 'legacy',
			use: checkout,
			testIgnore: '**/warnings.spec.js',
			teardown: 'warnings',
		},
		{
			name: 'blocks',
			use: checkout,
			testIgnore: '**/warnings.spec.js',
			grepInvert: /@legacy-only/,
			teardown: 'warnings',
		},
		{ name: 'warnings', testMatch: '**/warnings.spec.js' },
	],
} );
