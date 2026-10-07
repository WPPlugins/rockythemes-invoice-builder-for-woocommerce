/**
 * Document viewer mount helper.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { createRoot } from '@wordpress/element';
import { Provider } from 'react-redux';
import { configureStore } from '@reduxjs/toolkit';
import DocumentViewer from './DocumentViewer';

/**
 * Minimal store: the viewer never dispatches, but shared renderers need the Redux context.
 */
const minimalStore = configureStore( {
	reducer: {
		template: ( state = {} ) => state,
	},
	middleware: ( getDefaultMiddleware ) =>
		getDefaultMiddleware( { serializableCheck: false } ),
} );

/**
 * Mount the document viewer into a root element once the DOM is ready.
 *
 * @param {string} rootId DOM id of the mount point.
 * @param {Object} props  Props forwarded to DocumentViewer.
 * @return {void}
 */
export function mountDocumentViewer( rootId, props = {} ) {
	const mount = () => {
		const root = document.getElementById( rootId );
		if ( ! root ) {
			return;
		}

		createRoot( root ).render(
			<Provider store={ minimalStore }>
				<DocumentViewer { ...props } />
			</Provider>
		);
	};

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', mount );
	} else {
		mount();
	}
}
