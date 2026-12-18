![image](https://repository-images.githubusercontent.com/204961525/1788eeba-8046-47bf-b315-32b060db1c8e)

[![GitHub tag](https://img.shields.io/github/tag/infinum/eightshift-forms.svg?style=for-the-badge)](https://github.com/infinum/eightshift-forms)
[![GitHub stars](https://img.shields.io/github/stars/infinum/eightshift-forms.svg?style=for-the-badge&label=Stars)](https://github.com/infinum/eightshift-forms)

# Eightshift Forms Plugin

Eightshift forms plugins is a complete form builder tool that utilizes modern Block editor features with multiple third-party integrations to boost your project to another level.

## ⚠️ Requirements
To get started, you'll need:

* WordPress 7.0 or newer
* PHP 8.4 or newer
* [Composer](https://getcomposer.org/)
* [Bun 1.4.4 or newer](https://bun.sh/)
* [git](https://git-scm.com/)
* [WP-CLI](https://wp-cli.org/)

## 🏁 Quick start

Upgrading from v10? See the [v11 migration guide and copyable prompt](docs/migrations/v10-to-v11.md).

Clone the project + build to get started:

1. `git clone git@github.com:infinum/eightshift-forms.git`
2. `composer install`
3. `bun install`
4. `bun start`

Builds read WordPress core scripts to resolve dependency handles and exports. Run from a plugin checkout inside WordPress, or set `EIGHTSHIFT_WP_ROOT` to a WordPress 7.0+ core directory for a standalone checkout. Use `bun run build` for production assets or `bun run build:sourcemaps` to include source maps.

### Forms UI fonts

Forms uses the shared Eightshift font provider for Allo and DM Mono on its admin pages and in the block editor. Compatible themes and plugins reuse the same font URLs. The public Forms stylesheet does not load these fonts.

To disable the Forms font provider and its font preferences, add this filter from a site plugin or theme:

```php
add_filter('es_forms_styles_load_ui_fonts', '__return_false');
```

This does not disable fonts enqueued independently by the theme. A theme that embeds font faces in its own CSS does not participate in URL sharing; migrate it to the shared provider to avoid serving the same font at two URLs.

Themes that already enqueue a compatible UI Components v9 stylesheet can return its WordPress style handle from `es_forms_styles_editor_ui_components_handle` or `es_forms_styles_admin_ui_components_handle`. The handle must already be enqueued for the current document (including the Gutenberg canvas when applicable). Forms keeps its own layout styles and uses its bundled UI stylesheet when the supplied handle is unavailable. In all Gutenberg editors, including the Forms post type, the editor fallback uses CSS `@scope` to limit UI Components styles to Forms previews, inspectors and their portal containers. Themes using v8 should leave the handle filters unset.

## 📚 Documentation

Eightshift forms documentation is located [here](docs/README.md).

Eightshift forms plugin is created on the [Eightshift development kit](https://eightshift.com).

## 🧪 Testing

All e2d tests are run using Playwright and are located in the `tests/e2e` folder and are run in isolated environment using WP Playground with predefined dataset.

URL structure is:
* `http://127.0.0.1:9400/tests/basic`
* `http://127.0.0.1:9400/tests/validation`
* etc.

To run the tests locally using WP Playground:
1. `bun run test:e2e:playground` - creates a new WP Playground instance and imports the dataset.
2. `bun run test:e2e:ui` or `bun run test:e2e` - runs the tests in the browser UI or headless mode.
3. `bun run test:e2e:report:show` - shows the test report.
4. `bun run test:e2e:report:pdf` - generates a PDF report of the tests.

Setting up custom test environment:
1. Create a new WordPress installation.
2. Install the Eightshift Forms plugin.
3. Check the `options` for the forms set in the `tests/e2e/playground/playground.json` file.
4. Import the dataset from the `tests/e2e/playground/dataset.xml` file, make sure you have a clean installation before importing the dataset as the page/forms ID increments remains the same as in the dataset.
5. For the Spotler tests, load the Mail+ mock as a must-use plugin (`wp-content/mu-plugins/spotler-mail-plus-mock.php` requiring `tests/e2e/playground/mocks/spotler-mail-plus.php`, as the `writeFile` step in `playground.json` does) and define the `ES_API_KEY_SPOTLER` and `ES_API_SECRET_SPOTLER` constants from the `constants` section of `playground.json`. The mock answers the Mail+ API in place of the real one and registers the `/wp-json/es-e2e/v1/spotler-mock` routes the tests use.
6. Run `ES_URL=https://<test-environment>/ bun run test:e2e:ui` to run the tests.

Available environment variables:
* `ES_URL`: URL of the test environment. Required.
* `ES_CLASS`: Class name to be added to the body tag for additional styling if needed. Default is `es-forms-tests`.

## 🛟 Getting help

If you have any questions or problems, please [open an issue](https://github.com/infinum/eightshift-forms/issues) on GitHub. 

When submitting issues or otherwise participating in development, please follow our [code of conduct](https://github.com/infinum/eightshift-forms/blob/develop/CODE_OF_CONDUCT.md), and fill out the issue template properly. We'll do our best to answer your issues as quickly as humanly possible: following these steps helps us out a lot in doing that.

## 👩‍💻 Maintainers 🧑‍💻 
Eightshift Forms is maintained and sponsored by [Infinum](https://infinum.com).

## ⚖️ License
The admin menu icon is adapted from [Hand Held Tablet Writing](https://www.shadcn.io/icon/streamline-hand-held-tablet-writing) by [Streamline](https://www.streamlinehq.com/) ([CC BY 4.0](https://creativecommons.org/licenses/by/4.0/)), resized and masked for WordPress.

Eightshift Forms by [Infinum](https://infinum.com). It is free software, and may be redistributed under the terms specified in the LICENSE file.
