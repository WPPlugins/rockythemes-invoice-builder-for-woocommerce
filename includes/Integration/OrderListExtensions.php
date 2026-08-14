<?php
/**
 * Extensions to the WooCommerce orders list screen (HPOS + legacy CPT).
 *
 * @package RockyThemes\WPInvoicePro\Integration
 */

namespace RockyThemes\WPInvoicePro\Integration;


// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class OrderListExtensions
 *
 * Owns the three additions to the WooCommerce orders list screen:
 *   - the inline "Print Invoice" row action next to each order,
 *   - the "Invoice" column with a single View button,
 *
 * Plus the small chunk of inline CSS that styles the row action icon and
 * the column button. Extracted from WooCommerceIntegration.
 */
class OrderListExtensions {

    /**
     * Register hooks.
     *
     * @return void
     */
    public function register() {
        add_filter( 'woocommerce_admin_order_actions', array( $this, 'add_order_print_action' ), 10, 2 );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_order_list_styles' ) );

        // Orders list Invoice column (HPOS).
        add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'add_invoice_column' ) );
        add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'render_invoice_column' ), 10, 2 );

        // Orders list Invoice column (legacy CPT).
        add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_invoice_column' ) );
        add_action( 'manage_shop_order_posts_custom_column', array( $this, 'render_invoice_column' ), 10, 2 );

    }

    /**
     * Add "Print Invoice" action to each row in the orders list.
     *
     * @param array     $actions Existing actions.
     * @param \WC_Order $order   Order object.
     * @return array
     */
    public function add_order_print_action( $actions, $order ) {
        $actions['wpinvoice_print'] = array(
            'url'    => OrderUrls::get_view_url( $order->get_id() ),
            'name'   => __( 'Print Invoice', 'rockythemes-invoice-builder-for-woocommerce' ),
            'action' => 'wpinvoice-print',
        );

        return $actions;
    }

    /**
     * Enqueue the CSS for the row action icon and the column button. Scoped
     * via a screen check so the style only loads on the orders screens.
     *
     * @return void
     */
    public function enqueue_order_list_styles() {
        $screen = get_current_screen();

        if ( ! $screen ) {
            return;
        }

        $valid_screens = array( 'edit-shop_order', 'woocommerce_page_wc-orders' );

        if ( ! in_array( $screen->id, $valid_screens, true ) ) {
            return;
        }

        wp_enqueue_style(
            'wpinvoice-pro-order-list',
            WPINVOICE_IBWC_URL . 'assets/css/order-list.css',
            array(),
            WPINVOICE_IBWC_VERSION . '.' . filemtime( WPINVOICE_IBWC_PATH . 'assets/css/order-list.css' )
        );
    }

    /**
     * Add "Invoice" column to the orders list.
     *
     * @param array $columns Existing columns.
     * @return array
     */
    public function add_invoice_column( $columns ) {
        $columns['wpinvoice_invoice'] = __( 'Invoice', 'rockythemes-invoice-builder-for-woocommerce' );
        return $columns;
    }

    /**
     * Render the "Invoice" column cell.
     *
     * @param string        $column      Column name.
     * @param int|\WC_Order $order_or_id Order object or order ID.
     * @return void
     */
    public function render_invoice_column( $column, $order_or_id ) {
        if ( 'wpinvoice_invoice' !== $column ) {
            return;
        }

        $order = $order_or_id instanceof \WC_Order ? $order_or_id : wc_get_order( $order_or_id );

        if ( ! $order ) {
            echo '—';
            return;
        }

        $view_url = OrderUrls::get_view_url( $order->get_id() );

        printf(
            '<a href="%s" class="wpinvoice-column-btn" target="_blank" title="%s"><span class="dashicons dashicons-visibility"></span></a>',
            esc_url( $view_url ),
            esc_attr__( 'View Invoice', 'rockythemes-invoice-builder-for-woocommerce' )
        );
    }

}
