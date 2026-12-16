import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { InputEditor } from './components/input-editor';
import { InputOptions } from './components/input-options';

export const Input = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<InputOptions {...props} />
			</FormsInspectorControls>
			<InputEditor {...props} />
		</>
	);
};
