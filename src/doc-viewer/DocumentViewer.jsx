/**
 * Document Viewer.
 *
 * Renders one or more documents on screen using the shared InvoicePaper
 * component, with zoom, print and download controls.
 *
 * This is the free single-document viewer used by the admin "View" actions and
 * by the My Account customer viewer.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useState, useMemo } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import InvoicePaper from '../editor/components/InvoicePaper';
import { transformElements, filterElementsByType } from '../editor/utils/templateHelpers';
import { getDocViewData, getFilePrefix } from './utils/docViewData';
import { downloadPdf } from './utils/downloadPdf';

/**
 * Zoom levels available in the viewer.
 */
const ZOOM_LEVELS = [ 50, 75, 100, 125, 150 ];

/**
 * Document Viewer component.
 *
 * @param {Object}        props              Component props.
 *                                           strategy, called with
 *                                           ( orders, { restNonce, filePrefix, docType } ).
 *                                           Absent in the free build, which
 *                                           only ever shows one document.
 * @return {JSX.Element} DocumentViewer component.
 */
export default function DocumentViewer() {
	const [ zoomLevel, setZoomLevel ] = useState( 100 );
	const [ isDownloading, setIsDownloading ] = useState( false );
	const [ downloadError, setDownloadError ] = useState( null );

	const { template, orders, restNonce, docType } = getDocViewData();
	const filePrefix = getFilePrefix( docType );

	// Transform elements once (shared across all documents), then drop any the
	// schema disallows for this document type so the preview matches the PDF.
	const elements = useMemo(
		() => filterElementsByType( transformElements( template?.elements ), docType ),
		[ template, docType ]
	);

	const documentSettings = template?.settings || {};
	const count = orders?.length || 0;

	/**
	 * Step the zoom level by one position.
	 *
	 * @param {number} direction 1 to zoom in, -1 to zoom out.
	 */
	const stepZoom = ( direction ) => {
		const idx = ZOOM_LEVELS.indexOf( zoomLevel ) + direction;
		if ( idx >= 0 && idx < ZOOM_LEVELS.length ) {
			setZoomLevel( ZOOM_LEVELS[ idx ] );
		}
	};

	/**
	 * Leave the viewer.
	 *
	 * Every entry point — the dashboard order list, the order screen meta box
	 * and My Account — opens this page with target="_blank", so the tab has a
	 * single history entry and history.back() was a silent no-op. Try to close
	 * the tab first; browsers refuse close() for tabs a script did not open, so
	 * fall back to going back where there is somewhere to go, and finally to
	 * the page that linked here.
	 */
	const handleClose = () => {
		const referrer = document.referrer;

		window.close();

		window.setTimeout( () => {
			if ( window.closed ) {
				return;
			}
			if ( window.history.length > 1 ) {
				window.history.back();
				return;
			}
			// Compare parsed origins rather than prefix-matching the string: a
			// startsWith on our own origin also accepts https://example.com.evil.tld,
			// which is somebody else's host wearing our hostname as a prefix.
			// new URL() throws on an empty or relative referrer, which is the
			// "stay put" case we want anyway.
			let referrerOrigin = '';
			try {
				referrerOrigin = new URL( referrer ).origin;
			} catch ( e ) {
				referrerOrigin = '';
			}
			if ( referrerOrigin === window.location.origin ) {
				window.location.href = referrer;
			}
		}, 120 );
	};

	/**
	 * Inject @page styles for the template's orientation, then print.
	 */
	const handlePrint = () => {
		const orientation = template?.orientation === 'landscape' ? 'landscape' : 'portrait';

		const printStyleId = 'wpinvoice-print-styles';
		let printStyle = document.getElementById( printStyleId );
		if ( ! printStyle ) {
			printStyle = document.createElement( 'style' );
			printStyle.id = printStyleId;
			document.head.appendChild( printStyle );
		}
		printStyle.textContent = `@page { size: A4 ${ orientation }; margin: 0; }`;

		window.print();
	};

	/**
	 * Download the document, or delegate to the multi-document strategy.
	 */
	const handleDownload = async () => {
		if ( isDownloading || ! count ) {
			return;
		}

		setIsDownloading( true );
		setDownloadError( null );

		try {
			await downloadPdf( orders[ 0 ], restNonce, filePrefix );
		} catch ( error ) {
			// eslint-disable-next-line no-console
			console.error( 'Download failed:', error );
			setDownloadError( __( 'Download failed. Please try again.', 'rockythemes-invoice-builder-for-woocommerce' ) );
		}

		setIsDownloading( false );
	};

	if ( ! template || ! count ) {
		return (
			<div className="wpinvoice-doc-viewer-error">
				<p>{ __( 'No document data available.', 'rockythemes-invoice-builder-for-woocommerce' ) }</p>
			</div>
		);
	}

	return (
		<div className="wpinvoice-doc-viewer-container">
			{/* Toolbar - hidden when printing */}
			<div className="wpinvoice-doc-viewer-toolbar no-print">
				{ count > 1 && (
					<div className="wpinvoice-doc-viewer-info">
						<span className="dashicons dashicons-printer"></span>
						<span>
							{ sprintf(
								/* translators: %d: number of documents shown. */
								__( '%d documents', 'rockythemes-invoice-builder-for-woocommerce' ),
								count
							) }
						</span>
					</div>
				) }
				<div className="wpinvoice-doc-viewer-zoom">
					<button
						type="button"
						onClick={ () => stepZoom( -1 ) }
						disabled={ zoomLevel <= ZOOM_LEVELS[ 0 ] }
						title={ __( 'Zoom Out', 'rockythemes-invoice-builder-for-woocommerce' ) }
					>
						<span className="dashicons dashicons-minus"></span>
					</button>
					<span>{ zoomLevel }%</span>
					<button
						type="button"
						onClick={ () => stepZoom( 1 ) }
						disabled={ zoomLevel >= ZOOM_LEVELS[ ZOOM_LEVELS.length - 1 ] }
						title={ __( 'Zoom In', 'rockythemes-invoice-builder-for-woocommerce' ) }
					>
						<span className="dashicons dashicons-plus"></span>
					</button>
				</div>
				<button
					type="button"
					className="wpinvoice-doc-viewer-btn"
					onClick={ handlePrint }
				>
					<span className="dashicons dashicons-printer"></span>
					{ count === 1 ? __( 'Print', 'rockythemes-invoice-builder-for-woocommerce' ) : __( 'Print All', 'rockythemes-invoice-builder-for-woocommerce' ) }
				</button>
				<button
					type="button"
					className="wpinvoice-doc-viewer-btn wpinvoice-download-btn"
					onClick={ handleDownload }
					disabled={ isDownloading }
				>
					<span className={ `dashicons ${ isDownloading ? 'dashicons-update spin' : 'dashicons-download' }` }></span>
					{ isDownloading
						? __( 'Downloading...', 'rockythemes-invoice-builder-for-woocommerce' )
						: __( 'Download', 'rockythemes-invoice-builder-for-woocommerce' ) }
				</button>
				<button
					type="button"
					className="wpinvoice-doc-viewer-close"
					onClick={ handleClose }
					title={ __( 'Close', 'rockythemes-invoice-builder-for-woocommerce' ) }
				>
					<span className="dashicons dashicons-no-alt"></span>
				</button>
			</div>

			{ downloadError && (
				<div className="wpinvoice-doc-viewer-notice no-print">
					<span className="dashicons dashicons-warning"></span>
					<span>{ downloadError }</span>
					<button
						type="button"
						onClick={ () => setDownloadError( null ) }
						aria-label={ __( 'Dismiss', 'rockythemes-invoice-builder-for-woocommerce' ) }
					>
						&times;
					</button>
				</div>
			) }

			<div
				className="wpinvoice-doc-viewer-pages"
				style={ {
					transform: `scale(${ zoomLevel / 100 })`,
					transformOrigin: 'top center',
				} }
			>
				{ orders.map( ( orderData, index ) => (
					<div
						key={ orderData.id || index }
						className="wpinvoice-doc-viewer-page"
					>
						<InvoicePaper
							template={ template }
							elements={ elements }
							orderData={ orderData }
							documentSettings={ documentSettings }
						/>
					</div>
				) ) }
			</div>
		</div>
	);
}
