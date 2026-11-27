<?php
/**
 * PDF REST endpoint handlers.
 *
 * @package RockyThemes\WPInvoicePro\API
 */

namespace RockyThemes\WPInvoicePro\API;

use RockyThemes\WPInvoicePro\Integration\InvoiceNumberGenerator;
use RockyThemes\WPInvoicePro\EInvoice\EInvoiceService;
use RockyThemes\WPInvoicePro\PDF\InvoiceService;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * REST callbacks for order and preview PDFs, with their permission checks.
 */
class PdfEndpoint {

    /**
     * Permission callback for order PDFs: admin, or the customer who owns the order.
     *
     * @param \WP_REST_Request $request Request object.
     * @return bool
     */
    public function check_pdf_permission( $request ) {
        if ( current_user_can( 'manage_woocommerce' ) ) {
            return true;
        }

        // Anonymous requests have user id 0, the same as a guest order's customer id.
        if ( ! is_user_logged_in() ) {
            return false;
        }

        // Same "Enable Customer Downloads" check as the My Account viewer, with defaults merged in.
        $settings = \RockyThemes\WPInvoicePro\Admin\SettingsPage::get_instance()->get_settings();
        if ( ! empty( $settings['disable_customer_downloads'] ) ) {
            return false;
        }

        $order_id = $request->get_param( 'order_id' );
        if ( ! $order_id ) {
            return false;
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return false;
        }

        // A guest order has no owner, so nobody but an admin may fetch it.
        $customer_id = (int) $order->get_customer_id();

        return $customer_id > 0 && get_current_user_id() === $customer_id;
    }

    /**
     * Generate and stream the PDF for an order.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error|void
     */
    public function generate_pdf( $request ) {
        $order_id    = $request->get_param( 'order_id' );
        $template_id = $request->get_param( 'template_id' );
        $action      = $request->get_param( 'action' ) ?? 'download';

        try {
            // No-op when the order already has a number.
            InvoiceNumberGenerator::get_instance()->generate( $order_id );

            $invoice_service = new InvoiceService();

            if ( 'view' === $action ) {
                // Inline, for viewing in the browser.
                $invoice_service->streamInvoice( $order_id, $template_id, false );
                exit;
            }

            // As an attachment, forcing a download.
            $invoice_service->streamInvoice( $order_id, $template_id, true );
            exit;
        } catch ( \Exception $e ) {
            return new \WP_Error(
                'pdf_generation_failed',
                $e->getMessage(),
                array( 'status' => 500 )
            );
        }
    }

    /**
     * Preview a template as a PDF (no order, uses sample data).
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error|void
     */
    public function preview_pdf( $request ) {
        $template_id = $request->get_param( 'template_id' );

        try {
            $invoice_service = new InvoiceService();

            $pdf_content = $invoice_service->generatePreview( $template_id );

            header( 'Content-Type: application/pdf' );
            header( 'X-Content-Type-Options: nosniff' );
            header( 'Content-Disposition: inline; filename="preview.pdf"' );
            header( 'Content-Length: ' . strlen( $pdf_content ) );
            header( 'Cache-Control: private, max-age=0, must-revalidate' );
            header( 'Pragma: public' );

            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo $pdf_content;
            exit;
        } catch ( \Exception $e ) {
            return new \WP_Error(
                'pdf_preview_failed',
                $e->getMessage(),
                array( 'status' => 500 )
            );
        }
    }

    /**
     * Who may fetch an order's e-invoice: as for the PDF, and only while e-invoices are on.
     *
     * @param \WP_REST_Request $request Request.
     * @return bool
     */
    public function check_xml_permission( $request ) {
        return EInvoiceService::enabled() && $this->check_pdf_permission( $request );
    }

    /**
     * Download an order's e-invoice.
     *
     * @param \WP_REST_Request $request Request.
     * @return \WP_Error|void
     */
    public function download_xml( $request ) {
        $order = wc_get_order( $request->get_param( 'order_id' ) );
        if ( ! $order instanceof \WC_Order || $order instanceof \WC_Order_Refund ) {
            return new \WP_Error( 'not_found', __( 'Order not found.', 'rockythemes-invoice-builder-for-woocommerce' ), array( 'status' => 404 ) );
        }

        $service = new EInvoiceService();
        $service->stream( $service->invoice_xml( $order ), $service->invoice_filename( $order ) );
        exit;
    }
}
