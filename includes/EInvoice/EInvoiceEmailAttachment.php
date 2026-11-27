<?php
/**
 * Attaches the e-invoice XML to the emails that carry the invoice PDF.
 *
 * @package RockyThemes\WPInvoicePro\EInvoice
 */

namespace RockyThemes\WPInvoicePro\EInvoice;

use RockyThemes\WPInvoicePro\Admin\SettingsPage;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * E-invoice email attachment.
 */
class EInvoiceEmailAttachment {

    /**
     * Register hooks.
     *
     * @return void
     */
    public function register() {
        add_filter( 'woocommerce_email_attachments', array( $this, 'attach' ), 13, 3 );
    }

    /**
     * Add the XML next to the PDF.
     *
     * @param array           $attachments Existing attachments.
     * @param string          $email_id    Email identifier.
     * @param \WC_Order|mixed $order       Order object.
     * @return array
     */
    public function attach( $attachments, $email_id, $order ) {
        if ( ! $order instanceof \WC_Order || $order instanceof \WC_Order_Refund ) {
            return $attachments;
        }

        $settings = SettingsPage::get_instance()->get_settings();
        if ( empty( $settings['einvoice_enabled'] ) || empty( $settings['einvoice_attach_to_emails'] ) || empty( $settings['attach_to_emails'] ) ) {
            return $attachments;
        }
        if ( ! in_array( $email_id, (array) ( $settings['email_types'] ?? array() ), true ) ) {
            return $attachments;
        }

        try {
            $path = ( new EInvoiceService() )->invoice_file( $order->get_id(), true );
            if ( $path && file_exists( $path ) ) {
                $attachments[] = $path;
            }
        } catch ( \Throwable $e ) {
            // A failed e-invoice must not stop the email.
            wc_get_logger()->error( 'Could not attach the e-invoice: ' . $e->getMessage(), array( 'source' => 'wpinvoice-pro' ) );
        }

        return $attachments;
    }
}
