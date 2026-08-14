/**
 * Preview-Only Bundle Entry Point.
 *
 * Lightweight React bundle for template preview on Templates List page.
 * Reuses PreviewModal from the editor but without the full editor dependencies.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { createRoot } from '@wordpress/element';
import { Provider } from 'react-redux';
import { configureStore } from '@reduxjs/toolkit';
import PreviewApp from './PreviewApp';
import './styles/preview.scss';

// Create a minimal Redux store (PreviewModal uses useSelector)
// This provides an empty state as fallback - actual data comes via props
const minimalStore = configureStore( {
	reducer: {
		template: ( state = {} ) => state,
	},
	middleware: ( getDefaultMiddleware ) =>
		getDefaultMiddleware( { serializableCheck: false } ),
} );

/**
 * Initialize Preview App.
 */
function initPreviewApp() {
	const root = document.getElementById( 'wpinvoice-preview-react-root' );
	if ( root ) {
		createRoot( root ).render(
			<Provider store={ minimalStore }>
				<PreviewApp />
			</Provider>
		);
		// eslint-disable-next-line no-console
		console.log( 'WPInvoice Preview: App initialized' );
	} else {
		// eslint-disable-next-line no-console
		console.error( 'WPInvoice Preview: Root element not found' );
	}
}

// Initialize when DOM is ready, or immediately if already loaded
if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', initPreviewApp );
} else {
	// DOM already loaded, initialize immediately
	initPreviewApp();
}
