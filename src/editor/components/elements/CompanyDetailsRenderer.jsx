/**
 * Company Details Renderer component.
 *
 * Renders company details with toggle fields.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { getBlockStyle } from '../../utils/styleHelpers';

/**
 * CompanyDetailsRenderer component.
 *
 * @param {Object}  props                 Component props.
 * @param {Object}  props.settings        Element settings.
 * @param {Object}  props.documentSettings Document settings for inheritance.
 * @param {string}  props.elementType     Element type.
 * @param {string}  props.mode            Render mode: 'canvas' or 'preview'.
 * @return {JSX.Element} Rendered company details element.
 */
export default function CompanyDetailsRenderer( {
	settings = {},
	documentSettings = {},
	elementType = 'company_details',
	mode = 'preview',
} ) {
	// Get company settings from localized data (editor, document viewer, or preview page)
	const companySettings = window.wpinvoiceProEditor?.companySettings
		|| window.wpinvoiceDocView?.companySettings
		|| window.wpinvoicePreview?.companySettings
		|| {};
	const {
		companyName = 'Your Company Name',
		companyAddress = '123 Business Street, Suite 100\nCity, State 12345',
		companyPhone = '(555) 123-4567',
		companyEmail = 'info@yourcompany.com',
		companyWebsite = '',
		companyTaxId = '',
	} = companySettings;

	// Toggle settings (default true for main fields, false for optional)
	const showCompanyName = settings.showCompanyName !== false;
	const showAddress = settings.showAddress !== false;
	const showPhone = settings.showPhone !== false;
	const showEmail = settings.showEmail !== false;
	const showWebsite = settings.showWebsite === true;
	const showTaxId = settings.showTaxId === true;

	// Get styles
	const style = getBlockStyle( settings, documentSettings, elementType );

	// Parse address lines
	const addressLines = companyAddress ? companyAddress.split( /\r?\n/ ) : [];

	// Label (only render if not empty)
	const label = settings.label && settings.label.trim() !== '' ? settings.label : '';

	return (
		<div className="wpinvoice-element-preview wpinvoice-company-element" style={ style }>
			{ label && (
				<div className="wpinvoice-company-label"><strong>{ label }</strong></div>
			) }
			{ showCompanyName && companyName && (
				<>{ companyName }<br /></>
			) }
			{ showAddress && addressLines.length > 0 && (
				<>
					{ addressLines.map( ( line, i ) => (
						<span key={ i }>{ line }<br /></span>
					) ) }
				</>
			) }
			{ showPhone && companyPhone && (
				<>Phone: { companyPhone }<br /></>
			) }
			{ showEmail && companyEmail && (
				<>Email: { companyEmail }<br /></>
			) }
			{ showWebsite && companyWebsite && (
				<>Website: { companyWebsite }<br /></>
			) }
			{ showTaxId && companyTaxId && (
				<>Tax ID: { companyTaxId }</>
			) }
		</div>
	);
}
