/**
 * Preview App Component.
 *
 * Handles the preview modal for Templates List page.
 * Listens for custom events to open/close preview with template data.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useState, useEffect, useCallback } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import PreviewModal from '../editor/components/PreviewModal';
import { transformElements, filterElementsByType } from '../editor/utils/templateHelpers';

/**
 * Spinner styles (inline to ensure they always work).
 */
const spinnerStyle = {
	width: '40px',
	height: '40px',
	margin: '0 auto 16px',
	border: '3px solid #3d3d3d',
	borderTopColor: '#3858e9',
	borderRadius: '50%',
	animation: 'wpinvoice-spin 0.8s linear infinite',
};

/**
 * Preview App component.
 *
 * @return {JSX.Element} PreviewApp component.
 */
export default function PreviewApp() {
	const [ isOpen, setIsOpen ] = useState( false );
	const [ isLoading, setIsLoading ] = useState( false );
	const [ templateData, setTemplateData ] = useState( null );
	const [ elementsData, setElementsData ] = useState( null );
	const [ orderData, setOrderData ] = useState( null );
	const [ error, setError ] = useState( null );

	/**
	 * Handle opening preview for a template.
	 *
	 * @param {CustomEvent} e Event with templateId in detail.
	 */
	const handleOpenPreview = useCallback( async ( e ) => {
		const { templateId } = e.detail;

		if ( ! templateId ) {
			// eslint-disable-next-line no-console
			console.error( 'WPInvoice Preview: No template ID provided' );
			return;
		}

		setIsLoading( true );
		setError( null );
		setOrderData( null );
		setIsOpen( true );

		try {
			// Fetch template data via REST API
			const templateResponse = await apiFetch( {
				path: `/wpinvoice/v1/templates/${ templateId }`,
			} );

			if ( ! templateResponse ) {
				throw new Error( 'No template data received' );
			}

			setTemplateData( templateResponse );
			// Drop elements the schema disallows for this document type so the
			// Templates-list preview matches the PDF (e.g. no Payment Status on
			// a credit note), even if the stored template still carries them.
			setElementsData(
				filterElementsByType(
					transformElements( templateResponse.elements ),
					templateResponse.type
				)
			);

			// Check if template has a preview order saved - fetch in background
			const previewOrderId = templateResponse.settings?.previewOrderId;
			if ( previewOrderId ) {
				// Don't wait for order - load it async to speed up initial render
				apiFetch( {
					path: `/wpinvoice/v1/orders/${ previewOrderId }`,
				} ).then( ( orderResponse ) => {
					if ( orderResponse ) {
						setOrderData( orderResponse );
					}
				} ).catch( ( orderErr ) => {
					// eslint-disable-next-line no-console
					console.warn( 'WPInvoice Preview: Could not fetch preview order', orderErr );
				} );
			}
		} catch ( err ) {
			// eslint-disable-next-line no-console
			console.error( 'WPInvoice Preview: Failed to fetch template', err );
			setError( err.message || __( 'Failed to load template', 'rockythemes-invoice-builder-for-woocommerce' ) );
		} finally {
			setIsLoading( false );
		}
	}, [] );

	/**
	 * Handle closing preview.
	 */
	const handleClose = useCallback( () => {
		setIsOpen( false );
		setTemplateData( null );
		setElementsData( null );
		setOrderData( null );
		setError( null );
	}, [] );

	// Listen for custom event to open preview
	useEffect( () => {
		window.addEventListener( 'wpinvoiceOpenPreview', handleOpenPreview );
		return () => {
			window.removeEventListener( 'wpinvoiceOpenPreview', handleOpenPreview );
		};
	}, [ handleOpenPreview ] );

	// Show loading state in modal overlay with inline spinner styles
	if ( isOpen && isLoading ) {
		return (
			<div className="wpinvoice-preview-modal-overlay">
				<style>
					{ `@keyframes wpinvoice-spin { to { transform: rotate(360deg); } }` }
				</style>
				<div className="wpinvoice-preview-modal" style={ { padding: '60px 80px', textAlign: 'center' } }>
					<div style={ spinnerStyle }></div>
					<p style={ { margin: 0, color: '#999999', fontSize: '14px' } }>
						{ __( 'Loading preview...', 'rockythemes-invoice-builder-for-woocommerce' ) }
					</p>
				</div>
			</div>
		);
	}

	// Show error state
	if ( isOpen && error ) {
		return (
			<div className="wpinvoice-preview-modal-overlay">
				<div className="wpinvoice-preview-modal" style={ { padding: '30px', textAlign: 'center', maxWidth: '400px' } }>
					<p style={ { margin: '0 0 20px', color: '#d63638', fontSize: '14px' } }>{ error }</p>
					<button onClick={ handleClose } className="button button-primary">
						{ __( 'Close', 'rockythemes-invoice-builder-for-woocommerce' ) }
					</button>
				</div>
			</div>
		);
	}

	return (
		<PreviewModal
			isOpen={ isOpen && !! templateData }
			onClose={ handleClose }
			templateData={ templateData }
			elementsData={ elementsData }
			orderData={ orderData }
		/>
	);
}
