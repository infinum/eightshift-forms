import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { SelectOptionEditor } from './components/select-option-editor';
import { SelectOptionOptions } from './components/select-option-options';

export const SelectOption = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<SelectOptionOptions {...props} />
			</FormsInspectorControls>
			<SelectOptionEditor {...props} />
		</>
	);
};
