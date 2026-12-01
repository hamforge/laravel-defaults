import js from '@eslint/js'
import globals from 'globals'
import eslintConfigPrettier from 'eslint-config-prettier/flat'

export default [
    {
        ignores: ['node_modules/**', 'vendor/**', 'public/build/**', 'bootstrap/cache/**', 'storage/**'],
    },
    {
        files: ['resources/js/**/*.js'],
        ...js.configs.recommended,
        languageOptions: {
            ecmaVersion: 'latest',
            sourceType: 'module',
            globals: globals.browser,
        },
        rules: {
            'no-unused-vars': ['warn', { argsIgnorePattern: '^_', varsIgnorePattern: '^_' }],
        },
    },
    {
        files: ['vite.config.*', 'eslint.config.mjs', 'tests/JavaScript/**/*.js'],
        ...js.configs.recommended,
        languageOptions: {
            ecmaVersion: 'latest',
            sourceType: 'module',
            globals: globals.node,
        },
    },
    eslintConfigPrettier,
]
