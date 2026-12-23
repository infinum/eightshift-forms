<?php

/**
 * Spotler Client integration class.
 *
 * @package EightshiftForms\Integrations\Spotler
 */

declare(strict_types=1);

namespace EightshiftForms\Integrations\Spotler;

use EightshiftForms\Cache\SettingsCache;
use EightshiftForms\Helpers\ApiHelpers;
use EightshiftForms\Helpers\GeneralHelpers;
use EightshiftForms\Hooks\Variables;
use EightshiftForms\Integrations\ClientInterface;
use EightshiftForms\Helpers\SettingsHelpers;
use EightshiftForms\Config\Config;
use EightshiftForms\Helpers\DeveloperHelpers;
use EightshiftForms\Helpers\HooksHelpers;
use EightshiftForms\Labels\Labels;
use EightshiftFormsVendor\EightshiftLibs\Helpers\Helpers;
use WP_Error;

/**
 * SpotlerClient integration class.
 */
class SpotlerClient implements ClientInterface
{
	/**
	 * Return Spotler Mail+ base url.
	 */
	private const string BASE_URL = 'https://restapi.mailplus.nl/integrationservice';

	/**
	 * Transient cache name for items.
	 *
	 * The suffix changes with the rules that build the items, so a list cached by an older version is never reused.
	 */
	public const CACHE_SPOTLER_ITEMS_TRANSIENT_NAME = 'es_spotler_items_cache_v2';

	/**
	 * Contact property that holds the account's permissions. Every other `set` property is a multiple choice field.
	 */
	private const string PERMISSIONS_PROPERTY = 'permissions';

	/**
	 * Cache entry holding the hash of the consumer key the items were fetched with.
	 */
	private const string CACHE_ACCOUNT_KEY = 'spotlerAccount';

	/**
	 * Cache entry holding the property list the items were built from, so items and their fields come from one response.
	 */
	private const string CACHE_PROPERTIES_KEY = 'spotlerProperties';

	/**
	 * Return items.
	 *
	 * Every entry of the `permissions` property is one item. Item ID is built from the property name
	 * and the entry bit joined with the global delimiter.
	 *
	 * @param bool $hideUpdateTime Determine if update time will be in the output or not.
	 *
	 * @return array<string, mixed>
	 */
	public function getItems(bool $hideUpdateTime = true): array
	{
		$output = $this->loadItems($hideUpdateTime);

		unset($output[self::CACHE_ACCOUNT_KEY], $output[self::CACHE_PROPERTIES_KEY]);

		return $output;
	}

	/**
	 * Return cached items, together with the internal cache entries.
	 *
	 * @param bool $hideUpdateTime Determine if update time will be in the output or not.
	 *
	 * @return array<string, mixed>
	 */
	private function loadItems(bool $hideUpdateTime): array
	{
		$output = \get_transient(self::CACHE_SPOTLER_ITEMS_TRANSIENT_NAME) ?: []; // phpcs:ignore WordPress.PHP.DisallowShortTernary.Found

		// Constant credentials change without a settings save, so items of another account must not be reused.
		$account = \hash('sha256', $this->getApiKey());

		// Prevent cache.
		if (
			DeveloperHelpers::isDeveloperSkipCacheActive() ||
			($output[self::CACHE_ACCOUNT_KEY] ?? '') !== $account ||
			!isset($output[self::CACHE_PROPERTIES_KEY])
		) {
			$output = [];
		}

		// Check if form exists in cache.
		if (!$output) {
			$properties = $this->getSpotlerProperties();

			// An item of another `set` property would subscribe the contact without any permission.
			$permissions = \array_find(
				$properties,
				static fn(array $property): bool => $property['name'] === self::PERMISSIONS_PROPERTY && ($property['type'] ?? '') === 'set'
			);

			$entries = $permissions['entries'] ?? [];

			\usort(
				$entries,
				static fn(array $a, array $b): int => (int) ($a['rank'] ?? 0) <=> (int) ($b['rank'] ?? 0)
			);

			foreach ($entries as $entry) {
				$bit = (int) $entry['bit'];
				$id = self::PERMISSIONS_PROPERTY . Config::DELIMITER . $bit;

				$output[$id] = [
					'id' => $id,
					'title' => (string) (($entry['description'] ?? '') ?: $bit),
					'property' => self::PERMISSIONS_PROPERTY,
					'bit' => $bit,
					'fields' => [],
				];
			}

			if ($output !== []) {
				$output[ClientInterface::TRANSIENT_STORED_TIME] = [
					'id' => ClientInterface::TRANSIENT_STORED_TIME,
					'title' => \current_datetime()->format('Y-m-d H:i:s'),
				];
				$output[self::CACHE_ACCOUNT_KEY] = $account;
				$output[self::CACHE_PROPERTIES_KEY] = $properties;

				\set_transient(self::CACHE_SPOTLER_ITEMS_TRANSIENT_NAME, $output, SettingsCache::CACHE_TRANSIENTS_TIMES['integration']);
			} elseif ($properties !== []) {
				// Nothing to cache without items, but a submit has to tell an account without permissions from a failed request.
				$output[self::CACHE_PROPERTIES_KEY] = $properties;
			}
		}

		if ($hideUpdateTime) {
			unset($output[ClientInterface::TRANSIENT_STORED_TIME]);
		}

		return $output;
	}

