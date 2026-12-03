import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { SubmitEditor } from './components/submit-editor';
import { SubmitOptions } from './components/submit-options';

export const Submit = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<SubmitOptions {...props} />
			</FormsInspectorControls>
			<SubmitEditor {...props} />
		</>
	);
};
