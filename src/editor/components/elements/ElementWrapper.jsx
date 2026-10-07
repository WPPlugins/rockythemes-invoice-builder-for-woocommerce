/**
 * Element wrapper: common margin and style handling.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { getMarginStyle } from '../../utils/styleHelpers';

/**
 * Wraps an element and applies its margin.
 *
 * @param {Object}  props           Component props.
 * @param {Object}  props.settings  Element settings.
 * @param {string}  props.className Optional CSS class.
 * @param {Object}  props.style     Additional inline styles.
 * @param {React.ReactNode} props.children  Child elements to render.
 * @return {JSX.Element} Wrapped element.
 */
export default function ElementWrapper( {
	settings = {},
	className = '',
	style = {},
	children,
} ) {
	const marginStyle = getMarginStyle( settings.margin );

	return (
		<div
			className={ `wpinvoice-element ${ className }`.trim() }
			style={ { ...marginStyle, ...style } }
		>
			{ children }
		</div>
	);
}
