const config = require('./node_modules/@eightshift/frontend-libs-tailwind/linters/stylelint.config.js');
const { 'declaration-block-single-line-max-declarations': limit, ...rules } = config.rules;

module.exports = {
	...config,
	rules: { '@stylistic/declaration-block-single-line-max-declarations': limit, ...rules },
	ignoreFiles: ['public/**/*.css', 'vendor/**/*.css'],
};
