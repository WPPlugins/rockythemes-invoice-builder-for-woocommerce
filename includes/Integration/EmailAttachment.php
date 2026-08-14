<?php
/**
 * Email Attachment handler.
 *
 * Attaches the generated invoice PDF to configured WooCommerce transactional
 * emails based on plugin settings.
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
 * Class EmailAttachment
 */
class EmailAttachment {

    /**
     * Invoice service instance.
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
     * @return void
     */
    public function register() {
        add_filter( 'woocommerce_email_attachments', array( $this, 'attach_pdf_to_email' ), 10, 4 );
    }

    /**
     * Attach generated PDF to eligible WooCommerce emails.
     *
     * @param array             $attachments Existing attachments.
     * @param string            $email_id    Email identifier (e.g. customer_processing_order).
     * @param \WC_Order|mixed   $order       Order object.
     * @param \WC_Email|null    $email       Email object.
     * @return array Modified attachments.
     */
    public function attach_pdf_to_email( $attachments, $email_id, $order, $email = null ) {
        // Only process WooCommerce orders.
        if ( ! $order instanceof \WC_Order ) {
            return $attachments;
        }

        // Get email settings (stored as top-level keys by SettingsPage).
        $settings = get_option( 'wpinvoice_pro_settings', array() );

        // Check if attachment is enabled.
        if ( empty( $settings['attach_to_emails'] ) ) {
            return $attachments;
        }

        // Check if this email type is enabled.
        $enabled_emails = isset( $settings['email_types'] ) ? (array) $settings['email_types'] : array();

        if ( ! in_array( $email_id, $enabled_emails, true ) ) {
            return $attachments;
        }

        // Generate and attach PDF.
        try {
            $filepath = $this->invoice_service->getInvoiceFilePath( $order->get_id(), true );

            if ( $filepath && file_exists( $filepath ) ) {
                $attachments[] = $filepath;
            }
        } catch ( \Exception $e ) {
            // Log error but don't break email.
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log( 'Invoice Builder: Failed to attach PDF to email - ' . $e->getMessage() );
            }
        }

        return $attachments;
    }
}
