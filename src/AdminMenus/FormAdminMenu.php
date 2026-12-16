<?php

/**
 * * Admin menu functionality.
 *
 * @package EightshiftForms\AdminMenus
 */

declare(strict_types=1);

namespace EightshiftForms\AdminMenus;

use EightshiftForms\ActivityLog\ActivityLogHelper;
use EightshiftForms\CustomPostType\Result;
use EightshiftForms\CustomPostType\Forms;
use EightshiftForms\Entries\EntriesHelper;
use EightshiftForms\Entries\SettingsEntries;
use EightshiftFormsVendor\EightshiftLibs\Helpers\Helpers;
use EightshiftForms\Misc\SettingsWpml;
use EightshiftForms\Listing\FormListingInterface;
use EightshiftForms\Config\Config;
use EightshiftForms\Helpers\DeveloperHelpers;
use EightshiftForms\Helpers\GeneralHelpers;
use EightshiftForms\Helpers\UtilsHelper;
use EightshiftForms\Theme\AbstractTheme;
use EightshiftFormsVendor\EightshiftLibs\AdminMenus\AbstractAdminMenu;
use Override;
use WP_Icon_Collections_Registry;
use WP_Icons_Registry;

/**
 * FormAdminMenu class.
 */
class FormAdminMenu extends AbstractAdminMenu
{
	/**
	 * Create a new instance.
	 *
	 * @param FormListingInterface $formsListing Inject form listing data.
	 */
	public function __construct(protected FormListingInterface $formsListing) {} // phpcs:ignore

	/**
	 * Capability for this admin sub menu
	 *
	 * @var string
	 */
	public const ADMIN_MENU_CAPABILITY = Config::CAP_LISTING;

	/**
	 * Menu slug for this admin sub menu
	 *
	 * @var string
	 */
	public const ADMIN_MENU_SLUG = Config::SLUG_ADMIN;

	/**
	 * Menu position for this admin menu.
	 *
	 * @var int
	 */
	public const ADMIN_MENU_POSITION = 4;

	/**
	 * Menu position filter not configured key.
	 *
	 * @var string
	 */
	public const ADMIN_MENU_FILTER_NOT_CONFIGURED = 'not-configured';

	/**
	 * Get the title to use for the admin page.
	 *
	 * @return string The text to be displayed in the title tags of the page when the menu is selected.
	 */
	protected function getTitle(): string
	{
		return \esc_html__('Eightshift Forms', 'eightshift-forms');
	}

	/**
	 * Get the menu title to use for the admin menu.
	 *
	 * @return string The text to be used for the menu.
	 */
	protected function getMenuTitle(): string
	{
		return \esc_html__('Eightshift Forms', 'eightshift-forms');
	}

	/**
	 * Get the capability required for this menu to be displayed.
	 *
	 * @return string The capability required for this menu to be displayed to the user.
	 */
	protected function getCapability(): string
	{
		return self::ADMIN_MENU_CAPABILITY;
	}

	/**
	 * Get the menu slug.
	 *
	 * @return string The slug name to refer to this menu by.
	 *                Should be unique for this menu page and only include lowercase alphanumeric,
	 *                dashes, and underscores characters to be compatible with sanitize_key().
	 */
	protected function getMenuSlug(): string
	{
		return self::ADMIN_MENU_SLUG;
	}

