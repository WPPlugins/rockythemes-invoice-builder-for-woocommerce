/**
 * Columns Renderer component.
 *
 * Renders multi-column container layout.
 * This is used for Preview mode. Canvas has its own ColumnsRenderer with drag-drop.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { Fragment } from '@wordpress/element';

import { getMarginStyle, getBorderStyle, getBlockWidthStyle } from '../../utils/styleHelpers';
import { renderElement } from '../../utils/elementRenderer';
import useImageDimensions from '../../hooks/useImageDimensions';

/**
 * Single Column component with image dimension loading.
 *
 * @param {Object} props Component props.
 * @param {number} props.width Column width percentage.
 * @param {Object} props.colSettings Column settings.
 * @param {Array}  props.elements Column elements.
 * @param {Object} props.orderData Order data.
 * @param {Object} props.documentSettings Document settings.
 * @param {string} props.mode Render mode.
 * @return {JSX.Element} Column component.
 */
function Column( { width, colSettings, elements, orderData, documentSettings, mode } ) {
	const bgImageUrl = colSettings.backgroundImage || '';
	const bgDimensions = useImageDimensions( bgImageUrl );

	const colPadding = colSettings.padding || { top: 0, right: 0, bottom: 0, left: 0 };

	const bgPosX = colSettings.backgroundPositionX ?? 0;
	const bgPosY = colSettings.backgroundPositionY ?? 0;
	const bgScale = colSettings.backgroundWidth ?? 100;

	// Calculate background size based on original image dimensions and scale
	let backgroundSizeValue = 'auto';
	if ( bgDimensions && bgScale !== 100 ) {
		const scaledWidth = Math.round( bgDimensions.width * bgScale / 100 );
		backgroundSizeValue = `${ scaledWidth }px auto`;
	}

	// Build border styles from per-side borderWidth
	const borderW = colSettings.borderWidth || { top: 0, right: 0, bottom: 0, left: 0 };
	const borderColor = colSettings.borderColor || '#000000';
	const borderStyle = colSettings.borderStyle || 'solid';
	const borderRadius = colSettings.borderRadius ?? 0;

	// Equal-height columns: the <td> itself carries ALL column visuals
	// (background, border, radius, padding) — the cell is the only box that
	// spans the full row height, so the painted columns match the editor
	// canvas, which stretches columns via flexbox. The gap lives in dedicated
	// spacer cells (see below).
	//
	// The cell width MUST be a plain percentage — no calc(). Chromium ignores
	// calc() with mixed units on table cells/cols (treated as auto, which
	// under table-layout:fixed falls back to an equal split — the "column
	// widths reset in Preview" bug). Plain W% + px spacers over-constrain the
	// row by exactly the total gap, and browsers shrink the percentage columns
	// proportionally — matching the canvas formula W% × (100% − total gap).

	// border/background/padding are always explicit even when unset: the
	// preview renders inside the wp-admin document, and inline styles only
	// beat admin td rules for properties actually set.
	const columnStyle = {
		width: `${ width }%`,
		verticalAlign: 'top',
		boxSizing: 'border-box',
		paddingTop: `${ colPadding.top || 0 }px`,
		paddingRight: `${ colPadding.right || 0 }px`,
		paddingBottom: `${ colPadding.bottom || 0 }px`,
		paddingLeft: `${ colPadding.left || 0 }px`,
		backgroundColor: colSettings.backgroundColor || 'transparent',
		backgroundImage: bgImageUrl ? `url(${ bgImageUrl })` : undefined,
		backgroundPosition: `calc(50% + ${ bgPosX }px) ${ bgPosY }px`,
		backgroundSize: backgroundSizeValue,
		backgroundRepeat: 'no-repeat',
		border: 'none',
		borderTop: borderW.top ? `${ borderW.top }px ${ borderStyle } ${ borderColor }` : undefined,
		borderRight: borderW.right ? `${ borderW.right }px ${ borderStyle } ${ borderColor }` : undefined,
		borderBottom: borderW.bottom ? `${ borderW.bottom }px ${ borderStyle } ${ borderColor }` : undefined,
		borderLeft: borderW.left ? `${ borderW.left }px ${ borderStyle } ${ borderColor }` : undefined,
		borderRadius: borderRadius ? `${ borderRadius }px` : undefined,
	};

	return (
		<td style={ columnStyle }>
			{ elements.map( ( el, elIndex ) => (
				<div key={ elIndex }>
					{ renderElement( el, {
						orderData,
						documentSettings,
						mode,
					} ) }
				</div>
			) ) }
		</td>
	);
}

