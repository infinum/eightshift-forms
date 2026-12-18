<?php

/**
 * Spotler integration class.
 *
 * @package EightshiftForms\Integrations\Spotler
 */

declare(strict_types=1);

namespace EightshiftForms\Integrations\Spotler;

use EightshiftForms\Form\AbstractFormBuilder;
use EightshiftForms\Helpers\HooksHelpers;
use EightshiftForms\Integrations\ClientInterface;
use EightshiftForms\Integrations\MapperInterface;
use EightshiftFormsVendor\EightshiftLibs\Services\ServiceInterface;

/**
 * Spotler integration class.
 */
class Spotler extends AbstractFormBuilder implements MapperInterface, ServiceInterface
{
	/**
	 * Filter form fields.
	 *
	 * @var string
	 */
	public const FILTER_FORM_FIELDS_NAME = 'es_spotler_form_fields_filter';

	/**
	 * Create a new instance.
	 *
	 * @param ClientInterface $spotlerClient Inject Spotler which holds Spotler connect data.
	 */
	public function __construct(protected ClientInterface $spotlerClient) {} // phpcs:ignore

	/**
	 * Register all the hooks
	 */
	public function register(): void
	{
		// Blocks string to value filter name constant.
		\add_filter(static::FILTER_FORM_FIELDS_NAME, $this->getFormFields(...), 10, 3);
	}

	/**
	 * Get mapped form fields from integration.
	 *
	 * @param string $formId Form Id.
	 * @param string $itemId Integration/external form ID.
	 * @param string $innerId Integration/external additional inner form ID.
	 *
	 * @return array<string, array<int, array<string, mixed>>|string>
	 */
	public function getFormFields(string $formId, string $itemId, string $innerId): array
	{
		$output = [
			'type' => SettingsSpotler::SETTINGS_TYPE_KEY,
			'itemId' => $itemId,
			'innerId' => $innerId,
			'fields' => [],
		];

		// Get fields.
		$item = $this->spotlerClient->getItem($itemId);

		// The property list always contains e-mail, so no fields means the properties failed to load and submit would fail too.
		if (empty($item['fields'])) {
			return $output;
		}

		$fields = $this->getFields($item, $formId);

		if ($fields === []) {
			return $output;
		}

		$output['fields'] = $fields;

		return $output;
	}

