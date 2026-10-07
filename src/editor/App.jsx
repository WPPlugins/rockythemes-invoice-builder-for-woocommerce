/**
 * Main App component for the template editor.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useEffect, useState, useRef, useCallback, createContext } from '@wordpress/element';
import { useDispatch, useSelector } from 'react-redux';
import {
    DndContext,
    DragOverlay,
    pointerWithin,
    rectIntersection,
    useSensor,
    useSensors,
    PointerSensor,
    KeyboardSensor,
} from '@dnd-kit/core';
import classnames from 'classnames';
import { __, sprintf } from '@wordpress/i18n';

import Header from './components/Header';
import Sidebar from './components/Sidebar';
import Canvas from './components/Canvas';
import PropertiesPanel from './components/PropertiesPanel';
import PreviewModal from './components/PreviewModal';
import SaveAsModal from './components/SaveAsModal';
import ImportModal from './components/ImportModal';
import KeyboardShortcutsHelp from './components/KeyboardShortcutsHelp';
import useKeyboardShortcuts from './hooks/useKeyboardShortcuts';
import useTheme from './hooks/useTheme';
import { DialogProvider, useDialog } from './contexts/DialogContext';
import {
    fetchTemplate,
    setDraggedElement,
    addElement,
    addElementToColumn,
    moveElement,
    moveElementToSection,
    moveColumnElement,
    moveElementToColumn,
    moveElementFromColumn,
    moveElementBetweenColumns,
    togglePreviewMode,
} from './store/templateSlice';
import { getDefaultSettings, getElementLabel, getElementIcon, canPlaceInSection } from './utils/elements';

/**
 * Drag state shared with child components.
 *
 * Keeps a canvas click from deselecting right after a drag ends.
 */
export const DragContext = createContext( {
    justEndedDrag: { current: false },
} );

/**
 * Collision detection that prioritizes columns over sections.
 *
 * @param {Object} args Collision detection arguments.
 * @return {Array} Collisions sorted by priority.
 */
function customCollisionDetection( args ) {
    const collisions = pointerWithin( args );

    if ( collisions.length === 0 ) {
        return rectIntersection( args );
    }

    // A Columns element cannot be dropped into a column.
    const draggedType = args.active?.data?.current?.type;
    const isColumnsElement = draggedType === 'columns';

    /*
     * Higher priority means more nested. Column droppables must outrank section slots,
     * because columns sit inside elements that section slots wrap.
     */
    const sorted = [ ...collisions ].sort( ( a, b ) => {
        const aData = a.data?.droppableContainer?.data?.current || {};
        const bData = b.data?.droppableContainer?.data?.current || {};

        const getPriority = ( data ) => {
            if ( isColumnsElement ) {
                if ( data.isColumnSlot || data.isColumnElement || data.isColumn ) {
                    return -1; // Filtered out below.
                }
            }

            if ( data.isColumnSlot ) return 6;
            if ( data.isColumnElement ) return 5;
            if ( data.isColumn ) return 4;
            if ( data.isSectionSlot ) return 3;
            if ( data.elementId ) return 2; // Regular element in section
            return 1; // Section droppable
        };

        return getPriority( bData ) - getPriority( aData );
    } );

    if ( isColumnsElement ) {
        return sorted.filter( ( c ) => {
            const data = c.data?.droppableContainer?.data?.current || {};
            return ! data.isColumnSlot && ! data.isColumnElement && ! data.isColumn;
        } );
    }

    return sorted;
}

/**
 * Get drag icon for element type.
 *
 * @param {string} type Element type.
 * @return {string} Dashicon class.
 */
function getDragIcon( type ) {
    return getElementIcon( type );
}

/**
 * Get drag label for element type.
 *
 * @param {string} type Element type.
 * @return {string} Element label.
 */
function getDragLabel( type ) {
    return getElementLabel( type );
}

