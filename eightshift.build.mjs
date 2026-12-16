import { createHash } from 'node:crypto';
import { readFile, rename, writeFile } from 'node:fs/promises';
import { join } from 'node:path';
import { processCss } from '@eightshift/frontend-libs-tailwind/bun/css.mjs';
import { generateDiscovery } from '@eightshift/frontend-libs-tailwind/bun/discovery.mjs';
import { prepareSharedFonts } from '@eightshift/frontend-libs-tailwind/bun/shared-fonts.mjs';
import { defineThemeBuild } from '@eightshift/frontend-libs-tailwind/bun/theme-build.mjs';
import postcss from 'postcss';

const blocks = 'src/Blocks';
const assets = `${blocks}/assets`;
const root = import.meta.dirname;
const uiStyles = ['ui-components-editor', 'ui-components-admin'];
const mandatory = 'applicationBlocksFrontendMandatory';
const groups = ['components', 'custom'];
const sha256 = (bytes) => createHash('sha256').update(bytes).digest('hex');
const hash = (bytes) => sha256(bytes).slice(0, 20);
let frontendDiscovery;
let adminDiscovery;

async function compileStyles(stage, surface, name, entry, responsive) {
	const scanFiles = responsive ? [responsive] : [];
	const additional = await Array.fromAsync(new Bun.Glob(`${blocks}/{components,custom}/**/styles-${surface}.css`).scan({ cwd: root }));
	await processCss({
		projectDir: root,
		outputFile: join(stage, 'css', `${name}.css`),
		files: [{ file: `${assets}/styles/${entry}.css`, scan: surface !== 'frontend-mandatory', scanFiles, sources: [{ pattern: '.bun-pilot/**', negated: true }] }, ...additional.sort()],
		production: true,
	});
}

