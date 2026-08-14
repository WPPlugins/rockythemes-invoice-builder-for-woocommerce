<?php
/**
 * Plugin Name: RockyThemes Invoice Builder for WooCommerce
 * Plugin URI: https://wpinvoice.pro
 * Description: Design WooCommerce invoices and receipts in a drag-and-drop editor, then attach the PDF to order emails automatically.
 * Version: 1.0.0
 * Author: RockyThemes
 * Author URI: https://rockythemes.com
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: rockythemes-invoice-builder-for-woocommerce
 * Requires at least: 6.2
 * Tested up to: 7.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 11.0
 *
 * @package RockyThemes\WPInvoicePro
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Plugin version.
 */
define( 'WPINVOICE_IBWC_VERSION', '1.0.0' );

/**
 * Plugin file path.
 */
define( 'WPINVOICE_IBWC_FILE', __FILE__ );

/**
 * Plugin directory path.
 */
define( 'WPINVOICE_IBWC_PATH', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL.
 */
define( 'WPINVOICE_IBWC_URL', plugin_dir_url( __FILE__ ) );

/**
 * Plugin basename.
 */
define( 'WPINVOICE_IBWC_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Minimum WooCommerce version required.
 */
define( 'WPINVOICE_IBWC_MIN_WC_VERSION', '8.0' );

/**
 * Minimum WordPress version required.
 */
define( 'WPINVOICE_IBWC_MIN_WP_VERSION', '6.2' );

/**
 * Check if WooCommerce is active.
 *
 * @return bool
 */
function wpinvoice_ibwc_is_woocommerce_active() {
    // Check if WooCommerce class exists (handles both single site and multisite).
    if ( class_exists( 'WooCommerce' ) ) {
        return true;
    }

    // Fallback: Check if WooCommerce plugin file is in active plugins.
    $active_plugins = (array) get_option( 'active_plugins', array() );

    if ( is_multisite() ) {
        $active_plugins = array_merge( $active_plugins, array_keys( get_site_option( 'active_sitewide_plugins', array() ) ) );
    }

    return in_array( 'woocommerce/woocommerce.php', $active_plugins, true );
}

/**
 * Display admin notice when WooCommerce is not active.
 *
 * @return void
 */
function wpinvoice_ibwc_woocommerce_missing_notice() {
    if ( ! current_user_can( 'activate_plugins' ) ) {
        return;
    }

    $woocommerce_install_url = wp_nonce_url(
        add_query_arg(
            array(
                'action' => 'install-plugin',
                'plugin' => 'woocommerce',
            ),
            admin_url( 'update.php' )
        ),
        'install-plugin_woocommerce'
    );

    $message = sprintf(
        /* translators: 1: Plugin name 2: WooCommerce 3: Link to install WooCommerce */
        esc_html__( '%1$s requires %2$s to be installed and activated. %3$s', 'rockythemes-invoice-builder-for-woocommerce' ),
        '<strong>RockyThemes Invoice Builder for WooCommerce</strong>',
        '<strong>WooCommerce</strong>',
        '<a href="' . esc_url( $woocommerce_install_url ) . '">' . esc_html__( 'Install WooCommerce now', 'rockythemes-invoice-builder-for-woocommerce' ) . '</a>'
    );

    printf(
        '<div class="notice notice-error"><p>%s</p></div>',
        wp_kses_post( $message )
    );
}

/**
 * Check WooCommerce version compatibility.
 *
 * @return bool
 */
function wpinvoice_ibwc_is_woocommerce_version_compatible() {
    if ( ! defined( 'WC_VERSION' ) ) {
        return false;
    }

    return version_compare( WC_VERSION, WPINVOICE_IBWC_MIN_WC_VERSION, '>=' );
}

/**
 * Display admin notice when WooCommerce version is not compatible.
 *
 * @return void
 */
function wpinvoice_ibwc_woocommerce_version_notice() {
    if ( ! current_user_can( 'activate_plugins' ) ) {
        return;
    }

    $message = sprintf(
        /* translators: 1: Plugin name 2: WooCommerce 3: Required version */
        esc_html__( '%1$s requires %2$s version %3$s or higher. Please update WooCommerce to use this plugin.', 'rockythemes-invoice-builder-for-woocommerce' ),
        '<strong>RockyThemes Invoice Builder for WooCommerce</strong>',
        '<strong>WooCommerce</strong>',
        WPINVOICE_IBWC_MIN_WC_VERSION
    );

    printf(
        '<div class="notice notice-error"><p>%s</p></div>',
        wp_kses_post( $message )
    );
}

/**
 * Activation hook - prevent activation if WooCommerce is not active.
 *
 * @return void
 */
function wpinvoice_ibwc_activate() {
    /*
     * Refuse to run alongside a paid WPInvoice build. Both write the same
     * tables and options, so two of them in one request is not a supported
     * state - and the paid build already does everything this one does.
     *
     * wp_die() here aborts the activation cleanly: WordPress fires this hook
     * before it adds the plugin to active_plugins, so nothing is left half on.
     */
    if ( defined( 'WPINVOICE_PRO_FILE' ) && WPINVOICE_PRO_FILE !== __FILE__ ) {   // paid-build-symbol
        wp_die(
            sprintf(
                /* translators: 1: this plugin's name 2: the paid plugin's name */
                esc_html__( '%1$s cannot run at the same time as %2$s, which already includes everything it does. Your templates, company details and invoice numbering are shared between the two and have not been touched. Deactivate %2$s first if you want to use the free version instead.', 'rockythemes-invoice-builder-for-woocommerce' ),
                '<strong>RockyThemes Invoice Builder for WooCommerce</strong>',
                '<strong>WPInvoice Pro</strong>'
            ),
            esc_html__( 'Plugin Activation Error', 'rockythemes-invoice-builder-for-woocommerce' ),
            array(
                'back_link' => true,
            )
        );
    }

    // Check if WooCommerce is active.
    if ( ! wpinvoice_ibwc_is_woocommerce_active() ) {
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die(
            sprintf(
                /* translators: 1: Plugin name 2: WooCommerce */
                esc_html__( '%1$s requires %2$s to be installed and activated.', 'rockythemes-invoice-builder-for-woocommerce' ),
                '<strong>RockyThemes Invoice Builder for WooCommerce</strong>',
                '<strong>WooCommerce</strong>'
            ),
            esc_html__( 'Plugin Activation Error', 'rockythemes-invoice-builder-for-woocommerce' ),
            array(
                'back_link' => true,
            )
        );
    }

    // Load the Activator class and run activation.
    require_once WPINVOICE_IBWC_PATH . 'vendor/autoload.php';
    \RockyThemes\WPInvoicePro\Core\Activator::activate();
}
register_activation_hook( __FILE__, 'wpinvoice_ibwc_activate' );

/**
 * Deactivation hook.
 *
 * @return void
 */
function wpinvoice_ibwc_deactivate() {
    require_once WPINVOICE_IBWC_PATH . 'vendor/autoload.php';
    \RockyThemes\WPInvoicePro\Core\Activator::deactivate();
}
register_deactivation_hook( __FILE__, 'wpinvoice_ibwc_deactivate' );

/**
 * Stand down when a paid WPInvoice build is running.
 *
 * Both builds read and write the same tables and the same options, so only one
 * of them may run at a time. The paid build is detected by its own constant
 * rather than by a folder name, so renaming either plugin directory changes
 * nothing. This runs on plugins_loaded, by which point WordPress has included
 * every active plugin's main file, so it does not matter which build loaded
 * first.
 *
 * @return bool True when this build has stood down for the other one.
 */
function wpinvoice_ibwc_hand_over() {
    static $handed_over = null;

    if ( null === $handed_over ) {
        // The paid build's constant, read deliberately. The second test keeps
        // this correct in the source tree, where this build still declares the
        // same name; in the packaged build the name belongs to the paid plugin
        // alone.
        $handed_over = defined( 'WPINVOICE_PRO_FILE' )      // paid-build-symbol
            && WPINVOICE_PRO_FILE !== __FILE__;            // paid-build-symbol
    }

    if ( ! $handed_over ) {
        return false;
    }

    // Only touch the database from a real admin pageview: never from a customer
    // request, an AJAX call or cron.
    if ( ! is_admin() || wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
        return true;
    }

    // The stored data is now shared with another build. Neither build's
    // uninstall routine may drop it while the other one is still installed.
    update_option( 'wpinvoice_pro_preserve_data', 1 );

    // Let the paid build tell the user what happened, and when.
    update_option( 'wpinvoice_handed_over_from_free', time() );

    /*
     * Both builds read the same onboarding flag. This site is already
     * configured, so do not let the other build re-run its setup wizard over
     * live data - its "Blank Template" step moves the default away from the
     * template this shop actually uses.
     */
    if ( ! get_option( 'wpinvoice_pro_wizard_completed', false ) && wpinvoice_ibwc_install_has_data() ) {
        update_option( 'wpinvoice_pro_wizard_completed', true );
    }

    require_once ABSPATH . 'wp-admin/includes/plugin.php';

    /*
     * Silent, deliberately. A non-silent deactivation fires this build's
     * deactivation hook, which loads its Composer autoloader inside a request
     * the other build is still booting in. Nothing is lost by skipping it:
     * Activator::deactivate() only clears a cron hook nothing schedules and
     * flushes rewrite rules, and the other build re-flushes anyway because
     * wpinvoice_pro_rewrite_version changes.
     */
    deactivate_plugins( plugin_basename( __FILE__ ), true );

    add_action( 'admin_notices', 'wpinvoice_ibwc_handed_over_notice' );

    return true;
}

/**
 * Has this install actually been used?
 *
 * Used to decide whether the other build's setup wizard would be re-running
 * over real work, rather than onboarding a genuinely fresh site.
 *
 * @return bool
 */
function wpinvoice_ibwc_install_has_data() {
    global $wpdb;

    $settings = get_option( 'wpinvoice_pro_settings', array() );
    if ( is_array( $settings ) && isset( $settings['company_name'] )
        && '' !== trim( (string) $settings['company_name'] ) ) {
        return true;
    }

    $blanks = array_filter(
        array(
            (int) get_option( 'wpinvoice_pro_blank_template_id', 0 ),
            (int) get_option( 'wpinvoice_pro_blank_receipt_template_id', 0 ),
        )
    );

    $table = $wpdb->prefix . 'wpinvoice_templates';

    // The table goes in through the %i identifier placeholder and each blank id
    // through its own %d, so nothing is interpolated into the SQL.
    if ( $blanks ) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table with no WP_Query equivalent, and this one-off check has to see the rows as they are right now.
        return (int) $wpdb->get_var(
            $wpdb->prepare(
                'SELECT COUNT(*) FROM %i WHERE status = %s AND id NOT IN ('
                    . implode( ',', array_fill( 0, count( $blanks ), '%d' ) )
                    . ')',
                array_merge( array( $table, 'active' ), array_map( 'absint', $blanks ) )
            )
        ) > 0;
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table with no WP_Query equivalent, and this one-off check has to see the rows as they are right now.
    return (int) $wpdb->get_var(
        $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE status = %s', $table, 'active' )
    ) > 0;
}

/**
 * One-time notice shown in the request where this build stood down.
 *
 * @return void
 */
function wpinvoice_ibwc_handed_over_notice() {
    if ( ! current_user_can( 'activate_plugins' ) ) {
        return;
    }

    printf(
        '<div class="notice notice-success"><p><strong>%s</strong> %s</p></div>',
        esc_html__( 'WPInvoice Pro is now running this site.', 'rockythemes-invoice-builder-for-woocommerce' ),
        esc_html__(
            'RockyThemes Invoice Builder for WooCommerce has been deactivated automatically. Both plugins use the same templates, company details and invoice numbering, so nothing had to be exported or imported and nothing was lost. You can leave the free plugin installed and inactive, or delete it - deleting it will not remove your templates or settings.',
            'rockythemes-invoice-builder-for-woocommerce'
        )
    );
}

/**
 * Initialize the plugin.
 *
 * @return void
 */
function wpinvoice_ibwc_init() {
    // A paid build is running this site; this one steps aside.
    if ( wpinvoice_ibwc_hand_over() ) {
        return;
    }

    // Check if WooCommerce is active.
    if ( ! wpinvoice_ibwc_is_woocommerce_active() ) {
        add_action( 'admin_notices', 'wpinvoice_ibwc_woocommerce_missing_notice' );
        return;
    }

    // Check WooCommerce version compatibility.
    if ( ! wpinvoice_ibwc_is_woocommerce_version_compatible() ) {
        add_action( 'admin_notices', 'wpinvoice_ibwc_woocommerce_version_notice' );
        return;
    }

    // Load Composer autoloader.
    if ( file_exists( WPINVOICE_IBWC_PATH . 'vendor/autoload.php' ) ) {
        require_once WPINVOICE_IBWC_PATH . 'vendor/autoload.php';
    } else {
        add_action( 'admin_notices', function() {
            printf(
                '<div class="notice notice-error"><p>%s</p></div>',
                esc_html__( 'Invoice Builder: Composer dependencies are not installed. Please run "composer install" in the plugin directory.', 'rockythemes-invoice-builder-for-woocommerce' )
            );
        });
        return;
    }

    // Initialize the plugin.
    \RockyThemes\WPInvoicePro\Core\Plugin::get_instance();
}
add_action( 'plugins_loaded', 'wpinvoice_ibwc_init' );

/**
 * Declare compatibility with WooCommerce HPOS (High-Performance Order Storage).
 *
 * @return void
 */
function wpinvoice_ibwc_declare_hpos_compatibility() {
    // Runs before plugins_loaded, so it cannot rely on the stand-down having
    // happened yet - test the paid build's constant directly. Declaring
    // compatibility twice for two different files is not fatal, but the paid
    // build is the one that will actually handle the orders.
    if ( defined( 'WPINVOICE_PRO_FILE' ) && WPINVOICE_PRO_FILE !== __FILE__ ) {   // paid-build-symbol
        return;
    }

    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            __FILE__,
            true
        );
    }
}
add_action( 'before_woocommerce_init', 'wpinvoice_ibwc_declare_hpos_compatibility' );
