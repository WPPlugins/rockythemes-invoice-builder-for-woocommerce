<?php
/**
 * Categories & Category Assignments REST endpoint handlers.
 *
 * @package RockyThemes\WPInvoicePro\API
 */

namespace RockyThemes\WPInvoicePro\API;

use RockyThemes\WPInvoicePro\Database\CategoryAssignmentRepository;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class CategoriesEndpoint
 *
 * Hosts the REST callbacks for /category-assignments, /category-assignments/{id},
 * /category-assignments/batch and /categories — extracted from RestController.
 */
class CategoriesEndpoint {

    /**
     * Get all category assignments.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response
     */
    public function get_category_assignments( $request ) {
        $repository  = new CategoryAssignmentRepository();
        $assignments = $repository->get_all_with_details();

        return rest_ensure_response( $assignments );
    }

    /**
     * Get a single category assignment.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function get_category_assignment( $request ) {
        $repository = new CategoryAssignmentRepository();
        $assignment = $repository->get( $request->get_param( 'id' ) );

        if ( ! $assignment ) {
            return new \WP_Error(
                'assignment_not_found',
                __( 'Assignment not found.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 404 )
            );
        }

        return rest_ensure_response( $assignment );
    }

    /**
     * Create a category assignment.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function create_category_assignment( $request ) {
        $repository = new CategoryAssignmentRepository();

        $category_id = $request->get_param( 'category_id' );
        $template_id = $request->get_param( 'template_id' );
        $priority    = $request->get_param( 'priority' ) ?? 0;

        if ( ! $category_id || ! $template_id ) {
            return new \WP_Error(
                'missing_parameters',
                __( 'category_id and template_id are required.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 400 )
            );
        }

        $assignment_id = $repository->create( array(
            'category_id' => $category_id,
            'template_id' => $template_id,
            'priority'    => $priority,
        ) );

        if ( ! $assignment_id ) {
            return new \WP_Error(
                'assignment_create_failed',
                __( 'Failed to create assignment.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 500 )
            );
        }

        $assignment = $repository->get( $assignment_id );

        return rest_ensure_response( $assignment );
    }

    /**
     * Update a category assignment.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function update_category_assignment( $request ) {
        $repository    = new CategoryAssignmentRepository();
        $assignment_id = $request->get_param( 'id' );

        $existing = $repository->get( $assignment_id );
        if ( ! $existing ) {
            return new \WP_Error(
                'assignment_not_found',
                __( 'Assignment not found.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 404 )
            );
        }

        $data = array();

        if ( $request->has_param( 'template_id' ) ) {
            $data['template_id'] = $request->get_param( 'template_id' );
        }
        if ( $request->has_param( 'priority' ) ) {
            $data['priority'] = $request->get_param( 'priority' );
        }

        $repository->update( $assignment_id, $data );

        $assignment = $repository->get( $assignment_id );

        return rest_ensure_response( $assignment );
    }

    /**
     * Delete a category assignment.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function delete_category_assignment( $request ) {
        $repository    = new CategoryAssignmentRepository();
        $assignment_id = $request->get_param( 'id' );

        $existing = $repository->get( $assignment_id );
        if ( ! $existing ) {
            return new \WP_Error(
                'assignment_not_found',
                __( 'Assignment not found.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 404 )
            );
        }

        $result = $repository->delete( $assignment_id );

        if ( ! $result ) {
            return new \WP_Error(
                'assignment_delete_failed',
                __( 'Failed to delete assignment.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 500 )
            );
        }

        return rest_ensure_response( array( 'deleted' => true ) );
    }

    /**
     * Batch save category assignments.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function batch_save_category_assignments( $request ) {
        $repository  = new CategoryAssignmentRepository();
        $assignments = $request->get_param( 'assignments' );

        if ( ! is_array( $assignments ) ) {
            return new \WP_Error(
                'invalid_data',
                __( 'assignments must be an array.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 400 )
            );
        }

        $repository->save_assignments( $assignments );

        // Return updated list.
        $updated = $repository->get_all_with_details();

        return rest_ensure_response( $updated );
    }

    /**
     * Get product categories for assignment UI.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response
     */
    public function get_product_categories( $request ) {
        $terms = get_terms( array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ) );

        if ( is_wp_error( $terms ) ) {
            return rest_ensure_response( array() );
        }

        $result = array();

        foreach ( $terms as $term ) {
            $result[] = array(
                'id'     => $term->term_id,
                'name'   => $term->name,
                'slug'   => $term->slug,
                'parent' => $term->parent,
                'count'  => $term->count,
            );
        }

        return rest_ensure_response( $result );
    }
}
