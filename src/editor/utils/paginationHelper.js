/**
 * Pagination Helper utilities.
 *
 * Calculates page break positions for multi-page invoice preview.
 *
 * @package RockyThemes\WPInvoicePro
 */

// Conversion factor: 1mm = 3.7795px at 96 DPI
const MM_TO_PX = 3.7795;

/**
 * Calculate page break positions for invoice preview.
 *
 * Returns an array of Y positions (in pixels) where page breaks should occur.
 * Header appears only on first page, footer only on last page.
 * Table headers repeat on each page (handled by CSS).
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
	// Convert mm to px
	const pageHeightPx = pageHeightMm * MM_TO_PX;
	const paddingTopPx = paddingTopMm * MM_TO_PX;
	const paddingBottomPx = paddingBottomMm * MM_TO_PX;

	// First page available height:
	// Full page minus header, top padding, bottom padding
	// (footer will be at the end of the document, not on first page if content overflows)
	const firstPageContentHeight = pageHeightPx - headerHeightPx - paddingTopPx - paddingBottomPx;

	// Subsequent pages available height:
	// Full page minus top and bottom padding only (no header)
	const subsequentPageContentHeight = pageHeightPx - paddingTopPx - paddingBottomPx;

	// Total height needed = content + footer
	const totalContentNeeded = contentHeightPx + footerHeightPx;

	const pageBreaks = [];
	let currentPosition = firstPageContentHeight;
	let pageNumber = 2;

	// Small tolerance so sub-pixel / integer rounding in the measured section
	// heights and the mm->px conversion never produces a one-line spurious
	// overflow. A genuine next page always overflows by far more than this.
	const TOLERANCE_PX = 2;

	// Add page breaks while content meaningfully exceeds the current position.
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