	/**
	 * Return item with cache option for faster loading.
	 *
	 * @param string $itemId Item ID to search by.
	 *
	 * @return array<string, mixed>
	 */
	public function getItem(string $itemId): array
	{
		$output = $this->loadItems(false);

		// Items and their fields are read from the same cached response and never written back.
		$properties = $output[self::CACHE_PROPERTIES_KEY] ?? [];

		unset($output[self::CACHE_ACCOUNT_KEY], $output[self::CACHE_PROPERTIES_KEY]);

		if (!isset($output[$itemId])) {
			return [];
		}

		$output[$itemId]['fields'] = $properties;

		return $output[$itemId];
	}

	/**
	 * API request to post application.
	 *
	 * @param array<string, mixed> $formDetails Form details.
	 *
	 * @return array<string, mixed>
	 */
	public function postApplication(array $formDetails): array
	{
		$itemId = $formDetails[Config::FD_ITEM_ID];
		$params = $formDetails[Config::FD_PARAMS];
		$files = $formDetails[Config::FD_FILES];
		$formId = $formDetails[Config::FD_FORM_ID];

		// Filter override post request.
		$filterName = HooksHelpers::getFilterName(['integrations', SettingsSpotler::SETTINGS_TYPE_KEY, 'overridePostRequest']);
		if (\has_filter($filterName)) {
			$filterValue = \apply_filters($filterName, [], $itemId, $params, $files, $formId) ?? [];

			if ($filterValue) {
				return $filterValue;
			}
		}

		$items = $this->loadItems(true);

		$properties = [];
		foreach ($items[self::CACHE_PROPERTIES_KEY] ?? [] as $property) {
			$properties[(string) ($property['name'] ?? '')] = $property;
		}

		// Without the property list every submitted field would be dropped, so fail instead of subscribing only the e-mail.
		if ($properties === []) {
			return $this->getErrorOutput(
				$formDetails,
				$itemId,
				self::BASE_URL . '/contact/properties/list',
				new WP_Error('spotler_properties_unavailable', 'Spotler Mail+ contact properties are unavailable.'),
				Labels::LABEL_SPOTLER_INTEGRATION_ERROR
			);
		}

		unset($items[self::CACHE_ACCOUNT_KEY], $items[self::CACHE_PROPERTIES_KEY]);

		$item = $items[$itemId] ?? null;
		$url = self::BASE_URL . '/subscription/subscribe';

		// The properties loaded, so the cause is the form: its saved item is not a permission of the account.
		if (!\is_array($item)) {
			return $this->getErrorOutput(
				$formDetails,
				$itemId,
				$url,
				new WP_Error('spotler_permission_unavailable', 'Spotler Mail+ permission selected in the form is not available.'),
				Labels::LABEL_SPOTLER_INTEGRATION_ERROR
			);
		}

		$fieldErrors = [];

		$body = [
			'properties' => $this->prepareParams(
				$params,
				$properties,
				$this->getFormFieldsVisibility($formDetails[Config::FD_FIELDS_ONLY] ?? []),
				(string) ($item['property'] ?? ''),
				$formId,
				$fieldErrors
			),
		];

		if ($fieldErrors !== []) {
			return $this->getErrorOutput(
				$formDetails,
				$itemId,
				$url,
				new WP_Error('spotler_invalid_fields', 'Spotler Mail+ contact properties have invalid values.'),
				Labels::LABEL_SPOTLER_BAD_REQUEST_ERROR,
				$fieldErrors
			);
		}

		$filterName = HooksHelpers::getFilterName(['integrations', SettingsSpotler::SETTINGS_TYPE_KEY, 'prePostId']);
		if (\has_filter($filterName)) {
			$itemId = \apply_filters($filterName, $itemId, $body, $formId) ?? $itemId;
		}

		// The selected permission comes from the saved item or the prePostId filter, never from the request.
		$itemIdExploded = \explode(Config::DELIMITER, (string) $itemId);
		$permissionProperty = $itemIdExploded[0] ?? '';
		$permissionBit = $itemIdExploded[1] ?? '';

		// Subscribing without the permission would report success for a contact that never opted in.
		if ($permissionProperty === '' || !\is_numeric($permissionBit)) {
			return $this->getErrorOutput(
				$formDetails,
				(string) $itemId,
				$url,
				new WP_Error('spotler_permission_invalid', 'Spotler Mail+ permission is invalid.'),
				Labels::LABEL_SPOTLER_INTEGRATION_ERROR
			);
		}

		$body['properties'][$permissionProperty] = [
			[
				'bit' => (int) $permissionBit,
				'enabled' => true,
			],
		];

		$response = \wp_remote_post(
			$url,
			[
				'headers' => $this->getHeaders('POST', $url),
				'body' => \wp_json_encode($body),
			]
		);

		// Structure response details.
		$details = ApiHelpers::getIntegrationApiResponseDetails(
			SettingsSpotler::SETTINGS_TYPE_KEY,
			$response,
			$url,
			$body,
			$files,
			$itemId,
			$formId
		);

		$code = $details[Config::IARD_CODE];
		$body = $details[Config::IARD_BODY];

		// On success return output.
		if (ApiHelpers::isSuccessResponse($code)) {
			return ApiHelpers::getIntegrationSuccessInternalOutput($details);
		}

		$errorBody = \is_array($body) ? $body : [];

		$details[Config::IARD_VALIDATION] = $this->getFieldsErrors($errorBody);
		$details[Config::IARD_MSG] = $this->getErrorMsg($errorBody);

		// Output error.
		return ApiHelpers::getIntegrationErrorInternalOutput($details);
	}

