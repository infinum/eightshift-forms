import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { CheckboxesEditor } from './components/checkboxes-editor';
import { CheckboxesOptions } from './components/checkboxes-options';

export const Checkboxes = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<CheckboxesOptions {...props} />
			</FormsInspectorControls>
			<CheckboxesEditor {...props} />
		</>
	);
};
