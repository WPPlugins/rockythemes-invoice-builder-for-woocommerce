<?php
/**
 * Main Plugin class.
 *
 * @package RockyThemes\WPInvoicePro\Core
 */

namespace RockyThemes\WPInvoicePro\Core;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class Plugin
 *
 * Main plugin class that initializes all components.
 * Implements singleton pattern to ensure only one instance exists.
 */
class Plugin {

    /**
     * Plugin instance.
     *
     * @var Plugin|null
     */
    private static $instance = null;

    /**
     * Plugin version.
     *
     * @var string
     */
    private $version;

    /**
     * Get plugin instance.
     *
     * @return Plugin
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Plugin constructor.
     *
     * Private to enforce singleton pattern.
     */
    private function __construct() {
        $this->version = WPINVOICE_IBWC_VERSION;

        $this->init_hooks();
        $this->check_upgrade();
    }

    /**
     * Prevent cloning of the instance.
     *
     * @return void
     */
    private function __clone() {}

    /**
     * Prevent unserializing of the instance.
     *
     * @return void
     * @throws \Exception When attempting to unserialize.
     */
    public function __wakeup() {
        throw new \Exception( 'Cannot unserialize singleton' );
    }

    /**
     * Initialize hooks.
     *
     * @return void
     */
    private function init_hooks() {
        // Initialize components after WooCommerce is fully loaded.
        add_action( 'woocommerce_init', array( $this, 'init_components' ) );

        // Admin hooks.
        if ( is_admin() ) {
            add_action( 'admin_init', array( $this, 'maybe_redirect_after_activation' ) );
        }
    }

    /**
     * Check for database upgrades.
     *
     * @return void
     */
    private function check_upgrade() {
        Activator::maybe_upgrade();
    }

    /**
     * Initialize plugin components.
     *
     * Load order is gated by request context so public frontend pageviews
     * only wire up what is strictly needed for customers to view and print
     * their own invoices from My Account — everything else (editor assets,
     * admin menus, REST registration) stays unloaded.
     *
     * @return void
     */
    public function init_components() {
        $is_admin_ctx = is_admin() || wp_doing_ajax() || $this->is_rest_request();

        // Frontend pageview path — minimum viable surface.
        if ( ! $is_admin_ctx ) {
            // My Account invoice download / view button + endpoint.
            \RockyThemes\WPInvoicePro\Frontend\MyAccountIntegration::get_instance();

            // WooCommerceIntegration still needs to exist on the frontend
            // because checkout status transitions fire
            // `woocommerce_order_status_*` and transactional emails fire
            // `woocommerce_email_attachments` on the request that completes
            // the order. init_hooks() self-gates everything admin-only.
            \RockyThemes\WPInvoicePro\Integration\WooCommerceIntegration::get_instance();

            /**
             * Fires when Invoice Builder is fully loaded.
             *
             * @param Plugin $plugin The plugin instance.
             */
            do_action( 'wpinvoice_pro_loaded', $this );
            return;
        }

        // Backend path — admin, AJAX, or REST request.

        // FontManager and Assets are only consumed by admin screens and by
        // REST preview/editor endpoints; skip them on pure frontend.
        FontManager::get_instance();
        Assets::get_instance();

        // Admin UI components.
        if ( is_admin() ) {
            \RockyThemes\WPInvoicePro\Admin\AdminMenu::get_instance();
            \RockyThemes\WPInvoicePro\Admin\SettingsPage::get_instance();
            \RockyThemes\WPInvoicePro\Admin\TemplatesPage::get_instance();
            \RockyThemes\WPInvoicePro\Admin\OnboardingWizard::get_instance();
            \RockyThemes\WPInvoicePro\Admin\DashboardPage::get_instance()->init();
        }

        // REST API routes.
        \RockyThemes\WPInvoicePro\API\RestController::get_instance();

        // WooCommerce integration (meta boxes, bulk print, columns, etc.).
        \RockyThemes\WPInvoicePro\Integration\WooCommerceIntegration::get_instance();

        // Frontend integration is also needed on AJAX because my-account
        // actions may post to admin-ajax.php.
        if ( wp_doing_ajax() ) {
            \RockyThemes\WPInvoicePro\Frontend\MyAccountIntegration::get_instance();
        }

        /**
         * Fires when Invoice Builder is fully loaded.
         *
         * @param Plugin $plugin The plugin instance.
         */
        do_action( 'wpinvoice_pro_loaded', $this );
    }

