import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { AirtableEditor } from './components/airtable-editor';
import { AirtableOptions } from './components/airtable-options';

export const Airtable = (props) => {
	const itemIdKey = 'airtableIntegrationId';
	const innerIdKey = 'airtableIntegrationInnerId';

	return (
		<>
			<FormsInspectorControls>
				<AirtableOptions
					{...props}
					clientId={props.clientId}
					itemIdKey={itemIdKey}
					innerIdKey={innerIdKey}
				/>
			</FormsInspectorControls>
			<AirtableEditor
				{...props}
				itemIdKey={itemIdKey}
				innerIdKey={innerIdKey}
			/>
		</>
	);
};
