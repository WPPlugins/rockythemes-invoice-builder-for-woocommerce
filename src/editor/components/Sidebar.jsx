/**
 * Editor Sidebar component.
 *
 * Contains draggable elements grouped by category.
 * Elements are loaded from the unified schema (single source of truth).
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useState, useMemo } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { useDispatch } from 'react-redux';
import { useDraggable } from '@dnd-kit/core';
import { getCategorizedElements } from '../utils/schemaLoader';
import { togglePreviewMode } from '../store/templateSlice';
import Navigator from './Navigator';

/**
 * Draggable element item.
 *
 * @param {Object}  props             Component props.
 * @param {Object}  props.element     Element definition.
 * @return {JSX.Element} DraggableElement component.
 */
function DraggableElement( { element } ) {
    const { attributes, listeners, setNodeRef, isDragging } = useDraggable( {
        id: `sidebar-${ element.type }`,
        data: {
            type: element.type,
            isNew: true,
        },
    } );

    const classNames = [
        'wpinvoice-sidebar-element',
        isDragging ? 'is-dragging' : '',
    ].filter( Boolean ).join( ' ' );

    return (
        <div
            ref={ setNodeRef }
            className={ classNames }
            { ...listeners }
            { ...attributes }
            title={ element.label }
        >
            <span className={ `dashicons ${ element.icon }` }></span>
            <span className="wpinvoice-element-label">{ element.label }</span>
        </div>
    );
}

/**
 * Sidebar component.
 *
 * @return {JSX.Element} Sidebar component.
 */
export default function Sidebar() {
    const dispatch = useDispatch();
    const [ activeView, setActiveView ] = useState( 'elements' );
    const templateType = window.wpinvoiceProEditor?.templateType || 'invoice';

    // Get categories from schema (single source of truth).
    const schemaCategories = useMemo( () => getCategorizedElements( templateType ), [ templateType ] );

    // Sort categories by order and prepare for rendering.
    const sortedCategories = useMemo( () => {
        return Object.entries( schemaCategories )
            .sort( ( [ , a ], [ , b ] ) => a.order - b.order )
            .map( ( [ key, category ] ) => ( {
                key,
                label: category.label,
                elements: category.elements,
            } ) );
    }, [ schemaCategories ] );

    return (
        <aside className="wpinvoice-editor-sidebar">
            <div className="wpinvoice-sidebar-header">
                <button
                    type="button"
                    className={ `wpinvoice-sidebar-tab${ activeView === 'elements' ? ' active' : '' }` }
                    onClick={ () => setActiveView( 'elements' ) }
                >
                    <span className="dashicons dashicons-screenoptions"></span>
                    { __( 'Elements', 'rockythemes-invoice-builder-for-woocommerce' ) }
                </button>
                <div className="wpinvoice-sidebar-icons">
                    <button
                        type="button"
                        className={ `wpinvoice-sidebar-icon-btn${ activeView === 'navigator' ? ' active' : '' }` }
                        onClick={ () => setActiveView( 'navigator' ) }
                        title={ __( 'Navigator', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    >
                        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" width="18" height="18" aria-hidden="true" focusable="false"><path fill="currentColor" d="M3 6h11v1.5H3V6Zm3.5 5.5h11V13h-11v-1.5ZM21 17H10v1.5h11V17Z"></path></svg>
                    </button>
                    <button
                        type="button"
                        className="wpinvoice-sidebar-icon-btn"
                        onClick={ () => dispatch( togglePreviewMode() ) }
                        title={ __( 'Preview Mode', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    >
                        <span className="dashicons dashicons-visibility"></span>
                    </button>
                </div>
            </div>

            { activeView === 'elements' ? (
                <div className="wpinvoice-sidebar-content">
                    { sortedCategories.map( ( category ) => {
                        if ( category.elements.length === 0 ) {
                            return null;
                        }

                        return (
                            <div key={ category.key } className="wpinvoice-element-category">
                                <h4 className="wpinvoice-category-label">
                                    { category.label }
                                </h4>
                                <div className="wpinvoice-elements-grid">
                                    { category.elements.map( ( element ) => (
                                        <DraggableElement
                                            key={ element.type }
                                            element={ element }
                                        />
                                    ) ) }
                                </div>
                            </div>
                        );
                    } ) }
                </div>
            ) : (
                <div className="wpinvoice-sidebar-content wpinvoice-navigator-scroll">
                    <Navigator />
                </div>
            ) }
        </aside>
    );
}
