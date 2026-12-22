const path = require( 'node:path' );
const writeE2ESiteConfig = require( '@woocommerce/extension-tooling/e2e-site-config' );

writeE2ESiteConfig( {
	root: path.resolve( __dirname, '..' ),
	pluginPath: './deploy/e2e-plugin/woocommerce-product-dependencies',
	configure( config ) {
		// The browser tests need these, and the tests site must stay without them.
		config.mappings[ 'wp-content/mu-plugins/provision.php' ] =
			'./tests/_support/docker/mu-plugins/provision.php';
		config.mappings[ 'wp-content/mu-plugins/e2e-log-marker.php' ] =
			'./node_modules/@woocommerce/extension-tooling/bin/e2e-log-marker.php';
	},
} );
