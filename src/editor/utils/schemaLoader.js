/**
 * Schema Loader for JavaScript.
 *
 * Loads and provides access to the unified element schema.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { __ } from '@wordpress/i18n';

// Import schema directly - webpack will bundle it
import schema from '../../../shared/element-schema.json';

/**
 * Get the full schema object.
 *
 * @return {Object} The element schema.
 */
export function getSchema() {
	return schema;
}

/**
 * Get all element definitions from schema.
 *
 * @return {Object} Map of element type to definition.
 */
export function getElements() {
	return schema.elements;
}

/**
 * Get element definition by type.
 *
 * @param {string} type Element type.
 * @return {Object|null} Element definition or null if not found.
 */
export function getElementDefinition( type ) {
	return schema.elements[ type ] || null;
}

/**
 * Check whether an element type is allowed to appear in a document type.
 *
 * Mirrors SchemaLoader::is_element_allowed_in_type() in PHP. An element may
 * declare a positive `documentTypes` show-map in the schema, e.g.
 * { invoice: true, receipt: false }. The element is allowed for a given
 * document type unless that key is explicitly false. An absent map, an absent
 * key, or a true value all mean "allowed" (default-allow).
 *
 * @param {string} type         Element type (e.g. 'payment_status').
 * @param {string} templateType Document type (invoice|receipt).
 * @return {boolean} True when the element may appear in this document type.
 */
export function isElementAllowedInType( type, templateType ) {
	if ( ! templateType ) {
		return true;
	}

	const definition = getElementDefinition( type );
	const map = definition?.documentTypes;
	if ( ! map || typeof map !== 'object' ) {
		return true;
	}

	// Only an explicit false hides the element; absent key ⇒ allowed.
	return map[ templateType ] !== false;
}

/**
 * Get element label by type, with optional template type override.
 *
 * @param {string} type         Element type.
 * @param {string} templateType Template type ('invoice', 'receipt').
 * @return {string} Element label or type as fallback.
 */
