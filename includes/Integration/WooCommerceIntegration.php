<?php
/**
 * WooCommerce integration: order screens, bulk actions and email attachments.
 *
 * @package RockyThemes\WPInvoicePro\Integration
 */

namespace RockyThemes\WPInvoicePro\Integration;

use RockyThemes\WPInvoicePro\PDF\InvoiceService;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Main WooCommerce integration handler.
 */
class WooCommerceIntegration {

    /**
     * WooCommerceIntegration instance.
     *
     * @var WooCommerceIntegration|null
     */
    private static $instance = null;

    /**
     * Invoice service instance.
     *
     * @var InvoiceService
     */
    private $invoice_service;

    /**
     * Get WooCommerceIntegration instance.
     *
     * @return WooCommerceIntegration
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {
        $this->invoice_service = new InvoiceService();
        $this->init_hooks();
    }

    /**
     * Initialize hooks.
     *
     * Order status and email hooks run in any context. The rest only in admin, AJAX and REST.
     *
     * @return void
     */
    private function init_hooks() {
        // Shared hooks, any context.

        // Storefront checkouts move orders to processing/completed, so this runs on the frontend too.
        InvoiceNumberGenerator::get_instance()->register_auto_generate_hooks();

        // Transactional emails can be sent from the request that completes the checkout.
        ( new EmailAttachment( $this->invoice_service ) )->register();
        ( new ReceiptEmailAttachment( $this->invoice_service ) )->register();
        ( new \RockyThemes\WPInvoicePro\EInvoice\EInvoiceEmailAttachment() )->register();
        // Admin, AJAX and REST only.
        $is_admin_ctx = is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST );
        if ( ! $is_admin_ctx ) {
            return;
        }

        ( new OrderMetaBox( $this->invoice_service ) )->register();

        ( new OrderListExtensions() )->register();

        ( new DocumentViewerPage() )->register();
    }

    /**
     * Get PDF URL for an order.
     *
     * Wrapper around OrderUrls, kept for callers that use the singleton.
     *
     * @param int      $order_id    Order ID.
     * @param string   $action      Action type (view or download).
     * @param int|null $template_id Optional template ID to force a specific template.
     * @return string URL.
     */
    public function get_pdf_url( $order_id, $action = 'download', $template_id = null ) {
        return OrderUrls::get_pdf_url( $order_id, $action, $template_id );
    }

    /**
     * Resolve the invoice number to display for an order.
     *
     * Wrapper around InvoiceNumberGenerator, kept for static callers.
     *
     * @param \WC_Order $order WooCommerce order.
     * @return string
     */
    public static function get_display_invoice_number( $order ) {
        return InvoiceNumberGenerator::get_display_number( $order );
    }

    /**
     * Generate the invoice number for an order.
     *
     * Wrapper around InvoiceNumberGenerator, kept for callers that use the singleton.
     *
     * @param int $order_id Order ID.
     * @return string
     */
    public function generate_invoice_number( $order_id ) {
        return InvoiceNumberGenerator::get_instance()->generate( $order_id );
    }

    /**
     * Format order data for preview.
     *
     * Wrapper around DocumentViewerPage, kept for callers that use the singleton.
     *
     * @param \WC_Order $order
     * @return array
     */
    public function format_order_for_preview( $order ) {
        return DocumentViewerPage::format_order_for_preview( $order );
    }
}
