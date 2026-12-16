import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { PhoneEditor } from './components/phone-editor';
import { PhoneOptions } from './components/phone-options';

export const Phone = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<PhoneOptions {...props} />
			</FormsInspectorControls>
			<PhoneEditor {...props} />
		</>
	);
};
