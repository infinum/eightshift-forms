<?php

/**
 * The enqueue helper specific functionality.
 *
 * @package EightshiftForms\Enqueue
 */

declare(strict_types=1);

namespace EightshiftForms\Enqueue;

use EightshiftForms\Rest\Routes\Editor\FormFieldsRoute;
use EightshiftForms\Rest\Routes\Editor\IntegrationEditorCreateRoute;
use EightshiftForms\Rest\Routes\Editor\IntegrationEditorSyncRoute;
use EightshiftForms\Rest\Routes\Settings\BulkRoute;
use EightshiftForms\Rest\Routes\Settings\CacheDeleteRoute;
use EightshiftForms\Rest\Routes\Settings\IncrementRoute;
use EightshiftForms\Rest\Routes\Settings\DebugEncryptRoute;
use EightshiftForms\Rest\Routes\Settings\ExportRoute;
use EightshiftForms\Rest\Routes\Settings\MigrationRoute;
use EightshiftForms\Rest\Routes\Settings\SettingsSubmitRoute;
use EightshiftForms\Rest\Routes\Settings\TransferRoute;
use EightshiftForms\Config\Config;
use EightshiftForms\Helpers\HooksHelpers;
use EightshiftForms\Rest\Routes\General\GeolocationCountriesRoute;
use EightshiftForms\Rest\Routes\General\CaptchaValidateRoute;
use EightshiftForms\Rest\Routes\General\FilesUploadRoute;
use EightshiftForms\Rest\Routes\General\GeolocationDetectionRoute;
use EightshiftForms\Rest\Routes\General\ValidateStepRoute;
use EightshiftForms\Rest\Routes\Settings\CronRunRoute;
use EightshiftFormsVendor\EightshiftLibs\Helpers\Helpers;
use Override;

/**
 * Trait SharedEnqueue
 */
trait SharedEnqueue
{
	/**
	 * Resolve manifest entries against the same plugin URL Libs uses for metadata.
	 *
	 * @param string $key Asset manifest key.
	 */
	#[Override]
	public function setAssetsItem(string $key): string
	{
		$key = match ($key) {
			'applicationBlocksFrontend.js' => 'applicationBlocksFrontend.loader.js',
			'applicationAdmin.js' => 'applicationAdmin.loader.js',
			default => $key,
		};
		$url = parent::setAssetsItem($key);
		$prefix = '/wp-content/plugins/eightshift-forms/public/';
		if (!\str_starts_with($url, $prefix)) {
			return $url;
		}

		return \plugins_url('public/' . \substr($url, \strlen($prefix)), Helpers::getProjectPaths() . '/index.php');
	}

	/**
	 * Load optional UI fonts on Forms admin and editor surfaces only.
	 */
	#[Override]
	protected function enqueueSharedFonts(): void
	{
		if (!\is_admin() || !\apply_filters('es_forms_styles_load_ui_fonts', true)) {
			return;
		}

		parent::enqueueSharedFonts();
	}

	/**
	 * Set the preferred families without bundling or downloading another stylesheet.
	 *
	 * @param string $handle Forms stylesheet handle for this surface.
	 * @param bool $scoped Limit preferences to Forms controls.
	 */
	protected function addUiFontPreferences(string $handle, bool $scoped = false): void
	{
		if (!\apply_filters('es_forms_styles_load_ui_fonts', true) || !\wp_style_is($handle, 'enqueued')) {
			return;
		}

		$preferences = ($scoped ? '.esf-ui-scope,[data-type^="eightshift-forms/"]' : ':root') . '{--es-uic-sans-family:"Allo";--es-uic-mono-family:"DM Mono"}';
		if (!\in_array($preferences, \wp_styles()->get_data($handle, 'after') ?: [], true)) {
			\wp_add_inline_style($handle, $preferences);
		}
	}

