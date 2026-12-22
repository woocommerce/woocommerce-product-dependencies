/**
 * External dependencies
 */
import woo from '@woocommerce/eslint-plugin';

export default [
	{
		ignores: [ 'assets/**', 'deploy/**', '**/vendor/**' ],
	},
	...woo.configs.recommended,
	// The preset checks *.test.js files with Jest rules, which need a Jest version. The tests use node:test.
	woo.configs.jest30,
	{
		files: [ 'src/js/*.js' ],
		languageOptions: {
			globals: { jQuery: 'readonly' },
		},
	},
	{
		files: [ '*.js', '.*.js', 'bin/*.js', 'tests/e2e/**/*.js' ],
		languageOptions: {
			sourceType: 'commonjs',
		},
		rules: {
			// Node loads these build files and tests through CommonJS.
			'@typescript-eslint/no-require-imports': 'off',
		},
	},
];
