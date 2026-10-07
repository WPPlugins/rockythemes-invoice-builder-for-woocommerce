/**
 * Total element renderer.
 *
 * @package RockyThemes\WPInvoicePro
 */

import {
	getTypographyStyle,
	getMarginStyle,
	getBorderStyle,
	getJustifyConfig,
	formatCurrency,
	SAMPLE_ORDER,
} from '../../utils/styleHelpers';
import { replaceVariables, getCompanySettings } from '../../utils/variables';
import VariableHighlight from '../VariableHighlight';

/**
 * TotalRenderer component.
 *
 * @param {Object}  props                 Component props.
 * @param {Object}  props.settings        Element settings.
 * @param {Object}  props.orderData       Order data for values.
 * @param {Object}  props.documentSettings Document settings for inheritance.
 * @param {string}  props.elementType     Element type.
 * @param {string}  props.mode            Render mode: 'canvas' or 'preview'.
 * @return {JSX.Element} Rendered total element.
 */
export default function TotalRenderer( {
	settings = {},
	orderData = null,
	documentSettings = {},
	elementType = 'total',
	mode = 'preview',
} ) {
	const order = orderData || SAMPLE_ORDER;
	const currency = order.currency || SAMPLE_ORDER.currency;
	const total = order.total ?? SAMPLE_ORDER.total;

	const typography = getTypographyStyle( settings, documentSettings, elementType );

	const fontSize = settings.fontSize || documentSettings?.defaultFontSize || 18;
	const fontWeight = settings.fontWeight || 'bold';
	const bgColor = settings.backgroundColor || '#f0f0f0';

	const { isJustifyFull, effectiveAlignment, labelStyle, valueStyle } = getJustifyConfig( settings );

	// Border (per-side). Defaults to none. Spread last so it wins.
	const border = getBorderStyle( {
		width: settings.borderWidth || { top: 0, right: 0, bottom: 0, left: 0 },
		style: settings.borderStyle || 'solid',
		color: settings.borderColor || '#000000',
		radius: settings.borderRadius || 0,
	} );

	const tableStyle = {
		width: '100%',
		borderCollapse: 'separate',
		borderSpacing: 0,
		...typography,
		fontSize: `${ fontSize }px`,
		fontWeight,
		backgroundColor: bgColor,
		...getMarginStyle( settings.margin ),
		...border,
	};

	// Value-only overrides. An unset property inherits the element typography.
	const valueTypoStyle = {};
	if ( settings.valueFontSize ) {
		valueTypoStyle.fontSize = `${ settings.valueFontSize }px`;
	}
	if ( settings.valueFontWeight ) {
		valueTypoStyle.fontWeight = settings.valueFontWeight;
	}
	if ( settings.valueColor ) {
		valueTypoStyle.color = settings.valueColor;
	}

	const label = settings.label || 'Total:';
	const formattedValue = formatCurrency( total, currency );

	const labelContent = mode === 'canvas' ? (
		<VariableHighlight
			text={ label }
			orderData={ orderData }
			showPreview={ !! orderData }
		/>
	) : (
		replaceVariables( label, order, getCompanySettings() )
	);

	// Justify Full puts the label left and the value right in a two-column table.
	if ( isJustifyFull ) {
		return (
			<table className="wpinvoice-element-preview wpinvoice-total-element" style={ tableStyle }>
				<tbody>
					<tr>
						<td style={ { textAlign: 'left', padding: '10px 12px', width: '100%' } }>
							<span className="label">
								{ labelContent }
							</span>
						</td>
						<td style={ { textAlign: 'right', padding: '10px 12px', whiteSpace: 'nowrap' } }>
							<span className="value" style={ valueTypoStyle }>
								{ formattedValue }
							</span>
						</td>
					</tr>
				</tbody>
			</table>
		);
	}

	return (
		<table className="wpinvoice-element-preview wpinvoice-total-element" style={ tableStyle }>
			<tbody>
				<tr>
					<td style={ { textAlign: effectiveAlignment, padding: '2px 8px' } }>
						<span className="label" style={ labelStyle }>
							{ labelContent }
						</span>
						{ ' ' }
						<span className="value" style={ { ...valueStyle, ...valueTypoStyle } }>
							{ formattedValue }
						</span>
					</td>
				</tr>
			</tbody>
		</table>
	);
}
