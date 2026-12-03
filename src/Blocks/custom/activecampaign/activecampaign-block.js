import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { ActivecampaignEditor } from './components/activecampaign-editor';
import { ActivecampaignOptions } from './components/activecampaign-options';

export const Activecampaign = (props) => {
	const itemIdKey = 'activeCampaignIntegrationId';

	return (
		<>
			<FormsInspectorControls>
				<ActivecampaignOptions
					{...props}
					clientId={props.clientId}
					itemIdKey={itemIdKey}
				/>
			</FormsInspectorControls>
			<ActivecampaignEditor
				{...props}
				itemIdKey={itemIdKey}
			/>
		</>
	);
};
