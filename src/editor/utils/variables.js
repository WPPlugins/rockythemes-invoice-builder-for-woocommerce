/**
 * Variable utilities for template placeholders.
 *
 * @package WPInvoicePro
 */

/**
 * Parse text and extract variable tokens.
 *
 * @param {string} text Text containing variables.
 * @return {Array} Array of variable matches with position info.
 */
export function parseVariables( text ) {
    if ( ! text ) {
        return [];
    }

    const regex = /\{([a-z_]+)\}/g;
    const matches = [];
    let match;

    while ( ( match = regex.exec( text ) ) !== null ) {
        matches.push( {
            full: match[ 0 ],      // {order_id}
            key: match[ 1 ],       // order_id
            index: match.index,
            length: match[ 0 ].length,
        } );
    }

    return matches;
}

/**
 * Check if text contains any variables.
 *
 * @param {string} text Text to check.
 * @return {boolean} True if contains variables.
 */
export function hasVariables( text ) {
    if ( ! text ) {
        return false;
    }
    return /\{[a-z_]+\}/.test( text );
}

/**
 * Format a monetary value with currency symbol.
 *
 * Uses WooCommerce currency settings when available.
 *
 * @param {number} value    The monetary value.
 * @param {Object} orderData Order data containing currency info.
 * @return {string} Formatted price string.
 */
function formatPrice( value, orderData ) {
    if ( value === null || value === undefined ) {
        return '';
    }

    const numValue = parseFloat( value );
    if ( isNaN( numValue ) ) {
        return String( value );
    }

    // Get currency settings from WooCommerce or use defaults
    const wcSettings = window.wpinvoiceProEditor?.wcSettings || {};
    const currency = orderData?.currency || wcSettings.currency || '$';
    const decimals = wcSettings.decimals ?? 2;
    const decimalSep = wcSettings.decimalSeparator || '.';
    const thousandSep = wcSettings.thousandSeparator || ',';
    const currencyPos = wcSettings.currencyPosition || 'left';

    // Format the number
    const formattedNumber = numValue
        .toFixed( decimals )
        .replace( '.', decimalSep )
        .replace( /\B(?=(\d{3})+(?!\d))/g, thousandSep );

    // Apply currency position
    switch ( currencyPos ) {
        case 'left':
            return currency + formattedNumber;
        case 'right':
            return formattedNumber + currency;
        case 'left_space':
            return currency + ' ' + formattedNumber;
        case 'right_space':
            return formattedNumber + ' ' + currency;
        default:
            return currency + formattedNumber;
    }
}

/**
 * Get value for a variable from order data.
 *
 * @param {string} key       Variable key (without braces).
 * @param {Object} orderData Order data object.
 * @param {Object} companySettings Company settings object.
 * @return {string} Variable value or null.
 */
export function getVariableValue( key, orderData, companySettings = {} ) {
    if ( ! orderData && ! companySettings ) {
        return null;
    }

    // Order variables.
    if ( orderData ) {
        switch ( key ) {
            case 'order_id':
                return orderData.number || orderData.id;
            case 'order_date':
                return orderData.date_created || orderData.dateCreated;
            case 'order_status':
                return orderData.status;
            case 'order_total':
                return formatPrice( orderData.total, orderData );
            case 'payment_method':
                return orderData.payment_method_title || orderData.payment_method || orderData.paymentMethod || '';
            case 'order_notes':
                return orderData.customer_note || orderData.customerNote || orderData.order_notes || '';

            // Customer.
            case 'customer_name':
                return orderData.customer?.name ||
                    `${ orderData.billing?.first_name || '' } ${ orderData.billing?.last_name || '' }`.trim();
            case 'customer_first_name':
                return orderData.billing?.first_name || orderData.customer?.firstName || '';
            case 'customer_last_name':
                return orderData.billing?.last_name || orderData.customer?.lastName || '';
            case 'customer_email':
                return orderData.billing?.email || orderData.customer?.email || '';
            case 'customer_phone':
                return orderData.billing?.phone || orderData.customer?.phone || '';

            // Billing.
            case 'billing_address':
                return formatAddress( orderData.billing );
            case 'billing_city':
                return orderData.billing?.city || '';
            case 'billing_state':
                return orderData.billing?.state || '';
            case 'billing_postcode':
                return orderData.billing?.postcode || '';
            case 'billing_country':
                return orderData.billing?.country || '';

            // Shipping.
            case 'shipping_address':
                return formatAddress( orderData.shipping_address || orderData.shipping );
            case 'shipping_address_1':
                return orderData.shipping_address?.address_1 || orderData.shipping?.address_1 || '';
            case 'shipping_address_2':
                return orderData.shipping_address?.address_2 || orderData.shipping?.address_2 || '';
            case 'shipping_city':
                return orderData.shipping_address?.city || orderData.shipping?.city || '';
            case 'shipping_state':
                return orderData.shipping_address?.state || orderData.shipping?.state || '';
            case 'shipping_postcode':
                return orderData.shipping_address?.postcode || orderData.shipping?.postcode || '';
            case 'shipping_country':
                return orderData.shipping_address?.country || orderData.shipping?.country || '';
        }
    }

    // Company variables (from settings).
    if ( companySettings ) {
        switch ( key ) {
            case 'company_name':
                return companySettings.companyName || '';
            case 'company_address':
                return companySettings.companyAddress || '';
            case 'company_phone':
                return companySettings.companyPhone || '';
            case 'company_email':
                return companySettings.companyEmail || '';
            case 'company_tax_id':
                return companySettings.companyTaxId || '';
            case 'company_website':
                return companySettings.companyWebsite || '';
        }
    }

    return null;
}

