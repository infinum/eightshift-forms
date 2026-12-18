<?php

/**
 * Spotler Settings class.
 *
 * @package EightshiftForms\Integrations\Spotler
 */

declare(strict_types=1);

namespace EightshiftForms\Integrations\Spotler;

use EightshiftForms\Helpers\SettingsHelpers;
use EightshiftForms\Hooks\Variables;
use EightshiftForms\Settings\SettingGlobalInterface;
use EightshiftForms\Helpers\SettingsOutputHelpers;
use EightshiftForms\Integrations\AbstractSettingsIntegrations;
use EightshiftForms\Troubleshooting\SettingsFallbackDataInterface;
use EightshiftFormsVendor\EightshiftLibs\Services\ServiceInterface;

/**
 * SettingsSpotler class.
 */
class SettingsSpotler extends AbstractSettingsIntegrations implements SettingGlobalInterface, ServiceInterface
{
	/**
	 * Filter global settings key.
	 */
	public const FILTER_SETTINGS_GLOBAL_NAME = 'es_forms_settings_global_spotler';

	/**
	 * Filter settings global is Valid key.
	 */
	public const FILTER_SETTINGS_GLOBAL_IS_VALID_NAME = 'es_forms_settings_global_is_valid_spotler';

	/**
	 * Settings key.
	 */
	public const SETTINGS_TYPE_KEY = 'spotler';

	/**
	 * Spotler Use key.
	 */
	public const SETTINGS_SPOTLER_USE_KEY = 'spotler-use';

	/**
	 * API Consumer Key.
	 */
	public const SETTINGS_SPOTLER_API_KEY_KEY = 'spotler-api-key';

	/**
	 * API Consumer Secret.
	 */
	public const SETTINGS_SPOTLER_API_SECRET_KEY = 'spotler-api-secret';

	/**
	 * Skip integration.
	 */
	public const SETTINGS_SPOTLER_SKIP_INTEGRATION_KEY = 'spotler-skip-integration';

	/**
	 * Create a new instance.
	 *
	 * @param SettingsFallbackDataInterface $settingsFallback Inject Fallback which holds Fallback settings data.
	 */
	public function __construct(protected SettingsFallbackDataInterface $settingsFallback) {} // phpcs:ignore
	/**
	 * Register all the hooks
	 */
	public function register(): void
	{
		\add_filter(self::FILTER_SETTINGS_GLOBAL_NAME, $this->getSettingsGlobalData(...));
		\add_filter(self::FILTER_SETTINGS_GLOBAL_IS_VALID_NAME, $this->isSettingsGlobalValid(...));
	}

	/**
	 * Determine if settings global are valid.
	 */
	public function isSettingsGlobalValid(): bool
	{
		$isUsed = SettingsHelpers::isOptionCheckboxChecked(self::SETTINGS_SPOTLER_USE_KEY, self::SETTINGS_SPOTLER_USE_KEY);
		$apiKey = (bool) SettingsHelpers::getOptionWithConstant(Variables::getApiKeySpotler(), self::SETTINGS_SPOTLER_API_KEY_KEY);
		$apiSecret = (bool) SettingsHelpers::getOptionWithConstant(Variables::getApiSecretSpotler(), self::SETTINGS_SPOTLER_API_SECRET_KEY);
		return $isUsed && $apiKey && $apiSecret;
	}

	/**
	 * Get global settings array for building settings page.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getSettingsGlobalData(): array
	{
		// Bailout if feature is not active.
		if (!SettingsHelpers::isOptionCheckboxChecked(self::SETTINGS_SPOTLER_USE_KEY, self::SETTINGS_SPOTLER_USE_KEY)) {
			return SettingsOutputHelpers::getNoActiveFeature();
		}

		$deactivateIntegration = SettingsHelpers::isOptionCheckboxChecked(self::SETTINGS_SPOTLER_SKIP_INTEGRATION_KEY, self::SETTINGS_SPOTLER_SKIP_INTEGRATION_KEY);

		return [
			SettingsOutputHelpers::getIntro(self::SETTINGS_TYPE_KEY),
			[
				'component' => 'tabs',
				'tabsContent' => [
					[
						'component' => 'tab',
						'tabLabel' => \__('General', 'eightshift-forms'),
						'tabContent' => [
							[
								'component' => 'checkboxes',
								'checkboxesFieldLabel' => '',
								'checkboxesName' => SettingsHelpers::getOptionName(self::SETTINGS_SPOTLER_SKIP_INTEGRATION_KEY),
								'checkboxesContent' => [
									[
										'component' => 'checkbox',
										'checkboxLabel' => SettingsOutputHelpers::getPartialDeactivatedIntegration('checkboxLabel'),
										'checkboxHelp' => SettingsOutputHelpers::getPartialDeactivatedIntegration('checkboxHelp'),
										'checkboxIsChecked' => $deactivateIntegration,
										'checkboxValue' => self::SETTINGS_SPOTLER_SKIP_INTEGRATION_KEY,
										'checkboxSingleSubmit' => true,
										'checkboxAsToggle' => true,
									]
								]
							],
							...($deactivateIntegration ? [
								[
									'component' => 'notice',
									'noticeContent' => SettingsOutputHelpers::getPartialDeactivatedIntegration('introSubtitle'),
								],
							] : [
								[
									'component' => 'divider',
									'dividerSeparator' => true,
								],
								SettingsOutputHelpers::getPasswordFieldWithGlobalVariable(
									Variables::getApiKeySpotler(),
									self::SETTINGS_SPOTLER_API_KEY_KEY,
									'ES_API_KEY_SPOTLER',
									\__('Consumer key', 'eightshift-forms'),
								),
								SettingsOutputHelpers::getPasswordFieldWithGlobalVariable(
									Variables::getApiSecretSpotler(),
									self::SETTINGS_SPOTLER_API_SECRET_KEY,
									'ES_API_SECRET_SPOTLER',
									\__('Consumer secret', 'eightshift-forms'),
								),
								[
									'component' => 'divider',
									'dividerSeparator' => true,
								],
								SettingsOutputHelpers::getTestApiConnection(self::SETTINGS_TYPE_KEY),
							]),
						],
					],
					[
						'component' => 'tab',
						'tabLabel' => \__('Options', 'eightshift-forms'),
						'tabContent' => [
							...$this->getGlobalGeneralSettings(self::SETTINGS_TYPE_KEY),
						],
					],
					$this->settingsFallback->getOutputGlobalFallback(SettingsSpotler::SETTINGS_TYPE_KEY),
					[
						'component' => 'tab',
						'tabLabel' => \__('Help', 'eightshift-forms'),
						'tabContent' => [
							[
								'component' => 'steps',
								'stepsTitle' => \__('How to get the consumer key and secret?', 'eightshift-forms'),
								'stepsContent' => [
									\__('Log in to your Spotler Mail+ account.', 'eightshift-forms'),
									\__('Go to Settings, then Integrations, and open the REST API section.', 'eightshift-forms'),
									\__('Copy the consumer key and the consumer secret into the fields under the General tab or use the global constants.', 'eightshift-forms'),
								],
							],
						],
					],
				],
			],
		];
	}
}
