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
 * Class ImportSanitizer
 *
 * Walks any JSON-decoded structure and returns a sanitized copy that is
 * safe to pass through to dompdf / to store in custom tables:
 *
 *   - strings are cleaned with wp_kses_post (strips script / iframe /
 *     on* handlers but preserves <p>, <br>, <strong> and the other
 *     formatting tags that legitimate template content uses);
 *   - scalars are kept as-is;
 *   - arrays recurse, and string keys are restricted to [a-zA-Z0-9_-]
 *     (case preserved — template settings use camelCase keys);
 *   - objects / resources / anything else is dropped.
 *
 * It also drops element types this build does not ship. Without that, an
 * element belonging to another edition would survive the import and render
 * through RendererFactory's TextRenderer fallback — a degraded text block
 * rather than a clean omission.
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
     * Recurses into columns containers, whose children live under
     * settings['columns'] as an array of columns, each an array of elements.
     *
     * @param array $elements Sanitized element list.
     * @return array Elements this build can actually render.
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
