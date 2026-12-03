import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { CheckboxEditor } from './components/checkbox-editor';
import { CheckboxOptions } from './components/checkbox-options';

export const Checkbox = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<CheckboxOptions {...props} />
			</FormsInspectorControls>
			<CheckboxEditor {...props} />
		</>
	);
};
