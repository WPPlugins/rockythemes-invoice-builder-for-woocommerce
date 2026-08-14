/**
 * Invoice Paper Component.
 *
 * Reusable component for rendering invoice paper.
 * Used by PreviewModal and BulkPrint to ensure consistent rendering.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useState, useEffect, useRef, useCallback } from '@wordpress/element';
import { renderElement } from '../utils/elementRenderer';
import { calculatePageBreaks } from '../utils/paginationHelper';
import { getBorderStyle } from '../utils/styleHelpers';

/**
 * Get section-specific styles (padding, background).
 *
 * @param {Object}      settings        Document settings.
 * @param {string}      sectionName     Section name (header, content, footer).
 * @param {Object|null} bgDimensions    Optional background image dimensions { width, height }.
 * @return {Object} Section styles.
 */
function getSectionStyle( settings, sectionName, bgDimensions = null ) {
	const sectionPadding = settings[ `${ sectionName }Padding` ] || { top: 0, right: 0, bottom: 0, left: 0 };
	const sectionBgColor = settings[ `${ sectionName }BackgroundColor` ] || '';
	const sectionBgImage = settings[ `${ sectionName }BackgroundImage` ] || '';
	const sectionBgPositionX = settings[ `${ sectionName }BackgroundPositionX` ] ?? 0;
	const sectionBgPositionY = settings[ `${ sectionName }BackgroundPositionY` ] ?? 0;
	const sectionBgScale = settings[ `${ sectionName }BackgroundWidth` ] ?? 100;

	// Calculate background size based on original image dimensions and scale.
	let backgroundSizeValue = 'auto';
	if ( bgDimensions && sectionBgScale !== 100 ) {
		const scaledWidth = Math.round( bgDimensions.width * sectionBgScale / 100 );
		backgroundSizeValue = `${ scaledWidth }px auto`;
	}

	return {
		paddingTop: sectionPadding.top ? `${ sectionPadding.top }px` : undefined,
		paddingRight: sectionPadding.right ? `${ sectionPadding.right }px` : undefined,
		paddingBottom: sectionPadding.bottom ? `${ sectionPadding.bottom }px` : undefined,
		paddingLeft: sectionPadding.left ? `${ sectionPadding.left }px` : undefined,
		backgroundColor: sectionBgColor || undefined,
		backgroundImage: sectionBgImage ? `url(${ sectionBgImage })` : undefined,
		backgroundPosition: `calc(50% + ${ sectionBgPositionX }px) ${ sectionBgPositionY }px`,
		backgroundSize: backgroundSizeValue,
		backgroundRepeat: 'no-repeat',
	};
}

/**
 * Invoice Paper component.
 *
 * Renders a single invoice paper with header, content, and footer sections.
 *
 * @param {Object}  props                       Component props.
 * @param {Object}  props.template              Template data with orientation.
 * @param {Object}  props.elements              Grouped elements { header: [], content: [], footer: [] }.
 * @param {Object}  props.orderData             Order data for variable replacement.
 * @param {Object}  props.documentSettings      Template settings.
 * @param {string}  props.className             Optional additional class name.
 * @param {Object}  props.style                 Optional additional inline styles.
 * @param {Object}  props.printRef              Optional ref for printing.
 * @param {Object}  props.sectionBgDimensions   Optional background image dimensions { header: {width, height}, content: {...}, footer: {...} }.
 * @return {JSX.Element} Invoice paper component.
 */
