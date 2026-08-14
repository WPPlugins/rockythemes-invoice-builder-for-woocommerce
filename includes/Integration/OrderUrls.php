<?php
/**
 * Order URL helpers for invoice view / download links.
 *
 * @package RockyThemes\WPInvoicePro\Integration
 */

namespace RockyThemes\WPInvoicePro\Integration;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class OrderUrls
 *
 * Static utilities for building the PDF REST URL and the HTML document
 * viewer URL. Kept separate from WooCommerceIntegration so the order meta
 * box, the order list actions, the bulk print handler and MyAccount can
 * all reuse the exact same URL builders without pulling in the full
 * integration class.
 */
class OrderUrls {

    /**
     * Build the REST PDF URL for an order.
     *
     * @param int      $order_id    Order ID.
     * @param string   $action      Action type ("view" or "download").
     * @param int|null $template_id Optional template ID to force a specific template.
     * @return string Nonced REST URL.
     */
    public static function get_pdf_url( $order_id, $action = 'download', $template_id = null ) {
        // Build the route, then add query args separately. On Plain permalinks
        // rest_url() returns ?rest_route=..., so a "?action=" baked into the
        // path would be swallowed into the rest_route value and the route would
        // 404. add_query_arg keeps action/template_id as real query params.
        $url = rest_url( sprintf( 'wpinvoice/v1/pdf/%d', $order_id ) );
        $url = add_query_arg( 'action', $action, $url );

        if ( $template_id ) {
            $url = add_query_arg( 'template_id', $template_id, $url );
        }

        // Add nonce for REST API authentication when accessing via direct URL.
        return wp_nonce_url( $url, 'wp_rest' );
    }

    /**
     * Build the on-screen viewer URL for a single order.
     *
     * @param int    $order_id Order ID.
     * @param string $doc_type Document type ("invoice", "receipt").
     * @return string
     */
    public static function get_view_url( $order_id, $doc_type = 'invoice' ) {
        $args = array(
            'page'     => DocumentViewerPage::PAGE_SLUG,
            'order_id' => $order_id,
            '_wpnonce' => wp_create_nonce( DocumentViewerPage::NONCE_ACTION ),
        );

        if ( 'invoice' !== $doc_type ) {
            $args['doc_type'] = $doc_type;
        }

        return add_query_arg( $args, admin_url( 'admin.php' ) );
    }
}
