import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { RadiosEditor } from './components/radios-editor';
import { RadiosOptions } from './components/radios-options';

export const Radios = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<RadiosOptions {...props} />
			</FormsInspectorControls>
			<RadiosEditor {...props} />
		</>
	);
};
