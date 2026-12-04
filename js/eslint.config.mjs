import antfu from '@antfu/eslint-config';

export default antfu(
  {
    isInEditor: false,
    typescript: true,
    formatters: true,
    stylistic: {
      indent: 2,
      quotes: 'single',
      semi: true,
    },
    unicorn: false,
    jsdoc: false,
    ignores: ['dist/**', 'node_modules/**', 'package-lock.json', 'README.md', 'README.zh-CN.md'],
  },
  {
    rules: {
      'no-console': 'off',
      'ts/no-explicit-any': 'off',
      'ts/consistent-type-imports': 'off',

      'style/quote-props': ['warn', 'consistent-as-needed'],
      'style/wrap-regex': ['warn'],
      'style/arrow-parens': ['warn', 'always'],
      'style/brace-style': ['warn', '1tbs', { allowSingleLine: true }],
      'style/comma-dangle': ['warn', 'only-multiline'],
      'antfu/if-newline': 'off',

      'eqeqeq': ['off'],
      'ts/ban-ts-comment': 'off',

      'test/no-import-node-test': 'off',
      'antfu/no-import-dist': 'off',
      'antfu/top-level-function': 'off',

      'unused-imports/no-unused-imports': 'error',
      'unused-imports/no-unused-vars': [
        'warn',
        {
          vars: 'all',
          varsIgnorePattern: '^_',
          args: 'after-used',
          argsIgnorePattern: '^_',
        },
      ],
      'prefer-template': 'warn',

      'padding-line-between-statements': [
        'warn',
        { blankLine: 'never', prev: 'import', next: 'import' },
      ],
    },
  },
  {
    files: ['test/**/*.js'],
    rules: {
      'ts/no-require-imports': 'off',
    },
  },
);
