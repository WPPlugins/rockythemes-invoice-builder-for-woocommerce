<?php
/**
 * Admin Menu class.
 *
 * Registers admin menu items under WooCommerce.
 *
 * @package RockyThemes\WPInvoicePro\Admin
 */

namespace RockyThemes\WPInvoicePro\Admin;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class AdminMenu
 *
 * Handles admin menu registration.
 */
class AdminMenu {

    /**
     * AdminMenu instance.
     *
     * @var AdminMenu|null
     */
    private static $instance = null;

    /**
     * Capability required to access plugin pages.
     *
     * @var string
     */
    private $capability = 'manage_woocommerce';

    /**
     * Get AdminMenu instance.
     *
     * @return AdminMenu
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
        add_action( 'admin_menu', array( $this, 'register_menu' ) );
        add_action( 'admin_init', array( $this, 'fix_hidden_page_title' ) );
        add_filter( 'set_screen_option_wpinvoice_orders_per_page', array( $this, 'save_orders_per_page_option' ), 10, 3 );
    }

    /**
     * Fix admin title for hidden submenu pages (PHP 8.1+ compatibility).
     *
     * Hidden pages (with empty parent slug) may have null $title which causes
     * strip_tags() deprecation warning in admin-header.php.
     *
     * @return void
     */
    public function fix_hidden_page_title() {
        global $title, $pagenow;

        // Only run on admin.php pages.
        if ( $pagenow !== 'admin.php' ) {
            return;
        }

        // Check if we're on our hidden pages. Read-only screen routing, no
        // state change - the same class of read core uses for $pagenow.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

        if ( $page === 'wpinvoice-editor' && empty( $title ) ) {
            $title = __( 'Template Editor', 'rockythemes-invoice-builder-for-woocommerce' );
        } elseif ( $page === 'wpinvoice-wizard' && empty( $title ) ) {
            $title = __( 'Setup Wizard', 'rockythemes-invoice-builder-for-woocommerce' );
        }
    }

    /**
     * Register admin menu items.
     *
     * @return void
     */
    public function register_menu() {
        // Main menu item - standalone menu.
        $dashboard_hook = add_menu_page(
            'RockyThemes Invoice Builder for WooCommerce',
            'Invoices',
            $this->capability,
            'wpinvoice',
            array( $this, 'render_dashboard_page' ),
            'dashicons-media-spreadsheet',
            56 // Right after WooCommerce (55).
        );

        // Add screen options for dashboard page.
        add_action( "load-{$dashboard_hook}", array( $this, 'add_dashboard_screen_options' ) );

        // Dashboard submenu (duplicates main but with correct label).
        add_submenu_page(
            'wpinvoice',
            __( 'Dashboard', 'rockythemes-invoice-builder-for-woocommerce' ),
            __( 'Dashboard', 'rockythemes-invoice-builder-for-woocommerce' ),
            $this->capability,
            'wpinvoice',
            array( $this, 'render_dashboard_page' )
        );

        // Templates submenu.
        add_submenu_page(
            'wpinvoice',
            __( 'Invoice Templates', 'rockythemes-invoice-builder-for-woocommerce' ),
            __( 'Templates', 'rockythemes-invoice-builder-for-woocommerce' ),
            $this->capability,
            'wpinvoice-templates',
            array( $this, 'render_templates_page' )
        );

        // Settings submenu.
        add_submenu_page(
            'wpinvoice',
            __( 'Invoice Settings', 'rockythemes-invoice-builder-for-woocommerce' ),
            __( 'Settings', 'rockythemes-invoice-builder-for-woocommerce' ),
            $this->capability,
            'wpinvoice-settings',
            array( $this, 'render_settings_page' )
        );

        // Editor page (hidden from menu, accessed via edit links).
        add_submenu_page(
            '', // Hidden from menu (use empty string instead of null for PHP 8.1+ compatibility).
            __( 'Template Editor', 'rockythemes-invoice-builder-for-woocommerce' ),
            __( 'Editor', 'rockythemes-invoice-builder-for-woocommerce' ),
            $this->capability,
            'wpinvoice-editor',
            array( $this, 'render_editor_page' )
        );
    }

    /**
     * Render dashboard page.
     *
     * @return void
     */
    public function render_dashboard_page() {
        // Check permissions.
        if ( ! current_user_can( $this->capability ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'rockythemes-invoice-builder-for-woocommerce' ) );
        }

        echo '<div class="wrap wpinvoice-pro-wrap">';
        echo '<h1>Invoice Builder</h1>';

