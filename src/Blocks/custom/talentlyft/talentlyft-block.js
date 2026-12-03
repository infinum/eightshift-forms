import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { TalentlyftEditor } from './components/talentlyft-editor';
import { TalentlyftOptions } from './components/talentlyft-options';

export const Talentlyft = (props) => {
	const itemIdKey = 'talentlyftIntegrationId';

	return (
		<>
			<FormsInspectorControls>
				<TalentlyftOptions
					{...props}
					clientId={props.clientId}
					itemIdKey={itemIdKey}
				/>
			</FormsInspectorControls>
			<TalentlyftEditor
				{...props}
				itemIdKey={itemIdKey}
			/>
		</>
	);
};
