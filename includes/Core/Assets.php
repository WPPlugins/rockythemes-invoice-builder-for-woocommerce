<?php
/**
 * Admin CSS and JavaScript enqueueing.
 *
 * @package RockyThemes\WPInvoicePro\Core
 */

namespace RockyThemes\WPInvoicePro\Core;

use RockyThemes\WPInvoicePro\Variables\VariableRegistry;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Enqueues the admin, wizard, preview and editor assets.
 */
class Assets {

    /**
     * Assets instance.
     *
     * @var Assets|null
     */
    private static $instance = null;

    /**
     * Get Assets instance.
     *
     * @return Assets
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
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
    }

    /**
     * Check if current page is a plugin page.
     *
     * @param string $hook The current admin page hook.
     * @return bool
     */
    private function is_plugin_page( $hook ) {
        $plugin_pages = array(
            // Standalone menu pages.
            'toplevel_page_wpinvoice',
            'wpinvoice_page_wpinvoice-templates',
            'wpinvoice_page_wpinvoice-settings',
            'wpinvoice_page_wpinvoice-editor',
            'wpinvoice_page_wpinvoice-wizard',
            // WooCommerce submenu pages (legacy).
            'woocommerce_page_wpinvoice',
            'woocommerce_page_wpinvoice-templates',
            'woocommerce_page_wpinvoice-settings',
            'woocommerce_page_wpinvoice-editor',
            'woocommerce_page_wpinvoice-wizard',
            // Alternative hook names (admin_page_ prefix).
            'admin_page_wpinvoice',
            'admin_page_wpinvoice-templates',
            'admin_page_wpinvoice-settings',
            'admin_page_wpinvoice-editor',
            'admin_page_wpinvoice-wizard',
        );

        if ( in_array( $hook, $plugin_pages, true ) ) {
            return true;
        }

        // Also check by page query parameter (more reliable).
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

        $valid_pages = array(
            'wpinvoice',
            'wpinvoice-templates',
            'wpinvoice-settings',
            'wpinvoice-editor',
            'wpinvoice-wizard',
        );

        return in_array( $page, $valid_pages, true );
    }

    /**
     * Check if current page is the wizard page.
     *
     * @param string $hook The current admin page hook.
     * @return bool
     */
    private function is_wizard_page( $hook ) {
        return in_array( $hook, array(
            'wpinvoice_page_wpinvoice-wizard',
            'woocommerce_page_wpinvoice-wizard',
            'admin_page_wpinvoice-wizard',
        ), true );
    }

    /**
     * Check if current page is the templates list page.
     *
     * @param string $hook The current admin page hook.
     * @return bool
     */
    private function is_templates_page( $hook ) {
        $valid_hooks = array(
            'wpinvoice_page_wpinvoice-templates',
            'woocommerce_page_wpinvoice-templates',
            'admin_page_wpinvoice-templates',
        );

        if ( in_array( $hook, $valid_hooks, true ) ) {
            return true;
        }

        // Also check by page query parameter (more reliable).
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

        return 'wpinvoice-templates' === $page;
    }

