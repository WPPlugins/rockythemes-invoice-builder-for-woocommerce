/**
 * Element definitions and utilities.
 *
 * Defines all available invoice elements with their properties and restrictions.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { __ } from '@wordpress/i18n';
import VariableHighlight from '../components/VariableHighlight';
import {
    getElementDefinition as getSchemaElementDefinition,
    getElementLabel as getSchemaElementLabel,
    getElementIcon as getSchemaElementIcon,
    getDefaultSettings as getSchemaDefaultSettings,
} from './schemaLoader';

/**
 * Sample order data for preview when no real order is selected.
 * This should match the structure returned by the REST API.
 */
export const SAMPLE_ORDER = {
    id: 1234,
    number: '#1234',
    invoice_number: 'INV-2024-0001',
    date_created: '2024-01-15',
    date_due: '2024-02-15',
    status: 'completed',
    payment_method: 'Credit Card',
    date_paid: '2024-01-15',
    transaction_id: 'TXN-2024-001234',
    shipping_method: 'Flat Rate',
    tracking_number: '1Z999AA10123456784',
    customer: {
        name: 'John Smith',
        email: 'john.smith@example.com',
        address_1: '123 Main Street',
        address_2: 'Suite 400',
        city: 'New York',
        state: 'NY',
        postcode: '10001',
        country: 'United States',
        phone: '+1 (555) 123-4567',
    },
    shipping_address: {
        first_name: 'Jane',
        last_name: 'Smith',
        address_1: '456 Oak Avenue',
        address_2: '',
        city: 'Los Angeles',
        state: 'CA',
        postcode: '90001',
        country: 'United States',
    },
    items: [
        {
            name: 'Premium WordPress Theme',
            sku: 'WP-THEME-001',
            quantity: 1,
            price: 59.00,
            total: 59.00,
        },
        {
            name: 'Plugin License - Annual',
            sku: 'PLUGIN-ANN-002',
            quantity: 2,
            price: 29.00,
            total: 58.00,
        },
    ],
    subtotal: 117.00,
    discount: 0,
    shipping: 0,
    fees: 5.00,
    tax: 10.53,
    total: 127.53,
    currency: '$',
};

/**
 * Element definitions.
 *
 * Each element has:
 * - type: Unique identifier
 * - label: Display name
 * - icon: Dashicon class
 * - allowedSections: Array of sections where element can be placed
 * - properties: Array of editable properties
 * - defaultSettings: Default values for properties
 */
