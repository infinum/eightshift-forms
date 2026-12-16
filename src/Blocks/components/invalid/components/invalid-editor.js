import { warningFill } from '@eightshift/ui-components/icons';
import { getUtilsIcons } from '../../form/assets/state-init';
import { ControlGroup, RichLabel } from '@eightshift/ui-components';
import { JsxSvg } from '@eightshift/ui-components/icons';

export const InvalidEditor = ({ icon, heading, text }) => {
	const utilsIcon = getUtilsIcons(icon);

	return (
		<div className='es:css-reset esf:p-8 esf:font-sans'>
			<ControlGroup.Item
				standalone
				centered
			>
				<RichLabel
					icon={utilsIcon ? <JsxSvg svg={utilsIcon} /> : (icon ?? warningFill)}
					label={heading}
					subtitle={text}
				/>
			</ControlGroup.Item>
		</div>
	);
};
