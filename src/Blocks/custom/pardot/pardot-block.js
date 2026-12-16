import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { PardotEditor } from './components/pardot-editor';
import { PardotOptions } from './components/pardot-options';

export const Pardot = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<PardotOptions {...props} />
			</FormsInspectorControls>
			<PardotEditor {...props} />
		</>
	);
};
