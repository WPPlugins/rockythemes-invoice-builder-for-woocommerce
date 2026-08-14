/**
 * Editor Canvas component.
 *
 * The main editing area with A4 document format and three sections.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useContext, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { useSelector, useDispatch } from 'react-redux';
import { useDroppable } from '@dnd-kit/core';
import {
    SortableContext,
    verticalListSortingStrategy,
    useSortable,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import classnames from 'classnames';

import { selectElement, deselectElement, selectSectionForEdit, addElement, deleteElement, cloneElement } from '../store/templateSlice';
import { SAMPLE_ORDER, getBorderStyle } from '../utils/styleHelpers';
import { renderElement } from '../utils/elementRenderer';
import ColumnsRenderer from './ColumnsRenderer';
import { useDialog } from '../contexts/DialogContext';
import useImageDimensions from '../hooks/useImageDimensions';
import { DragContext } from '../App';

/**
 * Sortable element wrapper.
 *
 * @param {Object}  props                  Component props.
 * @param {Object}  props.element          Element data.
 * @param {string}  props.section          Section name.
 * @param {boolean} props.isSelected       Whether element is selected.
 * @param {Object}  props.documentSettings Document settings for typography inheritance.
 * @param {Object}  props.orderData        Order data for preview (real or sample).
 * @return {JSX.Element} SortableElement component.
 */
