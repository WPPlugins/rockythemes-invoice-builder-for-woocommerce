/**
 * Customer Details Renderer component.
 *
 * Renders customer billing/shipping details.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { getBlockStyle, SAMPLE_ORDER } from '../../utils/styleHelpers';
import { replaceVariables, getCompanySettings } from '../../utils/variables';
import VariableHighlight from '../VariableHighlight';

/**
 * CustomerDetailsRenderer component.
 *
 * @param {Object}  props                 Component props.
 * @param {Object}  props.settings        Element settings.
 * @param {Object}  props.orderData       Order data for customer info.
 * @param {Object}  props.documentSettings Document settings for inheritance.
 * @param {string}  props.elementType     Element type.
 * @param {string}  props.mode            Render mode: 'canvas' or 'preview'.
 * @return {JSX.Element} Rendered customer details element.
 */
export default function CustomerDetailsRenderer( {
	settings = {},
	orderData = null,
	documentSettings = {},
	elementType = 'customer_details',
	mode = 'preview',
} ) {
	// Use real order data if available, otherwise sample
	const order = orderData || SAMPLE_ORDER;
	const isShipping = elementType === 'customer_shipping';
	// The shipping element falls back to the billing address when the order has no
	// separate shipping address (e.g. the customer shipped to billing).
	const shippingData = order.shipping_address || SAMPLE_ORDER.shipping_address || {};
	const hasShippingAddress = !! ( shippingData.address_1 || shippingData.address_2 );
	const rawData = isShipping && hasShippingAddress
		? shippingData
		: ( order.customer || SAMPLE_ORDER.customer );
	// Normalize: shipping_address has first_name/last_name, customer has name
	const customer = {
		...rawData,
		name: rawData.name || [ rawData.first_name, rawData.last_name ].filter( Boolean ).join( ' ' ),
	};

	// Get styles
	const style = getBlockStyle( settings, documentSettings, elementType );

	// Display field toggles
	const showLabel = settings.showLabel !== false;
	const showName = settings.showName !== false;
	const showAddress = settings.showAddress !== false;
	const showCity = settings.showCity !== false;
	const showCountry = settings.showCountry !== false;

	// Label - only render if showLabel is true AND label is not empty
	const label = settings.label && settings.label.trim() !== '' ? settings.label : '';

	// Render label content based on mode
	const renderLabelContent = () => {
		if ( ! showLabel || ! label ) {
			return null;
		}
		const content = mode === 'canvas' ? (
			<VariableHighlight
				text={ label }
				orderData={ orderData }
				showPreview={ !! orderData }
			/>
		) : (
			replaceVariables( label, order, getCompanySettings() )
		);
		return <><strong>{ content }</strong><br /></>;
	};

	return (
		<div className="wpinvoice-element-preview wpinvoice-customer-element" style={ style }>
			{ renderLabelContent() }
			{ showName && customer.name && (
				<>{ customer.name }<br /></>
			) }
			{ showAddress && (
				<>
					{ customer.address_1 && <>{ customer.address_1 }<br /></> }
					{ customer.address_2 && <>{ customer.address_2 }<br /></> }
				</>
			) }
			{ showCity && ( customer.city || customer.state || customer.postcode ) && (
				<>{ [ customer.city, customer.state, customer.postcode ].filter( Boolean ).join( ', ' ) }<br /></>
			) }
			{ showCountry && customer.country && (
				<>{ customer.country }</>
			) }
		</div>
	);
}
