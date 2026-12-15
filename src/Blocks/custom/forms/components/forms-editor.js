import { checkAttr } from '@eightshift/frontend-libs-tailwind/scripts';
import { form, globeAnchor } from '@eightshift/ui-components/icons';
import { __ } from '@wordpress/i18n';
import { FormEditButton } from '../../../components/utils';
import { ControlGroup, RichLabel, BaseControl } from '@eightshift/ui-components';
import { unescapeHTML, upperFirst } from '@eightshift/ui-components/utilities';
import { useBlockProps } from '@wordpress/block-editor';
import manifest from '../manifest.json';

export const FormsEditor = ({ attributes, preview }) => {
	const { isGeoPreview } = preview;

	const blockProps = useBlockProps({
		className: 'esf-ui-scope es:css-reset esf:p-8 esf:font-sans',
	});

	const formsFormGeolocationAlternatives = checkAttr('formsFormGeolocationAlternatives', attributes, manifest);
	const formsFormPostIdRaw = checkAttr('formsFormPostIdRaw', attributes, manifest);
	const formsFormPostId = checkAttr('formsFormPostId', attributes, manifest);

	if (formsFormPostId?.length < 1) {
		return (
			<div {...blockProps}>
				<div className='esf:flex esf:flex-col esf:gap-4 esf:max-w-sm'>
					<ControlGroup.Item
						centered
						className='esf:min-h-36 esf:py-4!'
						variant='primary'
					>
						<span className='esf:text-xs esf:font-stretch-110% esf:font-normal!'>{__('Eightshift Forms', 'eightshift-forms')}</span>
					</ControlGroup.Item>

					<ControlGroup.Item centered>{__('Select a form in the block options', 'eightshift-forms')}</ControlGroup.Item>
				</div>
			</div>
		);
	}

	const formId = formsFormPostIdRaw?.id ?? formsFormPostIdRaw?.value;

	return (
		<div {...blockProps}>
			<div className='esf:flex esf:flex-col esf:gap-4 esf:max-w-sm'>
				<ControlGroup.Item
					centered
					className='esf:min-h-36 esf:py-4!'
					variant='primary'
				>
					<span className='esf:text-xs esf:font-stretch-110% esf:font-normal!'>{__('Eightshift Forms', 'eightshift-forms')}</span>
				</ControlGroup.Item>

				<ControlGroup.Item centered>
					<BaseControl
						icon={form}
						label={unescapeHTML(formsFormPostIdRaw?.label)}
						subtitle={upperFirst(unescapeHTML(formsFormPostIdRaw?.metadata))}
						className='esf:w-fill'
						labelClassName='esf:text-black esf:mr-8'
						inline
					>
						<FormEditButton formId={formId} />
					</BaseControl>
				</ControlGroup.Item>

				<ControlGroup.Item
					hidden={!isGeoPreview}
					centered
				>
					<RichLabel
						icon={globeAnchor}
						label={__('Original form', 'eightshift-forms')}
						subtitle={__('Geolocation', 'eightshift-forms')}
					/>
				</ControlGroup.Item>
			</div>

			{!(!isGeoPreview || formsFormGeolocationAlternatives?.length < 1) && (
				<ControlGroup.Section
					label={__('Geolocation alternatives', 'eightshift-forms')}
					className='esf:max-w-sm'
				>
					{formsFormGeolocationAlternatives.map((item, index) => {
						return (
							<ControlGroup.Item
								key={index}
							>
								<BaseControl
									icon={form}
									label={`${item?.form?.label} (${item?.form?.metadata})`}
									subtitle={<span className='esf:font-mono'>{item.geoLocation.join(', ')}</span>}
									inline
								>
									<FormEditButton formId={item?.form?.id ?? item?.form?.value} />
								</BaseControl>
							</ControlGroup.Item>
						);
					})}
				</ControlGroup.Section>
			)}
		</div>
	);
};
