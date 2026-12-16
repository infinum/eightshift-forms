import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { CorvusEditor } from './components/corvus-editor';
import { CorvusOptions } from './components/corvus-options';

export const Corvus = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<CorvusOptions {...props} />
			</FormsInspectorControls>
			<CorvusEditor {...props} />
		</>
	);
};
