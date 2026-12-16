import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { SelectEditor } from './components/select-editor';
import { SelectOptions } from './components/select-options';

export const Select = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<SelectOptions {...props} />
			</FormsInspectorControls>
			<SelectEditor {...props} />
		</>
	);
};
