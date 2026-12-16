import { __ } from '@wordpress/i18n';
import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { FieldEditor } from './components/field-editor';
import { FieldOptions } from './components/field-options';
import { BaseControl, ControlGroup, Panel, Popover } from '@eightshift/ui-components';
import { form, options } from '@eightshift/ui-components/icons';

export const Field = (props) => {
	const { setAttributes, attributes, children, clientId } = props;

	return (
		<>
			<FormsInspectorControls>
				<Panel>
					<ControlGroup.Item standalone>
						<BaseControl
							icon={form}
							label={__('Eightshift Forms', 'eightshift-forms')}
							inline
						>
							<Popover.WithTrigger
								triggerButtonIcon={options}
								triggerButtonProps={{ 'aria-label': __('Field options', 'eightshift-forms') }}
								className='esf:w-xs esf:px-0! esf:pb-0! esf:pt-4!'
								showArrow
							>
								<FieldOptions
									attributes={attributes}
									setAttributes={setAttributes}
								/>
							</Popover.WithTrigger>
						</BaseControl>
					</ControlGroup.Item>
				</Panel>
			</FormsInspectorControls>
			<FieldEditor
				attributes={attributes}
				children={children}
				clientId={clientId}
			/>
		</>
	);
};
