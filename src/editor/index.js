/**
 * Invoice Builder - Visual Template Editor
 *
 * Main entry point for the React-based template editor.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { createRoot } from '@wordpress/element';
import { Provider } from 'react-redux';
import { store } from './store';
import App from './App';
import './styles/editor.scss';

/**
 * Initialize the editor when DOM is ready.
 */
document.addEventListener( 'DOMContentLoaded', () => {
    const container = document.getElementById( 'wpinvoice-editor' );

    if ( ! container ) {
        console.error( 'WPInvoice Editor: Container element not found.' );
        return;
    }

    // Get template ID from localized data.
    const templateId = window.wpinvoiceProEditor?.templateId || 0;

    if ( ! templateId ) {
        container.innerHTML = `
            <div class="wpinvoice-editor-error">
                <p>No template specified. Please select a template to edit.</p>
                <a href="${ window.wpinvoiceProEditor?.adminUrl }admin.php?page=wpinvoice-templates" class="button">
                    Back to Templates
                </a>
            </div>
        `;
        return;
    }

    // Create React root and render app.
    const root = createRoot( container );
    root.render(
        <Provider store={ store }>
            <App templateId={ templateId } />
        </Provider>
    );
} );
