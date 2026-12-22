const path = require( 'node:path' );
const CopyWebpackPlugin = require( 'copy-webpack-plugin' );
const TerserPlugin = require( 'terser-webpack-plugin' );

const production = process.env.NODE_ENV === 'production';

// The admin script is a plain browser script, so it is copied and minified, not bundled.
module.exports = {
	mode: production ? 'production' : 'development',
	entry: {},
	output: {
		path: path.resolve( __dirname, 'assets' ),
		clean: true,
	},
	devtool: false,
	optimization: {
		emitOnErrors: false,
		minimize: true,
		minimizer: [
			new TerserPlugin( {
				include: /\.min\.js$/,
				extractComments: false,
				minify: TerserPlugin.uglifyJsMinify,
			} ),
		],
	},
	plugins: [
		new CopyWebpackPlugin( {
			patterns: [
				{ context: 'src/js', from: '*.js', to: 'js/[name].js' },
				{ context: 'src/js', from: '*.js', to: 'js/[name].min.js' },
			],
		} ),
	],
};
