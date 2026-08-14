<?php
/**
 * On-screen document viewer admin page.
 *
 * @package RockyThemes\WPInvoicePro\Integration
 */

namespace RockyThemes\WPInvoicePro\Integration;

use RockyThemes\WPInvoicePro\Database\TemplateRepository;
use RockyThemes\WPInvoicePro\Variables\VariableReplacer;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class DocumentViewerPage
 *
 * Owns the hidden admin page at ?page=wpinvoice-document, which renders one or
 * more documents on screen for viewing, printing and downloading, plus the
 * order → React data formatter that powers it and the My Account viewer.
 *
 * The page renders one document at a time. The filters it exposes let an
 * add-on hand it a different set of ids, a different bundle or a different
 * title, so this class carries no batch-specific code.
 */
class DocumentViewerPage {

    /**
     * Admin page slug.
     *
     * @var string
     */
    const PAGE_SLUG = 'wpinvoice-document';

    /**
     * Nonce action guarding the viewer page.
     *
     * @var string
     */
    const NONCE_ACTION = 'wpinvoice_view_document';

    /**
     * Script and style handle.
     *
     * @var string
     */
    const ASSET_HANDLE = 'wpinvoice-doc-viewer';

    /**
     * Register hooks.
     *
     * @return void
     */
    public function register() {
        add_action( 'admin_menu', array( $this, 'register_page' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );
        add_filter( 'admin_title', array( $this, 'set_admin_title' ), 10, 2 );
    }

    /**
     * Whether the current request is for the viewer page.
     *
     * @return bool
     */
    private static function is_viewer_request() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return isset( $_GET['page'] ) && self::PAGE_SLUG === $_GET['page'];
    }

    /**
     * Register the hidden viewer submenu page.
     *
     * @return void
     */
    public function register_page() {
        $hook = add_submenu_page(
            '', // Empty parent = hidden page.
            __( 'View Document', 'rockythemes-invoice-builder-for-woocommerce' ),
            __( 'View Document', 'rockythemes-invoice-builder-for-woocommerce' ),
            'manage_woocommerce',
            self::PAGE_SLUG,
            array( $this, 'render_page' )
        );

        // Set global $title before header renders to avoid strip_tags() warning.
        add_action( 'load-' . $hook, array( $this, 'set_page_title' ) );
    }

    /**
     * Set the global $title early so the admin header doesn't trip on null.
     *
     * @return void
     */
    public function set_page_title() {
        global $title;
        $title = self::page_title( self::requested_doc_type() );
    }

    /**
     * Read and validate the requested document type.
     *
     * @return string
     */
    private static function requested_doc_type() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $doc_type = isset( $_GET['doc_type'] ) ? sanitize_key( wp_unslash( $_GET['doc_type'] ) ) : 'invoice';

