import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { PipedriveEditor } from './components/pipedrive-editor';
import { PipedriveOptions } from './components/pipedrive-options';

export const Pipedrive = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<PipedriveOptions {...props} />
			</FormsInspectorControls>
			<PipedriveEditor {...props} />
		</>
	);
};
