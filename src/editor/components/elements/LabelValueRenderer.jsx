/**
 * Label Value Renderer component.
 *
 * Renders label-value elements: invoice_number, issue_date, due_date,
 * payment_method, subtotal, tax, discount, shipping, fees.
 *
 * @package RockyThemes\WPInvoicePro
 */

import {
	getTableStyle,
	getJustifyConfig,
	formatNumber,
	formatCurrency,
	formatDate,
	getValueFromDataSource,
	SAMPLE_ORDER,
} from '../../utils/styleHelpers';
import { getDataSource, getValueFormatting } from '../../utils/schemaLoader';
import { replaceVariables, getCompanySettings } from '../../utils/variables';
import VariableHighlight from '../VariableHighlight';

/**
 * LabelValueRenderer component.
 *
 * @param {Object}  props                 Component props.
 * @param {Object}  props.settings        Element settings.
 * @param {Object}  props.orderData       Order data for values.
 * @param {Object}  props.documentSettings Document settings for inheritance.
 * @param {string}  props.elementType     Element type.
 * @param {string}  props.mode            Render mode: 'canvas' or 'preview'.
 * @return {JSX.Element} Rendered label-value element.
 */
export default function LabelValueRenderer( {
	settings = {},
	orderData = null,
	documentSettings = {},
	elementType = 'subtotal',
	mode = 'preview',
	isRealOrder = false,
} ) {
	const order = orderData || SAMPLE_ORDER;
	const currency = order.currency || SAMPLE_ORDER.currency;

	// Get styles
	const tableStyle = getTableStyle( settings, documentSettings, elementType );
	const { isJustifyFull, effectiveAlignment, labelStyle, valueStyle } = getJustifyConfig( settings );

	// Get value from data source
	const templateType = window.wpinvoiceProEditor?.templateType || 'invoice';
	const dataSource = getDataSource( elementType, templateType );
	const valueFormatting = getValueFormatting( elementType );
	let rawValue = getValueFromDataSource( order, dataSource );

	// Special handling for date elements — always use order data or today.
	if ( valueFormatting?.type === 'date' ) {
		const today = new Date().toISOString().split( 'T' )[ 0 ];

		if ( elementType === 'due_date' ) {
			const daysAfter = settings.daysAfterIssue ?? 30;
			const issueDate = order.date_created || today;
			const issueDateObj = new Date( issueDate );
			issueDateObj.setDate( issueDateObj.getDate() + daysAfter );
			rawValue = issueDateObj.toISOString().split( 'T' )[ 0 ];
		} else if ( elementType === 'issue_date' ) {
			rawValue = order.date_created || today;
		} else if ( elementType === 'payment_date' ) {
			rawValue = order.date_paid || today;
		}
	}

	// Format value based on type
	let formattedValue = '';
	if ( valueFormatting ) {
		if ( valueFormatting.type === 'currency' ) {
			formattedValue = formatCurrency( rawValue || 0, currency, {
				prefix: valueFormatting.prefix || '',
				freeText: valueFormatting.freeText,
			} );
		} else if ( valueFormatting.type === 'date' ) {
			const dateFormat = settings.dateFormat || 'MM/DD/YYYY';
			formattedValue = formatDate( rawValue, dateFormat );
		} else {
			formattedValue = rawValue || '';
		}

		// Apply bold formatting
		if ( valueFormatting.bold ) {
			formattedValue = <strong>{ formattedValue }</strong>;
		}
	} else {
		// Default: just show the raw value
		formattedValue = rawValue !== null ? String( rawValue ) : '';
	}

	const label = settings.label ?? 'Label:';
	const hasLabel = label.trim() !== '';

	// Render label content based on mode
	const labelContent = hasLabel ? (
		mode === 'canvas' ? (
			<VariableHighlight
				text={ label }
				orderData={ orderData }
				showPreview={ !! orderData }
			/>
		) : (
			replaceVariables( label, order, getCompanySettings() )
		)
	) : null;

	// Justify Full: two-column layout with label left, value right
	if ( isJustifyFull ) {
		return (
			<table
				className="wpinvoice-element-preview wpinvoice-label-value-element"
				style={ tableStyle }
			>
				<tbody>
					<tr>
						{ hasLabel && (
							<td style={ { textAlign: 'left', padding: '3px 0', width: '100%' } }>
								<span className="label">
									{ labelContent }
								</span>
							</td>
						) }
						<td style={ { textAlign: hasLabel ? 'right' : effectiveAlignment, padding: '3px 0', whiteSpace: 'nowrap' } }>
							<span className="value">
								{ formattedValue }
							</span>
						</td>
					</tr>
				</tbody>
			</table>
		);
	}

	return (
		<table
			className={ `wpinvoice-element-preview wpinvoice-label-value-element${ mode === 'canvas' ? '' : '' }` }
			style={ tableStyle }
		>
			<tbody>
				<tr>
					<td style={ { textAlign: effectiveAlignment, padding: '3px 0' } }>
						{ hasLabel && (
							<>
								<span className="label" style={ labelStyle }>
									{ labelContent }
								</span>
								{ ' ' }
							</>
						) }
						<span className="value" style={ valueStyle }>
							{ formattedValue }
						</span>
					</td>
				</tr>
			</tbody>
		</table>
	);
}
