import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { StepEditor } from './components/step-editor';
import { StepOptions } from './components/step-options';

export const Step = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<StepOptions {...props} />
			</FormsInspectorControls>
			<StepEditor {...props} />
		</>
	);
};
