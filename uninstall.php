<?php
/**
 * Uninstall Invoice Builder.
 *
 * Nothing is removed while another build of the plugin is still installed.
 *
 * @package RockyThemes\WPInvoicePro
 */

// Exit if not called from WordPress uninstall.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

require_once ABSPATH . 'wp-admin/includes/plugin.php';

/*
 * Another build is matched on its plugin header, so a renamed or deactivated copy is found too.
 * Self is taken from __DIR__. In a batch delete, WP_UNINSTALL_PLUGIN keeps naming the first plugin.
 */
$wpinvoice_self  = basename( __DIR__ );
$wpinvoice_other = false;

foreach ( get_plugins() as $wpinvoice_file => $wpinvoice_data ) {
    if ( dirname( $wpinvoice_file ) === $wpinvoice_self ) {
        continue;
    }

    $wpinvoice_domain = isset( $wpinvoice_data['TextDomain'] ) ? $wpinvoice_data['TextDomain'] : '';
    $wpinvoice_name   = isset( $wpinvoice_data['Name'] ) ? $wpinvoice_data['Name'] : '';

    /*
     * The free build exists under two text domains. The name checks cover a header that omits the domain.
     * The name test is a deliberate substring match: a false positive only means data is kept.
     */
    if ( 'wpinvoice-pro' === $wpinvoice_domain
        || 'invoice-builder-for-woocommerce' === $wpinvoice_domain
        || 'rockythemes-invoice-builder-for-woocommerce' === $wpinvoice_domain
        || 0 === strpos( $wpinvoice_name, 'WPInvoice Pro' )
        || false !== strpos( $wpinvoice_name, 'Invoice Builder' ) ) {
        $wpinvoice_other = true;
        break;
    }
}

if ( $wpinvoice_other ) {
    // Another build owns the shared data. Remove nothing.
    return;
}

/*
 * The owner's choice from Settings > Advanced. Absent means keep.
 * Read here too: the builds share a namespace, so the Activator that runs may be the other build's, or older.
 * The literal is Activator::KEEP_DATA_OPTION, spelled out because no autoloader has run yet.
 */
if ( get_option( 'wpinvoice_pro_keep_data_on_uninstall', 1 ) ) {
    return;
}

/*
 * No other build uses the data, so the legacy preserve marker is stale. Left set, it would block the Activator.
 * Keep this below the check above: older builds rely on the marker whenever the data stays.
 */
delete_option( 'wpinvoice_pro_preserve_data' );

if ( ! class_exists( '\RockyThemes\WPInvoicePro\Core\Activator', false )
    && file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
    require_once __DIR__ . '/vendor/autoload.php';
}

if ( class_exists( '\RockyThemes\WPInvoicePro\Core\Activator' ) ) {
    \RockyThemes\WPInvoicePro\Core\Activator::uninstall();
}
