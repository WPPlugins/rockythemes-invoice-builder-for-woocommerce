/**
 * Template Redux slice: elements, selection, history and saving.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { createSlice, createAsyncThunk } from '@reduxjs/toolkit';
import apiFetch from '@wordpress/api-fetch';
import { filterElementsByType } from '../utils/templateHelpers';

/**
 * Available zoom levels.
 */
export const ZOOM_LEVELS = [ 50, 75, 100, 125, 150, 200 ];

/**
 * Maximum history size for undo/redo.
 */
const MAX_HISTORY_SIZE = 20;

/**
 * Initial state for the template.
 */
const initialState = {
    // Template data
    template: null,
    elements: {
        header: [],
        content: [],
        footer: [],
    },

    // UI state
    isLoading: true,
    isSaving: false,
    error: null,
    hasUnsavedChanges: false,

    // Selection state
    selectedElementId: null,
    selectedSection: null,
    selectedParentElementId: null,
    selectedColumnIndex: null,
    selectedSectionForEdit: null, // 'header' | 'content' | 'footer' when section is selected for editing
    selectedColumnForEdit: null, // { parentElementId, columnIndex } when column is selected for editing

    draggedElement: null,

    zoomLevel: 100,

    // Undo/redo history: snapshots of elements.
    history: [],
    historyIndex: -1,
    canUndo: false,
    canRedo: false,

    // Preview mode (clean view, no guides)
    isPreviewMode: false,

    // Preview order state
    previewOrder: null,
    previewOrderFailed: false,
    previewOrdersList: [],
    isLoadingOrders: false,
};

/**
 * Deep clone elements for history snapshot.
 *
 * @param {Object} elements Elements object.
 * @return {Object} Cloned elements.
 */
const cloneElements = ( elements ) => {
    return JSON.parse( JSON.stringify( elements ) );
};

/**
 * Save current elements state to history.
 *
 * @param {Object} state Current state.
 */
const saveToHistory = ( state ) => {
    // A new change discards the redo states.
    const newHistory = state.history.slice( 0, state.historyIndex + 1 );

    newHistory.push( cloneElements( state.elements ) );

    if ( newHistory.length > MAX_HISTORY_SIZE ) {
        newHistory.shift();
    }

    state.history = newHistory;
    state.historyIndex = newHistory.length - 1;
    state.canUndo = state.historyIndex > 0;
    state.canRedo = false;
};

/**
 * Fetch template from API.
 */
export const fetchTemplate = createAsyncThunk(
    'template/fetchTemplate',
    async ( templateId, { rejectWithValue } ) => {
        try {
            const response = await apiFetch( {
                path: `/wpinvoice/v1/templates/${ templateId }`,
                method: 'GET',
            } );
            return response;
        } catch ( error ) {
            return rejectWithValue( error.message || 'Failed to load template.' );
        }
    }
);

/**
 * Save template to API.
 */
export const saveTemplate = createAsyncThunk(
    'template/saveTemplate',
    async ( _, { getState, rejectWithValue } ) => {
        const state = getState().template;
        const { template, elements } = state;

        if ( ! template?.id ) {
            return rejectWithValue( 'No template to save.' );
        }

        try {
            const response = await apiFetch( {
                path: `/wpinvoice/v1/templates/${ template.id }`,
                method: 'PUT',
                data: {
                    name: template.name,
                    type: template.type,
                    orientation: template.orientation,
                    settings: template.settings,
                    elements: [
                        ...elements.header.map( ( el, i ) => ( { ...el, section: 'header', position: i } ) ),
                        ...elements.content.map( ( el, i ) => ( { ...el, section: 'content', position: i } ) ),
                        ...elements.footer.map( ( el, i ) => ( { ...el, section: 'footer', position: i } ) ),
                    ],
                },
            } );
            return response;
        } catch ( error ) {
            return rejectWithValue( error.message || 'Failed to save template.' );
        }
    }
);

/**
 * Fetch orders list for preview selector.
 */
export const fetchOrders = createAsyncThunk(
    'template/fetchOrders',
    async ( _, { rejectWithValue } ) => {
        try {
            const response = await apiFetch( {
                path: '/wpinvoice/v1/orders?limit=20',
                method: 'GET',
            } );
            return response;
        } catch ( error ) {
            return rejectWithValue( error.message || 'Failed to load orders.' );
        }
    }
);

