import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { GoodbitsEditor } from './components/goodbits-editor';
import { GoodbitsOptions } from './components/goodbits-options';

export const Goodbits = (props) => {
	const itemIdKey = 'goodbitsIntegrationId';

	return (
		<>
			<FormsInspectorControls>
				<GoodbitsOptions
					{...props}
					clientId={props.clientId}
					itemIdKey={itemIdKey}
				/>
			</FormsInspectorControls>
			<GoodbitsEditor
				{...props}
				itemIdKey={itemIdKey}
			/>
		</>
	);
};
