import pluginVue from 'eslint-plugin-vue'

export default [
	...pluginVue.configs['flat/vue2-recommended'],
	{
		files: ['src/**/*.js', 'src/**/*.vue'],
		languageOptions: {
			ecmaVersion: 2022,
			sourceType: 'module',
			globals: {
				window: 'readonly',
				document: 'readonly',
				navigator: 'readonly',
				FormData: 'readonly',
				URL: 'readonly',
				OC: 'readonly',
			},
		},
		rules: {
			'no-unused-vars': ['error', { argsIgnorePattern: '^_' }],
			'no-console': ['warn', { allow: ['warn', 'error'] }],
			'vue/multi-word-component-names': 'off',
			'vue/html-indent': ['error', 'tab'],
			'vue/max-attributes-per-line': 'off',
			'vue/singleline-html-element-content-newline': 'off',
			'vue/html-closing-bracket-newline': 'off',
		},
	},
]
