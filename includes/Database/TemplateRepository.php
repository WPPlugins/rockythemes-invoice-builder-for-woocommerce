<?php
/**
 * Template repository.
 *
 * @package RockyThemes\WPInvoicePro\Database
 */

namespace RockyThemes\WPInvoicePro\Database;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * CRUD for templates and their elements.
 */
class TemplateRepository {

    /**
     * Templates table name.
     *
     * @var string
     */
    private $templates_table;

    /**
     * Elements table name.
     *
     * @var string
     */
    private $elements_table;

    /**
     * Constructor.
     */
    public function __construct() {
        global $wpdb;
        $this->templates_table = $wpdb->prefix . 'wpinvoice_templates';
        $this->elements_table  = $wpdb->prefix . 'wpinvoice_template_elements';
    }

    /**
     * Get all templates.
     *
     * @param array $args Query arguments.
     * @return array
     */
    public function get_all( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'type'    => '',
            'status'  => 'active',
            'orderby' => 'created_at',
            'order'   => 'DESC',
            'limit'   => 100,
            'offset'  => 0,
        );

        $args = wp_parse_args( $args, $defaults );

        $where = '1=1';
        $params = array();

        if ( ! empty( $args['type'] ) ) {
            $where .= ' AND type = %s';
            $params[] = $args['type'];
        }

        if ( ! empty( $args['status'] ) ) {
            $where .= ' AND status = %s';
            $params[] = $args['status'];
        }

        $orderby = sanitize_sql_orderby( $args['orderby'] . ' ' . $args['order'] );
        if ( ! $orderby ) {
            $orderby = 'created_at DESC';
        }

