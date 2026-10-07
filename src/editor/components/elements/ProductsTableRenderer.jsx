/**
 * Products Table Renderer component.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { getMarginStyle, getBorderStyle, getTypographyStyle, formatNumber, SAMPLE_ORDER } from '../../utils/styleHelpers';

/**
 * ProductsTableRenderer component.
 *
 * @param {Object}  props                 Component props.
 * @param {Object}  props.settings        Element settings.
 * @param {Object}  props.orderData       Order data for items.
 * @param {Object}  props.documentSettings Document settings for inheritance.
 * @param {string}  props.elementType     Element type.
 * @param {string}  props.mode            Render mode: 'canvas' or 'preview'.
 * @return {JSX.Element} Rendered products table element.
 */
export default function ProductsTableRenderer( {
	settings = {},
	orderData = null,
	documentSettings = {},
	elementType = 'products_table',
	mode = 'preview',
} ) {
	const order = orderData || SAMPLE_ORDER;
	const items = order.items || SAMPLE_ORDER.items;
	const currency = order.currency || SAMPLE_ORDER.currency;

	const bodyTypography = getTypographyStyle( settings, documentSettings, elementType );
	const fontSize = settings.fontSize || documentSettings?.defaultFontSize || 12;
	const fontFamily = settings.fontFamily || documentSettings?.defaultFontFamily || 'Arial, sans-serif';
	const fontWeight = settings.fontWeight || documentSettings?.defaultFontWeight || 'normal';
	const fontStyle = settings.fontStyle || documentSettings?.defaultFontStyle || 'normal';
	const lineHeight = settings.lineHeight || documentSettings?.defaultLineHeight || '';
	const color = settings.color || documentSettings?.defaultColor || '#333333';

	const headerFontSize = settings.headerFontSize || fontSize;
	const headerFontFamily = settings.headerFontFamily || fontFamily;
	const headerFontWeight = settings.headerFontWeight || documentSettings?.defaultFontWeight || 'bold';
	const headerFontStyle = settings.headerFontStyle || documentSettings?.defaultFontStyle || 'normal';
	const headerLineHeight = settings.headerLineHeight || documentSettings?.defaultLineHeight || '';
	const headerBg = settings.headerBackground || '#f0f0f0';
	const headerColor = settings.headerColor || documentSettings?.defaultHeadingColor || documentSettings?.defaultColor || '#333333';

	const borderColor = settings.borderColor || '#eeeeee';
	const alternateRowColor = settings.alternateRowColor || '';

	const regularPriceColor = settings.regularPriceColor || '#999999';
	const salePriceColor = settings.salePriceColor || '#e74c3c';

	// Heading border defaults to a 1px solid bottom line. An empty color falls back to the row border color.
	const headingBorderColor = settings.headingBorderColor || borderColor;
	const hb = getBorderStyle( {
		width: settings.headingBorderWidth || { top: 0, right: 0, bottom: 1, left: 0 },
		style: settings.headingBorderStyle || 'solid',
		color: headingBorderColor,
		radius: settings.headingBorderRadius || 0,
	} );

	// Top and bottom borders go on every th. Left, right and the outer radii only on the first and last cell.
	const baseTh = {
		padding: '10px 12px',
		textAlign: 'left',
		backgroundColor: headerBg,
		color: headerColor,
		fontWeight: headerFontWeight,
		fontStyle: headerFontStyle,
		fontSize: headerFontSize ? `${ headerFontSize }px` : undefined,
		fontFamily: headerFontFamily,
		...( headerLineHeight ? { lineHeight: headerLineHeight } : {} ),
		...( hb.borderTop ? { borderTop: hb.borderTop } : {} ),
		...( hb.borderBottom ? { borderBottom: hb.borderBottom } : {} ),
	};
	const firstEdgeTh = {
		...( hb.borderLeft ? { borderLeft: hb.borderLeft } : {} ),
		...( hb.borderRadius ? { borderTopLeftRadius: hb.borderRadius, borderBottomLeftRadius: hb.borderRadius } : {} ),
	};
	const lastEdgeTh = {
		...( hb.borderRight ? { borderRight: hb.borderRight } : {} ),
		...( hb.borderRadius ? { borderTopRightRadius: hb.borderRadius, borderBottomRightRadius: hb.borderRadius } : {} ),
	};

	// Built as a list so the first and last cells are known for the edge borders.
	const headerCells = [
		{ key: 'item', label: 'Item', align: 'left' },
		...( settings.showSku ? [ { key: 'sku', label: 'SKU', align: 'left' } ] : [] ),
		{ key: 'qty', label: 'Qty', align: 'center' },
		...( ! settings.hidePrices
			? [
					{ key: 'price', label: 'Price', align: 'right' },
					{ key: 'total', label: 'Total', align: 'right' },
				]
			: [] ),
	];
	const lastHeaderIdx = headerCells.length - 1;

	// The last row drops the bottom border, so the table does not end with a line.
	const tdStyle = {
		padding: '10px 12px',
		borderBottom: `1px solid ${ borderColor }`,
		color,
		...( lineHeight ? { lineHeight } : {} ),
	};
	const tdStyleLast = {
		padding: '10px 12px',
		color,
		...( lineHeight ? { lineHeight } : {} ),
	};

	// border-collapse: separate with zero spacing, so the heading cells can render a radius.
	const tableStyle = {
		width: '100%',
		borderCollapse: 'separate',
		borderSpacing: 0,
		fontSize: `${ fontSize }px`,
		fontFamily,
		fontWeight,
		fontStyle,
		...( lineHeight ? { lineHeight } : {} ),
	};

	// The outer table border lives on the wrapper so radius and clipping work.
	const tableBorder = getBorderStyle( {
		width: settings.tableBorderWidth || { top: 0, right: 0, bottom: 0, left: 0 },
		style: settings.tableBorderStyle || 'solid',
		color: settings.tableBorderColor || '#cccccc',
		radius: settings.tableBorderRadius || 0,
	} );

	const containerStyle = {
		...getMarginStyle( settings.margin ),
		...tableBorder,
		...( Object.keys( tableBorder ).length ? { boxSizing: 'border-box' } : {} ),
		...( tableBorder.borderRadius ? { overflow: 'hidden' } : {} ),
	};

	const getRowStyle = ( index ) => {
		if ( alternateRowColor && index % 2 === 1 ) {
			return { backgroundColor: alternateRowColor };
		}
		return {};
	};

	const getTd = ( index ) => ( index === items.length - 1 ? tdStyleLast : tdStyle );

	return (
		<div className="wpinvoice-element-preview wpinvoice-table-element" style={ containerStyle }>
			<table style={ tableStyle }>
				<thead>
					<tr>
						{ headerCells.map( ( cell, i ) => (
							<th
								key={ cell.key }
								style={ {
									...baseTh,
									textAlign: cell.align,
									...( i === 0 ? firstEdgeTh : {} ),
									...( i === lastHeaderIdx ? lastEdgeTh : {} ),
								} }
							>
								{ cell.label }
							</th>
						) ) }
					</tr>
				</thead>
				<tbody>
					{ items.map( ( item, index ) => (
						<tr key={ index } style={ getRowStyle( index ) }>
							<td style={ getTd( index ) }>
								<div style={ { display: 'flex', alignItems: 'center', gap: '10px' } }>
									{ settings.showImage && item.image && (
										<img
											src={ item.image }
											alt={ item.name }
											style={ {
												width: '60px',
												height: '60px',
												objectFit: 'cover',
												borderRadius: '4px',
												flexShrink: 0,
											} }
										/>
									) }
									<span>{ item.name }</span>
								</div>
							</td>
							{ settings.showSku && <td style={ getTd( index ) }>{ item.sku || '' }</td> }
							<td style={ { ...getTd( index ), textAlign: 'center' } }><span className="wpinvoice-qty-x">x</span>{ item.quantity }</td>
							{ ! settings.hidePrices && (
								<td style={ { ...getTd( index ), textAlign: 'right' } }>
									{ settings.showSalePrice && item.on_sale ? (
										<div>
											<div style={ { textDecoration: 'line-through', color: regularPriceColor, fontSize: '0.9em' } }>
												{ currency }{ formatNumber( item.regular_price ) }
											</div>
											<div style={ { color: salePriceColor, fontWeight: '600' } }>
												{ currency }{ formatNumber( item.sale_price ) }
											</div>
										</div>
									) : (
										<>{ currency }{ formatNumber( item.price ) }</>
									) }
								</td>
							) }
							{ ! settings.hidePrices && (
								<td style={ { ...getTd( index ), textAlign: 'right' } }>
									{ currency }{ formatNumber( item.total ) }
								</td>
							) }
						</tr>
					) ) }
				</tbody>
			</table>
		</div>
	);
}