/**
 * Format address object into string.
 *
 * @param {Object} address Address object with address_1, city, state, postcode, country.
 * @return {string} Formatted address string.
 */
function formatAddress( address ) {
    if ( ! address ) {
        return '';
    }

    const parts = [];
    if ( address.address_1 ) {
        parts.push( address.address_1 );
    }
    if ( address.address_2 ) {
        parts.push( address.address_2 );
    }
    if ( address.city ) {
        parts.push( address.city );
    }
    if ( address.state ) {
        parts.push( address.state );
    }
    if ( address.postcode ) {
        parts.push( address.postcode );
    }
    if ( address.country ) {
        parts.push( address.country );
    }

    return parts.join( ', ' );
}

/**
 * Replace variables in text with actual values.
 *
 * @param {string} text            Text containing variables.
 * @param {Object} orderData       Order data object.
 * @param {Object} companySettings Company settings object.
 * @return {string} Text with variables replaced.
 */
export function replaceVariables( text, orderData, companySettings = {} ) {
    if ( ! text || ! hasVariables( text ) ) {
        return text;
    }

    return text.replace( /\{([a-z_]+)\}/g, ( match, key ) => {
        const value = getVariableValue( key, orderData, companySettings );
        return value !== null ? value : match;
    } );
}

/**
 * Parse text into segments (text and variables).
 *
 * @param {string} text Text to parse.
 * @return {Array} Array of segments: { text, isVariable, key }
 */
export function parseTextWithVariables( text ) {
    if ( ! text ) {
        return [];
    }

    const segments = [];
    const regex = /\{([a-z_]+)\}/g;
    let lastIndex = 0;
    let match;

    while ( ( match = regex.exec( text ) ) !== null ) {
        // Add text before variable.
        if ( match.index > lastIndex ) {
            segments.push( {
                text: text.slice( lastIndex, match.index ),
                isVariable: false,
            } );
        }

        // Add variable.
        segments.push( {
            text: match[ 0 ],
            key: match[ 1 ],
            isVariable: true,
        } );

        lastIndex = match.index + match[ 0 ].length;
    }

    // Add remaining text.
    if ( lastIndex < text.length ) {
        segments.push( {
            text: text.slice( lastIndex ),
            isVariable: false,
        } );
    }

    return segments;
}

/**
 * Get available variables from global config.
 *
 * @return {Object} Variables grouped by category.
 */
export function getAvailableVariables() {
    return window.wpinvoiceProEditor?.variables || {};
}

/**
 * Get company settings from global config.
 *
 * @return {Object} Company settings.
 */
export function getCompanySettings() {
    // Check multiple sources for company settings (editor, document viewer, preview).
    return window.wpinvoiceProEditor?.companySettings
        || window.wpinvoiceDocView?.companySettings
        || window.wpinvoicePreview?.companySettings
        || {};
}
