<?php
/**
 * Predefined templates REST endpoint handlers.
 *
 * @package RockyThemes\WPInvoicePro\API
 */

namespace RockyThemes\WPInvoicePro\API;

use RockyThemes\WPInvoicePro\Templates\PredefinedTemplateImporter;
use RockyThemes\WPInvoicePro\Templates\PredefinedTemplates;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class PredefinedEndpoint
 *
 * Hosts the REST callbacks for /predefined-templates — extracted from
 * RestController. Designs not bundled with this build are refused.
 */
class PredefinedEndpoint {

    /**
     * Get all predefined templates.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response
     */
    public function get_predefined_templates( $request ) {
        $templates      = PredefinedTemplates::get_templates();
        $categories_raw = PredefinedTemplates::get_categories();

        // Convert categories to key-value format for React.
        $categories = array();
        foreach ( $categories_raw as $cat ) {
            $categories[ $cat['id'] ] = $cat['name'];
        }

        return rest_ensure_response( array(
            'templates'  => $templates,
            'categories' => $categories,
        ) );
    }

    /**
     * Get a single predefined template with full JSON data.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function get_predefined_template( $request ) {
        $importer = new PredefinedTemplateImporter();
        $result   = $importer->get_design( (int) $request->get_param( 'id' ) );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        return rest_ensure_response( array(
            'template' => $result['meta'],
            'json'     => $result['design'],
        ) );
    }

    /**
     * Import a predefined template server-side (editor "Import as New").
     *
     * Runs the same shared pipeline as the admin Templates page and the
     * onboarding wizard, so the design JSON never round-trips through the
     * browser and is stored verbatim.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function import_predefined_template( $request ) {
        $importer = new PredefinedTemplateImporter();
        $result   = $importer->import( array( 'id' => (int) $request->get_param( 'id' ) ) );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        return rest_ensure_response( array(
            'success'    => true,
            'message'    => __( 'Template imported successfully.', 'rockythemes-invoice-builder-for-woocommerce' ),
            'template'   => $result,
            // Minted server-side: the React client cannot create nonces.
            'editor_url' => add_query_arg(
                '_wpnonce',
                wp_create_nonce( 'wpinvoice_open_editor' ),
                admin_url( 'admin.php?page=wpinvoice-editor&template_id=' . $result['id'] )
            ),
        ) );
    }
}
