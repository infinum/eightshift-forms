import { SettingsButton, GlobalSettingsButton } from '../../../components/utils';
import { ButtonGroup, Panel } from '@eightshift/ui-components';

export const FormSelectorOptions = () => {
	return (
		<Panel>
			<ButtonGroup>
				<SettingsButton />
				<GlobalSettingsButton />
			</ButtonGroup>
		</Panel>
	);
};
