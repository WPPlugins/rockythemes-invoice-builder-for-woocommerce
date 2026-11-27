/**
 * Image helpers for template export and import.
 *
 * @package RockyThemes\WPInvoicePro
 */

/**
 * Image-holding settings keys at template (document) level.
 */
const TEMPLATE_IMAGE_KEYS = [
	'headerBackgroundImage',
	'contentBackgroundImage',
	'footerBackgroundImage',
];

/**
 * Check if a URL is a valid HTTP image URL.
 *
 * @param {*} val Value to check.
 * @return {boolean} True if it's an HTTP URL string.
 */
function isHttpUrl( val ) {
	return val && typeof val === 'string' && val.startsWith( 'http' );
}

/**
 * Scan a single element (and its nested column children) for image URLs.
 *
 * @param {Object}   el       Element object with settings.
 * @param {Function} callback Called with each image URL found.
 */
function scanElementImages( el, callback ) {
	const settings = el.settings || {};

	// Direct imageUrl (logo, image elements).
	if ( isHttpUrl( settings.imageUrl ) ) {
		callback( settings.imageUrl );
	}

	if ( Array.isArray( settings.columnSettings ) ) {
		settings.columnSettings.forEach( ( col ) => {
			if ( col?.backgroundImage && isHttpUrl( col.backgroundImage ) ) {
				callback( col.backgroundImage );
			}
		} );
	}

	// Nested elements inside columns (settings.columns = [ [el, el], [el] ]).
	if ( Array.isArray( settings.columns ) ) {
		settings.columns.forEach( ( columnElements ) => {
			if ( Array.isArray( columnElements ) ) {
				columnElements.forEach( ( nestedEl ) => {
					scanElementImages( nestedEl, callback );
				} );
			}
		} );
	}
}

/**
 * Flatten elements from Redux store format or flat array.
 *
 * @param {Object|Array} elements Elements in either format.
 * @return {Array} Flat array of elements.
 */
function flattenElements( elements ) {
	if ( Array.isArray( elements ) ) {
		return elements;
	}
	if ( elements && typeof elements === 'object' ) {
		return [
			...( elements.header || [] ),
			...( elements.content || [] ),
			...( elements.footer || [] ),
		];
	}
	return [];
}

/**
 * Extract all image URLs from export data.
 *
 * @param {Object} exportData Full export data object.
 * @return {Object} Map of { originalUrl: 'images/filename.ext' }.
 */
export function extractImageUrls( exportData ) {
	const urls = {};
	const usedNames = new Set();

	const addUrl = ( url ) => {
		if ( ! url || typeof url !== 'string' || urls[ url ] ) {
			return;
		}

		if ( url.startsWith( 'data:' ) || ! url.startsWith( 'http' ) ) {
			return;
		}

		let name = decodeURIComponent( url.split( '/' ).pop().split( '?' )[ 0 ] );

		if ( usedNames.has( name ) ) {
			const dotIndex = name.lastIndexOf( '.' );
			if ( dotIndex > 0 ) {
				name = name.slice( 0, dotIndex ) + '-' + ( Object.keys( urls ).length + 1 ) + name.slice( dotIndex );
			} else {
				name = name + '-' + ( Object.keys( urls ).length + 1 );
			}
		}

		usedNames.add( name );
		urls[ url ] = 'images/' + name;
	};

	const tpl = exportData?.template;
	if ( ! tpl ) {
		return urls;
	}

	TEMPLATE_IMAGE_KEYS.forEach( ( key ) => {
		if ( tpl.settings?.[ key ] ) {
			addUrl( tpl.settings[ key ] );
		}
	} );

	( tpl.elements || [] ).forEach( ( el ) => {
		scanElementImages( el, addUrl );
	} );

	return urls;
}

/**
 * Check if a template contains any images.
 *
 * Elements may be the Redux store object or a flat array.
 *
 * @param {Object}       template Template object with settings.
 * @param {Object|Array} elements Elements object or array.
 * @return {boolean} True if any images are found.
 */
export function templateHasImages( template, elements ) {
	if ( ! template ) {
		return false;
	}

	for ( const key of TEMPLATE_IMAGE_KEYS ) {
		if ( isHttpUrl( template.settings?.[ key ] ) ) {
			return true;
		}
	}

	let found = false;
	flattenElements( elements ).forEach( ( el ) => {
		if ( ! found ) {
			scanElementImages( el, () => {
				found = true;
			} );
		}
	} );

	return found;
}
