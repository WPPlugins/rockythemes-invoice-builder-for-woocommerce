/**
 * PDF fetch + download helpers.
 *
 * @package RockyThemes\WPInvoicePro
 */

/**
 * Fetch a document PDF as a blob.
 *
 * Uses the REST nonce rather than a plain link so the request is authenticated
 * the same way the editor's preview is.
 *
 * @param {Object} order     Order data carrying `pdfUrl`.
 * @param {string} restNonce REST API nonce.
 * @return {Promise<{blob: Blob, filename: string|null}|null>} Blob and the
 *         server-provided filename, or null when there is nothing to fetch.
 * @throws {Error} When the request fails.
 */
export async function fetchPdf( order, restNonce ) {
	if ( ! order?.pdfUrl ) {
		return null;
	}

	const response = await fetch( order.pdfUrl, {
		credentials: 'same-origin',
		headers: {
			'X-WP-Nonce': restNonce,
		},
	} );

	if ( ! response.ok ) {
		throw new Error( `HTTP ${ response.status }` );
	}

	// Prefer the server's filename so the download matches the numbering scheme.
	let filename = null;
	const contentDisposition = response.headers.get( 'Content-Disposition' );
	if ( contentDisposition ) {
		const match = contentDisposition.match( /filename="?([^";\n]+)"?/i );
		if ( match ) {
			filename = match[ 1 ];
		}
	}

	return { blob: await response.blob(), filename };
}

/**
 * Trigger a browser download for a blob.
 *
 * @param {Blob}   blob     Blob to save.
 * @param {string} filename Filename to save as.
 * @return {void}
 */
export function saveBlob( blob, filename ) {
	const url = window.URL.createObjectURL( blob );
	const link = document.createElement( 'a' );
	link.href = url;
	link.download = filename;
	document.body.appendChild( link );
	link.click();
	document.body.removeChild( link );
	window.URL.revokeObjectURL( url );
}

/**
 * Download a single document PDF.
 *
 * @param {Object} order      Order data carrying `pdfUrl`.
 * @param {string} restNonce  REST API nonce.
 * @param {string} filePrefix Fallback filename prefix.
 * @return {Promise<void>}
 */
export async function downloadPdf( order, restNonce, filePrefix ) {
	const result = await fetchPdf( order, restNonce );

	if ( ! result ) {
		return;
	}

	saveBlob(
		result.blob,
		result.filename || `${ filePrefix }-${ order.orderNumber || order.id }.pdf`
	);
}
