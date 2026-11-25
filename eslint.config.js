'use strict';

const { defineConfig, globalIgnores } = require( 'eslint/config' );
const wikimedia = require( 'eslint-config-wikimedia/flat' );
const jest = require( 'eslint-plugin-jest' );

// Directories with their own config, which other configs don't apply to.
// These were directories with `"root": true` in .eslintrc.json.
const rootDirs = {
	resources: [ 'resources/**' ],
	tests: [ 'tests/jest/**' ]
};

const maxLen = [
	'warn',
	{
		code: 110,
		ignoreComments: true,
		ignoreStrings: true,
		ignoreTemplateLiterals: true
	}
];

module.exports = defineConfig( [
	globalIgnores( [
		// Build
		'coverage/',
		'vendor/',

		'tests/jest/fixtures/',
		'jest.config.js',
		'jest.setup.js',

		// Language files written automatically by TranslateWiki
		'**/i18n/**/*.json',
		'!**/i18n/**/en.json',
		'!**/i18n/**/qqq.json'
	] ),

	// Gruntfile.js, etc.
	{
		ignores: Object.values( rootDirs ).flat(),
		extends: [ wikimedia( 'server' ) ]
	},

	// Code which runs in MediaWiki
	{
		files: rootDirs.resources,
		extends: [ wikimedia( 'client', 'mediawiki', 'jquery' ) ],
		rules: {
			'max-len': 'off',
			'no-jquery/variable-pattern': 'off',
			'no-jquery/no-event-shorthand': 'off',
			'vue/no-undef-properties': 'off',
			'vue/no-unused-refs': 'off',
			'no-jquery/no-done-fail': 'warn',
			'unicorn/prefer-includes': 'warn'
		}
	},
	{
		files: [ 'resources/**/*.js', 'resources/**/*.vue' ],
		rules: {
			'max-len': maxLen
		}
	},

	// Jest tests
	{
		files: rootDirs.tests,
		extends: [ wikimedia( 'language/es2020', 'client/common', 'mediawiki', 'jquery' ) ],
		languageOptions: {
			// Only the Jest globals: wikimedia( 'jest' ) rules report many errors here
			globals: {
				...jest.environments.globals.globals,
				global: 'readonly'
			}
		},
		rules: {
			'no-implicit-globals': 'off',
			'max-len': maxLen
		}
	}
] );