export const ELEMENT_DEFINITIONS = [
    // Header elements
    {
        type: 'logo',
        label: 'Logo',
        icon: 'dashicons-format-image',
        category: 'header',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'imageUrl', 'imageLink', 'alignment', 'maxWidth', 'margin' ],
        defaultSettings: {
            imageUrl: '',
            imageLink: window.wpinvoiceProEditor?.siteUrl || window.location.origin,
            alignment: 'left',
            maxWidth: 200,
            margin: { top: 0, right: 0, bottom: 10, left: 0 },
        },
    },
    {
        type: 'text_logo',
        label: 'Text Logo',
        icon: 'dashicons-editor-textcolor',
        category: 'header',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'text', 'alignment', 'fontSize', 'lineHeight', 'fontFamily', 'fontWeight', 'fontStyle', 'textTransform', 'letterSpacing', 'color', 'margin' ],
        defaultSettings: {
            text: 'Company Name',
            alignment: 'left',
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontWeight: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            margin: { top: 0, right: 0, bottom: 0, left: 0 },
        },
    },
    {
        type: 'invoice_heading',
        label: 'Invoice Heading',
        icon: 'dashicons-heading',
        category: 'invoice',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'text', 'alignment', 'fontSize', 'lineHeight', 'fontFamily', 'fontWeight', 'fontStyle', 'textTransform', 'letterSpacing', 'color', 'margin' ],
        defaultSettings: {
            text: 'INVOICE',
            alignment: 'right',
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontWeight: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            margin: { top: 0, right: 0, bottom: 0, left: 0 },
        },
    },
    {
        type: 'company_details',
        label: 'Company Details',
        icon: 'dashicons-building',
        category: 'header',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [
            'label',
            'showCompanyName',
            'showAddress',
            'showPhone',
            'showEmail',
            'showWebsite',
            'showTaxId',
            'alignment',
            'fontSize',
            'lineHeight',
            'fontFamily',
            'fontWeight',
            'fontStyle',
            'color',
            'margin',
        ],
        defaultSettings: {
            label: '',
            showCompanyName: true,
            showAddress: true,
            showPhone: true,
            showEmail: true,
            showWebsite: false,
            showTaxId: false,
            alignment: 'left',
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontWeight: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            margin: { top: 0, right: 0, bottom: 10, left: 0 },
        },
    },
    {
        type: 'customer_details',
        label: 'Customer Billing',
        icon: 'dashicons-admin-users',
        category: 'customer',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [
            'label',
            'showLabel',
            'showName',
            'showAddress',
            'showCity',
            'showCountry',
            'alignment',
            'fontSize',
            'lineHeight',
            'fontFamily',
            'fontWeight',
            'fontStyle',
            'color',
            'margin',
        ],
        defaultSettings: {
            label: 'Bill To:',
            showLabel: true,
            showName: true,
            showAddress: true,
            showCity: true,
            showCountry: true,
            alignment: 'left',
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontWeight: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            margin: { top: 0, right: 0, bottom: 10, left: 0 },
        },
    },
    {
        type: 'customer_shipping',
        label: 'Customer Shipping',
        icon: 'dashicons-location',
        category: 'customer',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [
            'label',
            'showLabel',
            'showName',
            'showAddress',
            'showCity',
            'showCountry',
            'alignment',
            'fontSize',
            'lineHeight',
            'fontFamily',
            'fontWeight',
            'fontStyle',
            'color',
            'margin',
        ],
        defaultSettings: {
            label: 'Ship To:',
            showLabel: true,
            showName: true,
            showAddress: true,
            showCity: true,
            showCountry: true,
            alignment: 'left',
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontWeight: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            margin: { top: 0, right: 0, bottom: 10, left: 0 },
        },
    },
    {
        type: 'invoice_number',
        label: 'Invoice Number',
        icon: 'dashicons-editor-ol',
        category: 'invoice',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'label', 'alignment', 'innerAlignment', 'valueWidth', 'fontSize', 'lineHeight', 'fontFamily', 'fontWeight', 'fontStyle', 'textTransform', 'letterSpacing', 'color', 'margin' ],
        defaultSettings: {
            label: 'Invoice #:',
            alignment: 'right',
            innerAlignment: 'right',
            valueWidth: 100,
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontWeight: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            margin: { top: 0, right: 0, bottom: 5, left: 0 },
        },
    },
    {
        type: 'issue_date',
        label: 'Issue Date',
        icon: 'dashicons-calendar-alt',
        category: 'invoice',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'label', 'alignment', 'innerAlignment', 'valueWidth', 'fontSize', 'lineHeight', 'fontFamily', 'fontWeight', 'fontStyle', 'textTransform', 'letterSpacing', 'color', 'dateFormat', 'previewDate', 'margin' ],
        defaultSettings: {
            label: 'Date:',
            alignment: 'right',
            innerAlignment: 'right',
            valueWidth: 100,
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontWeight: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            dateFormat: 'MM/DD/YYYY',
            previewDate: new Date().toISOString().split( 'T' )[ 0 ],
            margin: { top: 0, right: 0, bottom: 5, left: 0 },
        },
    },
    {
        type: 'due_date',
        label: 'Due Date',
        icon: 'dashicons-calendar',
        category: 'invoice',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'label', 'alignment', 'innerAlignment', 'valueWidth', 'fontSize', 'lineHeight', 'fontFamily', 'fontWeight', 'fontStyle', 'textTransform', 'letterSpacing', 'color', 'dateFormat', 'previewDate', 'daysAfterIssue', 'margin' ],
        defaultSettings: {
            label: 'Due Date:',
            alignment: 'right',
            innerAlignment: 'right',
            valueWidth: 100,
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontWeight: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            dateFormat: 'MM/DD/YYYY',
            previewDate: new Date( Date.now() + 30 * 24 * 60 * 60 * 1000 ).toISOString().split( 'T' )[ 0 ],
            daysAfterIssue: 30,
            margin: { top: 0, right: 0, bottom: 5, left: 0 },
        },
    },

    // Content elements
    {
        type: 'products_table',
        label: 'Products Table',
        icon: 'dashicons-editor-table',
        category: 'products',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [
            'showImage',
            'showSku',
            'showSalePrice',
            'regularPriceColor',
            'salePriceColor',
            // Heading styles
            'headerFontSize',
            'headerFontFamily',
            'headerFontWeight',
            'headerFontStyle',
            'headerBackground',
            'headerColor',
            // Product listing styles
            'fontSize',
            'lineHeight',
            'fontFamily',
            'fontWeight',
            'fontStyle',
            'color',
            'borderColor',
            'alternateRowColor',
            'margin',
            // Heading border
            'headingBorderWidth',
            'headingBorderStyle',
            'headingBorderColor',
            'headingBorderRadius',
            // Whole-table (exterior) border
            'tableBorderWidth',
            'tableBorderStyle',
            'tableBorderColor',
            'tableBorderRadius',
        ],
        defaultSettings: {
            showImage: false,
            showSku: false,
            showSalePrice: false,
            regularPriceColor: '#999999',
            salePriceColor: '#e74c3c',
            // Heading defaults
            headerFontSize: '',
            headerFontFamily: '',
            headerFontWeight: '',
            headerFontStyle: '',
            headerBackground: '#f0f0f0',
            headerColor: '',
            // Product listing defaults
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontWeight: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            borderColor: '#eeeeee',
            alternateRowColor: '',
            margin: { top: 10, right: 0, bottom: 10, left: 0 },
            // Heading border defaults reproduce the legacy header underline
            // (1px solid bottom; empty color falls back to borderColor at render).
            headingBorderWidth: { top: 0, right: 0, bottom: 1, left: 0 },
            headingBorderStyle: 'solid',
            headingBorderColor: '',
            headingBorderRadius: 0,
            // Whole-table border defaults to none.
            tableBorderWidth: { top: 0, right: 0, bottom: 0, left: 0 },
            tableBorderStyle: 'solid',
            tableBorderColor: '',
            tableBorderRadius: 0,
        },
    },
    {
        type: 'subtotal',
        label: 'Subtotal',
        icon: 'dashicons-money-alt',
        category: 'products',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'label', 'alignment', 'innerAlignment', 'valueWidth', 'fontSize', 'lineHeight', 'fontFamily', 'fontWeight', 'fontStyle', 'textTransform', 'letterSpacing', 'color', 'margin' ],
        defaultSettings: {
            label: 'Subtotal:',
            alignment: 'right',
            innerAlignment: 'right',
            valueWidth: 100,
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontWeight: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            margin: { top: 0, right: 0, bottom: 5, left: 0 },
        },
    },
    {
        type: 'tax',
        label: 'Tax',
        icon: 'dashicons-calculator',
        category: 'products',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'label', 'alignment', 'innerAlignment', 'valueWidth', 'fontSize', 'lineHeight', 'fontFamily', 'fontWeight', 'fontStyle', 'textTransform', 'letterSpacing', 'color', 'margin' ],
        defaultSettings: {
            label: 'Tax:',
            alignment: 'right',
            innerAlignment: 'right',
            valueWidth: 100,
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontWeight: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            margin: { top: 0, right: 0, bottom: 5, left: 0 },
        },
    },
    {
        type: 'discount',
        label: 'Discount',
        icon: 'dashicons-tag',
        category: 'products',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'label', 'alignment', 'innerAlignment', 'valueWidth', 'fontSize', 'lineHeight', 'fontFamily', 'fontWeight', 'fontStyle', 'textTransform', 'letterSpacing', 'color', 'margin' ],
        defaultSettings: {
            label: 'Discount:',
            alignment: 'right',
            innerAlignment: 'right',
            valueWidth: 100,
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontWeight: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            margin: { top: 0, right: 0, bottom: 5, left: 0 },
        },
    },
    {
        type: 'shipping',
        label: 'Shipping',
        icon: 'dashicons-car',
        category: 'products',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'label', 'alignment', 'innerAlignment', 'valueWidth', 'fontSize', 'lineHeight', 'fontFamily', 'fontWeight', 'fontStyle', 'textTransform', 'letterSpacing', 'color', 'margin' ],
        defaultSettings: {
            label: 'Shipping:',
            alignment: 'right',
            innerAlignment: 'right',
            valueWidth: 100,
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontWeight: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            margin: { top: 0, right: 0, bottom: 5, left: 0 },
        },
    },
    {
        type: 'fees',
        label: 'Fees',
        icon: 'dashicons-money-alt',
        category: 'products',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'label', 'alignment', 'innerAlignment', 'valueWidth', 'fontSize', 'lineHeight', 'fontFamily', 'fontWeight', 'fontStyle', 'textTransform', 'letterSpacing', 'color', 'margin' ],
        defaultSettings: {
            label: 'Fees:',
            alignment: 'right',
            innerAlignment: 'right',
            valueWidth: 100,
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontWeight: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            margin: { top: 0, right: 0, bottom: 5, left: 0 },
        },
    },
    {
        type: 'total',
        label: 'Total',
        icon: 'dashicons-money',
        category: 'products',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'label', 'alignment', 'innerAlignment', 'valueWidth', 'fontSize', 'lineHeight', 'fontFamily', 'fontWeight', 'fontStyle', 'textTransform', 'letterSpacing', 'color', 'valueFontSize', 'valueFontWeight', 'valueColor', 'backgroundColor', 'margin', 'borderWidth', 'borderStyle', 'borderColor', 'borderRadius' ],
        defaultSettings: {
            label: 'Total:',
            alignment: 'right',
            innerAlignment: 'right',
            valueWidth: 100,
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontWeight: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            // Value-only typography. Empty = inherit from the element typography above.
            valueFontSize: '',
            valueFontWeight: '',
            valueColor: '',
            backgroundColor: '#f0f0f0',
            margin: { top: 5, right: 0, bottom: 10, left: 0 },
            // Border defaults to none.
            borderWidth: { top: 0, right: 0, bottom: 0, left: 0 },
            borderStyle: 'solid',
            borderColor: '',
            borderRadius: 0,
        },
    },

    // Footer elements
    {
        type: 'thank_you',
        label: 'Thank You Message',
        icon: 'dashicons-heart',
        category: 'footer',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'text', 'alignment', 'fontSize', 'lineHeight', 'fontFamily', 'fontWeight', 'fontStyle', 'textTransform', 'letterSpacing', 'color', 'margin' ],
        defaultSettings: {
            text: 'Thank you for your business!',
            alignment: 'center',
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontWeight: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            margin: { top: 10, right: 0, bottom: 10, left: 0 },
        },
    },
    {
        type: 'terms',
        label: 'Terms & Conditions',
        icon: 'dashicons-clipboard',
        category: 'footer',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'text', 'alignment', 'fontSize', 'lineHeight', 'fontFamily', 'fontStyle', 'textTransform', 'letterSpacing', 'color', 'margin' ],
        defaultSettings: {
            text: 'Terms and conditions apply.',
            alignment: 'left',
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            margin: { top: 10, right: 0, bottom: 0, left: 0 },
        },
    },

    // Layout elements
    {
        type: 'columns',
        label: 'Columns',
        icon: 'dashicons-columns',
        category: 'common',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'width', 'blockAlign', 'columnCount', 'columnGap', 'columnWidths', 'margin', 'backgroundColor', 'borderWidth', 'borderStyle', 'borderColor', 'borderRadius' ],
        defaultSettings: {
            width: '100%', // Container width: % or px (e.g. '50%', '400px')
            blockAlign: 'left', // Horizontal placement when width != 100%
            columnCount: 2,
            columnGap: 20,
            columnWidths: [ 50, 50 ], // Percentages for each column
            // Element-level background + border (around the whole columns container;
            // per-column background/borders live in columnSettings). Default to none.
            backgroundColor: '',
            borderWidth: { top: 0, right: 0, bottom: 0, left: 0 },
            borderStyle: 'solid',
            borderColor: '',
            borderRadius: 0,
            columns: [ [], [] ], // Nested elements in each column
            columnSettings: [
                { padding: { top: 0, right: 0, bottom: 0, left: 0 }, backgroundColor: '', backgroundImage: '', backgroundPosition: 'center center', borderWidth: { top: 0, right: 0, bottom: 0, left: 0 }, borderColor: '', borderRadius: 0 },
                { padding: { top: 0, right: 0, bottom: 0, left: 0 }, backgroundColor: '', backgroundImage: '', backgroundPosition: 'center center', borderWidth: { top: 0, right: 0, bottom: 0, left: 0 }, borderColor: '', borderRadius: 0 },
            ], // Per-column settings (padding, background, border)
            margin: { top: 0, right: 0, bottom: 10, left: 0 },
        },
    },

    // Common elements (can go in any section)
    {
        type: 'divider',
        label: 'Divider',
        icon: 'dashicons-minus',
        category: 'common',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'dividerStyle', 'color', 'thickness', 'width', 'alignment', 'margin' ],
        defaultSettings: {
            style: 'solid',
            color: '#dddddd',
            thickness: 1,
            width: '100%',
            alignment: 'center',
            margin: { top: 10, right: 0, bottom: 10, left: 0 },
        },
    },
    {
        type: 'custom_text',
        label: 'Custom Text',
        icon: 'dashicons-editor-textcolor',
        category: 'common',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'text', 'alignment', 'fontSize', 'lineHeight', 'fontFamily', 'fontWeight', 'fontStyle', 'textTransform', 'letterSpacing', 'color', 'backgroundColor', 'padding', 'width', 'margin' ],
        defaultSettings: {
            text: 'Custom text here',
            alignment: 'left',
            fontSize: '',
            lineHeight: '',
            fontFamily: '',
            fontWeight: '',
            fontStyle: '',
            textTransform: '',
            letterSpacing: '',
            color: '',
            backgroundColor: '',
            padding: { top: 0, right: 0, bottom: 0, left: 0 },
            width: '100%',
            margin: { top: 5, right: 0, bottom: 5, left: 0 },
        },
    },
    {
        type: 'image',
        label: 'Image',
        icon: 'dashicons-format-image',
        category: 'common',
        allowedSections: [ 'header', 'content', 'footer' ],
        properties: [ 'imageUrl', 'alignment', 'maxWidth', 'margin' ],
        defaultSettings: {
            imageUrl: '',
            alignment: 'center',
            maxWidth: 300,
            margin: { top: 10, right: 0, bottom: 10, left: 0 },
        },
    },
];

