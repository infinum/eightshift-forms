<?php

/**
 * Spotler Mail+ API mock for the E2E Playground.
 *
 * Answers every request to the Mail+ REST API from the integration and records it, so tests can check what the
 * plugin sent. It verifies the OAuth 1.0a signature on its own, independent of the plugin's signer, and answers
 * 401 when it does not match.
 *
 * Endpoints for tests:
 * - GET  /wp-json/es-e2e/v1/spotler-mock         Recorded requests.
 * - POST /wp-json/es-e2e/v1/spotler-mock/reset   Clear the log and cache; optional `mode`: `default`, `properties-fail`
 *                                                or `permission-removed`.
 *
 * @package EightshiftForms\Tests
 */

declare(strict_types=1);

const ES_E2E_SPOTLER_MOCK_HOST = 'restapi.mailplus.nl';
const ES_E2E_SPOTLER_MOCK_LOG = 'es_e2e_spotler_mock_log';
const ES_E2E_SPOTLER_MOCK_MODE = 'es_e2e_spotler_mock_mode';
const ES_E2E_SPOTLER_MOCK_REJECTED_EMAIL = 'rejected@example.com';
const ES_E2E_SPOTLER_MOCK_MODES = ['properties-fail', 'permission-removed'];

/**
 * Contact properties returned by the mock account.
 *
 * As in Mail+, only `permissions` holds permissions; the other `set` properties are multiple choice fields.
 *
 * @param bool $withFormPermission False drops the permission the test form is saved with (`permissions---1`).
 *
 * @return array<int, array<string, mixed>>
 */
function esE2eSpotlerMockProperties(bool $withFormPermission = true): array
{
	return [
		['name' => 'email', 'type' => 'email', 'description' => 'Email'],
		['name' => 'firstName', 'type' => 'string', 'description' => 'First name'],
		['name' => 'age', 'type' => 'int', 'description' => 'Age'],
		[
			'name' => 'permissions',
			'type' => 'set',
			'description' => 'Permissions',
			'entries' => [
				...($withFormPermission ? [['bit' => 1, 'description' => 'Audience HR', 'rank' => 1]] : []),
				['bit' => 2, 'description' => 'Audience SI', 'rank' => 2],
			],
		],
		[
			'name' => 'interests',
			'type' => 'set',
			'description' => 'Interests',
			'entries' => [
				['bit' => 1, 'description' => 'Gold', 'rank' => 1],
				['bit' => 2, 'description' => 'Silver', 'rank' => 2],
			],
		],
		[
			'name' => 'otherLists',
			'type' => 'set',
			'description' => 'Other lists',
			'entries' => [
				['bit' => 1, 'description' => 'Partners', 'rank' => 1],
			],
		],
	];
}

/**
 * Check the OAuth 1.0a HMAC-SHA1 signature of a request (RFC 5849, sections 3.4.1 and 3.4.2).
 *
 * @param string $method HTTP method.
 * @param string $url Request URL.
 * @param string $header Authorization header value.
 */
function esE2eSpotlerMockIsSignatureValid(string $method, string $url, string $header): bool
{
	if (!\defined('ES_API_KEY_SPOTLER') || !\defined('ES_API_SECRET_SPOTLER') || \stripos($header, 'OAuth ') !== 0) {
		return false;
	}

	\preg_match_all('/([a-z_]+)="([^"]*)"/', \substr($header, 6), $matches, \PREG_SET_ORDER);

	$oauth = [];
	foreach ($matches as $match) {
		$oauth[\rawurldecode($match[1])] = \rawurldecode($match[2]);
	}

	$signature = $oauth['oauth_signature'] ?? '';
	unset($oauth['oauth_signature']);

	if ($signature === '' || ($oauth['oauth_consumer_key'] ?? '') !== \ES_API_KEY_SPOTLER || ($oauth['oauth_signature_method'] ?? '') !== 'HMAC-SHA1') {
		return false;
	}

	$parts = \wp_parse_url($url);
	if (!\is_array($parts)) {
		return false;
	}

	$query = [];
	\parse_str((string) ($parts['query'] ?? ''), $query);

	$pairs = [];
	foreach (\array_merge($query, $oauth) as $key => $value) {
		$pairs[] = \rawurlencode((string) $key) . '=' . \rawurlencode(\is_scalar($value) ? (string) $value : '');
	}
	\sort($pairs, \SORT_STRING);

	$baseUrl = \strtolower((string) ($parts['scheme'] ?? '')) . '://' . \strtolower((string) ($parts['host'] ?? '')) . ($parts['path'] ?? '/');
	$baseString = \strtoupper($method) . '&' . \rawurlencode($baseUrl) . '&' . \rawurlencode(\implode('&', $pairs));
	$key = \rawurlencode(\ES_API_SECRET_SPOTLER) . '&';

	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	return \hash_equals(\base64_encode(\hash_hmac('sha1', $baseString, $key, true)), $signature);
}

