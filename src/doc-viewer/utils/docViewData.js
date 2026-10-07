/**
 * Document viewer data contract.
 *
 * Single place that reads the PHP-localized global.
 *
 * @package RockyThemes\WPInvoicePro
 */

/**
 * Download filename prefix per document type.
 */
const FILE_PREFIXES = {
	invoice: 'invoice',
	receipt: 'receipt',
};

/**
 * Read the localized viewer data.
 *
 * @return {Object} Raw localized data.
 */
export function getDocViewData() {
	return window.wpinvoiceDocView || {};
}

/**
 * Resolve the download filename prefix for a document type.
 *
 * @param {string} docType Document type.
 * @return {string} Filename prefix.
 */
export function getFilePrefix( docType ) {
	return FILE_PREFIXES[ docType ] || FILE_PREFIXES.invoice;
}

/**
 * Resolve the archive filename for a document type.
 *
 * @param {string} docType Document type.
 * @return {string} Archive filename.
 */
export function getArchiveName( docType ) {
	return `${ getFilePrefix( docType ) }s.zip`;
}
