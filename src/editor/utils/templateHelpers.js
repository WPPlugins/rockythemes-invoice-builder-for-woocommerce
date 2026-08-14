/**
 * Template Helper Functions.
 *
 * Shared utilities for template data transformation.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { isElementAllowedInType } from './schemaLoader';

/**
 * Transform flat elements array to grouped format.
 *
 * The API returns elements as a flat array with 'section' property.
 * Components like PreviewModal and BulkPrint expect { header: [], content: [], footer: [] }.
 *
 * @param {Array} elements Flat array of elements with 'section' property.
 * @return {Object} Grouped elements { header: [], content: [], footer: [] }.
 */
export function transformElements( elements ) {
	if ( ! elements || ! Array.isArray( elements ) ) {
		return { header: [], content: [], footer: [] };
	}

	const grouped = {
		header: [],
		content: [],
		footer: [],
	};

	elements.forEach( ( element ) => {
		const section = element.section || 'content';
		if ( grouped[ section ] ) {
			grouped[ section ].push( element );
		}
	} );

	return grouped;
}

/**
 * Filter grouped elements by document type, recursing into columns children.
 *
 * Enforces the schema's per-type visibility (mirrors the server-side filter in
 * TemplateRenderer): an element is dropped when its `documentTypes` map marks
 * the given type as false. Shared by the editor load path and the document
 * preview so disallowed elements are never rendered, regardless of what was
 * stored in the template.
 *
 * @param {Object} grouped      Grouped elements { header, content, footer }.
 * @param {string} templateType Document type (invoice|receipt).
 * @return {Object} Filtered grouped elements.
 */
export function filterElementsByType( grouped, templateType ) {
	if ( ! templateType || ! grouped || typeof grouped !== 'object' ) {
		return grouped;
	}

	const filterList = ( list ) => {
		if ( ! Array.isArray( list ) ) {
			return list;
		}

		return list
			.filter( ( el ) => isElementAllowedInType( el.element_type || el.type, templateType ) )
			.map( ( el ) => {
				const columns = el.settings?.columns;
				if ( el.element_type === 'columns' && Array.isArray( columns ) ) {
					return {
						...el,
						settings: {
							...el.settings,
							columns: columns.map( ( col ) =>
								Array.isArray( col ) ? filterList( col ) : col
							),
						},
					};
				}
				return el;
			} );
	};

	const result = {};
	for ( const section of Object.keys( grouped ) ) {
		result[ section ] = filterList( grouped[ section ] );
	}

	return result;
}

export default {
	transformElements,
	filterElementsByType,
};
