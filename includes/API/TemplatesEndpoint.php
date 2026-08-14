<?php
/**
 * Templates REST endpoint handlers.
 *
 * @package RockyThemes\WPInvoicePro\API
 */

namespace RockyThemes\WPInvoicePro\API;

use RockyThemes\WPInvoicePro\Database\TemplateRepository;
use RockyThemes\WPInvoicePro\PDF\InvoiceService;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class TemplatesEndpoint
 *
 * Hosts the nine REST callbacks for /templates, /templates/{id},
 * /templates/{id}/preview, /templates/import. Extracted from RestController.
 */
class TemplatesEndpoint {

    /**
     * Get all templates.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response
     */
    public function get_templates( $request ) {
        $repository = new TemplateRepository();
        $templates  = $repository->get_all( array(
            'type' => $request->get_param( 'type' ) ?? '',
        ) );

        return rest_ensure_response( $templates );
    }

    /**
     * Get a single template.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function get_template( $request ) {
        $repository = new TemplateRepository();
        $template   = $repository->get( $request->get_param( 'id' ) );

        if ( ! $template ) {
            return new \WP_Error(
                'template_not_found',
                __( 'Template not found.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 404 )
            );
        }

        // Drop a saved preview-order pointer if that order no longer exists, so
        // the editor never fires a 404 fetch for it. Order IDs are per-site, so
        // a template that travelled between sites (import/migration) will point
        // at an order that isn't here — and on most client sites it never will.
        if ( ! empty( $template['settings']['previewOrderId'] )
            && function_exists( 'wc_get_order' )
            && ! wc_get_order( $template['settings']['previewOrderId'] ) ) {
            unset( $template['settings']['previewOrderId'] );
        }

        return rest_ensure_response( $template );
    }

    /**
     * Create a template.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function create_template( $request ) {
        $repository = new TemplateRepository();

        $template_id = $repository->create( array(
            'name'        => $request->get_param( 'name' ) ?? __( 'Untitled Template', 'rockythemes-invoice-builder-for-woocommerce' ),
            'type'        => $request->get_param( 'type' ) ?? 'invoice',
            'orientation' => $request->get_param( 'orientation' ) ?? 'portrait',
            'settings'    => $request->get_param( 'settings' ) ?? array(),
        ) );

        if ( ! $template_id ) {
            return new \WP_Error(
                'template_create_failed',
                __( 'Failed to create template.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 500 )
            );
        }

        // Save elements if provided (for Save As / Import functionality).
        if ( $request->has_param( 'elements' ) ) {
            $repository->save_elements( $template_id, $request->get_param( 'elements' ) );
        }

        $template = $repository->get( $template_id );

        // Editor deep links carry a nonce; it is minted server-side because the
        // React client cannot create one.
        $template['editor_url'] = add_query_arg(
            '_wpnonce',
            wp_create_nonce( 'wpinvoice_open_editor' ),
            admin_url( 'admin.php?page=wpinvoice-editor&template_id=' . $template_id )
        );

        return rest_ensure_response( $template );
    }

    /**
     * Update a template.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function update_template( $request ) {
        $repository  = new TemplateRepository();
        $template_id = $request->get_param( 'id' );

        $existing = $repository->get( $template_id );
        if ( ! $existing ) {
            return new \WP_Error(
                'template_not_found',
                __( 'Template not found.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 404 )
            );
        }

        $data = array();

        if ( $request->has_param( 'name' ) ) {
            $data['name'] = $request->get_param( 'name' );
        }
        if ( $request->has_param( 'type' ) ) {
            $data['type'] = $request->get_param( 'type' );
        }
        if ( $request->has_param( 'orientation' ) ) {
            $data['orientation'] = $request->get_param( 'orientation' );
        }
        if ( $request->has_param( 'settings' ) ) {
            $data['settings'] = $request->get_param( 'settings' );
        }

        $repository->update( $template_id, $data );

        // Update elements if provided.
        if ( $request->has_param( 'elements' ) ) {
            $repository->save_elements( $template_id, $request->get_param( 'elements' ) );
        }

        $template = $repository->get( $template_id );

        return rest_ensure_response( $template );
    }

    /**
     * Delete a template.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function delete_template( $request ) {
        $repository  = new TemplateRepository();
        $template_id = $request->get_param( 'id' );

        $existing = $repository->get( $template_id );
        if ( ! $existing ) {
            return new \WP_Error(
                'template_not_found',
                __( 'Template not found.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 404 )
            );
        }

        if ( $existing['is_default'] ) {
            return new \WP_Error(
                'cannot_delete_default',
                __( 'Cannot delete the default template.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 400 )
            );
        }

        $result = $repository->delete( $template_id );

        if ( ! $result ) {
            return new \WP_Error(
                'template_delete_failed',
                __( 'Failed to delete template.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 500 )
            );
        }

        return rest_ensure_response( array( 'deleted' => true ) );
    }

    /**
     * Duplicate a template.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function duplicate_template( $request ) {
        $repository  = new TemplateRepository();
        $template_id = $request->get_param( 'id' );

        $new_id = $repository->duplicate( $template_id );

        if ( ! $new_id ) {
            return new \WP_Error(
                'template_duplicate_failed',
                __( 'Failed to duplicate template.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 500 )
            );
        }

        $template = $repository->get( $new_id );

        return rest_ensure_response( $template );
    }

    /**
     * Export a template as JSON.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function export_template( $request ) {
        $repository  = new TemplateRepository();
        $template_id = $request->get_param( 'id' );

        $template = $repository->get( $template_id );

        if ( ! $template ) {
            return new \WP_Error(
                'template_not_found',
                __( 'Template not found.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 404 )
            );
        }

        // Prepare export data (exclude IDs for portability).
        $export_data = array(
            'wpinvoice_version' => WPINVOICE_IBWC_VERSION,
            'export_date'       => gmdate( 'Y-m-d H:i:s' ),
            'template'          => array(
                'name'        => $template['name'],
                'type'        => $template['type'],
                'orientation' => $template['orientation'] ?? 'portrait',
                'settings'    => $template['settings'] ?? array(),
                'elements'    => array_map( function( $element ) {
                    // Remove IDs from elements for portability.
                    return array(
                        'element_type' => $element['element_type'],
                        'section'      => $element['section'],
                        'sort_order'   => $element['sort_order'],
                        'settings'     => $element['settings'] ?? array(),
                    );
                }, $template['elements'] ?? array() ),
            ),
        );

        return rest_ensure_response( $export_data );
    }

    /**
     * Get template preview HTML.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function get_template_preview( $request ) {
        $template_id = $request->get_param( 'id' );
        $repository  = new TemplateRepository();

        $template = $repository->get( $template_id );

        if ( ! $template ) {
            return new \WP_Error(
                'template_not_found',
                __( 'Template not found.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 404 )
            );
        }

        // Render HTML preview using InvoiceService (for browser display, not PDF).
        $invoice_service = new InvoiceService();
        $html            = $invoice_service->renderPreview( $template_id, true );

        return rest_ensure_response( array(
            'html'     => $html,
            'template' => array(
                'id'          => $template['id'],
                'name'        => $template['name'],
                'type'        => $template['type'],
                'orientation' => $template['orientation'] ?? 'portrait',
                'settings'    => $template['settings'] ?? array(),
            ),
        ) );
    }

    /**
     * Import a template from JSON.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function import_template( $request ) {
        // Reject oversized payloads before parsing JSON.
        $raw_body = $request->get_body();
        if ( strlen( $raw_body ) > 5 * MB_IN_BYTES ) {
            return new \WP_Error(
                'import_too_large',
                __( 'Import file is too large (max 5MB).', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 413 )
            );
        }

        $import_data = $request->get_json_params();

        // Validate import data structure.
        if ( ! is_array( $import_data ) || ! isset( $import_data['template'] ) || ! is_array( $import_data['template'] ) ) {
            return new \WP_Error(
                'invalid_import_data',
                __( 'Invalid import file. Missing template data.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 400 )
            );
        }

        $template_data = $import_data['template'];

        // Validate required fields.
        if ( empty( $template_data['name'] ) ) {
            return new \WP_Error(
                'invalid_import_data',
                __( 'Invalid import file. Template name is required.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 400 )
            );
        }

        // Whitelist type and orientation.
        $valid_types        = array( 'invoice', 'receipt' );
        $valid_orientations = array( 'portrait', 'landscape' );

        $type        = isset( $template_data['type'] ) && in_array( $template_data['type'], $valid_types, true )
            ? $template_data['type']
            : 'invoice';
        $orientation = isset( $template_data['orientation'] ) && in_array( $template_data['orientation'], $valid_orientations, true )
            ? $template_data['orientation']
            : 'portrait';

        $repository = new TemplateRepository();

        // previewOrderId is a per-site convenience pointer to a local
        // WooCommerce order. It is meaningless on the importing site (and the
        // editor's preview fetch 404s on it), so drop it from imported settings.
        $import_settings = ImportSanitizer::sanitize( $template_data['settings'] ?? array() );
        if ( is_array( $import_settings ) ) {
            unset( $import_settings['previewOrderId'] );
        }

        // Create the template.
        $template_id = $repository->create( array(
            'name'        => sanitize_text_field( $template_data['name'] ) . ' ' . __( '(Imported)', 'rockythemes-invoice-builder-for-woocommerce' ),
            'type'        => $type,
            'orientation' => $orientation,
            'settings'    => $import_settings,
        ) );

        if ( ! $template_id ) {
            return new \WP_Error(
                'template_import_failed',
                __( 'Failed to import template.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 500 )
            );
        }

        // Save elements if provided.
        if ( ! empty( $template_data['elements'] ) && is_array( $template_data['elements'] ) ) {
            $repository->save_elements(
                $template_id,
                ImportSanitizer::filter_supported_elements(
                    ImportSanitizer::sanitize( $template_data['elements'] )
                )
            );
        }

        $template = $repository->get( $template_id );

        return rest_ensure_response( array(
            'success'    => true,
            'message'    => __( 'Template imported successfully.', 'rockythemes-invoice-builder-for-woocommerce' ),
            'template'   => $template,
            // Minted server-side: the React client cannot create nonces.
            'editor_url' => add_query_arg(
                '_wpnonce',
                wp_create_nonce( 'wpinvoice_open_editor' ),
                admin_url( 'admin.php?page=wpinvoice-editor&template_id=' . $template_id )
            ),
        ) );
    }
}