        return in_array( $doc_type, array( 'invoice', 'receipt' ), true )
            ? $doc_type
            : 'invoice';
    }

    /**
     * Map a document type to its page title.
     *
     * PRO filters this to the "Bulk Print …" wording for batches.
     *
     * @param string $doc_type Document type.
     * @return string
     */
    public static function page_title( $doc_type ) {
        switch ( $doc_type ) {
            case 'receipt':
                $title = __( 'Receipt', 'rockythemes-invoice-builder-for-woocommerce' );
                break;
            default:
                $title = __( 'Invoice', 'rockythemes-invoice-builder-for-woocommerce' );
                break;
        }

        /**
         * Filter the document viewer page title.
         *
         * @param string $title    Resolved title.
         * @param string $doc_type Document type.
         */
        return apply_filters( 'wpinvoice_document_viewer_title', $title, $doc_type );
    }

    /**
     * Filter the <title> tag for the viewer page.
     *
     * @param string $admin_title Admin title with suffix.
     * @param string $title       Page title.
     * @return string
     */
    public function set_admin_title( $admin_title, $title ) {
        if ( self::is_viewer_request() ) {
            return self::page_title( self::requested_doc_type() ) . ' &lsaquo; ' . get_bloginfo( 'name' );
        }
        return $admin_title;
    }

    /**
     * Resolve the React bundle to load.
     *
     * Filterable so an add-on can swap in its own bundle; exactly one bundle is
     * ever enqueued.
     *
     * @return string Build subdirectory name.
     */
    private static function bundle_dir() {
        /**
         * Filter the document viewer bundle directory under build/.
         *
         * @param string $dir Bundle directory name.
         */
        return (string) apply_filters( 'wpinvoice_document_viewer_bundle', 'doc-viewer' );
    }

    /**
     * Enqueue the React viewer bundle only on the viewer page.
     *
     * @return void
     */
    public function maybe_enqueue_assets() {
        if ( ! self::is_viewer_request() ) {
            return;
        }

        $bundle     = self::bundle_dir();
        $asset_file = WPINVOICE_IBWC_PATH . 'build/' . $bundle . '/index.asset.php';
        $asset      = file_exists( $asset_file )
            ? require $asset_file
            : array(
                'dependencies' => array( 'react', 'wp-element' ),
                'version'      => WPINVOICE_IBWC_VERSION,
            );

        wp_enqueue_style( 'dashicons' );
        wp_enqueue_style(
            self::ASSET_HANDLE,
            WPINVOICE_IBWC_URL . 'build/' . $bundle . '/index.css',
            array(),
            $asset['version']
        );
        // Google fonts are loaded lazily on the client (InvoicePaper -> useGoogleFonts):
        // only the fonts the rendered templates actually use are fetched, so any Google
        // font picked in the editor renders here (not just a hardcoded handful).

        wp_enqueue_script(
            self::ASSET_HANDLE,
            WPINVOICE_IBWC_URL . 'build/' . $bundle . '/index.js',
            $asset['dependencies'],
            $asset['version'],
            true
        );

        wp_set_script_translations(
            self::ASSET_HANDLE,
            'rockythemes-invoice-builder-for-woocommerce',
            WPINVOICE_IBWC_PATH . 'languages'
        );

        \RockyThemes\WPInvoicePro\Core\Assets::add_bundled_fonts_css( self::ASSET_HANDLE );
    }

    /**
     * Render the document viewer admin page.
     *
     * Resolves ?order_id=123 to a single document. PRO extends the id list via
     * the wpinvoice_document_viewer_ids filter to support batches.
     *
     * @return void
     */
    public function render_page() {
        if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), self::NONCE_ACTION ) ) {
            wp_die( esc_html__( 'Invalid security token.', 'rockythemes-invoice-builder-for-woocommerce' ) );
        }

        $doc_type = self::requested_doc_type();

        $ids = isset( $_GET['order_id'] ) ? array( absint( $_GET['order_id'] ) ) : array();

        /**
         * Filter the document IDs to render.
         *
         * @param array  $ids      Resolved IDs.
         * @param string $doc_type Document type.
         */
        $ids = apply_filters( 'wpinvoice_document_viewer_ids', $ids, $doc_type );

        if ( empty( $ids ) || ! is_array( $ids ) ) {
            echo '<div class="wrap"><h1>' . esc_html( self::page_title( $doc_type ) ) . '</h1>';
            echo '<div class="notice notice-error"><p>' . esc_html__( 'Nothing selected or the session expired. Please try again.', 'rockythemes-invoice-builder-for-woocommerce' ) . '</p></div>';
            echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=wc-orders' ) ) . '" class="button">' . esc_html__( 'Back to Orders', 'rockythemes-invoice-builder-for-woocommerce' ) . '</a></p></div>';
            return;
        }

        $this->output_document_html( $ids, $doc_type );
    }

    /**
     * Output the document viewer content with React-based rendering.
     *
     * @param array  $order_ids Array of order IDs.
     * @param string $doc_type  Document type ("invoice", "receipt").
     * @return void
     */
    private function output_document_html( $order_ids, $doc_type = 'invoice' ) {
        $template_repo = new TemplateRepository();
        $template      = $template_repo->get_default( $doc_type );

        if ( ! $template ) {
            $type_label = 'receipt' === $doc_type
                ? __( 'receipt', 'rockythemes-invoice-builder-for-woocommerce' )
                : __( 'invoice', 'rockythemes-invoice-builder-for-woocommerce' );
            echo '<div class="wrap"><div class="notice notice-error"><p>'
                . esc_html( sprintf(
                    /* translators: %s: document type (invoice, receipt) */
                    __( 'No default %s template found. Please create one in the Templates page.', 'rockythemes-invoice-builder-for-woocommerce' ),
                    $type_label
                ) )
                . '</p></div></div>';
            return;
        }

        $orders_data = array();
        foreach ( $order_ids as $order_id ) {
            $order = wc_get_order( $order_id );
            if ( $order ) {
                // Only generate invoice number for invoice type.
                if ( 'invoice' === $doc_type ) {
                    InvoiceNumberGenerator::get_instance()->generate( $order_id );
                }
                $order_data           = self::format_order_for_preview( $order );
                $order_data['pdfUrl'] = OrderUrls::get_pdf_url( $order_id, 'download', $template['id'] );
                $orders_data[]        = $order_data;
            }
        }

        $settings = get_option( 'wpinvoice_pro_settings', array() );

        $viewer_data = array(
            'restNonce'       => wp_create_nonce( 'wp_rest' ),
            'template'        => $template,
            'orders'          => $orders_data,
            'docType'         => $doc_type,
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
        );

        self::render_viewer_root( $viewer_data );
    }

    /**
     * Localize the viewer payload and print the React mount point.
     *
     * @param array $data Viewer data.
     * @return void
     */
    private static function render_viewer_root( array $data ) {
        wp_localize_script( self::ASSET_HANDLE, 'wpinvoiceDocView', $data );

        ?>
        <div class="wrap wpinvoice-doc-viewer-wrap">
            <div id="wpinvoice-doc-viewer-root"></div>
        </div>
        <?php
    }

    /**
     * Format order data for React previews.
     *
     * Shape matches the REST API `get_order` response so the PreviewModal,
     * the document viewer and the My Account viewer can all consume the same
     * object.
     *
     * Called from:
     *   - DocumentViewerPage::output_document_html (internal)
     *   - MyAccountIntegration::render_invoice_viewer_page (via WCI wrapper)
     *
     * @param \WC_Order $order WooCommerce order object.
     * @return array
     */
    public static function format_order_for_preview( $order ) {
        // Get order items.
        $items = array();
        foreach ( $order->get_items() as $item ) {
            $product = $item->get_product();

            // Get product image URL.
            $image_url = '';
            if ( $product ) {
                $image_id = $product->get_image_id();
                if ( $image_id ) {
                    $image_url = wp_get_attachment_image_url( $image_id, 'thumbnail' );
                }
            }

            // Get price information.
            $unit_price    = floatval( $order->get_item_subtotal( $item, false, true ) );
            $regular_price = $product ? floatval( $product->get_regular_price() ) : $unit_price;
            $sale_price    = $product && $product->is_on_sale() ? floatval( $product->get_sale_price() ) : null;
            $on_sale       = $product && $product->is_on_sale();

            $items[] = array(
                'name'          => $item->get_name(),
                'sku'           => $product ? $product->get_sku() : '',
                'quantity'      => $item->get_quantity(),
                'price'         => $unit_price,
                'regular_price' => $regular_price,
                'sale_price'    => $sale_price,
                'on_sale'       => $on_sale,
                'total'         => floatval( $item->get_total() ),
                'image'         => $image_url ? $image_url : '',
            );
        }

        // Calculate due date (30 days after creation).
        $date_created = $order->get_date_created();
        $due_date     = '';
        if ( $date_created ) {
            $due_timestamp = $date_created->getTimestamp() + ( 30 * DAY_IN_SECONDS );
            $due_date      = gmdate( 'Y-m-d', $due_timestamp );
        }

        // Get fees.
        $total_fees = 0;
        foreach ( $order->get_items( 'fee' ) as $fee_item ) {
            $total_fees += floatval( $fee_item->get_total() );
        }

        // Get tax with fallbacks.
        $total_tax = floatval( $order->get_total_tax() );
        if ( $total_tax <= 0 ) {
            foreach ( $order->get_items( 'tax' ) as $tax_item ) {
                $total_tax += floatval( $tax_item->get_tax_total() );
                $total_tax += floatval( $tax_item->get_shipping_tax_total() );
            }
        }

        // Get invoice meta.
        $invoice_date = $order->get_meta( '_wpinvoice_date' );

        return array(
            'id'               => $order->get_id(),
            'number'           => $order->get_order_number(),
            'invoice_number'   => InvoiceNumberGenerator::get_display_number( $order ),
            'invoice_date'     => $invoice_date ? gmdate( 'Y-m-d', strtotime( $invoice_date ) ) : ( $date_created ? $date_created->format( 'Y-m-d' ) : '' ),
            'date_created'     => $date_created ? $date_created->format( 'Y-m-d' ) : '',
            'date_due'         => $due_date,
            'status'           => $order->get_status(),
            'payment_method'   => $order->get_payment_method_title(),
            'shipping_method'  => $order->get_shipping_method() ?? '',
            'tracking_number'  => self::get_order_tracking_number( $order ),
            'date_paid'        => $order->get_date_paid() ? $order->get_date_paid()->format( 'Y-m-d' ) : '',
            'transaction_id'   => $order->get_transaction_id() ?? '',
            'customer_note'    => $order->get_customer_note(),
            'customer'         => array(
                'name'      => $order->get_formatted_billing_full_name(),
                'email'     => $order->get_billing_email(),
                'address_1' => $order->get_billing_address_1(),
                'address_2' => $order->get_billing_address_2(),
                'city'      => $order->get_billing_city(),
                'state'     => VariableReplacer::format_state_name( $order->get_billing_state(), $order->get_billing_country() ),
                'postcode'  => $order->get_billing_postcode(),
                'country'   => VariableReplacer::format_country_with_code( $order->get_billing_country() ),
                'phone'     => $order->get_billing_phone(),
            ),
            'billing'          => array(
                'first_name' => $order->get_billing_first_name(),
                'last_name'  => $order->get_billing_last_name(),
                'address_1'  => $order->get_billing_address_1(),
                'address_2'  => $order->get_billing_address_2(),
                'city'       => $order->get_billing_city(),
                'state'      => VariableReplacer::format_state_name( $order->get_billing_state(), $order->get_billing_country() ),
                'postcode'   => $order->get_billing_postcode(),
                'country'    => VariableReplacer::format_country_with_code( $order->get_billing_country() ),
                'email'      => $order->get_billing_email(),
                'phone'      => $order->get_billing_phone(),
            ),
            'shipping_address' => array(
                'first_name' => $order->get_shipping_first_name(),
                'last_name'  => $order->get_shipping_last_name(),
                'address_1'  => $order->get_shipping_address_1(),
                'address_2'  => $order->get_shipping_address_2(),
                'city'       => $order->get_shipping_city(),
                'state'      => VariableReplacer::format_state_name( $order->get_shipping_state(), $order->get_shipping_country() ),
                'postcode'   => $order->get_shipping_postcode(),
                'country'    => VariableReplacer::format_country_with_code( $order->get_shipping_country() ),
            ),
            'items'            => $items,
            'subtotal'         => floatval( $order->get_subtotal() ),
            'discount'         => floatval( $order->get_total_discount() ),
            'shipping'         => floatval( $order->get_shipping_total() ),
            'fees'             => max( 0, $total_fees ),
            'tax'              => max( 0, $total_tax ),
            'total'            => floatval( $order->get_total() ),
            'currency'         => html_entity_decode( get_woocommerce_currency_symbol( $order->get_currency() ) ),
        );
    }

    /**
     * Look up the order tracking number from the meta keys the common
     * shipment-tracking plugins write to.
     *
     * @param \WC_Order $order
     * @return string
     */
    private static function get_order_tracking_number( $order ) {
        // WC Shipment Tracking / AST / DHL.
        $tracking_items = $order->get_meta( '_wc_shipment_tracking_items' );
        if ( ! empty( $tracking_items ) && is_array( $tracking_items ) ) {
            return $tracking_items[0]['tracking_number'] ?? '';
        }

        // AfterShip.
        $aftership = $order->get_meta( '_aftership_tracking_number' );
        if ( ! empty( $aftership ) ) {
            return $aftership;
        }

        // YITH Order Tracking.
        $yith = $order->get_meta( 'ywot_tracking_code' );
        if ( ! empty( $yith ) ) {
            return $yith;
        }

        // WC Shipping Tracking.
        $wcst = $order->get_meta( '_wcst_order_trackno' );
        if ( ! empty( $wcst ) ) {
            return $wcst;
        }

        return '';
    }
}
