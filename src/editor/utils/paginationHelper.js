/**
 * Page break positions for the multi-page invoice preview.
 *
 * @package RockyThemes\WPInvoicePro
 */

// Conversion factor: 1mm = 3.7795px at 96 DPI
const MM_TO_PX = 3.7795;

/**
 * Calculate page break positions for the invoice preview.
 *
 * The header is on the first page only, the footer on the last.
 *
 * @param {Object}  options                  Calculation options.
 * @param {number}  options.pageHeightMm     Page height in mm (297 for A4 portrait, 210 for landscape).
 * @param {number}  options.headerHeightPx   Header section height in pixels.
 * @param {number}  options.footerHeightPx   Footer section height in pixels.
 * @param {number}  options.paddingTopMm     Page padding top in mm.
 * @param {number}  options.paddingBottomMm  Page padding bottom in mm.
 * @param {number}  options.contentHeightPx  Total content section height in pixels.
 * @return {Array<Object>} Array of page break objects with position and page number.
 */
export function calculatePageBreaks( {
	pageHeightMm = 297,
	headerHeightPx = 0,
	footerHeightPx = 0,
	paddingTopMm = 20,
	paddingBottomMm = 20,
	contentHeightPx = 0,
} ) {
	const pageHeightPx = pageHeightMm * MM_TO_PX;
	const paddingTopPx = paddingTopMm * MM_TO_PX;
	const paddingBottomPx = paddingBottomMm * MM_TO_PX;

	// The footer is not subtracted: it sits at the end of the document, not on the first page.
	const firstPageContentHeight = pageHeightPx - headerHeightPx - paddingTopPx - paddingBottomPx;

	// Later pages carry no header.
	const subsequentPageContentHeight = pageHeightPx - paddingTopPx - paddingBottomPx;

	const totalContentNeeded = contentHeightPx + footerHeightPx;

	const pageBreaks = [];
	let currentPosition = firstPageContentHeight;
	let pageNumber = 2;

	// Tolerance for rounding in the measured heights. A real page overflow is far larger.
	const TOLERANCE_PX = 2;

	while ( currentPosition + TOLERANCE_PX < totalContentNeeded ) {
		pageBreaks.push( {
			position: currentPosition + headerHeightPx, // Offset by header height for absolute positioning
			pageNumber,
		} );
		currentPosition += subsequentPageContentHeight;
		pageNumber++;
	}

	return pageBreaks;
}

/**
 * Check if content will overflow to multiple pages.
 *
 * @param {Object} options Same options as calculatePageBreaks.
 * @return {boolean} True if content will overflow to multiple pages.
 */
export function willOverflow( options ) {
	return calculatePageBreaks( options ).length > 0;
}

/**
 * Get total number of pages.
 *
 * @param {Object} options Same options as calculatePageBreaks.
 * @return {number} Total number of pages (minimum 1).
 */
export function getTotalPages( options ) {
	return calculatePageBreaks( options ).length + 1;
}

/**
 * Convert mm to pixels.
 *
 * @param {number} mm Value in millimeters.
 * @return {number} Value in pixels.
 */
export function mmToPx( mm ) {
	return mm * MM_TO_PX;
}

/**
 * Convert pixels to mm.
 *
 * @param {number} px Value in pixels.
 * @return {number} Value in millimeters.
 */
export function pxToMm( px ) {
	return px / MM_TO_PX;
}
