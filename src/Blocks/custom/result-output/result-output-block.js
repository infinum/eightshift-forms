import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { ResultOutputEditor } from './components/result-output-editor';
import { ResultOutputOptions } from './components/result-output-options';

export const ResultOutput = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<ResultOutputOptions {...props} />
			</FormsInspectorControls>
			<ResultOutputEditor {...props} />
		</>
	);
};