	/**
	 * Use a registered inline SVG on WordPress 7.2+, otherwise use the SVG painter.
	 */
	#[Override]
	protected function getIcon(): string
	{
		// WordPress 7.1 has the registry but cannot render registered menu icons.
		if (\version_compare(\get_bloginfo('version'), '7.2', '>=') && \function_exists('wp_register_icon') && \function_exists('wp_register_icon_collection')) {
			$name = 'eightshift-forms/menu';
			$label = $this->getTitle();
			if (!WP_Icon_Collections_Registry::get_instance()->is_registered('eightshift-forms')) {
				\wp_register_icon_collection('eightshift-forms', ['label' => $label]);
			}

			if (
				WP_Icons_Registry::get_instance()->is_registered($name) || \wp_register_icon($name, [
				'label' => $label,
				'content' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="-1.75 -1.75 17.5 17.5">' .
					'<path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" ' .
					'd="M8 .5H1.5a1 1 0 0 0-1 1v11a1 1 0 0 0 1 1h9a1 1 0 0 0 1-1V8m-11 2.5h11M3.5 3h2m-2 2.5h1' .
					'M8.994 7.506l-3 .54l.5-3.04l4.23-4.21a1 1 0 0 1 1.42 0l1.06 1.06a1 1 0 0 1 0 1.42z"/></svg>',
				])
			) {
				return $name;
			}
		}

		return 'data:image/svg+xml;base64,' . \base64_encode(UtilsHelper::getUtilsIcons('menuIcon')); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Get the position of the menu.
	 *
	 * @return int Number that indicates the position of the menu.
	 * 5   - below Posts
	 * 10  - below Media
	 * 15  - below Links
	 * 20  - below Pages
	 * 25  - below comments
	 * 60  - below first separator
	 * 65  - below Plugins
	 * 70  - below Users
	 * 75  - below Tools
	 * 80  - below Settings
	 * 100 - below second separator
	 */
	#[Override]
	protected function getPosition(): int
	{
		return self::ADMIN_MENU_POSITION;
	}

	/**
	 * Get the view component that will render correct view.
	 *
	 * @param array<string, mixed> $attributes Array of attributes passed to the view.
	 *
	 * @return string View uri.
	 */
	protected function getViewComponent(array $attributes): string
	{
		return Helpers::render('admin-listing', $attributes);
	}

	/**
	 * Process the admin menu attributes.
	 *
	 * Here you can get any kind of metadata, query the database, etc..
	 * This data will be passed to the component view to be rendered out in the
	 * processAdminMenu parent method.
	 *
	 * @param array<string, mixed>|string $attr Raw admin menu attributes passed into the
	 *                           admin menu function.
	 *
	 * @return array<string, mixed> Processed admin menu attributes.
	 */
	protected function processAttributes($attr): array
	{
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$type = isset($_GET['type']) ? \sanitize_text_field(\wp_unslash($_GET['type'])) : '';
		$formId = isset($_GET['formId']) ? \sanitize_text_field(\wp_unslash($_GET['formId'])) : '';
		$parent = isset($_GET['parent']) ? \sanitize_text_field(\wp_unslash($_GET['parent'])) : '';
		$search = isset($_GET['search']) ? \sanitize_text_field(\wp_unslash($_GET['search'])) : '';
		$perPage = isset($_GET['per-page']) ? (int) $_GET['per-page'] : Config::PER_PAGE_DEFAULT;
		$page = isset($_GET['paged']) ? (int) $_GET['paged'] : 1;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$output = [];

		switch ($type) {
			case Config::SLUG_ADMIN_LISTING_LOCATIONS:
				$data = GeneralHelpers::getBlockLocations($formId, '');
				$items = $data;
				$count = \count($data);
				$formTitle = \get_the_title((int) $formId);

				$output = [
					// Translators: %s is the form title.
					'adminListingPageTitle' => $this->getMultiLangTitle(\sprintf(\__('Locations where your "%s" form is used', 'eightshift-forms'), $formTitle)),
				];
				break;
			case Config::SLUG_ADMIN_LISTING_ENTRIES:
				$adminListingEntriesCustomSearch = $this->getCustomSearchQueryForItems(['s' => $search]);

				if (isset($adminListingEntriesCustomSearch['p'])) {
					$data = [
						'items' => [
							EntriesHelper::getEntry((string) $adminListingEntriesCustomSearch['p'])
						],
						'count' => 1
					];
				} elseif ($formId) {
					$data = EntriesHelper::getEntries($formId, $page, $perPage, $search);
				} else {
					$data = EntriesHelper::getEntriesAll($page, $perPage, $search);
				}

				$items = $data['items'] ?? [];
				$count = $data['count'] ?? 0;

				$output = [
					'adminListingPageTitle' => $formId ?
						// Translators: %s is the form title.
						$this->getMultiLangTitle(\sprintf(\__('Entries for %s form', 'eightshift-forms'), \get_the_title((int) $formId))) :
						$this->getMultiLangTitle(\__('All entries', 'eightshift-forms')),
				];
				break;
			case Config::SLUG_ADMIN_LISTING_ACTIVITY_LOGS:
				$adminListingActivityLogsCustomSearch = $this->getCustomSearchQueryForItems(['s' => $search]);

				if (isset($adminListingActivityLogsCustomSearch['p'])) {
					$data = [
						'items' => [ActivityLogHelper::getActivityLog((string) $adminListingActivityLogsCustomSearch['p'])],
						'count' => 1
					];
				} elseif ($formId) {
					$data = ActivityLogHelper::getActivityLogs($formId, $page, $perPage, $search);
				} else {
					$data = ActivityLogHelper::getActivityLogsAll($page, $perPage, $search);
				}

				$items = $data['items'] ?? [];
				$count = $data['count'] ?? 0;

				$output = [
					'adminListingPageTitle' => $formId ?
						// Translators: %s is the form title.
						$this->getMultiLangTitle(\sprintf(\__('Activity logs for %s form', 'eightshift-forms'), \get_the_title((int) $formId))) :
						$this->getMultiLangTitle(\__('All activity logs', 'eightshift-forms')),
				];
				break;
			case Config::SLUG_ADMIN_LISTING_TRASH:
				$data = $this->formsListing->getFormsList($this->getCustomSearchQueryForItems([
					'post_type' => $parent === Config::SLUG_ADMIN_LISTING_RESULTS ? Result::POST_TYPE_SLUG : Forms::POST_TYPE_SLUG,
					'post_status' => 'trash',
					'posts_per_page' => 500, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page
					'paged' => $page,
					's' => $search,
				]));

				$items = $data['items'] ?? [];
				$count = $data['count'] ?? 0;

				if ($parent === Config::SLUG_ADMIN_LISTING_RESULTS) {
					$output = [
						// Translators: %s is the form title.
						'adminListingPageTitle' => $this->getMultiLangTitle(\__('Deleted result outputs', 'eightshift-forms')),
					];
				} else {
					$output = [
						'adminListingPageTitle' => $this->getMultiLangTitle(\__('Deleted forms', 'eightshift-forms')),
					];
				}
				break;
			case Config::SLUG_ADMIN_LISTING_RESULTS:
				$data = $this->formsListing->getFormsList($this->getCustomSearchQueryForItems([
					'post_type' => Result::POST_TYPE_SLUG,
					'posts_per_page' => $perPage,
					'paged' => $page,
					's' => $search,
				]));

				$items = $data['items'] ?? [];
				$count = $data['count'] ?? 0;

				$output = [
					'adminListingPageTitle' => $this->getMultiLangTitle(\__('Result outputs', 'eightshift-forms')),
				];
				break;
			default:
				$data = $this->formsListing->getFormsList($this->getCustomSearchQueryForItems([
					'post_type' => Forms::POST_TYPE_SLUG,
					'posts_per_page' => $perPage,
					'paged' => $page,
					's' => $search,
				]));

				$items = $data['items'] ?? [];
				$count = $data['count'] ?? 0;

				$output = [
					'adminListingPageTitle' => $this->getMultiLangTitle(\__('All Forms', 'eightshift-forms')),
				];
				break;
		}

		return \array_merge(
			$output,
			[
				'adminListingShowNoItems' => $count === 0,
				'adminListingItems' => $this->getListingItems($items, $type, $parent),
				'adminListingTopItems' => $this->getTopBarItems($type, $formId, $parent, $search, $perPage),
				'adminListingNoItems' => $this->getNoItemsMessage($type, $parent),
				'adminListingData' => $data,
			]
		);
	}

	/**
	 * Get multilinguals title depending on the settings flag.
	 *
	 * @param string $title Title to be translated.
	 */
	private function getMultiLangTitle(string $title): string
	{
		$useWpml = \apply_filters(SettingsWpml::FILTER_SETTINGS_GLOBAL_IS_VALID_NAME, false);
		if ($useWpml) {
			$lang = \apply_filters('wpml_current_language', '');
			if ($lang) {
				$title = $title . ' - ' . \strtoupper((string) $lang);
			}
		}

		return $title;
	}

	/**
	 * Get custom search query for items.
	 *
	 * @param array<string, mixed> $query Query array.
	 *
	 * @return array<string, mixed>
	 */
	private function getCustomSearchQueryForItems(array $query): array
	{
		$search = $query['s'] ?? '';

		if (!$search) {
			return $query;
		}

		if (\str_starts_with((string) $search, 'STATUS:')) {
			$status = \substr((string) $search, \strlen('STATUS:'));
			if ($status && \array_key_exists($status, \get_post_stati())) {
				$query['post_status'] = $status;
				unset($query['s']);
			}
		}

		if (\str_starts_with((string) $search, 'ID:')) {
			$id = (int) \substr((string) $search, \strlen('ID:'));
			if ($id > 0) {
				$query['p'] = $id;
				unset($query['s']);
			}
		}

		return $query;
	}

	/**
	 * Get no items message output.
	 *
	 * @param string $type Type of the listing.
	 * @param string $parent Post type of the listing.
	 *
	 * @return array<int, string>
	 */
	private function getNoItemsMessage(string $type, string $parent): array
	{
		switch ($type) {
			case Config::SLUG_ADMIN_LISTING_LOCATIONS:
				$output = [
					Helpers::render('intro', [
						'introTitle' => \__('Location list is empty', 'eightshift-forms'),
						'introSubtitle' => \__('Your form is not assigned to any location.', 'eightshift-forms'),
						'introIcon' => 'emptyStateLocations',
						'introType' => 'highlighted',
						'introActions' => Helpers::render('button', [
							'buttonLabel' => \__('Go to forms', 'eightshift-forms'),
							'buttonVariant' => 'primaryOutline',
							'buttonUrl' => GeneralHelpers::getListingPageUrl(),
						]),
					]),
				];
				break;
			case Config::SLUG_ADMIN_LISTING_TRASH:
				if ($parent === Config::SLUG_ADMIN_LISTING_RESULTS) {
					$output = [
						Helpers::render('intro', [
							'introTitle' => \__('Trash list is empty', 'eightshift-forms'),
							'introSubtitle' => \__('Your don\'t have any result outputs in trash.', 'eightshift-forms'),
							'introIcon' => 'emptyStateTrash',
							'introType' => 'highlighted',
							'introActions' => Helpers::render('button', [
								'buttonLabel' => \__('Go to result outputs', 'eightshift-forms'),
								'buttonVariant' => 'primaryOutline',
								'buttonUrl' => GeneralHelpers::getListingPageUrl(Config::SLUG_ADMIN_LISTING_RESULTS, '', \esc_url($parent)),
							]),
						]),
					];
				} else {
					$output = [
						Helpers::render('intro', [
							'introTitle' => \__('Trash list is empty', 'eightshift-forms'),
							'introSubtitle' => \__('Your don\'t have any form in trash.', 'eightshift-forms'),
							'introIcon' => 'emptyStateTrash',
							'introType' => 'highlighted',
							'introActions' => Helpers::render('button', [
								'buttonLabel' => \__('Go to forms', 'eightshift-forms'),
								'buttonVariant' => 'primaryOutline',
								'buttonUrl' => GeneralHelpers::getListingPageUrl(),
							]),
						]),
					];
				}
				break;
			case Config::SLUG_ADMIN_LISTING_RESULTS:
				$output = [
					Helpers::render('intro', [
						'introTitle' => \__('Result output list is empty', 'eightshift-forms'),
						'introSubtitle' => \__('Your don\'t have any result outputs.', 'eightshift-forms'),
						'introIcon' => 'emptyStateResults',
						'introType' => 'highlighted',
						'introActions' => Helpers::render('button', [
							'buttonLabel' => \__('Go to forms', 'eightshift-forms'),
							'buttonVariant' => 'primaryOutline',
							'buttonUrl' => GeneralHelpers::getListingPageUrl(),
						]),
					]),
				];
				break;
			case Config::SLUG_ADMIN_LISTING_ENTRIES:
				$output = [
					Helpers::render('intro', [
						'introTitle' => \__('Entry list is empty', 'eightshift-forms'),
						'introSubtitle' => \__('You don\'t have any form entries on this form.', 'eightshift-forms'),
						'introIcon' => 'emptyStateEntries',
						'introType' => 'highlighted',
						'introActions' => Helpers::render('button', [
							'buttonLabel' => \__('Go to forms', 'eightshift-forms'),
							'buttonVariant' => 'primaryOutline',
							'buttonUrl' => GeneralHelpers::getListingPageUrl(),
						]),
					]),
				];
				break;
			case Config::SLUG_ADMIN_LISTING_ACTIVITY_LOGS:
				$output = [
					Helpers::render('intro', [
						'introTitle' => \__('Activity log list is empty', 'eightshift-forms'),
						'introSubtitle' => \__('You don\'t have any activity logs on this form.', 'eightshift-forms'),
						'introIcon' => 'emptyStateEntries',
						'introType' => 'highlighted',
						'introActions' => Helpers::render('button', [
							'buttonLabel' => \__('Go to forms', 'eightshift-forms'),
							'buttonVariant' => 'primaryOutline',
							'buttonUrl' => GeneralHelpers::getListingPageUrl(),
						]),
					]),
				];
				break;
			default:
				$output = [
					Helpers::render('intro', [
						'introTitle' => \__('You have no forms', 'eightshift-forms'),
						'introSubtitle' => \__('You don\'t have any forms to show.', 'eightshift-forms'),
						'introIcon' => 'emptyStateFormList',
						'introType' => 'highlighted',
						'introActions' => Helpers::render('button', [
							'buttonLabel' => \__('Add your first form', 'eightshift-forms'),
							'buttonVariant' => 'primaryOutline',
							'buttonUrl' => GeneralHelpers::getNewFormPageUrl(Forms::POST_TYPE_SLUG),
						]),
					]),
				];
				break;
		}

		return $output;
	}

	/**
	 * Get top bar items.
	 *
	 * @param string $type Type of the listing.
	 * @param string $formId Form ID.
	 * @param string $parent Parent type of the listing.
	 * @param string $search Search query.
	 * @param int $perPage Number of items per page.
	 * @return array<string, mixed>
	 */
	private function getTopBarItems(string $type, string $formId, string $parent, string $search, int $perPage): array
	{
		$bulkSelector = UtilsHelper::getStateSelectorAdmin('listingBulk');
		$exportSelector = UtilsHelper::getStateSelectorAdmin('listingExport');

		$left = [];
		$right = [];

		switch ($type) {
			case Config::SLUG_ADMIN_LISTING_LOCATIONS:
				$left = [
					Helpers::render('button', [
						'buttonVariant' => 'primaryGhost',
						'buttonUrl' => GeneralHelpers::getListingPageUrl(),
						'buttonLabel' => \__('Back', 'eightshift-forms'),
						'buttonIcon' => UtilsHelper::getUtilsIcons('arrowLeft')
					]),
				];
				break;
			case Config::SLUG_ADMIN_LISTING_RESULTS:
				$left = [
					...$this->getDefaultLeftTopBarItems($search, $perPage, ['search', 'perPage']),
					Helpers::render('button', [
						'buttonVariant' => 'primaryGhost',
						'buttonLabel' => \__('Delete', 'eightshift-forms'),
						'buttonIsDisabled' => true,
						'additionalClass' => $bulkSelector,
						'buttonAttrs' => [
							UtilsHelper::getStateAttribute('bulkType') => 'delete',
						],
					]),
					Helpers::render('button', [
						'buttonVariant' => 'primaryGhost',
						'buttonLabel' => \__('Duplicate', 'eightshift-forms'),
						'buttonIsDisabled' => true,
						'additionalClass' => $bulkSelector,
						'buttonAttrs' => [
							UtilsHelper::getStateAttribute('bulkType') => 'duplicate',
						],
					]),
					Helpers::render('button', [
						'buttonVariant' => 'primaryGhost',
						'buttonLabel' => \__('Locations', 'eightshift-forms'),
						'buttonIsDisabled' => true,
						'additionalClass' => $bulkSelector,
						'buttonAttrs' => [
							UtilsHelper::getStateAttribute('bulkType') => 'locations',
							UtilsHelper::getStateAttribute('viewType') => Result::POST_TYPE_SLUG,
						],
					]),
				];

				$right = [
					Helpers::render('button', [
						'buttonVariant' => 'primaryOutline',
						'buttonUrl' => GeneralHelpers::getListingPageUrl(Config::SLUG_ADMIN_LISTING_TRASH, '', Config::SLUG_ADMIN_LISTING_RESULTS),
						'buttonLabel' => \__('Trashed', 'eightshift-forms'),
					]),
					Helpers::render('button', [
						'buttonVariant' => 'button-primary',
						'buttonUrl' => GeneralHelpers::getNewFormPageUrl(Result::POST_TYPE_SLUG),
						'buttonLabel' => \__('Create', 'eightshift-forms'),
						'buttonIcon' => UtilsHelper::getUtilsIcons('addHighContrast'),
						'buttonIconSize' => 'small',
					]),
				];
				break;
			case Config::SLUG_ADMIN_LISTING_ENTRIES:
				$left = [
					...$this->getDefaultLeftTopBarItems($search, $perPage, ['search', 'perPage']),
					Helpers::render('button', [
						'buttonVariant' => 'primaryGhost',
						'buttonLabel' => \__('Delete', 'eightshift-forms'),
						'buttonIsDisabled' => true,
						'additionalClass' => $bulkSelector,
						'buttonAttrs' => [
							UtilsHelper::getStateAttribute('bulkType') => 'delete-entry',
						],
					]),
					Helpers::render('button', [
						'buttonVariant' => 'primaryGhost',
						'buttonLabel' => \__('Duplicate', 'eightshift-forms'),
						'buttonIsDisabled' => true,
						'additionalClass' => $bulkSelector,
						'buttonAttrs' => [
							UtilsHelper::getStateAttribute('bulkType') => 'duplicate-entry',
						],
					]),
				];

				$right = [
					Helpers::render('button', [
						'buttonVariant' => 'primaryGhost',
						'buttonLabel' => \__('Export to CSV', 'eightshift-forms'),
						'buttonIsDisabled' => true,
						'additionalClass' => "{$exportSelector} {$bulkSelector}",
						'buttonAttrs' => [
							UtilsHelper::getStateAttribute('bulkType') => 'fake',
							UtilsHelper::getStateAttribute('exportType') => 'entry',
							UtilsHelper::getStateAttribute('formId') => $formId,
						],
					]),
				];
				break;
			case Config::SLUG_ADMIN_LISTING_ACTIVITY_LOGS:
				$left = [
					...$this->getDefaultLeftTopBarItems($search, $perPage, ['search', 'perPage']),
					Helpers::render('button', [
						'buttonVariant' => 'primaryGhost',
						'buttonLabel' => \__('Delete', 'eightshift-forms'),
						'buttonIsDisabled' => true,
						'additionalClass' => $bulkSelector,
						'buttonAttrs' => [
							UtilsHelper::getStateAttribute('bulkType') => 'delete-activity-log',
						],
					]),
					Helpers::render('button', [
						'buttonVariant' => 'primaryGhost',
						'buttonLabel' => \__('Duplicate', 'eightshift-forms'),
						'buttonIsDisabled' => true,
						'additionalClass' => $bulkSelector,
						'buttonAttrs' => [
							UtilsHelper::getStateAttribute('bulkType') => 'duplicate-activity-log',
						],
					]),
				];

				$right = [
					Helpers::render('button', [
						'buttonVariant' => 'primaryGhost',
						'buttonLabel' => \__('Export to CSV', 'eightshift-forms'),
						'buttonIsDisabled' => true,
						'additionalClass' => "{$exportSelector} {$bulkSelector}",
						'buttonAttrs' => [
							UtilsHelper::getStateAttribute('bulkType') => 'fake',
							UtilsHelper::getStateAttribute('exportType') => 'activity-log',
							UtilsHelper::getStateAttribute('formId') => $formId,
						],
					]),
				];
				break;
			case Config::SLUG_ADMIN_LISTING_TRASH:
				if ($parent === Config::SLUG_ADMIN_LISTING_RESULTS) {
					$left = [
						...$this->getDefaultLeftTopBarItems($search, $perPage, ['search', 'perPage']),
						Helpers::render('button', [
							'buttonVariant' => 'primaryGhost',
							'buttonLabel' => \__('Restore', 'eightshift-forms'),
							'buttonIsDisabled' => true,
							'additionalClass' => $bulkSelector,
							'buttonAttrs' => [
								UtilsHelper::getStateAttribute('bulkType') => 'restore',
							],
						]),
						Helpers::render('button', [
							'buttonVariant' => 'primaryGhost',
							'buttonLabel' => \__('Locations', 'eightshift-forms'),
							'buttonIsDisabled' => true,
							'additionalClass' => $bulkSelector,
							'buttonAttrs' => [
								UtilsHelper::getStateAttribute('bulkType') => 'locations',
								UtilsHelper::getStateAttribute('viewType') => Result::POST_TYPE_SLUG,
							],
						]),
					];
				} else {
					$left = [
						...$this->getDefaultLeftTopBarItems($search, $perPage, ['search', 'perPage']),
						Helpers::render('button', [
							'buttonVariant' => 'primaryGhost',
							'buttonLabel' => \__('Restore', 'eightshift-forms'),
							'buttonIsDisabled' => true,
							'additionalClass' => $bulkSelector,
							'buttonAttrs' => [
								UtilsHelper::getStateAttribute('bulkType') => 'restore',
							],
						]),
						Helpers::render('button', [
							'buttonVariant' => 'primaryGhost',
							'buttonLabel' => \__('Locations', 'eightshift-forms'),
							'buttonIsDisabled' => true,
							'additionalClass' => $bulkSelector,
							'buttonAttrs' => [
								UtilsHelper::getStateAttribute('bulkType') => 'locations',
								UtilsHelper::getStateAttribute('viewType') => Forms::POST_TYPE_SLUG,
							],
						]),
					];
				}

				$right = [
					Helpers::render('button', [
						'buttonVariant' => 'button-primary',
						'buttonLabel' => \__('Delete permanently', 'eightshift-forms'),
						'buttonIsDisabled' => true,
						'additionalClass' => $bulkSelector,
						'buttonIcon' => UtilsHelper::getUtilsIcons('trash'),
						'buttonAttrs' => [
							UtilsHelper::getStateAttribute('bulkType') => 'delete-permanently',
						],
					]),
				];
				break;
			default:
				$left = [
					...$this->getDefaultLeftTopBarItems($search, $perPage, ['search', 'perPage']),
					Helpers::render('button', [
						'buttonVariant' => 'primaryGhost',
						'buttonLabel' => \__('Delete', 'eightshift-forms'),
						'buttonIsDisabled' => true,
						'additionalClass' => $bulkSelector,
						'buttonAttrs' => [
							UtilsHelper::getStateAttribute('bulkType') => 'delete',
						],
					]),
					Helpers::render('button', [
						'buttonVariant' => 'primaryGhost',
						'buttonLabel' => \__('Sync', 'eightshift-forms'),
						'buttonIsDisabled' => true,
						'additionalClass' => $bulkSelector,
						'buttonAttrs' => [
							UtilsHelper::getStateAttribute('bulkType') => 'sync',
						],
					]),
					Helpers::render('button', [
						'buttonVariant' => 'primaryGhost',
						'buttonLabel' => \__('Duplicate', 'eightshift-forms'),
						'buttonIsDisabled' => true,
						'additionalClass' => $bulkSelector,
						'buttonAttrs' => [
							UtilsHelper::getStateAttribute('bulkType') => 'duplicate',
						],
					]),
					Helpers::render('button', [
						'buttonVariant' => 'primaryGhost',
						'buttonLabel' => \__('Locations', 'eightshift-forms'),
						'buttonIsDisabled' => true,
						'additionalClass' => $bulkSelector,
						'buttonAttrs' => [
							UtilsHelper::getStateAttribute('bulkType') => 'locations',
							UtilsHelper::getStateAttribute('viewType') => Forms::POST_TYPE_SLUG,
						],
					]),
				];

				$right = [
					Helpers::render('button', [
						'buttonVariant' => 'primaryOutline',
						'buttonUrl' => GeneralHelpers::getListingPageUrl(Config::SLUG_ADMIN_LISTING_TRASH),
						'buttonLabel' => \__('Trashed', 'eightshift-forms'),
					]),
					Helpers::render('button', [
						'buttonVariant' => 'button-primary',
						'buttonUrl' => GeneralHelpers::getNewFormPageUrl(Forms::POST_TYPE_SLUG),
						'buttonLabel' => \__('Create', 'eightshift-forms'),
						'buttonIcon' => UtilsHelper::getUtilsIcons('addHighContrast'),
						'buttonIconSize' => 'small',
					]),
				];
				break;
		}

		return [
			'left' => Helpers::ensureString($left),
			'right' => Helpers::ensureString($right),
		];
	}

	/**
	 * Get listing items.
	 *
	 * @param array<string, mixed> $items Items to be rendered.
	 * @param string $type Type of the listing.
	 * @param string $parent Parent type of the listing.
	 *
	 * @return array<mixed>
	 */
	private function getListingItems(array $items, string $type, string $parent): array
	{
		$output = [];
		$isDevMode = DeveloperHelpers::isDeveloperModeActive();

		switch ($type) {
			case Config::SLUG_ADMIN_LISTING_LOCATIONS:
				foreach ($items as $item) {
					$itemId = $item['id'] ?? '';
					$editLink = $item['editLink'] ?? '';

					$itemTitle = \get_the_title($itemId) ?: \__('No title', 'eightshift-forms');

					$output[] = Helpers::render('card-listing', [
						'cardListingTitle' => $itemTitle . ($isDevMode ? " ({$itemId})" : ''),
						'cardListingUrl' => $editLink,
						'cardListingSubTitle' => \implode('|', $this->getSubtitle($item)),
						'cardListingIcon' => UtilsHelper::getUtilsIcons('post'),
						'cardListingId' => $itemId,
						'cardListingRightContent' => Helpers::ensureString($this->getRightContent($item, $type, $parent)),
					]);
				}
				break;
			case Config::SLUG_ADMIN_LISTING_RESULTS:
				foreach ($items as $item) {
					$itemId = $item['id'] ?? '';
					$editLink = $item['editLink'] ?? '';

					$itemTitle = \get_the_title($itemId) ?: \__('No title', 'eightshift-forms');

					$output[] = Helpers::render('card-listing', [
						'cardListingTitle' => $itemTitle . ($isDevMode ? " ({$itemId})" : ''),
						'cardListingUrl' => $editLink,
						'cardListingSubTitle' => \implode('|', $this->getSubtitle($item, ['status'])),
						'cardListingIcon' => UtilsHelper::getUtilsIcons('resultOutput'),
						'cardListingUseCheckbox' => true,
						'cardListingId' => $itemId,
						'cardListingRightContent' => Helpers::ensureString($this->getRightContent($item, $type, $parent)),
						'additionalAttributes' => [
							UtilsHelper::getStateAttribute('bulkId') => $itemId,
						],
						'additionalClass' => Helpers::clsx([
							UtilsHelper::getStateSelectorAdmin('listingItem'),
						]),
					]);
				}
				break;
			case Config::SLUG_ADMIN_LISTING_ENTRIES:
				$i = 0;

				$tableHead = [];
				$tableContent = [];

				foreach ($items as $item) {
					$itemId = $item['id'] ?? '';
					$entryValues = $item['entryValue'] ?? [];
					$createdAt = $item['createdAt'] ?? '';

					// Prefixes are here to ensure that the columns are sorted correctly.
					$tableHead['___bulk'] = \__('Bulk', 'eightshift-forms');
					$tableContent[$itemId]['___bulk'] = Helpers::ensureString($this->getLeftContent($item));
					$tableHead['__id'] = \__('ID', 'eightshift-forms');
					$tableContent[$itemId]['__id'] = $itemId;
					$tableHead['_createdAt'] = \__('Created', 'eightshift-forms');
					$tableContent[$itemId]['_createdAt'] = $createdAt;

					foreach ($entryValues as $entryKey => $entryValue) {
						if (\gettype($entryValue) === 'array') {
							if (\array_key_first($entryValue) === 0) {
								$entryValue = \implode('<br/>', $entryValue);
							} else {
								$entryValue = \array_map(
									fn($value, int|string $key): string => "{$key}={$value}",
									$entryValue,
									\array_keys($entryValue)
								);
								$entryValue = \implode('<br/>', $entryValue);
							}
						}

						// Legacy setup for the delimiter.
						if (\gettype($entryValue) === 'string' && \str_contains($entryValue, Config::DELIMITER)) {
							$entryValue = \explode(Config::DELIMITER, $entryValue);
							$entryValue = \implode('<br/>', $entryValue);
						}

						if (\filter_var($entryValue, \FILTER_VALIDATE_URL)) {
							$entryValue = "<a href='{$entryValue}' target='_blank' rel='noopener noreferrer'>{$entryValue}</a>";
						}

						$tableHead[$entryKey] ??= \ucfirst((string) $entryKey);
						$tableContent[$itemId][$entryKey] = $entryValue;
					}

					\uksort($tableHead, \strcasecmp(...));

					$i++;
				}

				$output[] = Helpers::render('table', [
					'tableContent' => $tableContent,
					'tableHead' => $tableHead,
					'additionalClass' => Helpers::clsx([
						UtilsHelper::getStateSelectorAdmin('listingItem'),
					]),
					'selectorClass' => Helpers::getComponent('admin-listing')['componentClass'],
				]);
				break;
			case Config::SLUG_ADMIN_LISTING_ACTIVITY_LOGS:
				$i = 0;

				$manualSubmitTrigger = UtilsHelper::getStateSelectorAdmin('manualSubmitTrigger');
				$manualSubmitData = UtilsHelper::getStateSelectorAdmin('manualSubmitData');


				$tableHead = [];
				$tableContent = [];

				foreach ($items as $item) {
					$itemId = $item['id'] ?? '';
					$formId = $item['formId'] ?? '';

					$tableHead['bulk'] = \__('Bulk', 'eightshift-forms');
					$tableContent[$itemId]['bulk'] = Helpers::ensureString($this->getLeftContent($item));
					$tableHead['id'] = \__('ID', 'eightshift-forms');
					$tableContent[$itemId]['id'] = $itemId;
					$tableHead['formId'] = \__('Form ID', 'eightshift-forms');
					$tableContent[$itemId]['formId'] = $formId;
					$tableHead['statusKey'] = \__('Status', 'eightshift-forms');
					$tableContent[$itemId]['statusKey'] = $item['statusKey'] ?? '';
					$tableHead['ipAddress'] = \__('IP', 'eightshift-forms');
					$tableContent[$itemId]['ipAddress'] = $item['ipAddress'] ?? '';
					$tableHead['createdAt'] = \__('Created', 'eightshift-forms');
					$tableContent[$itemId]['createdAt'] = $item['createdAt'] ?? '';
					$tableHead['submit'] = \__('Submit', 'eightshift-forms');
					$tableContent[$itemId]['submit'] = Helpers::render('button', [
						'buttonVariant' => 'primaryGhost',
						'buttonLabel' => \__('Submit', 'eightshift-forms'),
						'additionalClass' => "{$manualSubmitTrigger}",
						'buttonAttrs' => [
							UtilsHelper::getStateAttribute('formId') => $formId,
							UtilsHelper::getStateAttribute('manualSubmitId') => $itemId,
							'title' => \__('Manual submit data to external integration.', 'eightshift-forms'),
						],
					]);
					$tableHead['data'] = \__('Data', 'eightshift-forms');
					$tableContent[$itemId]['data'] = '<span class="' . $manualSubmitData . '" ' . \wp_kses_post(Helpers::getAttrsOutput([
						UtilsHelper::getStateAttribute('manualSubmitId') => $itemId,
					])) . '>' . ($item['data'] ?? '') . '</span>';

					$i++;
				}

				$output[] = Helpers::render('table', [
					'tableContent' => $tableContent,
					'tableHead' => $tableHead,
					'additionalClass' => Helpers::clsx([
						UtilsHelper::getStateSelectorAdmin('listingItem'),
					]),
					'selectorClass' => Helpers::getComponent('admin-listing')['componentClass'],
				]);
				break;
			case Config::SLUG_ADMIN_LISTING_TRASH:
				foreach ($items as $item) {
					$itemId = $item['id'] ?? '';
					// Translators: %s is the form ID.
					$itemTitle = $item['title'] ?: \sprintf(\__('No Form title for ID %s', 'eightshift-forms'), $itemId);

					$output[] = Helpers::render('card-listing', [
						'cardListingTitle' => $itemTitle . ($isDevMode ? " ({$itemId})" : ''),
						'cardListingUrl' => $item['editLink'] ?? '#',
						'cardListingSubTitle' => \implode('|', $this->getSubtitle($item, ['all'])),
						'cardListingIcon' => UtilsHelper::getUtilsIcons('listingGeneric'),
						'cardListingUseCheckbox' => true,
						'cardListingId' => $itemId,
						'cardListingRightContent' => Helpers::ensureString($this->getRightContent($item, $type, $parent)),
						'additionalAttributes' => [
							UtilsHelper::getStateAttribute('bulkId') => $itemId,
						],
						'additionalClass' => Helpers::clsx([
							UtilsHelper::getStateSelectorAdmin('listingItem'),
						]),
					]);
				}

				break;
			default:
				foreach ($items as $item) {
					$itemId = $item['id'] ?? '';
					// Translators: %s is the form ID.
					$itemTitle = $item['title'] ?: \sprintf(\__('No Form title for ID %s', 'eightshift-forms'), $itemId);
					$editLink = $item['editLink'] ?? '#';
					$activeIntegration = $item['activeIntegration'] ?? [];
					$cardIcon = $activeIntegration['icon'] ?? UtilsHelper::getUtilsIcons('listingGeneric'); // phpcs:ignore WordPress.PHP.DisallowShortTernary.Found

					$isValid = $this->isIntegrationValid($item);

					$output[] = Helpers::render('card-listing', [
						'cardListingTitle' => $itemTitle . ($isDevMode ? " ({$itemId})" : ''),
						'cardListingUrl' => $editLink,
						'cardListingSubTitle' => \implode('|', $this->getSubtitle($item)),
						'cardListingIcon' => $cardIcon,
						'cardListingUseCheckbox' => true,
						'cardListingId' => $itemId,
						'cardListingRightContent' => Helpers::ensureString($this->getRightContent($item, $type, $parent)),
						'cardListingInvalid' => !$isValid,
						'additionalAttributes' => [
							UtilsHelper::getStateAttribute('adminIntegrationType') => $isValid ? $activeIntegration['value'] : FormAdminMenu::ADMIN_MENU_FILTER_NOT_CONFIGURED,
							UtilsHelper::getStateAttribute('bulkId') => $itemId,
						],
						'additionalClass' => Helpers::clsx([
							UtilsHelper::getStateSelectorAdmin('listingItem'),
						]),
					]);
				}
				break;
		}

		return $output;
	}

	/**
	 * Get is integration valid.
	 *
	 * @param array<string, mixed> $item Item to be checked.
	 */
	private function isIntegrationValid(array $item): bool
	{
		$isActive = $item['activeIntegration']['isActive'] ?? false;
		$isValid = $item['activeIntegration']['isValid'] ?? false;
		$isApiValid = $item['activeIntegration']['isApiValid'] ?? false;

		return $isActive && $isValid && $isApiValid;
	}

	/**
	 * Get subtitle.
	 *
	 * @param array<string, mixed> $item Item to be checked.
	 * @param array<string> $showOnly Show only these items.
	 *
	 * @return array<string>
	 */
	private function getSubtitle(array $item, array $showOnly = []): array
	{
		$output = [];

		$showOnly = \array_flip($showOnly);
		$showOnlyStatus = isset($showOnly['status']) || $showOnly === [];
		$showOnlyIntegrationIsActive = isset($showOnly['integrationIsActive']) || $showOnly === [];
		$showOnlyIntegrationIsValid = isset($showOnly['integrationIsValid']) || $showOnly === [];
		$showOnlyIntegrationIsApiValid = isset($showOnly['integrationIsApiValid']) || $showOnly === [];

		$status = $item['status'] ?? ''; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$postType = $item['postType'] ?? '';
		$isActive = $item['activeIntegration']['isActive'] ?? false;
		$isValid = $item['activeIntegration']['isValid'] ?? false;
		$isApiValid = $item['activeIntegration']['isApiValid'] ?? false;

		if ($postType) {
			$output[] = ($postType === 'wp_block' ? \__('Patterns', 'eightshift-forms') : \ucfirst((string) $postType));
		}

		if (!$isActive && $showOnlyIntegrationIsActive) {
			$output[] = '<span class="esf:text-red-500">' . \esc_html__('Integration not enabled', 'eightshift-forms') . '</span>';
		}

		if (!$isValid && $showOnlyIntegrationIsValid) {
			$output[] = '<span class="esf:text-red-500">' . \esc_html__('Form configuration not valid', 'eightshift-forms') . '</span>';
		}

		if (!$isApiValid && $showOnlyIntegrationIsApiValid) {
			$output[] = '<span class="esf:text-red-500">' . \esc_html__('Missing form fields', 'eightshift-forms') . '</span>';
		}

		if ($status !== 'publish' && $showOnlyStatus) {
			$output[] = '<span class="esf:text-current/90 esf:bg-current/5 esf:text-xs esf:px-5 esf:py-2 esf:rounded-md">' . ($status) . '</span>';
		}

		return $output;
	}

	/**
	 * Get left content.
	 *
	 * @param array<string, mixed> $item Item to be checked.
	 *
	 * @return array<mixed>
	 */
	private function getLeftContent(array $item): array
	{
		$id = $item['id'] ?? ''; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		return [
			Helpers::render('checkbox', [
				'checkboxValue' => $id,
				'checkboxName' => $id,
			]),
		];
	}

	/**
	 * Get right content.
	 *
	 * @param array<string, mixed> $item Item to be checked.
	 * @param string $type Type of the listing.
	 * @param string $parent Parent type of the listing.
	 *
	 * @return array<mixed>
	 */
	private function getRightContent(array $item, string $type, string $parent): array
	{
		$formId = $item['id'] ?? ''; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$viewLink = $item['viewLink'] ?? '';
		$editLink = $item['editLink'] ?? '';

		$output = [];

		switch ($type) {
			case Config::SLUG_ADMIN_LISTING_LOCATIONS:
				$output = [
					...($viewLink ? [
						Helpers::render('button', [
							'buttonVariant' => 'primaryGhost',
							'buttonUrl' => $viewLink,
							'buttonLabel' => \__('View', 'eightshift-forms'),
						])
					] : []),
					...($editLink ? [
						Helpers::render('button', [
							'buttonVariant' => 'primaryGhost',
							'buttonUrl' => $editLink,
							'buttonLabel' => \__('Edit', 'eightshift-forms'),
						])
					] : []),
				];
				break;
			case Config::SLUG_ADMIN_LISTING_RESULTS:
				$output = [
					Helpers::render('submit', [
						'submitVariant' => 'primaryGhost',
						'submitButtonAsLink' => true,
						'submitButtonAsLinkUrl' => $editLink,
						'submitValue' => \__('Edit', 'eightshift-forms'),
					]),
				];
				break;
			case Config::SLUG_ADMIN_LISTING_ENTRIES:
			case Config::SLUG_ADMIN_LISTING_ACTIVITY_LOGS:
				$output = [];
				break;
			case Config::SLUG_ADMIN_LISTING_TRASH:
				if ($parent === '') {
					$output = [
						(\apply_filters(SettingsEntries::FILTER_SETTINGS_IS_VALID_NAME, false, $formId)) ?
							Helpers::render('button', [
								'buttonVariant' => 'primaryGhost',
								'buttonUrl' => $item['entriesLink'] ?? '',
								'buttonLabel' => \__('Entries', 'eightshift-forms'),
							]) : null,
						Helpers::render('button', [
							'buttonVariant' => 'primaryGhost',
							'buttonUrl' => $item['settingsLink'] ?? '',
							'buttonLabel' => \__('Settings', 'eightshift-forms'),
						]),
					];
				}
				break;
			default:
				$output = [
					(\apply_filters(SettingsEntries::FILTER_SETTINGS_IS_VALID_NAME, false, $formId)) ?
						Helpers::render('button', [
							'buttonVariant' => 'primaryGhost',
							'buttonUrl' => $item['entriesLink'] ?? '',
							'buttonLabel' => \__('Entries', 'eightshift-forms'),
						]) : null,
					Helpers::render('button', [
						'buttonVariant' => 'primaryGhost',
						'buttonUrl' => $item['settingsLink'] ?? '',
						'buttonLabel' => \__('Settings', 'eightshift-forms'),
					]),
				];
				break;
		}

		return $output;
	}

	/**
	 * Get default left top bar items.
	 *
	 * @param string $search Search query.
	 * @param int $perPage Number of items per page.
	 * @param array<string> $include Include these items.
	 *
	 * @return array<mixed>
	 */
	private function getDefaultLeftTopBarItems(string $search, int $perPage, array $include = []): array
	{
		$selectAllSelector = UtilsHelper::getStateSelectorAdmin('listingSelectAll');
		$searchSelector = UtilsHelper::getStateSelectorAdmin('listingSearch');
		$perPageSelector = UtilsHelper::getStateSelectorAdmin('listingPerPage');

		$include = \array_flip($include);

		return [
			Helpers::render('checkbox', [
				'checkboxValue' => 'all',
				'checkboxName' => 'all',
				'additionalClass' => $selectAllSelector,
			]),
			...(isset($include['search']) ? [
				Helpers::render('input', [
					'fieldSkip' => true,
					'inputName' => 'search',
					'inputPlaceholder' => \__('Search', 'eightshift-forms'),
					'additionalClass' => "$searchSelector esf:w-170!",
					'inputValue' => $search,
				]),
			] : []),
			...(isset($include['perPage']) ? [
				Helpers::render('select', [
					'fieldSkip' => true,
					'selectName' => 'per-page',
					'selectContent' => \implode('', [
						Helpers::render('select-option', [
							'selectOptionLabel' => '50',
							'selectOptionValue' => 50,
							'selectOptionIsSelected' => $perPage === 50,
						]),
						Helpers::render('select-option', [
							'selectOptionLabel' => '100',
							'selectOptionValue' => 100,
							'selectOptionIsSelected' => $perPage === 100,
						]),
						Helpers::render('select-option', [
							'selectOptionLabel' => '500',
							'selectOptionValue' => 500,
							'selectOptionIsSelected' => $perPage === 500,
						]),
						Helpers::render('select-option', [
							'selectOptionLabel' => '1000',
							'selectOptionValue' => 1000,
							'selectOptionIsSelected' => $perPage === 1000,
						]),
						Helpers::render('select-option', [
							'selectOptionLabel' => '9999',
							'selectOptionValue' => 9999,
							'selectOptionIsSelected' => $perPage === 9999,
						]),
					]),
					'selectPlaceholder' => \__('Per page', 'eightshift-forms'),
					'additionalClass' => Helpers::clsx([...AbstractTheme::THEME_SELECTORS['input'], $perPageSelector, 'esf:w-95!']),
				]),
			] : []),
		];
	}
}
