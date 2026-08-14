/**
 * Columns Renderer component.
 *
 * Renders a Columns element with droppable columns for nested elements.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useDroppable, useDraggable } from '@dnd-kit/core';
import { CSS } from '@dnd-kit/utilities';
import { useDispatch, useSelector } from 'react-redux';
import classnames from 'classnames';

import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { selectElement, selectColumnForEdit, deleteColumnElement, cloneColumnElement } from '../store/templateSlice';
import useImageDimensions from '../hooks/useImageDimensions';
import { getElementLabel } from '../utils/schemaLoader';
import { renderElement } from '../utils/elementRenderer';
import { getMarginStyle, getBorderStyle, getBlockWidthStyle } from '../utils/styleHelpers';
import { useDialog } from '../contexts/DialogContext';

/**
 * Draggable nested element within a column.
 *
 * @param {Object}  props                  Component props.
 * @param {Object}  props.element          Element data.
 * @param {string}  props.section          Section name.
 * @param {string}  props.parentElementId  Parent Columns element ID.
 * @param {number}  props.columnIndex      Column index.
 * @param {boolean} props.isSelected       Whether element is selected.
 * @param {Object}  props.documentSettings Document settings for typography inheritance.
 * @param {Object}  props.orderData        Order data for preview.
 * @return {JSX.Element} DraggableColumnElement component.
 */
