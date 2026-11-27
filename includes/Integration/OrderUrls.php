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
 * Static builders for the PDF REST URL and the document viewer URL.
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
        // On Plain permalinks rest_url() returns ?rest_route=..., so a "?action=" in the path would 404.
        $url = rest_url( sprintf( 'wpinvoice/v1/pdf/%d', $order_id ) );
        $url = add_query_arg( 'action', $action, $url );

        if ( $template_id ) {
            $url = add_query_arg( 'template_id', $template_id, $url );
        }

        // Add nonce for REST API authentication when accessing via direct URL.
        return wp_nonce_url( $url, 'wp_rest' );
    }

    /**
     * Build the REST URL of an order's e-invoice (XML).
     *
     * @param int $order_id Order ID.
     * @return string Nonced REST URL.
     */
    public static function get_xml_url( $order_id ) {
        return wp_nonce_url( rest_url( sprintf( 'wpinvoice/v1/xml/%d', $order_id ) ), 'wp_rest' );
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
