const { readFileSync } = require('node:fs');
const { relative } = require('node:path');

// PHPStan stops with "No files found to analyse" when every path it gets is excluded, so read its own exclusions.
const phpstanExcludedDirs = (() => {
	const block = readFileSync('phpstan.neon.dist', 'utf8').match(/^\s*excludePaths:\r?\n((?:\s+- .*\r?\n)+)/m);
	const dirs = [...(block?.[1] ?? '').matchAll(/- \*\/([^/*]+)\/\*\s*$/gm)].map(([, dir]) => dir);

	if (dirs.length === 0) {
		throw new Error('lint-staged.config.js: no `*/<dir>/*` entries found under excludePaths in phpstan.neon.dist.');
	}

	return dirs;
})();

// lint-staged splits commands with string-argv, which has no backslash escapes but joins adjacent quoted runs,
// so an apostrophe closes the single-quoted run and is added as its own double-quoted run.
const quote = (file) => `'${file.replaceAll("'", `'"'"'`)}'`;

const isAnalysedByPhpstan = (file) => !relative(process.cwd(), file).split(/[\\/]/).some((dir) => phpstanExcludedDirs.includes(dir));

module.exports = {
	'*.js': 'bun lintJs',
	'*.css': 'bun lintStyle',
	'*.php': (files) => {
		const quoted = files.map(quote).join(' ');
		const analysed = files.filter(isAnalysedByPhpstan).map(quote).join(' ');

		return [`composer test:rector ${quoted}`, `composer test:standards ${quoted}`, ...(analysed ? [`composer test:types ${analysed}`] : [])];
	},
};
