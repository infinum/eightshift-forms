import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { MomentsEditor } from './components/moments-editor';
import { MomentsOptions } from './components/moments-options';

export const Moments = (props) => {
	const itemIdKey = 'momentsIntegrationId';

	return (
		<>
			<FormsInspectorControls>
				<MomentsOptions
					{...props}
					clientId={props.clientId}
					itemIdKey={itemIdKey}
				/>
			</FormsInspectorControls>
			<MomentsEditor
				{...props}
				itemIdKey={itemIdKey}
			/>
		</>
	);
};
