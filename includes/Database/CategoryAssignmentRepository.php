<?php
/**
 * Category-to-template assignment repository.
 *
 * @package RockyThemes\WPInvoicePro\Database
 */

namespace RockyThemes\WPInvoicePro\Database;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * CRUD and order lookup for category-to-template assignments.
 */
class CategoryAssignmentRepository {

    /**
     * Assignments table name.
     *
     * @var string
     */
    private $table;

    /**
     * Constructor.
     */
    public function __construct() {
        global $wpdb;
        $this->table = $wpdb->prefix . 'wpinvoice_category_assignments';
    }

    /**
     * Get all assignments.
     *
     * @param array $args Query arguments.
     * @return array
     */
    public function get_all( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'template_id' => 0,
            'category_id' => 0,
            'orderby'     => 'priority',
            'order'       => 'DESC',
        );

        $args = wp_parse_args( $args, $defaults );

        $where  = '1=1';
        $params = array();

        if ( ! empty( $args['template_id'] ) ) {
            $where   .= ' AND template_id = %d';
            $params[] = absint( $args['template_id'] );
        }

        if ( ! empty( $args['category_id'] ) ) {
            $where   .= ' AND category_id = %d';
            $params[] = absint( $args['category_id'] );
        }

        $orderby = sanitize_sql_orderby( $args['orderby'] . ' ' . $args['order'] );
        if ( ! $orderby ) {
            $orderby = 'priority DESC';
        }

