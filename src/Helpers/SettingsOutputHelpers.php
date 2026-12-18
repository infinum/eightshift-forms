<?php

/**
 * Class that holds all Settings output helpers.
 *
 * @package EightshiftForms\Helpers
 */

declare(strict_types=1);

namespace EightshiftForms\Helpers;

use EightshiftForms\Config\Config;

/**
 * Class SettingsOutputHelpers
 */
final class SettingsOutputHelpers
{
	// --------------------------------------------------
	// Full component output helpers.
	// --------------------------------------------------
	/**
	 * No active feature settings output.
	 *
	 * @param string $type Settings/Integration type.
	 *
	 * @return array<string, string>
	 */
	public static function getIntro(string $type): array
	{
		$data = \apply_filters(Config::FILTER_SETTINGS_DATA, [])[$type]['labels'] ?? [];

		if (!$data) {
			return [];
		}

		return [
			'component' => 'intro',
			'introTitle' => $data['title'] ?? '',
			'introSubtitle' => $data['desc'] ?? '',
		];
	}

	/**
	 * No active feature settings output.
	 *
	 * @return array<int, array<string, list<array<string, list<array<string, string>>|string>>|string>>
	 */
	public static function getNoActiveFeature(): array
	{
		return [
			[
				'component' => 'layout',
				'layoutContent' => [
					[
						'component' => 'intro',
						'introTitle' => \__('Feature not active', 'eightshift-forms'),
						'introSubtitle' => \__('Oh no it looks like this feature is not active, please go to your dashboard and activate it.', 'eightshift-forms'),
						'introIcon' => 'tools',
						'introType' => 'highlighted',
						'introActions' => [
							[
								'component' => 'button',
								'buttonLabel' => \__('Go to dashboard', 'eightshift-forms'),
								'buttonVariant' => 'primaryOutline',
								'buttonUrl' => GeneralHelpers::getSettingsGlobalPageUrl(Config::SLUG_ADMIN_DASHBOARD),
							],
						],
					],
				],
			],

		];
	}

	/**
	 * No active feature settings output.
	 *
	 * @param string $type Settings/Integration type.
	 *
	 * @return array<int, array<string, list<array<string, list<array<string, string>>|string>>|string>>
	 */
	public static function getNoValidGlobalConfig(string $type): array
	{
		$title = \apply_filters(Config::FILTER_SETTINGS_DATA, [])[$type]['labels']['title'] ?? [];

		if (!$title) {
			return [];
		}

		return [
			[
				'component' => 'layout',
				'layoutContent' => [
					[
						'component' => 'intro',
						'introTitle' => \__('Some config required', 'eightshift-forms'),
						// translators: %s will be replaced with the integration name.
						'introSubtitle' => \sprintf(\__('Before using %s you need to configure it in global settings.', 'eightshift-forms'), $title),
						'introIcon' => 'tools',
						'introType' => 'highlighted',
						'introActions' => [
							[
								'component' => 'button',
								'buttonLabel' => \__('Go to global settings', 'eightshift-forms'),
								'buttonVariant' => 'primaryOutline',
								'buttonUrl' => GeneralHelpers::getSettingsGlobalPageUrl($type),
							],
						],
					],
				],
			]
		];
	}

	/**
	 * Settings output data mapped integration missing fields.
	 *
	 * @return array<string, mixed>
	 */
	public static function getDataMappedIntegrationMissingFields(): array
	{
		return [
			'component' => 'notice',
			'noticeContent' => \__('Your form is missing form fields, please edit your form before making integration connection!', 'eightshift-forms'),
		];
	}

	/**
	 * Settings output misc disclaimer.
	 *
	 * @param string $type Type of disclaimer.
	 *
	 * @return array<string, mixed>
	 */
	public static function getMiscDisclaimer(string $type = ''): array
	{
		return [
			'component' => 'layout',
			'layoutContent' => [
				[
					'component' => 'intro',
					'introTitle' => \__('Disclaimer', 'eightshift-forms'),
					// translators: %s will be replaced with the type of disclaimer.
					'introSubtitle' => \sprintf(\__("Eightshift Forms doesn't configure the %s or any other third-party tools. However, enabling this feature adds necessary configurations in the backend for everything to function correctly.", 'eightshift-forms'), \esc_html($type)),
					'introTitleType' => 'medium',
				],
			],
		];
	}

