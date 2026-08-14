/**
 * Editor Header component.
 *
 * Contains template name, save button, and toolbar actions.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { useDispatch, useSelector } from 'react-redux';
import { saveTemplate, updateTemplateSettings, zoomIn, zoomOut, resetZoom, undo, redo, ZOOM_LEVELS } from '../store/templateSlice';
import { THEME_MODES } from '../hooks/useTheme';
import { useDialog } from '../contexts/DialogContext';
import JSZip from 'jszip';
import { extractImageUrls } from '../utils/imageUtils';

/**
 * Header component.
 *
 * @param {Object}   props               Component props.
 * @param {Object}   props.template      Template data.
 * @param {Function} props.onPreview     Preview handler.
 * @param {Function} props.onSaveAs      Save As handler.
 * @param {Function} props.onImport      Import handler.
 * @param {string}   props.themeMode     Current theme mode.
 * @param {Function} props.onThemeChange Theme change handler.
 * @return {JSX.Element} Header component.
 */
export default function Header( { template, onPreview, onSaveAs, onImport, themeMode, onThemeChange } ) {
    const dispatch = useDispatch();
    const dialog = useDialog();
    const { isSaving, hasUnsavedChanges, zoomLevel, canUndo, canRedo } = useSelector( ( state ) => state.template );

    /**
     * Handle undo.
     */
    const handleUndo = () => {
        if ( canUndo ) {
            dispatch( undo() );
        }
    };

    /**
     * Handle redo.
     */
    const handleRedo = () => {
        if ( canRedo ) {
            dispatch( redo() );
        }
    };

    /**
     * Handle keyboard shortcuts.
     */
    useEffect( () => {
        const handleKeyDown = ( event ) => {
            // Check if user is typing in an input field
            const target = event.target;
            if ( target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.isContentEditable ) {
                return;
            }

            // Ctrl+Z = Undo
            if ( event.ctrlKey && ! event.shiftKey && event.key === 'z' ) {
                event.preventDefault();
                handleUndo();
            }

            // Ctrl+Shift+Z or Ctrl+Y = Redo
            if ( ( event.ctrlKey && event.shiftKey && event.key === 'z' ) ||
                 ( event.ctrlKey && event.key === 'y' ) ) {
                event.preventDefault();
                handleRedo();
            }

            // Ctrl+S = Save
            if ( event.ctrlKey && event.key === 's' ) {
                event.preventDefault();
                if ( hasUnsavedChanges && ! isSaving ) {
                    dispatch( saveTemplate() );
                }
            }
        };

        document.addEventListener( 'keydown', handleKeyDown );
        return () => document.removeEventListener( 'keydown', handleKeyDown );
    }, [ canUndo, canRedo, hasUnsavedChanges, isSaving, dispatch ] );

    /**
     * Handle zoom in.
     */
    const handleZoomIn = () => {
        dispatch( zoomIn() );
    };

    /**
     * Handle zoom out.
     */
    const handleZoomOut = () => {
        dispatch( zoomOut() );
    };

    /**
     * Handle zoom reset.
     */
    const handleZoomReset = () => {
        dispatch( resetZoom() );
    };

    // Check if zoom can increase/decrease
    const canZoomIn = ZOOM_LEVELS.indexOf( zoomLevel ) < ZOOM_LEVELS.length - 1;
    const canZoomOut = ZOOM_LEVELS.indexOf( zoomLevel ) > 0;

    /**
     * Handle save click.
     */
    const handleSave = () => {
        dispatch( saveTemplate() );
    };

    /**
     * Handle template name change.
     *
     * @param {Event} event Change event.
     */
    const handleNameChange = ( event ) => {
        dispatch( updateTemplateSettings( { name: event.target.value } ) );
    };

    /**
     * Handle orientation change.
     *
     * @param {string} orientation New orientation.
     */
    const handleOrientationChange = ( orientation ) => {
        dispatch( updateTemplateSettings( { orientation } ) );
    };

    /**
     * Handle back click.
     */
    const handleBack = async () => {
        if ( hasUnsavedChanges ) {
            const confirmed = await dialog.confirm( {
                title: __( 'Unsaved Changes', 'rockythemes-invoice-builder-for-woocommerce' ),
                message: __( 'You have unsaved changes. Are you sure you want to leave?', 'rockythemes-invoice-builder-for-woocommerce' ),
                icon: 'warning',
                confirmText: __( 'Leave', 'rockythemes-invoice-builder-for-woocommerce' ),
                cancelText: __( 'Stay', 'rockythemes-invoice-builder-for-woocommerce' ),
            } );
            if ( ! confirmed ) {
                return;
            }
        }
        window.location.href = `${ window.wpinvoiceProEditor?.adminUrl }admin.php?page=wpinvoice-templates`;
    };

    /**
     * Get sanitized filename base from template name.
     *
     * @return {string} Safe filename.
     */
    const getExportFilename = () => {
        return template.name?.replace( /[^a-z0-9]/gi, '-' ).toLowerCase() || 'template';
    };

    /**
     * Trigger a file download from a Blob.
     *
     * @param {Blob}   blob     File blob.
     * @param {string} filename Download filename.
     */
    const downloadBlob = ( blob, filename ) => {
        const url = URL.createObjectURL( blob );
        const link = document.createElement( 'a' );
        link.href = url;
        link.download = filename;
        document.body.appendChild( link );
        link.click();
        document.body.removeChild( link );
        URL.revokeObjectURL( url );
    };

    /**
     * Export template as JSON file (existing behavior).
     */
    const exportAsJson = async () => {
        const response = await window.wp.apiFetch( {
            path: `/wpinvoice/v1/templates/${ template.id }/export`,
            method: 'GET',
        } );

        const blob = new Blob( [ JSON.stringify( response, null, 2 ) ], { type: 'application/json' } );
        downloadBlob( blob, `${ getExportFilename() }-export.json` );
    };

    /**
     * Export template as ZIP with images.
     */
    const exportAsZip = async () => {
        const response = await window.wp.apiFetch( {
            path: `/wpinvoice/v1/templates/${ template.id }/export`,
            method: 'GET',
        } );

        const imageMap = extractImageUrls( response );
        const zip = new JSZip();
        const imgFolder = zip.folder( 'images' );

        // Download each image and add to ZIP.
        for ( const [ originalUrl, relativePath ] of Object.entries( imageMap ) ) {
            try {
                const imgResponse = await fetch( originalUrl );
                if ( imgResponse.ok ) {
                    const imgBlob = await imgResponse.blob();
                    imgFolder.file( relativePath.replace( 'images/', '' ), imgBlob );
                }
            } catch ( imgErr ) {
                console.warn( `Failed to download image: ${ originalUrl }`, imgErr );
            }
        }

        // Rewrite image URLs in export data to relative paths.
        let jsonString = JSON.stringify( response, null, 2 );
        for ( const [ originalUrl, relativePath ] of Object.entries( imageMap ) ) {
            jsonString = jsonString.replaceAll( originalUrl, relativePath );
        }
        zip.file( 'template.json', jsonString );

        const blob = await zip.generateAsync( { type: 'blob' } );
        downloadBlob( blob, `${ getExportFilename() }-export.zip` );
    };

    /**
     * Handle export click.
     */
    const handleExport = async () => {
        if ( ! template?.id ) {
            return;
        }

        try {
            const choice = await dialog.decision( {
                title: __( 'Export Template', 'rockythemes-invoice-builder-for-woocommerce' ),
                message: __( 'How would you like to export this template?', 'rockythemes-invoice-builder-for-woocommerce' ),
                icon: 'info',
                buttons: [
                    { label: __( 'With Images (ZIP)', 'rockythemes-invoice-builder-for-woocommerce' ), value: 'zip', primary: true },
                    { label: __( 'JSON Only', 'rockythemes-invoice-builder-for-woocommerce' ), value: 'json' },
                ],
            } );

            if ( choice === 'zip' ) {
                await exportAsZip();
            } else if ( choice === 'json' ) {
                await exportAsJson();
            }
        } catch ( error ) {
            console.error( 'Export failed:', error );
            await dialog.alert( {
                title: __( 'Export Failed', 'rockythemes-invoice-builder-for-woocommerce' ),
                message: __( 'Failed to export template. Please try again.', 'rockythemes-invoice-builder-for-woocommerce' ),
                icon: 'error',
            } );
        }
    };

    return (
        <header className="wpinvoice-editor-header">
            <div className="wpinvoice-editor-header-left">
                <button
                    type="button"
                    className="wpinvoice-back-button"
                    onClick={ handleBack }
                    title={ __( 'Back to Templates', 'rockythemes-invoice-builder-for-woocommerce' ) }
                >
                    <span className="dashicons dashicons-arrow-left-alt"></span>
                </button>
                <input
                    type="text"
                    className="wpinvoice-template-name"
                    value={ template?.name || '' }
                    onChange={ handleNameChange }
                    placeholder={ __( 'Template Name', 'rockythemes-invoice-builder-for-woocommerce' ) }
                />
                { hasUnsavedChanges && (
                    <span className="wpinvoice-unsaved-indicator" title={ __( 'Unsaved changes', 'rockythemes-invoice-builder-for-woocommerce' ) }>
                        *
                    </span>
                ) }
            </div>

            <div className="wpinvoice-editor-header-center">
                <div className="wpinvoice-history-controls">
                    <button
                        type="button"
                        className="wpinvoice-history-btn"
                        onClick={ handleUndo }
                        disabled={ ! canUndo }
                        title={ __( 'Undo (Ctrl+Z)', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    >
                        <span className="dashicons dashicons-undo"></span>
                    </button>
                    <button
                        type="button"
                        className="wpinvoice-history-btn"
                        onClick={ handleRedo }
                        disabled={ ! canRedo }
                        title={ __( 'Redo (Ctrl+Shift+Z)', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    >
                        <span className="dashicons dashicons-redo"></span>
                    </button>
                </div>

                <div className="wpinvoice-zoom-controls">
                    <button
                        type="button"
                        className="wpinvoice-zoom-btn"
                        onClick={ handleZoomOut }
                        disabled={ ! canZoomOut }
                        title={ __( 'Zoom Out', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    >
                        <span className="dashicons dashicons-minus"></span>
                    </button>
                    <button
                        type="button"
                        className="wpinvoice-zoom-level"
                        onClick={ handleZoomReset }
                        title={ __( 'Reset to 100%', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    >
                        { zoomLevel }%
                    </button>
                    <button
                        type="button"
                        className="wpinvoice-zoom-btn"
                        onClick={ handleZoomIn }
                        disabled={ ! canZoomIn }
                        title={ __( 'Zoom In', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    >
                        <span className="dashicons dashicons-plus"></span>
                    </button>
                </div>

                <div className="wpinvoice-orientation-toggle">
                    <button
                        type="button"
                        className={ `wpinvoice-orientation-btn ${ template?.orientation === 'portrait' ? 'active' : '' }` }
                        onClick={ () => handleOrientationChange( 'portrait' ) }
                        title={ __( 'Portrait', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    >
                        <span className="dashicons dashicons-image-rotate-left"></span>
                        { __( 'Portrait', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    </button>
                    <button
                        type="button"
                        className={ `wpinvoice-orientation-btn ${ template?.orientation === 'landscape' ? 'active' : '' }` }
                        onClick={ () => handleOrientationChange( 'landscape' ) }
                        title={ __( 'Landscape', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    >
                        <span className="dashicons dashicons-image-rotate-right"></span>
                        { __( 'Landscape', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    </button>
                </div>

                <div className="wpinvoice-header-divider"></div>

                <div className="wpinvoice-theme-toggle">
                    <button
                        type="button"
                        className={ `wpinvoice-theme-btn ${ themeMode === THEME_MODES.LIGHT ? 'active' : '' }` }
                        onClick={ () => onThemeChange( THEME_MODES.LIGHT ) }
                        title={ __( 'Light Mode', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                            <circle cx="12" cy="12" r="5"></circle>
                            <line x1="12" y1="1" x2="12" y2="3"></line>
                            <line x1="12" y1="21" x2="12" y2="23"></line>
                            <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                            <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                            <line x1="1" y1="12" x2="3" y2="12"></line>
                            <line x1="21" y1="12" x2="23" y2="12"></line>
                            <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                            <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                        </svg>
                    </button>
                    <button
                        type="button"
                        className={ `wpinvoice-theme-btn ${ themeMode === THEME_MODES.DARK ? 'active' : '' }` }
                        onClick={ () => onThemeChange( THEME_MODES.DARK ) }
                        title={ __( 'Dark Mode', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                        </svg>
                    </button>
                    <button
                        type="button"
                        className={ `wpinvoice-theme-btn ${ themeMode === THEME_MODES.SYSTEM ? 'active' : '' }` }
                        onClick={ () => onThemeChange( THEME_MODES.SYSTEM ) }
                        title={ __( 'System Preference', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                            <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                            <line x1="8" y1="21" x2="16" y2="21"></line>
                            <line x1="12" y1="17" x2="12" y2="21"></line>
                        </svg>
                    </button>
                </div>                

            </div>

            <div className="wpinvoice-editor-header-right">

                <button
                    type="button"
                    className="button wpinvoice-import-btn"
                    onClick={ onImport }
                    title={ __( 'Import Template', 'rockythemes-invoice-builder-for-woocommerce' ) }
                >
                    <span className="dashicons dashicons-upload"></span>
                    { __( 'Import', 'rockythemes-invoice-builder-for-woocommerce' ) }
                </button>
                <button
                    type="button"
                    className="button wpinvoice-export-btn"
                    onClick={ handleExport }
                    title={ __( 'Export Template', 'rockythemes-invoice-builder-for-woocommerce' ) }
                >
                    <span className="dashicons dashicons-download"></span>
                    { __( 'Export', 'rockythemes-invoice-builder-for-woocommerce' ) }
                </button>
                <button
                    type="button"
                    className="button wpinvoice-save-as-btn"
                    onClick={ onSaveAs }
                    title={ __( 'Save as New Template', 'rockythemes-invoice-builder-for-woocommerce' ) }
                >
                    <span className="dashicons dashicons-admin-page"></span>
                    { __( 'Save As', 'rockythemes-invoice-builder-for-woocommerce' ) }
                </button>

                <div className="wpinvoice-header-divider"></div>

                <button
                    type="button"
                    className="button wpinvoice-preview-btn"
                    onClick={ onPreview }
                    title={ __( 'Preview', 'rockythemes-invoice-builder-for-woocommerce' ) }
                >
                    <span className="dashicons dashicons-visibility"></span>
                    { __( 'Preview', 'rockythemes-invoice-builder-for-woocommerce' ) }
                </button>
                <button
                    type="button"
                    className="button button-primary wpinvoice-save-btn"
                    onClick={ handleSave }
                    disabled={ isSaving || ! hasUnsavedChanges }
                >
                    { isSaving ? (
                        <>
                            <span className="spinner is-active"></span>
                            { __( 'Saving...', 'rockythemes-invoice-builder-for-woocommerce' ) }
                        </>
                    ) : (
                        <>
                            <span className="dashicons dashicons-saved"></span>
                            { __( 'Save', 'rockythemes-invoice-builder-for-woocommerce' ) }
                        </>
                    ) }
                </button>
            </div>
        </header>
    );
}
