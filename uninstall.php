<?php
/**
 * Uninstall Invoice Builder.
 *
 * Removes this plugin's tables and options - unless another build of the same
 * plugin is still installed on this site. The paid and free builds store their
 * templates, settings and invoice numbering in the same tables and under the
 * same option names, so deleting one must never take the other one's data with
 * it.
 *
 * The guard has to sit here rather than inside Activator::uninstall(), because
 * both builds share the RockyThemes\WPInvoicePro namespace: when the other
 * build is active its Activator is already in memory, and the class_exists()
 * call below would resolve to *its* copy. A guard placed in this build's
 * Activator would never be consulted.
 *
 * @package RockyThemes\WPInvoicePro
 */

// Exit if not called from WordPress uninstall.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

require_once ABSPATH . 'wp-admin/includes/plugin.php';

/*
 * Look for another build of this plugin.
 *
 * Matched on the plugin header rather than the folder name, so a renamed
 * directory is still found, and an installed-but-deactivated copy is found too
 * - which matters, because the sequence that loses the data is "deactivate one
 * build, delete it, then install the other", where the survivor is merely
 * present on disk.
 *
 * Self is identified from __DIR__, NOT from WP_UNINSTALL_PLUGIN. That constant
 * is define()d inside uninstall_plugin(), which delete_plugins() calls once per
 * plugin in a loop - so from the second plugin onwards define() only warns and
 * the value still names the FIRST plugin of the batch. Reading it here would
 * make this file mistake some other plugin for itself.
 */
$wpinvoice_self  = basename( __DIR__ );
$wpinvoice_other = false;

foreach ( get_plugins() as $wpinvoice_file => $wpinvoice_data ) {
    if ( dirname( $wpinvoice_file ) === $wpinvoice_self ) {
        continue;
    }

    $wpinvoice_domain = isset( $wpinvoice_data['TextDomain'] ) ? $wpinvoice_data['TextDomain'] : '';
    $wpinvoice_name   = isset( $wpinvoice_data['Name'] ) ? $wpinvoice_data['Name'] : '';

    // All these text domains are this author's own - the free build's slug
    // changed once during wp.org review, so both spellings stay here; a dev
    // machine may still carry the old one. The name checks are the fallback
    // for a build whose header omits the domain, and they are what tells the
    // builds apart in a development checkout, where both carry wpinvoice-pro.
    // The name test is a substring match on purpose: it has to catch both
    // "Invoice Builder for WooCommerce" and "RockyThemes Invoice Builder for
    // WooCommerce", and a false positive only means data is kept.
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
 * The owner's own choice, from Settings -> Advanced. Absent means keep.
 *
 * Read here as well as in Activator::uninstall(), and deliberately so: the two
 * builds share the RockyThemes\WPInvoicePro namespace, so the Activator that
 * ends up running may belong to the other build and may be an older version
 * that has never heard of this option. This file is the only place guaranteed
 * to be ours. The literal is Activator::KEEP_DATA_OPTION, spelled out because
 * no autoloader has run yet.
 */
if ( get_option( 'wpinvoice_pro_keep_data_on_uninstall', 1 ) ) {
    return;
}

/*
 * Everything is about to go. The scan above proved no other build is using the
 * data, so the legacy "another build is here" marker is stale - and if it were
 * left set it would stop the Activator from honouring the choice just read.
 *
 * This must not run before the check above: clearing it while KEEPING the data
 * would strip the only protection older paid builds understand.
 */
delete_option( 'wpinvoice_pro_preserve_data' );

// Load autoloader.
if ( ! class_exists( '\RockyThemes\WPInvoicePro\Core\Activator', false )
    && file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
    require_once __DIR__ . '/vendor/autoload.php';
}

// Run uninstall.
if ( class_exists( '\RockyThemes\WPInvoicePro\Core\Activator' ) ) {
    \RockyThemes\WPInvoicePro\Core\Activator::uninstall();
}
