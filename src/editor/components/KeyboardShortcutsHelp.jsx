/**
 * Keyboard Shortcuts Help component.
 *
 * Shows available keyboard shortcuts.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useState, useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { KEYBOARD_SHORTCUTS } from '../hooks/useKeyboardShortcuts';

/**
 * Keyboard Shortcuts Help component.
 *
 * @return {JSX.Element} KeyboardShortcutsHelp component.
 */
export default function KeyboardShortcutsHelp() {
    const [ isOpen, setIsOpen ] = useState( false );

    // Toggle on "?" key
    useEffect( () => {
        const handleKeyDown = ( e ) => {
            if ( e.key === '?' && ! e.ctrlKey && ! e.metaKey ) {
                const activeElement = document.activeElement;
                const isInputActive =
                    activeElement?.tagName === 'INPUT' ||
                    activeElement?.tagName === 'TEXTAREA' ||
                    activeElement?.isContentEditable;

                if ( ! isInputActive ) {
                    e.preventDefault();
                    setIsOpen( ! isOpen );
                }
            }

            if ( e.key === 'Escape' && isOpen ) {
                setIsOpen( false );
            }
        };

        document.addEventListener( 'keydown', handleKeyDown );
        return () => document.removeEventListener( 'keydown', handleKeyDown );
    }, [ isOpen ] );

    if ( ! isOpen ) {
        return (
            <button
                type="button"
                className="wpinvoice-shortcuts-btn"
                onClick={ () => setIsOpen( true ) }
                title={ __( 'Keyboard Shortcuts (?)', 'rockythemes-invoice-builder-for-woocommerce' ) }
            >
                <span className="dashicons dashicons-editor-help"></span>
            </button>
        );
    }

    return (
        <>
            <button
                type="button"
                className="wpinvoice-shortcuts-btn active"
                onClick={ () => setIsOpen( false ) }
                title={ __( 'Close Shortcuts', 'rockythemes-invoice-builder-for-woocommerce' ) }
            >
                <span className="dashicons dashicons-editor-help"></span>
            </button>
            <div className="wpinvoice-shortcuts-panel">
                <div className="wpinvoice-shortcuts-header">
                    <h3>
                        <span className="dashicons dashicons-shortcode"></span>
                        { __( 'Keyboard Shortcuts', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    </h3>
                    <button
                        type="button"
                        className="wpinvoice-shortcuts-close"
                        onClick={ () => setIsOpen( false ) }
                    >
                        <span className="dashicons dashicons-no-alt"></span>
                    </button>
                </div>
                <div className="wpinvoice-shortcuts-list">
                    { KEYBOARD_SHORTCUTS.map( ( shortcut, index ) => (
                        <div key={ index } className="wpinvoice-shortcut-item">
                            <div className="wpinvoice-shortcut-keys">
                                { shortcut.keys.map( ( key, keyIndex ) => (
                                    <span key={ keyIndex }>
                                        <kbd>{ key }</kbd>
                                        { keyIndex < shortcut.keys.length - 1 && ' + ' }
                                    </span>
                                ) ) }
                            </div>
                            <div className="wpinvoice-shortcut-desc">
                                { shortcut.description }
                            </div>
                        </div>
                    ) ) }
                </div>
                <div className="wpinvoice-shortcuts-footer">
                    { __( 'Press', 'rockythemes-invoice-builder-for-woocommerce' ) } <kbd>?</kbd> { __( 'to toggle this panel', 'rockythemes-invoice-builder-for-woocommerce' ) }
                </div>
            </div>
        </>
    );
}
