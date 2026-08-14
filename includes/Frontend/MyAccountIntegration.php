<?php
/**
 * My Account Integration class.
 *
 * Handles customer-facing invoice features on My Account pages.
 *
 * @package RockyThemes\WPInvoicePro\Frontend
 */

namespace RockyThemes\WPInvoicePro\Frontend;

use RockyThemes\WPInvoicePro\Integration\WooCommerceIntegration;
use RockyThemes\WPInvoicePro\Integration\DocumentViewerPage;
use RockyThemes\WPInvoicePro\Integration\OrderUrls;
use RockyThemes\WPInvoicePro\Database\TemplateRepository;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class MyAccountIntegration
 *
 * Adds invoice download functionality to customer My Account area.
 */
class MyAccountIntegration {

    /**
     * MyAccountIntegration instance.
     *
     * @var MyAccountIntegration|null
     */
    private static $instance = null;

    /**
     * Get MyAccountIntegration instance.
     *
     * @return MyAccountIntegration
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
        $this->init_hooks();
    }

    /**
     * Initialize hooks.
     *
     * @return void
     */
    private function init_hooks() {
        // Add invoice download button to orders list in My Account.
        add_filter( 'woocommerce_my_account_my_orders_actions', array( $this, 'add_invoice_action_to_orders' ), 10, 2 );

        // Add invoice button to single order view in My Account.
        add_action( 'woocommerce_order_details_after_order_table', array( $this, 'add_invoice_button_to_order_details' ) );


        // Register endpoint for invoice viewer page.
        add_action( 'init', array( $this, 'add_rewrite_endpoint' ) );

        // Intercept view-invoice endpoint before template renders.
        add_action( 'template_redirect', array( $this, 'maybe_render_invoice_viewer' ) );

        // Add query vars.
        add_filter( 'query_vars', array( $this, 'add_query_vars' ) );

        // Add styles for invoice buttons.
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
    }

    /**
     * Add invoice download action to orders list.
     *
     * @param array     $actions Current actions.
     * @param \WC_Order $order   Order object.
     * @return array Modified actions.
     */
    public function add_invoice_action_to_orders( $actions, $order ) {
        // Don't add the action on the single order view page (we have dedicated buttons there).
        if ( is_wc_endpoint_url( 'view-order' ) ) {
            return $actions;
        }

        // Only show for eligible order statuses.
        $eligible_statuses = apply_filters(
            'wpinvoice_pro_eligible_statuses',
            array( 'completed', 'processing' )
        );

        if ( ! in_array( $order->get_status(), $eligible_statuses, true ) ) {
            return $actions;
        }

        // Check if invoices are enabled for customers (default: disabled).
        $settings = get_option( 'wpinvoice_pro_settings', array() );
        if ( $settings['disable_customer_downloads'] ?? true ) {
            return $actions;
        }

        // Add invoice action (opens HTML invoice viewer).
        $actions['wpinvoice_download'] = array(
            'url'  => $this->get_view_invoice_url( $order->get_id() ),
            'name' => __( 'Invoice', 'rockythemes-invoice-builder-for-woocommerce' ),
        );

        return $actions;
    }

