import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { DateEditor } from './components/date-editor';
import { DateOptions } from './components/date-options';

export const Date = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<DateOptions {...props} />
			</FormsInspectorControls>
			<DateEditor {...props} />
		</>
	);
};
