import { useEffect } from 'react';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import { select, useSelect, dispatch } from '@wordpress/data';
import { props } from '@eightshift/frontend-libs-tailwind/scripts';
import { BaseControl, OptionPicker, RichLabel, Button, ControlGroup, Panel, Modal, ButtonGroup, Tabs, TabList, Tab, TabPanel, Popover, HStack, PromptPopover } from '@eightshift/ui-components';
import { data, formAlt, loopMode, reset, swap, warning, moreH, treeAlt2, help, plusCircleFill, trashAlt } from '@eightshift/ui-components/icons';
import { updateIntegrationBlocks, resetInnerBlocks, syncIntegrationBlocks, clearTransientCache, SettingsButton, LocationsButton } from '../../utils';
import { getRestUrlByType } from '../../form/assets/state-init';
import { FORMS_STORE_NAME } from './../../../assets/scripts/store';
import { StepMultiflowOptions } from '../../step/components/step-multiflow-options';
import { toast } from 'sonner';

export const IntegrationsOptions = ({ block, attributes, setAttributes, clientId, itemId, itemIdKey, innerId, innerIdKey }) => {
	const postId = select('core/editor').getCurrentPostId();

	// Check if form selector has inner blocks.
	const hasInnerBlocks = useSelect((select) => {
		const blocks = select('core/block-editor').getBlock(clientId);

		return blocks?.innerBlocks.length !== 0;
	});

	const [formItems, setFormItems] = useState([]);
	const [formInnerItems, setFormInnerItems] = useState([]);
	const [isModalOpen, setModalOpen] = useState(select(FORMS_STORE_NAME).getIsSyncDialogOpen());
	const [modalContent] = useState(select(FORMS_STORE_NAME).getSyncDialog());

	useEffect(() => {
		apiFetch({
			path: getRestUrlByType('prefixIntegrationItems', block, true),
		}).then((response) => {
			if (response.code === 200) {
				setFormItems(response.data.integrationItems);
			}
		});

		if (innerIdKey && itemId) {
			apiFetch({
				path: `${getRestUrlByType('prefixIntegrationItemsInner', block, true)}?id=${itemId}`,
			}).then((response) => {
				if (response.code === 200) {
					setFormInnerItems(response.data.integrationItems);
				}
			});
		}
	}, [itemId, block, innerIdKey]);

	const SyncModal = () => {
		const added = modalContent?.added ?? [];
		const removed = modalContent?.removed ?? [];
		const replaced = modalContent?.replaced ?? [];
		const changed = modalContent?.changed ?? [];

		return (
			<Modal
				title={__('Sync results', 'eightshift-forms')}
				onOpenChange={(open) => {
					setModalOpen(open);
					dispatch(FORMS_STORE_NAME).setIsSyncDialogOpen(open);
				}}
				open={isModalOpen}
			>
				{!(added.length < 1) && (
					<div className='esf:flex esf:flex-col esf:gap-4'>
						<ControlGroup.Item
							className='es-uic-theme-green'
							centered
							variant='primary'
						>
							<RichLabel
								icon={plusCircleFill}
								label={__('Added fields', 'eightshift-forms')}
							/>
						</ControlGroup.Item>

						{added.map((item, i) => (
							<ControlGroup.Item
								key={i}
								centered
								className='esf:min-h-36 esf:py-4!'
							>
								{item}
							</ControlGroup.Item>
						))}
					</div>
				)}

				{!(removed.length < 1) && (
					<div className='esf:flex esf:flex-col esf:gap-4'>
						<ControlGroup.Item
							className='es-uic-theme-orange'
							centered
							variant='primary'
						>
							<RichLabel
								icon={trashAlt}
								label={__('Removed fields', 'eightshift-forms')}
							/>
						</ControlGroup.Item>

						{removed.map((item, i) => (
							<ControlGroup.Item
								key={i}
								centered
								className='esf:min-h-36 esf:py-4!'
							>
								{item}
							</ControlGroup.Item>
						))}
					</div>
				)}

				{!(replaced.length < 1) && (
					<div className='esf:flex esf:flex-col esf:gap-4'>
						<ControlGroup.Item
							className='es-uic-theme-blue'
							centered
							variant='primary'
						>
							<RichLabel
								icon={swap}
								label={__('Replaced fields', 'eightshift-forms')}
							/>
						</ControlGroup.Item>

						{replaced.map((item, i) => (
							<ControlGroup.Item
								key={i}
								centered
								className='esf:min-h-36 esf:py-4!'
							>
								{item}
							</ControlGroup.Item>
						))}
					</div>
				)}

				{!(changed.length < 1) && (
					<div className='esf:flex esf:flex-col esf:gap-4'>
						<ControlGroup.Item
							className='es-uic-theme-yellow'
							centered
							variant='primary'
						>
							<RichLabel
								icon={swap}
								label={__('Updated fields', 'eightshift-forms')}
							/>
						</ControlGroup.Item>

						{changed.map((item, i) => (
							<ControlGroup.Item
								key={i}
								centered
								className='esf:min-h-36 esf:py-4!'
							>
								<code>{Object.keys(item)[0]}</code>: {Object.values(item)[0].join(', ')}
							</ControlGroup.Item>
						))}
					</div>
				)}
			</Modal>
		);
	};

	const hasSecondLevelSelection = innerIdKey && itemId;

	return (
		<>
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
						<OptionPicker.Select
							label={hasSecondLevelSelection ? __('Form group', 'eightshift-forms') : __('Form', 'eightshift-forms')}
							aria-label={!hasSecondLevelSelection && __('Form to display', 'eightshift-forms')}
							value={itemId}
							options={formItems}
							onChange={(value) => {
								// On clear action.
								if (!value) {
									resetInnerBlocks(clientId);
									setAttributes({ [itemIdKey]: undefined });
									setAttributes({ [innerIdKey]: undefined });
								} else {
									if (innerIdKey) {
										resetInnerBlocks(clientId);
										setAttributes({ [itemIdKey]: value.toString() });
										setAttributes({ [innerIdKey]: undefined });
									} else {
										updateIntegrationBlocks(clientId, postId, block, value.toString());
										setAttributes({ [itemIdKey]: value.toString() });
									}
								}
							}}
							simpleValue
							searchable
							clearable
						/>

						<OptionPicker.Select
							hidden={!hasSecondLevelSelection}
							label={__('Form', 'eightshift-forms')}
							value={innerId}
							options={formInnerItems}
							onChange={(value) => {
								// On clear action.
								if (!value) {
									setAttributes({ [innerIdKey]: undefined });
								} else {
									updateIntegrationBlocks(clientId, postId, block, itemId, value.toString());
									setAttributes({ [innerIdKey]: value.toString() });
								}
							}}
							simpleValue
							searchable
							clearable
						/>

						<ButtonGroup>
							<SettingsButton />
							<LocationsButton />
						</ButtonGroup>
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
						<div className='esf:flex esf:flex-col esf:gap-4'>
							{hasInnerBlocks && (
								<BaseControl
									icon={data}
									label={__('Integration data', 'eightshift-forms')}
									inline
								>
									<ButtonGroup>
										<Popover.WithTrigger
											triggerButtonLabel={__('Clear cache', 'eightshift-forms')}
											className='esf:max-w-xs esf:p-16'
										>
											<RichLabel
												icon={help}
												label={__('Clear integration cache?', 'eightshift-forms')}
												subtitle={__('Integration data is cached to improve editor performance. If a form has been updated, cache should be cleared, followed by a sync.', 'eightshift-forms')}
												iconClassName='esf:self-start!'
											/>

											<HStack className='esf:justify-end esf:mt-20'>
												<Button
													slot='close'
													type='ghost'
												>
													{__('Cancel', 'eightshift-forms')}
												</Button>

												<Button
													type='primary'
													onClick={() => {
														// Sync integration blocks.
														clearTransientCache(block).then((msg) => toast.success(msg));
													}}
													slot='close'
												>
													{__('Clear', 'eightshift-forms')}
												</Button>
											</HStack>
										</Popover.WithTrigger>

										<Popover.WithTrigger
											triggerButtonLabel={__('Sync', 'eightshift-forms')}
											className='esf:max-w-xs esf:p-16'
										>
											<RichLabel
												icon={loopMode}
												label={__('Re-sync integration?', 'eightshift-forms')}
												subtitle={__('Unsaved changes will be lost', 'eightshift-forms')}
												iconClassName='esf:self-start!'
											/>

											<HStack className='esf:justify-end esf:mt-20'>
												<Button
													slot='close'
													type='ghost'
												>
													{__('Cancel', 'eightshift-forms')}
												</Button>

												<Button
													type='primary'
													onClick={() => {
														// Sync integration blocks.
														syncIntegrationBlocks(clientId, postId).then((val) => {
															if (val?.status === 'error') {
																toast.error(val?.message);
															} else if (val?.update) {
																toast.success(__('Sync complete!', 'eightshift-forms'), {
																	action: {
																		label: __('View changes', 'eightshift-forms'),
																		onClick: () => {
																			setModalOpen(true);
																			dispatch(FORMS_STORE_NAME).setIsSyncDialogOpen(true);
																		},
																	},
																	actionButtonStyle: {
																		borderRadius: '0.75rem',
																	},
																	duration: 6000,
																});
															} else {
																toast.info(__('Nothing synced, form is up-to-date', 'eightshift-forms'));
															}
														});
													}}
													slot='close'
												>
													{__('Sync', 'eightshift-forms')}
												</Button>
											</HStack>
										</Popover.WithTrigger>
									</ButtonGroup>
								</BaseControl>
							)}

							<ControlGroup.Item
								className='es-uic-theme-orange'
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
						</div>
					</Panel>
				</TabPanel>
			</Tabs>

			<SyncModal />
		</>
	);
};
