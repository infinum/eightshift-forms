<?php

/**
 * The Admin Enqueue specific functionality.
 *
 * @package EightshiftForms\Enqueue\Admin
 */

declare(strict_types=1);

namespace EightshiftForms\Enqueue\Admin;

use EightshiftForms\Enqueue\SharedEnqueue;
use EightshiftForms\Config\Config;
use EightshiftForms\Helpers\GeneralHelpers;
use EightshiftForms\Helpers\HooksHelpers;
use EightshiftFormsVendor\EightshiftLibs\Enqueue\Admin\AbstractEnqueueAdmin;
use EightshiftFormsVendor\EightshiftLibs\Helpers\Helpers;
use Override;

/**
 * Class EnqueueAdmin
 *
 * This class handles enqueue scripts and styles.
 */
class EnqueueAdmin extends AbstractEnqueueAdmin
{
	/**
	 * Use shared helper trait.
	 */
	use SharedEnqueue;

	/**
	 * Register all the hooks
	 */
	public function register(): void
	{
		if (!GeneralHelpers::isEightshiftFormsAdminPages()) {
			return;
		}

		\add_action('admin_enqueue_scripts', $this->enqueueAdminStyles(...), 9990);
		\add_action('admin_enqueue_scripts', $this->enqueueAdminScripts(...));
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

	/**
	 * Enqueue Forms admin styles and the optional font preferences.
	 */
	#[Override]
	public function enqueueAdminStyles(): void
	{
		parent::enqueueAdminStyles();
		$this->addUiFontPreferences($this->getAdminStyleHandle());
	}

	/**
	 * Get the admin UI stylesheet dependency.
	 *
	 * @return string[]
	 */
	#[Override]
	protected function getAdminStyleDependencies(): array
	{
		return [$this->getUiComponentsStyleHandle('admin')];
	}

	/**
	 * Enqueue scripts from AbstractEnqueueBlocks, extended to expose additional data. Only admin.
	 */
	#[Override]
	public function enqueueAdminScripts(): void
	{
		parent::enqueueAdminScripts();

		$output = \array_merge(
			$this->getEnqueueSharedInlineCommonItems(false),
			[
				'nonce' => \wp_create_nonce('wp_rest'),
				'confirmMsg' => \__('Are you sure you want to continue?', 'eightshift-forms'),
				'importErrorMsg' => \__('There is an error with your data, please try again.', 'eightshift-forms'),
				'isAdmin' => true,
				'redirectionTimeout' => 100,
				'labels' => [
					'selectOptionAria' => \esc_html__('Select option', 'eightshift-forms'),
					'fileRemoveContent' => \esc_html__('Remove file', 'eightshift-forms'),
					'fileRemoveAria' => \esc_html__('Remove file', 'eightshift-forms'),
				],
			],
		);

		$output = \wp_json_encode($output);
		\wp_add_inline_script($this->getAdminScriptHandle(), "const esFormsLocalization = {$output}", 'before');
	}

	/**
	 * Get admin script dependencies.
	 *
	 * @return array<int, string> List of all the script dependencies.
	 */
	#[Override]
	protected function getAdminScriptDependencies(): array
	{
		$scriptsDependency = HooksHelpers::getFilterName(['scripts', 'dependency', 'admin']);
		if (\has_filter($scriptsDependency)) {
			return \apply_filters($scriptsDependency, []);
		}

		return [];
	}
}
