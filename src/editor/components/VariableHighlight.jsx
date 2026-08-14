/**
 * Variable Highlight Component.
 *
 * Renders text with variable placeholders highlighted.
 *
 * @package WPInvoicePro
 */

import { parseTextWithVariables, getVariableValue, getCompanySettings } from '../utils/variables';

/**
 * VariableHighlight component.
 *
 * @param {Object}  props             Component props.
 * @param {string}  props.text        Text containing variables.
 * @param {Object}  props.orderData   Order data for preview values.
 * @param {boolean} props.showPreview Whether to show preview values instead of variable names.
 * @return {JSX.Element} VariableHighlight component.
 */
export default function VariableHighlight( { text, orderData, showPreview = false } ) {
    if ( ! text ) {
        return null;
    }

    const segments = parseTextWithVariables( text );
    const companySettings = getCompanySettings();

    // If no segments or no variables, return plain text.
    if ( segments.length === 0 ) {
        return <>{ text }</>;
    }

    const hasAnyVariables = segments.some( ( s ) => s.isVariable );
    if ( ! hasAnyVariables ) {
        return <>{ text }</>;
    }

    return (
        <>
            { segments.map( ( segment, index ) => {
                if ( ! segment.isVariable ) {
                    return <span key={ index }>{ segment.text }</span>;
                }

                // Get preview value if available.
                const previewValue = showPreview
                    ? getVariableValue( segment.key, orderData, companySettings )
                    : null;

                // Show preview value or variable placeholder.
                // Use truthy check because getVariableValue returns '' for missing values.
                const displayText = previewValue ? previewValue : segment.text;
                const className = previewValue
                    ? 'wpinvoice-variable-highlight wpinvoice-variable-preview'
                    : 'wpinvoice-variable-highlight';

                return (
                    <span
                        key={ index }
                        className={ className }
                        title={ previewValue ? segment.text : segment.key }
                    >
                        { displayText }
                    </span>
                );
            } ) }
        </>
    );
}
