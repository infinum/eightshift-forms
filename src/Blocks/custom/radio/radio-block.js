import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { RadioEditor } from './components/radio-editor';
import { RadioOptions } from './components/radio-options';

export const Radio = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<RadioOptions {...props} />
			</FormsInspectorControls>
			<RadioEditor {...props} />
		</>
	);
};
