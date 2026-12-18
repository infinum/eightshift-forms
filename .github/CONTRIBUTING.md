Hi there! Thanks for helping out in improving our Eightshift Forms.

## Reporting an issue

If you are not sure how something works be sure to read our [documentation](https://eightshift.com/). If you found a bug in the code, please [open an issue](https://github.com/infinum/eightshift-forms/issues) and follow the instructions in the issue template.

## Contributing patches and new features

If you found a bug and want to fix it, or you want to add some new and cool feature, [fork](https://github.com/infinum/eightshift-forms) our repository, then create a `feature` branch from the `main` branch. For instance `feature/some-bug-fix` or `feature/some-cool-new-feature`.

Once you've coded things up, be sure you check that your code is following our [coding standards](https://github.com/infinum/eightshift-coding-standards). Also test that your code isn't breaking anything :)

Then submit a pull request to the release branch of the next version, for instance `release/11.1.0`, and set the milestone of that version. If you are not sure which release your change belongs to, ask in the pull request and we'll point it at the right branch.

## Releases

Maintainers release a version in these steps:

1. Create `release/<version>` from `main` and a milestone with the same version, for instance `release/11.1.0` and `11.1.0`. Versions follow [Semantic Versioning](https://semver.org/). Feature and fix pull requests for that release target this branch.
2. On the release branch, set the version in the `eightshift-forms.php` plugin header and in `package.json`. Add the `## [<version>]` entry at the top of `CHANGELOG.md` and its compare link at the bottom, for instance `[11.1.0]: https://github.com/infinum/eightshift-forms/compare/11.0.0...11.1.0`.
3. Open a pull request from `release/<version>` into `main`. The **Release check** workflow fails unless:
   - the plugin header, `package.json` and the newest changelog entry name the same version, and the branch name matches it;
   - the version is greater than the one on `main`;
   - the changelog entry is not empty and has its compare link;
   - no tag of that version exists yet.
4. Merge the pull request. The **Release publish** workflow tags the merge commit with the version and publishes the GitHub release, with the changelog entry as its notes. The **Bundle release** workflow then attaches the plugin zips. Don't create a final release by hand. A new version that reaches `main` from any other branch, or that is not greater than the version before the merge, fails the workflow and publishes nothing.

Prereleases don't go through `main`. Publish them by hand from the release branch while the plugin header keeps the final version, for instance `gh release create 11.2.0-beta.1 --target release/11.2.0 --title 11.2.0-beta.1 --prerelease`. The **Bundle release** workflow attaches the zips to them as well. The Release check fails if the plugin header of a release pull request is a prerelease version.

## Integration testing

If you want to create integration tests for your code that would be great. We will add some in due time, and they are not necessary for a PR.
