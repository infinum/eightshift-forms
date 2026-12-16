import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { MailerliteEditor } from './components/mailerlite-editor';
import { MailerliteOptions } from './components/mailerlite-options';

export const Mailerlite = (props) => {
	const itemIdKey = 'mailerliteIntegrationId';

	return (
		<>
			<FormsInspectorControls>
				<MailerliteOptions
					{...props}
					clientId={props.clientId}
					itemIdKey={itemIdKey}
				/>
			</FormsInspectorControls>
			<MailerliteEditor
				{...props}
				itemIdKey={itemIdKey}
			/>
		</>
	);
};
