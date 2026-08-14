/**
 * Element Renderer Orchestrator.
 *
 * Unified rendering function for all element types.
 * Used by both Canvas (editor) and PreviewModal.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { getElementRenderer, applyInheritance } from './schemaLoader';
import { RENDERERS } from '../components/elements';
import { SAMPLE_ORDER } from './styleHelpers';

/**
 * Render an element using the unified renderer system.
 *
 * @param {Object} element              Element data { element_type, settings, id }.
 * @param {Object} context              Rendering context.
 * @param {Object} context.orderData    Order data for variable replacement.
 * @param {Object} context.documentSettings Document settings for inheritance.
 * @param {string} context.mode         Render mode: 'canvas' or 'preview'.
 * @param {boolean} context.isRealOrder Whether orderData is a real order (not sample).
 * @return {JSX.Element|null} Rendered element or null.
 */
export function renderElement( element, context = {} ) {
	if ( ! element || ! element.element_type ) {
		return null;
	}

	const { element_type, settings = {} } = element;
	const {
		orderData = null,
		documentSettings = {},
		mode = 'preview',
		isRealOrder = false,
	} = context;

	// Get renderer name from schema
	const rendererName = getElementRenderer( element_type );
	const RendererComponent = RENDERERS[ rendererName ];

	if ( ! RendererComponent ) {
		// eslint-disable-next-line no-console
		console.warn( `Unknown renderer: ${ rendererName } for element type: ${ element_type }` );
		return null;
	}

	// Apply settings inheritance from document settings
	const effectiveSettings = applyInheritance( settings, element_type, documentSettings );

	// Render the element
	return (
		<RendererComponent
			settings={ effectiveSettings }
			orderData={ orderData }
			documentSettings={ documentSettings }
			elementType={ element_type }
			mode={ mode }
			isRealOrder={ isRealOrder }
		/>
	);
}

/**
 * Render a section (header, content, footer) with all its elements.
 *
 * @param {Array}  elements         Array of elements in the section.
 * @param {Object} context          Rendering context.
 * @param {string} context.section  Section name (for styling).
 * @return {JSX.Element} Rendered section.
 */
export function renderSection( elements, context = {} ) {
	const { section = 'content', ...restContext } = context;

	if ( ! elements || ! elements.length ) {
		return null;
	}

	return (
		<>
			{ elements.map( ( element ) => (
				<div key={ element.id }>
					{ renderElement( element, restContext ) }
				</div>
			) ) }
		</>
	);
}

/**
 * Get the order data to use, falling back to sample data.
 *
 * @param {Object|null} orderData Real order data or null.
 * @return {Object} Order data (real or sample).
 */
export function getEffectiveOrderData( orderData ) {
	return orderData || SAMPLE_ORDER;
}

/**
 * Create a rendering context object.
 *
 * @param {Object} options              Context options.
 * @param {Object} options.orderData    Order data.
 * @param {Object} options.documentSettings Template document settings.
 * @param {string} options.mode         Render mode ('canvas' or 'preview').
 * @return {Object} Rendering context.
 */
export function createRenderContext( options = {} ) {
	const {
		orderData = null,
		documentSettings = {},
		mode = 'preview',
	} = options;

	return {
		orderData: getEffectiveOrderData( orderData ),
		documentSettings,
		mode,
	};
}

export default {
	renderElement,
	renderSection,
	getEffectiveOrderData,
	createRenderContext,
};
