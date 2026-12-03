import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { MailchimpEditor } from './components/mailchimp-editor';
import { MailchimpOptions } from './components/mailchimp-options';

export const Mailchimp = (props) => {
	const itemIdKey = 'mailchimpIntegrationId';

	return (
		<>
			<FormsInspectorControls>
				<MailchimpOptions
					{...props}
					clientId={props.clientId}
					itemIdKey={itemIdKey}
				/>
			</FormsInspectorControls>
			<MailchimpEditor
				{...props}
				itemIdKey={itemIdKey}
			/>
		</>
	);
};
