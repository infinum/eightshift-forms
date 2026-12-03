import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { WorkableEditor } from './components/workable-editor';
import { WorkableOptions } from './components/workable-options';

export const Workable = (props) => {
	const itemIdKey = 'workableIntegrationId';

	return (
		<>
			<FormsInspectorControls>
				<WorkableOptions
					{...props}
					clientId={props.clientId}
					itemIdKey={itemIdKey}
				/>
			</FormsInspectorControls>
			<WorkableEditor
				{...props}
				itemIdKey={itemIdKey}
			/>
		</>
	);
};
