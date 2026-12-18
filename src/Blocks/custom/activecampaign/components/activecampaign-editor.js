import { checkAttr } from '@eightshift/frontend-libs-tailwind/scripts';
import { IntegrationsEditor } from '../../../components/integrations/components/integrations-editor';
import manifest from '../manifest.json';

export const ActivecampaignEditor = ({ attributes, setAttributes, itemIdKey, clientId }) => {
	return (
		<IntegrationsEditor
			clientId={clientId}
			itemId={checkAttr(itemIdKey, attributes, manifest)}
			attributes={attributes}
			setAttributes={setAttributes}
		/>
	);
};