    /**
     * Enqueue admin assets.
     *
     * @param string $hook The current admin page hook.
     * @return void
     */
    public function enqueue_admin_assets( $hook ) {
        if ( ! $this->is_plugin_page( $hook ) ) {
            return;
        }

        if ( $this->is_wizard_page( $hook ) ) {
            $this->enqueue_wizard_assets();
            return;
        }

        if ( $this->is_templates_page( $hook ) ) {
            $this->enqueue_preview_assets();
        }

        // Media library for the logo upload on the settings page.
        if ( in_array( $hook, array(
            'wpinvoice_page_wpinvoice-settings',
            'woocommerce_page_wpinvoice-settings',
            'admin_page_wpinvoice-settings',
        ), true ) ) {
            wp_enqueue_media();
        }

        wp_enqueue_style(
            'wpinvoice-pro-admin',
            WPINVOICE_IBWC_URL . 'assets/css/admin.css',
            array(),
            WPINVOICE_IBWC_VERSION . '.' . filemtime( WPINVOICE_IBWC_PATH . 'assets/css/admin.css' )
        );

        wp_enqueue_script(
            'wpinvoice-pro-admin',
            WPINVOICE_IBWC_URL . 'assets/js/admin.js',
            array( 'jquery' ),
            WPINVOICE_IBWC_VERSION . '.' . filemtime( WPINVOICE_IBWC_PATH . 'assets/js/admin.js' ),
            true
        );

        wp_localize_script(
            'wpinvoice-pro-admin',
            'wpinvoiceProAdmin',
            array(
                'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
                'nonce'      => wp_create_nonce( 'wpinvoice_pro_admin' ),
                'restUrl'    => esc_url_raw( rest_url() ),
                'restNonce'  => wp_create_nonce( 'wp_rest' ),
                'i18n'      => array(
                    'saving'                  => __( 'Saving...', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'saved'                   => __( 'Saved!', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'error'                   => __( 'Error saving. Please try again.', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'confirm'                 => __( 'Are you sure?', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'cancel'                  => __( 'Cancel', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'assignmentMissingFields' => __( 'Please select both a category and a template.', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'assignmentSaved'         => __( 'Saved! Reloading...', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'assignmentSaveError'     => __( 'Error saving assignment.', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'assignmentDeleteConfirm' => __( 'Are you sure you want to delete this assignment?', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'assignmentDeleteError'   => __( 'Error deleting assignment.', 'rockythemes-invoice-builder-for-woocommerce' ),
                ),
            )
        );
    }

    /**
     * Enqueue wizard-specific assets.
     *
     * @return void
     */
    public function enqueue_wizard_assets() {
        wp_enqueue_style( 'dashicons' );

        wp_enqueue_style(
            'wpinvoice-pro-wizard',
            WPINVOICE_IBWC_URL . 'assets/css/wizard.css',
            array( 'dashicons' ),
            WPINVOICE_IBWC_VERSION . '.' . filemtime( WPINVOICE_IBWC_PATH . 'assets/css/wizard.css' )
        );

        wp_enqueue_script(
            'wpinvoice-pro-wizard',
            WPINVOICE_IBWC_URL . 'assets/js/wizard.js',
            array( 'jquery' ),
            WPINVOICE_IBWC_VERSION . '.' . filemtime( WPINVOICE_IBWC_PATH . 'assets/js/wizard.js' ),
            true
        );

        wp_localize_script(
            'wpinvoice-pro-wizard',
            'wpinvoiceWizard',
            array(
                'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
                'nonce'      => wp_create_nonce( 'wpinvoice_wizard_nonce' ),
                'editorUrl'  => admin_url( 'admin.php?page=wpinvoice-editor' ),
                'dashboardUrl' => admin_url( 'admin.php?page=wpinvoice' ),
                'i18n'       => array(
                    'saving'          => __( 'Saving...', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'saved'           => __( 'Saved!', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'error'           => __( 'An error occurred. Please try again.', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'selectTemplate'  => __( 'Please select a template to continue.', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'fetching'        => __( 'Fetching...', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'fetched'         => __( 'Done!', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'creating'        => __( 'Creating template...', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'completing'      => __( 'Finishing setup...', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'close'           => __( 'Close', 'rockythemes-invoice-builder-for-woocommerce' ),
                ),
            )
        );
    }

    /**
     * Attach the bundled @font-face declarations to an already-enqueued style.
     *
     * @param string $handle Style handle to append to.
     * @return void
     */
    public static function add_bundled_fonts_css( $handle ) {
        $css = FontManager::get_instance()->get_bundled_fonts_css();
        if ( '' !== $css ) {
            wp_add_inline_style( $handle, $css );
        }
    }

    /**
     * Enqueue the preview-only React bundle for the Templates page.
     *
     * @return void
     */
    public function enqueue_preview_assets() {
        $asset_file = WPINVOICE_IBWC_PATH . 'build/preview-only/index.asset.php';
        $asset      = file_exists( $asset_file )
            ? require $asset_file
            : array(
                'dependencies' => array( 'react', 'react-dom', 'wp-element', 'wp-api-fetch' ),
                'version'      => WPINVOICE_IBWC_VERSION,
            );

        $dependencies = $asset['dependencies'];
        if ( ! in_array( 'react', $dependencies, true ) ) {
            $dependencies[] = 'react';
        }
        if ( ! in_array( 'react-dom', $dependencies, true ) ) {
            $dependencies[] = 'react-dom';
        }

        wp_enqueue_style(
            'wpinvoice-pro-preview',
            WPINVOICE_IBWC_URL . 'build/preview-only/index.css',
            array( 'dashicons' ), // Spinner and icons.
            $asset['version']
        );

        // Without these the preview falls back to browser fonts while the PDF uses the real ones.
        self::add_bundled_fonts_css( 'wpinvoice-pro-preview' );

        wp_enqueue_script(
            'wpinvoice-pro-preview',
            WPINVOICE_IBWC_URL . 'build/preview-only/index.js',
            $dependencies,
            $asset['version'],
            true
        );

        $settings = get_option( 'wpinvoice_pro_settings', array() );

        wp_localize_script(
            'wpinvoice-pro-preview',
            'wpinvoicePreview',
            array(
                'restUrl' => rest_url( 'wpinvoice/v1/' ),
                'nonce'   => wp_create_nonce( 'wp_rest' ),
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
                'i18n' => array(
                    'preview'  => __( 'Preview', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'close'    => __( 'Close', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'print'    => __( 'Print', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'loading'  => __( 'Loading preview...', 'rockythemes-invoice-builder-for-woocommerce' ),
                    'error'    => __( 'Failed to load preview', 'rockythemes-invoice-builder-for-woocommerce' ),
                ),
            )
        );

        wp_set_script_translations(
            'wpinvoice-pro-preview',
            'rockythemes-invoice-builder-for-woocommerce',
            WPINVOICE_IBWC_PATH . 'languages'
        );
    }

    /**
     * Enqueue editor assets (React app).
     *
     * @return void
     */
    public function enqueue_editor_assets() {
        wp_enqueue_media();

        $asset_file = WPINVOICE_IBWC_PATH . 'build/editor/index.asset.php';
        $asset      = file_exists( $asset_file )
            ? require $asset_file
            : array(
                'dependencies' => array( 'wp-element', 'wp-components', 'wp-i18n', 'wp-api-fetch' ),
                'version'      => WPINVOICE_IBWC_VERSION,
            );

        wp_enqueue_style(
            'wpinvoice-pro-editor',
            WPINVOICE_IBWC_URL . 'build/editor/index.css',
            array( 'wp-components' ),
            $asset['version']
        );

        // The canvas must show the faces the PDF embeds. Also covers Inter, used by the editor chrome.
        self::add_bundled_fonts_css( 'wpinvoice-pro-editor' );

        wp_enqueue_script(
            'wpinvoice-pro-editor',
            WPINVOICE_IBWC_URL . 'build/editor/index.js',
            $asset['dependencies'],
            $asset['version'],
            true
        );

        wp_localize_script(
            'wpinvoice-pro-editor',
            'wpinvoiceProEditor',
            $this->get_editor_data()
        );

        wp_set_script_translations(
            'wpinvoice-pro-editor',
            'rockythemes-invoice-builder-for-woocommerce',
            WPINVOICE_IBWC_PATH . 'languages'
        );
    }

    /**
     * Get the template type for the currently edited template.
     *
     * @return string Template type ('invoice' or 'receipt').
     */
    /**
     * Template id from the editor deep link, after the nonce and capability checks.
     *
     * Returns 0 for an invalid link, which the editor treats as no template selected.
     *
     * @return int
     */
    private function get_requested_template_id() {
        if ( ! isset( $_GET['template_id'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
            return 0;
        }

        $nonce = isset( $_GET['_wpnonce'] ) ? sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ) : '';

        if ( ! wp_verify_nonce( $nonce, 'wpinvoice_open_editor' ) ) {
            return 0;
        }

        return absint( $_GET['template_id'] );
    }

    private function get_current_template_type() {
        $template_id = $this->get_requested_template_id();

        if ( $template_id > 0 ) {
            $repository = new \RockyThemes\WPInvoicePro\Database\TemplateRepository();
            $template   = $repository->get( $template_id );
            if ( $template ) {
                return $template['type'] ?? 'invoice';
            }
        }

        return 'invoice';
    }

    /**
     * Get editor localization data.
     *
     * @return array
     */
    private function get_editor_data() {
        $settings = get_option( 'wpinvoice_pro_settings', array() );

        $wc_settings = array(
            'currency'           => function_exists( 'get_woocommerce_currency_symbol' )
                ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 )
                : '$',
            'decimals'           => function_exists( 'wc_get_price_decimals' )
                ? wc_get_price_decimals()
                : 2,
            'decimalSeparator'   => function_exists( 'wc_get_price_decimal_separator' )
                ? wc_get_price_decimal_separator()
                : '.',
            'thousandSeparator'  => function_exists( 'wc_get_price_thousand_separator' )
                ? wc_get_price_thousand_separator()
                : ',',
            'currencyPosition'   => get_option( 'woocommerce_currency_pos', 'left' ),
        );

        return array(
            'restUrl'     => rest_url( 'wpinvoice/v1/' ),
            'nonce'       => wp_create_nonce( 'wp_rest' ),
            'templateId'  => $this->get_requested_template_id(),
            'templateType' => $this->get_current_template_type(),
            'siteUrl'     => get_site_url(),
            'adminUrl'    => admin_url(),
            'currencySymbol' => $wc_settings['currency'],
            'wcSettings'  => $wc_settings,
            'dateFormat'  => get_option( 'date_format', 'F j, Y' ),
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
            'i18n'        => array(
                'save'           => __( 'Save', 'rockythemes-invoice-builder-for-woocommerce' ),
                'saving'         => __( 'Saving...', 'rockythemes-invoice-builder-for-woocommerce' ),
                'saved'          => __( 'Saved!', 'rockythemes-invoice-builder-for-woocommerce' ),
                'preview'        => __( 'Preview', 'rockythemes-invoice-builder-for-woocommerce' ),
                'delete'         => __( 'Delete', 'rockythemes-invoice-builder-for-woocommerce' ),
                'cancel'         => __( 'Cancel', 'rockythemes-invoice-builder-for-woocommerce' ),
                'confirmDelete'  => __( 'Are you sure you want to delete this element?', 'rockythemes-invoice-builder-for-woocommerce' ),
                'header'         => __( 'Header', 'rockythemes-invoice-builder-for-woocommerce' ),
                'content'        => __( 'Content', 'rockythemes-invoice-builder-for-woocommerce' ),
                'footer'         => __( 'Footer', 'rockythemes-invoice-builder-for-woocommerce' ),
                'elements'       => __( 'Elements', 'rockythemes-invoice-builder-for-woocommerce' ),
                'properties'     => __( 'Properties', 'rockythemes-invoice-builder-for-woocommerce' ),
                'document'       => __( 'Document', 'rockythemes-invoice-builder-for-woocommerce' ),
            ),
            'variables'   => VariableRegistry::get_instance()->get_all( $this->get_current_template_type() ),
            'fonts'       => FontManager::get_instance()->get_all_fonts_for_editor(),
            'hiddenElements' => $this->get_hidden_elements(),
        );
    }

    /**
     * Get elements that should be hidden from the sidebar.
     *
     * @return array Element type slugs to hide.
     */
    private function get_hidden_elements() {
        $hidden = array();

        if ( ! $this->has_tracking_plugin() ) {
            $hidden[] = 'tracking_number';
        }

        return $hidden;
    }

    /**
     * Check if any supported shipment tracking plugin is active.
     *
     * @return bool
     */
    private function has_tracking_plugin() {
        // WC Shipment Tracking, AST and DHL share the same class or meta key.
        if ( class_exists( 'WC_Shipment_Tracking' ) || class_exists( 'WC_Advanced_Shipment_Tracking' ) ) {
            return true;
        }

        // AfterShip.
        if ( class_exists( 'AfterShip_Tracking' ) || function_exists( 'aftership_tracking_init' ) ) {
            return true;
        }

        // YITH Order Tracking.
        if ( class_exists( 'YITH_WooCommerce_Order_Tracking' ) || defined( 'YITH_YWOT_PREMIUM' ) ) {
            return true;
        }

        // WC Shipping Tracking (WPDesk).
        if ( class_exists( 'WPDesk_Flexible_Shipping_Tracking' ) ) {
            return true;
        }

        return false;
    }
}
