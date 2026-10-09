<?php
/**
 * Extensions to the WooCommerce orders list screen (HPOS + legacy CPT).
 *
 * @package RockyThemes\WPInvoicePro\Integration
 */

namespace RockyThemes\WPInvoicePro\Integration;

use RockyThemes\WPInvoicePro\Database\TemplateRepository;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Orders list additions: the "Print Invoice" row action and the "Invoice" column.
 */
class OrderListExtensions {

    /**
     * Cached result of has_invoice_template().
     *
     * @var bool|null
     */
    private $has_invoice_template = null;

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
        if ( ! $this->has_invoice_template() ) {
            return $actions;
        }

        $actions['wpinvoice_print'] = array(
            'url'    => OrderUrls::get_view_url( $order->get_id() ),
            'name'   => __( 'Print Invoice', 'rockythemes-invoice-builder-for-woocommerce' ),
            'action' => 'wpinvoice-print',
        );

        return $actions;
    }

    /**
     * Enqueue the row action and column button CSS on the orders screens only.
     *
     * @return void
     */
    public function enqueue_order_list_styles() {
        $screen = get_current_screen();

        if ( ! $screen ) {
            return;
        }

        $valid_screens = array( 'edit-shop_order', 'woocommerce_page_wc-orders' );

        if ( ! in_array( $screen->id, $valid_screens, true ) || ! $this->has_invoice_template() ) {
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
        if ( ! $this->has_invoice_template() ) {
            return $columns;
        }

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

    /**
     * Whether a default invoice template with at least one element exists.
     *
     * Without one the view link opens an empty document, so the column and action stay hidden.
     *
     * @return bool
     */
    private function has_invoice_template() {
        if ( null === $this->has_invoice_template ) {
            $template_repo = new TemplateRepository();
            $template      = $template_repo->get_default();

            $this->has_invoice_template = $template && ! empty( $template['elements'] );
        }

        return $this->has_invoice_template;
    }

}
