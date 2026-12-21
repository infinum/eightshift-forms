const { readFileSync } = require('node:fs');
const { relative } = require('node:path');

// PHPStan stops with "No files found to analyse" when every path it gets is excluded, so read its own exclusions.
const phpstanExcludedDirs = (() => {
	const block = readFileSync('phpstan.neon.dist', 'utf8').match(/^\texcludePaths:\n((?:\t\t- .*\n)+)/m);

	return [...(block?.[1] ?? '').matchAll(/- \*\/([^/*]+)\/\*$/gm)].map(([, dir]) => dir);
})();

// lint-staged splits commands with string-argv, not a shell, so quotes cannot be escaped inside a quoted path.
const quote = (file) => (file.includes("'") ? `"${file}"` : `'${file}'`);

const isAnalysedByPhpstan = (file) => !relative(process.cwd(), file).split('/').some((dir) => phpstanExcludedDirs.includes(dir));

module.exports = {
	'*.js': 'bun lintJs',
	'*.css': 'bun lintStyle',
	'*.php': (files) => {
		const quoted = files.map(quote).join(' ');
		const analysed = files.filter(isAnalysedByPhpstan).map(quote).join(' ');

		return [`composer test:rector ${quoted}`, `composer test:standards ${quoted}`, ...(analysed ? [`composer test:types ${analysed}`] : [])];
	},
};
