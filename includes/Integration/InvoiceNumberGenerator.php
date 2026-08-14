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
 * Class InvoiceNumberGenerator
 *
 * Encapsulates every part of picking, generating, and persisting an invoice
 * number for a WooCommerce order:
 *
 *   - The race-condition-safe `generate()` flow (MySQL advisory lock),
 *   - The auto-generation-on-status-change hook callback,
 *   - The display-number helper respecting the settings mode,
 *   - The counter arithmetic for custom numbering schemes.
 *
 * Extracted from WooCommerceIntegration; the latter keeps thin wrapper
 * methods for external callers that reach in via the singleton.
 */
class InvoiceNumberGenerator {

    /**
     * Shared instance (unrelated to WordPress singletons — WCI holds one of
     * these and other call sites reuse it via the static display helper).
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
     * Called from WooCommerceIntegration::init_hooks() so order status
     * transitions on both admin and frontend contexts reach this class.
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

        // Acquire a MySQL advisory lock scoped to this order to prevent two
        // concurrent status hooks from both incrementing the custom counter
        // and assigning mismatched numbers to the same order.
        global $wpdb;
        $lock_name = 'wpinv_gen_' . (int) $order_id;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- GET_LOCK() is a MySQL advisory-lock call, not a data query; there is no WP API for it and caching it would defeat the lock.
        $got_lock  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock_name ) );

        if ( 1 !== $got_lock ) {
            // Could not acquire lock (timeout or error). Re-read after a tiny
            // backoff in case the other process just finished, then return
            // whatever is now set rather than generating a duplicate.
            $order = wc_get_order( $order_id );
            return $order ? (string) $order->get_meta( '_wpinvoice_number' ) : '';
        }

        try {
            // Re-read meta inside the lock — another process may have completed
            // generation while we were waiting.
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
     * Auto-generate the invoice number when order status transitions,
     * honoring the user-configured status whitelist.
     *
     * @param int $order_id Order ID.
     * @return void
     */
    public function maybe_auto_generate( $order_id ) {
        $settings = get_option( 'wpinvoice_pro_settings', array() );

        // Check if auto-generation is enabled (default: true if not yet saved).
        if ( ! ( $settings['auto_generate_invoice'] ?? true ) ) {
            return;
        }

        // Get enabled statuses (default: processing, completed).
        $enabled_statuses = ! empty( $settings['auto_generate_statuses'] )
            ? $settings['auto_generate_statuses']
            : array( 'processing', 'completed' );

        if ( empty( $enabled_statuses ) ) {
            return;
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return;
        }

        if ( ! in_array( $order->get_status(), $enabled_statuses, true ) ) {
            return;
        }

        // Generate invoice number (will skip if already exists).
        $this->generate( $order_id );
    }

    /**
     * Resolve the invoice number to display for an order, respecting the
     * configured numbering mode.
     *
     *   - "woocommerce": always returns the WooCommerce order number.
     *   - "custom":      returns stored custom number, or falls back to
     *                    the order number if none has been generated yet.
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
     * Build the next custom invoice number by atomically incrementing the
     * counter option (one row per reset bucket).
     *
     * @param array $settings Numbering settings slice.
     * @return string Formatted invoice number (prefix + padded counter + suffix).
     */
    private function generate_custom_number( $settings ) {
        $prefix  = isset( $settings['invoice_number_prefix'] ) ? $settings['invoice_number_prefix'] : 'INV-';
        $suffix  = isset( $settings['invoice_number_suffix'] ) ? $settings['invoice_number_suffix'] : '';
        $padding = isset( $settings['invoice_number_padding'] ) ? absint( $settings['invoice_number_padding'] ) : 4;
        $reset   = isset( $settings['invoice_number_reset'] ) ? $settings['invoice_number_reset'] : 'never';

        $counter_key = 'wpinvoice_counter';

        // Handle reset.
        if ( 'yearly' === $reset ) {
            $counter_key .= '_' . gmdate( 'Y' );
        } elseif ( 'monthly' === $reset ) {
            $counter_key .= '_' . gmdate( 'Y_m' );
        }

        // Starting number from settings.
        $start = isset( $settings['invoice_number_start'] ) ? absint( $settings['invoice_number_start'] ) : 1;

        // Atomically increment counter (initialize with start value if first use).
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

        return $prefix . $number . $suffix;
    }
}
