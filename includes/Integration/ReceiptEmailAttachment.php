<?php
/**
 * Receipt email attachment.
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
 * Attaches the receipt PDF to the configured WooCommerce emails.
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
     * Priority 11, after the invoice attachment at 10, so one email can carry both PDFs.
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
        if ( ! $order instanceof \WC_Order ) {
            return $attachments;
        }

        // Defaults are merged in, so unsaved settings behave as the Settings screen shows.
        $settings = \RockyThemes\WPInvoicePro\Admin\SettingsPage::get_instance()->get_settings();

        if ( empty( $settings['attach_receipt_to_emails'] ) ) {
            return $attachments;
        }

        $enabled_emails = isset( $settings['receipt_email_types'] ) ? (array) $settings['receipt_email_types'] : array();

        if ( ! in_array( $email_id, $enabled_emails, true ) ) {
            return $attachments;
        }

        try {
            $filepath = $this->invoice_service->getReceiptFilePath( $order->get_id(), true );

            if ( $filepath && file_exists( $filepath ) ) {
                $attachments[] = $filepath;
            }
        } catch ( \Exception $e ) {
            // A failed receipt PDF must not stop the email.
            wc_get_logger()->error( 'Could not attach the receipt PDF: ' . $e->getMessage(), array( 'source' => 'rockythemes-invoice-builder-for-woocommerce' ) );
        }

        return $attachments;
    }
}
