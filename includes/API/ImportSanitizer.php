<?php
/**
 * Recursive sanitizer for untrusted REST import payloads.
 *
 * @package RockyThemes\WPInvoicePro\API
 */

namespace RockyThemes\WPInvoicePro\API;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Sanitizes imported template data and drops element types this build does not ship.
 *
 * Strings pass through wp_kses_post, keys are limited to [a-zA-Z0-9_-], objects are dropped.
 */
class ImportSanitizer {

    /**
     * Sanitize an untrusted value recursively.
     *
     * @param mixed $value Untrusted value.
     * @return mixed
     */
    public static function sanitize( $value ) {
        if ( is_array( $value ) ) {
            $clean = array();
            foreach ( $value as $key => $item ) {
                $clean_key           = is_string( $key ) ? preg_replace( '/[^a-zA-Z0-9_\-]/', '', $key ) : (int) $key;
                $clean[ $clean_key ] = self::sanitize( $item );
            }
            return $clean;
        }

        if ( is_string( $value ) ) {
            return wp_kses_post( $value );
        }

        if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) ) {
            return $value;
        }

        if ( null === $value ) {
            return null;
        }

        // Drop objects, resources, anything else.
        return '';
    }

    /**
     * Drop elements whose type this build does not ship.
     *
     * Recurses into columns containers.
     *
     * @param array $elements Sanitized element list.
     * @return array Elements this build can render.
     */
    public static function filter_supported_elements( $elements ) {
        if ( ! is_array( $elements ) ) {
            return array();
        }

        $supported = \RockyThemes\WPInvoicePro\Schema\SchemaLoader::get_element_types();
        $kept      = array();

        foreach ( $elements as $element ) {
            if ( ! is_array( $element ) ) {
                continue;
            }

            $type = $element['element_type'] ?? ( $element['type'] ?? '' );
            if ( ! in_array( $type, $supported, true ) ) {
                continue;
            }

            if ( 'columns' === $type && ! empty( $element['settings']['columns'] ) && is_array( $element['settings']['columns'] ) ) {
                $columns = array();
                foreach ( $element['settings']['columns'] as $column ) {
                    $columns[] = is_array( $column ) ? self::filter_supported_elements( $column ) : $column;
                }
                $element['settings']['columns'] = $columns;
            }

            $kept[] = $element;
        }

        return $kept;
    }
}
