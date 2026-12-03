import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { ResultOutputItemEditor } from './components/result-output-item-editor';
import { ResultOutputItemOptions } from './components/result-output-item-options';

export const ResultOutputItem = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<ResultOutputItemOptions {...props} />
			</FormsInspectorControls>
			<ResultOutputItemEditor {...props} />
		</>
	);
};
