<?php
/**
 * My Account integration.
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
 * Customer invoice access in My Account.
 */
class MyAccountIntegration {

    /**
     * MyAccountIntegration instance.
     *
     * @var MyAccountIntegration|null
     */
    private static $instance = null;

    /**
     * Whether a designed default invoice template exists.
     *
     * Cached per request: the orders list asks for every row.
     *
     * @var bool|null
     */
    private $has_invoice_template = null;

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
        add_filter( 'woocommerce_my_account_my_orders_actions', array( $this, 'add_invoice_action_to_orders' ), 10, 2 );

        add_action( 'woocommerce_order_details_after_order_table', array( $this, 'add_invoice_button_to_order_details' ) );


        add_action( 'init', array( $this, 'add_rewrite_endpoint' ) );

        add_action( 'template_redirect', array( $this, 'maybe_render_invoice_viewer' ) );

        add_filter( 'query_vars', array( $this, 'add_query_vars' ) );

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
        // The single order view has its own buttons.
        if ( is_wc_endpoint_url( 'view-order' ) ) {
            return $actions;
        }

        $eligible_statuses = apply_filters(
            'wpinvoice_pro_eligible_statuses',
            array( 'completed', 'processing' )
        );

        if ( ! in_array( $order->get_status(), $eligible_statuses, true ) ) {
            return $actions;
        }

        if ( ! $this->customer_downloads_enabled() || ! $this->has_invoice_template() ) {
            return $actions;
        }

        // Opens the HTML invoice viewer.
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
        $eligible_statuses = apply_filters(
            'wpinvoice_pro_eligible_statuses',
            array( 'completed', 'processing' )
        );

        if ( ! in_array( $order->get_status(), $eligible_statuses, true ) ) {
            return;
        }

        if ( ! $this->customer_downloads_enabled() || ! $this->has_invoice_template() ) {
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
                <?php if ( \RockyThemes\WPInvoicePro\EInvoice\EInvoiceService::enabled() ) : ?>
                <a href="<?php echo esc_url( \RockyThemes\WPInvoicePro\Integration\OrderUrls::get_xml_url( $order->get_id() ) ); ?>"
                   class="button wpinvoice-download-xml">
                    <?php esc_html_e( 'Download XML', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                </a>
                <?php endif; ?>
            </p>
        </div>
        <?php
    }

    /**
     * Whether customers may see their documents in My Account.
     *
     * Read with defaults merged in, so unsaved settings behave as the Settings screen shows.
     *
     * @return bool
     */
    private function customer_downloads_enabled() {
        $settings = \RockyThemes\WPInvoicePro\Admin\SettingsPage::get_instance()->get_settings();

        return empty( $settings['disable_customer_downloads'] );
    }

    /**
     * Whether a default invoice template with at least one element exists.
     *
     * Without one the viewer would open on an empty page, so the buttons stay hidden.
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
        // The shared builder adds action as a real query param, so the route also matches on Plain permalinks.
        return OrderUrls::get_pdf_url( $order_id, 'download' );
    }

    /**
     * Add rewrite endpoint for invoice viewing.
     *
     * @return void
     */
    public function add_rewrite_endpoint() {
        add_rewrite_endpoint( 'view-invoice', EP_ROOT | EP_PAGES );

        // The activation flush runs before this endpoint exists. Flush once per version.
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
     * Render the standalone invoice viewer for the view-invoice endpoint.
     *
     * Runs on template_redirect, before any output.
     *
     * @return void
     */
    public function maybe_render_invoice_viewer() {
        global $wp_query;

        if ( ! isset( $wp_query->query_vars['view-invoice'] ) ) {
            return;
        }

        $order_id = absint( $wp_query->query_vars['view-invoice'] );
        if ( ! $order_id ) {
            return;
        }

        $nonce = isset( $_GET['nonce'] ) ? sanitize_key( wp_unslash( $_GET['nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'wpinvoice_view_' . $order_id ) ) {
            wc_add_notice( __( 'Invalid or expired link. Please try again.', 'rockythemes-invoice-builder-for-woocommerce' ), 'error' );
            wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
            exit;
        }

        if ( ! is_user_logged_in() ) {
            wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
            exit;
        }

        $order = wc_get_order( $order_id );
        if ( ! $order || get_current_user_id() !== $order->get_customer_id() ) {
            wc_add_notice( __( 'You do not have permission to view this invoice.', 'rockythemes-invoice-builder-for-woocommerce' ), 'error' );
            wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
            exit;
        }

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

        // No-op when the order already has a number.
        $wc_integration->generate_invoice_number( $order->get_id() );

        $template_repo = new TemplateRepository();
        $template      = $template_repo->get_default();

        if ( ! $template ) {
            wp_die( esc_html__( 'No default template found.', 'rockythemes-invoice-builder-for-woocommerce' ) );
        }

        $order_data           = $wc_integration->format_order_for_preview( $order );
        $order_data['pdfUrl'] = $wc_integration->get_pdf_url( $order->get_id(), 'download' );

        $settings = get_option( 'wpinvoice_pro_settings', array() );

        $viewer_data = array(
            'restNonce'       => wp_create_nonce( 'wp_rest' ),
            'template'        => $template,
            'paperSize'       => isset( \RockyThemes\WPInvoicePro\PDF\TemplateRenderer::PAPER_SIZES[ $settings['pdf_paper_size'] ?? '' ] ) ? $settings['pdf_paper_size'] : 'A4',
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

        // The customer viewer uses the single-document bundle: no batch ZIP download, so it is the smaller one.
        $asset_file = WPINVOICE_IBWC_PATH . 'build/doc-viewer/index.asset.php';
        $asset      = file_exists( $asset_file )
            ? require $asset_file
            : array(
                'dependencies' => array( 'react', 'wp-element' ),
                'version'      => WPINVOICE_IBWC_VERSION,
            );

        ?>
        <!DOCTYPE html>
        <html <?php language_attributes(); ?>>
        <head>
            <meta charset="<?php bloginfo( 'charset' ); ?>">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?php echo esc_html__( 'Invoice', 'rockythemes-invoice-builder-for-woocommerce' ) . ' #' . esc_html( $order->get_order_number() ); ?></title>
            <?php
            wp_enqueue_style( 'dashicons' );
            wp_enqueue_style(
                DocumentViewerPage::ASSET_HANDLE,
                WPINVOICE_IBWC_URL . 'build/doc-viewer/index.css',
                array(),
                $asset['version']
            );
            // Fonts ship with the plugin, so the viewer makes no third-party request.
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
