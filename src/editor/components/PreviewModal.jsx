/**
 * Template preview modal.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useState, useEffect, useRef, useMemo, createPortal } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { useSelector } from 'react-redux';
import { SAMPLE_ORDER } from '../utils/styleHelpers';
import InvoicePaper from './InvoicePaper';
import useImageDimensions from '../hooks/useImageDimensions';

/**
 * Zoom levels available for preview.
 */
const ZOOM_LEVELS = [ 50, 75, 100, 125, 150 ];

/**
 * Preview Modal component.
 *
 * @param {Object}   props              Component props.
 * @param {boolean}  props.isOpen       Whether modal is open.
 * @param {Function} props.onClose      Close handler.
 * @param {Object}   props.templateData Optional template data (for standalone use).
 * @param {Object}   props.elementsData Optional elements data (for standalone use).
 * @param {Object}   props.orderData    Optional order data (for standalone use).
 * @return {JSX.Element|null} PreviewModal component.
 */
export default function PreviewModal( { isOpen, onClose, templateData, elementsData, orderData: orderDataProp } ) {
	// Props take precedence over the store, for use outside the editor.
	const reduxState = useSelector( ( state ) => state?.template ) || {};
	const template = templateData || reduxState.template;
	const elements = elementsData || reduxState.elements;
	const previewOrder = orderDataProp || reduxState.previewOrder;

	const modalRef = useRef( null );
	const printRef = useRef( null );

	const [ zoomLevel, setZoomLevel ] = useState( 100 );

	const orderData = useMemo( () => {
		if ( previewOrder ) {
			return previewOrder;
		}
		return SAMPLE_ORDER;
	}, [ previewOrder ] );

	const isRealOrder = !! previewOrder;

	const documentSettings = template?.settings || {};

	const headerBgUrl = documentSettings.headerBackgroundImage || '';
	const contentBgUrl = documentSettings.contentBackgroundImage || '';
	const footerBgUrl = documentSettings.footerBackgroundImage || '';

	const headerBgDimensions = useImageDimensions( headerBgUrl );
	const contentBgDimensions = useImageDimensions( contentBgUrl );
	const footerBgDimensions = useImageDimensions( footerBgUrl );

	/**
	 * Handle zoom in.
	 */
	const handleZoomIn = () => {
		const currentIndex = ZOOM_LEVELS.indexOf( zoomLevel );
		if ( currentIndex < ZOOM_LEVELS.length - 1 ) {
			setZoomLevel( ZOOM_LEVELS[ currentIndex + 1 ] );
		}
	};

	/**
	 * Handle zoom out.
	 */
	const handleZoomOut = () => {
		const currentIndex = ZOOM_LEVELS.indexOf( zoomLevel );
		if ( currentIndex > 0 ) {
			setZoomLevel( ZOOM_LEVELS[ currentIndex - 1 ] );
		}
	};

	/**
	 * Print with an @page rule matching the template orientation.
	 */
	const handlePrint = () => {
		const orientation = template?.orientation === 'landscape' ? 'landscape' : 'portrait';

		const paddingTop = documentSettings.paddingTop ?? 20;
		const paddingRight = documentSettings.paddingRight ?? 20;
		const paddingBottom = documentSettings.paddingBottom ?? 20;
		const paddingLeft = documentSettings.paddingLeft ?? 20;

		const printStyleId = 'wpinvoice-print-styles';
		let printStyle = document.getElementById( printStyleId );

		if ( ! printStyle ) {
			printStyle = document.createElement( 'style' );
			printStyle.id = printStyleId;
			document.head.appendChild( printStyle );
		}

		// Zero @page margins: the browser cannot paint the margin area, so the paper covers the page.
		printStyle.textContent = `
			@page {
				size: A4 ${ orientation };
				margin: 0;
			}
		`;

		window.print();
	};

	useEffect( () => {
		const handleKeyDown = ( e ) => {
			if ( e.key === 'Escape' && isOpen ) {
				onClose();
			}
		};
		document.addEventListener( 'keydown', handleKeyDown );
		return () => document.removeEventListener( 'keydown', handleKeyDown );
	}, [ isOpen, onClose ] );

	const handleBackdropClick = ( e ) => {
		if ( e.target === e.currentTarget ) {
			onClose();
		}
	};

	if ( ! isOpen ) {
		return null;
	}

	const sectionBgDimensions = {
		header: headerBgDimensions,
		content: contentBgDimensions,
		footer: footerBgDimensions,
	};

	// Rendered in a portal, outside the editor DOM, so printing works.
	return createPortal(
		<div className="wpinvoice-preview-modal-overlay" onClick={ handleBackdropClick }>
			<div className="wpinvoice-preview-modal" ref={ modalRef }>
				<div className="wpinvoice-preview-modal-header">
					<h2>
						<span className="dashicons dashicons-visibility"></span>
						{ __( 'Preview', 'rockythemes-invoice-builder-for-woocommerce' ) }
					</h2>
					<div className="wpinvoice-preview-toolbar">
						<div className="wpinvoice-preview-zoom-controls">
							<button
								type="button"
								className="wpinvoice-zoom-btn"
								onClick={ handleZoomOut }
								disabled={ zoomLevel <= ZOOM_LEVELS[ 0 ] }
								title={ __( 'Zoom Out', 'rockythemes-invoice-builder-for-woocommerce' ) }
							>
								<span className="dashicons dashicons-minus"></span>
							</button>
							<span className="wpinvoice-zoom-level">{ zoomLevel }%</span>
							<button
								type="button"
								className="wpinvoice-zoom-btn"
								onClick={ handleZoomIn }
								disabled={ zoomLevel >= ZOOM_LEVELS[ ZOOM_LEVELS.length - 1 ] }
								title={ __( 'Zoom In', 'rockythemes-invoice-builder-for-woocommerce' ) }
							>
								<span className="dashicons dashicons-plus"></span>
							</button>
						</div>
						<div className="wpinvoice-preview-toolbar-divider"></div>
						<button
							type="button"
							className="wpinvoice-print-btn"
							onClick={ handlePrint }
							title={ __( 'Print', 'rockythemes-invoice-builder-for-woocommerce' ) }
						>
							<span className="dashicons dashicons-printer"></span>
							{ __( 'Print', 'rockythemes-invoice-builder-for-woocommerce' ) }
						</button>
					</div>
					<button
						type="button"
						className="wpinvoice-preview-close"
						onClick={ onClose }
					>
						<span className="dashicons dashicons-no-alt"></span>
					</button>
				</div>
				<div className="wpinvoice-preview-modal-content">
					<div
						className="wpinvoice-preview-zoom-container"
						style={ {
							transform: `scale(${ zoomLevel / 100 })`,
							transformOrigin: 'left top',
						} }
					>
						<InvoicePaper
							template={ template }
							elements={ elements }
							orderData={ orderData }
							isRealOrder={ isRealOrder }
							documentSettings={ documentSettings }
							printRef={ printRef }
							sectionBgDimensions={ sectionBgDimensions }
							showPageBreaks={ true }
						/>
					</div>{/* End zoom container */}
				</div>
				<div className="wpinvoice-preview-modal-footer">
					<span className={ `wpinvoice-preview-note ${ isRealOrder ? 'is-real-order' : '' }` }>
						<span className="dashicons dashicons-info"></span>
						{ isRealOrder ? (
							<>{ sprintf( __( 'Previewing with Order #%1$s (%2$s)', 'rockythemes-invoice-builder-for-woocommerce' ), orderData.number, orderData.customer?.name ) }</>
						) : (
							__( 'This is a preview with sample data. Select an order in Document Settings to use real data.', 'rockythemes-invoice-builder-for-woocommerce' )
						) }
					</span>
					<button
						type="button"
						className="button button-primary"
						onClick={ onClose }
					>
						{ __( 'Close', 'rockythemes-invoice-builder-for-woocommerce' ) }
					</button>
				</div>
			</div>
		</div>,
		document.body
	);
}
