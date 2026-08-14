/**
 * Navigator component.
 *
 * Displays a tree view of all elements in the document,
 * matching WordPress Full Site Editor's List View styling.
 * Supports drag & drop reordering via useDraggable/useDroppable.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useState, useCallback, useRef } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { useSelector, useDispatch } from 'react-redux';
import { useDraggable, useDroppable } from '@dnd-kit/core';
import {
	selectElement,
	selectSectionForEdit,
	selectColumnForEdit,
	moveElement,
	moveElementToSection,
	moveColumnElement,
	moveElementFromColumn,
	moveElementBetweenColumns,
} from '../store/templateSlice';
import { getElementLabel, getElementIcon, canPlaceInSection } from '../utils/elements';

/**
 * Section labels and icons.
 */
const SECTION_LABELS = {
	header: 'Header',
	content: 'Content',
	footer: 'Footer',
};

const SECTION_ICONS = {
	header: 'dashicons-arrow-up-alt',
	content: 'dashicons-media-default',
	footer: 'dashicons-arrow-down-alt',
};

/**
 * Indentation per nesting level (matches FSE: 24px).
 */
const INDENT_PER_LEVEL = 24;

/**
 * Draggable + droppable navigator tree item for a single element.
 *
 * Each item is both draggable (can be picked up) and droppable (can receive drops).
 * When something is dropped on an item, it inserts after that item's position.
 *
 * @param {Object}   props                  Component props.
 * @param {Object}   props.element          Element data.
 * @param {string}   props.section          Section name.
 * @param {number}   props.index            Element index within its container.
 * @param {string}   props.templateType     Template type.
 * @param {boolean}  props.isSelected       Whether this element is selected.
 * @param {number}   props.depth            Nesting depth.
 * @param {Function} props.onSelect         Click handler.
 * @param {boolean}  props.isColumnElement  Whether element is inside a column.
 * @param {string}   props.parentElementId  Parent columns element ID.
 * @param {number}   props.columnIndex      Column index within parent.
 * @return {JSX.Element} NavigatorItem component.
 */
function NavigatorItem( {
	element,
	section,
	index,
	templateType,
	isSelected,
	depth,
	onSelect,
	isColumnElement,
	parentElementId,
	columnIndex,
} ) {
	const [ isOpen, setIsOpen ] = useState( true );
	const isColumns = element.element_type === 'columns';
	const hasChildren = isColumns && element.settings?.columns?.length > 0;
	const icon = getElementIcon( element.element_type );
	const label = getElementLabel( element.element_type, templateType );

	// Drag data
	const dragData = {
		type: element.element_type,
		section,
		elementId: element.id,
		fromNavigator: true,
	};

	if ( isColumnElement ) {
		dragData.isColumnElement = true;
		dragData.parentElementId = parentElementId;
		dragData.columnIndex = columnIndex;
	}

	const { attributes, listeners, setNodeRef: setDragRef, isDragging } = useDraggable( {
		id: `nav-${ element.id }`,
		data: dragData,
	} );

	// Drop target data — dropping on this item inserts after it
	const dropData = {
		section,
		slotIndex: index + 1,
		navigatorDrop: true,
	};

	if ( isColumnElement ) {
		// Column children use isColumnSlot (not isSectionSlot) so handleDragEnd
		// routes them to column-specific code paths.
		dropData.isColumnSlot = true;
		dropData.parentElementId = parentElementId;
		dropData.columnIndex = columnIndex;
	} else {
		dropData.isSectionSlot = true;
	}

	const { isOver, setNodeRef: setDropRef } = useDroppable( {
		id: `nav-drop-${ element.id }`,
		data: dropData,
	} );

	// Combine drag + drop refs
	const combinedRef = useCallback( ( node ) => {
		setDragRef( node );
		setDropRef( node );
	}, [ setDragRef, setDropRef ] );

	const wrapperClasses = [
		'wpinvoice-navigator-item-wrapper',
		isDragging ? 'is-dragging' : '',
		isOver ? 'is-drop-target' : '',
	].filter( Boolean ).join( ' ' );

	const itemClasses = [
		'wpinvoice-navigator-item',
		isSelected ? 'is-selected' : '',
	].filter( Boolean ).join( ' ' );

	return (
		<div className={ wrapperClasses }>
			<div
				ref={ combinedRef }
				role="button"
				tabIndex={ 0 }
				className={ itemClasses }
				style={ { paddingLeft: `${ depth * INDENT_PER_LEVEL }px` } }
				onClick={ ( e ) => {
					e.stopPropagation();
					onSelect();
				} }
				onKeyDown={ ( e ) => {
					if ( e.key === 'Enter' || e.key === ' ' ) {
						e.preventDefault();
						onSelect();
					}
				} }
				{ ...attributes }
				{ ...listeners }
			>
				{ hasChildren ? (
					<span
						className={ `wpinvoice-navigator-toggle dashicons dashicons-arrow-${ isOpen ? 'down' : 'right' }-alt2` }
						onClick={ ( e ) => {
							e.stopPropagation();
							setIsOpen( ! isOpen );
						} }
					/>
				) : (
					<span className="wpinvoice-navigator-toggle-spacer" />
				) }
				<span className={ `wpinvoice-navigator-icon dashicons ${ icon }` } />
				<span className="wpinvoice-navigator-label">{ label }</span>
			</div>

			{ /* Drop indicator line — shown when something is dragged over this item */ }
			{ isOver && <div className="wpinvoice-navigator-drop-indicator" style={ { marginLeft: `${ depth * INDENT_PER_LEVEL }px` } } /> }

			{ hasChildren && isOpen && (
				<NavigatorColumns
					element={ element }
					section={ section }
					templateType={ templateType }
					depth={ depth + 1 }
				/>
			) }
		</div>
	);
}

