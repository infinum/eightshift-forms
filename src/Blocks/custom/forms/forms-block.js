import { useState } from '@wordpress/element';
import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { FormsEditor } from './components/forms-editor';
import { FormsOptions } from './components/forms-options';

export const Forms = (props) => {
	const [isGeoPreview, setIsGeoPreview] = useState(false);

	return (
		<>
			<FormsInspectorControls>
				<FormsOptions
					{...props}
					preview={{
						isGeoPreview: isGeoPreview,
						setIsGeoPreview: setIsGeoPreview,
					}}
				/>
			</FormsInspectorControls>
			<FormsEditor
				{...props}
				preview={{
					isGeoPreview: isGeoPreview,
					setIsGeoPreview: setIsGeoPreview,
				}}
			/>
		</>
	);
};