/**
 * Get element definition by type.
 *
 * First checks the legacy ELEMENT_DEFINITIONS, then falls back to schema.
 * This ensures backward compatibility while allowing schema-only elements.
 *
 * @param {string} type Element type.
 * @return {Object|null} Element definition or null.
 */
export function getElementDefinition( type ) {
    // First check legacy definitions.
    const legacyDef = ELEMENT_DEFINITIONS.find( ( el ) => el.type === type );
    if ( legacyDef ) {
        return legacyDef;
    }

    // Fall back to schema and convert to legacy format.
    const schemaDef = getSchemaElementDefinition( type );
    if ( schemaDef ) {
        return {
            type,
            label: schemaDef.label,
            icon: schemaDef.icon,
            category: schemaDef.category,
            allowedSections: schemaDef.allowedSections || [ 'header', 'content', 'footer' ],
            properties: Object.keys( schemaDef.properties || {} ),
            defaultSettings: getSchemaDefaultSettings( type ),
        };
    }

    return null;
}

/**
 * Get element label by type, with optional template type override.
 *
 * @param {string} type         Element type.
 * @param {string} templateType Template type ('invoice', 'receipt').
 * @return {string} Element label.
 */
export function getElementLabel( type, templateType ) {
    // Check schema type overrides first.
    if ( templateType ) {
        const schemaDef = getSchemaElementDefinition( type );
        if ( schemaDef?.typeOverrides?.[ templateType ]?.label ) {
            return __( schemaDef.typeOverrides[ templateType ].label, 'rockythemes-invoice-builder-for-woocommerce' );
        }
    }

    const definition = getElementDefinition( type );
    return definition?.label ? __( definition.label, 'rockythemes-invoice-builder-for-woocommerce' ) : type;
}

/**
 * Get element icon by type.
 *
 * @param {string} type Element type.
 * @return {string} Dashicon class.
 */
export function getElementIcon( type ) {
    const definition = getElementDefinition( type );
    return definition?.icon || 'dashicons-admin-generic';
}