function DraggableColumnElement( { element, section, parentElementId, columnIndex, isSelected, documentSettings, orderData } ) {
    const dispatch = useDispatch();
    const dialog = useDialog();

    // Make element draggable
    const {
        attributes,
        listeners,
        setNodeRef: setDraggableRef,
        transform,
        isDragging,
    } = useDraggable( {
        id: element.id,
        data: {
            type: element.element_type,
            section,
            parentElementId,
            columnIndex,
            isColumnElement: true,
        },
    } );

    // Also make element droppable (for dropping new elements on it)
    const {
        setNodeRef: setDroppableRef,
        isOver,
    } = useDroppable( {
        id: `droppable-${ element.id }`,
        data: {
            type: element.element_type,
            section,
            parentElementId,
            columnIndex,
            isColumnElement: true,
            elementId: element.id,
        },
    } );

    // Combine refs for both draggable and droppable
    const setNodeRef = ( node ) => {
        setDraggableRef( node );
        setDroppableRef( node );
    };

    const style = {
        transform: isDragging ? undefined : CSS.Translate.toString( transform ),
        opacity: isDragging ? 0.5 : 1,
        transition: isDragging ? 'none' : undefined,
    };

    /**
     * Handle element click.
     */
    const handleClick = ( e ) => {
        e.stopPropagation();
        dispatch( selectElement( {
            elementId: element.id,
            section,
            parentElementId,
            columnIndex,
        } ) );
    };

    /**
     * Handle clone click.
     */
    const handleClone = ( e ) => {
        e.stopPropagation();
        dispatch( cloneColumnElement( {
            section,
            parentElementId,
            columnIndex,
            elementId: element.id,
        } ) );
    };

    /**
     * Handle delete click.
     */
    const handleDelete = async ( e ) => {
        e.stopPropagation();
        const confirmed = await dialog.confirm( {
            title: __( 'Delete Element', 'rockythemes-invoice-builder-for-woocommerce' ),
            message: __( 'Are you sure you want to delete this element?', 'rockythemes-invoice-builder-for-woocommerce' ),
            icon: 'warning',
            confirmText: __( 'Delete', 'rockythemes-invoice-builder-for-woocommerce' ),
            cancelText: __( 'Cancel', 'rockythemes-invoice-builder-for-woocommerce' ),
        } );
        if ( confirmed ) {
            dispatch( deleteColumnElement( {
                section,
                parentElementId,
                columnIndex,
                elementId: element.id,
            } ) );
        }
    };

    const elementClasses = classnames( 'wpinvoice-column-element', {
        'is-selected': isSelected,
        'is-dragging': isDragging,
        'is-drop-target': isOver,
    } );

    // When selected, apply drag listeners to whole element; otherwise only to handle
    const elementDragProps = isSelected ? { ...attributes, ...listeners } : {};
    const handleDragProps = isSelected ? {} : { ...attributes, ...listeners };

    return (
        <div
            ref={ setNodeRef }
            style={ style }
            className={ elementClasses }
            onClick={ handleClick }
            { ...elementDragProps }
        >
            
            <div className="wpinvoice-column-element-content">
                { renderElement( element, {
                    orderData,
                    documentSettings,
                    mode: 'canvas',
                } ) }
            </div>
            { isSelected && (
                <div className="wpinvoice-column-element-actions">
                    <button
                        type="button"
                        className="wpinvoice-column-element-clone"
                        onClick={ handleClone }
                        title={ __( 'Clone', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    >
                        <span className="dashicons dashicons-admin-page"></span>
                    </button>
                    <button
                        type="button"
                        className="wpinvoice-column-element-delete"
                        onClick={ handleDelete }
                        title={ __( 'Delete', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    >
                        <span className="dashicons dashicons-trash"></span>
                    </button>
                </div>
            ) }
            
        </div>
    );
}

/**
 * Droppable column component.
 *
 * @param {Object}   props                  Component props.
 * @param {number}   props.columnIndex      Column index.
 * @param {string}   props.parentElementId  Parent element ID.
 * @param {string}   props.section          Section name.
 * @param {number}   props.width            Column width percentage.
 * @param {number}   props.columnCount      Total number of columns.
 * @param {number}   props.columnGap        Gap between columns in px.
 * @param {Object[]} props.elements         Elements in column.
 * @param {boolean}  props.isParentSelected Whether parent is selected.
 * @param {Object}   props.documentSettings Document settings for typography inheritance.
 * @param {Object}   props.orderData        Order data for preview.
 * @return {JSX.Element} DroppableColumn component.
 */
function DroppableColumn( { columnIndex, parentElementId, section, width, columnCount, columnGap, elements, isParentSelected, documentSettings, orderData, columnSettings } ) {
    const dispatch = useDispatch();
    const { selectedElementId, selectedColumnForEdit } = useSelector( ( state ) => state.template );
    // Get background image URL for dimension loading
    const bgImageUrl = columnSettings?.backgroundImage || '';
    const bgImageDimensions = useImageDimensions( bgImageUrl );

    const { setNodeRef, isOver } = useDroppable( {
        id: `column-${ parentElementId }-${ columnIndex }`,
        data: {
            section,
            parentElementId,
            columnIndex,
            isColumn: true,
        },
    } );

    const isColumnSelected = selectedColumnForEdit?.parentElementId === parentElementId &&
                             selectedColumnForEdit?.columnIndex === columnIndex;

    /**
     * Handle column click (select column for editing).
     */
    const handleColumnClick = ( e ) => {
        // Only select column if clicking on column background, not on an element
        if (
            e.target.classList.contains( 'wpinvoice-column' ) ||
            e.target.classList.contains( 'wpinvoice-column-content' ) ||
            e.target.classList.contains( 'wpinvoice-column-elements' ) ||
            e.target.classList.contains( 'wpinvoice-column-empty' )
        ) {
            e.stopPropagation();
            dispatch( selectColumnForEdit( {
                parentElementId,
                columnIndex,
                section,
            } ) );
        }
    };

    /**
     * Handle edit button click.
     */
    const handleEditClick = ( e ) => {
        e.stopPropagation();
        dispatch( selectColumnForEdit( {
            parentElementId,
            columnIndex,
            section,
        } ) );
    };

    const columnClasses = classnames( 'wpinvoice-column', {
        'is-over': isOver,
        'parent-selected': isParentSelected,
        'has-elements': elements.length > 0,
        'is-column-selected': isColumnSelected,
    } );

    // Calculate width accounting for gaps
    // Total gap space = (columnCount - 1) * columnGap
    // Each column's share of gap reduction = totalGap * (width / 100)
    const totalGapSpace = ( columnCount - 1 ) * columnGap;
    const gapReduction = totalGapSpace * ( width / 100 );
    const calculatedWidth = `calc(${ width }% - ${ gapReduction }px)`;

    // Build column styles including per-column settings
    const colPadding = columnSettings?.padding || { top: 0, right: 0, bottom: 0, left: 0 };
    const bgPositionX = columnSettings?.backgroundPositionX ?? 0;
    const bgPositionY = columnSettings?.backgroundPositionY ?? 0;
    const bgScale = columnSettings?.backgroundWidth ?? 100;

    // Calculate background size based on original image dimensions and scale
    let backgroundSizeValue = 'auto';
    if ( bgImageDimensions && bgScale !== 100 ) {
        const scaledWidth = Math.round( bgImageDimensions.width * bgScale / 100 );
        backgroundSizeValue = `${ scaledWidth }px auto`;
    }

    // Build border styles from per-side borderWidth
    const borderW = columnSettings?.borderWidth || { top: 0, right: 0, bottom: 0, left: 0 };
    const borderColor = columnSettings?.borderColor || '#000000';
    const borderStyle = columnSettings?.borderStyle || 'solid';
    const borderRadius = columnSettings?.borderRadius ?? 0;
    const hasBorder = borderW.top || borderW.right || borderW.bottom || borderW.left;

    // Outer column div keeps only sizing — editor CSS controls its dashed border
    const columnStyle = {
        width: calculatedWidth,
        flexBasis: calculatedWidth,
    };

    // Inner div gets all user visual styles (border, bg, padding) — not affected by preview mode CSS
    const innerStyle = {
        paddingTop: colPadding.top ? `${ colPadding.top }px` : undefined,
        paddingRight: colPadding.right ? `${ colPadding.right }px` : undefined,
        paddingBottom: colPadding.bottom ? `${ colPadding.bottom }px` : undefined,
        paddingLeft: colPadding.left ? `${ colPadding.left }px` : undefined,
        backgroundColor: columnSettings?.backgroundColor || undefined,
        backgroundImage: columnSettings?.backgroundImage ? `url(${ columnSettings.backgroundImage })` : undefined,
        backgroundPosition: `calc(50% + ${ bgPositionX }px) ${ bgPositionY }px`,
        backgroundSize: backgroundSizeValue,
        backgroundRepeat: 'no-repeat',
        borderTop: hasBorder && borderW.top ? `${ borderW.top }px ${ borderStyle } ${ borderColor }` : undefined,
        borderRight: hasBorder && borderW.right ? `${ borderW.right }px ${ borderStyle } ${ borderColor }` : undefined,
        borderBottom: hasBorder && borderW.bottom ? `${ borderW.bottom }px ${ borderStyle } ${ borderColor }` : undefined,
        borderLeft: hasBorder && borderW.left ? `${ borderW.left }px ${ borderStyle } ${ borderColor }` : undefined,
        borderRadius: borderRadius ? `${ borderRadius }px` : undefined,
        height: '100%',
        boxSizing: 'border-box',
    };

    return (
        <div
            ref={ setNodeRef }
            className={ columnClasses }
            style={ columnStyle }
            onClick={ handleColumnClick }
        >
            <button
                type="button"
                className={ classnames( 'wpinvoice-column-label', { 'is-selected': isColumnSelected } ) }
                onClick={ handleEditClick }
            >
                { sprintf( __( 'Col %1$d (%2$d%%)', 'rockythemes-invoice-builder-for-woocommerce' ), columnIndex + 1, Math.round( width ) ) }
            </button>
            <div className="wpinvoice-column-inner" style={ innerStyle }>
                <div className="wpinvoice-column-content">
                    { elements.length > 0 ? (
                        <div className="wpinvoice-column-elements">
                            { elements.map( ( el, index ) => (
                                <DroppableColumnSlot
                                    key={ `slot-${ el.id }` }
                                    slotIndex={ index }
                                    parentElementId={ parentElementId }
                                    columnIndex={ columnIndex }
                                    section={ section }
                                >
                                    <DraggableColumnElement
                                        element={ el }
                                        section={ section }
                                        parentElementId={ parentElementId }
                                        columnIndex={ columnIndex }
                                        isSelected={ selectedElementId === el.id }
                                        documentSettings={ documentSettings }
                                        orderData={ orderData }
                                    />
                                </DroppableColumnSlot>
                            ) ) }
                        </div>
                    ) : (
                        <span className="wpinvoice-column-empty">
                            <span className="dashicons dashicons-plus-alt2"></span>
                            { __( 'Drop here', 'rockythemes-invoice-builder-for-woocommerce' ) }
                        </span>
                    ) }
                </div>
            </div>
        </div>
    );
}

/**
 * Droppable slot for column elements (for reordering).
 */
function DroppableColumnSlot( { slotIndex, parentElementId, columnIndex, section, children } ) {
    const { setNodeRef, isOver } = useDroppable( {
        id: `column-slot-${ parentElementId }-${ columnIndex }-${ slotIndex }`,
        data: {
            section,
            parentElementId,
            columnIndex,
            slotIndex,
            isColumnSlot: true,
        },
    } );

    return (
        <div
            ref={ setNodeRef }
            className={ classnames( 'wpinvoice-column-slot', { 'is-over': isOver } ) }
        >
            { children }
        </div>
    );
}

/**
 * Columns Renderer component.
 *
 * @param {Object}   props                  Component props.
 * @param {Object}   props.settings         Element settings.
 * @param {string}   props.elementId        Element ID.
 * @param {string}   props.section          Section name.
 * @param {boolean}  props.isSelected       Whether element is selected.
 * @param {Object}   props.documentSettings Document settings for typography inheritance.
 * @param {Object}   props.orderData        Order data for preview.
 * @param {Object}   props.dragHandleProps  Drag handle props from parent SortableElement.
 * @param {Function} props.onSelect         Callback to select this element.
 * @return {JSX.Element} ColumnsRenderer component.
 */
export default function ColumnsRenderer( { settings, elementId, section, isSelected, documentSettings, orderData, dragHandleProps = {}, onSelect } ) {
    const [ isHovered, setIsHovered ] = useState( false );
    const columnCount = settings.columnCount || 2;
    // Honor a 0 gap; only fall back to 20 when unset (?? not ||).
    const columnGap = settings.columnGap ?? 20;
    const columnWidths = settings.columnWidths || Array( columnCount ).fill( 100 / columnCount );
    const columns = settings.columns || Array( columnCount ).fill( [] );
    const columnSettingsArray = settings.columnSettings || [];

    // Apply margin + element-level border to the outer container.
    const elementBorder = getBorderStyle( {
        width: settings.borderWidth,
        style: settings.borderStyle || 'solid',
        color: settings.borderColor || '#cccccc',
        radius: settings.borderRadius || 0,
    } );
    const containerStyle = {
        ...getMarginStyle( settings.margin ),
        // Custom width (px or %) + horizontal placement; overrides the
        // margin-derived width when set (no-op at 100%).
        ...getBlockWidthStyle( settings ),
        backgroundColor: settings.backgroundColor || undefined,
        ...elementBorder,
        ...( Object.keys( elementBorder ).length ? { boxSizing: 'border-box' } : {} ),
    };

    // Show toolbar on hover or when selected
    const showToolbar = isHovered || isSelected;

    /**
     * Handle Edit button click.
     */
    const handleEditClick = ( e ) => {
        e.stopPropagation();
        if ( onSelect ) {
            onSelect();
        }
    };

    return (
        <div
            className="wpinvoice-element-preview wpinvoice-columns-element"
            style={ containerStyle }
            data-element-id={ elementId }
            onMouseEnter={ () => setIsHovered( true ) }
            onMouseLeave={ () => setIsHovered( false ) }
        >
            {/* Top toolbar with Edit and Move controls - only on hover/selected */}
            { showToolbar && (
                <div className="wpinvoice-columns-toolbar">
                    <button
                        type="button"
                        className="wpinvoice-columns-edit-btn"
                        onClick={ handleEditClick }
                        title={ __( 'Edit Columns', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    >
                        <span className="dashicons dashicons-edit"></span>
                    </button>
                    <button
                        type="button"
                        className="wpinvoice-columns-move-btn"
                        title={ __( 'Move', 'rockythemes-invoice-builder-for-woocommerce' ) }
                        { ...dragHandleProps }
                    >
                        <span className="dashicons dashicons-move"></span>
                    </button>
                </div>
            ) }
            <div
                className="wpinvoice-columns-container"
                style={ { gap: `${ columnGap }px` } }
            >
                { Array.from( { length: columnCount } ).map( ( _, index ) => (
                    <DroppableColumn
                        key={ index }
                        columnIndex={ index }
                        parentElementId={ elementId }
                        section={ section }
                        width={ columnWidths[ index ] || ( 100 / columnCount ) }
                        columnCount={ columnCount }
                        columnGap={ columnGap }
                        elements={ columns[ index ] || [] }
                        isParentSelected={ isSelected }
                        documentSettings={ documentSettings }
                        orderData={ orderData }
                        columnSettings={ columnSettingsArray[ index ] }
                    />
                ) ) }
            </div>
        </div>
    );
}
