import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { RatingEditor } from './components/rating-editor';
import { RatingOptions } from './components/rating-options';

export const Rating = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<RatingOptions {...props} />
			</FormsInspectorControls>
			<RatingEditor {...props} />
		</>
	);
};
