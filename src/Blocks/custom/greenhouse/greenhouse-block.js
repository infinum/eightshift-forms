import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { GreenhouseEditor } from './components/greenhouse-editor';
import { GreenhouseOptions } from './components/greenhouse-options';

export const Greenhouse = (props) => {
	const itemIdKey = 'greenhouseIntegrationId';

	return (
		<>
			<FormsInspectorControls>
				<GreenhouseOptions
					{...props}
					clientId={props.clientId}
					itemIdKey={itemIdKey}
				/>
			</FormsInspectorControls>
			<GreenhouseEditor
				{...props}
				itemIdKey={itemIdKey}
			/>
		</>
	);
};
