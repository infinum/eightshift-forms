import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { TextareaEditor } from './components/textarea-editor';
import { TextareaOptions } from './components/textarea-options';

export const Textarea = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<TextareaOptions {...props} />
			</FormsInspectorControls>
			<TextareaEditor {...props} />
		</>
	);
};
