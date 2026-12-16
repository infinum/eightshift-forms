import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { PaycekEditor } from './components/paycek-editor';
import { PaycekOptions } from './components/paycek-options';

export const Paycek = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<PaycekOptions {...props} />
			</FormsInspectorControls>
			<PaycekEditor {...props} />
		</>
	);
};