	/**
	 * Map Spotler fields to our components.
	 *
	 * @param array<string, mixed> $data Item with the contact properties in the `fields` key.
	 * @param string $formId Form ID.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function getFields(array $data, string $formId): array
	{
		$output = [];

		if ($data === []) {
			return $output;
		}

		// Permission property is selected with the item so it must not be offered as a field.
		$ownerProperty = (string) ($data['property'] ?? '');

		$output[] = [
			'component' => 'input',
			'inputName' => 'email',
			'inputTracking' => 'email',
			'inputFieldLabel' => \__('Email', 'eightshift-forms'),
			'inputType' => 'email',
			'inputIsRequired' => true,
			'inputIsEmail' => true,
			'inputDisabledOptions' => $this->prepareDisabledOptions('input', [
				'inputIsRequired',
				'inputIsEmail',
			]),
		];

		foreach ($data['fields'] ?? [] as $field) {
			if (empty($field)) {
				continue;
			}

			$name = (string) ($field['name'] ?? '');

			if (\in_array($name, ['', 'email', $ownerProperty], true)) {
				continue;
			}

			$type = (string) ($field['type'] ?? '');
			$label = (string) (($field['description'] ?? '') ?: $name);

			switch ($type) {
				case 'string':
				case 'postcode':
				case 'gender':
				case 'email':
					$output[] = [
						'component' => 'input',
						'inputName' => $name,
						'inputTracking' => $name,
						'inputFieldLabel' => $label,
						'inputFieldHidden' => true,
						'inputType' => $type === 'email' ? 'email' : 'text',
						'inputIsEmail' => $type === 'email',
						'inputDisabledOptions' => $this->prepareDisabledOptions('input', [
							'inputType',
							$type === 'email' ? 'inputIsEmail' : '',
						]),
						'inputSyncAttrsSkip' => [
							'inputFieldHidden',
						],
					];
					break;
				case 'int':
				case 'money':
					$output[] = [
						'component' => 'input',
						'inputName' => $name,
						'inputTracking' => $name,
						'inputFieldLabel' => $label,
						'inputFieldHidden' => true,
						'inputIsNumber' => true,
						'inputType' => 'number',
						'inputDisabledOptions' => $this->prepareDisabledOptions('input', [
							'inputType',
							'inputIsNumber',
						]),
						'inputSyncAttrsSkip' => [
							'inputFieldHidden',
						],
					];
					break;
				case 'mobNr':
					$output[] = [
						'component' => 'phone',
						'phoneName' => $name,
						'phoneTracking' => $name,
						'phoneIsNumber' => true,
						'phoneFieldHidden' => true,
						'phoneFieldLabel' => $label,
						'phoneDisabledOptions' => $this->prepareDisabledOptions('phone', [
							'phoneIsNumber',
						]),
						'phoneSyncAttrsSkip' => [
							'phoneFieldHidden',
						],
					];
					break;
				case 'date':
				case 'birthdate':
					$output[] = [
						'component' => 'date',
						'dateName' => $name,
						'dateTracking' => $name,
						'dateFieldLabel' => $label,
						'dateFieldHidden' => true,
						'dateType' => 'date',
						'datePreviewFormat' => 'F j, Y',
						'dateOutputFormat' => 'Y-m-d',
						'dateDisabledOptions' => $this->prepareDisabledOptions('date', [
							'dateType',
							'dateOutputFormat',
						]),
						'dateSyncAttrsSkip' => [
							'dateFieldHidden',
						],
					];
					break;
				case 'dateTime':
					$output[] = [
						'component' => 'date',
						'dateName' => $name,
						'dateTracking' => $name,
						'dateFieldLabel' => $label,
						'dateFieldHidden' => true,
						'dateType' => 'datetime-local',
						'datePreviewFormat' => 'F j, Y',
						'dateOutputFormat' => 'Z',
						'dateDisabledOptions' => $this->prepareDisabledOptions('date', [
							'dateType',
							'dateOutputFormat',
						]),
						'dateSyncAttrsSkip' => [
							'dateFieldHidden',
						],
					];
					break;
				case 'set':
					$entries = $field['entries'] ?? [];

					if (!$entries) {
						break;
					}

					$output[] = [
						'component' => 'checkboxes',
						'checkboxesName' => $name,
						'checkboxesFieldLabel' => $label,
						'checkboxesFieldHidden' => true,
						'checkboxesContent' => \array_values(\array_map(
							fn(array $entry): array => [
								'component' => 'checkbox',
								'checkboxLabel' => (string) ($entry['description'] ?? $entry['bit'] ?? ''),
								'checkboxValue' => (string) ($entry['bit'] ?? ''),
								'checkboxTracking' => $name,
								'checkboxDisabledOptions' => $this->prepareDisabledOptions('checkbox', [
									'checkboxValue',
								], false),
							],
							$entries
						)),
						'checkboxesDisabledOptions' => $this->prepareDisabledOptions('checkboxes'),
						'checkboxesSyncAttrsSkip' => [
							'checkboxesFieldHidden',
						],
					];
					break;
			}
		}

		$output[] = [
			'component' => 'submit',
			'submitName' => 'submit',
			'submitFieldUseError' => false,
			'submitDisabledOptions' => $this->prepareDisabledOptions('submit'),
		];

		// Change the final output if necessary.
		$filterName = HooksHelpers::getFilterName(['integrations', SettingsSpotler::SETTINGS_TYPE_KEY, 'data']);
		if (\has_filter($filterName)) {
			return \apply_filters($filterName, $output, $formId) ?? [];
		}

		return $output;
	}
}
