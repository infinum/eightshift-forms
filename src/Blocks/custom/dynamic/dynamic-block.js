import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { DynamicEditor } from './components/dynamic-editor';
import { DynamicOptions } from './components/dynamic-options';

export const Dynamic = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<DynamicOptions {...props} />
			</FormsInspectorControls>
			<DynamicEditor {...props} />
		</>
	);
};
