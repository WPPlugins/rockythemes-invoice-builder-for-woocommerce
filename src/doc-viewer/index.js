/**
 * Entry point of the single-document viewer, used in admin and in My Account.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { mountDocumentViewer } from './mount';
import './styles/doc-viewer.scss';

mountDocumentViewer( 'wpinvoice-doc-viewer-root' );
