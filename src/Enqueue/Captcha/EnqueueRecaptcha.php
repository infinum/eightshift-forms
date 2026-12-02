<?php

/**
 * The Theme/Frontend Enqueue specific functionality - Captcha.
 *
 * @package EightshiftForms\Enqueue\Captcha
 */

declare(strict_types=1);

namespace EightshiftForms\Enqueue\Captcha;

use EightshiftForms\Helpers\SettingsHelpers;
use EightshiftForms\Hooks\Variables;
use EightshiftForms\Captcha\SettingsRecaptcha;
use EightshiftForms\Config\Config;
use EightshiftForms\Form\Form;
use EightshiftForms\Helpers\HooksHelpers;
use EightshiftFormsVendor\EightshiftLibs\Enqueue\Theme\AbstractEnqueueTheme;
use EightshiftFormsVendor\EightshiftLibs\Helpers\Helpers;
use Override;

/**
 * Class EnqueueRecaptcha
 */
class EnqueueRecaptcha extends AbstractEnqueueTheme
{
	/**
	 * Captcha enqueue handle.
	 *
	 * @var string
	 */
	public const CAPTCHA_ENQUEUE_HANDLE = 'captcha';

	/**
	 * Register all the hooks
	 */
	public function register(): void
	{
		\add_action('wp_enqueue_scripts', $this->enqueueScriptsCaptcha(...));
		\add_filter(Form::FILTER_FORM_COMPONENT_ATTRIBUTES_MODIFICATIONS, $this->enqueueScriptsForForm(...));
	}

	/**
	 * Get frontend script dependencies.
	 *
	 * @return array<int, string> List of all the script dependencies.
	 */
	protected function getFrontendScriptDependencies(): array
	{
		if (!\apply_filters(SettingsRecaptcha::FILTER_SETTINGS_GLOBAL_IS_VALID_NAME, false)) {
			return [];
		}

		$scriptsDependency = HooksHelpers::getFilterName(['scripts', 'dependency', 'captcha']);
		if (\has_filter($scriptsDependency)) {
			return \apply_filters($scriptsDependency, []);
		}

		return [];
	}

	/**
	 * Method that returns frontend script for captcha if settings are correct.
	 */
	public function enqueueScriptsCaptcha(): void
	{
		// Check if Captcha data is set and valid.
		$isSettingsGlobalValid = \apply_filters(SettingsRecaptcha::FILTER_SETTINGS_GLOBAL_IS_VALID_NAME, false);

		// Bailout if settings are not ok.
		if (!$isSettingsGlobalValid) {
			return;
		}

		$dependencies = $this->getFrontendScriptDependencies();

		$handle = self::getScriptHandle();

		\wp_register_script(
			$handle,
			self::getScriptUrl(),
			$dependencies,
			$this->getAssetsVersion(),
			\is_wp_version_compatible('6.3') ? $this->scriptArgs() : $this->scriptInFooter()
		);
		// Custom dependencies still require WordPress to control script ordering.
		if (self::shouldLoadSiteWide() || $dependencies !== []) {
			\wp_enqueue_script($handle);
		}
	}

	/**
	 * Queue the registered script when a frontend form renders in the default mode.
	 *
	 * @param array<string, mixed> $attributes Form component attributes.
	 *
	 * @return array<string, mixed>
	 */
	public function enqueueScriptsForForm(array $attributes): array
	{
		if (
			!\is_admin() &&
			(!\defined('REST_REQUEST') || !\REST_REQUEST) &&
			!self::shouldLoadOnDemand() &&
			\apply_filters(SettingsRecaptcha::FILTER_SETTINGS_GLOBAL_IS_VALID_NAME, false)
		) {
			\wp_enqueue_script(self::getScriptHandle());
		}

		return $attributes;
	}

	/** Get the WordPress script handle used by consent and dependency integrations. */
	public static function getScriptHandle(): string
	{
		return Config::MAIN_PLUGIN_ENQUEUE_ASSETS_PREFIX . '-' . self::CAPTCHA_ENQUEUE_HANDLE;
	}

	/** Whether to use browser-side loading instead of a WordPress script tag. */
	public static function shouldLoadOnDemand(): bool
	{
		return !self::shouldLoadSiteWide() && SettingsHelpers::isOptionCheckboxChecked(SettingsRecaptcha::SETTINGS_CAPTCHA_LAZY_LOAD_KEY, SettingsRecaptcha::SETTINGS_CAPTCHA_LAZY_LOAD_KEY);
	}

	/** Whether reCAPTCHA should run on pages without forms. */
	public static function shouldLoadSiteWide(): bool
	{
		return SettingsHelpers::isOptionCheckboxChecked(SettingsRecaptcha::SETTINGS_CAPTCHA_LOAD_ON_INIT_KEY, SettingsRecaptcha::SETTINGS_CAPTCHA_LOAD_ON_INIT_KEY);
	}

	/** Get the configured reCAPTCHA API URL. */
	public static function getScriptUrl(): string
	{
		$siteKey = SettingsHelpers::getOptionWithConstant(Variables::getGoogleReCaptchaSiteKey(), SettingsRecaptcha::SETTINGS_CAPTCHA_SITE_KEY);

		$isEnterprise = SettingsHelpers::isOptionCheckboxChecked(SettingsRecaptcha::SETTINGS_CAPTCHA_ENTERPRISE_KEY, SettingsRecaptcha::SETTINGS_CAPTCHA_ENTERPRISE_KEY);

		$siteKey = \rawurlencode($siteKey);

		if ($isEnterprise) {
			return "https://www.google.com/recaptcha/enterprise.js?render={$siteKey}";
		}

		return "https://www.google.com/recaptcha/api.js?render={$siteKey}";
	}

	/**
	 * Load script 'defer' or 'async'.
	 *
	 * @link https://developer.wordpress.org/reference/functions/wp_enqueue_style/
	 *
	 * @return string Whether to enqueue the script normally, with defer or async.
	 * Default value: normal
	 */
	#[Override]
	protected function scriptStrategy(): string
	{
		return 'defer';
	}

	/**
	 * Method that returns assets name used to prefix asset handlers.
	 */
	public function getAssetsPrefix(): string
	{
		return Config::MAIN_PLUGIN_ENQUEUE_ASSETS_PREFIX;
	}

	/**
	 * Method that returns assets version for versioning asset handlers.
	 */
	public function getAssetsVersion(): string
	{
		return Helpers::getPluginVersion();
	}
}