	/**
	 * Get settings input field with global variable.
	 *
	 * @param string $constantValue Constant value.
	 * @param string $optionName Option name.
	 * @param string $constantName Constant name.
	 * @param string $label Field label.
	 * @param string $help Field help.
	 *
	 * @return array<string, mixed>
	 */
	public static function getInputFieldWithGlobalVariable(
		string $constantValue,
		string $optionName,
		string $constantName,
		string $label,
		string $help = ''
	): array {
		$options = self::getOptionFieldWithConstant($constantValue, $optionName, $constantName);

		$internalHelp = $help === '' || $help === '0' ? '' : $help . '<br/><br/>';
		$optionsHelp = empty($options['help']) ? $help : "{$internalHelp}{$options['help']}";

		return [
			'component' => 'input',
			'inputName' => $options['name'],
			'inputFieldLabel' => $label,
			'inputType' => 'text',
			'inputIsRequired' => true,
			'inputFieldHelp' => $optionsHelp,
			'inputValue' => $options['value'],
			'inputIsDisabled' => $options['isDisabled'],
		];
	}

	/**
	 * Get settings password field with global variable.
	 *
	 * @param string $constantValue Constant value.
	 * @param string $optionName Option name.
	 * @param string $constantName Constant name.
	 * @param string $label Field label.
	 * @param string $help Field help.
	 *
	 * @return array<string, mixed>
	 */
	public static function getPasswordFieldWithGlobalVariable(
		string $constantValue,
		string $optionName,
		string $constantName,
		string $label,
		string $help = ''
	): array {
		$options = self::getOptionFieldWithConstant($constantValue, $optionName, $constantName);

		$general = [
			'component' => 'input',
			'inputName' => $options['name'],
			'inputFieldLabel' => $label,
			'inputIsRequired' => true,
			'inputFieldHelp' => "{$options['help']}{$help}",
			'inputIsDisabled' => $options['isDisabled'],
		];

		$isConstantValueUsed = $options['isConstantValueUsed'] ?? false;
		$value = $options['value'] ?? '';

		if ($isConstantValueUsed) {
			// Show only last 3 characters.
			$visibleCharacters = 3;

			// Remove the last 3 characters from the total length.
			$valueLength = \strlen($value) - $visibleCharacters;

			// By default use the number of visible characters.
			$newValue = \str_repeat('*', \strlen($value));

			// If the value is longer than the visible characters, show only the last 3 characters and add * before.
			if ($valueLength >= $visibleCharacters) {
				$newValue = \str_repeat('*', $valueLength) . \substr($value, -$visibleCharacters);
			}

			return \array_merge(
				$general,
				[
					'inputType' => 'text',
					'inputValue' => $newValue,
				]
			);
		}

		// Saved credentials are never sent back to the browser. An empty submit keeps the saved value.
		$hasSavedValue = $value !== '' && $value !== '0';

		// Stops password managers from filling the admin's login password, which a save would store as the API key.
		$passwordAttrs = ['autocomplete' => 'new-password'];

		if ($hasSavedValue) {
			$savedHint = \__('A value is saved. Leave blank to keep it, or enter a new value to replace it.', 'eightshift-forms');

			return \array_merge(
				$general,
				[
					'inputType' => 'password',
					'inputAttrs' => $passwordAttrs,
					'inputValue' => '',
					'inputIsRequired' => false,
					'inputPlaceholder' => $savedHint,
					'inputFieldHelp' => "{$options['help']}{$help}<br/><br/>{$savedHint}",
				]
			);
		}

		return \array_merge(
			$general,
			[
				'inputType' => 'password',
				'inputAttrs' => $passwordAttrs,
				'inputValue' => '',
			]
		);
	}

