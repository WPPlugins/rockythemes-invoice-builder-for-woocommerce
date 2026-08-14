/**
 * Style Helpers for element rendering.
 *
 * Provides common style utilities used by all element renderers.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { applyInheritance, getSchemaDefaults } from './schemaLoader';

/**
 * Get margin style object from settings.
 *
 * For margin-right on block elements, we use width reduction instead of margin
 * to avoid overflow issues with width: 100% elements.
 *
 * @param {Object} margin Margin settings { top, right, bottom, left }.
 * @return {Object} CSS margin style object.
 */
export function getMarginStyle( margin ) {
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
 * Normalize a user-entered element width to a CSS value.
 *
 * Accepts "50%", "400px" or a bare number ("400" => "400px"). Anything else
 * (empty, invalid) falls back to "100%". Mirrors the PHP normalization in
 * ColumnsRenderer.php so editor and PDF render identically.
 *
 * @param {string|number} value Raw width setting.
 * @return {string} Normalized CSS width ("100%" when unset/invalid).
 */
export function normalizeElementWidth( value ) {
	if ( value === undefined || value === null || value === '' ) {
		return '100%';
	}
	const str = String( value ).trim();
	if ( /^\d+(\.\d+)?$/.test( str ) ) {
		return `${ str }px`;
	}
	if ( /^\d+(\.\d+)?(px|%)$/.test( str ) ) {
		return str;
	}
	return '100%';
}

/**
 * Get width + horizontal-placement style for a block-level element container.
 *
 * Returns {} when the (normalized) width is 100% so full-width elements keep
 * today's behavior (incl. getMarginStyle's calc() width reduction for
 * margin-right). For a custom width, horizontal placement comes from
 * settings.blockAlign via auto margins (Divider pattern): the margin on the
 * anchored side still applies, the opposite side becomes auto.
 *
 * Spread this AFTER getMarginStyle() so its width/margins win.
 *
 * @param {Object} settings Element settings with width, blockAlign, margin.
 * @return {Object} CSS style object ({} when width is 100%).
 */
export function getBlockWidthStyle( settings = {} ) {
	const width = normalizeElementWidth( settings.width );
	if ( width === '100%' ) {
		return {};
	}

	const margin = settings.margin || {};
	const align = settings.blockAlign || 'left';

	const style = { width };
	if ( align === 'center' ) {
		style.marginLeft = 'auto';
		style.marginRight = 'auto';
	} else if ( align === 'right' ) {
		style.marginLeft = 'auto';
		style.marginRight = `${ margin.right || 0 }px`;
	} else {
		style.marginLeft = `${ margin.left || 0 }px`;
		style.marginRight = 'auto';
	}
	return style;
}

/**
 * Build a React style object from a border spec.
 *
 * Each side is emitted only when its width > 0 (0/empty => that side has no
 * border). Mirrors the PHP BaseRenderer::get_border_style() so editor and PDF
 * render identically.
 *
 * @param {Object} border                 Border spec.
 * @param {Object} [border.width]         Per-side widths { top, right, bottom, left } in px.
 * @param {string} [border.style='solid'] solid | dashed | dotted | double.
 * @param {string} [border.color]         Border color.
 * @param {number} [border.radius]        Border radius in px.
 * @return {Object} CSS style object with only the present sides + borderRadius.
 */
export function getBorderStyle( border = {} ) {
	const width = border.width || {};
	const style = border.style || 'solid';
	const color = border.color || '#000000';
	const radius = border.radius || 0;

	const css = {};
	if ( width.top ) {
		css.borderTop = `${ width.top }px ${ style } ${ color }`;
	}
	if ( width.right ) {
		css.borderRight = `${ width.right }px ${ style } ${ color }`;
	}
	if ( width.bottom ) {
		css.borderBottom = `${ width.bottom }px ${ style } ${ color }`;
	}
	if ( width.left ) {
		css.borderLeft = `${ width.left }px ${ style } ${ color }`;
	}
	if ( radius ) {
		css.borderRadius = `${ radius }px`;
	}
	return css;
}

/**
 * Get typography style object from settings.
 *
 * @param {Object} settings         Element settings.
 * @param {Object} documentSettings Document-level settings for inheritance.
 * @param {string} elementType      Element type (for schema-based inheritance).
 * @return {Object} CSS typography style object.
 */
export function getTypographyStyle( settings, documentSettings = {}, elementType = null ) {
	const defaults = getSchemaDefaults();

	// Apply inheritance if element type provided
	const effectiveSettings = elementType
		? applyInheritance( settings, elementType, documentSettings )
		: settings;

	const fontSize = effectiveSettings.fontSize || documentSettings?.defaultFontSize || defaults.fontSize || 12;
	const fontFamily = effectiveSettings.fontFamily || documentSettings?.defaultFontFamily || defaults.fontFamily || 'Arial, sans-serif';
	const fontWeight = effectiveSettings.fontWeight || documentSettings?.defaultFontWeight || defaults.fontWeight || 'normal';
	const fontStyle = effectiveSettings.fontStyle || documentSettings?.defaultFontStyle || defaults.fontStyle || 'normal';
	const color = effectiveSettings.color || documentSettings?.defaultColor || defaults.color || '#333333';
	const lineHeight = effectiveSettings.lineHeight || documentSettings?.defaultLineHeight || '';

	const textTransform = effectiveSettings.textTransform || '';
	const letterSpacing = effectiveSettings.letterSpacing;

	const style = {
		fontSize: `${ fontSize }px`,
		fontFamily,
		fontWeight,
		fontStyle,
		color,
		// Always set line-height for consistency with PDF output (DomPDF).
		// Use element setting if set, otherwise default to 1.3.
		lineHeight: lineHeight || '1.3',
	};

	if ( textTransform ) {
		style.textTransform = textTransform;
	}
	if ( letterSpacing !== undefined && letterSpacing !== '' ) {
		style.letterSpacing = `${ letterSpacing }px`;
	}

	return style;
}

/**
 * Get alignment style.
 *
 * @param {string} alignment Alignment value (left, center, right, justify).
 * @return {Object} CSS alignment style object.
 */
export function getAlignmentStyle( alignment ) {
	return {
		textAlign: alignment || 'left',
	};
}

/**
 * Get justify alignment helper values.
 *
 * @param {Object} settings Element settings with alignment, innerAlignment, valueWidth.
 * @return {Object} Justify alignment configuration.
 */
export function getJustifyConfig( settings ) {
	const alignment = settings.alignment || 'left';
	const isJustify = alignment === 'justify';
	const isJustifyFull = alignment === 'justify-full';
	const innerAlignment = settings.innerAlignment || 'right';
	const fixedWidth = settings.valueWidth || 100;

	// For justify, use innerAlignment (left or right)
	// For justify-full, we use space-between (label left, value right)
	const effectiveAlignment = isJustify ? innerAlignment : alignment;

	// Apply fixed width to Label when innerAlignment is 'left', otherwise to Value
	const labelStyle = isJustify && innerAlignment === 'left'
		? { display: 'inline-block', minWidth: `${ fixedWidth }px`, textAlign: 'left' }
		: {};
	const valueStyle = isJustify && innerAlignment === 'right'
		? { display: 'inline-block', minWidth: `${ fixedWidth }px`, textAlign: 'right' }
		: {};

	return {
		isJustify,
		isJustifyFull,
		effectiveAlignment,
		labelStyle,
		valueStyle,
	};
}

/**
 * Get combined block style (typography + alignment + margin).
 *
 * @param {Object} settings         Element settings.
 * @param {Object} documentSettings Document-level settings.
 * @param {string} elementType      Element type.
 * @return {Object} Combined CSS style object.
 */
export function getBlockStyle( settings, documentSettings = {}, elementType = null ) {
	return {
		...getTypographyStyle( settings, documentSettings, elementType ),
		...getAlignmentStyle( settings.alignment ),
		...getMarginStyle( settings.margin ),
	};
}

/**
 * Get table style (for label-value elements).
 *
 * @param {Object} settings         Element settings.
 * @param {Object} documentSettings Document-level settings.
 * @param {string} elementType      Element type.
 * @return {Object} CSS style object for table.
 */
export function getTableStyle( settings, documentSettings = {}, elementType = null ) {
	const typography = getTypographyStyle( settings, documentSettings, elementType );
	const { effectiveAlignment } = getJustifyConfig( settings );

	return {
		width: '100%',
		borderCollapse: 'collapse',
		...typography,
		textAlign: effectiveAlignment,
		...getMarginStyle( settings.margin ),
	};
}

/**
 * Format a number with thousand separators and decimal places.
 *
 * @param {number} value        The number to format.
 * @param {number} decimals     Number of decimal places (default 2).
 * @param {string} locale       Locale for formatting (default 'en-US').
 * @return {string} Formatted number string.
 */
export function formatNumber( value, decimals = 2, locale = 'en-US' ) {
	return parseFloat( value ).toLocaleString( locale, {
		minimumFractionDigits: decimals,
		maximumFractionDigits: decimals,
	} );
}

/**
 * Format currency value.
 *
 * @param {number} value    The value to format.
 * @param {string} currency Currency symbol.
 * @param {Object} options  Formatting options.
 * @return {string} Formatted currency string.
 */
export function formatCurrency( value, currency = '$', options = {} ) {
	const { prefix = '', freeText = null, decimals = 2 } = options;

	// Handle "free" text for zero shipping
	if ( freeText && value === 0 ) {
		return freeText;
	}

	const formattedValue = formatNumber( Math.abs( value ), decimals );
	return `${ prefix }${ currency }${ formattedValue }`;
}

/**
 * Format date according to format string.
 *
 * @param {string} dateStr   ISO date string (YYYY-MM-DD).
 * @param {string} formatStr Format string.
 * @return {string} Formatted date.
 */
export function formatDate( dateStr, formatStr ) {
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

/**
 * Get value from data source path.
 *
 * @param {Object} orderData  Order data object.
 * @param {string} dataSource Data source path (e.g., "order.total").
 * @return {*} Value at the path or null.
 */
export function getValueFromDataSource( orderData, dataSource ) {
	if ( ! dataSource || ! orderData ) {
		return null;
	}

	const path = dataSource.replace( /^order\./, '' );
	const parts = path.split( '.' );
	let value = orderData;

	for ( const part of parts ) {
		if ( value && typeof value === 'object' && part in value ) {
			value = value[ part ];
		} else {
			return null;
		}
	}

	return value;
}

/**
 * Sample order data for preview when no real order is selected.
 */
export const SAMPLE_ORDER = {
	id: 1234,
	number: '#1234',
	invoice_number: 'INV-2024-0001',
	original_invoice_number: 'INV-2024-0001',
	refund_reason: 'Item returned by customer',
	date_created: '2024-01-15',
	date_due: '2024-02-15',
	status: 'completed',
	payment_method: 'Credit Card',
	customer_note: 'Please leave the package at the front door. Call me if there are any issues with the delivery.',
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
			regular_price: 79.00,
			sale_price: 59.00,
			on_sale: true,
			total: 59.00,
			image: 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 40 40"%3E%3Crect fill="%23e0e0e0" width="40" height="40"/%3E%3Cpath fill="%23999" d="M16 12h8v2h-8zM12 16h16v2H12zM12 20h16v2H12zM12 24h12v2H12z"/%3E%3C/svg%3E',
		},
		{
			name: 'Plugin License - Annual',
			sku: 'PLUGIN-ANN-002',
			quantity: 2,
			price: 29.00,
			regular_price: 29.00,
			sale_price: null,
			on_sale: false,
			total: 58.00,
			image: 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 40 40"%3E%3Crect fill="%23e0e0e0" width="40" height="40"/%3E%3Cpath fill="%23999" d="M16 12h8v2h-8zM12 16h16v2H12zM12 20h16v2H12zM12 24h12v2H12z"/%3E%3C/svg%3E',
		},
		{
			name: 'Custom Development (hours)',
			sku: 'DEV-HOUR-003',
			quantity: 5,
			price: 60.00,
			regular_price: 75.00,
			sale_price: 60.00,
			on_sale: true,
			total: 300.00,
			image: 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 40 40"%3E%3Crect fill="%23e0e0e0" width="40" height="40"/%3E%3Cpath fill="%23999" d="M16 12h8v2h-8zM12 16h16v2H12zM12 20h16v2H12zM12 24h12v2H12z"/%3E%3C/svg%3E',
		},
	],
	subtotal: 492.00,
	discount: 49.20,
	shipping: 0,
	fees: 5.00,
	tax: 44.28,
	total: 487.08,
	currency: '$',
};

export default {
	getMarginStyle,
	normalizeElementWidth,
	getBlockWidthStyle,
	getBorderStyle,
	getTypographyStyle,
	getAlignmentStyle,
	getJustifyConfig,
	getBlockStyle,
	getTableStyle,
	formatNumber,
	formatCurrency,
	formatDate,
	getValueFromDataSource,
	SAMPLE_ORDER,
};
