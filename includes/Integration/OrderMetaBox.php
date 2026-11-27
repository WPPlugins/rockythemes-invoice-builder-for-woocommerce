<?php
/**
 * Order edit screen meta box (invoice actions).
 *
 * @package RockyThemes\WPInvoicePro\Integration
 */

namespace RockyThemes\WPInvoicePro\Integration;

use RockyThemes\WPInvoicePro\Database\TemplateRepository;
use RockyThemes\WPInvoicePro\PDF\InvoiceService;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * "Invoice" meta box on the order edit screen (HPOS and legacy) and its two AJAX endpoints.
 */
class OrderMetaBox {


    /**
     * Invoice service (used by the regenerate endpoint to clear the PDF cache).
     *
     * @var InvoiceService
     */
    private $invoice_service;

    /**
     * Cached result of has_invoice_template().
     *
     * @var bool|null
     */
    private $has_invoice_template = null;

    /**
     * Constructor.
     *
     * @param InvoiceService $invoice_service Shared invoice service.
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
        add_action( 'add_meta_boxes', array( $this, 'add_order_meta_box' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'wp_ajax_wpinvoice_regenerate_invoice', array( $this, 'ajax_regenerate_invoice' ) );
    }

    /**
     * The order edit screen id, HPOS or CPT.
     *
     * @return string
     */
    private function get_order_screen_id() {
        return wc_get_container()
            ->get( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class )
            ->custom_orders_table_usage_is_enabled()
                ? wc_get_page_screen_id( 'shop-order' )
                : 'shop_order';
    }

    /**
     * Enqueue the meta box style and script on the order edit screen only.
     *
     * @return void
     */
    public function enqueue_assets() {
        $screen = get_current_screen();

        if ( ! $screen || $screen->id !== $this->get_order_screen_id() || ! $this->has_invoice_template() ) {
            return;
        }

        wp_enqueue_style(
            'wpinvoice-pro-order-meta-box',
            WPINVOICE_IBWC_URL . 'assets/css/order-meta-box.css',
            array(),
            WPINVOICE_IBWC_VERSION . '.' . filemtime( WPINVOICE_IBWC_PATH . 'assets/css/order-meta-box.css' )
        );

        wp_enqueue_script(
            'wpinvoice-pro-order-meta-box',
            WPINVOICE_IBWC_URL . 'assets/js/order-meta-box.js',
            array( 'jquery' ),
            WPINVOICE_IBWC_VERSION . '.' . filemtime( WPINVOICE_IBWC_PATH . 'assets/js/order-meta-box.js' ),
            true
        );

        wp_localize_script(
            'wpinvoice-pro-order-meta-box',
            'wpinvoiceOrderMetaBox',
            array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'i18n'    => array(
                    'failed'        => __( 'Failed to regenerate invoice.', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'requestFailed' => __( 'Request failed.', 'rockythemes-invoice-builder-for-woocommerce' ),
                ),
            )
        );
    }

    /**
     * Register the meta box with WooCommerce's correct screen (HPOS or CPT).
     *
     * @return void
     */
    public function add_order_meta_box() {
        if ( ! $this->has_invoice_template() ) {
            return;
        }

        $screen = $this->get_order_screen_id();

        add_meta_box(
            'wpinvoice_pro_meta_box',
            __( 'Invoice', 'rockythemes-invoice-builder-for-woocommerce' ),
            array( $this, 'render_order_meta_box' ),
            $screen,
            'side',
            'high'
        );
    }

    /**
     * Whether a default invoice template with at least one element exists.
     *
     * Without one View and Download open an empty document, so the meta box stays hidden.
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

    /**
     * Render meta box content.
     *
     * @param \WP_Post|\WC_Order $post_or_order Post object or WC Order.
     * @return void
     */
    public function render_order_meta_box( $post_or_order ) {
        $order = $post_or_order instanceof \WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );

        if ( ! $order ) {
            echo '<p>' . esc_html__( 'Order not found.', 'rockythemes-invoice-builder-for-woocommerce' ) . '</p>';
            return;
        }

        $order_id       = $order->get_id();
        $invoice_number = $order->get_meta( '_wpinvoice_number' );
        $invoice_date   = $order->get_meta( '_wpinvoice_date' );

