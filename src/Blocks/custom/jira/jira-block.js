import { FormsInspectorControls } from '../../components/utils/forms-inspector-controls';
import { JiraEditor } from './components/jira-editor';
import { JiraOptions } from './components/jira-options';

export const Jira = (props) => {
	return (
		<>
			<FormsInspectorControls>
				<JiraOptions {...props} />
			</FormsInspectorControls>
			<JiraEditor {...props} />
		</>
	);
};
