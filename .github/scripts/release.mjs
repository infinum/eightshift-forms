#!/usr/bin/env node
// Release checks for GitHub Actions. Run from the repository root:
//   node .github/scripts/release.mjs check   Release PR into main (needs HEAD_BRANCH and origin/main).
//   node .github/scripts/release.mjs plan    Prints version and tagged for $GITHUB_OUTPUT.
//   node .github/scripts/release.mjs notes   Prints the changelog entry of the current version.

import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';

const REPOSITORY = 'infinum/eightshift-forms';
const RELEASE = /^(\d+)\.(\d+)\.(\d+)$/;

const git = (...args) => execFileSync('git', args, { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] });

const pluginVersion = (source) => source.match(/^\s*\*\s*Version:\s*(\S+)\s*$/m)?.[1];

function readVersions() {
	const changelog = readFileSync('CHANGELOG.md', 'utf8');

	return {
		plugin: pluginVersion(readFileSync('eightshift-forms.php', 'utf8')),
		packageJson: JSON.parse(readFileSync('package.json', 'utf8')).version,
		changelog: changelog.match(/^## \[([^\]]+)\]/m)?.[1],
		changelogText: changelog,
	};
}

function compareVersions(a, b) {
	const [, ...pa] = a.match(RELEASE);
	const [, ...pb] = b.match(RELEASE);

	for (let i = 0; i < 3; i++) {
		const diff = Number(pa[i]) - Number(pb[i]);

		if (diff !== 0) {
			return Math.sign(diff);
		}
	}

	return 0;
}

function changelogEntry(changelog, version) {
	const escaped = version.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

	return changelog.match(new RegExp(`^## \\[${escaped}\\][^\\n]*\\n([\\s\\S]*?)(?=^## \\[|^\\[[^\\]]+\\]: |(?![\\s\\S]))`, 'm'))?.[1].trim() ?? '';
}

function tagExists(version) {
	try {
		git('rev-parse', '--quiet', '--verify', `refs/tags/${version}^{commit}`);
		return true;
	} catch {
		return false;
	}
}

// Errors shared by the PR check and the publish step: the version every release file must agree on.
function consistencyErrors({ plugin, packageJson, changelog, changelogText }) {
	const errors = [];

	if (!plugin || !RELEASE.test(plugin)) {
		errors.push(
			plugin?.includes('-')
				? `eightshift-forms.php: the plugin header "Version" is the prerelease ${plugin}. Prereleases are tagged from the release branch; main takes final versions only.`
				: `eightshift-forms.php: the plugin header "Version" (${plugin ?? 'missing'}) is not a MAJOR.MINOR.PATCH version.`,
		);
		return errors;
	}

	if (packageJson !== plugin) {
		errors.push(`package.json: "version" is ${packageJson}, the plugin header says ${plugin}.`);
	}

	if (changelog !== plugin) {
		errors.push(`CHANGELOG.md: the newest entry is [${changelog ?? 'missing'}], the plugin header says ${plugin}.`);
	} else if (!changelogEntry(changelogText, plugin)) {
		errors.push(`CHANGELOG.md: the [${plugin}] entry is empty.`);
	}

	const compareLink = `^\\[${plugin.replace(/\./g, '\\.')}\\]: https://github\\.com/${REPOSITORY}/compare/\\S+\\.\\.\\.${plugin.replace(/\./g, '\\.')}$`;

	if (!new RegExp(compareLink, 'm').test(changelogText)) {
		errors.push(`CHANGELOG.md: add the link "[${plugin}]: https://github.com/${REPOSITORY}/compare/<previous>...${plugin}".`);
	}

	return errors;
}

function check() {
	const versions = readVersions();
	const errors = consistencyErrors(versions);
	const { plugin } = versions;
	const branch = process.env.HEAD_BRANCH ?? '';

	if (errors.length === 0) {
		if (branch !== `release/${plugin}`) {
			errors.push(`The branch is ${branch}; a release of ${plugin} comes from release/${plugin}.`);
		}

		const mainVersion = pluginVersion(git('show', 'origin/main:eightshift-forms.php'));

		if (!mainVersion || !RELEASE.test(mainVersion)) {
			errors.push(`origin/main: the plugin header "Version" (${mainVersion ?? 'missing'}) is not a MAJOR.MINOR.PATCH version.`);
		} else if (compareVersions(plugin, mainVersion) <= 0) {
			errors.push(`The version ${plugin} must be greater than ${mainVersion} on main.`);
		}

		if (tagExists(plugin)) {
			errors.push(`The tag ${plugin} already exists.`);
		}
	}

	for (const error of errors) {
		console.log(`::error::${error}`);
	}

	if (errors.length > 0) {
		process.exit(1);
	}

	console.log(`Release ${plugin}: versions agree and are ready to publish.`);
}

function plan() {
	const versions = readVersions();
	const errors = consistencyErrors(versions);

	if (errors.length > 0) {
		for (const error of errors) {
			console.error(`::error::${error}`);
		}

		process.exit(1);
	}

	console.log(`version=${versions.plugin}`);
	console.log(`tagged=${tagExists(versions.plugin)}`);
}

function notes() {
	const { plugin, changelogText } = readVersions();

	process.stdout.write(`${changelogEntry(changelogText, plugin)}\n`);
}

const commands = { check, plan, notes };
const command = commands[process.argv[2]];

if (!command) {
	console.error('Usage: node .github/scripts/release.mjs <check|plan|notes>');
	process.exit(2);
}

command();