export default function InvoicePaper( {
	template,
	elements,
	orderData,
	documentSettings,
	className = '',
	style = {},
	printRef = null,
	sectionBgDimensions = {},
	showPageBreaks = false,
} ) {
	const isLandscape = template?.orientation === 'landscape';
	const settings = documentSettings || {};


	// Refs for measuring section heights.
	const paperRef = useRef( null );
	const headerRef = useRef( null );
	const contentRef = useRef( null );
	const footerRef = useRef( null );
	// Inner wrapper around the content children. The content SECTION has
	// flex-grow:1 inside a min-height paper, so it stretches to fill the page;
	// measuring it directly would report a near-full-page height. The inner
	// wrapper is a plain block, so its height is the content's NATURAL height.
	const contentInnerRef = useRef( null );

	// State for page breaks.
	const [ pageBreaks, setPageBreaks ] = useState( [] );

	// Paper paddings (in mm).
	const paddingTop = settings.paddingTop ?? 20;
	const paddingRight = settings.paddingRight ?? 20;
	const paddingBottom = settings.paddingBottom ?? 20;
	const paddingLeft = settings.paddingLeft ?? 20;
	const backgroundColor = settings.backgroundColor || '#ffffff';

	// Calculate page breaks when content changes.
	const recalculatePageBreaks = useCallback( () => {
		if ( ! showPageBreaks || ! headerRef.current || ! contentRef.current || ! footerRef.current ) {
			setPageBreaks( [] );
			return;
		}

		const headerHeight = headerRef.current.offsetHeight;
		// Use the inner wrapper's natural height (+ the section's own vertical
		// padding) instead of the stretched section's scrollHeight, otherwise
		// the flex-grow stretch inflates it to ~a full page and forces a
		// spurious page break right above the bottom-pinned footer.
		let contentHeight;
		if ( contentInnerRef.current ) {
			const contentCS = window.getComputedStyle( contentRef.current );
			const contentVPad = ( parseFloat( contentCS.paddingTop ) || 0 ) + ( parseFloat( contentCS.paddingBottom ) || 0 );
			contentHeight = contentInnerRef.current.offsetHeight + contentVPad;
		} else {
			contentHeight = contentRef.current.scrollHeight;
		}
		const footerHeight = footerRef.current.offsetHeight;
		const pageHeight = isLandscape ? 210 : 297;

		const breaks = calculatePageBreaks( {
			pageHeightMm: pageHeight,
			headerHeightPx: headerHeight,
			footerHeightPx: footerHeight,
			paddingTopMm: paddingTop,
			paddingBottomMm: paddingBottom,
			contentHeightPx: contentHeight,
		} );

		setPageBreaks( breaks );
	}, [ showPageBreaks, isLandscape, paddingTop, paddingBottom ] );

	// Recalculate on mount and when elements change.
	useEffect( () => {
		recalculatePageBreaks();

		// Also recalculate after a short delay to ensure elements are rendered.
		const timeout = setTimeout( recalculatePageBreaks, 100 );
		return () => clearTimeout( timeout );
	}, [ recalculatePageBreaks, elements ] );

	// Watermark settings.
	const watermarkImage = settings.watermarkImage || '';
	const watermarkOpacity = settings.watermarkOpacity ?? 30;
	const watermarkRotation = settings.watermarkRotation ?? 0;
	const watermarkScale = settings.watermarkScale ?? 100;
	const watermarkTop = settings.watermarkTop ?? 50;
	const watermarkLeft = settings.watermarkLeft ?? 50;

	// Paper style.
	// When showPageBreaks is true, use min-height instead of fixed height
	// to allow content to overflow and show page break indicators.
	const paperStyle = {
		width: isLandscape ? '297mm' : '210mm',
		...( showPageBreaks
			? { minHeight: isLandscape ? '210mm' : '297mm' }
			: { height: isLandscape ? '210mm' : '297mm' }
		),
		padding: `${ paddingTop }mm ${ paddingRight }mm ${ paddingBottom }mm ${ paddingLeft }mm`,
		background: backgroundColor,
		// Document-level (page) border.
		...getBorderStyle( {
			width: settings.borderWidth,
			style: settings.borderStyle || 'solid',
			color: settings.borderColor || '#000000',
			radius: settings.borderRadius || 0,
		} ),
		/*boxShadow: '0 2px 20px rgba(0, 0, 0, 0.2)',*/
		margin: '0 auto',
		fontSize: '12px',
		lineHeight: '1.4',
		color: '#333333',
		position: 'relative',
		boxSizing: 'border-box',
		// Flexbox to push footer to bottom.
		display: 'flex',
		flexDirection: 'column',
		...style,
	};

	// Watermark style.
	const watermarkStyle = watermarkImage ? {
		position: 'absolute',
		top: `${ watermarkTop }%`,
		left: `${ watermarkLeft }%`,
		transform: `translate(-50%, -50%) rotate(${ watermarkRotation }deg) scale(${ watermarkScale / 100 })`,
		opacity: watermarkOpacity / 100,
		pointerEvents: 'none',
		zIndex: 0,
	} : {};

	// Create render context for preview mode.
	const renderContext = {
		orderData,
		documentSettings,
		mode: 'preview',
	};

	const paperClassName = `wpinvoice-preview-paper ${ className }`.trim();

	// Combine refs for paper element.
	const setPaperRef = ( node ) => {
		paperRef.current = node;
		if ( printRef ) {
			if ( typeof printRef === 'function' ) {
				printRef( node );
			} else {
				printRef.current = node;
			}
		}
	};

	return (
		<div className={ paperClassName } ref={ setPaperRef } style={ paperStyle }>
			{/* Watermark Layer */}
			{ watermarkImage && (
				<div className="wpinvoice-preview-watermark" style={ watermarkStyle }>
					<img src={ watermarkImage } alt="Watermark" />
				</div>
			) }

			{/* Page Break Indicators */}
			{ showPageBreaks && pageBreaks.map( ( breakInfo ) => (
				<div
					key={ `page-break-${ breakInfo.pageNumber }` }
					className="wpinvoice-page-break-indicator"
					style={ {
						position: 'absolute',
						top: `${ breakInfo.position }px`,
						left: 0,
						right: 0,
						zIndex: 100,
						pointerEvents: 'none',
					} }
				>
					<span className="wpinvoice-page-break-label">
						Page { breakInfo.pageNumber }
					</span>
				</div>
			) ) }

			{/* Header Section */}
			<div
				ref={ headerRef }
				className="wpinvoice-preview-section wpinvoice-preview-header"
				style={ { flexShrink: 0, ...getSectionStyle( settings, 'header', sectionBgDimensions.header ) } }
			>
				{ elements.header.map( ( element ) => (
					<div key={ element.id }>
						{ renderElement( element, renderContext ) }
					</div>
				) ) }
			</div>

			{/* Content Section */}
			<div
				ref={ contentRef }
				className="wpinvoice-preview-section wpinvoice-preview-content"
				style={ { flexGrow: 1, ...getSectionStyle( settings, 'content', sectionBgDimensions.content ) } }
			>
				<div ref={ contentInnerRef }>
					{ elements.content.map( ( element ) => (
						<div key={ element.id }>
							{ renderElement( element, renderContext ) }
						</div>
					) ) }
				</div>
			</div>

			{/* Footer Section - pushed to bottom */}
			<div
				ref={ footerRef }
				className="wpinvoice-preview-section wpinvoice-preview-footer"
				style={ { marginTop: 'auto', flexShrink: 0, ...getSectionStyle( settings, 'footer', sectionBgDimensions.footer ) } }
			>
				{ elements.footer.map( ( element ) => (
					<div key={ element.id }>
						{ renderElement( element, renderContext ) }
					</div>
				) ) }
			</div>
		</div>
	);
}