/**
 * Build a mocked HTTP response.
 *
 * @param int $code Status code.
 * @param mixed $body Body, JSON encoded when not null.
 *
 * @return array<string, mixed>
 */
function esE2eSpotlerMockResponse(int $code, mixed $body = null): array
{
	return [
		'headers' => ['content-type' => 'application/json'],
		'body' => $body === null ? '' : (string) \wp_json_encode($body),
		'response' => ['code' => $code, 'message' => \get_status_header_desc($code)],
		'cookies' => [],
		'filename' => null,
	];
}

\add_filter(
	'pre_http_request',
	static function (mixed $preempt, array $args, string $url): mixed {
		if (\wp_parse_url($url, \PHP_URL_HOST) !== ES_E2E_SPOTLER_MOCK_HOST) {
			return $preempt;
		}

		$method = \strtoupper((string) ($args['method'] ?? 'GET'));
		$path = (string) \wp_parse_url($url, \PHP_URL_PATH);
		$headers = \is_array($args['headers'] ?? null) ? $args['headers'] : [];
		$rawBody = \is_string($args['body'] ?? null) ? $args['body'] : null;
		$body = $rawBody === null ? null : \json_decode($rawBody, true);
		$signatureValid = esE2eSpotlerMockIsSignatureValid($method, $url, (string) ($headers['Authorization'] ?? ''));

		$log = \get_option(ES_E2E_SPOTLER_MOCK_LOG, []);
		$log = \is_array($log) ? $log : [];
		$log[] = [
			'method' => $method,
			'path' => $path,
			'body' => $body,
			// JSON.parse rounds integers above 2^53, so tests compare large values against the text sent.
			'rawBody' => $rawBody,
			'signatureValid' => $signatureValid,
		];
		\update_option(ES_E2E_SPOTLER_MOCK_LOG, $log, false);

		if (!$signatureValid) {
			return esE2eSpotlerMockResponse(401, ['errorType' => 'NOT_AUTHORIZED', 'message' => 'Invalid signature']);
		}

		if ($method === 'GET' && \str_ends_with($path, '/contact/properties/list')) {
			$mode = \get_option(ES_E2E_SPOTLER_MOCK_MODE);

			if ($mode === 'properties-fail') {
				return esE2eSpotlerMockResponse(500, ['errorType' => 'INTERNAL_ERROR', 'message' => 'Unavailable']);
			}

			return esE2eSpotlerMockResponse(200, esE2eSpotlerMockProperties($mode !== 'permission-removed'));
		}

		if ($method === 'POST' && \str_ends_with($path, '/subscription/subscribe')) {
			if (($body['properties']['email'] ?? '') === ES_E2E_SPOTLER_MOCK_REJECTED_EMAIL) {
				return esE2eSpotlerMockResponse(400, ['errorType' => 'INVALID_PARAMS', 'message' => 'Email is invalid']);
			}

			return esE2eSpotlerMockResponse(204);
		}

		return esE2eSpotlerMockResponse(404, ['errorType' => 'NOT_FOUND', 'message' => 'Unknown endpoint']);
	},
	10,
	3
);

\add_action(
	'rest_api_init',
	static function (): void {
		\register_rest_route(
			'es-e2e/v1',
			'/spotler-mock',
			[
				'methods' => 'GET',
				'permission_callback' => '__return_true',
				'callback' => static fn(): array => (array) \get_option(ES_E2E_SPOTLER_MOCK_LOG, []),
			]
		);

		\register_rest_route(
			'es-e2e/v1',
			'/spotler-mock/reset',
			[
				'methods' => 'POST',
				'permission_callback' => '__return_true',
				'callback' => static function (WP_REST_Request $request): array {
					$mode = $request->get_param('mode');
					$mode = \in_array($mode, ES_E2E_SPOTLER_MOCK_MODES, true) ? $mode : 'default';

					\update_option(ES_E2E_SPOTLER_MOCK_LOG, [], false);
					\update_option(ES_E2E_SPOTLER_MOCK_MODE, $mode, false);
					\delete_transient(\EightshiftForms\Integrations\Spotler\SpotlerClient::CACHE_SPOTLER_ITEMS_TRANSIENT_NAME);

					return ['mode' => $mode];
				},
			]
		);
	}
);
