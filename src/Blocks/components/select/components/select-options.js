import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import { checks, fieldPlaceholder, googleTagManager, optionListAlt, search, design, moreH, requiredAlt, sliders, tag, none, optionList, chevronRight, chevronLeft, buttonGhost } from '@eightshift/ui-components/icons';
import { checkAttr, getAttrKey, props } from '@eightshift/frontend-libs-tailwind/scripts';
import { Input, Panel, Toggle, Tab, TabList, Tabs, TabPanel, ControlGroup, OptionPicker } from '@eightshift/ui-components';
import { FieldOptions, FieldOptionsMore, FieldOptionsLayout, FieldOptionsVisibility } from '../../field/components/field-options';
import { isOptionDisabled, NameField } from './../../utils';
import { ConditionalTagsOptions } from '../../conditional-tags/components/conditional-tags-options';
import { HelpTooltip } from '../../../assets/scripts/help-tooltip';
import manifest from '../manifest.json';
import globalManifest from '../../../manifest.json';

export const SelectOptions = (attributes) => {
	const { options } = manifest;

	const { setAttributes } = attributes;

	const [isNameChanged, setIsNameChanged] = useState(false);

	const selectName = checkAttr('selectName', attributes, manifest);
	const selectIsDisabled = checkAttr('selectIsDisabled', attributes, manifest);
	const selectIsRequired = checkAttr('selectIsRequired', attributes, manifest);
	const selectTracking = checkAttr('selectTracking', attributes, manifest);
	const selectDisabledOptions = checkAttr('selectDisabledOptions', attributes, manifest);
	const selectUseSearch = checkAttr('selectUseSearch', attributes, manifest);
	const selectPlaceholder = checkAttr('selectPlaceholder', attributes, manifest);
	const selectUseLabelAsPlaceholder = checkAttr('selectUseLabelAsPlaceholder', attributes, manifest);
	const selectIsMultiple = checkAttr('selectIsMultiple', attributes, manifest);
	const selectMinCount = checkAttr('selectMinCount', attributes, manifest, true);
	const selectMaxCount = checkAttr('selectMaxCount', attributes, manifest, true);
	const selectShowAs = checkAttr('selectShowAs', attributes, manifest);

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
						value={selectName}
						attribute={getAttrKey('selectName', attributes, manifest)}
						disabledOptions={selectDisabledOptions}
						setAttributes={setAttributes}
						type='select'
						isChanged={isNameChanged}
						setIsChanged={setIsNameChanged}
					/>

					<OptionPicker.Menu
						icon={optionListAlt}
						label={__('Show as', 'eightshift-forms')}
						value={selectShowAs || 'select'}
						options={globalManifest.showAsMap.options}
						disabled={isOptionDisabled(getAttrKey('selectShowAs', attributes, manifest), selectDisabledOptions)}
						onChange={(value) => setAttributes({ [getAttrKey('selectShowAs', attributes, manifest)]: value === 'select' ? '' : value })}
					inline
					/>

					<div className='esf:flex esf:flex-col esf:gap-4'>
						<Toggle
							icon={optionList}
							label={__('Allow selecting multiple items', 'eightshift-forms')}
							checked={selectIsMultiple}
							onChange={(value) => {
								setAttributes({ [getAttrKey('selectIsMultiple', attributes, manifest)]: value });
								setAttributes({ [getAttrKey('selectMaxCount', attributes, manifest)]: undefined });
								setAttributes({ [getAttrKey('selectMinCount', attributes, manifest)]: undefined });
							}}
							disabled={isOptionDisabled(getAttrKey('selectIsMultiple', attributes, manifest), selectDisabledOptions)}
						/>

						<Toggle
							icon={search}
							label={__('Allow searching options', 'eightshift-forms')}
							checked={selectUseSearch}
							onChange={(value) => setAttributes({ [getAttrKey('selectUseSearch', attributes, manifest)]: value })}
							disabled={isOptionDisabled(getAttrKey('selectUseSearch', attributes, manifest), selectDisabledOptions)}
						/>
					</div>

					<div className='esf:flex esf:flex-col esf:gap-4'>
						<FieldOptionsVisibility
							{...props('field', attributes, {
								fieldDisabledOptions: selectDisabledOptions,
							})}
						/>

						<Toggle
							icon={none}
							label={__('Disabled', 'eightshift-forms')}
							checked={selectIsDisabled}
							onChange={(value) => setAttributes({ [getAttrKey('selectIsDisabled', attributes, manifest)]: value })}
							disabled={isOptionDisabled(getAttrKey('selectIsDisabled', attributes, manifest), selectDisabledOptions)}
						/>
					</div>
				</Panel>
			</TabPanel>

			<TabPanel>
				<Panel>
					<FieldOptions
						{...props('field', attributes, {
							fieldDisabledOptions: selectDisabledOptions,
						})}
						additionalControls={(hasLabel) => {
							if (!hasLabel || selectShowAs !== '' || selectUseLabelAsPlaceholder) {
								return null;
							}

							return (
								<Input.Text
									actions={<HelpTooltip>{__('Shown when the field is empty', 'eightshift-forms')}</HelpTooltip>}
									icon={fieldPlaceholder}
									label={__('Placeholder', 'eightshift-forms')}
									value={selectPlaceholder}
									onChange={(value) => setAttributes({ [getAttrKey('selectPlaceholder', attributes, manifest)]: value })}
									disabled={isOptionDisabled(getAttrKey('selectPlaceholder', attributes, manifest), selectDisabledOptions)}
								/>
							);
						}}
						additionalControlsInner={(hasLabel) => {
							if (!hasLabel || selectShowAs !== '') {
								return null;
							}

							return (
								<Toggle
									icon={buttonGhost}
									label={__('Show as placeholder', 'eightshift-forms')}
									checked={selectUseLabelAsPlaceholder}
									onChange={(value) => {
										if (value) {
											setAttributes({
												[getAttrKey('selectPlaceholder', attributes, manifest)]: undefined,
												[getAttrKey('selectUseLabelAsPlaceholder', attributes, manifest)]: value,
											});
										} else {
											setAttributes({ [getAttrKey('selectUseLabelAsPlaceholder', attributes, manifest)]: value });
										}
									}}
								/>
							);
						}}
					/>

					<FieldOptionsMore
						{...props('field', attributes, {
							fieldDisabledOptions: selectDisabledOptions,
						})}
					/>
				</Panel>
			</TabPanel>

			<TabPanel>
				<Panel>
					<FieldOptionsLayout
						{...props('field', attributes, {
							fieldDisabledOptions: selectDisabledOptions,
						})}
					/>
				</Panel>
			</TabPanel>

			<TabPanel>
				<Panel>
					<Toggle
						icon={requiredAlt}
						label={__('Required', 'eightshift-forms')}
						checked={selectIsRequired}
						onChange={(value) => setAttributes({ [getAttrKey('selectIsRequired', attributes, manifest)]: value })}
						disabled={isOptionDisabled(getAttrKey('selectIsRequired', attributes, manifest), selectDisabledOptions)}
					/>

					{selectIsMultiple && (
						<div className='esf:flex esf:flex-col esf:gap-4'>
							<Input.Number
								icon={chevronRight}
								label={__('Min. selected options', 'eightshift-forms')}
								value={selectMinCount}
								onChange={(value) => setAttributes({ [getAttrKey('selectMinCount', attributes, manifest)]: value })}
								min={options.selectMinCount.min}
								step={options.selectMinCount.step}
								disabled={isOptionDisabled(getAttrKey('selectMinCount', attributes, manifest), selectDisabledOptions)}
								fixedWidth={4}
								inline
							/>

							<Input.Number
								icon={chevronLeft}
								label={__('Max. selected options', 'eightshift-forms')}
								value={selectMaxCount}
								onChange={(value) => setAttributes({ [getAttrKey('selectMaxCount', attributes, manifest)]: value })}
								min={options.selectMaxCount.min}
								step={options.selectMaxCount.step}
								disabled={isOptionDisabled(getAttrKey('selectMaxCount', attributes, manifest), selectDisabledOptions)}
								fixedWidth={4}
								inline
							/>
						</div>
					)}
				</Panel>
			</TabPanel>

			<TabPanel>
				<Panel>
					<ConditionalTagsOptions
						{...props('conditionalTags', attributes, {
							conditionalTagsBlockName: selectName,
							conditionalTagsIsHidden: checkAttr('selectFieldHidden', attributes, manifest),
						})}
					/>

					<ControlGroup.Section label={__('Tracking', 'eightshift-forms')}>
						<Input.Text
							icon={googleTagManager}
							label={__('GTM tracking code', 'eightshift-forms')}
							value={selectTracking}
							onChange={(value) => setAttributes({ [getAttrKey('selectTracking', attributes, manifest)]: value })}
							disabled={isOptionDisabled(getAttrKey('selectTracking', attributes, manifest), selectDisabledOptions)}
							monospaceFont
						/>
					</ControlGroup.Section>
				</Panel>
			</TabPanel>
		</Tabs>
	);
};