    /**
     * Redirect to setup wizard or dashboard after activation.
     *
     * @return void
     */
    public function maybe_redirect_after_activation() {
        // Check if we should redirect.
        if ( ! get_transient( 'wpinvoice_pro_activated' ) ) {
            return;
        }

        // Delete the transient.
        delete_transient( 'wpinvoice_pro_activated' );

        // Don't redirect if activating from network or bulk.
        if ( is_network_admin() || isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            return;
        }

        // Check if wizard has been completed.
        $wizard = \RockyThemes\WPInvoicePro\Admin\OnboardingWizard::get_instance();
        if ( $wizard->should_show_wizard() ) {
            // Redirect to setup wizard.
            wp_safe_redirect( admin_url( 'admin.php?page=wpinvoice-wizard' ) );
            exit;
        }

        // Redirect to dashboard page.
        wp_safe_redirect( admin_url( 'admin.php?page=wpinvoice' ) );
        exit;
    }

    /**
     * Get plugin version.
     *
     * @return string
     */
    public function get_version() {
        return $this->version;
    }

    /**
     * Get plugin path.
     *
     * @param string $path Optional. Path relative to plugin directory.
     * @return string
     */
    public function get_path( $path = '' ) {
        return WPINVOICE_IBWC_PATH . ltrim( $path, '/' );
    }

    /**
     * Get plugin URL.
     *
     * @param string $path Optional. Path relative to plugin URL.
     * @return string
     */
    public function get_url( $path = '' ) {
        return WPINVOICE_IBWC_URL . ltrim( $path, '/' );
    }

    /**
     * Get assets URL.
     *
     * @param string $path Optional. Path relative to assets directory.
     * @return string
     */
    public function get_assets_url( $path = '' ) {
        return $this->get_url( 'assets/' . ltrim( $path, '/' ) );
    }

    /**
     * Get build URL (for React compiled assets).
     *
     * @param string $path Optional. Path relative to build directory.
     * @return string
     */
    public function get_build_url( $path = '' ) {
        return $this->get_url( 'build/' . ltrim( $path, '/' ) );
    }

    /**
     * Check if current request is a REST API request.
     *
     * @return bool
     */
    public function is_rest_request() {
        if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
            return true;
        }

        // init_components runs on `woocommerce_init` (during `init`), which is
        // before WordPress defines REST_REQUEST on `parse_request`. Sites using
        // plain permalinks reach the REST API via the `?rest_route=/...` query
        // var instead of the `/wp-json/` path, so the REQUEST_URI check below
        // never matches for them. Detect that form explicitly, otherwise the
        // REST namespace is never registered and every call 404s with
        // "No route was found matching the URL and request method".
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( ! empty( $_GET['rest_route'] ) ) {
            return true;
        }

        // Pretty permalinks: the REST prefix (`wp-json/`) is in the URI.
        if ( ! empty( $_SERVER['REQUEST_URI'] ) ) {
            $rest_prefix  = trailingslashit( rest_get_url_prefix() );
            $request_path = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );

            return strpos( $request_path, $rest_prefix ) !== false;
        }

        return false;
    }

    /**
     * Check if the current user can manage WooCommerce.
     *
     * @return bool
     */
    public function current_user_can_manage() {
        return current_user_can( 'manage_woocommerce' );
    }
}
