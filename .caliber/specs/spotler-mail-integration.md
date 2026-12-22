---
caliber: 1
key: spotler-mail-integration
kind: brief
title: Spotler Mail+ integration
status: in_review
version: 3
parent: null
type: Brief
description: "Adds a Spotler Mail+ newsletter integration to Eightshift Forms: permissions as items, contact properties as fields, subscribe on submit."
resource: "https://app.caliberhq.io/projects/eightshift/define/spotler-mail-integration"
tags: []
---

# Spotler Mail+ integration

## Goal
Add a Spotler (Mail+) integration to Eightshift Forms so a site can collect newsletter subscribers the way it does with Mailchimp. Editors pick a Mail+ permission (the Mail+ equivalent of a Mailchimp audience), the plugin builds the form from the account's contact properties, and a submit creates or merges the contact in Mail+ with that permission enabled.

The integration follows the existing builder integrations (Mailerlite as the lean template, Mailchimp for field mapping and error handling): `src/Integrations/Spotler/`, three REST routes under `src/Rest/Routes/Integrations/Spotler/`, a `spotler` block, and the registry entries in `Filters.php`, `FiltersSettingsBuilder.php`, `Variables.php`, `Labels.php` and the block manifests.

Mail+ REST API (`https://restapi.mailplus.nl/integrationservice`, Swagger at `/api-docs`):
- Auth: one-legged OAuth 1.0a, HMAC-SHA1, signed with the consumer key and secret only (empty token).
- Items: `GET /contact/properties/list`. Every entry of the `permissions` property is one selectable item (description as label, property name and bit as value). Mail+ keeps permissions in that one property; every other `set` property is a multiple choice contact field.
- Fields: the same call. Property types map to Forms fields (email, string, postcode, int, money, date, birthdate, dateTime, mobNr, gender, set).
- Submit: `POST /subscription/subscribe` with `properties` (email, mapped fields, the chosen permission as `[{bit, enabled: true}]`). It needs no `externalId` and merges by e-mail through the account's duplicate rules.
- Test API: `GET /contact/properties/list` (read-only, no parameters).

## Constraints
- No change to the behaviour of existing integrations, the shared abstract classes, or the public filter names that exist today.
- New public filters follow the `es_forms_` / `integrations/<name>/...` naming already used and are registered in `Filters.php::ALL`.
- Credentials come from the global settings or the `ES_API_KEY_SPOTLER` and `ES_API_SECRET_SPOTLER` constants. Neither value is logged. A value saved in the settings is never sent back to the browser; a constant-defined value is shown masked, with its last three characters visible when it has six or more characters.
- `strict_types=1`, inputs sanitized, outputs escaped. Tailwind classes use the `esf:` prefix.
- No new Composer or npm dependency; OAuth 1.0a signing is implemented in the client.
- Submitted data is untrusted. Only fields that are in the form and known to Mail+ are sent, types come from the cached property list, set bits must be entries of their property and come from visible fields, and the selected permission comes only from the block's item, so a crafted request cannot opt a contact into permissions the editor did not expose.
- Out of scope: Mail+ tags (they need an `externalId` the subscribe call does not return), double opt-in, the Spotler Connect WooCommerce order sync, and transactional mail (SendPro).

## Success checks
- **AC-1** With valid credentials, the Spotler global settings page saves them and the Test API action reports success; invalid credentials report a failure without exposing the secret.
- **AC-2** The Spotler block's item picker lists every entry of the account's `permissions` property, labelled by its description, and no entry of any other `set` property.
- **AC-3** Syncing a Spotler form creates an e-mail field (required, always visible) followed by one field per supported contact property, non-email fields hidden by default, and a submit button.
- **AC-4** Submitting the form sends `POST /subscription/subscribe` with the e-mail, the mapped field values and the chosen permission bit enabled; a 204 returns the standard success response and fires the `submitSuccess` action.
- **AC-5** A 400 `Email is invalid` or `INVALID_PROPERTY` response shows a field or form validation error instead of a generic failure; other errors use the integration error label and the existing fallback e-mail flow.
- **AC-6** The OAuth 1.0a `Authorization` header matches the RFC 5849 signature for a known request (verified against a reference vector).
- **AC-7** The integration only appears in the form selector and the integrations builder when enabled in global settings, like the other integrations.
- **AC-8** `composer test` and `bun run test` pass.
- **AC-9** A crafted submit that adds the item's permission property, unknown bits, a hidden set field or a property that is not in the form sends only the form's own fields, the known visible bits and the selected permission.

## Rollout
Ship in the next minor Eightshift Forms release. The integration is off until an admin enables it under Settings → Integrations and adds credentials, so existing sites see no change. Add a CHANGELOG entry with the version bump.

## Rollback
Disable the integration in global settings; forms that use it stop submitting to Mail+. To remove the code, revert the release; no data migration or stored option needs cleanup beyond the Spotler settings options.
