import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { MailerEditor } from './components/mailer-editor';
import { MailerOptions } from './components/mailer-options';

export const Mailer = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<MailerOptions {...props} />
			</FormsInspectorControls>
			<MailerEditor {...props} />
		</>
	);
};
