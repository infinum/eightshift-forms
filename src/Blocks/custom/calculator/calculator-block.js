import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { CalculatorEditor } from './components/calculator-editor';
import { CalculatorOptions } from './components/calculator-options';

export const Calculator = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<CalculatorOptions {...props} />
			</FormsInspectorControls>
			<CalculatorEditor {...props} />
		</>
	);
};
