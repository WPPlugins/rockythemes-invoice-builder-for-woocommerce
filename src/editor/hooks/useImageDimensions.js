/**
 * Hook to load image dimensions.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useState, useEffect } from '@wordpress/element';

/**
 * Load natural dimensions of an image URL.
 *
 * @param {string} imageUrl Image URL.
 * @return {Object|null} Image dimensions { width, height } or null.
 */
export default function useImageDimensions( imageUrl ) {
	const [ dimensions, setDimensions ] = useState( null );

	useEffect( () => {
		if ( ! imageUrl ) {
			setDimensions( null );
			return;
		}

		const img = new Image();
		img.onload = () => {
			setDimensions( { width: img.naturalWidth, height: img.naturalHeight } );
		};
		img.onerror = () => {
			setDimensions( null );
		};
		img.src = imageUrl;
	}, [ imageUrl ] );

	return dimensions;
}
