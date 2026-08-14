<?php
/**
 * Dashboard Page class.
 *
 * Handles the plugin dashboard page with statistics and quick actions.
 *
 * @package RockyThemes\WPInvoicePro\Admin
 */

namespace RockyThemes\WPInvoicePro\Admin;

use RockyThemes\WPInvoicePro\Database\TemplateRepository;
use RockyThemes\WPInvoicePro\Integration\DocumentViewerPage;
use RockyThemes\WPInvoicePro\Integration\OrderUrls;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class DashboardPage
 *
 * Manages the dashboard UI with statistics and quick actions.
 */
class DashboardPage {


    /**
     * DashboardPage instance.
     *
     * @var DashboardPage|null
     */
    private static $instance = null;

    /**
     * Default orders per page.
     *
     * @var int
     */
    const DEFAULT_PER_PAGE = 10;

    /**
     * Get DashboardPage instance.
     *
     * @return DashboardPage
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
        // Private constructor for singleton.
    }

    /**
     * Initialize AJAX handlers.
     *
     * @return void
     */
    public function init() {
        add_action( 'wp_ajax_wpinvoice_generate_invoice', array( $this, 'ajax_generate_invoice' ) );
    }

    /**
     * AJAX handler for generating invoice.
     *
     * @return void
     */
    public function ajax_generate_invoice() {
        check_ajax_referer( 'wpinvoice_pro_admin', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;

        if ( ! $order_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid order ID.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            wp_send_json_error( array( 'message' => __( 'Order not found.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        // Generate invoice number using existing WooCommerceIntegration method.
        $integration    = \RockyThemes\WPInvoicePro\Integration\WooCommerceIntegration::get_instance();
        $invoice_number = $integration->generate_invoice_number( $order_id );

        wp_send_json_success( array(
            'order_id'       => $order_id,
            'invoice_number' => $invoice_number,
            'view_url'       => OrderUrls::get_view_url( $order_id ),
        ) );
    }

    /**
     * Get user's orders per page preference.
     *
     * @return int
     */
    private function get_per_page() {
        $user_id  = get_current_user_id();
        $per_page = get_user_meta( $user_id, 'wpinvoice_orders_per_page', true );

        if ( empty( $per_page ) || $per_page < 1 ) {
            $per_page = self::DEFAULT_PER_PAGE;
        }

        return absint( $per_page );
    }

    /**
     * Get orders count for dashboard.
     *
     * @param string $filter Filter type: 'all', 'with_invoice', 'without_invoice'.
     * @return int Total count.
     */
    public function get_orders_count( $filter = 'all' ) {
        $args = array(
            'type'   => 'shop_order',
            'limit'  => -1,
            'return' => 'ids',
            'status' => array( 'completed', 'processing', 'on-hold' ),
        );

        if ( 'with_invoice' === $filter ) {
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin-only dashboard screen; this only feeds the pager total and returns ids only.
            $args['meta_query'] = array(
                array(
                    'key'     => '_wpinvoice_number',
                    'compare' => 'EXISTS',
                ),
            );
        } elseif ( 'without_invoice' === $filter ) {
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin-only dashboard screen; this only feeds the pager total and returns ids only.
            $args['meta_query'] = array(
                array(
                    'key'     => '_wpinvoice_number',
                    'compare' => 'NOT EXISTS',
                ),
            );
        }

        return count( wc_get_orders( $args ) );
    }

    /**
     * Get orders for dashboard with pagination and filtering.
     *
     * @param int    $limit  Number of orders to retrieve.
     * @param int    $offset Offset for pagination.
     * @param string $filter Filter type: 'all', 'with_invoice', 'without_invoice'.
     * @return array Orders data.
     */
    public function get_orders_for_dashboard( $limit = 10, $offset = 0, $filter = 'all' ) {
        $args = array(
            'type'    => 'shop_order',
            'limit'   => $limit,
            'offset'  => $offset,
            'orderby' => 'date',
            'order'   => 'DESC',
            'status'  => array( 'completed', 'processing', 'on-hold' ),
        );

        if ( 'with_invoice' === $filter ) {
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin-only screen, the query is paginated and bounded.
            $args['meta_query'] = array(
                array(
                    'key'     => '_wpinvoice_number',
                    'compare' => 'EXISTS',
                ),
            );
        } elseif ( 'without_invoice' === $filter ) {
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin-only screen, the query is paginated and bounded.
            $args['meta_query'] = array(
                array(
                    'key'     => '_wpinvoice_number',
                    'compare' => 'NOT EXISTS',
                ),
            );
        }

        $orders = wc_get_orders( $args );

        if ( empty( $orders ) ) {
            return array();
        }

        $result = array();

        foreach ( $orders as $order ) {
            // Defensive: skip refunds or anything that isn't a real order.
            if ( ! $order instanceof \WC_Order ) {
                continue;
            }

            $order_id       = $order->get_id();
            $invoice_number = $order->get_meta( '_wpinvoice_number' );
            $invoice_date   = $order->get_meta( '_wpinvoice_date' );

            $result[] = array(
                'order_id'       => $order_id,
                'order_number'   => $order->get_order_number(),
                'invoice_number' => $invoice_number ? $invoice_number : '',
                'has_invoice'    => ! empty( $invoice_number ),
                'customer_name'  => $order->get_formatted_billing_full_name(),
                'date'           => $invoice_date ? date_i18n( get_option( 'date_format' ), strtotime( $invoice_date ) ) : $order->get_date_created()->date_i18n( get_option( 'date_format' ) ),
                'total'          => $order->get_formatted_order_total(),
                'order_edit_url' => $order->get_edit_order_url(),
                'view_url'       => OrderUrls::get_view_url( $order_id ),
            );
        }

        return $result;
    }

    /**
     * Render the dashboard page.
     *
     * @return void
     */
    public function render() {
        // Handle bulk print form submission (redirects if valid).

        $stats = $this->get_statistics();

        // Pagination parameters.
        $per_page = $this->get_per_page();
        $paged    = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $filter   = isset( $_GET['order_filter'] ) ? sanitize_key( wp_unslash( $_GET['order_filter'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        // Validate filter.
        if ( ! in_array( $filter, array( 'all', 'with_invoice', 'without_invoice' ), true ) ) {
            $filter = 'all';
        }

        // Calculate offset.
        $offset = ( $paged - 1 ) * $per_page;

        // Get orders and total count.
        $orders      = $this->get_orders_for_dashboard( $per_page, $offset, $filter );
        $total_items = $this->get_orders_count( $filter );
        $total_pages = ceil( $total_items / $per_page );

        // Build base URL for pagination and filter links.
        $base_url = admin_url( 'admin.php?page=wpinvoice' );
        ?>
        <div class="wpinvoice-dashboard">
            <!-- Statistics Cards -->
            <div class="wpinvoice-stats-grid">
                <div class="wpinvoice-stat-card">
                    <div class="stat-icon">
                        <span class="dashicons dashicons-media-document"></span>
                    </div>
                    <div class="stat-content">
                        <span class="stat-value"><?php echo esc_html( $stats['total_invoices'] ); ?></span>
                        <span class="stat-label"><?php esc_html_e( 'Total Invoices', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                    </div>
                </div>

                <div class="wpinvoice-stat-card">
                    <div class="stat-icon stat-icon-blue">
                        <span class="dashicons dashicons-calendar-alt"></span>
                    </div>
                    <div class="stat-content">
                        <span class="stat-value"><?php echo esc_html( $stats['invoices_this_month'] ); ?></span>
                        <span class="stat-label"><?php esc_html_e( 'This Month', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                    </div>
                </div>

                <div class="wpinvoice-stat-card">
                    <div class="stat-icon stat-icon-green">
                        <span class="dashicons dashicons-layout"></span>
                    </div>
                    <div class="stat-content">
                        <span class="stat-value"><?php echo esc_html( $stats['total_templates'] ); ?></span>
                        <span class="stat-label"><?php esc_html_e( 'Templates', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                    </div>
                </div>

                <div class="wpinvoice-stat-card">
                    <div class="stat-icon stat-icon-purple">
                        <span class="dashicons dashicons-chart-bar"></span>
                    </div>
                    <div class="stat-content">
                        <span class="stat-value">
                            <?php
                            if ( ! empty( $stats['revenue_by_currency'] ) ) {
                                $revenue_parts = array();
                                foreach ( $stats['revenue_by_currency'] as $currency => $amount ) {
                                    $revenue_parts[] = wc_price( $amount, array( 'currency' => $currency ) );
                                }
                                echo wp_kses_post( implode( '<br>', $revenue_parts ) );
                            } else {
                                echo wp_kses_post( wc_price( 0 ) );
                            }
                            ?>
                        </span>
                        <span class="stat-label"><?php esc_html_e( 'Invoiced Revenue', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                    </div>
                </div>
            </div>

            <div class="wpinvoice-dashboard-columns">
                <!-- Recent Orders -->
                <div class="wpinvoice-dashboard-main">
                    <div class="wpinvoice-card">
                        <div class="wpinvoice-card-header wpinvoice-card-header-flex">
                            <h2><?php esc_html_e( 'Recent Orders', 'rockythemes-invoice-builder-for-woocommerce' ); ?></h2>
                            <div class="wpinvoice-orders-filter">
                                <select id="wpinvoice-order-filter">
                                    <option value="<?php echo esc_url( add_query_arg( 'order_filter', 'all', $base_url ) ); ?>" <?php selected( $filter, 'all' ); ?>>
                                        <?php esc_html_e( 'All Orders', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                    </option>
                                    <option value="<?php echo esc_url( add_query_arg( 'order_filter', 'with_invoice', $base_url ) ); ?>" <?php selected( $filter, 'with_invoice' ); ?>>
                                        <?php esc_html_e( 'With Invoice', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                    </option>
                                    <option value="<?php echo esc_url( add_query_arg( 'order_filter', 'without_invoice', $base_url ) ); ?>" <?php selected( $filter, 'without_invoice' ); ?>>
                                        <?php esc_html_e( 'Without Invoice', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                    </option>
                                </select>
                            </div>
                        </div>
                        <div class="wpinvoice-card-body">
                            <?php if ( ! empty( $orders ) ) : ?>
                                <form method="post" id="wpinvoice-dashboard-bulk-form">
                                    <!-- Bulk Actions Bar -->
                                    <div class="wpinvoice-bulk-actions-bar" id="wpinvoice-bulk-bar" style="display: none;">
                                        <span class="wpinvoice-selected-count">
                                            <span id="wpinvoice-selected-num">0</span> <?php esc_html_e( 'selected', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                        </span>
                                        <button type="submit" name="wpinvoice_bulk_action" value="generate_invoice" id="wpinvoice-bulk-generate-btn" class="button button-primary">
                                            <span class="dashicons dashicons-media-document"></span>
                                            <?php esc_html_e( 'Generate Invoice', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                        </button>
                                    </div>

                                    <table class="wpinvoice-recent-invoices-table">
                                        <thead>
                                            <tr>
                                                <th class="check-column">
                                                    <input type="checkbox" id="wpinvoice-select-all" title="<?php esc_attr_e( 'Select All', 'rockythemes-invoice-builder-for-woocommerce' ); ?>">
                                                </th>
                                                <th><?php esc_html_e( 'Invoice #', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                                                <th><?php esc_html_e( 'Order', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                                                <th><?php esc_html_e( 'Customer', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                                                <th><?php esc_html_e( 'Date', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                                                <th><?php esc_html_e( 'Total', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                                                <th><?php esc_html_e( 'Actions', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ( $orders as $order_data ) : ?>
                                                <tr>
                                                    <td class="check-column">
                                                        <input type="checkbox" name="order_ids[]" value="<?php echo esc_attr( $order_data['order_id'] ); ?>" data-has-invoice="<?php echo $order_data['has_invoice'] ? '1' : '0'; ?>">
                                                    </td>
                                                    <td>
                                                        <?php if ( $order_data['has_invoice'] ) : ?>
                                                            <strong><?php echo esc_html( $order_data['invoice_number'] ); ?></strong>
                                                        <?php else : ?>
                                                            <span class="wpinvoice-no-invoice-badge"><?php esc_html_e( 'No Invoice', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <a href="<?php echo esc_url( $order_data['order_edit_url'] ); ?>">
                                                            #<?php echo esc_html( $order_data['order_number'] ); ?>
                                                        </a>
                                                    </td>
                                                    <td><?php echo esc_html( $order_data['customer_name'] ); ?></td>
                                                    <td><?php echo esc_html( $order_data['date'] ); ?></td>
                                                    <td><?php echo wp_kses_post( $order_data['total'] ); ?></td>
                                                    <td>
                                                        <?php if ( $order_data['has_invoice'] ) : ?>
                                                            <a href="<?php echo esc_url( $order_data['view_url'] ); ?>"
                                                               class="button button-small"
                                                               target="_blank"
                                                               title="<?php esc_attr_e( 'View Invoice', 'rockythemes-invoice-builder-for-woocommerce' ); ?>">
                                                                <span class="dashicons dashicons-visibility"></span>
                                                            </a>
                                                        <?php else : ?>
                                                            <span class="button button-small button-disabled" title="<?php esc_attr_e( 'No invoice generated', 'rockythemes-invoice-builder-for-woocommerce' ); ?>">
                                                                <span class="dashicons dashicons-visibility"></span>
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </form>

                                <?php if ( $total_pages > 1 ) : ?>
                                    <div class="tablenav bottom">
                                        <div class="tablenav-pages">
                                            <span class="displaying-num">
                                                <?php
                                                printf(
                                                    /* translators: %s: Number of items */
                                                    esc_html( _n( '%s item', '%s items', $total_items, 'rockythemes-invoice-builder-for-woocommerce' ) ),
                                                    esc_html( number_format_i18n( $total_items ) )
                                                );
                                                ?>
                                            </span>
                                            <?php
                                            $pagination_args = array(
                                                'base'      => add_query_arg( 'paged', '%#%', add_query_arg( 'order_filter', $filter, $base_url ) ),
                                                'format'    => '',
                                                'current'   => $paged,
                                                'total'     => $total_pages,
                                                'prev_text' => '&laquo;',
                                                'next_text' => '&raquo;',
                                            );
                                            echo wp_kses_post( paginate_links( $pagination_args ) );
                                            ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php else : ?>
                                <div class="wpinvoice-no-data">
                                    <span class="dashicons dashicons-media-document"></span>
                                    <?php if ( 'with_invoice' === $filter ) : ?>
                                        <p><?php esc_html_e( 'No orders with invoices found.', 'rockythemes-invoice-builder-for-woocommerce' ); ?></p>
                                    <?php elseif ( 'without_invoice' === $filter ) : ?>
                                        <p><?php esc_html_e( 'No orders without invoices found.', 'rockythemes-invoice-builder-for-woocommerce' ); ?></p>
                                    <?php else : ?>
                                        <p><?php esc_html_e( 'No orders found.', 'rockythemes-invoice-builder-for-woocommerce' ); ?></p>
                                        <p class="description">
                                            <?php esc_html_e( 'Orders will appear here once they are created.', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="wpinvoice-dashboard-sidebar">
                    <!-- Quick Actions -->
                    <div class="wpinvoice-card">
                        <div class="wpinvoice-card-header">
                            <h2><?php esc_html_e( 'Quick Actions', 'rockythemes-invoice-builder-for-woocommerce' ); ?></h2>
                        </div>
                        <div class="wpinvoice-card-body">
                            <div class="wpinvoice-quick-actions">
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpinvoice-templates' ) ); ?>" class="wpinvoice-quick-action">
                                    <span class="dashicons dashicons-plus-alt"></span>
                                    <span><?php esc_html_e( 'Create Template', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                                </a>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpinvoice-settings' ) ); ?>" class="wpinvoice-quick-action">
                                    <span class="dashicons dashicons-admin-settings"></span>
                                    <span><?php esc_html_e( 'Settings', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                                </a>
                                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=shop_order' ) ); ?>" class="wpinvoice-quick-action">
                                    <span class="dashicons dashicons-cart"></span>
                                    <span><?php esc_html_e( 'View Orders', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Getting Started -->
                    <div class="wpinvoice-card">
                        <div class="wpinvoice-card-header">
                            <h2><?php esc_html_e( 'Getting Started', 'rockythemes-invoice-builder-for-woocommerce' ); ?></h2>
                        </div>
                        <div class="wpinvoice-card-body">
                            <ul class="wpinvoice-checklist">
                                <?php
                                $settings = get_option( SettingsPage::OPTION_NAME, array() );
                                $has_company = ! empty( $settings['company_name'] );
                                $has_template = $stats['total_templates'] > 0;
                                $has_invoice = $stats['total_invoices'] > 0;
                                ?>
                                <li class="<?php echo $has_company ? 'completed' : ''; ?>">
                                    <span class="dashicons <?php echo $has_company ? 'dashicons-yes-alt' : 'dashicons-marker'; ?>"></span>
                                    <?php if ( $has_company ) : ?>
                                        <?php esc_html_e( 'Company details configured', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                    <?php else : ?>
                                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpinvoice-settings' ) ); ?>">
                                            <?php esc_html_e( 'Add company details', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                        </a>
                                    <?php endif; ?>
                                </li>
                                <li class="<?php echo $has_template ? 'completed' : ''; ?>">
                                    <span class="dashicons <?php echo $has_template ? 'dashicons-yes-alt' : 'dashicons-marker'; ?>"></span>
                                    <?php if ( $has_template ) : ?>
                                        <?php esc_html_e( 'Invoice template created', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                    <?php else : ?>
                                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpinvoice-templates' ) ); ?>">
                                            <?php esc_html_e( 'Create your first template', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                        </a>
                                    <?php endif; ?>
                                </li>
                                <li class="<?php echo $has_invoice ? 'completed' : ''; ?>">
                                    <span class="dashicons <?php echo $has_invoice ? 'dashicons-yes-alt' : 'dashicons-marker'; ?>"></span>
                                    <?php if ( $has_invoice ) : ?>
                                        <?php esc_html_e( 'First invoice generated', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                    <?php else : ?>
                                        <?php esc_html_e( 'Generate your first invoice', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                    <?php endif; ?>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Plugin Info -->
                    <div class="wpinvoice-card">
                        <div class="wpinvoice-card-header">
                            <h2>Invoice Builder</h2>
                        </div>
                        <div class="wpinvoice-card-body">
                            <p class="wpinvoice-version">
                                <?php
                                printf(
                                    /* translators: %s: Plugin version */
                                    esc_html__( 'Version %s', 'rockythemes-invoice-builder-for-woocommerce' ),
                                    esc_html( WPINVOICE_IBWC_VERSION )
                                );
                                ?>
                            </p>
                            <p class="description">
                                <?php esc_html_e( 'Professional invoice and receipt generator for WooCommerce.', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                            </p>
                            <div class="wpinvoice-plugin-links">
                                <a href="https://docs.wpinvoice.pro" target="_blank" rel="noopener noreferrer">
                                    <?php esc_html_e( 'Documentation', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                </a>
                                <span class="separator">|</span>
                                <?php // Support runs through Intercom on the main site, not a separate /support page. ?>
                                <a href="https://wpinvoice.pro" target="_blank" rel="noopener noreferrer">
                                    <?php esc_html_e( 'Support', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Get dashboard statistics.
     *
     * @return array Statistics data.
     */
    private function get_statistics() {
        // Total invoices (orders with invoice number meta) - HPOS compatible.
        $invoiced_orders = wc_get_orders( array(
            'type'       => 'shop_order',
            'limit'      => -1,
            'return'     => 'ids',
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin-only dashboard screen; this is the "total invoices" tile and it returns ids only.
            'meta_query' => array(
                array(
                    'key'     => '_wpinvoice_number',
                    'compare' => 'EXISTS',
                ),
            ),
        ) );
        $total_invoices = count( $invoiced_orders );

        // Invoices this month - HPOS compatible.
        $first_day_of_month = gmdate( 'Y-m-01 00:00:00' );
        $invoices_this_month_orders = wc_get_orders( array(
            'type'         => 'shop_order',
            'limit'        => -1,
            'return'       => 'ids',
            'date_created' => '>=' . strtotime( $first_day_of_month ),
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin-only dashboard screen; this is the "invoices this month" tile, already narrowed by date_created and returning ids only.
            'meta_query'   => array(
                array(
                    'key'     => '_wpinvoice_number',
                    'compare' => 'EXISTS',
                ),
            ),
        ) );
        $invoices_this_month = count( $invoices_this_month_orders );

        // Total templates.
        $template_repo = new TemplateRepository();
        $templates = $template_repo->get_all();
        $total_templates = count( $templates );

        // Total revenue from invoiced orders - HPOS compatible, grouped by currency.
        $revenue_by_currency = array();
        if ( ! empty( $invoiced_orders ) ) {
            foreach ( $invoiced_orders as $order_id ) {
                $order = wc_get_order( $order_id );
                if ( $order ) {
                    $currency = $order->get_currency();
                    if ( ! isset( $revenue_by_currency[ $currency ] ) ) {
                        $revenue_by_currency[ $currency ] = 0;
                    }
                    $revenue_by_currency[ $currency ] += floatval( $order->get_total() );
                }
            }
        }

        return array(
            'total_invoices'       => intval( $total_invoices ),
            'invoices_this_month'  => intval( $invoices_this_month ),
            'total_templates'      => intval( $total_templates ),
            'revenue_by_currency'  => $revenue_by_currency,
        );
    }

    /**
     * Get recent invoices.
     *
     * @param int $limit Number of invoices to retrieve.
     * @return array Recent invoices data.
     */
    private function get_recent_invoices( $limit = 10 ) {
        // Get orders with invoice numbers, ordered by date desc - HPOS compatible.
        $orders = wc_get_orders( array(
            'type'       => 'shop_order',
            'limit'      => $limit,
            'orderby'    => 'date',
            'order'      => 'DESC',
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin-only screen, the query is paginated and bounded.
            'meta_query' => array(
                array(
                    'key'     => '_wpinvoice_number',
                    'compare' => 'EXISTS',
                ),
            ),
        ) );

        if ( empty( $orders ) ) {
            return array();
        }

        $invoices = array();

        foreach ( $orders as $order ) {
            // Defensive: skip refunds or anything that isn't a real order.
            if ( ! $order instanceof \WC_Order ) {
                continue;
            }

            $order_id = $order->get_id();
            $invoice_number = $order->get_meta( '_wpinvoice_number' );
            $invoice_date = $order->get_meta( '_wpinvoice_date' );

            $invoices[] = array(
                'order_id'       => $order_id,
                'order_number'   => $order->get_order_number(),
                'invoice_number' => $invoice_number,
                'customer_name'  => $order->get_formatted_billing_full_name(),
                'date'           => $invoice_date ? date_i18n( get_option( 'date_format' ), strtotime( $invoice_date ) ) : $order->get_date_created()->date_i18n( get_option( 'date_format' ) ),
                'total'          => $order->get_formatted_order_total(),
                'order_edit_url' => $order->get_edit_order_url(),
                'view_url'       => OrderUrls::get_view_url( $order_id ),
            );
        }

        return $invoices;
    }

}