	/**
	 * Get option with constant.
	 *
	 * @param string $constantValue Constant value.
	 * @param string $optionName Option name.
	 * @param string $constantName Constant name.
	 *
	 * @return array<string, mixed>
	 */
	public static function getOptionFieldWithConstant(
		string $constantValue,
		string $optionName,
		string $constantName
	): array {
		$isDisabled = $constantValue !== '' && $constantValue !== '0';
		$value = '';
		$isConstantValueUsed = false;

		$option = SettingsHelpers::getOptionValue($optionName);

		if ($constantValue === '' || $constantValue === '0') {
			$value = $option;
		} else {
			$value = $constantValue;
			$isConstantValueUsed = true;
		}

		$helpOutput = '';

		if ($constantName !== '' && $constantName !== '0') {
			// translators: %s will be replaced with global variable name.
			$helpOutput .= \sprintf(\__('
				<details class="esf-is-filter-applied">
					<summary class="esf:focus-ring">Available global variables</summary>
					<ul>
						<li>%s</li>
					</ul>
					<br />
					This field value can also be set using a global variable via code.
				</details>', 'eightshift-forms'), $constantName);

			if ($isConstantValueUsed) {
				$helpOutput = '<span class="esf-is-filter-applied">' . \__('This field value is set with a global variable via code.', 'eightshift-forms') . '</span>';
			}
		}

		return [
			'name' => SettingsHelpers::getOptionName($optionName),
			'value' => $value,
			'isDisabled' => $isDisabled,
			'help' => $helpOutput,
			'constantValue' => $constantValue,
			'isConstantValueUsed' => $isConstantValueUsed,
		];
	}

	/**
	 * Setting output for Test api connection
	 *
	 * @param string $key Settings key.
	 *
	 * @return array<string, mixed>
	 */
	public static function getTestApiConnection(string $key): array
	{
		return [
			'component' => 'button',
			'buttonLabel' => \__('Test API connection', 'eightshift-forms'),
			'buttonVariant' => 'primaryOutline',
			'buttonAttrs' => [
				UtilsHelper::getStateAttribute('testApiType') => $key,
			],
			'additionalClass' => UtilsHelper::getStateSelectorAdmin('testApi'),
		];
	}

	/**
	 * Setting output for Test api connection
	 *
	 * @param string $url Oauth url.
	 * @param string $tokenKey Token key.
	 * @param string $allowKey Allow key.
	 *
	 * @return array<string, mixed>
	 */
	public static function getOauthConnection(string $url, string $tokenKey, string $allowKey): array
	{
		$token = SettingsHelpers::getOptionValue($tokenKey);
		$allowIsChecked = SettingsHelpers::isOptionCheckboxChecked($allowKey, $allowKey);

		$msg = isset($_GET['oauthMsg']) ? \sanitize_text_field(\wp_unslash($_GET['oauthMsg'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		return [
			'component' => 'layout',
			'layoutContent' => [
				[
					'component' => 'checkboxes',
					'checkboxesFieldLabel' => '',
					'checkboxesName' => SettingsHelpers::getOptionName($allowKey),
					'checkboxesContent' => [
						[
							'component' => 'checkbox',
							'checkboxLabel' => \__('Enable Oauth connection', 'eightshift-forms'),
							'checkboxHelp' => \__('Due to security reasons, the Oauth connection should be disabled unless you are actively using it to connect to the application.', 'eightshift-forms'),
							'checkboxIsChecked' => $allowIsChecked,
							'checkboxValue' => $allowKey,
							'checkboxSingleSubmit' => true,
							'checkboxAsToggle' => true,
						]
					]
				],
				$allowIsChecked ? [
					'component' => 'notice',
					'noticeContent' => \__('Make sure you turn off the Oauth connection when the connection is created or it will turn off automatically after 5 minutes if your Cron events are set correctly. ', 'eightshift-forms'),
				] : [],
				[
					'component' => 'card-inline',
					'cardInlineTitle' => \__('Connect with Oauth', 'eightshift-forms'),
					'cardInlineSubTitle' => $token !== '' && $token !== '0' ? \__('Oauth connected.', 'eightshift-forms') : \__('Oauth connection required!', 'eightshift-forms'),
					'cardInlineRightContent' => [
						[
							'component' => 'status-light',
							'statusLightType' => $token !== '' && $token !== '0' ? 'success' : 'error',
						],
						[
							'component' => 'button',
							'buttonLabel' => \__('Oauth Connect', 'eightshift-forms'),
							'buttonVariant' => $token !== '' && $token !== '0' ? 'primary' : 'primaryOutline',
							'buttonUrl' => $url,
							'buttonIsDisabled' => !$allowIsChecked,
						],

					],
				],
				$msg ? [
					'component' => 'intro',
					'introSubtitle' => $msg,
				] : [],
			],
		];
	}

	// --------------------------------------------------
	// Partials output helpers.
	// --------------------------------------------------
	/**
	 * Get response tags output copy.
	 *
	 * @param string $formFieldTags Response tags to output.
	 */
	public static function getPartialFieldTags(string $formFieldTags): string
	{
		if ($formFieldTags === '' || $formFieldTags === '0') {
			return '';
		}

		// translators: %s will be replaced with form field names.
		return \sprintf(\__('
			Use template tags to use submitted form data (e.g. <code>{field-name}</code>)
			<details class="esf-is-filter-applied">
				<summary class="esf:focus-ring">Available tags</summary>
				<ul>
					%s
				</ul>
				<br />
				Tag missing? Make sure its field has a <b>Name</b> set!
			</details>', 'eightshift-forms'), $formFieldTags);
	}

	/**
	 * Get response tags copy output.
	 *
	 * @param string $formResponseTags Response tags to output.
	 */
	public static function getPartialResponseTags(string $formResponseTags): string
	{
		if ($formResponseTags === '' || $formResponseTags === '0') {
			return '';
		}

		// translators: %s will be replaced with integration response tags.
		return \sprintf(\__('
			<details class="esf-is-filter-applied">
				<summary class="esf:focus-ring">Response tags</summary>
				<ul>
					%s
				</ul>
				<br />
				Use response tags to populate the content with the data that the integration sends back.
			</details>', 'eightshift-forms'), $formResponseTags);
	}

	/**
	 * Get all field names from the form.
	 *
	 * @param array<int, string> $fieldNames Form field IDs.
	 * @param string $wrapper Wrapper for the field name.
	 */
	public static function getPartialFormFieldNames(array $fieldNames, string $wrapper = '{}'): string
	{
		$output = [];

		// Populate output.
		foreach ($fieldNames as $item) {
			$output[] = match ($wrapper) {
				'$' => "<li><code>$" . $item . "</code></li>",
				'' => "<li><code>" . $item . "</code></li>",
				default => "<li><code>{" . $item . "}</code></li>",
			};
		}

		return \implode("\n", $output);
	}

	/**
	 * Get all field names from the form.
	 *
	 * @param string $formType Form type to check.
	 */
	public static function getPartialFormResponseTags(string $formType): string
	{
		$tags = \apply_filters(Config::FILTER_SETTINGS_DATA, [])[$formType]['emailTemplateTags'] ?? [];

		if ($tags) {
			return self::getPartialFormFieldNames(\array_keys($tags));
		}

		return '';
	}

	/**
	 * Settings output data deactivated integration.
	 *
	 * @param string $key Key to return.
	 */
	public static function getPartialDeactivatedIntegration(string $key): string
	{
		$output = [
			'checkboxLabel' => \__('Deactivate integration and send all the data to the fallback email.', 'eightshift-forms'),
			'checkboxHelp' => \__('If you choose to activate this option, the form integration will be disabled and all the data will be sent to the fallback email address set for the form.', 'eightshift-forms'),
			'introSubtitle' => \__('To ensure your form is not lost, it is important to activate the "Stop form syncing" option in the debug settings and avoid clicking on the form sync button.', 'eightshift-forms'),
		];

		return $output[$key] ?? '';
	}
}
