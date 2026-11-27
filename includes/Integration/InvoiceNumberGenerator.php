<?php
/**
 * Invoice number generation service.
 *
 * @package RockyThemes\WPInvoicePro\Integration
 */

namespace RockyThemes\WPInvoicePro\Integration;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Picks, generates and persists the invoice number of a WooCommerce order.
 */
class InvoiceNumberGenerator {

    /**
     * Shared instance.
     *
     * @var self|null
     */
    private static $instance = null;

    /**
     * Get or create the shared instance.
     *
     * @return self
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Register the auto-generate hooks.
     *
     * @return void
     */
    public function register_auto_generate_hooks() {
        add_action( 'woocommerce_order_status_pending', array( $this, 'maybe_auto_generate' ) );
        add_action( 'woocommerce_order_status_processing', array( $this, 'maybe_auto_generate' ) );
        add_action( 'woocommerce_order_status_on-hold', array( $this, 'maybe_auto_generate' ) );
        add_action( 'woocommerce_order_status_completed', array( $this, 'maybe_auto_generate' ) );
    }

    /**
     * Generate the invoice number for an order, writing it to meta.
     *
     * @param int $order_id Order ID.
     * @return string Invoice number or empty string on failure.
     */
    public function generate( $order_id ) {
        $order = wc_get_order( $order_id );

        if ( ! $order ) {
            return '';
        }

        // Fast path: already has number, no lock needed.
        $invoice_number = $order->get_meta( '_wpinvoice_number' );
        if ( $invoice_number ) {
            return $invoice_number;
        }

        // Advisory lock per order: two concurrent status hooks must not both increment the counter.
        global $wpdb;
        $lock_name = 'wpinv_gen_' . (int) $order_id;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- GET_LOCK() is a MySQL advisory-lock call, not a data query; there is no WP API for it and caching it would defeat the lock.
        $got_lock  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock_name ) );

        if ( 1 !== $got_lock ) {
            // No lock: return whatever the other process stored rather than generate a duplicate.
            $order = wc_get_order( $order_id );
            return $order ? (string) $order->get_meta( '_wpinvoice_number' ) : '';
        }

        try {
            // Re-read inside the lock: another process may have generated the number meanwhile.
            $order = wc_get_order( $order_id );
            if ( ! $order ) {
                return '';
            }
            $invoice_number = $order->get_meta( '_wpinvoice_number' );
            if ( $invoice_number ) {
                return $invoice_number;
            }

            $settings = get_option( 'wpinvoice_pro_settings', array() );
            $mode     = isset( $settings['invoice_number_mode'] ) ? $settings['invoice_number_mode'] : 'woocommerce';

            if ( 'custom' === $mode ) {
                $invoice_number = $this->generate_custom_number( $settings );
            } else {
                $invoice_number = $order->get_order_number();
            }

            $order->update_meta_data( '_wpinvoice_number', $invoice_number );
            $order->update_meta_data( '_wpinvoice_date', current_time( 'mysql' ) );
            $order->save();

            return $invoice_number;
        } finally {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- RELEASE_LOCK() is a MySQL advisory-lock call, not a data query; there is no WP API for it and nothing to cache.
            $wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
        }
    }

    /**
     * Generate the invoice number on a status change, if that status is enabled in settings.
     *
     * @param int $order_id Order ID.
     * @return void
     */
    public function maybe_auto_generate( $order_id ) {
        $settings = get_option( 'wpinvoice_pro_settings', array() );

        if ( ! ( $settings['auto_generate_invoice'] ?? true ) ) {
            return;
        }

        $enabled_statuses = ! empty( $settings['auto_generate_statuses'] )
            ? $settings['auto_generate_statuses']
            : array( 'processing', 'completed' );

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return;
        }

        if ( ! in_array( $order->get_status(), $enabled_statuses, true ) ) {
            return;
        }

        // No-op when the order already has a number.
        $this->generate( $order_id );
    }

    /**
     * Invoice number to display for an order, per the configured numbering mode.
     *
     * Custom mode falls back to the order number until a number has been generated.
     *
     * @param \WC_Order $order WooCommerce order.
     * @return string
     */
    public static function get_display_number( $order ) {
        $settings = get_option( 'wpinvoice_pro_settings', array() );
        $mode     = isset( $settings['invoice_number_mode'] ) ? $settings['invoice_number_mode'] : 'woocommerce';

        if ( 'custom' === $mode ) {
            $invoice_num = $order->get_meta( '_wpinvoice_number' );
            return $invoice_num ? $invoice_num : $order->get_order_number();
        }

        return $order->get_order_number();
    }

    /**
     * Build the next custom invoice number by atomically incrementing the counter option.
     *
     * @param array $settings Numbering settings slice.
     * @return string Formatted invoice number.
     */
    private function generate_custom_number( $settings ) {
        $prefix  = isset( $settings['invoice_number_prefix'] ) ? $settings['invoice_number_prefix'] : 'INV-';
        $suffix  = isset( $settings['invoice_number_suffix'] ) ? $settings['invoice_number_suffix'] : '';
        $padding = isset( $settings['invoice_number_padding'] ) ? absint( $settings['invoice_number_padding'] ) : 4;
        $reset   = isset( $settings['invoice_number_reset'] ) ? $settings['invoice_number_reset'] : 'never';

        $counter_key = 'wpinvoice_counter';

        // One counter option per reset period.
        if ( 'yearly' === $reset ) {
            $counter_key .= '_' . wp_date( 'Y' );
        } elseif ( 'monthly' === $reset ) {
            $counter_key .= '_' . wp_date( 'Y_m' );
        }

        $start = isset( $settings['invoice_number_start'] ) ? absint( $settings['invoice_number_start'] ) : 1;

        // Atomic increment, seeded with the start value on first use.
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- an atomic INSERT ... ON DUPLICATE KEY UPDATE is the only way to increment the counter without two orders claiming the same number; the Options API cannot express it and there is nothing to cache.
        $wpdb->query( $wpdb->prepare(
            "INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %d, 'no')
            ON DUPLICATE KEY UPDATE option_value = option_value + 1",
            $counter_key,
            $start
        ) );

        // Read fresh value directly from DB (bypasses WordPress object cache).
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the counter has to be re-read straight from the row the statement above just incremented, so a cached value would hand out a duplicate invoice number.
        $counter = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
            $counter_key
        ) );

        $number = str_pad( $counter, $padding, '0', STR_PAD_LEFT );

        return self::expand_date_codes( $prefix ) . $number . self::expand_date_codes( $suffix );
    }

    /**
     * Replace {year}, {month} and {day} in a prefix or suffix with today's date.
     *
     * @param string $text Prefix or suffix.
     * @return string
     */
    public static function expand_date_codes( $text ) {
        if ( false === strpos( (string) $text, '{' ) ) {
            return (string) $text;
        }

        return strtr(
            $text,
            array(
                '{year}'  => wp_date( 'Y' ),
                '{month}' => wp_date( 'm' ),
                '{day}'   => wp_date( 'd' ),
            )
        );
    }
}
