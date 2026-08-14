/**
 * Divider Renderer component.
 *
 * Renders horizontal line separator.
 *
 * @package RockyThemes\WPInvoicePro
 */

/**
 * DividerRenderer component.
 *
 * @param {Object}  props             Component props.
 * @param {Object}  props.settings    Element settings.
 * @param {string}  props.elementType Element type.
 * @param {string}  props.mode        Render mode: 'canvas' or 'preview'.
 * @return {JSX.Element} Rendered divider element.
 */
export default function DividerRenderer( {
	settings = {},
	elementType = 'divider',
	mode = 'preview',
} ) {
	// Parse width - can be "100%", "50%", "200px", or just "200"
	let width = settings.width || '100%';
	if ( ! isNaN( width ) ) {
		width = `${ width }px`;
	}

	// Get alignment margins
	const alignment = settings.alignment || 'center';
	let marginLeft = 'auto';
	let marginRight = 'auto';

	if ( alignment === 'left' ) {
		marginLeft = '0';
		marginRight = 'auto';
	} else if ( alignment === 'right' ) {
		marginLeft = 'auto';
		marginRight = '0';
	}

	const style = {
		border: 'none',
		borderTopStyle: settings.style || settings.dividerStyle || 'solid',
		borderTopColor: settings.color || '#dddddd',
		borderTopWidth: `${ settings.thickness || 1 }px`,
		width,
		marginLeft,
		marginRight,
		marginTop: `${ settings.margin?.top || 10 }px`,
		marginBottom: `${ settings.margin?.bottom || 10 }px`,
	};

	return (
		<hr className="wpinvoice-element-preview wpinvoice-divider-element" style={ style } />
	);
}