/**
 * Fetch single order data for preview.
 */
export const fetchOrderForPreview = createAsyncThunk(
    'template/fetchOrderForPreview',
    async ( orderId, { rejectWithValue } ) => {
        try {
            const response = await apiFetch( {
                path: `/wpinvoice/v1/orders/${ orderId }`,
                method: 'GET',
            } );
            return response;
        } catch ( error ) {
            return rejectWithValue( error.message || 'Failed to load order.' );
        }
    }
);

/**
 * Generate unique element ID.
 *
 * @return {string} Unique ID.
 */
const generateElementId = () => {
    return `element-${ Date.now() }-${ Math.random().toString( 36 ).substr( 2, 9 ) }`;
};

/**
 * Template slice.
 */
const templateSlice = createSlice( {
    name: 'template',
    initialState,
    reducers: {
        /**
         * Set dragged element.
         */
        setDraggedElement: ( state, action ) => {
            state.draggedElement = action.payload;
        },

        /**
         * Select an element.
         */
        selectElement: ( state, action ) => {
            state.selectedElementId = action.payload.elementId;
            state.selectedSection = action.payload.section;
            state.selectedParentElementId = action.payload.parentElementId || null;
            state.selectedColumnIndex = action.payload.columnIndex ?? null;
            state.selectedColumnForEdit = null;
            state.selectedSectionForEdit = null;
        },

        /**
         * Deselect element.
         */
        deselectElement: ( state ) => {
            state.selectedElementId = null;
            state.selectedSection = null;
            state.selectedParentElementId = null;
            state.selectedColumnIndex = null;
            state.selectedSectionForEdit = null;
            state.selectedColumnForEdit = null;
        },

        /**
         * Select a section for editing its properties.
         */
        selectSectionForEdit: ( state, action ) => {
            state.selectedSectionForEdit = action.payload; // 'header', 'content', or 'footer'
            state.selectedElementId = null;
            state.selectedSection = null;
            state.selectedParentElementId = null;
            state.selectedColumnIndex = null;
            state.selectedColumnForEdit = null;
        },

        /**
         * Select a column for editing its properties.
         */
        selectColumnForEdit: ( state, action ) => {
            const { parentElementId, columnIndex, section } = action.payload;
            state.selectedColumnForEdit = { parentElementId, columnIndex };
            state.selectedSection = section;
            state.selectedElementId = null;
            state.selectedParentElementId = null;
            state.selectedColumnIndex = null;
            state.selectedSectionForEdit = null;
        },

        /**
         * Update settings for a specific column.
         */
        updateColumnSettings: ( state, action ) => {
            const { section, parentElementId, columnIndex, settings } = action.payload;

            const parentElement = state.elements[ section ].find(
                ( el ) => el.id === parentElementId
            );

            if ( ! parentElement || parentElement.element_type !== 'columns' ) {
                return;
            }

            saveToHistory( state );

            if ( ! parentElement.settings.columnSettings ) {
                parentElement.settings.columnSettings = Array(
                    parentElement.settings.columnCount || 2
                ).fill( null ).map( () => ( {
                    padding: { top: 0, right: 0, bottom: 0, left: 0 },
                    backgroundColor: '',
                    backgroundImage: '',
                    backgroundPosition: 'center center',
                } ) );
            }

            parentElement.settings.columnSettings[ columnIndex ] = {
                ...( parentElement.settings.columnSettings[ columnIndex ] || {} ),
                ...settings,
            };

            state.hasUnsavedChanges = true;
        },

        /**
         * Update column settings without a history entry, e.g. during a color picker drag.
         */
        updateColumnSettingsSilent: ( state, action ) => {
            const { section, parentElementId, columnIndex, settings } = action.payload;

            const parentElement = state.elements[ section ].find(
                ( el ) => el.id === parentElementId
            );

            if ( ! parentElement || parentElement.element_type !== 'columns' ) {
                return;
            }

            if ( ! parentElement.settings.columnSettings ) {
                parentElement.settings.columnSettings = Array(
                    parentElement.settings.columnCount || 2
                ).fill( null ).map( () => ( {
                    padding: { top: 0, right: 0, bottom: 0, left: 0 },
                    backgroundColor: '',
                    backgroundImage: '',
                    backgroundPosition: 'center center',
                } ) );
            }

            parentElement.settings.columnSettings[ columnIndex ] = {
                ...( parentElement.settings.columnSettings[ columnIndex ] || {} ),
                ...settings,
            };

            state.hasUnsavedChanges = true;
        },

        /**
         * Add element to section.
         */
        addElement: ( state, action ) => {
            saveToHistory( state );

            const { section, elementType, position, settings = {} } = action.payload;

            const newElement = {
                id: generateElementId(),
                element_type: elementType,
                settings,
            };

            if ( typeof position === 'number' ) {
                state.elements[ section ].splice( position, 0, newElement );
            } else {
                state.elements[ section ].push( newElement );
            }

            state.hasUnsavedChanges = true;
            state.selectedElementId = newElement.id;
            state.selectedSection = section;
        },

        /**
         * Update element settings.
         */
        updateElement: ( state, action ) => {
            const { elementId, section, settings } = action.payload;

            const element = state.elements[ section ].find( ( el ) => el.id === elementId );
            if ( element ) {
                saveToHistory( state );

                element.settings = { ...element.settings, ...settings };
                state.hasUnsavedChanges = true;
            }
        },

        /**
         * Update element settings without a history entry, e.g. during a slider drag.
         */
        updateElementSilent: ( state, action ) => {
            const { elementId, section, settings } = action.payload;

            const element = state.elements[ section ].find( ( el ) => el.id === elementId );
            if ( element ) {
                element.settings = { ...element.settings, ...settings };
                state.hasUnsavedChanges = true;
            }
        },

        /**
         * Delete element.
         */
        deleteElement: ( state, action ) => {
            saveToHistory( state );

            const { elementId, section } = action.payload;

            state.elements[ section ] = state.elements[ section ].filter(
                ( el ) => el.id !== elementId
            );

            if ( state.selectedElementId === elementId ) {
                state.selectedElementId = null;
                state.selectedSection = null;
            }

            state.hasUnsavedChanges = true;
        },

        /**
         * Clone element.
         */
        cloneElement: ( state, action ) => {
            const { elementId, section } = action.payload;
            const element = state.elements[ section ].find( ( el ) => el.id === elementId );

            if ( element ) {
                saveToHistory( state );

                const clonedElement = {
                    ...JSON.parse( JSON.stringify( element ) ),
                    id: `element_${ Date.now() }_${ Math.random().toString( 36 ).substr( 2, 9 ) }`,
                };

                const index = state.elements[ section ].findIndex( ( el ) => el.id === elementId );
                state.elements[ section ].splice( index + 1, 0, clonedElement );

                state.selectedElementId = clonedElement.id;
                state.selectedSection = section;

                state.hasUnsavedChanges = true;
            }
        },

        /**
         * Move element within section.
         */
        moveElement: ( state, action ) => {
            saveToHistory( state );

            const { section, fromIndex, toIndex } = action.payload;

            const elements = state.elements[ section ];
            const [ movedElement ] = elements.splice( fromIndex, 1 );
            elements.splice( toIndex, 0, movedElement );

            state.hasUnsavedChanges = true;
        },

        /**
         * Move element to different section.
         */
        moveElementToSection: ( state, action ) => {
            const { elementId, fromSection, toSection, toIndex } = action.payload;

            const elementIndex = state.elements[ fromSection ].findIndex(
                ( el ) => el.id === elementId
            );

            if ( elementIndex === -1 ) {
                return;
            }

            saveToHistory( state );

            const [ element ] = state.elements[ fromSection ].splice( elementIndex, 1 );
            state.elements[ toSection ].splice( toIndex, 0, element );

            state.selectedSection = toSection;
            state.hasUnsavedChanges = true;
        },

        /**
         * Add element to a column within a Columns element.
         */
        addElementToColumn: ( state, action ) => {
            const { section, parentElementId, columnIndex, elementType, position, settings = {} } = action.payload;

            const parentElement = state.elements[ section ].find(
                ( el ) => el.id === parentElementId
            );

            if ( ! parentElement || parentElement.element_type !== 'columns' ) {
                return;
            }

            saveToHistory( state );

            if ( ! parentElement.settings.columns ) {
                parentElement.settings.columns = Array( parentElement.settings.columnCount || 2 ).fill( [] );
            }

            const newElement = {
                id: generateElementId(),
                element_type: elementType,
                settings,
            };

            if ( typeof position === 'number' ) {
                parentElement.settings.columns[ columnIndex ].splice( position, 0, newElement );
            } else {
                parentElement.settings.columns[ columnIndex ].push( newElement );
            }

            state.hasUnsavedChanges = true;
            state.selectedElementId = newElement.id;
            state.selectedSection = section;
        },

        /**
         * Update element within a column.
         */
        updateColumnElement: ( state, action ) => {
            const { section, parentElementId, columnIndex, elementId, settings } = action.payload;

            const parentElement = state.elements[ section ].find(
                ( el ) => el.id === parentElementId
            );

            if ( ! parentElement || ! parentElement.settings.columns ) {
                return;
            }

            const element = parentElement.settings.columns[ columnIndex ]?.find(
                ( el ) => el.id === elementId
            );

            if ( element ) {
                saveToHistory( state );

                element.settings = { ...element.settings, ...settings };
                state.hasUnsavedChanges = true;
            }
        },

        /**
         * Update a column element without a history entry, e.g. during a slider drag.
         */
        updateColumnElementSilent: ( state, action ) => {
            const { section, parentElementId, columnIndex, elementId, settings } = action.payload;

            const parentElement = state.elements[ section ].find(
                ( el ) => el.id === parentElementId
            );

            if ( ! parentElement || ! parentElement.settings.columns ) {
                return;
            }

            const element = parentElement.settings.columns[ columnIndex ]?.find(
                ( el ) => el.id === elementId
            );

            if ( element ) {
                element.settings = { ...element.settings, ...settings };
                state.hasUnsavedChanges = true;
            }
        },

        /**
         * Delete element from a column.
         */
        deleteColumnElement: ( state, action ) => {
            const { section, parentElementId, columnIndex, elementId } = action.payload;

            const parentElement = state.elements[ section ].find(
                ( el ) => el.id === parentElementId
            );

            if ( ! parentElement || ! parentElement.settings.columns ) {
                return;
            }

            saveToHistory( state );

            parentElement.settings.columns[ columnIndex ] = parentElement.settings.columns[ columnIndex ].filter(
                ( el ) => el.id !== elementId
            );

            if ( state.selectedElementId === elementId ) {
                state.selectedElementId = null;
                state.selectedSection = null;
            }

            state.hasUnsavedChanges = true;
        },

        /**
         * Clone element within a column.
         */
        cloneColumnElement: ( state, action ) => {
            const { section, parentElementId, columnIndex, elementId } = action.payload;

            const parentElement = state.elements[ section ].find(
                ( el ) => el.id === parentElementId
            );

            if ( ! parentElement || ! parentElement.settings.columns ) {
                return;
            }

            const element = parentElement.settings.columns[ columnIndex ]?.find(
                ( el ) => el.id === elementId
            );

            if ( element ) {
                saveToHistory( state );

                const clonedElement = {
                    ...JSON.parse( JSON.stringify( element ) ),
                    id: `element_${ Date.now() }_${ Math.random().toString( 36 ).substr( 2, 9 ) }`,
                };

                const index = parentElement.settings.columns[ columnIndex ].findIndex( ( el ) => el.id === elementId );
                parentElement.settings.columns[ columnIndex ].splice( index + 1, 0, clonedElement );

                state.selectedElementId = clonedElement.id;
                state.selectedSection = section;
                state.selectedParentElementId = parentElementId;
                state.selectedColumnIndex = columnIndex;

                state.hasUnsavedChanges = true;
            }
        },

        /**
         * Move element within columns (reorder or between columns).
         */
        moveColumnElement: ( state, action ) => {
            const { section, parentElementId, fromColumnIndex, toColumnIndex, fromIndex, toIndex } = action.payload;

            const parentElement = state.elements[ section ].find(
                ( el ) => el.id === parentElementId
            );

            if ( ! parentElement || ! parentElement.settings.columns ) {
                return;
            }

            saveToHistory( state );

            const [ movedElement ] = parentElement.settings.columns[ fromColumnIndex ].splice( fromIndex, 1 );
            parentElement.settings.columns[ toColumnIndex ].splice( toIndex, 0, movedElement );

            state.hasUnsavedChanges = true;
        },

        /**
         * Move element from section to a column within a Columns element.
         */
        moveElementToColumn: ( state, action ) => {
            const { elementId, fromSection, toSection, parentElementId, columnIndex, position } = action.payload;

            const elementIndex = state.elements[ fromSection ].findIndex(
                ( el ) => el.id === elementId
            );

            if ( elementIndex === -1 ) {
                return;
            }

            // Validate the parent before saving history, so a rejected move adds no entry.
            const parentElement = state.elements[ toSection ].find(
                ( el ) => el.id === parentElementId
            );

            if ( ! parentElement || parentElement.element_type !== 'columns' ) {
                return;
            }

            saveToHistory( state );

            const [ element ] = state.elements[ fromSection ].splice( elementIndex, 1 );

            if ( ! parentElement.settings.columns ) {
                parentElement.settings.columns = Array( parentElement.settings.columnCount || 2 ).fill( null ).map( () => [] );
            }

            if ( ! parentElement.settings.columns[ columnIndex ] ) {
                parentElement.settings.columns[ columnIndex ] = [];
            }

            if ( position !== undefined && position >= 0 && position < parentElement.settings.columns[ columnIndex ].length ) {
                parentElement.settings.columns[ columnIndex ].splice( position, 0, element );
            } else {
                parentElement.settings.columns[ columnIndex ].push( element );
            }

            state.selectedElementId = element.id;
            state.selectedSection = toSection;
            state.hasUnsavedChanges = true;
        },

        /**
         * Move element from a column back to a section.
         */
        moveElementFromColumn: ( state, action ) => {
            const { elementId, fromSection, fromParentElementId, fromColumnIndex, toSection, toIndex } = action.payload;

            const parentElement = state.elements[ fromSection ].find( el => el.id === fromParentElementId );
            if ( ! parentElement || ! parentElement.settings?.columns ) {
                return;
            }

            const column = parentElement.settings.columns[ fromColumnIndex ];
            if ( ! column ) {
                return;
            }

            const elementIndex = column.findIndex( el => el.id === elementId );
            if ( elementIndex === -1 ) {
                return;
            }

            saveToHistory( state );

            const [ element ] = column.splice( elementIndex, 1 );

            const targetIndex = toIndex !== undefined ? toIndex : state.elements[ toSection ].length;
            state.elements[ toSection ].splice( targetIndex, 0, element );

            state.selectedElementId = element.id;
            state.selectedSection = toSection;
            state.selectedParentElementId = null;
            state.selectedColumnIndex = null;
            state.hasUnsavedChanges = true;
        },

        /**
         * Move element between different Columns elements.
         */
        moveElementBetweenColumns: ( state, action ) => {
            const { elementId, fromSection, fromParentId, fromColumnIndex, toSection, toParentId, toColumnIndex, toIndex } = action.payload;

            const fromParent = state.elements[ fromSection ].find( el => el.id === fromParentId );
            if ( ! fromParent || ! fromParent.settings?.columns ) {
                return;
            }

            const fromColumn = fromParent.settings.columns[ fromColumnIndex ];
            if ( ! fromColumn ) {
                return;
            }

            const elementIndex = fromColumn.findIndex( el => el.id === elementId );
            if ( elementIndex === -1 ) {
                return;
            }

            const toParent = state.elements[ toSection ].find( el => el.id === toParentId );
            if ( ! toParent || ! toParent.settings?.columns ) {
                return;
            }

            if ( ! toParent.settings.columns[ toColumnIndex ] ) {
                toParent.settings.columns[ toColumnIndex ] = [];
            }

            saveToHistory( state );

            const [ element ] = fromColumn.splice( elementIndex, 1 );

            const toColumn = toParent.settings.columns[ toColumnIndex ];
            const insertIndex = toIndex !== undefined ? toIndex : toColumn.length;
            toColumn.splice( insertIndex, 0, element );

            state.selectedElementId = element.id;
            state.selectedSection = toSection;
            state.selectedParentElementId = toParentId;
            state.selectedColumnIndex = toColumnIndex;
            state.hasUnsavedChanges = true;
        },

        /**
         * Update template settings.
         */
        updateTemplateSettings: ( state, action ) => {
            if ( state.template ) {
                saveToHistory( state );
                state.template = { ...state.template, ...action.payload };
                state.hasUnsavedChanges = true;
            }
        },

        /**
         * Update template settings without a history entry, e.g. during a color picker drag.
         */
        updateTemplateSettingsSilent: ( state, action ) => {
            if ( state.template ) {
                state.template = { ...state.template, ...action.payload };
                state.hasUnsavedChanges = true;
            }
        },

        /**
         * Commit the current state to history once a color picker or slider drag ends.
         */
        commitToHistory: ( state ) => {
            saveToHistory( state );
        },

        /**
         * Clear unsaved changes flag.
         */
        clearUnsavedChanges: ( state ) => {
            state.hasUnsavedChanges = false;
        },

        /**
         * Set zoom level.
         */
        setZoomLevel: ( state, action ) => {
            state.zoomLevel = action.payload;
        },

        /**
         * Zoom in to next level.
         */
        zoomIn: ( state ) => {
            const currentIndex = ZOOM_LEVELS.indexOf( state.zoomLevel );
            if ( currentIndex < ZOOM_LEVELS.length - 1 ) {
                state.zoomLevel = ZOOM_LEVELS[ currentIndex + 1 ];
            }
        },

        /**
         * Zoom out to previous level.
         */
        zoomOut: ( state ) => {
            const currentIndex = ZOOM_LEVELS.indexOf( state.zoomLevel );
            if ( currentIndex > 0 ) {
                state.zoomLevel = ZOOM_LEVELS[ currentIndex - 1 ];
            }
        },

        /**
         * Reset zoom to 100%.
         */
        resetZoom: ( state ) => {
            state.zoomLevel = 100;
        },

        /**
         * Undo last action.
         */
        undo: ( state ) => {
            if ( state.historyIndex > 0 ) {
                state.historyIndex -= 1;
                state.elements = cloneElements( state.history[ state.historyIndex ] );
                state.canUndo = state.historyIndex > 0;
                state.canRedo = true;
                state.hasUnsavedChanges = true;

                // Deselect element since it may no longer exist
                state.selectedElementId = null;
                state.selectedSection = null;
                state.selectedParentElementId = null;
                state.selectedColumnIndex = null;
            }
        },

        /**
         * Redo previously undone action.
         */
        redo: ( state ) => {
            if ( state.historyIndex < state.history.length - 1 ) {
                state.historyIndex += 1;
                state.elements = cloneElements( state.history[ state.historyIndex ] );
                state.canUndo = true;
                state.canRedo = state.historyIndex < state.history.length - 1;
                state.hasUnsavedChanges = true;

                // Deselect element since it may no longer exist
                state.selectedElementId = null;
                state.selectedSection = null;
                state.selectedParentElementId = null;
                state.selectedColumnIndex = null;
            }
        },

        /**
         * Toggle preview mode (clean view without guides).
         */
        togglePreviewMode: ( state ) => {
            state.isPreviewMode = ! state.isPreviewMode;
            if ( state.isPreviewMode ) {
                state.selectedElementId = null;
                state.selectedSection = null;
                state.selectedSectionForEdit = null;
                state.selectedColumnForEdit = null;
            }
        },

        /**
         * Clear preview order selection.
         */
        clearPreviewOrder: ( state ) => {
            state.previewOrder = null;
        },

        /**
         * Load imported template data (replace current template content).
         */
        loadTemplate: ( state, action ) => {
            saveToHistory( state );

            const importedData = action.payload;

            if ( state.template ) {
                if ( importedData.name ) {
                    state.template.name = importedData.name;
                }
                /*
                 * Replace the settings, never merge: keys the import omits fall back to renderer
                 * defaults instead of keeping the previous template's values.
                 */
                state.template.settings = importedData.settings ? { ...importedData.settings } : {};
                if ( importedData.orientation ) {
                    state.template.orientation = importedData.orientation;
                }
            }

            if ( importedData.elements ) {
                state.elements = {
                    header: importedData.elements.header || [],
                    content: importedData.elements.content || [],
                    footer: importedData.elements.footer || [],
                };
            }

            state.selectedElementId = null;
            state.selectedSection = null;
            state.selectedParentElementId = null;
            state.selectedColumnIndex = null;

            state.hasUnsavedChanges = true;
        },
    },
    extraReducers: ( builder ) => {
        builder
            .addCase( fetchTemplate.pending, ( state ) => {
                state.isLoading = true;
                state.error = null;
            } )
            .addCase( fetchTemplate.fulfilled, ( state, action ) => {
                state.isLoading = false;

                // The payload is the template itself, not nested under .template.
                const templateData = action.payload;
                const elements = templateData.elements || [];

                // Store template without elements array
                state.template = {
                    id: templateData.id,
                    name: templateData.name,
                    type: templateData.type,
                    orientation: templateData.orientation,
                    is_default: templateData.is_default,
                    settings: templateData.settings || {},
                    created_at: templateData.created_at,
                    updated_at: templateData.updated_at,
                    // Also store margin settings at template level for easier access
                    marginTop: templateData.settings?.marginTop ?? 20,
                    marginRight: templateData.settings?.marginRight ?? 20,
                    marginBottom: templateData.settings?.marginBottom ?? 20,
                    marginLeft: templateData.settings?.marginLeft ?? 20,
                };

                state.elements = {
                    header: elements
                        .filter( ( el ) => el.section === 'header' )
                        .sort( ( a, b ) => a.position - b.position )
                        .map( ( el ) => ( {
                            id: el.id?.toString() || generateElementId(),
                            element_type: el.element_type,
                            settings: el.settings || {},
                        } ) ),
                    content: elements
                        .filter( ( el ) => el.section === 'content' )
                        .sort( ( a, b ) => a.position - b.position )
                        .map( ( el ) => ( {
                            id: el.id?.toString() || generateElementId(),
                            element_type: el.element_type,
                            settings: el.settings || {},
                        } ) ),
                    footer: elements
                        .filter( ( el ) => el.section === 'footer' )
                        .sort( ( a, b ) => a.position - b.position )
                        .map( ( el ) => ( {
                            id: el.id?.toString() || generateElementId(),
                            element_type: el.element_type,
                            settings: el.settings || {},
                        } ) ),
                };

                /*
                 * Drop elements the schema disallows for this document type, nested ones included,
                 * so the canvas matches the output and the next save cleans storage.
                 */
                state.elements = filterElementsByType( state.elements, templateData.type );

                state.history = [ cloneElements( state.elements ) ];
                state.historyIndex = 0;
                state.canUndo = false;
                state.canRedo = false;
            } )
            .addCase( fetchTemplate.rejected, ( state, action ) => {
                state.isLoading = false;
                state.error = action.payload;
            } )

            .addCase( saveTemplate.pending, ( state ) => {
                state.isSaving = true;
            } )
            .addCase( saveTemplate.fulfilled, ( state ) => {
                state.isSaving = false;
                state.hasUnsavedChanges = false;
            } )
            .addCase( saveTemplate.rejected, ( state, action ) => {
                state.isSaving = false;
                state.error = action.payload;
            } )

            .addCase( fetchOrders.pending, ( state ) => {
                state.isLoadingOrders = true;
            } )
            .addCase( fetchOrders.fulfilled, ( state, action ) => {
                state.isLoadingOrders = false;
                state.previewOrdersList = action.payload;
            } )
            .addCase( fetchOrders.rejected, ( state ) => {
                state.isLoadingOrders = false;
                state.previewOrdersList = [];
            } )

            .addCase( fetchOrderForPreview.pending, ( state ) => {
                state.isLoadingOrders = true;
                state.previewOrderFailed = false;
            } )
            .addCase( fetchOrderForPreview.fulfilled, ( state, action ) => {
                state.isLoadingOrders = false;
                state.previewOrder = action.payload;
                state.previewOrderFailed = false;
            } )
            .addCase( fetchOrderForPreview.rejected, ( state ) => {
                state.isLoadingOrders = false;
                state.previewOrder = null;
                state.previewOrderFailed = true;
            } );
    },
} );

export const {
    setDraggedElement,
    selectElement,
    deselectElement,
    selectSectionForEdit,
    selectColumnForEdit,
    updateColumnSettings,
    updateColumnSettingsSilent,
    addElement,
    updateElement,
    updateElementSilent,
    deleteElement,
    cloneElement,
    moveElement,
    moveElementToSection,
    addElementToColumn,
    updateColumnElement,
    updateColumnElementSilent,
    deleteColumnElement,
    cloneColumnElement,
    moveColumnElement,
    moveElementToColumn,
    moveElementFromColumn,
    moveElementBetweenColumns,
    updateTemplateSettings,
    updateTemplateSettingsSilent,
    commitToHistory,
    clearUnsavedChanges,
    setZoomLevel,
    zoomIn,
    zoomOut,
    resetZoom,
    undo,
    redo,
    clearPreviewOrder,
    togglePreviewMode,
    loadTemplate,
} = templateSlice.actions;

export default templateSlice.reducer;