	/**
	 * Build the internal error output for a request that failed before reaching Mail+.
	 *
	 * @param array<string, mixed> $formDetails Form details.
	 * @param string $itemId Effective item ID.
	 * @param string $url Url the request was meant for.
	 * @param WP_Error $error Reason, kept in the debug details.
	 * @param string $label Label of the message shown to the visitor.
	 * @param array<string, string> $validation Field name => error message.
	 *
	 * @return array<string, mixed>
	 */
	private function getErrorOutput(array $formDetails, string $itemId, string $url, WP_Error $error, string $label, array $validation = []): array
	{
		$details = ApiHelpers::getIntegrationApiResponseDetails(
			SettingsSpotler::SETTINGS_TYPE_KEY,
			$error,
			$url,
			$formDetails[Config::FD_PARAMS],
			$formDetails[Config::FD_FILES],
			$itemId,
			$formDetails[Config::FD_FORM_ID]
		);

		$details[Config::IARD_MSG] = $label;

		if ($validation !== []) {
			$details[Config::IARD_VALIDATION] = $validation;
		}

		return ApiHelpers::getIntegrationErrorInternalOutput($details);
	}

	/**
	 * Get test api.
	 *
	 * @return array<mixed>
	 */
	public function getTestApi(): array
	{
		$url = self::BASE_URL . '/contact/properties/list';

		$response = \wp_remote_get(
			$url,
			[
				'headers' => $this->getHeaders('GET', $url),
			]
		);

		// Structure response details.
		return ApiHelpers::getIntegrationApiResponseDetails(
			SettingsSpotler::SETTINGS_TYPE_KEY,
			$response,
			$url,
		);
	}

