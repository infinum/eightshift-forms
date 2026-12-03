import { __ } from '@wordpress/i18n';
import { Popover } from '@eightshift/ui-components';
import { help } from '@eightshift/ui-components/icons';
import { clsx } from '@eightshift/ui-components/utilities';

export const HelpTooltip = ({ children, icon = help, hidden = false, className }) => {
	if (!children || hidden) {
		return null;
	}

	return (
		<Popover.WithTrigger
			triggerButtonIcon={icon}
			triggerButtonProps={{
				type: 'ghost',
				'aria-label': __('Help', 'eightshift-forms'),
				className: 'esf:size-24!',
			}}
			className={clsx('esf:p-12! esf:max-w-240', className)}
		>
			{children}
		</Popover.WithTrigger>
	);
};