	/**
	 * Use a compatible UI stylesheet already enqueued for this document, or register the Forms fallback.
	 *
	 * @param string $surface Editor or admin.
	 */
	protected function getUiComponentsStyleHandle(string $surface): string
	{
		$filter = "es_forms_styles_{$surface}_ui_components_handle";
		$provider = \apply_filters($filter, '');
		if (\is_string($provider) && $provider !== '' && \wp_style_is($provider, 'enqueued')) {
			return $provider;
		}

		$handle = "{$this->getAssetsPrefix()}-ui-components-{$surface}";
		\wp_register_style($handle, $this->setAssetsItem("ui-components-{$surface}.css"), [], $this->getAssetsVersion());

		return $handle;
	}

	/**
	 * Get enqueue shared inline variables.
	 *
	 * @param boolean $isPublic If enqueue is public or not.
	 *
	 * @return array<mixed>
	 */
	public function getEnqueueSharedInlineCommonItems(bool $isPublic = true): array
	{
		$restPrefixProject = Config::ROUTE_NAMESPACE . '/' . Config::ROUTE_VERSION;

		$outputPublicFilter = [];
		$outputPrivateFilter = [];

		$outputPublic = [
			// Common.
			'prefix' => \get_rest_url(\get_current_blog_id()) . $restPrefixProject,
			'prefixProject' => $restPrefixProject,
			'prefixSubmit' => Config::ROUTE_PREFIX_FORM_SUBMIT,
			'prefixTestApi' => Config::ROUTE_PREFIX_TEST_API,
			'files' => FilesUploadRoute::ROUTE_SLUG,

			// Public.
			'captcha' => CaptchaValidateRoute::ROUTE_SLUG,
			'geolocation' => GeolocationDetectionRoute::ROUTE_SLUG,
			'validationStep' => ValidateStepRoute::ROUTE_SLUG,
		];

		// Public routes filter.
		$filterName = HooksHelpers::getFilterName(['scripts', 'routes', 'public']);
		if (\has_filter($filterName)) {
			$outputPublicFilter = \apply_filters($filterName, []);
		}

		$outputPrivate = [];

		if (!$isPublic) {
			$outputPrivate = [
				// Admin.
				'settings' => SettingsSubmitRoute::ROUTE_SLUG,
				'increment' => IncrementRoute::ROUTE_SLUG,
				'cacheClear' => CacheDeleteRoute::ROUTE_SLUG,
				'cronRun' => CronRunRoute::ROUTE_SLUG,
				'migration' => MigrationRoute::ROUTE_SLUG,
				'transfer' => TransferRoute::ROUTE_SLUG,
				'bulk' => BulkRoute::ROUTE_SLUG,
				'export' => ExportRoute::ROUTE_SLUG,
				'debugEncrypt' => DebugEncryptRoute::ROUTE_SLUG,

				// Editor.
				'prefixIntegrationItemsInner' => Config::ROUTE_PREFIX_INTEGRATION_ITEMS_INNER,
				'prefixIntegrationItems' => Config::ROUTE_PREFIX_INTEGRATION_ITEMS,
				'prefixIntegrationEditor' => Config::ROUTE_PREFIX_INTEGRATION_EDITOR,
				'integrationsEditorSync' => IntegrationEditorSyncRoute::ROUTE_SLUG,
				'integrationsEditorCreate' => IntegrationEditorCreateRoute::ROUTE_SLUG,
				'formFields' => FormFieldsRoute::ROUTE_SLUG,
				'countriesGeolocation' => GeolocationCountriesRoute::ROUTE_SLUG,
			];

			// Private routes filter.
			$filterName = HooksHelpers::getFilterName(['scripts', 'routes', 'private']);
			if (\has_filter($filterName)) {
				$outputPrivateFilter = \apply_filters($filterName, []);
			}
		}

		return [
			'assetsBaseUrl' => \trailingslashit(\plugins_url('public', Helpers::getProjectPaths() . '/index.php')),
			'restRoutes' => \array_merge(
				$outputPublic,
				$outputPrivate,
				$outputPublicFilter,
				$outputPrivateFilter
			),
		];
	}
}