export default defineThemeBuild({
	root,
	publicPrefix: '/wp-content/plugins/eightshift-forms/public/',
	wordpressVersion: '7.0',
	entries: {
		frontend: `${assets}/application-blocks-frontend.js`,
		admin: `${assets}/application-admin.js`,
		editor: `${assets}/application-blocks-editor.js`,
	},
	editor: {
		entry: 'editor',
		filename: 'applicationBlocksEditor.js',
		sharing: 'unified',
		discovery: { filter: /[/\\]blocks-editor\.js$/ },
	},
	discovery: false,
	createPlugins: () => [{
		name: 'forms-browser-discovery',
		setup(builder) {
			// Nested imports must resolve beside their module, not at a fixed WP path.
			if (builder.config.publicPath?.match(/\/(frontend|admin)\/$/)) {
				builder.config.publicPath = '';

				// Only Gutenberg needs the icon library and block registration metadata.
				builder.onLoad({ filter: /\/src\/Blocks\/manifest\.json$/ }, async ({ path }) => {
					const { enums, comparator, comparatorActions, comparatorExtended, comparatorLogic } = JSON.parse(await readFile(path, 'utf8'));
					return { loader: 'json', contents: JSON.stringify({ enums, comparator, comparatorActions, comparatorExtended, comparatorLogic }) };
				});
			}
			builder.onResolve({ filter: /^eightshift:forms-frontend-discovery$/ }, () => ({ path: frontendDiscovery }));
			builder.onResolve({ filter: /^eightshift:forms-admin-discovery$/ }, () => ({ path: adminDiscovery }));
		},
	}],
	async css({ stage, responsive }) {
		// Discovery imports register DOM-ready handlers, so each surface needs its own module.
		frontendDiscovery = join(stage, 'discovery/forms-frontend.mjs');
		adminDiscovery = join(stage, 'discovery/forms-admin.mjs');
		await Promise.all([
			...uiStyles.map((name) => processCss({
				projectDir: root,
				files: [`${assets}/styles/${name}.css`],
				outputFile: join(stage, 'css', `${name}.css`),
				production: true,
			})),
			compileStyles(stage, 'frontend', 'applicationBlocksFrontend', 'blocks-frontend', responsive.frontend),
			compileStyles(stage, 'editor', 'applicationBlocksEditor', 'blocks-editor', responsive.editor),
			compileStyles(stage, 'admin', 'applicationAdmin', 'admin', responsive.editor),
			compileStyles(stage, 'frontend-mandatory', mandatory, 'blocks-frontend-mandatory'),
			generateDiscovery({
				root,
				output: frontendDiscovery,
				definitions: groups.map((group) => ({ name: `${group}Frontend`, directory: `${blocks}/${group}`, pattern: /assets\/index\.js$/ })),
			}),
			generateDiscovery({
				root,
				output: adminDiscovery,
				definitions: groups.map((group) => ({ name: `${group}Admin`, directory: `${blocks}/${group}`, pattern: /assets-admin\/index\.js$/ })),
			}),
		]);
	},
	removeUnreferencedStyles: true,
	async publication({ outdir, publicationRoot, result }) {
		// Optimizers may inline or combine the entry, so resolve chunks from WordPress.
		const loaders = {};
		for (const [surface, name] of Object.entries({ frontend: 'applicationBlocksFrontend', admin: 'applicationAdmin' })) {
			const script = `import(new URL(${JSON.stringify(result.entries[surface].entry)}, new URL(esFormsLocalization.assetsBaseUrl, document.baseURI)).href).catch(console.error);\n`;
			const filename = `${name}-loader-${hash(script)}.js`;
			await writeFile(join(publicationRoot, filename), script);
			loaders[`${name}.loader.js`] = filename;
		}
		// Use the upstream extractor, but compile font CSS outside the release: PHP owns the declarations.
		const fontStage = join(outdir, 'forms-fonts');
		await processCss({ projectDir: root, files: [`${assets}/styles/ui-fonts.css`], outputFile: join(fontStage, 'ui-fonts.css'), production: true });
		const fonts = await prepareSharedFonts({ root, flatDir: fontStage });
		// UI Components 9.0.1 only declares DM Mono in its font manifest. Promote the
		// remaining Allo face using the same content-addressed shared font contract.
		const sharedManifest = fonts.extraFiles.find(({ destination }) => destination === 'shared-fonts.json');
		const metadata = JSON.parse(await readFile(sharedManifest.source, 'utf8'));
		const residual = postcss.parse(await readFile(join(fontStage, 'ui-fonts.css'), 'utf8'));
		const allo = residual.nodes.filter((rule) => rule.type === 'atrule' && rule.name === 'font-face');
		if (allo.length) {
			const [face] = allo;
			const family = face.nodes.find((node) => node.type === 'decl' && node.prop === 'font-family');
			const source = face.nodes.find((node) => node.type === 'decl' && node.prop === 'src');
			const match = source?.value.match(/^url\(["']?(?:\.\/)?([a-f0-9]{20}\.woff2)["']?\)\s*format\(["']woff2["']\)$/);
			if (allo.length !== 1 || family?.value.replace(/["']/g, '') !== 'Allo' || !match) {
				throw new Error('Unexpected non-shared font in the Forms UI font stylesheet');
			}
			const font = join(fontStage, match[1]);
			const hash = sha256(await readFile(font));
			const file = `fonts/${hash}.woff2`;
			source.value = `url("./${file}") format("woff2")`;
			metadata.fonts.push({ hash, file });
			metadata.css += `\n${face.toString()}`;
			await writeFile(sharedManifest.source, JSON.stringify(metadata, null, 2));
			fonts.extraFiles.push({ source: font, destination: file });
		}

		// Rebase UIC's document tokens on each Forms canvas, inspector and portal root.
		const editor = postcss.parse(await readFile(join(publicationRoot, 'css/ui-components-editor.css'), 'utf8'));
		editor.walkRules((rule) => {
			// Document ancestors cannot match inside @scope. Keep UIC's specificity against WordPress styles.
			rule.selector = rule.selector
				.replace(/:root\b/g, ':scope')
				.replace(/:is\(body,\s*#wpwrap\s+#editor\)/g, ':is(:scope,#wpwrap #editor)');
			// The v8 theme does not provide v9's light/dark field and shadow tokens.
			if (rule.selector === '.es-uic-light') {
				rule.selector = ':where(:scope:not(.es-uic-dark)), .es-uic-light';
			}
			if (rule.selector === ':where(.es\\:css-reset)') {
				rule.selector = ':scope.es\\:css-reset, :scope .es\\:css-reset';
			}
		});
		await writeFile(join(publicationRoot, 'css/ui-components-editor.css'), `@scope (.esf-ui-scope, [data-type^="eightshift-forms/"]){${editor}}`);
		const uiAliases = Object.fromEntries(await Promise.all(uiStyles.map(async (name) => {
			const path = join(publicationRoot, 'css', `${name}.css`);
			const hashed = `css/${name}-${hash(await readFile(path))}.css`;
			await rename(path, join(publicationRoot, hashed));
			return [`${name}.css`, hashed];
		})));
		const mandatoryCss = join(publicationRoot, 'css', `${mandatory}.css`);
		const version = hash(await readFile(mandatoryCss));
		const script = 'globalThis.EightshiftForms ??= {};\n';
		const scriptName = `${mandatory}-${hash(script)}.js`;
		const metadataName = `${mandatory}.asset.json`;
		await Promise.all([
			rename(mandatoryCss, join(publicationRoot, `css/${mandatory}-${version}.css`)),
			writeFile(join(publicationRoot, scriptName), script),
			writeFile(join(publicationRoot, metadataName), `${JSON.stringify({ dependencies: [], version })}\n`),
		]);
		return {
			extraFiles: fonts.extraFiles,
			aliases: {
				...fonts.aliases,
				...uiAliases,
				...loaders,
				[`${mandatory}.css`]: `css/${mandatory}-${version}.css`,
				[`${mandatory}.js`]: scriptName,
				[`${mandatory}.json`]: metadataName,
				[metadataName]: metadataName,
			},
		};
	},
});
