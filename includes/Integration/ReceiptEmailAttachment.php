<?php
/**
 * Receipt Email Attachment handler.
 *
 * Attaches the generated receipt PDF to configured WooCommerce transactional
 * emails based on plugin settings. Mirrors EmailAttachment (invoices) but uses
 * the receipt-specific settings and the default receipt template.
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
 * Class ReceiptEmailAttachment
 */
class ReceiptEmailAttachment {

    /**
     * Invoice service instance (also generates receipts).
     *
     * @var InvoiceService
     */
    private $invoice_service;

    /**
     * Constructor.
     *
     * @param InvoiceService $invoice_service Shared invoice service instance.
     */
    public function __construct( InvoiceService $invoice_service ) {
        $this->invoice_service = $invoice_service;
    }

    /**
     * Register hooks.
     *
     * Priority 11 so it runs after the invoice attachment (priority 10) and
     * both PDFs can be attached to the same email when configured.
     *
     * @return void
     */
    public function register() {
        add_filter( 'woocommerce_email_attachments', array( $this, 'attach_pdf_to_email' ), 11, 4 );
    }

    /**
     * Attach the generated receipt PDF to eligible WooCommerce emails.
     *
     * @param array           $attachments Existing attachments.
     * @param string          $email_id    Email identifier (e.g. customer_processing_order).
     * @param \WC_Order|mixed $order       Order object.
     * @param \WC_Email|null  $email       Email object.
     * @return array Modified attachments.
     */
    public function attach_pdf_to_email( $attachments, $email_id, $order, $email = null ) {
        // Only process WooCommerce orders.
        if ( ! $order instanceof \WC_Order ) {
            return $attachments;
        }

        // Get settings (stored as top-level keys by SettingsPage).
        $settings = get_option( 'wpinvoice_pro_settings', array() );

        // Check if receipt attachment is enabled.
        if ( empty( $settings['attach_receipt_to_emails'] ) ) {
            return $attachments;
        }

        // Check if this email type is enabled for receipts.
        $enabled_emails = isset( $settings['receipt_email_types'] ) ? (array) $settings['receipt_email_types'] : array();

        if ( ! in_array( $email_id, $enabled_emails, true ) ) {
            return $attachments;
        }

        // Generate and attach the receipt PDF.
        try {
            $filepath = $this->invoice_service->getReceiptFilePath( $order->get_id(), true );

            if ( $filepath && file_exists( $filepath ) ) {
                $attachments[] = $filepath;
            }
        } catch ( \Exception $e ) {
            // Log error but don't break email.
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log( 'Invoice Builder: Failed to attach receipt PDF to email - ' . $e->getMessage() );
            }
        }

        return $attachments;
    }
}
