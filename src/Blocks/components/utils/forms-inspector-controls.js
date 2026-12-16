import { InspectorControls } from '@wordpress/block-editor';
import { useLayoutEffect, useRef, useState } from '@wordpress/element';
import { PortalProvider } from '@eightshift/ui-components';

const FormsInspectorScope = ({ children }) => {
	const scopeRef = useRef(null);
	const [portalElement, setPortalElement] = useState(null);

	useLayoutEffect(() => {
		// Use the slot's document rather than assuming it shares the editor canvas document.
		const ownerDocument = scopeRef.current.ownerDocument;
		const container = ownerDocument.createElement('div');
		container.className = 'esf-ui-scope es:css-reset';
		ownerDocument.body.appendChild(container);
		setPortalElement(container);

		return () => container.remove();
	}, []);

	return (
		<div className='esf-ui-scope es:css-reset' ref={scopeRef}>
			<PortalProvider portalElement={portalElement}>{children}</PortalProvider>
		</div>
	);
};

export const FormsInspectorControls = ({ children, ...props }) => (
	<InspectorControls {...props}>
		<FormsInspectorScope>{children}</FormsInspectorScope>
	</InspectorControls>
);