        // Navigation tabs.
        $this->render_navigation_tabs( 'dashboard' );

        echo '<div class="wpinvoice-pro-content">';
        DashboardPage::get_instance()->render();
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render templates page.
     *
     * @return void
     */
    public function render_templates_page() {
        // Check permissions.
        if ( ! current_user_can( $this->capability ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'rockythemes-invoice-builder-for-woocommerce' ) );
        }

        echo '<div class="wrap wpinvoice-pro-wrap">';
        echo '<h1>' . esc_html__( 'Invoice Templates', 'rockythemes-invoice-builder-for-woocommerce' ) . '</h1>';

        // Navigation tabs.
        $this->render_navigation_tabs( 'templates' );

        echo '<div class="wpinvoice-pro-content">';
        TemplatesPage::get_instance()->render();
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render settings page.
     *
     * @return void
     */
    public function render_settings_page() {
        // Check permissions.
        if ( ! current_user_can( $this->capability ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'rockythemes-invoice-builder-for-woocommerce' ) );
        }

        echo '<div class="wrap wpinvoice-pro-wrap">';
        echo '<h1>' . esc_html__( 'Invoice Settings', 'rockythemes-invoice-builder-for-woocommerce' ) . '</h1>';

        // Navigation tabs.
        $this->render_navigation_tabs( 'settings' );

        echo '<div class="wpinvoice-pro-content">';
        SettingsPage::get_instance()->render();
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render editor page.
     *
     * @return void
     */
    public function render_editor_page() {
        // Check permissions.
        if ( ! current_user_can( $this->capability ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'rockythemes-invoice-builder-for-woocommerce' ) );
        }

        // Enqueue editor assets.
        \RockyThemes\WPInvoicePro\Core\Assets::get_instance()->enqueue_editor_assets();

        // Render editor container.
        echo '<div class="wrap wpinvoice-pro-editor-wrap">';
        echo '<div id="wpinvoice-editor" class="wpinvoice-editor-root">';
        echo '<div class="wpinvoice-editor-loading">';
        echo '<div class="wpinvoice-editor-spinner"></div>';
        echo '<p>' . esc_html__( 'Loading editor...', 'rockythemes-invoice-builder-for-woocommerce' ) . '</p>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render navigation tabs.
     *
     * @param string $current_tab Current active tab.
     * @return void
     */
    private function render_navigation_tabs( $current_tab ) {
        $tabs = array(
            'dashboard' => array(
                'label' => __( 'Dashboard', 'rockythemes-invoice-builder-for-woocommerce' ),
                'url'   => admin_url( 'admin.php?page=wpinvoice' ),
            ),
            'templates' => array(
                'label' => __( 'Templates', 'rockythemes-invoice-builder-for-woocommerce' ),
                'url'   => admin_url( 'admin.php?page=wpinvoice-templates' ),
            ),
            'settings'  => array(
                'label' => __( 'Settings', 'rockythemes-invoice-builder-for-woocommerce' ),
                'url'   => admin_url( 'admin.php?page=wpinvoice-settings' ),
            ),
        );

        echo '<nav class="nav-tab-wrapper wpinvoice-nav-tabs">';
        foreach ( $tabs as $tab_key => $tab ) {
            $active_class = ( $current_tab === $tab_key ) ? ' nav-tab-active' : '';
            printf(
                '<a href="%s" class="nav-tab%s">%s</a>',
                esc_url( $tab['url'] ),
                esc_attr( $active_class ),
                esc_html( $tab['label'] )
            );
        }
        echo '</nav>';
    }

    /**
     * Add screen options for dashboard page.
     *
     * @return void
     */
    public function add_dashboard_screen_options() {
        add_screen_option( 'per_page', array(
            'label'   => __( 'Orders per page', 'rockythemes-invoice-builder-for-woocommerce' ),
            'default' => 10,
            'option'  => 'wpinvoice_orders_per_page',
        ) );
    }

    /**
     * Save orders per page screen option.
     *
     * @param mixed  $status Current value of the screen option.
     * @param string $option The option name.
     * @param int    $value  The new value.
     * @return int The value to save.
     */
    public function save_orders_per_page_option( $status, $option, $value ) {
        if ( 'wpinvoice_orders_per_page' === $option ) {
            return absint( $value );
        }
        return $status;
    }

    /**
     * Get capability required for plugin pages.
     *
     * @return string
     */
    public function get_capability() {
        return $this->capability;
    }
}
