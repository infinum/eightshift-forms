# Change Log for the Eightshift Forms

All notable changes to this project will be documented in this file.

This projects adheres to [Semantic Versioning](https://semver.org/) and [Keep a CHANGELOG](https://keepachangelog.com/).

## [11.1.3]

### Fixed

- The Spotler Mail+ form picker now lists only the account's permissions. It used to list the options of every multiple choice contact field too, and a form set to one of those saved the contact without a newsletter permission. A form still set to such an option fails on submit until a permission is selected for it. The picker caches its list for up to an hour, so the change can take that long to show.

## [11.1.2]

### Fixed

- The pre-commit hook no longer fails when the only staged PHP files are in folders PHPStan excludes, such as `tests/`. rector and phpcs still check every staged PHP file, and PHPStan checks the rest.

## [11.1.1]

### Added

- Spotler Mail+ E2E tests for integer precision: a large integer such as `9007199254740993` must reach Mail+ unchanged, and `1.0000000000000001` must fail with a field error without calling Mail+.

### Fixed

- Spotler Mail+ integer fields now accept only whole numbers and send them exactly. Values like `1.0000000000000001` are rejected instead of being rounded, and large integers are no longer changed in transit. Input such as `007` or `3.0` is still sent as `7` and `3`.

## [11.1.0]

### Added

- Added the Spotler Mail+ integration for newsletter signups. Each form subscribes contacts to the Mail+ permission selected in the editor, and its fields are built from the account's contact properties. Set the consumer key and secret in the Spotler Mail+ global settings or with the `ES_API_KEY_SPOTLER` and `ES_API_SECRET_SPOTLER` constants.

### Fixed

- Saved integration API keys and secrets are no longer included in the settings page. Leave the field blank to keep the saved value, or enter a new value to replace it.
- ActiveCampaign, Goodbits, Greenhouse, HubSpot, Mailchimp, MailerLite, Moments, Talentlyft and Workable forms now show the block appender in the editor, and it inserts blocks into the form. Without a synced form they show the "Select a form in the sidebar" placeholder.
- A form submission skipped by the "Deactivate integration" setting now always goes to the fallback email when fallback is enabled, even if the integration's success logging flag is off.

## [11.0.0]

### Changed

- Eightshift Forms now requires WordPress 7.0 or newer and declares its existing PHP 8.4 minimum in the plugin header.
- Migrated the asset build from Webpack to Bun and upgraded Eightshift PHP Libs to 14, Frontend Libs Tailwind to 5, and UI Components to 9.
- Simplified Gutenberg inspector controls and moved the form reset confirmation to the UI Components prompt.
- Frontend and admin scripts initialize asynchronously. See the [v11 migration guide](docs/migrations/v10-to-v11.md) for readiness events and CSS changes.
- The mandatory stylesheet keeps visibility and screen-reader utilities when default styles are disabled. Themes must supply other presentation utilities.
- Forms uses a shared font provider for Allo and DM Mono and can reuse a compatible theme’s UI Components styles. The `es_forms_styles_load_ui_fonts` filter disables the Forms font provider.

### Fixed

- Preserve `aria-required` and `aria-invalid` when WordPress sanitizes rendered form controls.

## [10.8.0]

### Added

- Added an opt-in **Load reCAPTCHA on demand** setting for free and Enterprise reCAPTCHA. It starts loading as a form approaches the viewport or a visitor interacts with it, and waits for reCAPTCHA before requesting a token if the visitor submits first. Leave this option off if your consent tool only blocks server-rendered script tags; the default uses the WordPress script handle.

### Fixed

- Fixed reCAPTCHA loading on pages without forms. It still loads site-wide when **Load Captcha on website load** is enabled or the `es_forms_scripts_dependency_captcha` filter supplies custom script dependencies ([#672](https://github.com/infinum/eightshift-forms/issues/672)).

## [10.7.2]

### Fixed

- Fixed the entries CSV export dropping columns for fields that were empty in the first exported entry. The header now includes every field present in any selected entry, and missing values are written as empty cells.
- Fixed CSV export escaping: cells are quoted and inner quotes doubled per RFC 4180 instead of using `JSON.stringify`, and line breaks inside values are kept.
- Fixed large CSV exports failing silently by downloading through a `Blob` instead of a `data:` URI.
- Fixed formula injection in the entries CSV export: cells starting with `=`, `+`, `-`, `@`, tab or carriage return are prefixed with `'`. Plain numbers such as `-1` are left unchanged; values like `+385 91 123 4567` now show a leading `'`.

### Updated

- Updated `eightshift-libs` dependency from `^13.4.0` to `^13.6.0`.
- Updated dependencies, including `dropzone` 6.3.5 (stable, previously 6.0.0-beta.2).

## [10.7.1]

### Fixed

- Keep the date picker aligned when the page scrolls to a focused field.

## [10.7.0]

### Added

- Added an "Eightshift Forms" tab to the PublishPress Capabilities role editor, listing all plugin capabilities with their descriptions. The tab only registers when PublishPress Capabilities is active.

### Fixed

- `CODEOWNERS` owner line now has a path pattern, so GitHub requests reviews from the listed owners.

## [10.6.0]

### Added

- Added `fileSecurityPdfAllowStructuredXml` filter. When enabled, the PDF scanner accepts files whose only dangerous key is an embedded XML attachment matching an allowlist: the file specification name, root element and namespace must all match, the XML must be well-formed UTF-8 and it must contain no DTD. Disabled by default. The allowlist currently covers the Europass CV formats, `attachment.xml` (2020 onwards) and `Europass-XML-Attachment.xml` (2013–2020), which previously caused legitimate CV uploads to be rejected. Like the C2PA exemption, it requires qpdf, and it also needs the `xmlreader` PHP extension, which is now listed in the file security diagnostics.

### Changed

- The PDF embedded-file exemptions now reject a PDF where one embedded stream is reached under two different file names. Otherwise a validator could check a stream under one name while a PDF reader saves it under another. This applies whether the C2PA exemption, the structured XML exemption or both are enabled. No known C2PA signer writes files this way.

## [10.5.0]

### Added

- Added sticky headers to admin tables so column headings remain visible while scrolling long tables.
- Added `fileSecurityPdfAllowC2pa` filter. When enabled, the PDF scanner accepts files whose only dangerous key is an embedded C2PA "Content Credentials" provenance manifest, verified by inspecting the JUMBF payload bytes rather than trusting the PDF's own labels. Disabled by default. Adobe, Canva and OpenAI attach these manifests automatically, which previously caused legitimate uploads to be rejected. The exemption requires qpdf to be installed: only a qpdf-expanded body resolves object references the way a PDF reader does, and without it the scanner cannot tell which bytes a reader would actually extract.
- Added `fileSecurityPdfDangerousKeys` filter to customise the list of PDF dictionary keys that cause rejection.

### Changed

- The PDF scanner now keeps qpdf's output when qpdf exits with warnings instead of discarding it. qpdf warns about a large share of real-world PDFs, including PDFs with reconstructed cross-reference tables or repaired page trees, while still writing a faithful expansion. Discarding that output left compressed object streams unexamined.

## [10.4.1]

### Fixed

- Entries progress bar broken DOM

## [10.4.0]

### Added

- New `esFormsEntryProgress` shortcode.

## [10.3.0]

### Changed

- Updated the `$schema` path in all block and component manifests to point to `eightshift-frontend-libs-tailwind`.

### Fixed

- Fixed arbitrary values not working in the `col-end-span-*` utility, which caused incorrect field widths.
- Fixed a broken field style attribute on older projects, where a non-array value would break the `field`, `checkboxes` and `radios` components.

## [10.2.0]

### Added

- _Show as_ on _Checkboxes_ now passes through min. option count, and now allows setting a max. number of selections when set to `Select`, to match _Select_ options.

### Fixed

- `min`/`max`/`step` attributes missing in output (added to `EscapedView`).

## [10.1.0]

### Fixed

- Re-added missing `$additionalClass` passthrough to the `divider` component.

### Changed

- Updated admin notification style.

## [10.0.0]

### Added

- Added a redesigned block editor experience with reusable option panels, status indicators, contextual help, and improved controls across forms, fields, integrations, conditional visibility, steps, and result outputs.
- Added Tailwind CSS selector support and per-form and per-field style overrides for admin, editor, and frontend rendering.
- Added new admin listing and pagination components to improve settings and listing navigation.
- Added media attachment metadata support for checkbox and radio image alt text.

### Changed

- Updated custom blocks for WordPress 6.9+ compatibility through Block API v3.
- Reworked admin settings and listings with updated controls, empty states, search guidance, status indicators, and actions.
- Replaced component SCSS styling with Tailwind CSS classes using the `esf:` prefix across admin, editor, and frontend assets.
- Renamed the tab background attribute from `tabNoBg` to `tabWithBg`, with tabs now displaying a background by default.
- Updated multistep step indicators to retain class names when initialized dynamically and improve accessibility.
- Updated dynamic HTML attribute output to use WordPress-safe escaping.
- Updated PHP and JavaScript dependencies and added Tailwind CSS tooling.

### Fixed

- Prevented forms from being saved when required field names are empty and added clearer editor feedback for invalid field configuration.
- Improved conditional visibility editing so field, operator, and value changes stay synchronized and unavailable states are handled clearly.
- Improved accessibility feedback for missing labels, hidden labels, disabled and hidden fields, conditional rules, and checkbox and radio image alt text.
- Fixed checkbox, radio, and select `show as` option handling in the editor.
- Fixed editor option persistence for the label-as-placeholder setting and conditional visibility on external blocks.
- Fixed editor previews and sizing for field widths and checkbox controls.

### Removed

- Removed the `adminListingPagination` component attribute; pagination state is now supplied through `adminListingData`.
- Removed legacy component attributes `ratingIsReadOnly`, `checkboxAsToggleSize`, `textareaIsMonospace`, `textareaSize`, and `textareaLimitHeight`.
- Removed legacy `card-inline` presentation props and replaced `cardInlineTitleLink` with `cardInlineUrl`.

## [9.10.1]

### Fixed

- Fixed a crash in the country field's select-options handling when `getStateElementCustom` returns no matching state element.

## [9.10.0]

### Added

- Added a Connected form feature — a new "Connected" tab in the form's general settings where you can select another form and map its fields; after a successful submission, the connected form's fields are auto-populated with the submitted values.
- Added `connectedFormId` and `connectedFormMap` response output keys sent with integration form submissions.
- Added `esFormsBeforeEnrichmentConnectedFormFill` and `esFormsAfterEnrichmentConnectedFormFill` JS events dispatched around the connected form fill.
- Added a `setManualValuesByFieldType` utility (also exposed on the public JS API) that sets a field's value based on its type, replacing the repeated per-type switch statements.

### Changed

- Updated general settings tab labels: "After form submission" is now "Redirect" and "Single submit" is now "Auto-submit".
- Updated conditional tags, enrichment, and form reset logic to set field values through the new `setManualValuesByFieldType` utility.

## [9.9.1]

### Added

- Added forwarding of the Pardot visitor tracking cookie (`visitor_id{accountId}`) with form handler submissions, so submissions are linked to the prospect's activity history and campaign.

### Fixed

- Fixed Pardot OAuth refresh token being overwritten with an empty value on token refresh — Salesforce doesn't rotate refresh tokens, so the stored one is now kept when the response omits it.

## [9.9.1]

### Added

- Added forwarding of the Pardot visitor tracking cookie (`visitor_id{accountId}`) with form handler submissions, so submissions are linked to the prospect's activity history and campaign.

### Fixed

- Fixed Pardot OAuth refresh token being overwritten with an empty value on token refresh — Salesforce doesn't rotate refresh tokens, so the stored one is now kept when the response omits it.

## [9.9.0]

### Added

- Added object caching to `GeneralHelpers::getBlockLocations()` to avoid repeated direct database queries for block locations.
- Added a `locations` bulk type to `BulkRoute` and the `viewType` state attribute, so locations are loaded and rendered inline without a full page reload.

### Changed

- Updated location loading to run through the unified bulk operation flow (`BulkRoute` and `bulk.js`) instead of a dedicated route and asset.

### Removed

- Removed the standalone `LocationsRoute` REST endpoint and `locations.js` admin asset, merging their functionality into `BulkRoute` and `bulk.js`.

## [9.8.0]

### Added

- Added a Cron Jobs global settings page (under Troubleshooting) to manage scheduled tasks and manually run each job from the admin.
- Added `CronRunRoute` REST endpoint to trigger an individual cron job on demand.
- Added `CronJobsSchedules` service that centralizes the custom WP-Cron intervals (every 15 minutes, every hour, once a day).
- Added `cron.js` admin asset to trigger cron runs from the settings UI.
- Added `cronRunSuccess` and `cronRunNotFound` labels.

### Changed

- Updated all cron jobs to use the centralized `CronJobsSchedules` interval constants instead of each registering its own schedule.
- Updated `OauthCleanupJob` to run once a day instead of every hour.

## [9.7.1]

### Updated

- Pardot integration instructions.

## [9.7.0]

### Added

- Added Pardot integration with full Salesforce OAuth 2.0 flow, admin settings, and field mapper.
- Added Pardot Gutenberg block for embedding Pardot forms in the block editor.
- Added Pardot REST routes: OAuth callback, integration items, form submit, and API test.
- Added `OauthCleanupJob` cron job to remove expired OAuth tokens.
- Added Pardot variables, labels, filters, and fallback flag to the cross-cutting integration setup.

## [9.6.0]

### Added

- Added Friendly Captcha widget mode settings with `Smart`, `Zero-click`, and `One-click` options.

### Fixed

- Fixed Friendly Captcha token handling so `One-click` mode reads and resets the correct widget per form.
- Fixed Friendly Captcha v2 siteverify handling so HTTP 200 responses with `success=false` are treated as failed captcha checks.

## [10.0.0]

### Added

- Compatibility for WordPress 6.9+ - apiVersion 3 blocks.

### Updated

- Updated admin visuals.
- Reworked all editor options and editor components for all blocks, fields, ...

## [9.5.3]

### Fixed

- Broken fallback for submit button value.

## [9.5.2]

### Added

- Added a `wpml-config.xml` so WPML's Advanced Translation Editor can translate Gutenberg form field strings (labels, help, placeholders, button text, step labels) without duplicating forms per language.

### Changed

- Updated the submit button so its default "Submit" label is provided as a translatable PHP fallback instead of a hardcoded manifest default.
- Updated the form `method` attribute default to uppercase `POST`.

### Fixed

- Fixed an incorrect `uploadFile()` return-type annotation in `UploadHelpers` that triggered PHPStan errors.

## [9.5.1]

### Fixed

- Added an accessible name to rendered forms so Safari / VoiceOver exposes them as landmarks.
- Added live-region semantics for global form messages and alert semantics for notices so screen readers announce status changes.
- Preserved accessible labels when fields use placeholder mode by keeping a visually hidden label in the DOM.
- Added an accessible label to the phone country-code select so screen readers announce its purpose.

## [9.5.0]

### Added

- Added a file upload security scanner stack covering archive, CSV, image, Office (both Office Open XML `.docx/.xlsx/.pptx` and legacy `.doc/.xls/.ppt` Compound File Binary Format), PDF, and text files. Scanners run on every upload regardless of the field's `accept` configuration, closing the gap where a field with no allow-list received no content validation.
- Added a "File security" settings tab under Validation that reports the availability of `qpdf`, `proc_open()`, and the required PHP extensions (`fileinfo`, `zip`, `dom`, `gd`/`imagick`).
- Added `fileSecurityDenyExtensions` filter to extend or override the built-in deny list of executable, scriptable, and server-interpreted extensions.
- Added `fileSecurityPdfUseQpdf` and `fileSecurityPdfQpdfBinary` filters to toggle and configure the QPDF integration used for deep PDF inspection.
- Added validation labels for each scanner outcome: `validationFileExtensionDenied`, `validationFileMimeMismatch`, `validationFileMimeNotAllowed`, `validationFileScanFailed`, `validationFilePdfUnsafe`, `validationFileImageUnsafe`, `validationFileOfficeUnsafe`, `validationFileCsvUnsafe`, `validationFileArchiveUnsafe`, `validationFileTextUnsafe`. `validationFileMimeNotAllowed` is surfaced when the detected MIME is valid but the site has not registered it (e.g. `.xml` on a default WordPress install), instead of the misleading "contents do not match extension" message.
- Added `errorFileUploadFailedSecurityScan` upload error so the security scanner runs again immediately before a file leaves PHP's managed tmp area.

### Changed

- `AbstractValidation::isMimeTypeValid()` now detects MIME from the file contents via libmagic (`finfo`), falling back to `mime_content_type`. The client-supplied `$file['type']` is no longer trusted.

### Removed

- Removed the `forceMimetypeFromFs` filter. MIME type is now always determined from file contents, so the filter is no longer needed.

## [9.4.1]

### Fixed

- Mailerlite will now show all groups from the API response.

## [9.4.0]

### Added

- Added `alternativeParamsSecurityCheck` filter to the validation filter group. Allows specifying form field keys whose values should be sanitized with `esc_html` instead of `wp_strip_all_tags` during API param security checks.
- Added `SettingsHelpers::getSettingValueUnescaped()` helper that returns a setting value with HTML entities decoded via `html_entity_decode`.

## [9.3.0]

### Added

- Added `textareaAlternativeOutputEscape` attribute to the textarea component. When enabled, textarea value output uses `esc_html` instead of `wp_kses_post`, useful when the value must be rendered as plain text inside an HTML context.

## [9.2.0]

### Added

- Added Friendly Captcha as an alternative spam prevention provider alongside Google reCAPTCHA. Includes site key/API key configuration, EU endpoint toggle, automatic SDK loading, and mutual exclusivity with reCAPTCHA.

## [9.1.6]

### Changed

- Troubleshooting emails are no longer sent for recoverable first-attempt reCAPTCHA failures (those that already set `captchaRetry = true`). When logging is enabled, an email is still sent if the client retry also fails, so genuine dead-ends remain visible. Applies to both the Enterprise and free v3 paths.

## [9.1.5]

### Fixed

- Fixed reCAPTCHA Enterprise failing hard on recoverable `invalidReason` values. `EXPIRED`, `DUPE`, and `TIMEOUT_OR_DUPLICATE` now trigger a fresh-token client retry alongside the existing `BROWSER_ERROR` retry, resolving the common failure where candidates on slow connections exceeded the 2-minute token TTL during large resume uploads.
- Fixed the free reCAPTCHA v3 path treating `timeout-or-duplicate` as fatal; it now retries on both `browser-error` and `timeout-or-duplicate` for consistency with the Enterprise path.

### Changed

- Added Google-recommended `userAgent` and `userIpAddress` fields to the reCAPTCHA Enterprise assessment request body to improve fraud detection. The IP is resolved via the plugin's existing Cloudflare/CloudFront-aware helper.
- Surfaced `invalidReason` (Enterprise) and `error-codes` (free v3) at the top of the captcha error debug payload so they are visible in the activity log without having to dig into the raw API response body.

## [9.1.4]

### Changed

- Updated `eightshift-libs` dependency from `^12.1.0` to `^12.3.3`.
- Updated `eightshift-coding-standards` from `3.0.1` to `3.1.0`.
- Updated JS dependencies: `@playwright/test` to `^1.59.1`, `webpack` to `^5.106.1`, `baseline-browser-mapping` to `^2.10.18`, and `caniuse-lite` to `^1.0.30001787`.
- Removed `USE_BUN` flag from the bundle artifact workflow.

## [9.1.3]

### Added

- Added sourcemaps to the release as a separate artifact.

## [9.1.2]

### Fixed

- Fixed conditional tags being lost when converting between block types (checkboxes, radios, select) using the "show as" option. Both field-level and inner-item conditional tags are now correctly preserved across all conversion directions.

## [9.1.1]

### Fixed

- Sanitized NationBuilder field values with `wp_strip_all_tags` to prevent HTML injection.

## [9.1.0]

### Added

- Added `do_action` hooks that fire on successful form submission, one per integration type (e.g. `eightshift_forms_integrations_mailchimp_submit_success`) and one for custom/no-integration forms (`eightshift_forms_integrations_custom_submit_success`). Both pass `$formDetails` and `$formId` as arguments.

## [9.0.0]

### Updated

- Updated dependencies.
- Minimum PHP version is now 8.4.

## [8.16.0]

### Changed

- Updated `eightshift-libs` dependency from `^11.0.4` to `^12.0.0`.
- Updated JS dependencies: `choices.js` to `^11.2.1`, `caniuse-lite` to `^1.0.30001780`, `baseline-browser-mapping` to `^2.10.10`, and `lint-staged` to `^16.4.0`.

## [8.15.2]

### Fixed

- Fixed reCAPTCHA Enterprise timeout errors being reported to Sentry by adding a client-side retry on first timeout, and gracefully showing a user-facing error on second failure instead of throwing.
- Fixed IPv6 address anonymization incorrectly using `end()` (returns value) instead of `array_key_last()` (returns key), causing the last segment to not be replaced with `xxx`.
- Fixed `array_pop()` in advanced condition logic evaluation not handling an empty stack, which could cause type-juggling issues with malformed condition strings.
- Fixed stray blank lines before `return` statements in `executeFreeCaptcha` catch block introduced in previous commit.

## [8.15.1]

### Changed

- Updated webpack production build configuration to generate source maps.
- Updated `caniuse-lite`, `lint-staged`, and `webpack` dependencies to latest patch versions.

## [8.15.0]

### Added

- Added `status:<value>` search syntax in forms listing to filter by post status (e.g. `status:draft`, `status:publish`), validated against registered post statuses.
- Added `id:<value>` search syntax in forms listing to filter forms by post ID.

### Removed

- Removed hardcoded `draft` keyword search — superseded by `status:draft`.

### Fixed

- Fixed XSS vulnerability in `ResultOutputItemPart` shortcode where decrypted form submission data was output unescaped.
- Fixed conditional tags incorrectly resetting radio field value when used in combination with multi-step forms.

## [8.14.6]

### Fixed

- Input, date, phone, rating, and textarea components: separated `fieldHideLabel` into a conditional assignment so it is only passed when explicitly set to true, allowing the field component's default hide-label behavior to work correctly.
- Removed unused `missingType.generics` PHPStan ignore rule.

## [8.14.5]

### Fixed

- Country component: removed incorrectly passed `fieldHideLabel` prop that caused issues with the hide label behavior.
- Security: fixed rate limit calculator to use a proper fallback value when the setting is not configured.
- Security: fixed activity type comparison using correct camelCase key (`activityType`) when checking per-type rate limits.

### Updated

- Dependencies to the latest versions.

## [8.14.4]

### Fixed

- Multiselect field now correctly enforces the maximum number of selectable items on the frontend.
- Project settings are now passed to `outputCssVariablesInline` so inline CSS variables are output correctly.

## [8.14.3]

### Fixed

- Cache key for entries will now also include query params. Resolves the issue with object cache.

## [8.14.2]

### Fixed

- Added reCaptcha Enterprise key to the WPML non-translatable list.
- Fixed typo in `PUBLIC_NONE_TRANSLATABLE_NAMES_NAME` constant, associated methods, and keys.

## [8.14.1]

### Updated

- Translations for the German language.

## [8.14.0]

### Updated

- Dependencies to the latest version.

### Changed

- Geolocation is now using new way of detecting user's geolocation by providing data to the JS state via PHP code. Cookie will be set but manually changing the value on the frontend will not work anymore.

## [8.13.0]

### Added

- Additional debug data for captcha validation.

### Fixed

- Linters and added husky for pre-commit hooks.
- Global message role is now set correctly.

### Updated

- Dependencies to the latest version.
- Eightshift menu is now added to the admin bar.

### Changed

- Global message timeout is now set to 15 seconds by default.

## [8.12.1]

### Added

- New helper function for getting user's geolocation.

## [8.12.0]

### Added

- New granular rate limiting for each individual form.
- Ability in admin listing to search for `draft` to get only draft forms.
- Ability in locations listing to go to edit and view pages for the forms with the correct links.
- Drafted items are now being shown in the admin listing.
- DB sync functionality for new tables if needed and for future migrations.

## [8.11.0]

### Added

- E2E tests for the forms.
- Date field now supports `multiple` and `range` modes.

### Removed

- Old outdated tests.

## [8.10.2]

### Fixed

- File upload removed file event now properly focuses.

## [8.10.1]

### Fixed

- Success message for mailer integration now uses form ID.

## [8.10.0]

### Added

- Moments internation now supports hidden fields overrides.
- Pagination and search for all admin listings.

### Fixed

- Multistep form now properly resets the steps and scrolls to the first step.

## [8.9.3]

### Fixed

- Country field now properly outputs multiple values.

## [8.9.2]

### Fixed

- Moments integration fix for empty form fields.

## [8.9.1]

### Fixed

- Enterprise reCAPTCHA fix for browser-error issue.

## [8.9.0]

### Added

- New validation for mandatory params and items.
- Country/Phone field will now output country code and output type based on the settings at the time of the submission.
- Phone field can now output number with + prefix.

### Fixed

- Phone field missing duplicate items.
- File upload validation for empty files.
- Fatal error for missing geolocation db.
- Output of "LOCALHOST" in the cookie for geolocation.
- Better handling of cookie for geolocation when setting country/phone field.

### Changed

- Subject for troubleshooting email now uses new format.

## [8.8.0]

### Added

- Multiflow form will now check for correct operators before checks.

## [8.7.0]

### Changed

- CorvusPay integration test url was updated.

### Fixed

- Bug in Captcha validation for Enterprise mode.

### Added

- Additional checks for Captcha validation for Enterprise.
- Steps how to setup Enterprise Captcha.

### Updated

- Updated dependencies to the latest version.

## [8.6.2]

### Fixed

- Display issue with `input` range fields if value is 0 and `min` is not set due to browser implementations of `<input type="range">`.

### Changed

- `input` will no longer output `max` and `step` if not set.

## [8.6.1]

### Fixed

- `esFormsAfterCaptchaInit` only outputting the raw response, which is already used so it can't be read again

## [8.6.0]

### Added

- Option to skip scroll on multistep form on step change and successful submission.

## [8.5.4]

### Fixed

- Scroll to step issue on initial form load.
- Bug in Moments client for some edge cases with `select`s and `checkbox`es

### Updated

- Updated dependencies to the latest version.

## [8.5.3]

### Fixed

- Select field will now open dropdown if there is no value selected.

## [8.5.2]

### Added

- English US and GB options for forcing form localization.

## [8.5.1]

### Fixed

- Hotfix for global message timeout.

## [8.5.0]

### Added

- Option to force locale for the form.
- Form field error will hide once user interacts with the field.
- Admin settings for global settings timeout.
- `getFormDetails` helper function.

### Fixed

- Top Admin bar issue in admin.
- Top Admin bar issue for PHP 8.5+.

## [8.4.1]

### Fixed

- Small bugs fixes.

## [8.4.0]

### Added

- Option to exclude files from confirmation email.
- Additional checks for files uploaded and files sent to the backend because of async uploads.

### Changed

- File names are now send to email and integration as it was uploaded.
- Updated dependencies to the latest version.

### Fixed

- Broken file upload for importing forms in admin.
- Activity logs now sending files also.

## [8.3.0]

### Added

- Option to disable scroll to field on focus for A11y.

### Fixed

- Broken sorting for entries listing.

## [8.2.1]

### Fixed

- Broken validation for the forms with steps.

## [8.2.0]

### Fixed

- Conditional tags logic for the forms.
- Result output item logic for the forms.

### Added

- New filter for adding additional addon blocks.

## [8.1.4]

### Added

- Option to skip form reset on success.

### Fixed

- Single submit logic for the forms on rating and input number field.

## [8.1.3]

### Fixed

- Talentlyft fix for custom answer.

## [8.1.2]

### Fixed

- CloudFront header is now used for security feature.

## [8.1.1]

### Fixed

- Security feature now uses CloudFront header if enabled.
- Security feature now uses Cloudflare header if enabled.

## [8.1.0]

### Added

- `AbortSignal` support to Form submit, to prevent race conditions for continuos submit scenarios
- JS scroll to fields, steps and global messages now uses additional offset css variable that developer can use for adjusting the offset.
- Added all external integrations response codes to fallback settings.
- Better handling of data in the exceptions in JS.

## [8.0.3]

### Fixed

- Wrong data output from public API on mailer integration.
- Hidden select options are now properly handled.
- Broken API response on conditional tags form fields.

## [8.0.2]

### Fixed

- Public API endpoints protection.

## [8.0.1]

### Fixed

- Geolocation cookie is now set with secure flag.

## [8.0.0]

### Added

- Activity logs for all forms are now stored in the database.
- Activity logs are now auto-deleted after 30 days by default.
- Activity logs are can have multiple log levels and all responses can be stored and checked.
- All Cron jobs are not disabled if the feature is not enabled.
- Captcha is will retry if the response is is browser-error.

### Removed

- Manual import feature, this feature is now moved to activity logs listing.
- Forms-utils library is now removed from the project.

### Fixed

- Additional security checks for the form data.

### Changed

- All API endpoint are now returning the correct response headers based on the request type and status code.
- Fallback emails are now connected to the activity logs and differently outputted.

## [7.0.4]

### Fixed

- Wrong frontend style dependency handle.

## [7.0.3]

### Fixed

- Security IP function now uses CloudFront header if enabled.

## [7.0.2]

### Added

- Auto-delete entries with retention interval.

## [7.0.1]

### Added

- `esFormRenderForm` helper function now supports `formsVariation` attribute.

## [7.0.0]

### Updated

- Updated dependencies to the latest version.

### Changed

- All form field are now tab-able and you can pass the full flow without any mouse interaction
- Select/country/phone, choices are now updated to the latest version with better A11y.
- File field is now tab-able and can be used with only keyboard.
- Rating field is fully new and re-built with a different approach using radio buttons.
- Country and Phone fields can now be preselected from admin using country code
- Select field will now auto open a dropdown if you focus on it.
- Once you submit a form and you get an error, the form will scroll up to the first error (nothing new here), but what is new is that it will focus your cursor on the field so you can start typing (no necessary steps needed), or it will open a dropdown.
- All field have necessary aria tags.

### Added

- New compliance fields for Talentlyft integration.
- Workable integration now supports multiple tags based on the country code.
- Workable integration now supports multiple statuses.
- Talentlyft integration now supports multiple statuses.
- On conditional tags when field is hidden, the value will be reset to empty.

### Removed

- Read-only checkbox field.

## [6.9.0]

### Changed

- Updated dependencies to the latest version.
- Bundle flow to prebuild cache.
- Fixing all migration issues.

## [6.8.1]

### Added

- New entries listing for all entries in one place.

## [6.8.0]

### Added

- New CloudFront feature for geolocation.

## [6.7.4]

### Fixed

- Broken Conditional tags JSON output.

## [6.7.3]

### Fixed

- Result output item value can now be 0.

## [6.7.2]

### Fixed

- Broken deployment workflow.

## [6.7.1]

### Fixed

- Conditional logic for results and conditional tags.

## [6.7.0]

### Added

- Tab component now has no background option for settings.
- Multilingual support for validation labels both in admin and frontend.
- All frontend labels are now translatable
- All frontend labels AI translations for 15 available languages.
- Missing frontend facing labels.
- Fallback email will ignore keys are now displayed in the settings.

### Fixed

- If you have geolocation alternatives on some forms you can now turn off the geolocation feature and the output will not break.

### Removed

- Caching for Validation labels.

## [6.6.0]

### Changed

- Restructured the way how allowed blocks are handled and how form block limits work in WordPress 6.8+.

## [6.5.1]

### Added

- Pagination for fetching tags from NationBuilder integration.

## [6.5.0]

### Added

- New option on phone field to toggle what type of value to show on the frontend.
- Mailer sender conditional logic now supports negation.
- Choices.js for select now output 50 items when searching.

## [6.4.1]

### Fixed

- `esFormRenderForm` helper function bug.

## [6.4.0]

### Added

- Filter for loader component to be able to add svg icon for loading

### Changed

- Loader bar will no longer use loader svg but plain css loader with loading animation only triggered when needed.

## [6.3.3]

### Updated

- GitHub actions to the latest version.

## [6.3.2]

### Added

- new filter for modifying country list data set.

## [6.3.1]

### Fixed

- Sync issue when initially manually setting field state that should be able to change from the editor.
- Mailerlite sync issue with hidden field.

## [6.3.0]

### Added

- Option to have multiple recipients for the email based on the field value and conditional logic.

### Fixed

- Phone field will now reset to the initial value once submitted.

## [6.2.0]

### Changed

- Assets builder is now using Bun.

## [6.1.8]

### Fixed

- Input custom range field will not be outputted if the field type has been changed.

## [6.1.7]

### Fixed

- Issue with Result output submit reset shortcode.
- Forcing hidden mandatory css field to have important tag.

## [6.1.6]

### Change

- Broken `NationBuilder` integration will now send error if the email exists.

## [6.1.5]

### Fixed

- Broken `NationBuilder`integration key for email.

## [6.1.4]

### Fixed

- Broken `PayCek`integration.

## [6.1.3]

### Added

- Nationbuilder now supports tags.
- Range slider now supports custom input value with single submit option.

### Fixed

- Disabled button in admin.

## [6.1.2]

### Added

- Ability for range slider to have a custom input value on the side.

## [6.1.1]

### Fixed

- `NationBuilder` expired token issue.

## [6.1.0]

### Added

- `Success` and `Error` buttons for admin.
- New `NationBuilder` integration.
- `NationBuilder` cron job.
- OAuth implementation for `NationBuilder` integration and future integrations.
- `Mailer` can now send empty field values based on the admin settings.
- New filter `esFormsIntegrationsMailerBodyTemplate` for filtering HTML body of the email before sending.

### Changed

- `Clearbit` cron job internal logic.

### Removed

- Clearbit `setQueue` filter.
- HubSpot `getContactProperties` filter.
- HubSpot `postContactProperties` filter.

## [6.0.0]

### Fixed

- multiple integrations for new fields types.

### Removed

- Legacy variation data passed to the success redirect url.
- `useLegacyTnxPageFeature` filter.
- Function to load option value based on the config setting.

### Added

- New helper function for getting the field value `getParamValue`.

## [5.9.10]

### Fixed

- `Workable` integration fix for broken checkbox field
- Fixed sync for integration diff.

## [5.9.9]

### Added

- Ability to output file name to `email`, `redirect_url` and `entries`.

### Changed

- Internal way we handle params that can be an array.
- `mailer` is now faster due to the new way we process params.

## [5.9.8]

### Fixed

- Conditional tags inner logic.

## [5.9.7]

### Fixed

- Conditional tags for `select`, `select multiple`, `country` and `country multiple` fields.

## [5.9.6]

### Added

- `esFormsResetSteps` JS event.

## [5.9.5]

### Added

- Added Custom Name key to JS state.

### Fixed

- Custom name key will now be set correctly in the state.

## [5.9.4]

### Fixed

- `Airtable` integration fix for more than 100 records.

## [5.9.3]

### Fixed

- Broken form submission sending fallback email for success.

## [5.9.2]

### Fixed

- GTM data layer data is sent correctly now.
- `radio`, `checkbox` and `select-option` in editor now shows selected state.

## [5.9.1]

### Added

- public helper to update entry.

## [5.9.0]

### Changed

- internal simplification of the form php classes for integrations.
- `prePostParams` filter is now loaded in the abstract method and not in the integration client classes.
- All JavaScript events are now loaded on window.

### Added

- 4 new JavaScript events for enrichment.
- new JavaScript event for field change.
- new JavaScript event for after result output is processed.
- Payment forms will now have loading spinner on submit.
- Enrichment will setup the data in PHP earlier in the process so it can be used in filters and entries.
- Ability to ignore fallback email for specific key.

## [5.8.3]

### Fixed

- Mailer `tnx email` will now parse email response tags correctly.
- Form file field will now reset the value after the form is submitted.

## [5.8.2]

### Fixed

- form submission for phone bugfix.
- increment ID bugfix for length.

### Changed

- Corvus integration now supports API key per store ID.

### Added

- Corvus integration setting for setting IBAN and subscription values.
- Corvus integration order number will now use increment ID or entry ID based on the settings.
- Paycek integration order number will now use increment ID or entry ID based on the settings.
- Paycek now sends formId and order number as GET parameters for callback URL.

## [5.8.1]

### Changed

- location of increment settings and helpers.

## [5.8.0]

### Added

- `increment ID` option for entries so you can use them to track successful submissions or use it as an order number.
- `incrementId` key is now available in the email response tags.

### Changed

- `entries` listing now has the new listing page with better UX and table layout.

## [5.7.1]

### Added

- `prePostParams` filter on Corvus and Paycek integrations.

## [5.7.0]

### Changed

- Forms are now supporting multiple instances of the same form on the same page.
- `enrichment` prefill on URL now has totally new logic and ways or prefilling the fields.
- `JS` internal logic for setting up values on field.

### Added

- new country order list filter to provide a custom `priority` order for the countries.
- additional protection for checking if route is private or public for settings.
- `country` field now supports multiple values, min/max count validation and ability to prefill the field value.
- `phone` field now supports initial selected value both for country picker and number.
- `field` now support additional `suffix` content that will be displayed after the field input.
- `radio and checkbox` fields now support one `input` field that can be used as `other` option and this value will be sent with the main values.
- new `enrichment` prefill option to save all fields defined as `smart` and prefilled all forms that have that field.

### Removed

- ability for phone/country field to `sync` changes to the other field.

### Fixed

- broken checkboxes and radios if there are multiple items with the same name.
- missing email confirmation for `Corvus`, `Calculator` and `Paycek` integrations.
- success redirect url will no longer send empty encrypted value.

## [5.6.6]

### Added

- 2 new response tags for mailer `mailerTimestamp` and `mailerTimestampHuman`.
- ability for subject to process response tags.

### Changes

- Moments API will not fetch only 100 items per request.

## [5.6.5]

### Fixed

- Submit filter now uses correct attribute for disabled state.

## [5.6.4]

### Fixed

- Usage condition for Clearbit cron job.

## [5.6.3]

### Fixed

- Broken Use conditions on settings

## [5.6.2]

### Fixed

- Broken Talentlyft integration if we have custom fields.

## [5.6.1]

### Fixed

- Wrong filter callback for Debug options.

## [5.6.0]

### Added

- Prevention of multiple form submissions from the same user until the API response is processed.

### Changed

- Decoupled Clearbit integration from sync submit and moved it to job queue.

## [5.5.1]

### Added

- Req class on the form fields that are required.

## [5.5.0]

### Added

- Locations ajax for results output listing.
- Option to customize Date and Time fields Preview and Output format.
- Result Outputs can now be exported and imported using settings.
- Settings entries list now has better UX in settings.
- `getFormUsageLocation` helper now supports custom post type.
- HubSpot integration now works using `v3` API for all data except form submission as it is not supported.
- Corvus Pay integration now supports IBAN payments.
- TalentLyft integration now supports additional statuses.

### Fixed

- Input Range status variable will output max 2 decimals.
- Input Range settings pickers broken up/down buttons.
- Corvus Pay integration fix with `Require complete` option.

### Removed

- Any Server Side Render for the forms and results output.
- Result Output global settings option to setup custom frontend URL.

## [5.4.3]

### Added

- Req class on the form fields that are required.

## [5.4.2]

### Updated

- `@infinum/eightshift-forms-utils` to the latest version `3.0.7`.

### Fixed

- Language issues implemented in WP `6.7`.

## [5.4.1]

### Updated

- Admin JS and CSS scripts are now loaded only on the forms page.

## [5.4.0]

### Updated

- `@infinum/eightshift-forms-utils` to the latest version `3.0.6`.
- `brain/monkey` to the latest version `2.6.2`.
- `php-parallel-lint/php-parallel-lint` to the latest version `1.4.0`.
- `php-stubs/wordpress-stubs` to the latest version `6.6.2`.
- minimal PHP version to `8.3`.

## [5.3.2]

### Fixed

- Broken single submit feature on some integrations.

## [5.3.1]

### Fixed

- Limit Talentlyft integration to only `published` forms.

## [5.3.0]

### Added

- New Integration for `PayCek payment`.

## [5.2.0]

### Added

- New Integration for `CorvusPay`.
- New helper to get forms usage locations - `getFormUsageLocation`.

### Fixed

- Broken conditional tags for none form fields.

## [5.1.10]

### Added

- New feature to allow the form to be submitted only once per user.
- New feature to allow the form to be visible only when the user is logged in.

## [5.1.9]

### Added

- Mailer now supports few new email response keys: `mailerPostTitle`, `mailerPostUrl`, `mailerPostId`, `mailerFormId` and `mailerFormTitle`.

## [5.1.8]

### Fixed

- TalentLyft integration bugfix

## [5.1.7]

### Fixed

- TalentLyft integration custom fields not being saved correctly.

## [5.1.6]

### Fixed

- TalentLyft integration not displaying label for radios and checkboxes.

## [5.1.5]

### Fixed

- Wrong function type hint for `getCptLimits` function.

## [5.1.4]

### Fixed

- Fixing broken setting key for hide form.

## [5.1.3]

### Fixed

- Do not show the form in the admin settings link if the user is missing cap.

## [5.1.2]

### Fixed

- Wrong function type hint for `getCptLimits` function.

## [5.1.1]

### Changed

- Forms Custom post types will no longer appear in the search results using regular WP search query.
- Results output will no longer appear in the admin sidebar menu as a top-level item.
- Forms Custom post types will no longer be registered as a standard rest API endpoints for security reasons.

### Updated

- `@infinum/eightshift-forms-utils` to the latest version `3.0.4`.

### Added

- public helper `esFormsGetComponentsRender` now supports Tailwind classes.

## [5.1.0]

### Added

- New TalentLyft integration.

### Updated

- `@infinum/eightshift-forms-utils` to the latest version `3.0.3`.

## [5.0.10]

### Fixed

- Broken Mailchimp integration if only email is sent.

## [5.0.9]

### Added

- New way of handling Tailwind classes for forms.

### Fixed

- Rating field is now disabled if the parameter is set to true.
- Input number is now able to use standard tab navigation.
- Rating field now supports tab navigation.

### Removed

- Any unnecessary server side renders for the forms.

## [5.0.8]

### Added

- Additional Tailwind selectors for forms fields.
- Range field not supports progress CSS variable.

## [5.0.7]

### Added

- Implemented a new "value type" attribute to the country field, allowing for the dynamic definition of option values.
- Adapted the Countries class to support the new "value type" attribute.
- Filter to allow adding custom Tailwind classes to all form elements.

## [5.0.6]

### Fixed

- Bypass captcha flag now works correctly on all forms.

## [5.0.5]

### Added

- new integration filter `overridePostRequest` to override the post request data.
- new public helper `getFormsGetCountryList` to get the list of countries.

## [5.0.4]

### Fixed

- Result output configuration for missing link URL.

## [5.0.3]

### Fixed

- Added field validation to the output of the error msg.
- Additional fixes for legacy output data.

## [5.0.2]

### Added

- new integration filter `afterCustomResultOutputProcess`.

### Changed

- Removing copy for result output setting.

### Fixed

- JSON decode issue with the result output setting.

## [5.0.1]

### Changed

- Updated npm packages to the latest version.

## [5.0.0]

### Added

- Result output now supports single view and has link in the admin listing.
- Result output item now supports fetching data from encrypted URL.
- New filter `beforeSuccessResponse` for the forms.
- New variations setting and way of handing form data submission.
- Form fallback debug settings now supports original data and request url in the email.
- New email response keys `mailerSuccessRedirectUrl`, `mailerEntryId`, `mailerEntryUrl` that can be used in any email.
- New `esFormsROISF` shortcode that can be used inside the result output item to show the form again.
- Feature to hide form after submission.

### Removed

- Multiple filter not in use anymore: `successRedirectVariation`, `successRedirectVariationOptions`, `preResponseAddonData`, `preResponseSuccessRedirectData`, `resultOutputItems`, `resultOutputParts`.

### Changed

- Conditional tags logic is now transferred to utils so it can be used in other features.
- Forms specific settings that should be available only after form is submitted is not fetched on the form success submission and not hardcoded in the DOM.
- Result output is now styled with the new design for better UX.
- Result output now supports comparator for the conditional logic.
- Form submission is now handled with new and optimized way of handling data and multiple features.
- `esFormsROIP` shortcode now supports variation data submission.

### Fixed

- Entries listing is no longer breaking if the value is to long.
- Stylelint errors from the new setup.
- All form fields are now additionally checked for correct data structure on submission.

## [4.0.7]

### Fixed

- removed unnecessary email fallback.

## [4.0.6]

### Updated

- `Eightshift-forms-utils` to the latest version `2.0.2`.
- result output item now supports conditional logic with both single and duplicate values.

### Added

- email fallback now supports request IP sent from the server, the data is anonymized.
- new form setting that will hide form once it is submitted with success.
- new `esFormsROISF` shortcode that can be used inside the result output item to show the form again.

## [4.0.5]

### Updated

- `Eightshift-forms-utils` to the latest version `2.0.1`.

### Fixed

- Countries get list pulled the data from the wrong manifest cache file.

## [4.0.4]

### Fixed

- Updating .js files for the new eslint rules.

### Updated

- `@infinum/eightshift-frontend-libs` to the latest version `12.1.5`.

## [4.0.3]

### Changed

- Countries list is now loaded from php file and not from the manifest json.

### Removed

- Countries list from cache.

### Added

- Translations for the countries list for 14 languages.

## [4.0.2]

### Fixed

- Geolocation added additional check for sent headers.

## [4.0.1]

### Fixed

- Changing the main Manifest cache function for setting up initial cache.

## [4.0.0]

### Updated

- `Eightshift-forms-utils` to the latest version `2.0.0`.
- `@infinum/eightshift-libs` to the latest version `8.0.0`.
- `@infinum/eightshift-frontend-libs` to the latest version `12.0.0`.

### Removed

- All `Data` are not loaded from utils lib.
- Top bar no longer supports listing all forms items for faster loading.
- `src/Exception/MissingFilterInfoException.php` because it is not used anymore.

### Added

- New `Caching` service for manifest data and new options to flush cache from the settings.
- Input number validation for allowed keys.
- WP Rocket cache options settings.

### Fixed

- Custom post type labels are not translatable.

### Changed

- Filter `script_dependency_theme` is now `script_dependency_theme_captcha`.

## [3.1.13]

### Fixed

- `Airtable` integration fix for more than 100 records.

## [3.1.12]

### Fixed

- Geolocation will now work even if forms is configured but global setting is disabled.
- HubSpot Client fixes for additional params broken after security fixes on the Chrome browser.

### Added

- Two new filters for encryption and decryption of the data.

## [3.1.11]

### Changed

- Updated the `@infinum/eightshift-forms-utils` to the latest version.

### Added

- Two new filters for encryption and decryption of the data.

## [3.1.10]

### Fixed

- Airtable integration now supports multiple select fields.
- Moments form validation of input fields limiting the number of characters to 1000.
- Calculator will no longer break reCaptcha validation.
- Single submit with global msg disabled will no longer output the empty success message.
- Single submit now supports input type number.

### Added

- Security feature now supports calculator rate limiting separate setting.

## [3.1.9]

### Removed

- Reverted changes for enrichment prefill hidden fields.

## [3.1.8]

### Added

- New filer `es_forms_block_form_custom_class_selector` for adding custom class to the form block.
- New type attribute to the `esFormsROIP` shortcode.

## [3.1.7]

### Updated

- Strauss to the latest version.

### Added

- Ability for checkboxes and radios when used as a "show as" option to select to have placeholder text.
- Check for the enrichment if locale storage is available.

### Fixed

- Google reCaptcha will now throw an error if not set up correctly.
- Multiple JS errors when array or objects are missing.
- Google reCaptcha will now send a fallback email if there is an issue with the validation only.
- Cleaned up unnecessary data from fallback e-mails.
- Enrichment will now only prefill visible fields.

## [3.1.6]

### Updated

- Eightshift-forms-utils to the latest version `1.3.6`.
- Updated create entries helper to check if the database table exists.
- Updated validator to load email tld manifest data from cache.

### Fixed

- Fix the shortcode for displaying the output of the calculations.

## [3.1.5]

### Fixed

- reCaptcha will now output the correct message on the frontend in any case.

### Added

- reCaptcha will now send fallback email if there is an issue with the validation.
- Security feature now supports option to ignore IPs.

### Updated

- Eightshift-forms-utils to the latest version `1.3.5`.
- License updated.
- Deploy scripts.

## [3.1.4]

### Fixed

- single submit on calculation forms will no longer reset the form on submit.

## [3.1.3]

### Fixed

- single submit on calculation forms will now send all form data on submit.
- range current state will now update on initial load.
- issue with not syncing correctly form fields with escape characters.

## [3.1.2]

### Fixed

- issue with multiple select fields not being saved correctly in Moments integration.
- single submit logic for the forms.

## [3.1.1]

### Fixed

- issue with multiple select fields not being saved correctly.

## [3.1.0]

### Added

- `range` field for the forms.
- `singleSubmit` attribute on all fields to allow only one submit per form to be used as calculation form.
- `Result output` custom post type.
- Blocks for the result output.
- Calculator form type and necessary filters.
- Forms can now use `single submit` option to send data without submit button.
- Setting for single form to hide global msg on submit success.
- `esFormsRangeCurrent` shortcode to output the current value of the range field.
- `esFormsROIP` shortcode to output the result output part.

### Changed

- `Input` fields now output correct types for e-mail and URL fields, so the experience on mobile devices should be much better.
- Admin listing URLs can now support additional types.
- All icons are now used from utils lib.

### Fixed

- JS errors when missing data.
- Broken URLs for admin listing when using custom post types.

### Removed

- Unnecessary options in the `rating` field.

## [3.0.6]

### Fixed

- issue with multiple select fields not being saved correctly in Moments integration.

## [3.0.5]

### Fixed

- File upload validation will no longer break if API returns invalid type.
- issue with multiple select fields not being saved correctly.

## [3.0.4]

### Added

- New support page in the settings for easier access to server configuration issues.
- Options to send empty fields to entires.

### Changed

- Block Editor select option will auto close on selection.

### Fixed

- File upload validation will no longer break the API returns invalid type.
- Validation pattern will no longer break if value is array.

## [3.0.3]

### Added

- Ability to send fallback email if there has been validation error for `validationMissingMandatoryParams`, `validationFileUploadProcessError` and `validationSecurity`.
- New fallback processing validation fallback function.

### Changed

- The security validation feature will no longer trigger count files and step requests.
- Entries now have ability to save empty fields based on the settings.

### Fixed

- Typo for fallback function.
- Custom mailer now supports saving entires.

## [3.0.2]

### Added

- New `dynamic` block and component to allow dynamic form fields.
- Integration form picker now supports clear option.
- Airtable integration now supports dynamic, connected tables.
- Airtable integration now supports multiple select fields.
- Mailer now supports custom response tag `mailerSuccessRedirectUrl`.
- Locations use the URL to the settings page and top admin bar.

### Fixed

- Integration sync fix when you unset attributes set in the manifest as default.
- Forms JS breaking on the frontend when API response returns JSON but, the response is not an object.
- SCSS linter errors.

### Updated

- `@infinum/eightshift-frontend-libs` to the latest version.
- `@infinum/eightshift-forms-utils` to the latest version.
- `husky` to the latest version.
- `webpack` to the latest version.
- `webpack-cli` to the latest version.
- `reactflow` to the latest version.

## [3.0.0]

### Added

- Extracting for helpers to new library for easier usage across add-ons.
- Creating new addon options for new potential projects.
- Forms listing filter will allow you to filter form by type.
- Forms settings will now follow the used theme admin color scheme.
- New Dashboard settings page where you can toggle options you want to use in the project.
- New checkbox toggle state for the settings pages.
- Conditional logic for all integration forms.
- Conditional tags for all forms.
- Multi-step multiflow forms can now be created.
- Over 30 new filters for the forms and integrations.
- Automatic diff between integration forms an internal forms.
- Documentation page in the settings.
- Migrations page where you can migrate the data for the options that were changed in the major versions.
- Debug options with multiple options for debugging.
- Forms can now store entires in the database.
- New form fields for country, rating, date, time, multi-select, and phone number with country picker.
- New security options for the forms.
- Google reCaptcha now supports invisible reCaptcha and business version.
- Top admin bar option for easier access to the settings and forms.
- Ability to delete/sync/duplicate multiple forms at once from admin listing.
- Forms now supports multiple languages using WPML plugin.
- Forms now supports RTL languages.
- Forms now supports Cloudflare setup.
- Import/Export forms and settings for easier migration between projects.
- New integrations for Pipedrive, Jira, Moments, Airtable.
- Enrichment now supports remembering the last used field values from local storage or URL.
- Email validation now supports top level domain validation.
- Forms are now faster and more secure.

### Changed

- Visual styling for all settings pages with tabs, better copy, and a lot of UX/UI improvements.
- Fallback emails are no longer in the troubleshooting class but as a standalone class.
- Your forms will now show only integrations in the settings set in the Block editor.
- Geolocation will now load forms faster and even work with the cookieless setup with caching options.
- Forms are now compatible with latest WordPress version and PHP 8+.

### Fixed

- Optimized loading of all settings pages.
- Issue with attributes escaping on the PHP8+.

### Removed

- `ES_DEVELOP_MODE` constant because you can configure everything from the settings page.

## [2.2.0]

### Changed

- HubSpot internal logic for api auth. Switching from API Key to Private App.

## [2.1.0]

### Fixed

- Issue with the hidden field and legacy items in the integration settings.

### Changed

- MailerLite default status to active

## [2.0.1]

### Fixed

- Hubspot fix so the input hidden is not displayed on the frontend.

## [2.0.0]

### Added

- custom form params are now in one place and used as an enum for PHP and JS.
- server errors will no longer produce a fatal error on the form but will output the message to the user, which is also translatable.
- option to remove all unnecessary custom params set on the form before the final integration post, so we don't send unnecessary stuff.
- new admin setting sidebar title for grouping the sections
- new troubleshooting section that contains debugging options: skip validation, form reset on submit, output log.
- new fallback email fields for all integrations; this will send an email with all details if there is an integration issue.
- `es_forms_geolocation_db_location` filter to specify the location of the geolocation database in your project.
- `es_forms_geolocation_phar_location ` filter to specify the location of the geolocation database in your project.
- new filter `es_forms_troubleshooting_output_log` provides the ability to output internal logs to an external source.
- new toggle button in troubleshooting settings will enable you to skip captcha validation.
- geolocation license copy
- new sortable option to all integration fields.

### Changed

- all JS global variables for frontend and backend are now using the same name.
- internal custom field for actions is now called es-form-action.
- filter for setting http request from `httpRequestArgs ` to `httpRequestTimeout` because it is used only to set timeout.
- Greenhouse integration from `wp_remote_post ` to regular `Curl` because of the issues while sending the attachments. You are now only limited on the amount of memory your server can send.
- form will now throw an error if form-ID or type is missing in the request.
- all remote requests are now outputted via helper for easier and more predictable output.
- converting from internal geolocation logic to libs abstract class logic.
- updating libs.
- `ES_GEOLOCATION` global constant to `ES_GEOLOCATION_IP`.

### Fixed

- all wrong text domains are changed from `eightshift-form` to `eightshift-forms`.
- Active campaign body was set wrong and was not working.
- Active campaign setting info copy for setting api key and url.
- customSuccess label is now translatable from settings.
- validator will now skip the input type hidden because there is no need for that.
- Greenhouse timeout issue on large files.
- wrong mime type for google docs file format `.docx`.
- internal filter naming for functions

### Removed

- `ES_DEVELOP_MODE_SKIP_VALIDATION ` because it is used from admin now.
- `ES_LOG_MODE ` because it is used from admin now.
- `es_forms_geolocation_user_location` filter.

## [1.4.0]

### Fixed

- preselected values for custom select.
- added additional corrections for localStorage.
- missing attribute from component to form block manifest.json.
- updating libs and frontend libs.
- fixing loading of js.
- fixing way the settings are passed to the js.
- fixing linting issues.

### Removed

- removing unnecessary style and scripts.

### Added

- new field hidden attributes for hiding fields from dom.
- hidden field for hubspot integration.
- preselected value field for hubspot integration.
- enabled field for hubspot integration.
- new custom form type used to provide custom form action location.
- options in forms block to define action.
- option to send form submit to external url if form action is set.
- new tracking class for storing url tags and detecting tags from get param.
- new option to store url tracking tags to localStorage for later usage.
- new filters for tracking.
- local and global file upload allowed types.

## [1.3.0]

### Fixed

- logic for scroll to top and scroll to first error.
- Mailchimp integration merge fields.

### Changed

- Logic behind the form Js initialization with the option to avoid domReady.

### Added

- Method to remove all event listeners on demand.
- New event when all event listeners are removed.
- Filter for updating http_request_args.
- Better internal logging for integrations.

## [1.2.4]

### Added

- Option to provide checkbox unchecked value.
- New filter to allow filtering of the formDataTypeSelector attribute during form component renders.

### Fixed

- Greenhouse integration checkbox true/false unchecked value.

## [1.2.3]

### Fixed

- Geolocation hook condition to be able to disable on filter.

## [1.2.2]

### Fixed

- Internal build process for GH actions.

## [1.2.1]

### Fixed

- Internal links to support WP multisite.

## [1.2.0]

### Added

- passing get parameters to the backend to process and get what we need.
- New Greenhouse field that gets data from the get parameter and pass it to the api.

### Fixed

- Broken validation for file type.
- Validation for input type to detect the type and validate accordingly.

## [1.1.1]

### Fixed

- Option to show WP-CLI command.
- Mailchimp integration total number of list items to show.

## [1.1.0]

### Added

- Option to use string templates in mailer subject and other fields.

## [1.0.0]

- Initial production release.

[11.1.3]: https://github.com/infinum/eightshift-forms/compare/11.1.2...11.1.3
[11.1.2]: https://github.com/infinum/eightshift-forms/compare/11.1.1...11.1.2
[11.1.1]: https://github.com/infinum/eightshift-forms/compare/11.1.0...11.1.1
[11.1.0]: https://github.com/infinum/eightshift-forms/compare/11.0.0...11.1.0
[11.0.0]: https://github.com/infinum/eightshift-forms/compare/10.8.0...11.0.0
[10.8.0]: https://github.com/infinum/eightshift-forms/compare/10.7.2...10.8.0
[10.7.2]: https://github.com/infinum/eightshift-forms/compare/10.7.1...10.7.2
[10.7.1]: https://github.com/infinum/eightshift-forms/compare/10.7.0...10.7.1
[10.7.0]: https://github.com/infinum/eightshift-forms/compare/10.6.0...10.7.0
[10.6.0]: https://github.com/infinum/eightshift-forms/compare/10.5.0...10.6.0
[10.5.0]: https://github.com/infinum/eightshift-forms/compare/10.4.1...10.5.0
[10.4.1]: https://github.com/infinum/eightshift-forms/compare/10.4.0...10.4.1
[10.4.0]: https://github.com/infinum/eightshift-forms/compare/10.3.0...10.4.0
[10.3.0]: https://github.com/infinum/eightshift-forms/compare/10.2.0...10.3.0
[10.2.0]: https://github.com/infinum/eightshift-forms/compare/10.1.0...10.2.0
[10.1.0]: https://github.com/infinum/eightshift-forms/compare/10.0.0...10.1.0
[10.0.0]: https://github.com/infinum/eightshift-forms/compare/9.10.1...10.0.0
[9.10.1]: https://github.com/infinum/eightshift-forms/compare/9.10.0...9.10.1
[9.10.0]: https://github.com/infinum/eightshift-forms/compare/9.9.1...9.10.0
[9.9.1]: https://github.com/infinum/eightshift-forms/compare/9.9.0...9.9.1
[9.9.0]: https://github.com/infinum/eightshift-forms/compare/9.8.0...9.9.0
[9.8.0]: https://github.com/infinum/eightshift-forms/compare/9.7.1...9.8.0
[9.7.1]: https://github.com/infinum/eightshift-forms/compare/9.7.0...9.7.1
[9.7.0]: https://github.com/infinum/eightshift-forms/compare/9.6.0...9.7.0
[9.6.0]: https://github.com/infinum/eightshift-forms/compare/9.5.3...9.6.0
[9.5.3]: https://github.com/infinum/eightshift-forms/compare/9.5.2...9.5.3
[9.5.2]: https://github.com/infinum/eightshift-forms/compare/9.5.1...9.5.2
[9.5.1]: https://github.com/infinum/eightshift-forms/compare/9.5.0...9.5.1
[9.5.0]: https://github.com/infinum/eightshift-forms/compare/9.4.1...9.5.0
[9.4.1]: https://github.com/infinum/eightshift-forms/compare/9.4.0...9.4.1
[9.4.0]: https://github.com/infinum/eightshift-forms/compare/9.3.0...9.4.0
[9.3.0]: https://github.com/infinum/eightshift-forms/compare/9.2.0...9.3.0
[9.2.0]: https://github.com/infinum/eightshift-forms/compare/9.1.6...9.2.0
[9.1.6]: https://github.com/infinum/eightshift-forms/compare/9.1.5...9.1.6
[9.1.5]: https://github.com/infinum/eightshift-forms/compare/9.1.4...9.1.5
[9.1.4]: https://github.com/infinum/eightshift-forms/compare/9.1.3...9.1.4
[9.1.3]: https://github.com/infinum/eightshift-forms/compare/9.1.2...9.1.3
[9.1.2]: https://github.com/infinum/eightshift-forms/compare/9.1.1...9.1.2
[9.1.1]: https://github.com/infinum/eightshift-forms/compare/9.1.0...9.1.1
[9.1.0]: https://github.com/infinum/eightshift-forms/compare/9.0.0...9.1.0
[9.0.0]: https://github.com/infinum/eightshift-forms/compare/8.16.0...9.0.0
[8.16.0]: https://github.com/infinum/eightshift-forms/compare/8.15.2...8.16.0
[8.15.2]: https://github.com/infinum/eightshift-forms/compare/8.15.1...8.15.2
[8.15.1]: https://github.com/infinum/eightshift-forms/compare/8.15.0...8.15.1
[8.15.0]: https://github.com/infinum/eightshift-forms/compare/8.14.6...8.15.0
[8.14.6]: https://github.com/infinum/eightshift-forms/compare/8.14.5...8.14.6
[8.14.5]: https://github.com/infinum/eightshift-forms/compare/8.14.4...8.14.5
[8.14.4]: https://github.com/infinum/eightshift-forms/compare/8.14.3...8.14.4
[8.14.3]: https://github.com/infinum/eightshift-forms/compare/8.14.2...8.14.3
[8.14.2]: https://github.com/infinum/eightshift-forms/compare/8.14.1...8.14.2
[8.14.1]: https://github.com/infinum/eightshift-forms/compare/8.14.0...8.14.1
[8.14.0]: https://github.com/infinum/eightshift-forms/compare/8.13.0...8.14.0
[8.13.0]: https://github.com/infinum/eightshift-forms/compare/8.12.1...8.13.0
[8.12.1]: https://github.com/infinum/eightshift-forms/compare/8.12.0...8.12.1
[8.12.0]: https://github.com/infinum/eightshift-forms/compare/8.11.0...8.12.0
[8.11.0]: https://github.com/infinum/eightshift-forms/compare/8.10.2...8.11.0
[8.10.2]: https://github.com/infinum/eightshift-forms/compare/8.10.1...8.10.2
[8.10.1]: https://github.com/infinum/eightshift-forms/compare/8.10.0...8.10.1
[8.10.0]: https://github.com/infinum/eightshift-forms/compare/8.9.3...8.10.0
[8.9.3]: https://github.com/infinum/eightshift-forms/compare/8.9.2...8.9.3
[8.9.2]: https://github.com/infinum/eightshift-forms/compare/8.9.1...8.9.2
[8.9.1]: https://github.com/infinum/eightshift-forms/compare/8.9.0...8.9.1
[8.9.0]: https://github.com/infinum/eightshift-forms/compare/8.8.0...8.9.0
[8.8.0]: https://github.com/infinum/eightshift-forms/compare/8.7.0...8.8.0
[8.7.0]: https://github.com/infinum/eightshift-forms/compare/8.6.2...8.7.0
[8.6.2]: https://github.com/infinum/eightshift-forms/compare/8.6.1...8.6.2
[8.6.1]: https://github.com/infinum/eightshift-forms/compare/8.6.0...8.6.1
[8.6.0]: https://github.com/infinum/eightshift-forms/compare/8.5.4...8.6.0
[8.5.4]: https://github.com/infinum/eightshift-forms/compare/8.5.3...8.5.4
[8.5.3]: https://github.com/infinum/eightshift-forms/compare/8.5.2...8.5.3
[8.5.2]: https://github.com/infinum/eightshift-forms/compare/8.5.1...8.5.2
[8.5.1]: https://github.com/infinum/eightshift-forms/compare/8.5.0...8.5.1
[8.5.0]: https://github.com/infinum/eightshift-forms/compare/8.4.1...8.5.0
[8.4.1]: https://github.com/infinum/eightshift-forms/compare/8.4.0...8.4.1
[8.4.0]: https://github.com/infinum/eightshift-forms/compare/8.3.0...8.4.0
[8.3.0]: https://github.com/infinum/eightshift-forms/compare/8.2.1...8.3.0
[8.2.1]: https://github.com/infinum/eightshift-forms/compare/8.2.0...8.2.1
[8.2.0]: https://github.com/infinum/eightshift-forms/compare/8.1.4...8.2.0
[8.1.4]: https://github.com/infinum/eightshift-forms/compare/8.1.3...8.1.4
[8.1.3]: https://github.com/infinum/eightshift-forms/compare/8.1.2...8.1.3
[8.1.2]: https://github.com/infinum/eightshift-forms/compare/8.1.1...8.1.2
[8.1.1]: https://github.com/infinum/eightshift-forms/compare/8.1.0...8.1.1
[8.1.0]: https://github.com/infinum/eightshift-forms/compare/8.0.3...8.1.0
[8.0.3]: https://github.com/infinum/eightshift-forms/compare/8.0.2...8.0.3
[8.0.2]: https://github.com/infinum/eightshift-forms/compare/8.0.1...8.0.2
[8.0.1]: https://github.com/infinum/eightshift-forms/compare/8.0.0...8.0.1
[8.0.0]: https://github.com/infinum/eightshift-forms/compare/7.0.4...8.0.0
[7.0.4]: https://github.com/infinum/eightshift-forms/compare/7.0.3...7.0.4
[7.0.3]: https://github.com/infinum/eightshift-forms/compare/7.0.2...7.0.3
[7.0.2]: https://github.com/infinum/eightshift-forms/compare/7.0.1...7.0.2
[7.0.1]: https://github.com/infinum/eightshift-forms/compare/7.0.0...7.0.1
[7.0.0]: https://github.com/infinum/eightshift-forms/compare/6.9.0...7.0.0
[6.9.0]: https://github.com/infinum/eightshift-forms/compare/6.8.1...6.9.0
[6.8.1]: https://github.com/infinum/eightshift-forms/compare/6.8.0...6.8.1
[6.8.0]: https://github.com/infinum/eightshift-forms/compare/6.7.4...6.8.0
[6.7.4]: https://github.com/infinum/eightshift-forms/compare/6.7.3...6.7.4
[6.7.3]: https://github.com/infinum/eightshift-forms/compare/6.7.2...6.7.3
[6.7.2]: https://github.com/infinum/eightshift-forms/compare/6.7.1...6.7.2
[6.7.1]: https://github.com/infinum/eightshift-forms/compare/6.7.0...6.7.1
[6.7.0]: https://github.com/infinum/eightshift-forms/compare/6.6.0...6.7.0
[6.6.0]: https://github.com/infinum/eightshift-forms/compare/6.5.1...6.6.0
[6.5.1]: https://github.com/infinum/eightshift-forms/compare/6.5.0...6.5.1
[6.5.0]: https://github.com/infinum/eightshift-forms/compare/6.4.1...6.5.0
[6.4.1]: https://github.com/infinum/eightshift-forms/compare/6.4.0...6.4.1
[6.4.0]: https://github.com/infinum/eightshift-forms/compare/6.3.3...6.4.0
[6.3.3]: https://github.com/infinum/eightshift-forms/compare/6.3.2...6.3.3
[6.3.2]: https://github.com/infinum/eightshift-forms/compare/6.3.1...6.3.2
[6.3.1]: https://github.com/infinum/eightshift-forms/compare/6.3.0...6.3.1
[6.3.0]: https://github.com/infinum/eightshift-forms/compare/6.2.0...6.3.0
[6.2.0]: https://github.com/infinum/eightshift-forms/compare/6.1.8...6.2.0
[6.1.8]: https://github.com/infinum/eightshift-forms/compare/6.1.7...6.1.8
[6.1.7]: https://github.com/infinum/eightshift-forms/compare/6.1.6...6.1.7
[6.1.6]: https://github.com/infinum/eightshift-forms/compare/6.1.5...6.1.6
[6.1.5]: https://github.com/infinum/eightshift-forms/compare/6.1.4...6.1.5
[6.1.4]: https://github.com/infinum/eightshift-forms/compare/6.1.3...6.1.4
[6.1.3]: https://github.com/infinum/eightshift-forms/compare/6.1.2...6.1.3
[6.1.2]: https://github.com/infinum/eightshift-forms/compare/6.1.1...6.1.2
[6.1.1]: https://github.com/infinum/eightshift-forms/compare/6.1.0...6.1.1
[6.1.0]: https://github.com/infinum/eightshift-forms/compare/6.0.0...6.1.0
[6.0.0]: https://github.com/infinum/eightshift-forms/compare/5.9.10...6.0.0
[5.9.10]: https://github.com/infinum/eightshift-forms/compare/5.9.9...5.9.10
[5.9.9]: https://github.com/infinum/eightshift-forms/compare/5.9.8...5.9.9
[5.9.8]: https://github.com/infinum/eightshift-forms/compare/5.9.7...5.9.8
[5.9.7]: https://github.com/infinum/eightshift-forms/compare/5.9.6...5.9.7
[5.9.6]: https://github.com/infinum/eightshift-forms/compare/5.9.5...5.9.6
[5.9.5]: https://github.com/infinum/eightshift-forms/compare/5.9.4...5.9.5
[5.9.4]: https://github.com/infinum/eightshift-forms/compare/5.9.3...5.9.4
[5.9.3]: https://github.com/infinum/eightshift-forms/compare/5.9.2...5.9.3
[5.9.2]: https://github.com/infinum/eightshift-forms/compare/5.9.1...5.9.2
[5.9.1]: https://github.com/infinum/eightshift-forms/compare/5.9.0...5.9.1
[5.9.0]: https://github.com/infinum/eightshift-forms/compare/5.8.3...5.9.0
[5.8.3]: https://github.com/infinum/eightshift-forms/compare/5.8.2...5.8.3
[5.8.2]: https://github.com/infinum/eightshift-forms/compare/5.8.1...5.8.2
[5.8.1]: https://github.com/infinum/eightshift-forms/compare/5.8.0...5.8.1
[5.8.0]: https://github.com/infinum/eightshift-forms/compare/5.7.1...5.8.0
[5.7.1]: https://github.com/infinum/eightshift-forms/compare/5.7.0...5.7.1
[5.7.0]: https://github.com/infinum/eightshift-forms/compare/5.6.6...5.7.0
[5.6.6]: https://github.com/infinum/eightshift-forms/compare/5.6.5...5.6.6
[5.6.5]: https://github.com/infinum/eightshift-forms/compare/5.6.4...5.6.5
[5.6.4]: https://github.com/infinum/eightshift-forms/compare/5.6.3...5.6.4
[5.6.3]: https://github.com/infinum/eightshift-forms/compare/5.6.2...5.6.3
[5.6.2]: https://github.com/infinum/eightshift-forms/compare/5.6.1...5.6.2
[5.6.1]: https://github.com/infinum/eightshift-forms/compare/5.6.0...5.6.1
[5.6.0]: https://github.com/infinum/eightshift-forms/compare/5.5.1...5.6.0
[5.5.1]: https://github.com/infinum/eightshift-forms/compare/5.5.0...5.5.1
[5.5.0]: https://github.com/infinum/eightshift-forms/compare/5.4.3...5.5.0
[5.4.3]: https://github.com/infinum/eightshift-forms/compare/5.4.2...5.4.3
[5.4.2]: https://github.com/infinum/eightshift-forms/compare/5.4.1...5.4.2
[5.4.1]: https://github.com/infinum/eightshift-forms/compare/5.4.0...5.4.1
[5.4.0]: https://github.com/infinum/eightshift-forms/compare/5.3.2...5.4.0
[5.3.2]: https://github.com/infinum/eightshift-forms/compare/5.3.1...5.3.2
[5.3.1]: https://github.com/infinum/eightshift-forms/compare/5.3.0...5.3.1
[5.3.0]: https://github.com/infinum/eightshift-forms/compare/5.2.0...5.3.0
[5.2.0]: https://github.com/infinum/eightshift-forms/compare/5.1.10...5.2.0
[5.1.10]: https://github.com/infinum/eightshift-forms/compare/5.1.9...5.1.10
[5.1.9]: https://github.com/infinum/eightshift-forms/compare/5.1.8...5.1.9
[5.1.8]: https://github.com/infinum/eightshift-forms/compare/5.1.7...5.1.8
[5.1.7]: https://github.com/infinum/eightshift-forms/compare/5.1.6...5.1.7
[5.1.6]: https://github.com/infinum/eightshift-forms/compare/5.1.5...5.1.6
[5.1.5]: https://github.com/infinum/eightshift-forms/compare/5.1.4...5.1.5
[5.1.4]: https://github.com/infinum/eightshift-forms/compare/5.1.3...5.1.4
[5.1.3]: https://github.com/infinum/eightshift-forms/compare/5.1.2...5.1.3
[5.1.2]: https://github.com/infinum/eightshift-forms/compare/5.1.1...5.1.2
[5.1.1]: https://github.com/infinum/eightshift-forms/compare/5.1.0...5.1.1
[5.1.0]: https://github.com/infinum/eightshift-forms/compare/5.0.10...5.1.0
[5.0.10]: https://github.com/infinum/eightshift-forms/compare/5.0.9...5.0.10
[5.0.9]: https://github.com/infinum/eightshift-forms/compare/5.0.8...5.0.9
[5.0.8]: https://github.com/infinum/eightshift-forms/compare/5.0.7...5.0.8
[5.0.7]: https://github.com/infinum/eightshift-forms/compare/5.0.6...5.0.7
[5.0.6]: https://github.com/infinum/eightshift-forms/compare/5.0.5...5.0.6
[5.0.5]: https://github.com/infinum/eightshift-forms/compare/5.0.4...5.0.5
[5.0.4]: https://github.com/infinum/eightshift-forms/compare/5.0.3...5.0.4
[5.0.3]: https://github.com/infinum/eightshift-forms/compare/5.0.2...5.0.3
[5.0.2]: https://github.com/infinum/eightshift-forms/compare/5.0.1...5.0.2
[5.0.1]: https://github.com/infinum/eightshift-forms/compare/5.0.0...5.0.1
[5.0.0]: https://github.com/infinum/eightshift-forms/compare/4.0.7...5.0.0
[4.0.7]: https://github.com/infinum/eightshift-forms/compare/4.0.6...4.0.7
[4.0.6]: https://github.com/infinum/eightshift-forms/compare/4.0.5...4.0.6
[4.0.5]: https://github.com/infinum/eightshift-forms/compare/4.0.4...4.0.5
[4.0.4]: https://github.com/infinum/eightshift-forms/compare/4.0.3...4.0.4
[4.0.3]: https://github.com/infinum/eightshift-forms/compare/4.0.2...4.0.3
[4.0.2]: https://github.com/infinum/eightshift-forms/compare/4.0.1...4.0.2
[4.0.1]: https://github.com/infinum/eightshift-forms/compare/4.0.0...4.0.1
[4.0.0]: https://github.com/infinum/eightshift-forms/compare/3.1.13...4.0.0
[3.1.13]: https://github.com/infinum/eightshift-forms/compare/3.1.12...3.1.13
[3.1.12]: https://github.com/infinum/eightshift-forms/compare/3.1.11...3.1.12
[3.1.11]: https://github.com/infinum/eightshift-forms/compare/3.1.10...3.1.11
[3.1.10]: https://github.com/infinum/eightshift-forms/compare/3.1.9...3.1.10
[3.1.9]: https://github.com/infinum/eightshift-forms/compare/3.1.8...3.1.9
[3.1.8]: https://github.com/infinum/eightshift-forms/compare/3.1.7...3.1.8
[3.1.7]: https://github.com/infinum/eightshift-forms/compare/3.1.6...3.1.7
[3.1.6]: https://github.com/infinum/eightshift-forms/compare/3.1.5...3.1.6
[3.1.5]: https://github.com/infinum/eightshift-forms/compare/3.1.4...3.1.5
[3.1.4]: https://github.com/infinum/eightshift-forms/compare/3.1.3...3.1.4
[3.1.3]: https://github.com/infinum/eightshift-forms/compare/3.1.2...3.1.3
[3.1.2]: https://github.com/infinum/eightshift-forms/compare/3.1.1...3.1.2
[3.1.1]: https://github.com/infinum/eightshift-forms/compare/3.1.0...3.1.1
[3.1.0]: https://github.com/infinum/eightshift-forms/compare/3.0.6...3.1.0
[3.0.6]: https://github.com/infinum/eightshift-forms/compare/3.0.5...3.0.6
[3.0.5]: https://github.com/infinum/eightshift-forms/compare/3.0.4...3.0.5
[3.0.4]: https://github.com/infinum/eightshift-forms/compare/3.0.3...3.0.4
[3.0.3]: https://github.com/infinum/eightshift-forms/compare/3.0.2...3.0.3
[3.0.2]: https://github.com/infinum/eightshift-forms/compare/3.0.0...3.0.2
[3.0.0]: https://github.com/infinum/eightshift-forms/compare/2.2.0...3.0.0
[2.2.0]: https://github.com/infinum/eightshift-forms/compare/2.1.0...2.2.0
[2.1.0]: https://github.com/infinum/eightshift-forms/compare/2.0.1...2.1.0
[2.0.1]: https://github.com/infinum/eightshift-forms/compare/2.0.0...2.0.1
[2.0.0]: https://github.com/infinum/eightshift-forms/compare/1.4.0...2.0.0
[1.4.0]: https://github.com/infinum/eightshift-forms/compare/1.3.0...1.4.0
[1.3.0]: https://github.com/infinum/eightshift-forms/compare/1.2.4...1.3.0
[1.2.4]: https://github.com/infinum/eightshift-forms/compare/1.2.3...1.2.4
[1.2.3]: https://github.com/infinum/eightshift-forms/compare/1.2.2...1.2.3
[1.2.2]: https://github.com/infinum/eightshift-forms/compare/1.2.1...1.2.2
[1.2.1]: https://github.com/infinum/eightshift-forms/compare/1.2.0...1.2.1
[1.2.0]: https://github.com/infinum/eightshift-forms/compare/1.1.1...1.2.0
[1.1.1]: https://github.com/infinum/eightshift-forms/compare/1.1.0...1.1.1
[1.1.0]: https://github.com/infinum/eightshift-forms/compare/1.0.0...1.1.0
[1.0.0]: https://github.com/infinum/eightshift-forms/releases/tag/1.0.0
