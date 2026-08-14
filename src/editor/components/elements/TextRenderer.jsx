/**
 * Text Renderer component.
 *
 * Renders text elements: text_logo, invoice_heading, custom_text, thank_you, terms.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { getBlockStyle } from '../../utils/styleHelpers';
import { replaceVariables, getCompanySettings } from '../../utils/variables';
import VariableHighlight from '../VariableHighlight';

/**
 * TextRenderer component.
 *
 * @param {Object}  props                 Component props.
 * @param {Object}  props.settings        Element settings.
 * @param {Object}  props.orderData       Order data for variable replacement.
 * @param {Object}  props.documentSettings Document settings for inheritance.
 * @param {string}  props.elementType     Element type.
 * @param {string}  props.mode            Render mode: 'canvas' or 'preview'.
 * @return {JSX.Element} Rendered text element.
 */
export default function TextRenderer( {
	settings = {},
	orderData = null,
	documentSettings = {},
	elementType = 'custom_text',
	mode = 'preview',
} ) {
	const text = settings.text || '';
	const style = getBlockStyle( settings, documentSettings, elementType );

	// Apply background color.
	if ( settings.backgroundColor ) {
		style.backgroundColor = settings.backgroundColor;
	}

	// Apply padding.
	if ( settings.padding ) {
		const p = settings.padding;
		const pt = p.top || 0;
		const pr = p.right || 0;
		const pb = p.bottom || 0;
		const pl = p.left || 0;
		if ( pt || pr || pb || pl ) {
			style.padding = `${ pt }px ${ pr }px ${ pb }px ${ pl }px`;
		}
	}

	// Apply width and center/right-align the block when not full width.
	if ( settings.width && settings.width !== '100%' ) {
		style.width = settings.width;
		const alignment = settings.alignment || 'left';
		if ( alignment === 'center' ) {
			style.marginLeft = 'auto';
			style.marginRight = 'auto';
		} else if ( alignment === 'right' ) {
			style.marginLeft = 'auto';
		}
	}

	// In canvas mode, show variable highlighting
	if ( mode === 'canvas' ) {
		return (
			<div className="wpinvoice-element-preview wpinvoice-text-element" style={ style }>
				<VariableHighlight
					text={ text }
					orderData={ orderData }
					showPreview={ !! orderData }
				/>
			</div>
		);
	}

	// In preview mode, replace variables with actual values
	const processedText = replaceVariables( text, orderData, getCompanySettings() );

	return (
		<div style={ style }>
			{ processedText }
		</div>
	);
}
