import { useId } from '@wordpress/element';
import { BaseControl } from '@eightshift/ui-components';
import { clsx } from '@eightshift/ui-components/utilities';

// Keep a native numeric field's string value (including the empty value) in block attributes.
export const StringValueInput = ({ type, label, icon, inline, className, value, onChange, disabled, placeholder, monospaceFont, min }) => {
	const labelId = useId();

	return (
		<BaseControl
			icon={icon}
			label={<span id={labelId}>{label}</span>}
			inline={inline}
		>
			<input
				type={type}
				aria-labelledby={labelId}
				min={min}
				value={value ?? ''}
				onChange={(event) => onChange(event.target.value)}
				disabled={disabled}
				placeholder={placeholder || undefined}
				className={clsx('esf:w-full esf:min-w-0 esf:h-32 esf:rounded-md esf:border esf:border-current/20 esf:bg-transparent esf:px-8 esf:text-sm esf:disabled:opacity-50', monospaceFont && 'esf:font-mono', className)}
			/>
		</BaseControl>
	);
};
