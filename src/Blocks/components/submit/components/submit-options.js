import { __ } from '@wordpress/i18n';
import { googleTagManager, none, sliders, tag, design, moreH } from '@eightshift/ui-components/icons';
import { checkAttr, getAttrKey, props } from '@eightshift/frontend-libs-tailwind/scripts';
import { FieldOptionsMore, FieldOptionsLayout, FieldOptionsVisibility } from '../../field/components/field-options';
import { isOptionDisabled } from './../../utils';
import { Panel, Input, Toggle, Tab, TabList, Tabs, TabPanel, ControlGroup } from '@eightshift/ui-components';
import manifest from '../manifest.json';

export const SubmitOptions = (attributes) => {
	const { setAttributes } = attributes;

	const submitValue = checkAttr('submitValue', attributes, manifest);
	const submitIsDisabled = checkAttr('submitIsDisabled', attributes, manifest);
	const submitTracking = checkAttr('submitTracking', attributes, manifest);
	const submitDisabledOptions = checkAttr('submitDisabledOptions', attributes, manifest);

	return (
		<>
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
						icon={moreH}
						label={__('Advanced', 'eightshift-forms')}
					/>
				</TabList>

				<TabPanel>
					<Panel>
						<div className='esf:flex esf:flex-col esf:gap-4'>
							<FieldOptionsVisibility
								{...props('field', attributes, {
									fieldDisabledOptions: submitDisabledOptions,
								})}
							/>

							<Toggle
								icon={none}
								label={__('Disabled', 'eightshift-forms')}
								checked={submitIsDisabled}
								onChange={(value) => setAttributes({ [getAttrKey('submitIsDisabled', attributes, manifest)]: value })}
								disabled={isOptionDisabled(getAttrKey('submitIsDisabled', attributes, manifest), submitDisabledOptions)}
							/>
						</div>
					</Panel>
				</TabPanel>

				<TabPanel>
					<Panel>
						<Input.Text
							icon={tag}
							label={__('Label', 'eightshift-forms')}
							value={submitValue}
							onChange={(value) => setAttributes({ [getAttrKey('submitValue', attributes, manifest)]: value })}
							disabled={isOptionDisabled(getAttrKey('submitValue', attributes, manifest), submitDisabledOptions)}
						/>

						<FieldOptionsMore
							{...props('field', attributes, {
								fieldDisabledOptions: submitDisabledOptions,
							})}
						/>
					</Panel>
				</TabPanel>

				<TabPanel>
					<Panel>
						<FieldOptionsLayout
							{...props('field', attributes, {
								fieldDisabledOptions: submitDisabledOptions,
							})}
						/>
					</Panel>
				</TabPanel>

				<TabPanel>
					<Panel>
						<ControlGroup.Section label={__('Tracking', 'eightshift-forms')}>
							<Input.Text
								icon={googleTagManager}
								label={__('GTM tracking code', 'eightshift-forms')}
								value={submitTracking}
								onChange={(value) => setAttributes({ [getAttrKey('submitTracking', attributes, manifest)]: value })}
								disabled={isOptionDisabled(getAttrKey('submitTracking', attributes, manifest), submitDisabledOptions)}
								monospaceFont
							/>
						</ControlGroup.Section>
					</Panel>
				</TabPanel>
			</Tabs>
		</>
	);
};
