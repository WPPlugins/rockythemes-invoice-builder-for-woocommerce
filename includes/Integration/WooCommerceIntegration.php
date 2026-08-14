<?php
/**
 * WooCommerce Integration class.
 *
 * Handles WooCommerce-related functionality like order meta boxes,
 * bulk actions, and email attachments.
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
 * Class WooCommerceIntegration
 *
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
     * Hooks split into two buckets:
     *   1. "shared" — fire on any context (frontend checkout completes
     *      trigger status transitions and transactional emails, both of
     *      which we must respond to).
     *   2. "admin context" — meta boxes, admin columns, the document viewer
     *      and AJAX endpoints that only matter when someone is logged into
     *      WP admin, running an AJAX call, or hitting the REST API.
     *
     * This keeps the number of callbacks registered on public pageviews as
     * small as possible.
     *
     * @return void
     */
    private function init_hooks() {
        // --- Shared hooks (any context) ---

        // Auto-generate invoice on order status change. Checkout flows on
        // the storefront transition orders to processing/completed, so we
        // must listen for these on the frontend as well.
        InvoiceNumberGenerator::get_instance()->register_auto_generate_hooks();

        // Email attachments — transactional emails can dispatch from the
        // request that completes the checkout, so this filter has to be
        // registered on the frontend too.
        ( new EmailAttachment( $this->invoice_service ) )->register();
        ( new ReceiptEmailAttachment( $this->invoice_service ) )->register();
        // --- Admin / AJAX / REST only ---
        $is_admin_ctx = is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST );
        if ( ! $is_admin_ctx ) {
            return;
        }

        // Order edit screen meta box + its AJAX endpoints.
        ( new OrderMetaBox( $this->invoice_service ) )->register();

        // Orders list column, row action + icon styles.
        ( new OrderListExtensions() )->register();

        // On-screen document viewer page.
        ( new DocumentViewerPage() )->register();
    }

    /**
     * Get PDF URL for an order.
     *
     * Backwards-compatible wrapper around OrderUrls — kept because
     * MyAccountIntegration calls this method on the WCI singleton.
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
     * Backwards-compatible wrapper around InvoiceNumberGenerator; kept
     * because RestController and LabelValueRenderer still call the static
     * helper on this class.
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
     * Backwards-compatible wrapper. DashboardPage, MyAccountIntegration,
     * and RestController call this via the WCI singleton instance.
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
     * Backwards-compatible wrapper around DocumentViewerPage — kept because
     * MyAccountIntegration calls this on the WCI singleton.
     *
     * @param \WC_Order $order
     * @return array
     */
    public function format_order_for_preview( $order ) {
        return DocumentViewerPage::format_order_for_preview( $order );
    }
}
