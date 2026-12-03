/* global esFormsLocalization */

import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { checkAttr, getAttrKey, props, getOption } from '@eightshift/frontend-libs-tailwind/scripts';
import { FieldOptions, FieldOptionsMore, FieldOptionsLayout, FieldOptionsVisibility } from '../../field/components/field-options';
import { Panel, Input, Toggle, ControlGroup, Tab, TabList, Tabs, TabPanel, OptionPicker, BaseControl } from '@eightshift/ui-components';
import { checks, fieldPlaceholder, fieldValue, googleTagManager, options, regex, buttonGhost, design, moreH, requiredAlt, sliders, tag, itemSelect, none, visible, codeVariable, externalLink } from '@eightshift/ui-components/icons';
import { isOptionDisabled, NameField } from '../../utils';
import { ConditionalTagsOptions } from '../../conditional-tags/components/conditional-tags-options';
import manifest from '../manifest.json';
import { HelpTooltip } from '../../../assets/scripts/help-tooltip';

export const DateOptions = (attributes) => {
	const { setAttributes } = attributes;

	const [isNameChanged, setIsNameChanged] = useState(false);

	const dateName = checkAttr('dateName', attributes, manifest);
	const dateValue = checkAttr('dateValue', attributes, manifest);
	const datePlaceholder = checkAttr('datePlaceholder', attributes, manifest);
	const dateIsDisabled = checkAttr('dateIsDisabled', attributes, manifest);
	const dateIsRequired = checkAttr('dateIsRequired', attributes, manifest);
	const dateTracking = checkAttr('dateTracking', attributes, manifest);
	const dateValidationPattern = checkAttr('dateValidationPattern', attributes, manifest);
	const dateDisabledOptions = checkAttr('dateDisabledOptions', attributes, manifest);
	const dateType = checkAttr('dateType', attributes, manifest);
	const dateUseLabelAsPlaceholder = checkAttr('dateUseLabelAsPlaceholder', attributes, manifest);
	const datePreviewFormat = checkAttr('datePreviewFormat', attributes, manifest);
	const dateOutputFormat = checkAttr('dateOutputFormat', attributes, manifest);
	const dateMode = checkAttr('dateMode', attributes, manifest);

	let dateValidationPatternOptions = [
		{
			label: __('Off', 'eightshift-forms'),
			value: '',
			separator: 'below',
		},
	];

	if (typeof esFormsLocalization !== 'undefined') {
		dateValidationPatternOptions = [...dateValidationPatternOptions, ...esFormsLocalization.validationPatternsOptions];
	}

	return (
		<Tabs align='center'>
			<TabList>
				<Tab
					icon={sliders}
					label={__('General', 'eightshift-forms')}
				/>

				<Tab
					icon={tag}
					label={__('Labels', 'eightshift-forms')}
				/>

				<Tab
					icon={design}
					label={__('Design', 'eightshift-forms')}
				/>

				<Tab
					icon={checks}
					label={__('Validation', 'eightshift-forms')}
				/>

				<Tab
					icon={moreH}
					label={__('Advanced', 'eightshift-forms')}
				/>
			</TabList>

			<TabPanel>
				<Panel>
					<NameField
						value={dateName}
						attribute={getAttrKey('dateName', attributes, manifest)}
						disabledOptions={dateDisabledOptions}
						setAttributes={setAttributes}
						type='date'
						isChanged={isNameChanged}
						setIsChanged={setIsNameChanged}
					/>

					<div className='esf:flex esf:flex-col esf:gap-4'>
						<OptionPicker.Buttons
							icon={options}
							label={__('Mode', 'eightshift-forms')}
							value={dateType}
							options={getOption('dateType', attributes, manifest)}
							disabled={isOptionDisabled(getAttrKey('dateType', attributes, manifest), dateDisabledOptions)}
							onChange={(value) => setAttributes({ [getAttrKey('dateType', attributes, manifest)]: value })}
							inline
						/>

						<OptionPicker.Buttons
							icon={itemSelect}
							label={__('Selection', 'eightshift-forms')}
							value={dateMode}
							options={getOption('dateMode', attributes, manifest)}
							disabled={isOptionDisabled(getAttrKey('dateMode', attributes, manifest), dateDisabledOptions)}
							onChange={(value) => setAttributes({ [getAttrKey('dateMode', attributes, manifest)]: value })}
							inline
						/>
					</div>

					<Input.Text
						icon={fieldValue}
						label={__('Initial value', 'eightshift-forms')}
						placeholder={dateType === 'date' ? __('e.g. 2026-05-20', 'eightshift-forms') : __('e.g. 2026-05-20 14:30', 'eightshift-forms')}
						value={dateValue}
						onChange={(value) => setAttributes({ [getAttrKey('dateValue', attributes, manifest)]: value })}
						disabled={isOptionDisabled(getAttrKey('dateValue', attributes, manifest), dateDisabledOptions)}
						monospaceFont
						inline
					/>

					<div className='esf:flex esf:flex-col esf:gap-4'>
						<FieldOptionsVisibility
							{...props('field', attributes, {
								fieldDisabledOptions: dateDisabledOptions,
							})}
						/>

						<Toggle
							icon={none}
							label={__('Disabled', 'eightshift-forms')}
							checked={dateIsDisabled}
							onChange={(value) => setAttributes({ [getAttrKey('dateIsDisabled', attributes, manifest)]: value })}
							disabled={isOptionDisabled(getAttrKey('dateIsDisabled', attributes, manifest), dateDisabledOptions)}
						/>
					</div>
				</Panel>
			</TabPanel>

			<TabPanel>
				<Panel>
					<FieldOptions
						{...props('field', attributes, {
							fieldDisabledOptions: dateDisabledOptions,
						})}
						additionalControls={(hasLabel) => {
							if (!hasLabel || dateUseLabelAsPlaceholder) {
								return null;
							}

							return (
								<Input.Text
									actions={<HelpTooltip>{__('Shown when the field is empty', 'eightshift-forms')}</HelpTooltip>}
									icon={fieldPlaceholder}
									label={__('Placeholder', 'eightshift-forms')}
									value={datePlaceholder}
									onChange={(value) => setAttributes({ [getAttrKey('datePlaceholder', attributes, manifest)]: value })}
									disabled={isOptionDisabled(getAttrKey('datePlaceholder', attributes, manifest), dateDisabledOptions)}
								/>
							);
						}}
						additionalControlsInner={(hasLabel) => {
							if (!hasLabel) {
								return null;
							}

							return (
								<Toggle
									icon={buttonGhost}
									label={__('Show as placeholder', 'eightshift-forms')}
									checked={dateUseLabelAsPlaceholder}
									onChange={(value) => {
										if (value) {
											setAttributes({
												[getAttrKey('datePlaceholder', attributes, manifest)]: undefined,
												[getAttrKey('dateUseLabelAsPlaceholder', attributes, manifest)]: value,
											});
										} else {
											setAttributes({ [getAttrKey('dateUseLabelAsPlaceholder', attributes, manifest)]: value });
										}
									}}
								/>
							);
						}}
					/>

					<FieldOptionsMore
						{...props('field', attributes, {
							fieldDisabledOptions: dateDisabledOptions,
						})}
					/>
				</Panel>
			</TabPanel>

			<TabPanel>
				<Panel>
					<FieldOptionsLayout
						{...props('field', attributes, {
							fieldDisabledOptions: dateDisabledOptions,
						})}
					/>
				</Panel>
			</TabPanel>

			<TabPanel>
				<Panel>
					<Toggle
						icon={requiredAlt}
						label={__('Required', 'eightshift-forms')}
						checked={dateIsRequired}
						onChange={(value) => setAttributes({ [getAttrKey('dateIsRequired', attributes, manifest)]: value })}
						disabled={isOptionDisabled(getAttrKey('dateIsRequired', attributes, manifest), dateDisabledOptions)}
					/>

					<OptionPicker.Menu
						icon={regex}
						label={__('Match pattern', 'eightshift-forms')}
						options={dateValidationPatternOptions}
						value={dateValidationPattern}
						onChange={(value) => setAttributes({ [getAttrKey('dateValidationPattern', attributes, manifest)]: value })}
						disabled={isOptionDisabled(getAttrKey('dateValidationPattern', attributes, manifest), dateDisabledOptions)}
					inline
					/>
				</Panel>
			</TabPanel>

			<TabPanel>
				<Panel>
					<ControlGroup.Section label={__('Formats', 'eightshift-forms')}>
						<Input.Text
							label={__('Display', 'eightshift-forms')}
							icon={visible}
							value={datePreviewFormat}
							placeholder={manifest.formats[dateType].preview}
							onChange={(value) => setAttributes({ [getAttrKey('datePreviewFormat', attributes, manifest)]: value })}
							disabled={isOptionDisabled(getAttrKey('datePreviewFormat', attributes, manifest), dateDisabledOptions)}
							monospaceFont
							inline
						/>

						<Input.Text
							icon={codeVariable}
							label={__('Output', 'eightshift-forms')}
							value={dateOutputFormat}
							placeholder={manifest.formats[dateType].output}
							onChange={(value) => setAttributes({ [getAttrKey('dateOutputFormat', attributes, manifest)]: value })}
							disabled={isOptionDisabled(getAttrKey('dateOutputFormat', attributes, manifest), dateDisabledOptions)}
							monospaceFont
							inline
						/>

						<ControlGroup.Item className='esf:min-h-36 esf:py-4!'>
							<BaseControl
								label={__('More about date formats', 'eightshift-forms')}
								controlContainerClassName='esf:min-h-28'
								inline
							>
								<a
									href='https://developer.mozilla.org/en-US/docs/Web/JavaScript/Reference/Global_Objects/Date#date_time_string_format'
									target='_blank'
									className='esf:flex esf:items-center esf:gap-4 esf:[&_svg]:size-16 esf:[&_svg]:stroke-[1.5]'
								>
									{externalLink}
									{__('Docs', 'eightshift-forms')}
								</a>
							</BaseControl>
						</ControlGroup.Item>
					</ControlGroup.Section>

					<ConditionalTagsOptions
						{...props('conditionalTags', attributes, {
							conditionalTagsBlockName: dateName,
							conditionalTagsIsHidden: checkAttr('dateFieldHidden', attributes, manifest),
						})}
					/>

					<ControlGroup.Section label={__('Tracking', 'eightshift-forms')}>
						<Input.Text
							icon={googleTagManager}
							label={__('GTM tracking code', 'eightshift-forms')}
							value={dateTracking}
							onChange={(value) => setAttributes({ [getAttrKey('dateTracking', attributes, manifest)]: value })}
							disabled={isOptionDisabled(getAttrKey('dateTracking', attributes, manifest), dateDisabledOptions)}
						/>
					</ControlGroup.Section>
				</Panel>
			</TabPanel>
		</Tabs>
	);
};
