import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { CountryEditor } from './components/country-editor';
import { CountryOptions } from './components/country-options';

export const Country = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<CountryOptions {...props} />
			</FormsInspectorControls>
			<CountryEditor {...props} />
		</>
	);
};
