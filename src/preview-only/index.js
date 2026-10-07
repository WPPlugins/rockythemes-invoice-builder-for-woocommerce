/**
 * Entry point of the preview-only bundle for the Templates list page.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { createRoot } from '@wordpress/element';
import { Provider } from 'react-redux';
import { configureStore } from '@reduxjs/toolkit';
import PreviewApp from './PreviewApp';
import './styles/preview.scss';

// PreviewModal calls useSelector, so it needs a store. The data itself comes in via props.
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

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', initPreviewApp );
} else {
	initPreviewApp();
}
