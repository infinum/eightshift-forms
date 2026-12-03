import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { NationbuilderEditor } from './components/nationbuilder-editor';
import { NationbuilderOptions } from './components/nationbuilder-options';

export const Nationbuilder = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<NationbuilderOptions {...props} />
			</FormsInspectorControls>
			<NationbuilderEditor {...props} />
		</>
	);
};
