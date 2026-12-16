import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import { checkAttr, getAttrKey, props } from '@eightshift/frontend-libs-tailwind/scripts';
import { Input, Panel, Toggle, ControlGroup, Tab, TabList, Tabs, TabPanel, OptionPicker } from '@eightshift/ui-components';
import { buttonGhost, checks, chevronLeft, chevronRight, codeVariable, design, fieldPlaceholder, googleTagManager, moreH, multiple, none, requiredAlt, search, sliders, tag, titleGeneric } from '@eightshift/ui-components/icons';
import { FieldOptions, FieldOptionsMore, FieldOptionsLayout, FieldOptionsVisibility } from '../../field/components/field-options';
import { isOptionDisabled, NameField } from '../../utils';
import { ConditionalTagsOptions } from '../../conditional-tags/components/conditional-tags-options';
import { HelpTooltip } from '../../../assets/scripts/help-tooltip';
import manifest from '../manifest.json';

export const CountryOptions = (attributes) => {
	const { options } = manifest;

	const { setAttributes } = attributes;

	const [isNameChanged, setIsNameChanged] = useState(false);

	const countryName = checkAttr('countryName', attributes, manifest);
	const countryIsDisabled = checkAttr('countryIsDisabled', attributes, manifest);
	const countryIsRequired = checkAttr('countryIsRequired', attributes, manifest);
	const countryTracking = checkAttr('countryTracking', attributes, manifest);
	const countryDisabledOptions = checkAttr('countryDisabledOptions', attributes, manifest);
	const countryUseSearch = checkAttr('countryUseSearch', attributes, manifest);
	const countryPlaceholder = checkAttr('countryPlaceholder', attributes, manifest);
	const countryUseLabelAsPlaceholder = checkAttr('countryUseLabelAsPlaceholder', attributes, manifest);
	const countryValueType = checkAttr('countryValueType', attributes, manifest);
	const countryIsMultiple = checkAttr('countryIsMultiple', attributes, manifest);
	const countryMinCount = checkAttr('countryMinCount', attributes, manifest);
	const countryMaxCount = checkAttr('countryMaxCount', attributes, manifest);
	const countryValue = checkAttr('countryValue', attributes, manifest);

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
						value={countryName}
						attribute={getAttrKey('countryName', attributes, manifest)}
						disabledOptions={countryDisabledOptions}
						setAttributes={setAttributes}
						type={'country'}
						isChanged={isNameChanged}
						setIsChanged={setIsNameChanged}
					/>

					<Input.Text
						icon={titleGeneric}
						label={__('Initial value', 'eightshift-forms')}
						value={countryValue}
						onChange={(value) => setAttributes({ [getAttrKey('countryValue', attributes, manifest)]: value })}
						disabled={isOptionDisabled(getAttrKey('countryValue', attributes, manifest), countryDisabledOptions)}
						placeholder={__('country code, e.g. "hr"', 'eightshift-forms')}
						actions={
							<HelpTooltip>
								{__('Separate multiple country codes with a comma.', 'eightshift-forms')}
								<br />
								<br />
								{__("If geolocation is enabled, it will be preselected based on the user's location.", 'eightshift-forms')}
							</HelpTooltip>
						}
						monospaceFont
					/>

					<div className='esf:flex esf:flex-col esf:gap-4'>
						<Toggle
							icon={multiple}
							label={__('Select multiple items', 'eightshift-forms')}
							checked={countryIsMultiple}
							onChange={(value) => {
								setAttributes({ [getAttrKey('countryIsMultiple', attributes, manifest)]: value });
							}}
							disabled={isOptionDisabled(getAttrKey('countryIsMultiple', attributes, manifest), countryDisabledOptions)}
						/>

						<Toggle
							icon={search}
							label={__('Allow searching options', 'eightshift-forms')}
							checked={countryUseSearch}
							onChange={(value) => setAttributes({ [getAttrKey('countryUseSearch', attributes, manifest)]: value })}
							disabled={isOptionDisabled(getAttrKey('countryUseSearch', attributes, manifest), countryDisabledOptions)}
						/>
					</div>

					<div className='esf:flex esf:flex-col esf:gap-4'>
						<FieldOptionsVisibility
							{...props('field', attributes, {
								fieldDisabledOptions: countryDisabledOptions,
							})}
						/>

						<Toggle
							icon={none}
							label={__('Disabled', 'eightshift-forms')}
							checked={countryIsDisabled}
							onChange={(value) => setAttributes({ [getAttrKey('countryIsDisabled', attributes, manifest)]: value })}
							disabled={isOptionDisabled(getAttrKey('countryIsDisabled', attributes, manifest), countryDisabledOptions)}
						/>
					</div>
				</Panel>
			</TabPanel>

			<TabPanel>
				<Panel>
					<FieldOptions
						{...props('field', attributes, {
							fieldDisabledOptions: countryDisabledOptions,
						})}
						additionalControls={(hasLabel) => {
							if (!hasLabel || countryUseLabelAsPlaceholder) {
								return null;
							}

							return (
								<Input.Text
									actions={<HelpTooltip>{__('Shown when the field is empty', 'eightshift-forms')}</HelpTooltip>}
									icon={fieldPlaceholder}
									label={__('Placeholder', 'eightshift-forms')}
									value={countryPlaceholder}
									onChange={(value) => setAttributes({ [getAttrKey('countryPlaceholder', attributes, manifest)]: value })}
									disabled={isOptionDisabled(getAttrKey('countryPlaceholder', attributes, manifest), countryDisabledOptions)}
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
									checked={countryUseLabelAsPlaceholder}
									onChange={(value) => {
										if (value) {
											setAttributes({
												[getAttrKey('countryPlaceholder', attributes, manifest)]: undefined,
												[getAttrKey('countryUseLabelAsPlaceholder', attributes, manifest)]: value,
											});
										} else {
											setAttributes({ [getAttrKey('countryUseLabelAsPlaceholder', attributes, manifest)]: value });
										}
									}}
								/>
							);
						}}
					/>

					<FieldOptionsMore
						{...props('field', attributes, {
							fieldDisabledOptions: countryDisabledOptions,
						})}
					/>
				</Panel>
			</TabPanel>

			<TabPanel>
				<Panel>
					<FieldOptionsLayout
						{...props('field', attributes, {
							fieldDisabledOptions: countryDisabledOptions,
						})}
					/>
				</Panel>
			</TabPanel>

			<TabPanel>
				<Panel>
					<Toggle
						icon={requiredAlt}
						label={__('Required', 'eightshift-forms')}
						checked={countryIsRequired}
						onChange={(value) => setAttributes({ [getAttrKey('countryIsRequired', attributes, manifest)]: value })}
						disabled={isOptionDisabled(getAttrKey('countryIsRequired', attributes, manifest), countryDisabledOptions)}
					/>

					{countryIsMultiple && (
						<div className='esf:flex esf:flex-col esf:gap-4'>
							<Input.Number
								icon={chevronRight}
								label={__('Min. items', 'eightshift-forms')}
								value={countryMinCount}
								onChange={(value) => setAttributes({ [getAttrKey('countryMinCount', attributes, manifest)]: value })}
								min={options.countryMinCount.min}
								step={options.countryMinCount.step}
								disabled={isOptionDisabled(getAttrKey('countryMinCount', attributes, manifest), countryDisabledOptions)}
								inline
							/>

							<Input.Number
								icon={chevronLeft}
								label={__('Max. items', 'eightshift-forms')}
								value={countryMaxCount}
								onChange={(value) => setAttributes({ [getAttrKey('countryMaxCount', attributes, manifest)]: value })}
								min={options.countryMaxCount.min}
								step={options.countryMaxCount.step}
								disabled={isOptionDisabled(getAttrKey('countryMaxCount', attributes, manifest), countryDisabledOptions)}
								inline
							/>
						</div>
					)}
				</Panel>
			</TabPanel>

			<TabPanel>
				<Panel>
					<OptionPicker.Menu
						icon={codeVariable}
						value={countryValueType}
						onChange={(value) => setAttributes({ [getAttrKey('countryValueType', attributes, manifest)]: value })}
						label={__('Output value', 'eightshift-forms')}
						options={[
							{
								value: 'countryCode',
								label: __('Country code', 'eightshift-forms'),
								subtitle: __('Lowercase', 'eightshift-forms'),
								endIcon: <span className='esf:font-mono'>hr</span>,
							},
							{
								value: 'countryCodeUppercase',
								label: __('Country code', 'eightshift-forms'),
								subtitle: __('Uppercase', 'eightshift-forms'),
								endIcon: <span className='esf:font-mono'>HR</span>,
							},
							{
								value: 'countryName',
								label: __('Local country name', 'eightshift-forms'),
								endIcon: <span className='esf:font-mono'>{__('Hrvatska', 'eightshift-forms')}</span>,
							},
							{
								value: 'countryUnlocalizedName',
								label: __('English country name', 'eightshift-forms'),
								endIcon: <span className='esf:font-mono'>Croatia</span>,
							},
						]}
					inline
					/>

					<ConditionalTagsOptions
						{...props('conditionalTags', attributes, {
							conditionalTagsBlockName: countryName,
							conditionalTagsIsHidden: checkAttr('countryFieldHidden', attributes, manifest),
						})}
					/>

					<ControlGroup.Section label={__('Tracking', 'eighshift-forms')}>
						<Input.Text
							icon={googleTagManager}
							label={__('GTM tracking code', 'eightshift-forms')}
							placeholder={__('Enter GTM tracking code', 'eightshift-forms')}
							value={countryTracking}
							onChange={(value) => setAttributes({ [getAttrKey('countryTracking', attributes, manifest)]: value })}
							disabled={isOptionDisabled(getAttrKey('countryTracking', attributes, manifest), countryDisabledOptions)}
						/>
					</ControlGroup.Section>
				</Panel>
			</TabPanel>
		</Tabs>
	);
};
