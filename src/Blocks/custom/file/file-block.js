import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { FileEditor } from './components/file-editor';
import { FileOptions } from './components/file-options';

export const File = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<FileOptions {...props} />
			</FormsInspectorControls>
			<FileEditor {...props} />
		</>
	);
};