/**
 * Single column within a Columns element — droppable target.
 *
 * @param {Object} props              Component props.
 * @param {Object} props.element      Parent Columns element.
 * @param {string} props.section      Section name.
 * @param {number} props.colIndex     Column index.
 * @param {string} props.templateType Template type.
 * @param {number} props.depth        Current depth.
 * @return {JSX.Element} NavigatorColumn component.
 */
function NavigatorColumn( { element, section, colIndex, templateType, depth } ) {
	const dispatch = useDispatch();
	const { selectedElementId, selectedColumnForEdit } = useSelector( ( state ) => state.template );

	const columnElements = element.settings.columns[ colIndex ] || [];
	const isColumnSelected = selectedColumnForEdit?.parentElementId === element.id &&
		selectedColumnForEdit?.columnIndex === colIndex;

	// Column header is a drop target — dropping here adds element to this column
	const { isOver, setNodeRef } = useDroppable( {
		id: `nav-col-${ element.id }-${ colIndex }`,
		data: {
			section,
			parentElementId: element.id,
			columnIndex: colIndex,
			isColumn: true,
			navigatorDrop: true,
		},
	} );

	return (
		<div className="wpinvoice-navigator-column-wrapper">
			<div
				ref={ setNodeRef }
				role="button"
				tabIndex={ 0 }
				className={ `wpinvoice-navigator-column${ isColumnSelected ? ' is-selected' : '' }` }
				style={ { paddingLeft: `${ depth * INDENT_PER_LEVEL }px` } }
				onClick={ ( e ) => {
					e.stopPropagation();
					dispatch( selectColumnForEdit( {
						parentElementId: element.id,
						columnIndex: colIndex,
						section,
					} ) );
				} }
				onKeyDown={ ( e ) => {
					if ( e.key === 'Enter' || e.key === ' ' ) {
						e.preventDefault();
						dispatch( selectColumnForEdit( {
							parentElementId: element.id,
							columnIndex: colIndex,
							section,
						} ) );
					}
				} }
			>
				<span className="wpinvoice-navigator-toggle-spacer" />
				<span className="wpinvoice-navigator-icon dashicons dashicons-columns" />
				<span className="wpinvoice-navigator-label">
					{ sprintf( __( 'Column %d', 'rockythemes-invoice-builder-for-woocommerce' ), colIndex + 1 ) }
				</span>
			</div>

			{ isOver && <div className="wpinvoice-navigator-drop-indicator" style={ { marginLeft: `${ depth * INDENT_PER_LEVEL }px` } } /> }

			{ columnElements.map( ( childElement, childIndex ) => {
				const isChildSelected = selectedElementId === childElement.id;
				return (
					<NavigatorItem
						key={ childElement.id }
						element={ childElement }
						section={ section }
						index={ childIndex }
						templateType={ templateType }
						isSelected={ isChildSelected }
						depth={ depth + 1 }
						isColumnElement={ true }
						parentElementId={ element.id }
						columnIndex={ colIndex }
						onSelect={ () => {
							dispatch( selectElement( {
								elementId: childElement.id,
								section,
								parentElementId: element.id,
								columnIndex: colIndex,
							} ) );
						} }
					/>
				);
			} ) }

			{ columnElements.length === 0 && (
				<div
					className="wpinvoice-navigator-empty"
					style={ { paddingLeft: `${ ( depth + 1 ) * INDENT_PER_LEVEL }px` } }
				>
					{ __( 'Empty', 'rockythemes-invoice-builder-for-woocommerce' ) }
				</div>
			) }
		</div>
	);
}

/**
 * Render columns and their children.
 *
 * @param {Object} props              Component props.
 * @param {Object} props.element      Columns element.
 * @param {string} props.section      Section name.
 * @param {string} props.templateType Template type.
 * @param {number} props.depth        Current depth.
 * @return {JSX.Element} NavigatorColumns component.
 */