    /**
     * Add invoice button to single order details page.
     *
     * @param \WC_Order $order Order object.
     * @return void
     */
    public function add_invoice_button_to_order_details( $order ) {
        // Only show for eligible order statuses.
        $eligible_statuses = apply_filters(
            'wpinvoice_pro_eligible_statuses',
            array( 'completed', 'processing' )
        );

        if ( ! in_array( $order->get_status(), $eligible_statuses, true ) ) {
            return;
        }

        // Check if invoices are enabled for customers (default: disabled).
        $settings = get_option( 'wpinvoice_pro_settings', array() );
        if ( $settings['disable_customer_downloads'] ?? true ) {
            return;
        }

        $view_url     = $this->get_view_invoice_url( $order->get_id() );
        $download_url = $this->get_pdf_download_url( $order->get_id() );
        ?>
        <div class="wpinvoice-order-actions">
            <h2><?php esc_html_e( 'Invoice', 'rockythemes-invoice-builder-for-woocommerce' ); ?></h2>
            <p class="wpinvoice-actions-wrap">
                <a href="<?php echo esc_url( $view_url ); ?>"
                   class="button wpinvoice-view-invoice"
                   target="_blank">
                    <?php esc_html_e( 'View Invoice', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                </a>
                <a href="<?php echo esc_url( $download_url ); ?>"
                   class="button wpinvoice-download-invoice">
                    <?php esc_html_e( 'Download Invoice', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                </a>
            </p>
        </div>
        <?php
    }

    /**
     * Get View Invoice URL (opens the React invoice viewer page).
     *
     * @param int $order_id Order ID.
     * @return string URL.
     */
    private function get_view_invoice_url( $order_id ) {
        return add_query_arg(
            array(
                'nonce' => wp_create_nonce( 'wpinvoice_view_' . $order_id ),
            ),
            wc_get_endpoint_url( 'view-invoice', $order_id, wc_get_page_permalink( 'myaccount' ) )
        );
    }

    /**
     * Get PDF download URL (direct REST API download).
     *
     * @param int $order_id Order ID.
     * @return string URL.
     */
    private function get_pdf_download_url( $order_id ) {
        // Reuse the shared builder (adds action as a real query param so the
        // route matches on Plain permalinks too).
        return OrderUrls::get_pdf_url( $order_id, 'download' );
    }

    /**
     * Add rewrite endpoint for invoice viewing.
     *
     * @return void
     */
    public function add_rewrite_endpoint() {
        add_rewrite_endpoint( 'view-invoice', EP_ROOT | EP_PAGES );

        // Self-heal the rewrite rules. The activation flush can miss this endpoint
        // because add_rewrite_endpoint() runs on 'init', which has already fired by
        // the time the activation hook runs - so pretty-permalink sites 404 on
        // /my-account/view-invoice/{id}/ until permalinks are re-saved. Flush once
        // per plugin version, after the endpoint has been registered just above.
        $rewrite_version = defined( 'WPINVOICE_IBWC_VERSION' ) ? WPINVOICE_IBWC_VERSION : '1';
        if ( get_option( 'wpinvoice_pro_rewrite_version' ) !== $rewrite_version ) {
            flush_rewrite_rules( false );
            update_option( 'wpinvoice_pro_rewrite_version', $rewrite_version );
        }
    }

    /**
     * Add query vars.
     *
     * @param array $vars Query vars.
     * @return array Modified query vars.
     */
    public function add_query_vars( $vars ) {
        $vars[] = 'view-invoice';
        return $vars;
    }

    /**
     * Intercept the view-invoice endpoint on template_redirect (before any output).
     *
     * Renders a standalone page with the React invoice viewer,
     * identical to the admin View Invoice experience.
     *
     * @return void
     */
    public function maybe_render_invoice_viewer() {
        global $wp_query;

        // Only act on the view-invoice endpoint.
        if ( ! isset( $wp_query->query_vars['view-invoice'] ) ) {
            return;
        }

        $order_id = absint( $wp_query->query_vars['view-invoice'] );
        if ( ! $order_id ) {
            return;
        }

        // Verify nonce.
        $nonce = isset( $_GET['nonce'] ) ? sanitize_key( wp_unslash( $_GET['nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'wpinvoice_view_' . $order_id ) ) {
            wc_add_notice( __( 'Invalid or expired link. Please try again.', 'rockythemes-invoice-builder-for-woocommerce' ), 'error' );
            wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
            exit;
        }

        // Verify user is logged in.
        if ( ! is_user_logged_in() ) {
            wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
            exit;
        }

        // Get order and verify ownership.
        $order = wc_get_order( $order_id );
        if ( ! $order || get_current_user_id() !== $order->get_customer_id() ) {
            wc_add_notice( __( 'You do not have permission to view this invoice.', 'rockythemes-invoice-builder-for-woocommerce' ), 'error' );
            wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
            exit;
        }

        // Render the standalone invoice viewer page and exit.
        $this->render_invoice_viewer_page( $order );
        exit;
    }

    /**
     * Render standalone invoice viewer page (same as the admin viewer).
     *
     * @param \WC_Order $order Order object.
     * @return void
     */
    private function render_invoice_viewer_page( $order ) {
        $wc_integration = WooCommerceIntegration::get_instance();

        // Generate invoice number if not yet generated.
        $wc_integration->generate_invoice_number( $order->get_id() );

        // Get default template.
        $template_repo = new TemplateRepository();
        $template      = $template_repo->get_default();

        if ( ! $template ) {
            wp_die( esc_html__( 'No default template found.', 'rockythemes-invoice-builder-for-woocommerce' ) );
        }

        // Format order data (same structure as the admin viewer).
        $order_data           = $wc_integration->format_order_for_preview( $order );
        $order_data['pdfUrl'] = $wc_integration->get_pdf_url( $order->get_id(), 'download' );

        // Company settings.
        $settings = get_option( 'wpinvoice_pro_settings', array() );

        $viewer_data = array(
            'restNonce'       => wp_create_nonce( 'wp_rest' ),
            'template'        => $template,
            'orders'          => array( $order_data ),
            'companySettings' => array(
                'companyName'    => $settings['company_name'] ?? '',
                'companyAddress' => $settings['company_address'] ?? '',
                'companyPhone'   => $settings['company_phone'] ?? '',
                'companyEmail'   => $settings['company_email'] ?? '',
                'companyTaxId'   => $settings['company_tax_id'] ?? '',
                'companyLogo'    => $settings['company_logo'] ?? '',
                'companyLogoUrl' => ! empty( $settings['company_logo'] ) ? wp_get_attachment_image_url( (int) $settings['company_logo'], 'full' ) : '',
                'companyWebsite' => home_url(),
            ),
            'i18n'            => array(
                'invoices'       => __( 'invoices', 'rockythemes-invoice-builder-for-woocommerce' ),
                'invoice'        => __( 'invoice', 'rockythemes-invoice-builder-for-woocommerce' ),
                'print'          => __( 'Print All', 'rockythemes-invoice-builder-for-woocommerce' ),
                'printSingle'    => __( 'Print', 'rockythemes-invoice-builder-for-woocommerce' ),
                'download'       => __( 'Download All', 'rockythemes-invoice-builder-for-woocommerce' ),
                'downloadSingle' => __( 'Download', 'rockythemes-invoice-builder-for-woocommerce' ),
                'downloading'    => __( 'Downloading...', 'rockythemes-invoice-builder-for-woocommerce' ),
                'noData'         => __( 'No data available for printing.', 'rockythemes-invoice-builder-for-woocommerce' ),
            ),
        );

        // The customer viewer always uses the single-document bundle: it never
        // needs the batch ZIP download, so it stays the smaller of the two.
        $asset_file = WPINVOICE_IBWC_PATH . 'build/doc-viewer/index.asset.php';
        $asset      = file_exists( $asset_file )
            ? require $asset_file
            : array(
                'dependencies' => array( 'react', 'wp-element' ),
                'version'      => WPINVOICE_IBWC_VERSION,
            );

        // Output standalone HTML page.
        ?>
        <!DOCTYPE html>
        <html <?php language_attributes(); ?>>
        <head>
            <meta charset="<?php bloginfo( 'charset' ); ?>">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?php echo esc_html__( 'Invoice', 'rockythemes-invoice-builder-for-woocommerce' ) . ' #' . esc_html( $order->get_order_number() ); ?></title>
            <?php
            // Enqueue document viewer assets.
            wp_enqueue_style( 'dashicons' );
            wp_enqueue_style(
                DocumentViewerPage::ASSET_HANDLE,
                WPINVOICE_IBWC_URL . 'build/doc-viewer/index.css',
                array(),
                $asset['version']
            );
            // Fonts ship with the plugin: a customer viewing their invoice
            // never makes a request to a third party.
            \RockyThemes\WPInvoicePro\Core\Assets::add_bundled_fonts_css( DocumentViewerPage::ASSET_HANDLE );
            wp_enqueue_script(
                DocumentViewerPage::ASSET_HANDLE,
                WPINVOICE_IBWC_URL . 'build/doc-viewer/index.js',
                $asset['dependencies'],
                $asset['version'],
                true
            );
            wp_set_script_translations(
                DocumentViewerPage::ASSET_HANDLE,
                'rockythemes-invoice-builder-for-woocommerce',
                WPINVOICE_IBWC_PATH . 'languages'
            );
            wp_localize_script( DocumentViewerPage::ASSET_HANDLE, 'wpinvoiceDocView', $viewer_data );

            wp_head();
            ?>
        </head>
        <body class="wpinvoice-invoice-viewer">
            <div class="wrap wpinvoice-doc-viewer-wrap">
                <div id="wpinvoice-doc-viewer-root"></div>
            </div>
            <?php wp_footer(); ?>
        </body>
        </html>
        <?php
    }

    /**
     * Enqueue the My Account style and script on account pages only.
     *
     * @return void
     */
    public function enqueue_frontend_assets() {
        if ( ! is_account_page() ) {
            return;
        }

        wp_enqueue_style(
            'wpinvoice-pro-my-account',
            WPINVOICE_IBWC_URL . 'assets/css/my-account.css',
            array(),
            WPINVOICE_IBWC_VERSION . '.' . filemtime( WPINVOICE_IBWC_PATH . 'assets/css/my-account.css' )
        );

        wp_enqueue_script(
            'wpinvoice-pro-my-account',
            WPINVOICE_IBWC_URL . 'assets/js/my-account.js',
            array(),
            WPINVOICE_IBWC_VERSION . '.' . filemtime( WPINVOICE_IBWC_PATH . 'assets/js/my-account.js' ),
            true
        );
    }
}