function SortableElement( { element, section, isSelected, documentSettings, orderData, isRealOrder } ) {
    const dispatch = useDispatch();
    const dialog = useDialog();

    const {
        attributes,
        listeners,
        setNodeRef,
        transform,
        transition,
        isDragging,
    } = useSortable( {
        id: element.id,
        data: {
            type: element.element_type,
            section,
            elementId: element.id,
        },
        animateLayoutChanges: () => false,
    } );

    // Only apply transform to the element being dragged, not to others
    // This prevents layout shift when dragging
    const style = {
        transform: isDragging ? CSS.Transform.toString( transform ) : undefined,
        transition: isDragging ? transition : undefined,
    };

    /**
     * Handle element click.
     */
    const handleClick = ( e ) => {
        e.stopPropagation();
        dispatch( selectElement( { elementId: element.id, section } ) );
    };

    /**
     * Handle clone click.
     */
    const handleClone = ( e ) => {
        e.stopPropagation();
        dispatch( cloneElement( { elementId: element.id, section } ) );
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
            dispatch( deleteElement( { elementId: element.id, section } ) );
        }
    };

    const isColumnsElement = element.element_type === 'columns';

    // When selected, apply drag listeners to whole element; otherwise only to handle
    const elementDragProps = isSelected ? { ...attributes, ...listeners } : {};
    const handleDragProps = isSelected ? {} : { ...attributes, ...listeners };

    const elementClasses = classnames( 'wpinvoice-canvas-element', {
        'is-selected': isSelected,
        'is-dragging': isDragging,
        'is-columns': isColumnsElement,
    } );

    return (
        <div
            ref={ setNodeRef }
            style={ style }
            className={ elementClasses }
            onClick={ handleClick }
            { ...elementDragProps }
        >
            { /* Hide drag handle for Columns - it has its own toolbar */ }
            
            <div className="wpinvoice-element-content">
                { isColumnsElement ? (
                    <ColumnsRenderer
                        settings={ element.settings }
                        elementId={ element.id }
                        section={ section }
                        isSelected={ isSelected }
                        documentSettings={ documentSettings }
                        orderData={ orderData }
                        dragHandleProps={ { ...attributes, ...listeners } }
                        onSelect={ () => dispatch( selectElement( { elementId: element.id, section } ) ) }
                    />
                ) : (
                    renderElement( element, {
                        orderData,
                        documentSettings,
                        mode: 'canvas',
                        isRealOrder,
                    } )
                ) }
            </div>
            { isSelected && (
                <div className="wpinvoice-element-actions">
                    <button
                        type="button"
                        className="wpinvoice-element-clone"
                        onClick={ handleClone }
                        title={ __( 'Clone', 'rockythemes-invoice-builder-for-woocommerce' ) }
                    >
                        <span className="dashicons dashicons-admin-page"></span>
                    </button>
                    <button
                        type="button"
                        className="wpinvoice-element-delete"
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
 * Droppable slot for section elements (for reordering with visual indicator).
 *
 * @param {Object}      props          Component props.
 * @param {number}      props.slotIndex Slot index.
 * @param {string}      props.section   Section name.
 * @param {JSX.Element} props.children  Child elements.
 * @return {JSX.Element} DroppableElementSlot component.
 */
function DroppableElementSlot( { slotIndex, section, children } ) {
    const { setNodeRef, isOver } = useDroppable( {
        id: `section-slot-${ section }-${ slotIndex }`,
        data: {
            section,
            slotIndex,
            isSectionSlot: true,
        },
    } );

    return (
        <div
            ref={ setNodeRef }
            className={ classnames( 'wpinvoice-section-slot', { 'is-over': isOver } ) }
            data-slot-index={ slotIndex }
        >
            { children }
        </div>
    );
}

/**
 * Droppable section component.
 *
 * @param {Object}   props                  Component props.
 * @param {string}   props.section          Section name.
 * @param {string}   props.label            Section label.
 * @param {Object[]} props.elements         Elements in section.
 * @param {Object}   props.documentSettings Document settings.
 * @param {Object}   props.orderData        Order data for preview.
 * @return {JSX.Element} DroppableSection component.
 */
function DroppableSection( { section, label, elements, documentSettings, orderData, isRealOrder } ) {
    const dispatch = useDispatch();
    const { selectedElementId, draggedElement, selectedSectionForEdit, template } = useSelector( ( state ) => state.template );
    const [ isLabelHovered, setIsLabelHovered ] = useState( false );

    const { setNodeRef, isOver } = useDroppable( {
        id: `section-${ section }`,
        data: {
            section,
        },
    } );

    // Get background image URL for dimension loading
    const settings = template?.settings || {};
    const bgImageUrl = settings[ `${ section }BackgroundImage` ] || '';
    const bgImageDimensions = useImageDimensions( bgImageUrl );

    /**
     * Handle drop.
     */
    const handleDragEnd = ( event ) => {
        if ( ! draggedElement?.isNew || ! draggedElement?.type ) {
            return;
        }

        dispatch( addElement( {
            section,
            elementType: draggedElement.type,
            settings: {},
        } ) );
    };

    /**
     * Handle section click (select section for editing).
     */
    const handleSectionClick = ( e ) => {
        // Select section if NOT clicking on a canvas element (elements handle their own selection)
        const clickedElement = e.target.closest( '.wpinvoice-canvas-element' );
        if ( ! clickedElement ) {
            e.stopPropagation();
            dispatch( selectSectionForEdit( section ) );
        }
    };

    const isSectionSelected = selectedSectionForEdit === section;

    // Get section-specific settings
    const sectionPadding = settings[ `${ section }Padding` ] || { top: 0, right: 0, bottom: 0, left: 0 };
    const sectionBgColor = settings[ `${ section }BackgroundColor` ] || '';
    const sectionBgImage = bgImageUrl;
    const sectionBgPositionX = settings[ `${ section }BackgroundPositionX` ] ?? 0;
    const sectionBgPositionY = settings[ `${ section }BackgroundPositionY` ] ?? 0;
    const sectionBgScale = settings[ `${ section }BackgroundWidth` ] ?? 100;

    // Calculate background size based on original image dimensions and scale
    let backgroundSizeValue = 'auto';
    if ( bgImageDimensions && sectionBgScale !== 100 ) {
        const scaledWidth = Math.round( bgImageDimensions.width * sectionBgScale / 100 );
        backgroundSizeValue = `${ scaledWidth }px auto`;
    }

    const sectionClasses = classnames( 'wpinvoice-canvas-section', `wpinvoice-section-${ section }`, {
        'is-over': isOver,
        'is-empty': elements.length === 0,
        'is-section-selected': isSectionSelected,
        'is-label-hovered': isLabelHovered,
    } );

    const sectionStyle = {
        paddingTop: sectionPadding.top ? `${ sectionPadding.top }px` : undefined,
        paddingRight: sectionPadding.right ? `${ sectionPadding.right }px` : undefined,
        paddingBottom: sectionPadding.bottom ? `${ sectionPadding.bottom }px` : undefined,
        paddingLeft: sectionPadding.left ? `${ sectionPadding.left }px` : undefined,
        backgroundColor: sectionBgColor || undefined,
        backgroundImage: sectionBgImage ? `url(${ sectionBgImage })` : undefined,
        backgroundPosition: `calc(50% + ${ sectionBgPositionX }px) ${ sectionBgPositionY }px`,
        backgroundSize: backgroundSizeValue,
        backgroundRepeat: 'no-repeat',
    };

    return (
        <div ref={ setNodeRef } className={ sectionClasses } style={ sectionStyle } data-section={ section } onClick={ handleSectionClick }>
            <button
                type="button"
                className="wpinvoice-section-label"
                onMouseEnter={ () => setIsLabelHovered( true ) }
                onMouseLeave={ () => setIsLabelHovered( false ) }
                onClick={ ( e ) => {
                    e.stopPropagation();
                    dispatch( selectSectionForEdit( section ) );
                } }
            >
                { label }
            </button>
            <SortableContext
                items={ elements.map( ( el ) => el.id ) }
                strategy={ verticalListSortingStrategy }
            >
                <div className="wpinvoice-section-elements">
                    { elements.length === 0 ? (
                        <div className="wpinvoice-section-placeholder">
                            <span className="dashicons dashicons-plus-alt2"></span>
                            <span>{ __( 'Drag elements here', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
                        </div>
                    ) : (
                        elements.map( ( element, index ) => (
                            <DroppableElementSlot
                                key={ `slot-${ element.id }` }
                                slotIndex={ index }
                                section={ section }
                            >
                                <SortableElement
                                    element={ element }
                                    section={ section }
                                    isSelected={ selectedElementId === element.id }
                                    documentSettings={ documentSettings }
                                    orderData={ orderData }
                                    isRealOrder={ isRealOrder }
                                />
                            </DroppableElementSlot>
                        ) )
                    ) }
                </div>
            </SortableContext>
        </div>
    );
}

/**
 * Canvas component.
 *
 * @return {JSX.Element} Canvas component.
 */
export default function Canvas() {
    const dispatch = useDispatch();
    const { template, elements, zoomLevel, previewOrder } = useSelector( ( state ) => state.template );
    const { justEndedDrag } = useContext( DragContext );

    // Use real order data if available, otherwise sample data
    const orderData = previewOrder || SAMPLE_ORDER;
    const isRealOrder = !! previewOrder;

    /**
     * Handle canvas click (deselect).
     * Skip deselection if a drag operation just ended to prevent race condition.
     */
    const handleCanvasClick = () => {
        if ( justEndedDrag.current ) {
            return;
        }
        dispatch( deselectElement() );
    };

    const canvasClasses = classnames( 'wpinvoice-canvas', {
        'is-landscape': template?.orientation === 'landscape',
    } );

    // Get document settings for padding and background
    const settings = template?.settings || {};

    // Lazily load any Google fonts the document actually uses (canvas preview).

    const paddingTop = settings.paddingTop ?? 20;
    const paddingRight = settings.paddingRight ?? 20;
    const paddingBottom = settings.paddingBottom ?? 20;
    const paddingLeft = settings.paddingLeft ?? 20;
    const backgroundColor = settings.backgroundColor || '#ffffff';

    // Watermark settings
    const watermarkImage = settings.watermarkImage || '';
    const watermarkOpacity = settings.watermarkOpacity ?? 30;
    const watermarkRotation = settings.watermarkRotation ?? 0;
    const watermarkScale = settings.watermarkScale ?? 100;
    const watermarkTop = settings.watermarkTop ?? 50;
    const watermarkLeft = settings.watermarkLeft ?? 50;

    const canvasStyle = {
        transform: `scale(${ zoomLevel / 100 })`,
        transformOrigin: 'top center',
        padding: `${ paddingTop }mm ${ paddingRight }mm ${ paddingBottom }mm ${ paddingLeft }mm`,
        backgroundColor,
        // Document-level (page) border.
        ...getBorderStyle( {
            width: settings.borderWidth,
            style: settings.borderStyle || 'solid',
            color: settings.borderColor || '#000000',
            radius: settings.borderRadius || 0,
        } ),
    };

    const watermarkStyle = watermarkImage ? {
        position: 'absolute',
        top: `${ watermarkTop }%`,
        left: `${ watermarkLeft }%`,
        transform: `translate(-50%, -50%) rotate(${ watermarkRotation }deg) scale(${ watermarkScale / 100 })`,
        opacity: watermarkOpacity / 100,
        pointerEvents: 'none',
        zIndex: 0,
    } : {};

    return (
        <main className="wpinvoice-editor-canvas-wrapper" onClick={ handleCanvasClick }>
            <div className="wpinvoice-canvas-container">
                <div className={ canvasClasses } style={ canvasStyle }>
                    {/* Watermark Layer */}
                    { watermarkImage && (
                        <div className="wpinvoice-canvas-watermark" style={ watermarkStyle }>
                            <img src={ watermarkImage } alt={ __( 'Watermark', 'rockythemes-invoice-builder-for-woocommerce' ) } />
                        </div>
                    ) }

                    <DroppableSection
                        section="header"
                        label={ __( 'Header', 'rockythemes-invoice-builder-for-woocommerce' ) }
                        elements={ elements.header }
                        documentSettings={ settings }
                        orderData={ orderData }
                        isRealOrder={ isRealOrder }
                    />
                    <DroppableSection
                        section="content"
                        label={ __( 'Content', 'rockythemes-invoice-builder-for-woocommerce' ) }
                        elements={ elements.content }
                        documentSettings={ settings }
                        orderData={ orderData }
                        isRealOrder={ isRealOrder }
                    />
                    <DroppableSection
                        section="footer"
                        label={ __( 'Footer', 'rockythemes-invoice-builder-for-woocommerce' ) }
                        elements={ elements.footer }
                        documentSettings={ settings }
                        orderData={ orderData }
                        isRealOrder={ isRealOrder }
                    />
                </div>
            </div>
        </main>
    );
}