export function getElementLabel( type, templateType ) {
	const definition = getElementDefinition( type );
	if ( ! definition ) {
		return type;
	}

	// Check for template type overrides.
	if ( templateType && definition.typeOverrides?.[ templateType ]?.label ) {
		return __( definition.typeOverrides[ templateType ].label, 'rockythemes-invoice-builder-for-woocommerce' );
	}

	return definition.label ? __( definition.label, 'rockythemes-invoice-builder-for-woocommerce' ) : type;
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
 * Get element category by type.
 *
 * @param {string} type Element type.
 * @return {string} Category name.
 */
export function getElementCategory( type ) {
	const definition = getElementDefinition( type );
	return definition?.category || 'common';
}

/**
 * Get renderer type for element.
 *
 * @param {string} type Element type.
 * @return {string} Renderer name.
 */
export function getElementRenderer( type ) {
	const definition = getElementDefinition( type );
	return definition?.renderer || 'Text';
}

/**
 * Get renderer definition by name.
 *
 * @param {string} name Renderer name.
 * @return {Object|null} Renderer definition or null.
 */
export function getRendererDefinition( name ) {
	return schema.renderers[ name ] || null;
}

/**
 * Check if element supports variables.
 *
 * @param {string} type Element type.
 * @return {boolean} Whether variables are supported.
 */
export function elementSupportsVariables( type ) {
	const definition = getElementDefinition( type );
	return definition?.supportsVariables === true;
}

/**
 * Check if element is a container (can hold other elements).
 *
 * @param {string} type Element type.
 * @return {boolean} Whether element is a container.
 */
export function elementIsContainer( type ) {
	const definition = getElementDefinition( type );
	return definition?.isContainer === true;
}

/**
 * Check if element is a heading (uses heading color).
 *
 * @param {string} type Element type.
 * @return {boolean} Whether element is a heading.
 */
export function elementIsHeading( type ) {
	const definition = getElementDefinition( type );
	return definition?.isHeading === true;
}

/**
 * Get allowed sections for element type.
 *
 * @param {string} type Element type.
 * @return {Array} Allowed section names.
 */
export function getAllowedSections( type ) {
	const definition = getElementDefinition( type );
	return definition?.allowedSections || [ 'header', 'content', 'footer' ];
}

/**
 * Check if element can be placed in section.
 *
 * Note: Restrictions have been removed - all elements can be placed anywhere.
 *
 * @param {string} elementType Element type.
 * @param {string} section     Section name.
 * @return {boolean} Always returns true (no restrictions).
 */
export function canPlaceInSection( elementType, section ) {
	// No restrictions - all elements can be placed in any section.
	return true;
}

/**
 * Get data source for element (where value comes from).
 *
 * @param {string} type         Element type.
 * @param {string} templateType Optional template type for overrides.
 * @return {string|null} Data source path or null.
 */
export function getDataSource( type, templateType ) {
	const definition = getElementDefinition( type );
	if ( ! definition ) {
		return null;
	}

	if ( templateType && definition.typeOverrides?.[ templateType ]?.dataSource ) {
		return definition.typeOverrides[ templateType ].dataSource;
	}

	return definition.dataSource || null;
}

/**
 * Get value formatting configuration for element.
 *
 * @param {string} type Element type.
 * @return {Object|null} Value formatting config or null.
 */
export function getValueFormatting( type ) {
	const definition = getElementDefinition( type );
	return definition?.valueFormatting || null;
}

/**
 * Get default settings for element type.
 *
 * @param {string} type         Element type.
 * @param {string} templateType Optional template type for default overrides.
 * @return {Object} Default settings.
 */
export function getDefaultSettings( type, templateType ) {
	const definition = getElementDefinition( type );
	if ( ! definition?.properties ) {
		return {};
	}

	const defaults = {};
	for ( const [ key, prop ] of Object.entries( definition.properties ) ) {
		if ( prop.default !== undefined ) {
			// Handle special date defaults
			if ( prop.default === 'today' ) {
				defaults[ key ] = new Date().toISOString().split( 'T' )[ 0 ];
			} else if ( prop.default === 'today+30' ) {
				defaults[ key ] = new Date( Date.now() + 30 * 24 * 60 * 60 * 1000 )
					.toISOString()
					.split( 'T' )[ 0 ];
			} else {
				defaults[ key ] = prop.default;
			}
		} else if ( prop.inherits ) {
			// Leave empty to trigger inheritance
			defaults[ key ] = '';
		}
	}

	// Apply template type default overrides.
	if ( templateType && definition.typeOverrides?.[ templateType ]?.defaults ) {
		Object.assign( defaults, definition.typeOverrides[ templateType ].defaults );
	}

	return defaults;
}

/**
 * Get property definition for element.
 *
 * @param {string} elementType Element type.
 * @param {string} propName    Property name.
 * @return {Object|null} Property definition or null.
 */
export function getPropertyDefinition( elementType, propName ) {
	const definition = getElementDefinition( elementType );
	return definition?.properties?.[ propName ] || null;
}

/**
 * Get list of properties that support variables for element type.
 *
 * @param {string} type Element type.
 * @return {Array} Property names that support variables.
 */
export function getVariableProperties( type ) {
	const definition = getElementDefinition( type );
	if ( ! definition?.properties ) {
		return [];
	}

	const variableProps = [];
	for ( const [ key, prop ] of Object.entries( definition.properties ) ) {
		if ( prop.supportsVariables ) {
			variableProps.push( key );
		}
	}

	// Also check element-level supportsVariables for text property
	if ( definition.supportsVariables && definition.properties.text ) {
		if ( ! variableProps.includes( 'text' ) ) {
			variableProps.push( 'text' );
		}
	}

	return variableProps;
}

/**
 * Get all elements in a category.
 *
 * @param {string} category Category name.
 * @return {Array} Array of element types in the category.
 */
export function getElementsByCategory( category ) {
	const elements = [];
	for ( const [ type, definition ] of Object.entries( schema.elements ) ) {
		if ( definition.category === category ) {
			elements.push( type );
		}
	}
	return elements;
}

/**
 * Get all categories with their elements.
 *
 * @param {string} templateType Optional template type for label overrides.
 * @return {Object} Map of category name to array of element types.
 */
export function getCategorizedElements( templateType ) {
	const categorized = {};

	// Initialize categories in order
	for ( const [ name, cat ] of Object.entries( schema.categories ) ) {
		categorized[ name ] = {
			label: __( cat.label, 'rockythemes-invoice-builder-for-woocommerce' ),
			order: cat.order,
			elements: [],
		};
	}

	// Apply category label overrides for template type.
	if ( templateType ) {
		for ( const [ name, cat ] of Object.entries( categorized ) ) {
			const catDef = schema.categories[ name ];
			if ( catDef?.typeOverrides?.[ templateType ]?.label ) {
				categorized[ name ].label = __( catDef.typeOverrides[ templateType ].label, 'rockythemes-invoice-builder-for-woocommerce' );
			}
		}
	}

	// Add elements to categories
	for ( const [ type, definition ] of Object.entries( schema.elements ) ) {
		// Skip globally hidden elements (e.g. text_logo).
		if ( definition.hidden ) {
			continue;
		}

		// Skip elements not allowed for this template/document type.
		if ( ! isElementAllowedInType( type, templateType ) ) {
			continue;
		}

		// Skip elements hidden by server-side conditions (e.g. missing plugins).
		const hiddenElements = window.wpinvoiceProEditor?.hiddenElements || [];
		if ( hiddenElements.includes( type ) ) {
			continue;
		}

		const category = definition.category || 'common';
		if ( categorized[ category ] ) {
			// Apply template type label override if available.
			const rawLabel = ( templateType && definition.typeOverrides?.[ templateType ]?.label )
				? definition.typeOverrides[ templateType ].label
				: definition.label;
			const label = rawLabel ? __( rawLabel, 'rockythemes-invoice-builder-for-woocommerce' ) : type;

			categorized[ category ].elements.push( {
				type,
				label,
				icon: definition.icon,
			} );
		}
	}

	return categorized;
}

/**
 * Get schema defaults (fallback values).
 *
 * @return {Object} Default values for typography, etc.
 */
export function getSchemaDefaults() {
	return schema.defaults || {};
}

/**
 * Apply inheritance to element settings.
 * Fills in empty values with inherited values from document settings.
 *
 * @param {Object} settings         Element settings.
 * @param {string} elementType      Element type.
 * @param {Object} documentSettings Document-level settings.
 * @return {Object} Settings with inheritance applied.
 */
export function applyInheritance( settings, elementType, documentSettings ) {
	const definition = getElementDefinition( elementType );
	if ( ! definition?.properties ) {
		return settings;
	}

	const defaults = getSchemaDefaults();
	const result = { ...settings };

	for ( const [ key, prop ] of Object.entries( definition.properties ) ) {
		// Skip if already has a value
		if ( result[ key ] !== '' && result[ key ] !== undefined && result[ key ] !== null ) {
			continue;
		}

		// Try to inherit from document settings
		if ( prop.inherits && documentSettings?.[ prop.inherits ] ) {
			result[ key ] = documentSettings[ prop.inherits ];
		} else if ( prop.fallbackInherits && documentSettings?.[ prop.fallbackInherits ] ) {
			// Try fallback inheritance
			result[ key ] = documentSettings[ prop.fallbackInherits ];
		} else if ( prop.defaultFallback !== undefined ) {
			// Use default fallback value
			result[ key ] = prop.defaultFallback;
		} else if ( prop.inherits && defaults[ prop.inherits.replace( 'default', '' ).toLowerCase() ] ) {
			// Use schema defaults
			const schemaKey = prop.inherits.replace( 'default', '' ).toLowerCase();
			result[ key ] = defaults[ schemaKey ];
		}
	}

	return result;
}

/**
 * Convert ELEMENT_DEFINITIONS format to array for backward compatibility.
 * Used during migration period.
 *
 * @return {Array} Array of element definitions in legacy format.
 */
export function toLegacyFormat() {
	const legacyElements = [];

	for ( const [ type, definition ] of Object.entries( schema.elements ) ) {
		const properties = Object.keys( definition.properties || {} );

		legacyElements.push( {
			type,
			label: definition.label,
			icon: definition.icon,
			category: definition.category,
			allowedSections: definition.allowedSections,
			properties,
			defaultSettings: getDefaultSettings( type ),
		} );
	}

	return legacyElements;
}

export default {
	getSchema,
	getElements,
	getElementDefinition,
	getElementLabel,
	getElementIcon,
	getElementCategory,
	getElementRenderer,
	getRendererDefinition,
	elementSupportsVariables,
	elementIsContainer,
	elementIsHeading,
	getAllowedSections,
	canPlaceInSection,
	getDataSource,
	getValueFormatting,
	getDefaultSettings,
	getPropertyDefinition,
	getVariableProperties,
	getElementsByCategory,
	getCategorizedElements,
	getSchemaDefaults,
	applyInheritance,
	toLegacyFormat,
};