        /*
         * The table is bound first, through %i. $where is literal fragments only
         * and $orderby went through sanitize_sql_orderby().
         */
        $sql = "SELECT * FROM %i WHERE {$where} ORDER BY {$orderby} LIMIT %d OFFSET %d";
        array_unshift( $params, $this->templates_table );
        $params[] = $args['limit'];
        $params[] = $args['offset'];

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table with no WP_Query equivalent; the query is assembled from literal WHERE fragments plus a sanitize_sql_orderby() ORDER BY, the table is bound with %i and every value with prepare().
        return $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );
    }

    /**
     * Get a single template by ID.
     *
     * @param int $id Template ID.
     * @return array|null
     */
    public function get( $id ) {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table with no WP_Query equivalent, and the editor needs the row exactly as it was last saved.
        $template = $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM %i WHERE id = %d',
                $this->templates_table,
                $id
            ),
            ARRAY_A
        );

        if ( ! $template ) {
            return null;
        }

        $template['elements'] = $this->get_elements( $id );

        if ( ! empty( $template['settings'] ) ) {
            $template['settings'] = json_decode( $template['settings'], true );
        } else {
            $template['settings'] = array();
        }

        return $template;
    }

    /**
     * Create a new template.
     *
     * @param array $data Template data.
     * @return int|false Template ID or false on failure.
     */
    public function create( $data ) {
        global $wpdb;

        $defaults = array(
            'name'        => '',
            'type'        => 'invoice',
            'orientation' => 'portrait',
            'is_default'  => 0,
            'settings'    => array(),
        );

        $data = wp_parse_args( $data, $defaults );

        if ( is_array( $data['settings'] ) ) {
            $data['settings'] = wp_json_encode( $data['settings'] );
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $result = $wpdb->insert(
            $this->templates_table,
            array(
                'name'        => sanitize_text_field( $data['name'] ),
                'type'        => sanitize_key( $data['type'] ),
                'orientation' => sanitize_key( $data['orientation'] ),
                'is_default'  => absint( $data['is_default'] ),
                'settings'    => $data['settings'],
            ),
            array( '%s', '%s', '%s', '%d', '%s' )
        );

        if ( ! $result ) {
            return false;
        }

        return $wpdb->insert_id;
    }

    /**
     * Update a template.
     *
     * @param int   $id   Template ID.
     * @param array $data Template data.
     * @return bool
     */
    public function update( $id, $data ) {
        global $wpdb;

        $update_data = array();
        $format      = array();

        if ( isset( $data['name'] ) ) {
            $update_data['name'] = sanitize_text_field( $data['name'] );
            $format[] = '%s';
        }

        if ( isset( $data['type'] ) ) {
            $update_data['type'] = sanitize_key( $data['type'] );
            $format[] = '%s';
        }

        if ( isset( $data['orientation'] ) ) {
            $update_data['orientation'] = sanitize_key( $data['orientation'] );
            $format[] = '%s';
        }

        if ( isset( $data['is_default'] ) ) {
            $update_data['is_default'] = absint( $data['is_default'] );
            $format[] = '%d';
        }

        if ( isset( $data['settings'] ) ) {
            $update_data['settings'] = is_array( $data['settings'] )
                ? wp_json_encode( $data['settings'] )
                : $data['settings'];
            $format[] = '%s';
        }

        if ( empty( $update_data ) ) {
            return false;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->update(
            $this->templates_table,
            $update_data,
            array( 'id' => $id ),
            $format,
            array( '%d' )
        );

        return false !== $result;
    }

    /**
     * Move a template to trash.
     *
     * @param int $id Template ID.
     * @return bool
     */
    public function trash( $id ) {
        global $wpdb;

        // The default template cannot be trashed.
        $template = $this->get( $id );
        if ( $template && $template['is_default'] ) {
            return false;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->update(
            $this->templates_table,
            array( 'status' => 'trash' ),
            array( 'id' => $id ),
            array( '%s' ),
            array( '%d' )
        );

        return false !== $result;
    }

    /**
     * Restore a template from trash.
     *
     * @param int $id Template ID.
     * @return bool
     */
    public function restore( $id ) {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->update(
            $this->templates_table,
            array( 'status' => 'active' ),
            array( 'id' => $id ),
            array( '%s' ),
            array( '%d' )
        );

        return false !== $result;
    }

    /**
     * Permanently delete a template.
     *
     * @param int $id Template ID.
     * @return bool
     */
    public function delete( $id ) {
        global $wpdb;

        // The default template cannot be deleted.
        $template = $this->get( $id );
        if ( $template && $template['is_default'] ) {
            return false;
        }

        // Delete elements first (cascade).
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->delete(
            $this->elements_table,
            array( 'template_id' => $id ),
            array( '%d' )
        );

        $category_table = $wpdb->prefix . 'wpinvoice_category_assignments';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->delete(
            $category_table,
            array( 'template_id' => $id ),
            array( '%d' )
        );

        // Delete template.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->delete(
            $this->templates_table,
            array( 'id' => $id ),
            array( '%d' )
        );

        return false !== $result;
    }

    /**
     * Permanently delete all trashed templates.
     *
     * @return int Number of deleted templates.
     */
    public function empty_trash() {
        global $wpdb;

        $trashed = $this->get_all( array( 'status' => 'trash' ) );
        $deleted = 0;

        foreach ( $trashed as $template ) {
            if ( $this->delete( $template['id'] ) ) {
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * Duplicate a template.
     *
     * @param int $id Template ID.
     * @return int|false New template ID or false on failure.
     */
    public function duplicate( $id ) {
        $template = $this->get( $id );
        if ( ! $template ) {
            return false;
        }

        $new_id = $this->create( array(
            'name'        => $template['name'] . ' (Copy)',
            'type'        => $template['type'],
            'orientation' => $template['orientation'],
            'is_default'  => 0,
            'settings'    => $template['settings'],
        ) );

        if ( ! $new_id ) {
            return false;
        }

        if ( ! empty( $template['elements'] ) ) {
            foreach ( $template['elements'] as $element ) {
                $this->add_element( $new_id, $element );
            }
        }

        return $new_id;
    }

    /**
     * Whether a type has a default template with at least one element, i.e. one that prints something.
     *
     * @param string $type Template type.
     * @return bool
     */
    public function has_designed_default( $type ) {
        $template = $this->get_default( $type );

        return $template && ! empty( $template['elements'] );
    }

    /**
     * Get default template by type.
     *
     * @param string $type Template type (invoice, receipt).
     * @return array|null
     */
    public function get_default( $type = 'invoice' ) {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table with no WP_Query equivalent, and the default flag has to be read live.
        $template = $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM %i WHERE type = %s AND is_default = 1 LIMIT 1',
                $this->templates_table,
                $type
            ),
            ARRAY_A
        );

        if ( ! $template ) {
            return null;
        }

        $template['elements'] = $this->get_elements( $template['id'] );

        if ( ! empty( $template['settings'] ) ) {
            $template['settings'] = json_decode( $template['settings'], true );
        }

        return $template;
    }

    /**
     * Set a template as default.
     *
     * @param int $id Template ID.
     * @return bool
     */
    public function set_default( $id ) {
        global $wpdb;

        $template = $this->get( $id );
        if ( ! $template ) {
            return false;
        }

        // Unset current default for this type.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->update(
            $this->templates_table,
            array( 'is_default' => 0 ),
            array( 'type' => $template['type'], 'is_default' => 1 ),
            array( '%d' ),
            array( '%s', '%d' )
        );

        return $this->update( $id, array( 'is_default' => 1 ) );
    }

    /**
     * Get elements for a template.
     *
     * @param int $template_id Template ID.
     * @return array
     */
    public function get_elements( $template_id ) {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table with no WP_Query equivalent, and the editor needs the rows exactly as they were last saved.
        $elements = $wpdb->get_results(
            $wpdb->prepare(
                'SELECT * FROM %i WHERE template_id = %d ORDER BY section, position ASC',
                $this->elements_table,
                $template_id
            ),
            ARRAY_A
        );

        foreach ( $elements as &$element ) {
            if ( ! empty( $element['settings'] ) ) {
                $element['settings'] = json_decode( $element['settings'], true );
            } else {
                $element['settings'] = array();
            }
        }
        unset( $element );

        if ( class_exists( '\RockyThemes\WPInvoicePro\Templates\BundledTemplateService' ) ) {
            $elements = \RockyThemes\WPInvoicePro\Templates\BundledTemplateService::drop_demo_logos( (array) $elements );
        }

        return $elements;
    }

    /**
     * Add an element to a template.
     *
     * @param int   $template_id Template ID.
     * @param array $data        Element data.
     * @return int|false Element ID or false on failure.
     */
    public function add_element( $template_id, $data ) {
        global $wpdb;

        $settings = isset( $data['settings'] ) ? $data['settings'] : array();
        if ( is_array( $settings ) ) {
            $settings = wp_json_encode( $settings );
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $result = $wpdb->insert(
            $this->elements_table,
            array(
                'template_id'  => absint( $template_id ),
                'section'      => sanitize_key( $data['section'] ?? 'content' ),
                'element_type' => sanitize_key( $data['element_type'] ?? '' ),
                'position'     => absint( $data['position'] ?? 0 ),
                'settings'     => $settings,
            ),
            array( '%d', '%s', '%s', '%d', '%s' )
        );

        return $result ? $wpdb->insert_id : false;
    }

    /**
     * Update an element.
     *
     * @param int   $element_id Element ID.
     * @param array $data       Element data.
     * @return bool
     */
    public function update_element( $element_id, $data ) {
        global $wpdb;

        $update_data = array();
        $format      = array();

        if ( isset( $data['section'] ) ) {
            $update_data['section'] = sanitize_key( $data['section'] );
            $format[] = '%s';
        }

        if ( isset( $data['element_type'] ) ) {
            $update_data['element_type'] = sanitize_key( $data['element_type'] );
            $format[] = '%s';
        }

        if ( isset( $data['position'] ) ) {
            $update_data['position'] = absint( $data['position'] );
            $format[] = '%d';
        }

        if ( isset( $data['settings'] ) ) {
            $update_data['settings'] = is_array( $data['settings'] )
                ? wp_json_encode( $data['settings'] )
                : $data['settings'];
            $format[] = '%s';
        }

        if ( empty( $update_data ) ) {
            return false;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->update(
            $this->elements_table,
            $update_data,
            array( 'id' => $element_id ),
            $format,
            array( '%d' )
        );

        return false !== $result;
    }

    /**
     * Delete an element.
     *
     * @param int $element_id Element ID.
     * @return bool
     */
    public function delete_element( $element_id ) {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->delete(
            $this->elements_table,
            array( 'id' => $element_id ),
            array( '%d' )
        );

        return false !== $result;
    }

    /**
     * Save all elements for a template (replaces existing).
     *
     * @param int   $template_id Template ID.
     * @param array $elements    Array of elements.
     * @return bool
     */
    public function save_elements( $template_id, $elements ) {
        global $wpdb;

        // Delete existing elements.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->delete(
            $this->elements_table,
            array( 'template_id' => $template_id ),
            array( '%d' )
        );

        foreach ( $elements as $position => $element ) {
            $element['position'] = $position;
            $this->add_element( $template_id, $element );
        }

        return true;
    }

    /**
     * Count templates.
     *
     * @param string $type   Optional. Filter by type.
     * @param string $status Optional. Filter by status (default: active).
     * @return int
     */
    public function count( $type = '', $status = 'active' ) {
        global $wpdb;

        // Each filter combination is spelled out so prepare() only ever receives a literal query.
        if ( $type && $status ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table with no WP_Query equivalent, and the count has to reflect the row that was just written.
            return (int) $wpdb->get_var(
                $wpdb->prepare(
                    'SELECT COUNT(*) FROM %i WHERE type = %s AND status = %s',
                    $this->templates_table,
                    $type,
                    $status
                )
            );
        }

        if ( $type ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table with no WP_Query equivalent, and the count has to reflect the row that was just written.
            return (int) $wpdb->get_var(
                $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE type = %s', $this->templates_table, $type )
            );
        }

        if ( $status ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table with no WP_Query equivalent, and the count has to reflect the row that was just written.
            return (int) $wpdb->get_var(
                $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE status = %s', $this->templates_table, $status )
            );
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table with no WP_Query equivalent, and the count has to reflect the row that was just written.
        return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $this->templates_table ) );
    }
}