/**
 * Get default settings for element type, with optional template type overrides.
 *
 * @param {string} type         Element type.
 * @param {string} templateType Template type ('invoice', 'receipt').
 * @return {Object} Default settings.
 */
export function getDefaultSettings( type, templateType ) {
    const definition = getElementDefinition( type );
    const defaults = definition?.defaultSettings || {};

    // Apply template type default overrides from schema.
    if ( templateType ) {
        const schemaDef = getSchemaElementDefinition( type );
        if ( schemaDef?.typeOverrides?.[ templateType ]?.defaults ) {
            return { ...defaults, ...schemaDef.typeOverrides[ templateType ].defaults };
        }
    }

    return defaults;
}

/**
 * Check if element can be placed in section.
 *
 * @param {string} elementType Element type.
 * @param {string} section     Section name.
 * @return {boolean} Whether element is allowed.
 */
export function canPlaceInSection( elementType, section ) {
    // No restrictions - all elements can be placed in any section.
    return true;
}

/**
 * Get placeholder component for element type.
 *
 * @param {string} type Element type.
 * @return {Function} React component.
 */
export function getElementComponent( type ) {
    // Import element renderers dynamically or return default.
    const components = {
        logo: LogoElement,
        text_logo: TextElement,
        invoice_heading: InvoiceElement,
        company_details: CompanyDetailsElement,
        customer_details: CustomerDetailsElement,
        customer_shipping: CustomerShippingElement,
        invoice_number: InvoiceNumberElement,
        issue_date: DateElement,
        due_date: DateElement,
        products_table: ProductsTableElement,
        subtotal: LabelValueElement,
        tax: LabelValueElement,
        discount: LabelValueElement,
        shipping: LabelValueElement,
        fees: LabelValueElement,
        payment_method: LabelValueElement,
        payment_date: DateElement,
        transaction_id: LabelValueElement,
        shipping_method: LabelValueElement,
        tracking_number: LabelValueElement,
        total: TotalElement,
        thank_you: TextElement,
        terms: TextElement,
        columns: ColumnsElement,
        divider: DividerElement,
        custom_text: TextElement,
        image: ImageElement,
    };

    return components[ type ] || DefaultElement;
}

// Element preview components.

/**
 * Get margin style object from settings.
 *
 * For margin-right on block elements, we use width reduction instead of margin
 * to avoid overflow issues with width: 100% elements.
 *
 * @param {Object} margin Margin settings { top, right, bottom, left }.
 * @return {Object} CSS margin style object.
 */
function getMarginStyle( margin ) {
    if ( ! margin ) return {};

    const style = {
        marginTop: `${ margin.top || 0 }px`,
        marginBottom: `${ margin.bottom || 0 }px`,
        marginLeft: `${ margin.left || 0 }px`,
    };

    // For margin-right, use width reduction to avoid overflow with width: 100% elements
    const marginRight = margin.right || 0;
    if ( marginRight > 0 ) {
        const marginLeft = margin.left || 0;
        style.width = `calc(100% - ${ marginLeft + marginRight }px)`;
    }

    return style;
}

/**
 * Format a number with thousand separators and 2 decimal places.
 *
 * @param {number} value The number to format.
 * @return {string} Formatted number string.
 */
