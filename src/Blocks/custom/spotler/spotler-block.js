import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { SpotlerEditor } from './components/spotler-editor';
import { SpotlerOptions } from './components/spotler-options';

export const Spotler = (props) => {
	const itemIdKey = 'spotlerIntegrationId';

	return (
		<>
			<FormsInspectorControls>
				<SpotlerOptions
					{...props}
					clientId={props.clientId}
					itemIdKey={itemIdKey}
				/>
			</FormsInspectorControls>
			<SpotlerEditor
				{...props}
				itemIdKey={itemIdKey}
			/>
		</>
	);
};