function NavigatorColumns( { element, section, templateType, depth } ) {
	const columnCount = element.settings?.columnCount || element.settings?.columns?.length || 2;

	return (
		<div className="wpinvoice-navigator-columns">
			{ element.settings.columns.slice( 0, columnCount ).map( ( columnElements, colIndex ) => (
				<NavigatorColumn
					key={ colIndex }
					element={ element }
					section={ section }
					colIndex={ colIndex }
					templateType={ templateType }
					depth={ depth }
				/>
			) ) }
		</div>
	);
}

/**
 * Section header that also serves as a drop target for position 0.
 *
 * @param {Object}   props               Component props.
 * @param {string}   props.section       Section name.
 * @param {boolean}  props.isSectionSelected Whether section is selected.
 * @param {boolean}  props.isOpen        Whether section is expanded.
 * @param {number}   props.count         Number of elements in section.
 * @param {Function} props.onToggle      Toggle expand/collapse.
 * @param {Function} props.onSelect      Select section.
 * @return {JSX.Element} SectionHeader component.
 */
function SectionHeader( { section, isSectionSelected, isOpen, count, onToggle, onSelect } ) {
	const { isOver, setNodeRef } = useDroppable( {
		id: `nav-section-${ section }`,
		data: {
			section,
			slotIndex: 0,
			isSectionSlot: true,
			navigatorDrop: true,
		},
	} );

	return (
		<div ref={ setNodeRef }>
			<button
				type="button"
				className={ `wpinvoice-navigator-section-header${ isSectionSelected ? ' is-selected' : '' }` }
				onClick={ ( e ) => {
					e.stopPropagation();
					onSelect();
				} }
			>
				<span
					className={ `wpinvoice-navigator-toggle dashicons dashicons-arrow-${ isOpen ? 'down' : 'right' }-alt2` }
					onClick={ ( e ) => {
						e.stopPropagation();
						onToggle();
					} }
				/>
				<span className={ `wpinvoice-navigator-icon dashicons ${ SECTION_ICONS[ section ] }` } />
				<span className="wpinvoice-navigator-label">
					{ __( SECTION_LABELS[ section ], 'rockythemes-invoice-builder-for-woocommerce' ) }
				</span>
				<span className="wpinvoice-navigator-count">
					{ count }
				</span>
			</button>
			{ isOver && <div className="wpinvoice-navigator-drop-indicator" /> }
		</div>
	);
}

/**
 * Navigator component.
 *
 * @return {JSX.Element} Navigator component.
 */
export default function Navigator() {
	const dispatch = useDispatch();
	const {
		elements,
		selectedElementId,
		selectedSectionForEdit,
	} = useSelector( ( state ) => state.template );
	const templateType = window.wpinvoiceProEditor?.templateType || 'invoice';

	const [ openSections, setOpenSections ] = useState( {
		header: true,
		content: true,
		footer: true,
	} );

	const toggleSection = ( section ) => {
		setOpenSections( ( prev ) => ( {
			...prev,
			[ section ]: ! prev[ section ],
		} ) );
	};

	const sections = [ 'header', 'content', 'footer' ];

	return (
		<div className="wpinvoice-navigator">
			{ sections.map( ( section ) => {
				const sectionElements = elements[ section ] || [];
				const isSectionSelected = selectedSectionForEdit === section;

				return (
					<div key={ section } className="wpinvoice-navigator-section">
						<SectionHeader
							section={ section }
							isSectionSelected={ isSectionSelected }
							isOpen={ openSections[ section ] }
							count={ sectionElements.length }
							onToggle={ () => toggleSection( section ) }
							onSelect={ () => dispatch( selectSectionForEdit( section ) ) }
						/>

						{ openSections[ section ] && (
							<div className="wpinvoice-navigator-section-body">
								{ sectionElements.length === 0 ? (
									<div
										className="wpinvoice-navigator-empty"
										style={ { paddingLeft: `${ INDENT_PER_LEVEL }px` } }
									>
										{ __( 'No elements', 'rockythemes-invoice-builder-for-woocommerce' ) }
									</div>
								) : (
									sectionElements.map( ( element, index ) => {
										const isSelected = selectedElementId === element.id;
										return (
											<NavigatorItem
												key={ element.id }
												element={ element }
												section={ section }
												index={ index }
												templateType={ templateType }
												isSelected={ isSelected }
												depth={ 1 }
												onSelect={ () => {
													dispatch( selectElement( {
														elementId: element.id,
														section,
													} ) );
												} }
											/>
										);
									} )
								) }
							</div>
						) }
					</div>
				);
			} ) }
		</div>
	);
}
