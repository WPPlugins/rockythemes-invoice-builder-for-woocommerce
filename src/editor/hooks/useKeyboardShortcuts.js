/**
 * Keyboard shortcuts hook.
 *
 * Handles global keyboard shortcuts for the editor.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useEffect, useCallback } from '@wordpress/element';
import { useDispatch, useSelector } from 'react-redux';
import {
    saveTemplate,
    deleteElement,
    deleteColumnElement,
    deselectElement,
    zoomIn,
    zoomOut,
    resetZoom,
    togglePreviewMode,
} from '../store/templateSlice';

/**
 * Custom hook for keyboard shortcuts.
 *
 * @param {Object}   options           Hook options.
 * @param {Function} options.onPreview Preview handler.
 * @param {Object}   options.dialog    Dialog context from useDialog().
 * @return {void}
 */
export default function useKeyboardShortcuts( { onPreview, dialog } = {} ) {
    const dispatch = useDispatch();
    const {
        selectedElementId,
        selectedSection,
        hasUnsavedChanges,
        isSaving,
    } = useSelector( ( state ) => state.template );

    /**
     * Handle keyboard events.
     *
     * @param {KeyboardEvent} event Keyboard event.
     */
    const handleKeyDown = useCallback(
        ( event ) => {
            const { key, ctrlKey, metaKey, shiftKey } = event;
            const isModifierKey = ctrlKey || metaKey;

            // Don't capture shortcuts when typing in input/textarea
            const activeElement = document.activeElement;
            const isInputActive =
                activeElement?.tagName === 'INPUT' ||
                activeElement?.tagName === 'TEXTAREA' ||
                activeElement?.isContentEditable;

            // Save: Ctrl+S
            if ( isModifierKey && key === 's' ) {
                event.preventDefault();
                if ( hasUnsavedChanges && ! isSaving ) {
                    dispatch( saveTemplate() );
                }
                return;
            }

            // Preview Modal: Ctrl+P
            if ( isModifierKey && ! shiftKey && key === 'p' ) {
                event.preventDefault();
                if ( onPreview ) {
                    onPreview();
                }
                return;
            }

            // Preview Mode (clean view): Ctrl+Shift+P
            if ( isModifierKey && shiftKey && key === 'P' ) {
                event.preventDefault();
                dispatch( togglePreviewMode() );
                return;
            }

            // Don't process other shortcuts when input is active
            if ( isInputActive ) {
                return;
            }

            // Delete selected element: Delete or Backspace
            if ( ( key === 'Delete' || key === 'Backspace' ) && selectedElementId && selectedSection ) {
                event.preventDefault();
                // Use custom dialog if available, otherwise fallback to native confirm
                const confirmDelete = async () => {
                    if ( dialog ) {
                        return await dialog.confirm( {
                            title: 'Delete Element',
                            message: 'Are you sure you want to delete this element?',
                            icon: 'warning',
                            confirmText: 'Delete',
                            cancelText: 'Cancel',
                        } );
                    }
                    return window.confirm( 'Are you sure you want to delete this element?' );
                };
                confirmDelete().then( ( confirmed ) => {
                    if ( confirmed ) {
                        dispatch( deleteElement( {
                            elementId: selectedElementId,
                            section: selectedSection,
                        } ) );
                    }
                } );
                return;
            }

            // Deselect: Escape
            if ( key === 'Escape' ) {
                event.preventDefault();
                dispatch( deselectElement() );
                return;
            }

            // Zoom in: Ctrl++ or Ctrl+=
            if ( isModifierKey && ( key === '+' || key === '=' ) ) {
                event.preventDefault();
                dispatch( zoomIn() );
                return;
            }

            // Zoom out: Ctrl+-
            if ( isModifierKey && key === '-' ) {
                event.preventDefault();
                dispatch( zoomOut() );
                return;
            }

            // Reset zoom: Ctrl+0
            if ( isModifierKey && key === '0' ) {
                event.preventDefault();
                dispatch( resetZoom() );
                return;
            }

            // Duplicate element: Ctrl+D
            if ( isModifierKey && key === 'd' && selectedElementId && selectedSection ) {
                event.preventDefault();
                // TODO: Implement duplicate functionality
                return;
            }
        },
        [
            dispatch,
            selectedElementId,
            selectedSection,
            hasUnsavedChanges,
            isSaving,
            onPreview,
            dialog,
        ]
    );

    // Add event listener
    useEffect( () => {
        document.addEventListener( 'keydown', handleKeyDown );
        return () => {
            document.removeEventListener( 'keydown', handleKeyDown );
        };
    }, [ handleKeyDown ] );
}

/**
 * Keyboard shortcuts reference.
 */
export const KEYBOARD_SHORTCUTS = [
    { keys: [ 'Ctrl', 'S' ], description: 'Save template' },
    { keys: [ 'Ctrl', 'P' ], description: 'Preview template' },
    { keys: [ 'Ctrl', 'Shift', 'P' ], description: 'Toggle preview mode' },
    { keys: [ 'Delete' ], description: 'Delete selected element' },
    { keys: [ 'Escape' ], description: 'Deselect element' },
    { keys: [ 'Ctrl', '+' ], description: 'Zoom in' },
    { keys: [ 'Ctrl', '-' ], description: 'Zoom out' },
    { keys: [ 'Ctrl', '0' ], description: 'Reset zoom to 100%' },
];