function formatNumber( value ) {
    return parseFloat( value ).toLocaleString( 'en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    } );
}

function DefaultElement( { settings } ) {
    return <div className="wpinvoice-element-preview">Element</div>;
}

function LogoElement( { settings } ) {
    const style = {
        textAlign: settings.alignment || 'left',
        ...getMarginStyle( settings.margin ),
    };
    const hasImage = settings.imageUrl && settings.imageUrl.length > 0;

    return (
        <div className="wpinvoice-element-preview wpinvoice-logo-element" style={ style }>
            { hasImage ? (
                <img
                    src={ settings.imageUrl }
                    alt="Logo"
                    style={ { maxWidth: settings.maxWidth || 200, height: 'auto' } }
                />
            ) : (
                <div
                    className="wpinvoice-logo-placeholder"
                    style={ { maxWidth: settings.maxWidth || 200 } }
                >
                    <span className="dashicons dashicons-format-image"></span>
                    <span>Logo</span>
                </div>
            ) }
        </div>
    );
}

function TextElement( { settings, documentSettings, orderData } ) {
    // Get effective values with inheritance
    const fontSize = settings.fontSize || documentSettings?.defaultFontSize || 14;
    const fontFamily = settings.fontFamily || documentSettings?.defaultFontFamily || 'Arial, sans-serif';
    const fontWeight = settings.fontWeight || documentSettings?.defaultFontWeight || 'normal';
    const fontStyle = settings.fontStyle || documentSettings?.defaultFontStyle || 'normal';
    const color = settings.color || documentSettings?.defaultColor || '#333333';
    const lineHeight = settings.lineHeight || documentSettings?.defaultLineHeight || '1.3';

    const style = {
        textAlign: settings.alignment || 'left',
        fontSize: `${ fontSize }px`,
        fontFamily,
        fontWeight,
        fontStyle,
        color,
        ...( lineHeight ? { lineHeight } : {} ),
        ...getMarginStyle( settings.margin ),
    };
    return (
        <div className="wpinvoice-element-preview wpinvoice-text-element" style={ style }>
            <VariableHighlight
                text={ settings.text || 'Text' }
                orderData={ orderData }
                showPreview={ !! orderData }
            />
        </div>
    );
}

function InvoiceElement( { settings, documentSettings, orderData } ) {
    // Get effective values with inheritance - use headingColor for headings
    const fontSize = settings.fontSize || documentSettings?.defaultFontSize || 28;
    const fontFamily = settings.fontFamily || documentSettings?.defaultFontFamily || 'Arial, sans-serif';
    const fontWeight = settings.fontWeight || documentSettings?.defaultFontWeight || 'normal';
    const fontStyle = settings.fontStyle || documentSettings?.defaultFontStyle || 'normal';
    const color = settings.color || documentSettings?.defaultHeadingColor || documentSettings?.defaultColor || '#000000';
    const lineHeight = settings.lineHeight || documentSettings?.defaultLineHeight || '1.3';

    const style = {
        textAlign: settings.alignment || 'left',
        fontSize: `${ fontSize }px`,
        fontFamily,
        fontWeight,
        fontStyle,
        color,
        ...( lineHeight ? { lineHeight } : {} ),
        ...getMarginStyle( settings.margin ),
    };
    return (
        <div className="wpinvoice-element-preview wpinvoice-invoice-element" style={ style }>
            <VariableHighlight
                text={ settings.text || 'Text' }
                orderData={ orderData }
                showPreview={ !! orderData }
            />
        </div>
    );
}

function CompanyDetailsElement( { settings, documentSettings } ) {
    // Get effective values with inheritance
    const fontSize = settings.fontSize || documentSettings?.defaultFontSize || 12;
    const fontFamily = settings.fontFamily || documentSettings?.defaultFontFamily || 'Arial, sans-serif';
    const fontWeight = settings.fontWeight || documentSettings?.defaultFontWeight || 'normal';
    const fontStyle = settings.fontStyle || documentSettings?.defaultFontStyle || 'normal';
    const color = settings.color || documentSettings?.defaultColor || '#666666';
    const lineHeight = settings.lineHeight || documentSettings?.defaultLineHeight || '1.3';

    // Get company settings from localized data (editor, document viewer, or preview page)
    const companySettings = window.wpinvoiceProEditor?.companySettings
        || window.wpinvoiceDocView?.companySettings
        || window.wpinvoicePreview?.companySettings
        || {};
    const {
        companyName = 'Your Company Name',
        companyAddress = '123 Business Street\nCity, State 12345',
        companyPhone = '(555) 123-4567',
        companyEmail = 'info@company.com',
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

    const style = {
        textAlign: settings.alignment || 'left',
        fontSize: `${ fontSize }px`,
        fontFamily,
        fontWeight,
        fontStyle,
        color,
        ...( lineHeight ? { lineHeight } : {} ),
        ...getMarginStyle( settings.margin ),
    };

    // Parse address lines
    const addressLines = companyAddress ? companyAddress.split( /\r?\n/ ) : [];

    return (
        <div className="wpinvoice-element-preview wpinvoice-company-element" style={ style }>
            { showCompanyName && companyName && (
                <><strong>{ companyName }</strong><br /></>
            ) }
            { showAddress && addressLines.length > 0 && (
                <>{ addressLines.map( ( line, i ) => (
                    <span key={ i }>{ line }<br /></span>
                ) ) }</>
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

function CustomerDetailsElement( { settings, documentSettings, orderData } ) {
    // Get effective values with inheritance
    const fontSize = settings.fontSize || documentSettings?.defaultFontSize || 12;
    const fontFamily = settings.fontFamily || documentSettings?.defaultFontFamily || 'Arial, sans-serif';
    const fontWeight = settings.fontWeight || documentSettings?.defaultFontWeight || 'normal';
    const fontStyle = settings.fontStyle || documentSettings?.defaultFontStyle || 'normal';
    const color = settings.color || documentSettings?.defaultColor || '#333333';
    const lineHeight = settings.lineHeight || documentSettings?.defaultLineHeight || '1.3';

    // Use real order data if available, otherwise sample
    const order = orderData || SAMPLE_ORDER;
    const customer = order.customer || SAMPLE_ORDER.customer;

    const style = {
        textAlign: settings.alignment || 'left',
        fontSize: `${ fontSize }px`,
        fontFamily,
        fontWeight,
        fontStyle,
        color,
        ...( lineHeight ? { lineHeight } : {} ),
        ...getMarginStyle( settings.margin ),
    };
    return (
        <div className="wpinvoice-element-preview wpinvoice-customer-element" style={ style }>
            <div class="wpinvoice-customer-label"><strong>{ settings.label || 'Bill To:' }</strong></div>
            <br />
            { customer.name }
            <br />
            { customer.address_1 }
            { customer.address_2 && <><br />{ customer.address_2 }</> }
            <br />
            { customer.city }, { customer.state } { customer.postcode }
            <br />
            { customer.country }
        </div>
    );
}

function CustomerShippingElement( { settings, documentSettings, orderData } ) {
    const fontSize = settings.fontSize || documentSettings?.defaultFontSize || 12;
    const fontFamily = settings.fontFamily || documentSettings?.defaultFontFamily || 'Arial, sans-serif';
    const fontWeight = settings.fontWeight || documentSettings?.defaultFontWeight || 'normal';
    const fontStyle = settings.fontStyle || documentSettings?.defaultFontStyle || 'normal';
    const color = settings.color || documentSettings?.defaultColor || '#333333';
    const lineHeight = settings.lineHeight || documentSettings?.defaultLineHeight || '1.3';

    const order = orderData || SAMPLE_ORDER;
    const shipping = order.shipping_address || SAMPLE_ORDER.shipping_address;
    const name = shipping.name || [ shipping.first_name, shipping.last_name ].filter( Boolean ).join( ' ' );

    const style = {
        textAlign: settings.alignment || 'left',
        fontSize: `${ fontSize }px`,
        fontFamily,
        fontWeight,
        fontStyle,
        color,
        ...( lineHeight ? { lineHeight } : {} ),
        ...getMarginStyle( settings.margin ),
    };
    return (
        <div className="wpinvoice-element-preview wpinvoice-customer-element" style={ style }>
            <div class="wpinvoice-customer-label"><strong>{ settings.label || 'Ship To:' }</strong></div>
            <br />
            { name }
            <br />
            { shipping.address_1 }
            { shipping.address_2 && <><br />{ shipping.address_2 }</> }
            <br />
            { shipping.city }, { shipping.state } { shipping.postcode }
            <br />
            { shipping.country }
        </div>
    );
}

/**
 * Get justify-content value from alignment.
 *
 * @param {string} alignment Alignment value (left, center, right).
 * @return {string} CSS justify-content value.
 */
function getJustifyContent( alignment ) {
    switch ( alignment ) {
        case 'center':
            return 'center';
        case 'right':
            return 'flex-end';
        case 'left':
        default:
            return 'flex-start';
    }
}

function LabelValueElement( { settings, documentSettings, orderData, elementType } ) {
    // Get effective values with inheritance
    const fontSize = settings.fontSize || documentSettings?.defaultFontSize || 14;
    const fontFamily = settings.fontFamily || documentSettings?.defaultFontFamily || 'Arial, sans-serif';
    const fontWeight = settings.fontWeight || documentSettings?.defaultFontWeight || 'normal';
    const fontStyle = settings.fontStyle || documentSettings?.defaultFontStyle || 'normal';
    const color = settings.color || documentSettings?.defaultColor || '#333333';
    const lineHeight = settings.lineHeight || documentSettings?.defaultLineHeight || '1.3';
    const alignment = settings.alignment || 'left';
    const isJustify = alignment === 'justify';
    const isJustifyFull = alignment === 'justify-full';
    const innerAlignment = settings.innerAlignment || 'right';
    const fixedWidth = settings.valueWidth || 100;

    // Use real order data if available
    const order = orderData || SAMPLE_ORDER;
    const currency = order.currency || SAMPLE_ORDER.currency;

    // Get value based on element type
    let formattedValue = '';
    const textTypes = [ 'payment_method', 'transaction_id', 'shipping_method', 'tracking_number' ];

    if ( textTypes.includes( elementType ) ) {
        // Text-based LabelValue elements
        formattedValue = order[ elementType ] ?? SAMPLE_ORDER[ elementType ] ?? '';
    } else {
        // Currency-based LabelValue elements
        let value = 0;
        let prefix = '';
        switch ( elementType ) {
            case 'subtotal':
                value = order.subtotal ?? SAMPLE_ORDER.subtotal;
                break;
            case 'tax':
                value = order.tax ?? SAMPLE_ORDER.tax;
                break;
            case 'discount':
                value = order.discount ?? SAMPLE_ORDER.discount;
                prefix = value > 0 ? '-' : '';
                break;
            case 'shipping':
                value = order.shipping ?? SAMPLE_ORDER.shipping;
                break;
            case 'fees':
                value = order.fees ?? SAMPLE_ORDER.fees ?? 0;
                break;
            default:
                value = 0;
        }

        formattedValue = value > 0 || elementType !== 'shipping'
            ? `${ prefix }${ currency }${ formatNumber( value ) }`
            : 'Free';
    }

    const tableStyle = {
        width: '100%',
        borderCollapse: 'collapse',
        fontSize: `${ fontSize }px`,
        fontFamily,
        fontWeight,
        fontStyle,
        color,
        ...( lineHeight ? { lineHeight } : {} ),
        ...getMarginStyle( settings.margin ),
    };

    // Justify Full: two-column layout with label left, value right
    if ( isJustifyFull ) {
        return (
            <table className="wpinvoice-element-preview wpinvoice-label-value-element" style={ tableStyle }>
                <tbody>
                    <tr>
                        <td style={ { textAlign: 'left', padding: '3px 0', width: '100%' } }>
                            <span className="label">
                                <VariableHighlight
                                    text={ settings.label || 'Label:' }
                                    orderData={ orderData }
                                    showPreview={ !! orderData }
                                />
                            </span>
                        </td>
                        <td style={ { textAlign: 'right', padding: '3px 0', whiteSpace: 'nowrap' } }>
                            <span className="value">{ formattedValue }</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        );
    }

    // Apply fixed width to Label when innerAlignment is 'left', otherwise to Value
    const labelStyle = isJustify && innerAlignment === 'left'
        ? { display: 'inline-block', minWidth: `${ fixedWidth }px`, textAlign: 'left' }
        : {};
    const valueStyle = isJustify && innerAlignment === 'right'
        ? { display: 'inline-block', minWidth: `${ fixedWidth }px`, textAlign: 'right' }
        : {};

    return (
        <table className="wpinvoice-element-preview wpinvoice-label-value-element" style={ tableStyle }>
            <tbody>
                <tr>
                    <td style={ { textAlign: isJustify ? innerAlignment : alignment, padding: '3px 0' } }>
                        <span className="label" style={ labelStyle }>
                            <VariableHighlight
                                text={ settings.label || 'Label:' }
                                orderData={ orderData }
                                showPreview={ !! orderData }
                            />
                        </span>
                        { ' ' }
                        <span className="value" style={ valueStyle }>{ formattedValue }</span>
                    </td>
                </tr>
            </tbody>
        </table>
    );
}

function InvoiceNumberElement( { settings, documentSettings, orderData } ) {
    // Get effective values with inheritance
    const fontSize = settings.fontSize || documentSettings?.defaultFontSize || 14;
    const fontFamily = settings.fontFamily || documentSettings?.defaultFontFamily || 'Arial, sans-serif';
    const fontWeight = settings.fontWeight || documentSettings?.defaultFontWeight || 'normal';
    const fontStyle = settings.fontStyle || documentSettings?.defaultFontStyle || 'normal';
    const color = settings.color || documentSettings?.defaultColor || '#333333';
    const lineHeight = settings.lineHeight || documentSettings?.defaultLineHeight || '1.3';
    const alignment = settings.alignment || 'left';
    const isJustify = alignment === 'justify';
    const isJustifyFull = alignment === 'justify-full';
    const innerAlignment = settings.innerAlignment || 'right';
    const fixedWidth = settings.valueWidth || 100;

    // Use real order data if available
    const order = orderData || SAMPLE_ORDER;
    const invoiceNumber = order.invoice_number || order.number || SAMPLE_ORDER.invoice_number;

    const tableStyle = {
        width: '100%',
        borderCollapse: 'collapse',
        fontSize: `${ fontSize }px`,
        fontFamily,
        fontWeight,
        fontStyle,
        color,
        ...( lineHeight ? { lineHeight } : {} ),
        ...getMarginStyle( settings.margin ),
    };

    // Justify Full: two-column layout with label left, value right
    if ( isJustifyFull ) {
        return (
            <table className="wpinvoice-element-preview wpinvoice-label-value-element" style={ tableStyle }>
                <tbody>
                    <tr>
                        <td style={ { textAlign: 'left', padding: '3px 0', width: '100%' } }>
                            <span className="label">
                                <VariableHighlight
                                    text={ settings.label || 'Invoice #:' }
                                    orderData={ orderData }
                                    showPreview={ !! orderData }
                                />
                            </span>
                        </td>
                        <td style={ { textAlign: 'right', padding: '3px 0', whiteSpace: 'nowrap' } }>
                            <span className="value" style={ { fontWeight: 'bold' } }>{ invoiceNumber }</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        );
    }

    // Apply fixed width to Label when innerAlignment is 'left', otherwise to Value
    const labelStyle = isJustify && innerAlignment === 'left'
        ? { display: 'inline-block', minWidth: `${ fixedWidth }px`, textAlign: 'left' }
        : {};
    const valueStyle = isJustify && innerAlignment === 'right'
        ? { display: 'inline-block', minWidth: `${ fixedWidth }px`, textAlign: 'right', fontWeight: 'bold' }
        : { fontWeight: 'bold' };

    return (
        <table className="wpinvoice-element-preview wpinvoice-label-value-element" style={ tableStyle }>
            <tbody>
                <tr>
                    <td style={ { textAlign: isJustify ? innerAlignment : alignment, padding: '3px 0' } }>
                        <span className="label" style={ labelStyle }>
                            <VariableHighlight
                                text={ settings.label || 'Invoice #:' }
                                orderData={ orderData }
                                showPreview={ !! orderData }
                            />
                        </span>
                        { ' ' }
                        <span className="value" style={ valueStyle }>{ invoiceNumber }</span>
                    </td>
                </tr>
            </tbody>
        </table>
    );
}

/**
 * Format date according to format string.
 *
 * @param {string} dateStr    ISO date string (YYYY-MM-DD).
 * @param {string} formatStr  Format string.
 * @return {string} Formatted date.
 */
function formatDate( dateStr, formatStr ) {
    if ( ! dateStr ) {
        return '';
    }

    const date = new Date( dateStr + 'T00:00:00' );
    if ( isNaN( date.getTime() ) ) {
        return dateStr;
    }

    const day = date.getDate();
    const month = date.getMonth() + 1;
    const year = date.getFullYear();

    const padZero = ( num ) => num.toString().padStart( 2, '0' );

    const months = [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December',
    ];
    const monthsShort = [ 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec' ];

    switch ( formatStr ) {
        case 'MM/DD/YYYY':
            return `${ padZero( month ) }/${ padZero( day ) }/${ year }`;
        case 'DD/MM/YYYY':
            return `${ padZero( day ) }/${ padZero( month ) }/${ year }`;
        case 'YYYY-MM-DD':
            return `${ year }-${ padZero( month ) }-${ padZero( day ) }`;
        case 'DD-MM-YYYY':
            return `${ padZero( day ) }-${ padZero( month ) }-${ year }`;
        case 'MMM DD, YYYY':
            return `${ monthsShort[ month - 1 ] } ${ day }, ${ year }`;
        case 'DD MMM YYYY':
            return `${ day } ${ monthsShort[ month - 1 ] } ${ year }`;
        case 'MMMM DD, YYYY':
            return `${ months[ month - 1 ] } ${ day }, ${ year }`;
        default:
            return `${ padZero( month ) }/${ padZero( day ) }/${ year }`;
    }
}

function DateElement( { settings, documentSettings, orderData, elementType } ) {
    // Get effective values with inheritance
    const fontSize = settings.fontSize || documentSettings?.defaultFontSize || 12;
    const fontFamily = settings.fontFamily || documentSettings?.defaultFontFamily || 'Arial, sans-serif';
    const fontWeight = settings.fontWeight || documentSettings?.defaultFontWeight || 'normal';
    const fontStyle = settings.fontStyle || documentSettings?.defaultFontStyle || 'normal';
    const color = settings.color || documentSettings?.defaultColor || '#666666';
    const lineHeight = settings.lineHeight || documentSettings?.defaultLineHeight || '1.3';
    const alignment = settings.alignment || 'left';
    const isJustify = alignment === 'justify';
    const isJustifyFull = alignment === 'justify-full';
    const innerAlignment = settings.innerAlignment || 'right';
    const fixedWidth = settings.valueWidth || 100;

    const dateFormat = settings.dateFormat || 'MM/DD/YYYY';

    // Always use order data or today — no manual date override.
    const order = orderData || SAMPLE_ORDER;
    const today = new Date().toISOString().split( 'T' )[ 0 ];
    let dateValue;
    if ( elementType === 'due_date' ) {
        const daysAfter = settings.daysAfterIssue ?? 30;
        const issueDate = order.date_created || today;
        const issueDateObj = new Date( issueDate );
        issueDateObj.setDate( issueDateObj.getDate() + daysAfter );
        dateValue = issueDateObj.toISOString().split( 'T' )[ 0 ];
    } else if ( elementType === 'payment_date' ) {
        dateValue = order.date_paid || today;
    } else {
        dateValue = order.date_created || today;
    }
    const formattedDate = formatDate( dateValue, dateFormat );

    const tableStyle = {
        width: '100%',
        borderCollapse: 'collapse',
        fontSize: `${ fontSize }px`,
        fontFamily,
        fontWeight,
        fontStyle,
        color,
        ...( lineHeight ? { lineHeight } : {} ),
        ...getMarginStyle( settings.margin ),
    };

    // Justify Full: two-column layout with label left, value right
    if ( isJustifyFull ) {
        return (
            <table className="wpinvoice-element-preview wpinvoice-date-element" style={ tableStyle }>
                <tbody>
                    <tr>
                        <td style={ { textAlign: 'left', padding: '3px 0', width: '100%' } }>
                            <span className="label">
                                <VariableHighlight
                                    text={ settings.label || 'Date:' }
                                    orderData={ orderData }
                                    showPreview={ !! orderData }
                                />
                            </span>
                        </td>
                        <td style={ { textAlign: 'right', padding: '3px 0', whiteSpace: 'nowrap' } }>
                            <span className="value">{ formattedDate }</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        );
    }

    // Apply fixed width to Label when innerAlignment is 'left', otherwise to Value
    const labelStyle = isJustify && innerAlignment === 'left'
        ? { display: 'inline-block', minWidth: `${ fixedWidth }px`, textAlign: 'left' }
        : {};
    const valueStyle = isJustify && innerAlignment === 'right'
        ? { display: 'inline-block', minWidth: `${ fixedWidth }px`, textAlign: 'right' }
        : {};

    return (
        <table className="wpinvoice-element-preview wpinvoice-date-element" style={ tableStyle }>
            <tbody>
                <tr>
                    <td style={ { textAlign: isJustify ? innerAlignment : alignment, padding: '3px 0' } }>
                        <span className="label" style={ labelStyle }>
                            <VariableHighlight
                                text={ settings.label || 'Date:' }
                                orderData={ orderData }
                                showPreview={ !! orderData }
                            />
                        </span>
                        { ' ' }
                        <span className="value" style={ valueStyle }>{ formattedDate }</span>
                    </td>
                </tr>
            </tbody>
        </table>
    );
}

function ProductsTableElement( { settings, documentSettings, orderData } ) {
    // Product listing typography (with inheritance)
    const fontSize = settings.fontSize || documentSettings?.defaultFontSize || 12;
    const fontFamily = settings.fontFamily || documentSettings?.defaultFontFamily || 'Arial, sans-serif';
    const fontWeight = settings.fontWeight || documentSettings?.defaultFontWeight || 'normal';
    const fontStyle = settings.fontStyle || documentSettings?.defaultFontStyle || 'normal';
    const lineHeight = settings.lineHeight || documentSettings?.defaultLineHeight || '1.3';
    const color = settings.color || documentSettings?.defaultColor || '#333333';

    // Header typography (separate settings)
    const headerFontSize = settings.headerFontSize || fontSize;
    const headerFontFamily = settings.headerFontFamily || fontFamily;
    const headerFontWeight = settings.headerFontWeight || documentSettings?.defaultFontWeight || 'bold';
    const headerFontStyle = settings.headerFontStyle || documentSettings?.defaultFontStyle || 'normal';
    const headerLineHeight = settings.headerLineHeight || documentSettings?.defaultLineHeight || '';
    const headerBg = settings.headerBackground || '#f0f0f0';
    const headerColor = settings.headerColor || documentSettings?.defaultHeadingColor || documentSettings?.defaultColor || '#333333';

    // Other styles
    const borderColor = settings.borderColor || '#eeeeee';
    const alternateRowColor = settings.alternateRowColor || '';

    // Use real order data if available
    const order = orderData || SAMPLE_ORDER;
    const items = order.items || SAMPLE_ORDER.items;
    const currency = order.currency || SAMPLE_ORDER.currency;

    const thStyle = {
        padding: '10px 12px',
        textAlign: 'left',
        borderBottom: `1px solid ${ borderColor }`,
        backgroundColor: headerBg,
        color: headerColor,
        fontWeight: headerFontWeight,
        fontStyle: headerFontStyle,
        fontSize: headerFontSize ? `${ headerFontSize }px` : undefined,
        fontFamily: headerFontFamily,
        ...( headerLineHeight ? { lineHeight: headerLineHeight } : {} ),
    };

    const tdStyle = {
        padding: '10px 12px',
        borderBottom: `1px solid ${ borderColor }`,
        color,
    };

    const containerStyle = {
        ...getMarginStyle( settings.margin ),
    };

    const tableStyle = {
        width: '100%',
        borderCollapse: 'collapse',
        fontSize: `${ fontSize }px`,
        fontFamily,
        fontWeight,
        fontStyle,
        ...( lineHeight ? { lineHeight } : {} ),
    };

    // Get row style with alternate background
    const getRowStyle = ( index ) => {
        if ( alternateRowColor && index % 2 === 1 ) {
            return { backgroundColor: alternateRowColor };
        }
        return {};
    };

    return (
        <div className="wpinvoice-element-preview wpinvoice-table-element" style={ containerStyle }>
            <table style={ tableStyle }>
                <thead>
                    <tr>
                        <th style={ thStyle }>Product</th>
                        { settings.showSku && <th style={ thStyle }>SKU</th> }
                        <th style={ { ...thStyle, textAlign: 'center' } }>Qty</th>
                        { ! settings.hidePrices && <th style={ { ...thStyle, textAlign: 'right' } }>Price</th> }
                        { ! settings.hidePrices && <th style={ { ...thStyle, textAlign: 'right' } }>Total</th> }
                    </tr>
                </thead>
                <tbody>
                    { items.map( ( item, index ) => (
                        <tr key={ index } style={ getRowStyle( index ) }>
                            <td style={ tdStyle }>{ item.name }</td>
                            { settings.showSku && <td style={ tdStyle }>{ item.sku || '' }</td> }
                            <td style={ { ...tdStyle, textAlign: 'center' } }><span class="wpinvoice-qty-x">x</span>{ item.quantity }</td>
                            { ! settings.hidePrices && <td style={ { ...tdStyle, textAlign: 'right' } }>{ currency }{ formatNumber( item.price ) }</td> }
                            { ! settings.hidePrices && <td style={ { ...tdStyle, textAlign: 'right' } }>{ currency }{ formatNumber( item.total ) }</td> }
                        </tr>
                    ) ) }
                </tbody>
            </table>
        </div>
    );
}

function TotalElement( { settings, documentSettings, orderData } ) {
    // Get effective values with inheritance
    const fontSize = settings.fontSize || documentSettings?.defaultFontSize || 18;
    const fontFamily = settings.fontFamily || documentSettings?.defaultFontFamily || 'Arial, sans-serif';
    const fontWeight = settings.fontWeight || documentSettings?.defaultFontWeight || 'bold';
    const fontStyle = settings.fontStyle || documentSettings?.defaultFontStyle || 'normal';
    const color = settings.color || documentSettings?.defaultColor || '#000000';
    const lineHeight = settings.lineHeight || documentSettings?.defaultLineHeight || '1.3';
    const bgColor = settings.backgroundColor || '#f0f0f0';
    const alignment = settings.alignment || 'right';
    const isJustify = alignment === 'justify';
    const isJustifyFull = alignment === 'justify-full';
    const innerAlignment = settings.innerAlignment || 'right';
    const fixedWidth = settings.valueWidth || 100;

    // Use real order data if available
    const order = orderData || SAMPLE_ORDER;
    const currency = order.currency || SAMPLE_ORDER.currency;
    const total = order.total ?? SAMPLE_ORDER.total;

    const tableStyle = {
        width: '100%',
        borderCollapse: 'collapse',
        fontSize: `${ fontSize }px`,
        fontFamily,
        fontWeight,
        fontStyle,
        color,
        ...( lineHeight ? { lineHeight } : {} ),
        backgroundColor: bgColor,
        borderRadius: '0px',
        ...getMarginStyle( settings.margin ),
    };

    // Justify Full: two-column layout with label left, value right
    if ( isJustifyFull ) {
        return (
            <table className="wpinvoice-element-preview wpinvoice-total-element" style={ tableStyle }>
                <tbody>
                    <tr>
                        <td style={ { textAlign: 'left', padding: '10px 12px', width: '100%' } }>
                            <span className="label">
                                <VariableHighlight
                                    text={ settings.label || 'Total:' }
                                    orderData={ orderData }
                                    showPreview={ !! orderData }
                                />
                            </span>
                        </td>
                        <td style={ { textAlign: 'right', padding: '10px 12px', whiteSpace: 'nowrap' } }>
                            <span className="value">{ currency }{ formatNumber( total ) }</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        );
    }

    // Apply fixed width to Label when innerAlignment is 'left', otherwise to Value
    const labelStyle = isJustify && innerAlignment === 'left'
        ? { display: 'inline-block', minWidth: `${ fixedWidth }px`, textAlign: 'left' }
        : {};
    const valueStyle = isJustify && innerAlignment === 'right'
        ? { display: 'inline-block', minWidth: `${ fixedWidth }px`, textAlign: 'right' }
        : {};

    return (
        <table className="wpinvoice-element-preview wpinvoice-total-element" style={ tableStyle }>
            <tbody>
                <tr>
                    <td style={ { textAlign: isJustify ? innerAlignment : alignment, padding: '10px 12px' } }>
                        <span className="label" style={ labelStyle }>
                            <VariableHighlight
                                text={ settings.label || 'Total:' }
                                orderData={ orderData }
                                showPreview={ !! orderData }
                            />
                        </span>
                        { ' ' }
                        <span className="value" style={ valueStyle }>{ currency }{ formatNumber( total ) }</span>
                    </td>
                </tr>
            </tbody>
        </table>
    );
}

/**
 * Simple Columns element preview for sidebar.
 * The actual droppable columns are rendered by ColumnsRenderer on the canvas.
 */
function ColumnsElement( { settings } ) {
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

function DividerElement( { settings } ) {
    // Parse width - can be "100%", "50%", "200px", or just "200"
    let width = settings.width || '100%';
    if ( ! isNaN( width ) ) {
        width = `${ width }px`;
    }

    const alignment = settings.alignment || 'center';
    let marginLeft = 'auto';
    let marginRight = 'auto';

    if ( alignment === 'left' ) {
        marginLeft = '0';
        marginRight = 'auto';
    } else if ( alignment === 'right' ) {
        marginLeft = 'auto';
        marginRight = '0';
    }

    const style = {
        borderTopStyle: settings.style || 'solid',
        borderTopColor: settings.color || '#dddddd',
        borderTopWidth: `${ settings.thickness || 1 }px`,
        width,
        marginLeft,
        marginRight,
        marginTop: `${ settings.margin?.top || 10 }px`,
        marginBottom: `${ settings.margin?.bottom || 10 }px`,
    };
    return <hr className="wpinvoice-element-preview wpinvoice-divider-element" style={ style } />;
}

function ImageElement( { settings } ) {
    const style = {
        textAlign: settings.alignment || 'center',
        ...getMarginStyle( settings.margin ),
    };
    const hasImage = settings.imageUrl && settings.imageUrl.length > 0;

    return (
        <div className="wpinvoice-element-preview wpinvoice-image-element" style={ style }>
            { hasImage ? (
                <img
                    src={ settings.imageUrl }
                    alt="Image"
                    style={ { maxWidth: settings.maxWidth || 300, height: 'auto' } }
                />
            ) : (
                <div
                    className="image-placeholder"
                    style={ { maxWidth: settings.maxWidth || 300 } }
                >
                    <span className="dashicons dashicons-format-image"></span>
                    <span>Image</span>
                </div>
            ) }
        </div>
    );
}
