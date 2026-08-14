/**
 * Document Viewer Entry Point.
 *
 * Renders a single document. Used by the admin order/dashboard "View" actions
 * and by the My Account customer invoice viewer.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { mountDocumentViewer } from './mount';
import './styles/doc-viewer.scss';

mountDocumentViewer( 'wpinvoice-doc-viewer-root' );
