<?php
/**
 * PDF REST endpoint handlers.
 *
 * @package RockyThemes\WPInvoicePro\API
 */

namespace RockyThemes\WPInvoicePro\API;

use RockyThemes\WPInvoicePro\Integration\InvoiceNumberGenerator;
use RockyThemes\WPInvoicePro\PDF\InvoiceService;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class PdfEndpoint
 *
 * Hosts the /pdf/{order_id} and /pdf/preview REST callbacks and the
 * permission check that lets both admins and the order's own customer
 * through. Extracted from RestController.
 */
class PdfEndpoint {

    /**
     * Permission callback — admins with manage_woocommerce AND customers
     * who own the order they're asking about are both allowed.
     *
     * @param \WP_REST_Request $request Request object.
     * @return bool
     */
    public function check_pdf_permission( $request ) {
        // Admin can always access.
        if ( current_user_can( 'manage_woocommerce' ) ) {
            return true;
        }

        // Everyone else has to be signed in. Without this, an anonymous request
        // has user id 0 and a guest order has customer id 0, so the ownership
        // test below would match and hand the document to whoever asked.
        if ( ! is_user_logged_in() ) {
            return false;
        }

        // Customer access is opt-in, and the My Account viewer honours the same
        // setting — otherwise this route would be a way around it.
        $settings = get_option( 'wpinvoice_pro_settings', array() );
        if ( $settings['disable_customer_downloads'] ?? true ) {
            return false;
        }

        // Check if customer owns the order.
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
            // Generate invoice number if not already set.
            InvoiceNumberGenerator::get_instance()->generate( $order_id );

            $invoice_service = new InvoiceService();

            if ( 'view' === $action ) {
                // Stream PDF inline (for viewing in browser).
                $invoice_service->streamInvoice( $order_id, $template_id, false );
                exit;
            }

            // Stream PDF as attachment (force download).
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

            // Get raw PDF content.
            $pdf_content = $invoice_service->generatePreview( $template_id );

            // Set headers for inline PDF display.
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
}