        // %i takes the table, so it is bound first. $where is literal fragments, $orderby is sanitized.
        $sql = "SELECT * FROM %i WHERE {$where} ORDER BY {$orderby}";
        array_unshift( $params, $this->table );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table with no WP_Query equivalent; the query is assembled from literal WHERE fragments plus a sanitize_sql_orderby() ORDER BY, the table is bound with %i and every value with prepare().
        return $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );
    }

    /**
     * Get a single assignment by ID.
     *
     * @param int $id Assignment ID.
     * @return array|null
     */
    public function get( $id ) {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table with no WP_Query equivalent, and the assignment has to be read live.
        return $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM %i WHERE id = %d',
                $this->table,
                $id
            ),
            ARRAY_A
        );
    }

    /**
     * Get assignment by category and template.
     *
     * @param int $category_id Category ID.
     * @param int $template_id Template ID.
     * @return array|null
     */
    public function get_by_category_template( $category_id, $template_id ) {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table with no WP_Query equivalent, and the assignment has to be read live.
        return $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM %i WHERE category_id = %d AND template_id = %d',
                $this->table,
                $category_id,
                $template_id
            ),
            ARRAY_A
        );
    }

    /**
     * Get all assignments for a category.
     *
     * @param int $category_id Category ID.
     * @return array
     */
    public function get_by_category( $category_id ) {
        return $this->get_all( array( 'category_id' => $category_id ) );
    }

    /**
     * Get all assignments for a template.
     *
     * @param int $template_id Template ID.
     * @return array
     */
    public function get_by_template( $template_id ) {
        return $this->get_all( array( 'template_id' => $template_id ) );
    }

    /**
     * Create a new assignment.
     *
     * @param array $data Assignment data.
     * @return int|false Assignment ID or false on failure.
     */
    public function create( $data ) {
        global $wpdb;

        $category_id = absint( $data['category_id'] ?? 0 );
        $template_id = absint( $data['template_id'] ?? 0 );
        $priority    = absint( $data['priority'] ?? 0 );

        if ( ! $category_id || ! $template_id ) {
            return false;
        }

        $existing = $this->get_by_category_template( $category_id, $template_id );
        if ( $existing ) {
            $this->update( $existing['id'], array( 'priority' => $priority ) );
            return $existing['id'];
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $result = $wpdb->insert(
            $this->table,
            array(
                'category_id' => $category_id,
                'template_id' => $template_id,
                'priority'    => $priority,
            ),
            array( '%d', '%d', '%d' )
        );

        if ( ! $result ) {
            return false;
        }

        return $wpdb->insert_id;
    }

    /**
     * Update an assignment.
     *
     * @param int   $id   Assignment ID.
     * @param array $data Assignment data.
     * @return bool
     */
    public function update( $id, $data ) {
        global $wpdb;

        $update_data = array();
        $format      = array();

        if ( isset( $data['priority'] ) ) {
            $update_data['priority'] = absint( $data['priority'] );
            $format[]                = '%d';
        }

        if ( isset( $data['template_id'] ) ) {
            $update_data['template_id'] = absint( $data['template_id'] );
            $format[]                   = '%d';
        }

        if ( empty( $update_data ) ) {
            return false;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->update(
            $this->table,
            $update_data,
            array( 'id' => $id ),
            $format,
            array( '%d' )
        );

        return false !== $result;
    }

    /**
     * Delete an assignment.
     *
     * @param int $id Assignment ID.
     * @return bool
     */
    public function delete( $id ) {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->delete(
            $this->table,
            array( 'id' => $id ),
            array( '%d' )
        );

        return false !== $result;
    }

    /**
     * Delete all assignments for a category.
     *
     * @param int $category_id Category ID.
     * @return bool
     */
    public function delete_by_category( $category_id ) {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->delete(
            $this->table,
            array( 'category_id' => $category_id ),
            array( '%d' )
        );

        return false !== $result;
    }

    /**
     * Delete all assignments for a template.
     *
     * @param int $template_id Template ID.
     * @return bool
     */
    public function delete_by_template( $template_id ) {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->delete(
            $this->table,
            array( 'template_id' => $template_id ),
            array( '%d' )
        );

        return false !== $result;
    }

    /**
     * Template with the highest priority among the order's product categories.
     *
     * @param int|\WC_Order $order Order ID or WC_Order object.
     * @return int|null Template ID or null if no match.
     */
    public function get_template_for_order( $order ) {
        if ( is_numeric( $order ) ) {
            $order = wc_get_order( $order );
        }

        if ( ! $order ) {
            return null;
        }

        $category_ids = array();

        foreach ( $order->get_items() as $item ) {
            if ( ! $item instanceof \WC_Order_Item_Product ) {
                continue;
            }
            $product_id = $item->get_product_id();
            if ( ! $product_id ) {
                continue;
            }

            $terms = get_the_terms( $product_id, 'product_cat' );
            if ( $terms && ! is_wp_error( $terms ) ) {
                foreach ( $terms as $term ) {
                    $category_ids[] = $term->term_id;

                    // Include parent categories for hierarchical matching.
                    $ancestors = get_ancestors( $term->term_id, 'product_cat', 'taxonomy' );
                    $category_ids = array_merge( $category_ids, $ancestors );
                }
            }
        }

        if ( empty( $category_ids ) ) {
            return null;
        }

        $category_ids = array_unique( $category_ids );

        global $wpdb;

        // The table is bound with the %i identifier placeholder and each
        // category id with its own %d, so nothing is interpolated into the SQL.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table with no WP_Query equivalent, and the assignment has to be read live.
        $result = $wpdb->get_row(
            $wpdb->prepare(
                'SELECT template_id, priority FROM %i WHERE category_id IN ('
                    . implode( ',', array_fill( 0, count( $category_ids ), '%d' ) )
                    . ') ORDER BY priority DESC LIMIT 1',
                array_merge( array( $this->table ), $category_ids )
            ),
            ARRAY_A
        );

        if ( $result ) {
            return absint( $result['template_id'] );
        }

        return null;
    }

    /**
     * Save multiple assignments at once (replaces existing for given categories).
     *
     * @param array $assignments Array of assignments: [ ['category_id' => X, 'template_id' => Y, 'priority' => Z], ... ]
     * @return bool
     */
    public function save_assignments( $assignments ) {
        if ( ! is_array( $assignments ) ) {
            return false;
        }

        $category_ids = array_unique( array_column( $assignments, 'category_id' ) );

        foreach ( $category_ids as $category_id ) {
            $this->delete_by_category( $category_id );
        }

        foreach ( $assignments as $assignment ) {
            if ( ! empty( $assignment['template_id'] ) ) {
                $this->create( $assignment );
            }
        }

        return true;
    }

    /**
     * Get all assignments with category and template details.
     *
     * @return array
     */
    public function get_all_with_details() {
        $assignments = $this->get_all();
        $result      = array();

        foreach ( $assignments as $assignment ) {
            $category = get_term( $assignment['category_id'], 'product_cat' );

            $assignment['category_name'] = $category && ! is_wp_error( $category )
                ? $category->name
                : __( 'Unknown Category', 'rockythemes-invoice-builder-for-woocommerce' );

            $template_repo = new TemplateRepository();
            $template      = $template_repo->get( $assignment['template_id'] );

            $assignment['template_name'] = $template
                ? $template['name']
                : __( 'Unknown Template', 'rockythemes-invoice-builder-for-woocommerce' );

            $result[] = $assignment;
        }

        return $result;
    }

    /**
     * Count assignments.
     *
     * @return int
     */
    public function count() {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table with no WP_Query equivalent, and the count has to reflect the rows that were just written.
        return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $this->table ) );
    }
}
