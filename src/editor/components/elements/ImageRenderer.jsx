/**
 * Image and logo renderer.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { getMarginStyle } from '../../utils/styleHelpers';

/**
 * ImageRenderer component.
 *
 * @param {Object}  props                 Component props.
 * @param {Object}  props.settings        Element settings.
 * @param {string}  props.elementType     Element type ('logo' or 'image').
 * @param {string}  props.mode            Render mode: 'canvas' or 'preview'.
 * @return {JSX.Element} Rendered image element.
 */
export default function ImageRenderer( {
	settings = {},
	elementType = 'image',
	mode = 'preview',
} ) {
	// For logo elements, fall back to the company logo from Settings.
	let imageUrl = settings.imageUrl || '';
	if ( ! imageUrl && elementType === 'logo' ) {
		imageUrl = window.wpinvoiceProEditor?.companySettings?.companyLogoUrl
			|| window.wpinvoiceDocView?.companySettings?.companyLogoUrl
			|| window.wpinvoicePreview?.companySettings?.companyLogoUrl
			|| '';
	}

	const hasImage = imageUrl && imageUrl.length > 0;

	// The placeholder shows on the editor canvas only.
	if ( ! hasImage && mode !== 'canvas' ) {
		return null;
	}
	const maxWidth = settings.maxWidth || ( elementType === 'logo' ? 200 : 300 );
	const alignment = settings.alignment || ( elementType === 'logo' ? 'left' : 'center' );

	const containerStyle = {
		textAlign: alignment,
		...getMarginStyle( settings.margin ),
	};

	// Pinned inline so a theme's global img rule (Tailwind's display: block) cannot undo the alignment on the customer viewer.
	const imageStyle = {
		display: 'inline',
		verticalAlign: 'baseline',
		maxWidth,
		height: 'auto',
	};

	const placeholderStyle = {
		display: 'inline-block',
		padding: elementType === 'logo' ? '15px 30px' : '20px 40px',
		background: '#f5f5f5',
		border: '1px dashed #ccc',
		maxWidth,
	};

	const imageContent = hasImage ? (
		<img
			src={ imageUrl }
			alt={ elementType === 'logo' ? 'Logo' : 'Image' }
			style={ imageStyle }
		/>
	) : (
		<div
			className={ `wpinvoice-${ elementType }-placeholder` }
			style={ placeholderStyle }
		>
			<span className="dashicons dashicons-format-image"></span>
			<span>{ elementType === 'logo' ? 'Logo' : 'Image' }</span>
		</div>
	);

	if ( elementType === 'logo' && settings.imageLink && hasImage ) {
		return (
			<div
				className={ `wpinvoice-element-preview wpinvoice-${ elementType }-element` }
				style={ containerStyle }
			>
				<a href={ settings.imageLink } target="_blank" rel="noopener noreferrer">
					{ imageContent }
				</a>
			</div>
		);
	}

	return (
		<div
			className={ `wpinvoice-element-preview wpinvoice-${ elementType }-element` }
			style={ containerStyle }
		>
			{ imageContent }
		</div>
	);
}