	/**
	 * Map service messages with our own.
	 *
	 * @param array<mixed> $body API response body.
	 */
	private function getErrorMsg(array $body): string
	{
		$type = $body['errorType'] ?? '';

		return match ($type) {
			'NOT_AUTHORIZED', 'AUTH_NOT_FOUND' => Labels::LABEL_SPOTLER_MISSING_CONFIG,
			'INVALID_PARAMS', 'INVALID_PROPERTY' => Labels::LABEL_SPOTLER_BAD_REQUEST_ERROR,
			default => Labels::LABEL_SPOTLER_INTEGRATION_ERROR,
		};
	}

	/**
	 * Map service messages for fields with our own.
	 *
	 * @param array<mixed> $body API response body.
	 *
	 * @return array<string, string>
	 */
	private function getFieldsErrors(array $body): array
	{
		$msg = $body['message'] ?? '';

		$output = [];

		if (\is_string($msg) && \stripos($msg, 'Email is invalid') !== false) {
			$output['email'] = Labels::LABEL_VALIDATION_EMAIL;
		}

		return $output;
	}

	/**
	 * Set headers used for fetching data.
	 *
	 * @param string $method HTTP method of the request.
	 * @param string $url Full url of the request, including the query if any.
	 *
	 * @return array<string, mixed>
	 */
	private function getHeaders(string $method, string $url): array
	{
		return [
			'Accept' => 'application/json',
			'Content-Type' => 'application/json',
			'Authorization' => $this->getAuthorizationHeader($method, $url),
		];
	}

	/**
	 * Build one-legged OAuth 1.0a (HMAC-SHA1) Authorization header value.
	 *
	 * @param string $method HTTP method of the request.
	 * @param string $url Full url of the request, including the query if any.
	 */
	private function getAuthorizationHeader(string $method, string $url): string
	{
		$oauth = [
			'oauth_consumer_key' => $this->getApiKey(),
			'oauth_nonce' => \bin2hex(\random_bytes(16)),
			'oauth_signature_method' => 'HMAC-SHA1',
			'oauth_timestamp' => (string) \time(),
			'oauth_version' => '1.0',
		];

		$query = [];
		$queryString = \wp_parse_url($url, \PHP_URL_QUERY);

		if (\is_string($queryString)) {
			\parse_str($queryString, $query);
		}

		$oauth['oauth_signature'] = $this->getOAuthSignature(
			$method,
			$url,
			\array_merge($query, $oauth),
			$this->getApiSecret()
		);

		\ksort($oauth);

		$parts = [];
		foreach ($oauth as $key => $value) {
			$parts[] = \rawurlencode($key) . '="' . \rawurlencode($value) . '"';
		}

		return 'OAuth ' . \implode(', ', $parts);
	}

	/**
	 * Build the OAuth 1.0a signature base string - RFC 5849 section 3.4.1.
	 *
	 * @param string $method HTTP method of the request.
	 * @param string $url Url of the request, query part is ignored (it must be in the params).
	 * @param array<string, string|array<string>> $params All request params: query, form-encoded body and oauth_* (without oauth_signature).
	 */
	private function getOAuthSignatureBaseString(string $method, string $url, array $params): string
	{
		$parts = \wp_parse_url($url);

		$scheme = \strtolower((string) ($parts['scheme'] ?? 'https'));
		$host = \strtolower((string) ($parts['host'] ?? ''));
		$port = $parts['port'] ?? null;
		$path = (string) ($parts['path'] ?? '/');

		$baseUrl = "{$scheme}://{$host}";

		if ($port && (($scheme !== 'https' || $port !== 443) && ($scheme !== 'http' || $port !== 80))) {
			$baseUrl .= ":{$port}";
		}

		$baseUrl .= $path;

		$pairs = [];

		foreach ($params as $key => $value) {
			foreach ((array) $value as $item) {
				$pairs[] = [\rawurlencode((string) $key), \rawurlencode((string) $item)];
			}
		}

		\usort(
			$pairs,
			static fn(array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]
		);

		$normalized = \implode(
			'&',
			\array_map(static fn(array $pair): string => "{$pair[0]}={$pair[1]}", $pairs)
		);

		return \rawurlencode(\strtoupper($method)) . '&' . \rawurlencode($baseUrl) . '&' . \rawurlencode($normalized);
	}