/**
 * Editor content component (inside DialogProvider).
 *
 * @param {Object} props           Component props.
 * @param {number} props.templateId Template ID to edit.
 * @return {JSX.Element} EditorContent component.
 */
function EditorContent( { templateId } ) {
    const dispatch = useDispatch();
    const dialog = useDialog();
    const [ isPreviewOpen, setIsPreviewOpen ] = useState( false );
    const [ isSaveAsOpen, setIsSaveAsOpen ] = useState( false );
    const [ isImportOpen, setIsImportOpen ] = useState( false );
    const mousePositionRef = useRef( { x: 0, y: 0 } );
    const initialDragRectRef = useRef( null );
    const justEndedDragRef = useRef( false );
    const lastCollisionsRef = useRef( [] );
    const { themeMode, resolvedTheme, changeTheme } = useTheme();
    const {
        isLoading,
        error,
        template,
        elements,
        selectedElementId,
        draggedElement,
        hasUnsavedChanges,
        isPreviewMode,
    } = useSelector( ( state ) => state.template );

    useEffect( () => {
        if ( templateId ) {
            dispatch( fetchTemplate( templateId ) );
        }
    }, [ templateId, dispatch ] );

    useEffect( () => {
        const handleMouseMove = ( e ) => {
            mousePositionRef.current = { x: e.clientX, y: e.clientY };
        };

        if ( draggedElement ) {
            document.addEventListener( 'mousemove', handleMouseMove );
        }

        return () => {
            document.removeEventListener( 'mousemove', handleMouseMove );
        };
    }, [ draggedElement ] );

    useKeyboardShortcuts( {
        onPreview: () => setIsPreviewOpen( true ),
        dialog,
    } );

    useEffect( () => {
        const handleBeforeUnload = ( e ) => {
            if ( hasUnsavedChanges ) {
                e.preventDefault();
                e.returnValue = '';
                return '';
            }
        };

        window.addEventListener( 'beforeunload', handleBeforeUnload );

        return () => {
            window.removeEventListener( 'beforeunload', handleBeforeUnload );
        };
    }, [ hasUnsavedChanges ] );

    const sensors = useSensors(
        useSensor( PointerSensor, {
            activationConstraint: {
                distance: 8,
            },
        } ),
        useSensor( KeyboardSensor )
    );

    /**
     * Modifier that snaps the drag overlay to the mouse cursor.
     *
     * Corrects the overlay position when dragging from a scrolled container.
     *
     * @param {Object} params Modifier parameters.
     * @return {Object} Transform with x and y values.
     */
    const snapToCursor = useCallback( ( { transform, draggingNodeRect, activatorEvent } ) => {
        if ( ! draggingNodeRect || ! activatorEvent ) {
            return transform;
        }

        if ( ! initialDragRectRef.current ) {
            initialDragRectRef.current = {
                left: draggingNodeRect.left,
                top: draggingNodeRect.top,
                width: draggingNodeRect.width,
                height: draggingNodeRect.height,
            };
        }

        const initial = initialDragRectRef.current;
        const mouse = mousePositionRef.current;

        // Center the overlay on the cursor.
        const offsetX = mouse.x - initial.left - initial.width / 2;
        const offsetY = mouse.y - initial.top - initial.height / 2;

        return {
            ...transform,
            x: offsetX,
            y: offsetY,
        };
    }, [] );

    /**
     * Handle drag start.
     *
     * @param {Object} event Drag event.
     */
    const handleDragStart = ( event ) => {
        const { active } = event;

        initialDragRectRef.current = null;

        if ( event.activatorEvent ) {
            mousePositionRef.current = {
                x: event.activatorEvent.clientX || 0,
                y: event.activatorEvent.clientY || 0,
            };
        }

        dispatch( setDraggedElement( {
            id: active.id,
            type: active.data.current?.type || null,
            isNew: active.data.current?.isNew || false,
        } ) );
    };

    /**
     * Check if mouse position is outside a Columns element's bounds.
     *
     * @param {string} elementId The Columns element ID.
     * @return {boolean} True if mouse is outside the element.
     */
    const isOutsideColumnsElement = ( elementId ) => {
        const el = document.querySelector( `[data-element-id="${ elementId }"]` );
        if ( ! el ) return false;

        const rect = el.getBoundingClientRect();
        const { x, y } = mousePositionRef.current;
        return x < rect.left || x > rect.right || y < rect.top || y > rect.bottom;
    };

    /**
     * Find section at current mouse position.
     *
     * @return {Object|null} Section info { section, index } or null.
     */
    const getSectionAtMousePosition = () => {
        const { x, y } = mousePositionRef.current;

        const sections = [ 'header', 'content', 'footer' ];
        for ( const section of sections ) {
            const sectionEl = document.querySelector( `[data-section="${ section }"]` );
            if ( sectionEl ) {
                const rect = sectionEl.getBoundingClientRect();
                if ( x >= rect.left && x <= rect.right && y >= rect.top && y <= rect.bottom ) {
                    const slots = sectionEl.querySelectorAll( '[data-slot-index]' );
                    let closestIndex = elements[ section ]?.length || 0;

                    for ( const slot of slots ) {
                        const slotRect = slot.getBoundingClientRect();
                        if ( y < slotRect.top + slotRect.height / 2 ) {
                            const slotIndex = parseInt( slot.getAttribute( 'data-slot-index' ), 10 );
                            if ( ! isNaN( slotIndex ) ) {
                                closestIndex = slotIndex;
                                break;
                            }
                        }
                    }

                    return { section, index: closestIndex };
                }
            }
        }
        return null;
    };

    /**
     * Check if a drop target is valid (is a section or column droppable).
     *
     * @param {Object} overData Data from the over element.
     * @return {boolean} Whether the target is valid.
     */
    const isValidDropTarget = ( overData ) => {
        if ( ! overData ) {
            return false;
        }

        if ( overData.section && overData.section.match( /^(header|content|footer)$/ ) ) {
            return true;
        }

        if ( overData.isColumn && overData.parentElementId && overData.columnIndex !== undefined ) {
            return true;
        }

        return false;
    };

    /**
     * Handle drag end.
     *
     * @param {Object} event Drag event.
     */
    const handleDragEnd = ( event ) => {
        const { active, over } = event;

        // Keeps the canvas click that follows a drag from deselecting.
        justEndedDragRef.current = true;
        setTimeout( () => {
            justEndedDragRef.current = false;
        }, 0 );

        dispatch( setDraggedElement( null ) );

        if ( ! over ) {
            return;
        }

        const activeData = active.data.current;
        const overData = over.data.current;

        // Navigator uses prefixed IDs to avoid clashing with Canvas sortables.
        const activeId = activeData?.elementId || active.id;

        // Adding new element from sidebar
        if ( activeData?.isNew && activeData?.type ) {
            const elementType = activeData.type;
            const templateType = window.wpinvoiceProEditor?.templateType || 'invoice';
            const defaultSettings = getDefaultSettings( elementType, templateType );

            const isColumnDrop = overData?.isColumn && overData?.parentElementId;
            const isColumnSlotDrop = overData?.isColumnSlot && overData?.parentElementId;
            const isColumnElementDrop = overData?.isColumnElement && overData?.parentElementId;

            if ( isColumnDrop || isColumnSlotDrop || isColumnElementDrop ) {
                if ( elementType === 'columns' ) {
                    const notice = document.createElement( 'div' );
                    notice.className = 'wpinvoice-drop-error';
                    notice.textContent = __( 'Columns cannot be nested inside other columns', 'rockythemes-invoice-builder-for-woocommerce' );
                    document.body.appendChild( notice );
                    setTimeout( () => notice.remove(), 3000 );
                    return;
                }

                if ( ! canPlaceInSection( elementType, overData.section ) ) {
                    const notice = document.createElement( 'div' );
                    notice.className = 'wpinvoice-drop-error';
                    notice.textContent = sprintf( __( '%s cannot be placed in %s', 'rockythemes-invoice-builder-for-woocommerce' ), getElementLabel( elementType ), overData.section );
                    document.body.appendChild( notice );
                    setTimeout( () => notice.remove(), 3000 );
                    return;
                }

                dispatch( addElementToColumn( {
                    section: overData.section,
                    parentElementId: overData.parentElementId,
                    columnIndex: overData.columnIndex,
                    elementType,
                    settings: defaultSettings,
                    position: overData.slotIndex, // Set only when dropped on a slot.
                } ) );
                return;
            }

            // Dropped on a section, or on an element inside one.
            const targetSection = overData?.section;
            if ( targetSection && targetSection.match( /^(header|content|footer)$/ ) ) {
                if ( ! canPlaceInSection( elementType, targetSection ) ) {
                    const notice = document.createElement( 'div' );
                    notice.className = 'wpinvoice-drop-error';
                    notice.textContent = sprintf( __( '%s cannot be placed in %s', 'rockythemes-invoice-builder-for-woocommerce' ), getElementLabel( elementType ), targetSection );
                    document.body.appendChild( notice );
                    setTimeout( () => notice.remove(), 3000 );
                    return;
                }

                dispatch( addElement( {
                    section: targetSection,
                    elementType,
                    settings: defaultSettings,
                } ) );
                return;
            }

            return;
        }

        // Moving existing element (from canvas)
        if ( ! activeData?.isNew && activeId !== over.id ) {
            const activeSection = activeData?.section;
            const overSection = overData?.section;
            const elementType = activeData?.type;

            // Drop on a section slot. Column children are handled further down.
            const isSectionSlotDrop = overData?.isSectionSlot;
            if ( isSectionSlotDrop && activeSection && ! activeData?.isColumnElement ) {
                const targetSection = overData.section;
                const targetIndex = overData.slotIndex;

                if ( activeSection === targetSection ) {
                    const sectionElements = elements[ activeSection ];
                    const fromIndex = sectionElements.findIndex( ( el ) => el.id === activeId );

                    if ( fromIndex !== -1 && fromIndex !== targetIndex ) {
                        dispatch( moveElement( {
                            section: activeSection,
                            fromIndex,
                            toIndex: targetIndex,
                        } ) );
                    }
                    return;
                }

                if ( elementType && ! canPlaceInSection( elementType, targetSection ) ) {
                    const notice = document.createElement( 'div' );
                    notice.className = 'wpinvoice-drop-error';
                    notice.textContent = sprintf( __( '%s cannot be placed in %s', 'rockythemes-invoice-builder-for-woocommerce' ), getElementLabel( elementType ), targetSection );
                    document.body.appendChild( notice );
                    setTimeout( () => notice.remove(), 3000 );
                    return;
                }

                dispatch( moveElementToSection( {
                    elementId: activeId,
                    fromSection: activeSection,
                    toSection: targetSection,
                    toIndex: targetIndex,
                } ) );
                return;
            }

            const isActiveColumnElement = activeData?.isColumnElement;
            const activeParentId = activeData?.parentElementId;
            const activeColumnIndex = activeData?.columnIndex;

            // The dragged element is a column child.
            if ( isActiveColumnElement && activeParentId !== undefined && activeColumnIndex !== undefined ) {
                const overParentId = overData?.parentElementId;
                const overColumnIndex = overData?.columnIndex;

                // Dropped on a section slot: move out of the column.
                if ( overData?.isSectionSlot ) {
                    const targetSection = overData.section;
                    const targetIndex = overData.slotIndex;

                    if ( elementType && ! canPlaceInSection( elementType, targetSection ) ) {
                        const notice = document.createElement( 'div' );
                        notice.className = 'wpinvoice-drop-error';
                        notice.textContent = sprintf( __( '%s cannot be placed in %s', 'rockythemes-invoice-builder-for-woocommerce' ), getElementLabel( elementType ), targetSection );
                        document.body.appendChild( notice );
                        setTimeout( () => notice.remove(), 3000 );
                        return;
                    }

                    dispatch( moveElementFromColumn( {
                        elementId: activeId,
                        fromSection: activeSection,
                        fromParentElementId: activeParentId,
                        fromColumnIndex: activeColumnIndex,
                        toSection: targetSection,
                        toIndex: targetIndex,
                    } ) );
                    return;
                }

                // Pointer outside the Columns element: move out to the section instead of reordering.
                const isMouseOutsideColumns = isOutsideColumnsElement( activeParentId );
                const sectionTarget = getSectionAtMousePosition();

                if ( isMouseOutsideColumns && sectionTarget ) {
                    const targetSection = sectionTarget.section;
                    const targetIndex = sectionTarget.index;

                    if ( elementType && ! canPlaceInSection( elementType, targetSection ) ) {
                        const notice = document.createElement( 'div' );
                        notice.className = 'wpinvoice-drop-error';
                        notice.textContent = sprintf( __( '%s cannot be placed in %s', 'rockythemes-invoice-builder-for-woocommerce' ), getElementLabel( elementType ), targetSection );
                        document.body.appendChild( notice );
                        setTimeout( () => notice.remove(), 3000 );
                        return;
                    }

                    dispatch( moveElementFromColumn( {
                        elementId: activeId,
                        fromSection: activeSection,
                        fromParentElementId: activeParentId,
                        fromColumnIndex: activeColumnIndex,
                        toSection: targetSection,
                        toIndex: targetIndex,
                    } ) );
                    return;
                }

                if ( overData?.isColumnSlot && overParentId === activeParentId ) {
                    const parentElement = elements[ activeSection ].find( ( el ) => el.id === activeParentId );
                    if ( parentElement?.settings?.columns ) {
                        const fromColumn = parentElement.settings.columns[ activeColumnIndex ] || [];
                        const fromIndex = fromColumn.findIndex( ( el ) => el.id === activeId );
                        const toIndex = overData.slotIndex;

                        if ( fromIndex !== -1 ) {
                            if ( activeColumnIndex === overColumnIndex ) {
                                if ( fromIndex !== toIndex ) {
                                    dispatch( moveColumnElement( {
                                        section: activeSection,
                                        parentElementId: activeParentId,
                                        fromColumnIndex: activeColumnIndex,
                                        toColumnIndex: activeColumnIndex,
                                        fromIndex,
                                        toIndex: fromIndex < toIndex ? toIndex : toIndex,
                                    } ) );
                                }
                            } else {
                                dispatch( moveColumnElement( {
                                    section: activeSection,
                                    parentElementId: activeParentId,
                                    fromColumnIndex: activeColumnIndex,
                                    toColumnIndex: overColumnIndex,
                                    fromIndex,
                                    toIndex,
                                } ) );
                            }
                        }
                        return;
                    }
                }

                // Dropped on the empty area of a column.
                if ( overData?.isColumn && overParentId === activeParentId ) {
                    const parentElement = elements[ activeSection ].find( ( el ) => el.id === activeParentId );
                    if ( parentElement?.settings?.columns ) {
                        const fromColumn = parentElement.settings.columns[ activeColumnIndex ] || [];
                        const fromIndex = fromColumn.findIndex( ( el ) => el.id === activeId );
                        const toColumn = parentElement.settings.columns[ overData.columnIndex ] || [];

                        if ( fromIndex !== -1 ) {
                            dispatch( moveColumnElement( {
                                section: activeSection,
                                parentElementId: activeParentId,
                                fromColumnIndex: activeColumnIndex,
                                toColumnIndex: overData.columnIndex,
                                fromIndex,
                                toIndex: toColumn.length,
                            } ) );
                        }
                        return;
                    }
                }

                // Moved to a different Columns element.
                if ( ( overData?.isColumnSlot || overData?.isColumn ) && overParentId && overParentId !== activeParentId ) {
                    if ( elementType && ! canPlaceInSection( elementType, overSection ) ) {
                        const notice = document.createElement( 'div' );
                        notice.className = 'wpinvoice-drop-error';
                        notice.textContent = sprintf( __( '%s cannot be placed in %s', 'rockythemes-invoice-builder-for-woocommerce' ), getElementLabel( elementType ), overSection );
                        document.body.appendChild( notice );
                        setTimeout( () => notice.remove(), 3000 );
                        return;
                    }

                    dispatch( moveElementBetweenColumns( {
                        elementId: activeId,
                        fromSection: activeSection,
                        fromParentId: activeParentId,
                        fromColumnIndex: activeColumnIndex,
                        toSection: overSection,
                        toParentId: overParentId,
                        toColumnIndex: overData?.columnIndex,
                        toIndex: overData?.slotIndex,
                    } ) );
                    return;
                }

                // Unhandled column drop: stop before the section handlers.
                return;
            }

            // Section-level element moved into a column.
            if ( ( overData?.isColumn || overData?.isColumnSlot ) && overData?.parentElementId && activeSection && ! isActiveColumnElement ) {
                if ( elementType === 'columns' ) {
                    const notice = document.createElement( 'div' );
                    notice.className = 'wpinvoice-drop-error';
                    notice.textContent = __( 'Columns cannot be nested inside other columns', 'rockythemes-invoice-builder-for-woocommerce' );
                    document.body.appendChild( notice );
                    setTimeout( () => notice.remove(), 3000 );
                    return;
                }

                if ( elementType && ! canPlaceInSection( elementType, overData.section ) ) {
                    const notice = document.createElement( 'div' );
                    notice.className = 'wpinvoice-drop-error';
                    notice.textContent = sprintf( __( '%s cannot be placed in %s', 'rockythemes-invoice-builder-for-woocommerce' ), getElementLabel( elementType ), overData.section );
                    document.body.appendChild( notice );
                    setTimeout( () => notice.remove(), 3000 );
                    return;
                }

                dispatch( moveElementToColumn( {
                    elementId: activeId,
                    fromSection: activeSection,
                    toSection: overData.section,
                    parentElementId: overData.parentElementId,
                    columnIndex: overData.columnIndex,
                    position: overData.slotIndex,
                } ) );
                return;
            }

            if ( activeSection && overSection && activeSection === overSection && ! overData?.isColumn ) {
                const sectionElements = elements[ activeSection ];
                const fromIndex = sectionElements.findIndex( ( el ) => el.id === activeId );
                const toIndex = sectionElements.findIndex( ( el ) => el.id === over.id );

                if ( fromIndex !== -1 && toIndex !== -1 && fromIndex !== toIndex ) {
                    dispatch( moveElement( {
                        section: activeSection,
                        fromIndex,
                        toIndex,
                    } ) );
                }
                return;
            }

            if ( activeSection && overSection && activeSection !== overSection && ! overData?.isColumn ) {
                if ( elementType && ! canPlaceInSection( elementType, overSection ) ) {
                    const notice = document.createElement( 'div' );
                    notice.className = 'wpinvoice-drop-error';
                    notice.textContent = sprintf( __( '%s cannot be placed in %s', 'rockythemes-invoice-builder-for-woocommerce' ), getElementLabel( elementType ), overSection );
                    document.body.appendChild( notice );
                    setTimeout( () => notice.remove(), 3000 );
                    return;
                }

                // Dropped on an element: place after it. Dropped on the section: place at the end.
                const isOverElement = over.id !== `section-${ overSection }`;
                let toIndex = 0;

                if ( isOverElement ) {
                    const targetElementIndex = elements[ overSection ].findIndex( ( el ) => el.id === over.id );
                    toIndex = targetElementIndex !== -1 ? targetElementIndex + 1 : elements[ overSection ].length;
                } else {
                    toIndex = elements[ overSection ].length;
                }

                dispatch( moveElementToSection( {
                    elementId: activeId,
                    fromSection: activeSection,
                    toSection: overSection,
                    toIndex,
                } ) );
                return;
            }
        }
    };

    /**
     * Handle drag cancel.
     */
    const handleDragCancel = () => {
        dispatch( setDraggedElement( null ) );
    };

    if ( isLoading ) {
        return (
            <div className="wpinvoice-editor-loading">
                <div className="wpinvoice-editor-spinner"></div>
                <p>{ __( 'Loading editor...', 'rockythemes-invoice-builder-for-woocommerce' ) }</p>
            </div>
        );
    }

    if ( error ) {
        return (
            <div className="wpinvoice-editor-error">
                <p>{ error }</p>
                <a
                    href={ `${ window.wpinvoiceProEditor?.adminUrl }admin.php?page=wpinvoice-templates` }
                    className="button"
                >
                    { __( 'Back to Templates', 'rockythemes-invoice-builder-for-woocommerce' ) }
                </a>
            </div>
        );
    }

    const editorClasses = classnames( 'wpinvoice-editor', {
        'has-selection': selectedElementId !== null,
        'theme-light': resolvedTheme === 'light',
        'theme-dark': resolvedTheme === 'dark',
        'is-preview-mode': isPreviewMode,
    } );

    return (
        <DragContext.Provider value={ { justEndedDrag: justEndedDragRef } }>
        <DndContext
            sensors={ sensors }
            onDragStart={ handleDragStart }
            onDragEnd={ handleDragEnd }
            onDragCancel={ handleDragCancel }
            collisionDetection={ customCollisionDetection }
        >
            <div className={ editorClasses }>
                <Header
                    template={ template }
                    onPreview={ () => setIsPreviewOpen( true ) }
                    onSaveAs={ () => setIsSaveAsOpen( true ) }
                    onImport={ () => setIsImportOpen( true ) }
                    themeMode={ themeMode }
                    onThemeChange={ changeTheme }
                />
                <div className="wpinvoice-editor-body">
                    <Sidebar />
                    <Canvas />
                    <PropertiesPanel />
                    { isPreviewMode && (
                        <button
                            type="button"
                            className="wpinvoice-exit-preview"
                            onClick={ () => dispatch( togglePreviewMode() ) }
                        >
                            <span className="dashicons dashicons-hidden"></span>
                            { __( 'Exit Preview', 'rockythemes-invoice-builder-for-woocommerce' ) }
                        </button>
                    ) }
                </div>
            </div>
            <DragOverlay
                dropAnimation={ null }
                modifiers={ [ snapToCursor ] }
                style={ { cursor: 'grabbing' } }
            >
                { draggedElement && (
                    <div className="wpinvoice-drag-overlay">
                        <span className={ `dashicons ${ getDragIcon( draggedElement.type ) }` }></span>
                        { getDragLabel( draggedElement.type ) }
                    </div>
                ) }
            </DragOverlay>
            <PreviewModal
                isOpen={ isPreviewOpen }
                onClose={ () => setIsPreviewOpen( false ) }
            />
            <SaveAsModal
                isOpen={ isSaveAsOpen }
                onClose={ () => setIsSaveAsOpen( false ) }
            />
            <ImportModal
                isOpen={ isImportOpen }
                onClose={ () => setIsImportOpen( false ) }
            />
            <KeyboardShortcutsHelp />
        </DndContext>
        </DragContext.Provider>
    );
}

/**
 * Editor root, wrapped in DialogProvider.
 *
 * @param {Object} props           Component props.
 * @param {number} props.templateId Template ID to edit.
 * @return {JSX.Element} App component.
 */
export default function App( { templateId } ) {
    return (
        <DialogProvider>
            <EditorContent templateId={ templateId } />
        </DialogProvider>
    );
}