/**
 * ColumnsRenderer component for Preview mode.
 *
 * @param {Object}  props                 Component props.
 * @param {Object}  props.settings        Element settings.
 * @param {Object}  props.orderData       Order data for nested elements.
 * @param {Object}  props.documentSettings Document settings for inheritance.
 * @param {string}  props.elementType     Element type.
 * @param {string}  props.mode            Render mode: 'canvas' or 'preview'.
 * @return {JSX.Element} Rendered columns element.
 */
export default function ColumnsRenderer( {
	settings = {},
	orderData = null,
	documentSettings = {},
	elementType = 'columns',
	mode = 'preview',
} ) {
	const columnCount = settings.columnCount || 2;
	const columnWidths = settings.columnWidths || Array( columnCount ).fill( 100 / columnCount );
	const columns = settings.columns || [];
	const columnSettings = settings.columnSettings || [];
	const columnGap = settings.columnGap ?? 20;

	// The inter-column gap is a dedicated transparent spacer cell, so the
	// colored content cells stay separated while still painting the full row
	// height (equal-height columns). Explicit resets keep admin/print CSS out.
	const spacerStyle = {
		width: `${ columnGap }px`,
		padding: 0,
		fontSize: 0,
		lineHeight: 0,
		border: 'none',
		backgroundColor: 'transparent',
	};

	const tableStyle = {
		width: '100%',
		borderCollapse: 'separate',
		borderSpacing: 0,
		tableLayout: 'fixed',
		backgroundColor: settings.backgroundColor || undefined,
		...getMarginStyle( settings.margin ),
		// Custom width (px or %) + horizontal placement; overrides the
		// margin-derived width when set (no-op at 100%).
		...getBlockWidthStyle( settings ),
		...getBorderStyle( {
			width: settings.borderWidth,
			style: settings.borderStyle || 'solid',
			color: settings.borderColor || '#cccccc',
			radius: settings.borderRadius || 0,
		} ),
	};

	return (
		<table className="wpinvoice-element-preview wpinvoice-columns-element" style={ tableStyle }>
			<tbody>
				<tr>
					{ Array.from( { length: columnCount } ).map( ( _, index ) => (
						<Fragment key={ index }>
							{ index > 0 && columnGap > 0 && <td style={ spacerStyle } /> }
							<Column
								width={ columnWidths[ index ] || ( 100 / columnCount ) }
								colSettings={ columnSettings[ index ] || {} }
								elements={ columns[ index ] || [] }
								orderData={ orderData }
								documentSettings={ documentSettings }
								mode={ mode }
							/>
						</Fragment>
					) ) }
				</tr>
			</tbody>
		</table>
	);
}

/**
 * Simple Columns preview for sidebar drag source.
 *
 * @param {Object} props          Component props.
 * @param {Object} props.settings Element settings.
 * @return {JSX.Element} Columns preview element.
 */
export function ColumnsPreview( { settings = {} } ) {
	const columnCount = settings.columnCount || 2;

	const style = {
		...getMarginStyle( settings.margin ),
	};

	return (
		<div className="wpinvoice-element-preview wpinvoice-columns-preview" style={ style }>
			<div className="wpinvoice-columns-preview-grid">
				{ Array.from( { length: columnCount } ).map( ( _, index ) => (
					<div key={ index } className="wpinvoice-columns-preview-col"></div>
				) ) }
			</div>
			<span className="wpinvoice-columns-preview-label">{ columnCount } columns</span>
		</div>
	);
}