	/**
	 * Calculate OAuth 1.0a HMAC-SHA1 signature - RFC 5849 section 3.4.2.
	 *
	 * @param string $method HTTP method of the request.
	 * @param string $url Url of the request.
	 * @param array<string, string|array<string>> $params All request params including oauth_* (without oauth_signature).
	 * @param string $consumerSecret Consumer secret.
	 * @param string $tokenSecret Token secret, empty for one-legged OAuth.
	 */
	private function getOAuthSignature(string $method, string $url, array $params, string $consumerSecret, string $tokenSecret = ''): string
	{
		$key = \rawurlencode($consumerSecret) . '&' . \rawurlencode($tokenSecret);

		return \base64_encode(\hash_hmac('sha1', $this->getOAuthSignatureBaseString($method, $url, $params), $key, true)); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * API request to get all contact properties from Spotler Mail+.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function getSpotlerProperties(): array
	{
		$details = $this->getTestApi();

		$code = $details[Config::IARD_CODE];
		$body = $details[Config::IARD_BODY];

		if (!ApiHelpers::isSuccessResponse($code) || !\is_array($body)) {
			return [];
		}

		$output = [];

		// Anything the item building and param mapping rely on is checked here, once.
		foreach ($body as $property) {
			if (!\is_array($property) || !\is_string($property['name'] ?? null)) {
				continue;
			}

			if (($property['type'] ?? '') === 'set') {
				$entries = \is_array($property['entries'] ?? null) ? $property['entries'] : [];

				$property['entries'] = \array_values(\array_filter(
					$entries,
					static fn(mixed $entry): bool => \is_array($entry) && isset($entry['bit']) && \is_numeric($entry['bit'])
				));
			}

			$output[] = $property;
		}

		return $output;
	}

	/**
	 * Map form block field names to their visibility.
	 *
	 * @param array<int, array<string, mixed>> $blocks Form inner blocks.
	 *
	 * @return array<string, bool> Field name => true when the field is visible.
	 */
	private function getFormFieldsVisibility(array $blocks): array
	{
		$output = [];

		foreach ($blocks as $block) {
			$blockName = GeneralHelpers::getBlockNameDetails((string) ($block['blockName'] ?? ''))['nameAttr'];
			$attrs = $block['attrs'] ?? [];

			$name = $attrs[Helpers::kebabToCamelCase("{$blockName}-{$blockName}-Name")] ?? '';

			if (!$name) {
				continue;
			}

			$output[$name] = !($attrs[Helpers::kebabToCamelCase("{$blockName}-{$blockName}-FieldHidden")] ?? false);
		}

		return $output;
	}

	/**
	 * Prepare params for the contact properties.
	 *
	 * Request data is untrusted: only fields present in the form and known to Mail+ are sent, types come from
	 * the cached property list, and set bits must exist on the property, so a crafted request cannot grant
	 * permissions the editor did not expose.
	 *
	 * @param array<string, mixed> $params Params.
	 * @param array<string, array<string, mixed>> $properties Mail+ contact properties by name.
	 * @param array<string, bool> $formFields Form field names => visibility.
	 * @param string $permissionProperty Property of the selected item, set only from the item.
	 * @param string $formId Form ID, used for the field error labels.
	 * @param array<string, string> $fieldErrors Filled with field name => error message for values Mail+ cannot take as they are.
	 *
	 * @return array<string, mixed>
	 */
	private function prepareParams(array $params, array $properties, array $formFields, string $permissionProperty, string $formId, array &$fieldErrors): array
	{
		// Remove unnecessary params.
		$params = GeneralHelpers::removeUnnecessaryParamFields($params);

		$output = [];

		foreach ($params as $param) {
			$name = (string) ($param['name'] ?? '');
			$value = $param['value'] ?? '';

			if ($name === '' || $name === $permissionProperty || !isset($formFields[$name]) || $value === '' || $value === []) {
				continue;
			}

			if ($name !== 'email' && !isset($properties[$name])) {
				continue;
			}

			$type = $name === 'email' ? 'email' : (string) ($properties[$name]['type'] ?? '');

			if ($type === 'set') {
				// Hidden set fields would let a crafted request enable permissions the visitor never saw.
				if (!$formFields[$name]) {
					continue;
				}

				$allowedBits = \array_map(\intval(...), \array_column($properties[$name]['entries'] ?? [], 'bit'));
				$bits = [];

				foreach ((array) $value as $bit) {
					// Exact integers only: (int) would turn `1.5` or `1e0` into a valid bit.
					if ((\is_int($bit) || \is_string($bit)) && \filter_var($bit, \FILTER_VALIDATE_INT) !== false && \in_array((int) $bit, $allowedBits, true)) {
						$bits[(int) $bit] = [
							'bit' => (int) $bit,
							'enabled' => true,
						];
					}
				}

				if ($bits !== []) {
					$output[$name] = \array_values($bits);
				}

				continue;
			}

			// Select returns array with one item.
			if (\is_array($value)) {
				$value = $value[0] ?? '';
			}

			if (!\is_scalar($value) || $value === '') {
				continue;
			}

			if ($type === 'int') {
				$number = $this->getExactInteger($value);

				if ($number === null) {
					$fieldErrors[$name] = Labels::getLabel(Labels::LABEL_VALIDATION_NUMBER, $formId);
					continue;
				}

				$output[$name] = $number;
				continue;
			}

			$output[$name] = $type === 'money' ? (float) $value : $value;
		}

		return $output;
	}

	/**
	 * Return the integer a submitted value stands for, or null when it is not exactly one.
	 *
	 * A number field submits what was typed (`007`, `3.0`, `1e3`), and the form validator accepts any numeric string.
	 * The digits are shifted as text, because a float round trip would accept `1.0000000000000001` and change values above 2^53.
	 *
	 * @param mixed $value Submitted value.
	 */
	private function getExactInteger(mixed $value): ?int
	{
		if (\is_int($value)) {
			return $value;
		}

		if (\is_float($value)) {
			// (float) PHP_INT_MAX is 2^63, the first float outside the int range.
			return \is_finite($value) && \floor($value) === $value && $value >= \PHP_INT_MIN && $value < (float) \PHP_INT_MAX ? (int) $value : null;
		}

		if (!\is_string($value) || \preg_match('/^\s*([+-]?)(\d*)(?:\.(\d*))?(?:[eE]([+-]?)(\d+))?\s*$/', $value, $matches) !== 1) {
			return null;
		}

		$whole = $matches[2];
		$fraction = $matches[3] ?? '';

		if ($whole === '' && $fraction === '') {
			return null;
		}

		$digits = \ltrim($whole . $fraction, '0');

		if ($digits === '') {
			return 0;
		}

		$exponentDigits = \ltrim($matches[5] ?? '', '0');

		// Any exponent this long moves a nonzero digit out of the int range or into the fraction.
		if (\strlen($exponentDigits) > 4) {
			return null;
		}

		$exponent = (int) $exponentDigits * (($matches[4] ?? '') === '-' ? -1 : 1) - \strlen($fraction);

		if ($exponent > 0) {
			if (\strlen($digits) + $exponent > 19) {
				return null;
			}

			$digits .= \str_repeat('0', $exponent);
		} elseif ($exponent < 0) {
			$cut = -$exponent;

			if ($cut >= \strlen($digits) || \trim(\substr($digits, -$cut), '0') !== '') {
				return null;
			}

			$digits = \substr($digits, 0, -$cut);
		}

		$number = \filter_var($matches[1] . $digits, \FILTER_VALIDATE_INT);

		return $number === false ? null : $number;
	}

	/**
	 * Return consumer key from settings or global variable.
	 */
	private function getApiKey(): string
	{
		return SettingsHelpers::getOptionWithConstant(Variables::getApiKeySpotler(), SettingsSpotler::SETTINGS_SPOTLER_API_KEY_KEY);
	}

	/**
	 * Return consumer secret from settings or global variable.
	 */
	private function getApiSecret(): string
	{
		return SettingsHelpers::getOptionWithConstant(Variables::getApiSecretSpotler(), SettingsSpotler::SETTINGS_SPOTLER_API_SECRET_KEY);
	}
}
