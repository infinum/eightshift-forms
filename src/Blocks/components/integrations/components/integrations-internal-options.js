import { __ } from '@wordpress/i18n';
import { select } from '@wordpress/data';
import { props } from '@eightshift/frontend-libs-tailwind/scripts';
import { BaseControl, Panel, ButtonGroup, ControlGroup, PromptPopover, Tabs, TabList, Tab, TabPanel } from '@eightshift/ui-components';
import { LocationsButton, SettingsButton, resetInnerBlocks } from '../../utils';
import { formAlt, moreH, reset, treeAlt2, warning } from '@eightshift/ui-components/icons';
import { FormOptions, FormOptionsAdvanced } from '../../../components/form/components/form-options';
import { StepMultiflowOptions } from '../../step/components/step-multiflow-options';

export const IntegrationsInternalOptions = ({ attributes, setAttributes, clientId }) => {
	const postId = select('core/editor').getCurrentPostId();

	return (
		<Tabs align='center'>
			<TabList>
				<Tab
					icon={formAlt}
					label={__('Form', 'eightshift-forms')}
				/>
				<Tab
					icon={treeAlt2}
					label={__('Multi-step/flow', 'eightshift-forms')}
				/>
				<Tab
					icon={moreH}
					label={__('Advanced', 'eightshift-forms')}
				/>
			</TabList>

			<TabPanel>
				<Panel>
					<ButtonGroup>
						<SettingsButton />
						<LocationsButton />
					</ButtonGroup>

					<FormOptions
						{...props('form', attributes, {
							setAttributes,
						})}
					/>
				</Panel>
			</TabPanel>

			<TabPanel>
				<Panel>
					<StepMultiflowOptions
						{...props('step', attributes, {
							setAttributes,
							stepMultiflowPostId: postId,
						})}
					/>
				</Panel>
			</TabPanel>

			<TabPanel>
				<Panel>
					<FormOptionsAdvanced
						{...props('form', attributes, {
							setAttributes,
						})}
					/>

					<ControlGroup.Item
						className='es-uic-theme-orange'
						standalone
						variant='raised'
					>
						<BaseControl
							icon={warning}
							label={__('Danger zone', 'eightshift-forms')}
							inline
						>
							<PromptPopover
								triggerButtonLabel={__('Reset form', 'eightshift-forms')}
								triggerButtonIcon={reset}
								triggerButtonProps={{ type: 'primary', className: 'esf:grow' }}
								wrapperClassName='es-uic-theme-orange'
								icon={reset}
								label={__('Reset form?', 'eightshift-forms')}
								subtitle={__('Current configuration will be deleted.', 'eightshift-forms')}
								primaryLabel={__('Reset', 'eightshift-forms')}
								secondaryLabel={__('Cancel', 'eightshift-forms')}
								onPrimary={(close) => {
									close();
									resetInnerBlocks(clientId, true);
								}}
							/>
						</BaseControl>
					</ControlGroup.Item>
				</Panel>
			</TabPanel>
		</Tabs>
	);
};
