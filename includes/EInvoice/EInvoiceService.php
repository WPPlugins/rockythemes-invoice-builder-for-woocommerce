<?php
/**
 * E-invoice files: where they are kept, when they are made, who may get them.
 *
 * @package RockyThemes\WPInvoicePro\EInvoice
 */

namespace RockyThemes\WPInvoicePro\EInvoice;

use RockyThemes\WPInvoicePro\Admin\SettingsPage;
use RockyThemes\WPInvoicePro\Integration\InvoiceNumberGenerator;
use RockyThemes\WPInvoicePro\PDF\InvoiceService;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * E-invoice service.
 */
class EInvoiceService {

    /**
     * Whether e-invoices are switched on.
     *
     * @return bool
     */
    public static function enabled() {
        $settings = SettingsPage::get_instance()->get_settings();

        return ! empty( $settings['einvoice_enabled'] );
    }

    /**
     * The XML of an order's invoice.
     *
     * @param \WC_Order $order Order.
     * @return string
     */
    public function invoice_xml( \WC_Order $order ) {
        // No-op when the order already has a number.
        InvoiceNumberGenerator::get_instance()->generate( $order->get_id() );
        $order = wc_get_order( $order->get_id() );

        $builder = new UblBuilder();
        $xml     = $builder->invoice( $order, SettingsPage::get_instance()->get_settings() );
        $this->log( $builder, 'order ' . $order->get_order_number() );

        return $xml;
    }

    /**
     * File name of an order's e-invoice.
     *
     * @param \WC_Order $order Order.
     * @return string
     */
    public function invoice_filename( \WC_Order $order ) {
        return sanitize_file_name( 'invoice-' . $order->get_order_number() . '.xml' );
    }

    /**
     * Stored e-invoice of an order, created on first use.
     *
     * @param int  $order_id Order ID.
     * @param bool $create   Create the file when it is missing.
     * @return string|false
     */
    public function invoice_file( $order_id, $create = false ) {
        $order = wc_get_order( $order_id );
        if ( ! $order instanceof \WC_Order || $order instanceof \WC_Order_Refund ) {
            return false;
        }

        $path = ( new InvoiceService() )->getStorageDir( 'e-invoices' ) . '/' . $this->invoice_filename( $order );
        if ( file_exists( $path ) ) {
            return $path;
        }
        if ( ! $create ) {
            return false;
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
        return false !== file_put_contents( $path, $this->invoice_xml( $order ) ) ? $path : false;
    }

    /**
     * Remove the stored e-invoice, so the next request builds it again.
     *
     * @param int $order_id Order ID.
     * @return void
     */
    public function delete_invoice_file( $order_id ) {
        $path = $this->invoice_file( $order_id );
        if ( $path ) {
            wp_delete_file( $path );
        }
    }

    /**
     * Send an XML document to the browser as a download.
     *
     * @param string $xml      Document.
     * @param string $filename File name.
     * @return void
     */
    public function stream( $xml, $filename ) {
        nocache_headers();
        header( 'Content-Type: application/xml; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
        header( 'Content-Length: ' . strlen( $xml ) );
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- an XML file, not HTML.
        echo $xml;
    }

    /**
     * Log what the builder could not get right.
     *
     * @param UblBuilder $builder Builder, after a build.
     * @param string     $what    Which document.
     * @return void
     */
    protected function log( UblBuilder $builder, $what ) {
        foreach ( $builder->warnings() as $warning ) {
            wc_get_logger()->warning( 'E-invoice for ' . $what . ': ' . $warning, array( 'source' => 'wpinvoice-pro' ) );
        }
    }
}
