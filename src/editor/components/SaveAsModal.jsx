/**
 * Save As Modal component.
 *
 * Allows saving current template as a new template.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useState, useMemo } from '@wordpress/element';
import { createPortal } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { useSelector } from 'react-redux';
import { useDialog } from '../contexts/DialogContext';

/**
 * Get the current resolved theme from localStorage.
 *
 * @return {string} The resolved theme ('light' or 'dark').
 */
const getResolvedTheme = () => {
    try {
        const stored = window.localStorage.getItem( 'wpinvoice-editor-theme' ) || 'dark';
        if ( stored === 'system' ) {
            return window.matchMedia?.( '(prefers-color-scheme: light)' ).matches ? 'light' : 'dark';
        }
        return stored;
    } catch {
        return 'dark';
    }
};

/**
 * SaveAsModal component.
 *
 * @param {Object}   props         Component props.
 * @param {boolean}  props.isOpen  Whether modal is open.
 * @param {Function} props.onClose Close handler.
 * @return {JSX.Element|null} SaveAsModal component.
 */
export default function SaveAsModal( { isOpen, onClose } ) {
    const { template, elements } = useSelector( ( state ) => state.template );
    const dialog = useDialog();
    const [ newName, setNewName ] = useState( '' );
    const [ isSaving, setIsSaving ] = useState( false );
    const [ error, setError ] = useState( '' );

    // Get resolved theme for modal styling
    const resolvedTheme = useMemo( () => getResolvedTheme(), [ isOpen ] );
    const overlayClassName = `wpinvoice-modal-overlay${ resolvedTheme === 'light' ? ' theme-light' : '' }`;

    // Extract template properties
    const name = template?.name || '';
    const type = template?.type || 'invoice';
    const orientation = template?.orientation || 'portrait';
    const settings = template?.settings || {};

    if ( ! isOpen ) {
        return null;
    }

    /**
     * Handle save as.
     */
    const handleSaveAs = async () => {
        if ( ! newName.trim() ) {
            setError( __( 'Please enter a template name.', 'rockythemes-invoice-builder-for-woocommerce' ) );
            return;
        }

        setIsSaving( true );
        setError( '' );

        try {
            // Flatten elements from sections to array.
            const flatElements = [
                ...( elements.header || [] ).map( ( el, i ) => ( { ...el, section: 'header', sort_order: i } ) ),
                ...( elements.content || [] ).map( ( el, i ) => ( { ...el, section: 'content', sort_order: i } ) ),
                ...( elements.footer || [] ).map( ( el, i ) => ( { ...el, section: 'footer', sort_order: i } ) ),
            ];

            const response = await window.wp.apiFetch( {
                path: '/wpinvoice/v1/templates',
                method: 'POST',
                data: {
                    name: newName.trim(),
                    type: type || 'invoice',
                    orientation: orientation || 'portrait',
                    settings: settings || {},
                    elements: flatElements,
                },
            } );

            if ( response?.id ) {
                // Success - ask user what to do next.
                const choice = await dialog.decision( {
                    title: __( 'Template Created', 'rockythemes-invoice-builder-for-woocommerce' ),
                    message: sprintf( __( 'Template "%s" created successfully!', 'rockythemes-invoice-builder-for-woocommerce' ), newName ),
                    icon: 'success',
                    buttons: [
                        { label: __( 'Stay Here', 'rockythemes-invoice-builder-for-woocommerce' ), value: 'stay' },
                        { label: __( 'Open Template', 'rockythemes-invoice-builder-for-woocommerce' ), value: 'open', primary: true },
                    ],
                } );

                if ( choice === 'open' ) {
                    // Prefer the server-minted nonced URL; fall back to a plain
                    // link (the editor then asks to be opened from the list).
                    window.location.href = response.editor_url
                        || `${ window.wpinvoiceProEditor?.adminUrl }admin.php?page=wpinvoice-editor&template_id=${ response.id }`;
                } else {
                    onClose();
                }
            }
        } catch ( err ) {
            console.error( 'Save As failed:', err );
            setError( err.message || __( 'Failed to save template. Please try again.', 'rockythemes-invoice-builder-for-woocommerce' ) );
        } finally {
            setIsSaving( false );
        }
    };

    /**
     * Handle key down.
     */
    const handleKeyDown = ( e ) => {
        if ( e.key === 'Enter' && ! isSaving ) {
            handleSaveAs();
        }
        if ( e.key === 'Escape' ) {
            onClose();
        }
    };

    const modalContent = (
        <div className={ overlayClassName } onClick={ onClose }>
            <div
                className="wpinvoice-modal wpinvoice-save-as-modal"
                onClick={ ( e ) => e.stopPropagation() }
            >
                <div className="wpinvoice-modal-header">
                    <h2>{ __( 'Save As New Template', 'rockythemes-invoice-builder-for-woocommerce' ) }</h2>
                    <button
                        type="button"
                        className="wpinvoice-modal-close"
                        onClick={ onClose }
                    >
                        <span className="dashicons dashicons-no-alt"></span>
                    </button>
                </div>

                <div className="wpinvoice-modal-content">
                    <p className="wpinvoice-modal-description">
                        { __( 'Create a copy of the current template with a new name. All elements and settings will be duplicated.', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    </p>

                    <div className="wpinvoice-form-group">
                        <label htmlFor="save-as-name">{ __( 'New Template Name', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
                        <input
                            type="text"
                            id="save-as-name"
                            value={ newName }
                            onChange={ ( e ) => setNewName( e.target.value ) }
                            onKeyDown={ handleKeyDown }
                            placeholder={ `${ name } (Copy)` }
                            autoFocus
                        />
                    </div>

                    { error && (
                        <div className="wpinvoice-modal-error">
                            { error }
                        </div>
                    ) }
                </div>

                <div className="wpinvoice-modal-footer">
                    <button
                        type="button"
                        className="button"
                        onClick={ onClose }
                        disabled={ isSaving }
                    >
                        { __( 'Cancel', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    </button>
                    <button
                        type="button"
                        className="button button-primary"
                        onClick={ handleSaveAs }
                        disabled={ isSaving || ! newName.trim() }
                    >
                        { isSaving ? (
                            <>
                                <span className="spinner is-active"></span>
                                { __( 'Saving...', 'rockythemes-invoice-builder-for-woocommerce' ) }
                            </>
                        ) : (
                            __( 'Save As New', 'rockythemes-invoice-builder-for-woocommerce' )
                        ) }
                    </button>
                </div>
            </div>
        </div>
    );

    return createPortal( modalContent, document.body );
}