        wp_nonce_field( 'wpinvoice_meta_box', 'wpinvoice_meta_box_nonce' );
        ?>
        <div class="wpinvoice-meta-box">
            <?php if ( $invoice_number ) : ?>
                <p class="wpinvoice-number">
                    <strong><?php esc_html_e( 'Invoice #:', 'rockythemes-invoice-builder-for-woocommerce' ); ?></strong>
                    <?php echo esc_html( $invoice_number ); ?>
                </p>
                <?php if ( $invoice_date ) : ?>
                    <p class="wpinvoice-date">
                        <strong><?php esc_html_e( 'Date:', 'rockythemes-invoice-builder-for-woocommerce' ); ?></strong>
                        <?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $invoice_date ) ) ); ?>
                    </p>
                <?php endif; ?>
            <?php else : ?>
                <p class="wpinvoice-no-invoice">
                    <?php esc_html_e( 'No invoice generated yet.', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                </p>
            <?php endif; ?>

            <div class="wpinvoice-actions">
                <a href="<?php echo esc_url( OrderUrls::get_view_url( $order_id ) ); ?>"
                   class="button wpinvoice-view-btn"
                   target="_blank">
                    <span class="dashicons dashicons-visibility"></span>
                    <?php esc_html_e( 'View', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                </a>
                <a href="<?php echo esc_url( OrderUrls::get_pdf_url( $order_id, 'download' ) ); ?>"
                   class="button wpinvoice-download-btn">
                    <span class="dashicons dashicons-download"></span>
                    <?php esc_html_e( 'Download', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                </a>
                <?php if ( \RockyThemes\WPInvoicePro\EInvoice\EInvoiceService::enabled() ) : ?>
                <a href="<?php echo esc_url( OrderUrls::get_xml_url( $order_id ) ); ?>"
                   class="button wpinvoice-download-xml-btn">
                    <span class="dashicons dashicons-media-code"></span>
                    <?php esc_html_e( 'Download XML', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                </a>
                <?php endif; ?>
                <button type="button"
                        class="button wpinvoice-regenerate-btn"
                        data-order-id="<?php echo esc_attr( $order_id ); ?>"
                        data-doc="invoice">
                    <span class="dashicons dashicons-update"></span>
                    <?php esc_html_e( 'Regenerate', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                </button>
            </div>

            <?php
            // Receipt section, once a receipt template has been designed.
            $receipt_repo     = new TemplateRepository();
            $receipt_template = $receipt_repo->has_designed_default( 'receipt' ) ? $receipt_repo->get_default( 'receipt' ) : null;
            if ( $receipt_template ) :
            ?>
                <hr style="margin: 10px 0;">
                <p style="margin: 5px 0;"><strong><?php esc_html_e( 'Receipt', 'rockythemes-invoice-builder-for-woocommerce' ); ?></strong></p>
                <div class="wpinvoice-actions">
                    <a href="<?php echo esc_url( OrderUrls::get_view_url( $order_id, 'receipt' ) ); ?>"
                       class="button wpinvoice-view-btn"
                       target="_blank">
                        <span class="dashicons dashicons-visibility"></span>
                        <?php esc_html_e( 'View', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </a>
                    <a href="<?php echo esc_url( OrderUrls::get_pdf_url( $order_id, 'download', $receipt_template['id'] ) ); ?>"
                       class="button wpinvoice-download-btn">
                        <span class="dashicons dashicons-download"></span>
                        <?php esc_html_e( 'Download', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </a>
                    <button type="button"
                            class="button wpinvoice-regenerate-btn"
                            data-order-id="<?php echo esc_attr( $order_id ); ?>"
                            data-doc="receipt">
                        <span class="dashicons dashicons-update"></span>
                        <?php esc_html_e( 'Regenerate', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </button>
                </div>
            <?php endif; ?>

        </div>
        <?php
    }

    /**
     * AJAX handler: drop a stored PDF so the next email or download builds it from the current template.
     *
     * For an invoice it also makes sure the order has an invoice number.
     *
     * @return void
     */
    public function ajax_regenerate_invoice() {
        check_ajax_referer( 'wpinvoice_meta_box', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
        $doc      = isset( $_POST['doc'] ) ? sanitize_key( wp_unslash( $_POST['doc'] ) ) : 'invoice';

        if ( ! $order_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid order ID.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        if ( 'receipt' === $doc ) {
            $this->invoice_service->deleteReceiptCache( $order_id );
            wp_send_json_success();
        }

        try {
            $this->invoice_service->deleteInvoiceCache( $order_id );
            ( new \RockyThemes\WPInvoicePro\EInvoice\EInvoiceService() )->delete_invoice_file( $order_id );
            InvoiceNumberGenerator::get_instance()->generate( $order_id );

            wp_send_json_success( array( 'message' => __( 'Invoice regenerated successfully.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        } catch ( \Exception $e ) {
            wp_send_json_error( array( 'message' => $e->getMessage() ) );
        }
    }
}
