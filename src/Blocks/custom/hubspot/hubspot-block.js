import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { HubspotEditor } from './components/hubspot-editor';
import { HubspotOptions } from './components/hubspot-options';

export const Hubspot = (props) => {
	const itemIdKey = 'hubspotIntegrationId';

	return (
		<>
			<FormsInspectorControls>
				<HubspotOptions
					{...props}
					clientId={props.clientId}
					itemIdKey={itemIdKey}
				/>
			</FormsInspectorControls>
			<HubspotEditor
				{...props}
				itemIdKey={itemIdKey}
			/>
		</>
	);
};
