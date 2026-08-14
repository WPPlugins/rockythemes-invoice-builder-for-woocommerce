<?php
/**
 * Schema Loader for PHP.
 *
 * Loads and provides access to the unified element schema.
 *
 * @package RockyThemes\WPInvoicePro
 */

namespace RockyThemes\WPInvoicePro\Schema;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SchemaLoader
 *
 * Loads and caches the element schema for server-side rendering.
 */
class SchemaLoader {

	/**
	 * Cached schema data.
	 *
	 * @var array|null
	 */
	private static $schema = null;

	/**
	 * Get the full schema object.
	 *
	 * @return array The element schema.
	 */
	public static function get_schema() {
		if ( self::$schema === null ) {
			self::load_schema();
		}
		return self::$schema;
	}

	/**
	 * Load schema from JSON file.
	 *
	 * @return void
	 */
	private static function load_schema() {
		$schema_path = WPINVOICE_IBWC_PATH . 'shared/element-schema.json';

		if ( ! file_exists( $schema_path ) ) {
			self::$schema = self::get_fallback_schema();
			return;
		}

		$json = file_get_contents( $schema_path );
		$data = json_decode( $json, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			self::$schema = self::get_fallback_schema();
			return;
		}

		self::$schema = $data;
	}

	/**
	 * Get fallback schema if file is missing.
	 *
	 * @return array Minimal schema structure.
	 */
	private static function get_fallback_schema() {
		return array(
			'version'    => '1.0',
			'elements'   => array(),
			'renderers'  => array(),
			'categories' => array(),
			'defaults'   => array(
				'fontFamily'  => 'Arial, sans-serif',
				'fontSize'    => 12,
				'fontWeight'  => 'normal',
				'fontStyle'   => 'normal',
				'color'       => '#333333',
				'lineHeight'  => '1.4',
			),
		);
	}

	/**
	 * Get all element definitions.
	 *
	 * @return array Map of element type to definition.
	 */
	public static function get_elements() {
		$schema = self::get_schema();
		return $schema['elements'] ?? array();
	}

	/**
	 * Get element definition by type.
	 *
	 * @param string $type Element type.
	 * @return array|null Element definition or null.
	 */
	public static function get_element( $type ) {
		$elements = self::get_elements();
		return $elements[ $type ] ?? null;
	}

	/**
	 * Get element label by type.
	 *
	 * @param string $type Element type.
	 * @return string Element label or type as fallback.
	 */
	public static function get_element_label( $type ) {
		$definition = self::get_element( $type );
		return $definition['label'] ?? $type;
	}

	/**
	 * Get renderer type for element.
	 *
	 * @param string $type Element type.
	 * @return string Renderer name.
	 */
	public static function get_element_renderer( $type ) {
		$definition = self::get_element( $type );
		return $definition['renderer'] ?? 'Text';
	}

	/**
	 * Get renderer definition by name.
	 *
	 * @param string $name Renderer name.
	 * @return array|null Renderer definition or null.
	 */
	public static function get_renderer( $name ) {
		$schema = self::get_schema();
		return $schema['renderers'][ $name ] ?? null;
	}

	/**
	 * Check if element supports variables.
	 *
	 * @param string $type Element type.
	 * @return bool Whether variables are supported.
	 */
	public static function element_supports_variables( $type ) {
		$definition = self::get_element( $type );
		return isset( $definition['supportsVariables'] ) && $definition['supportsVariables'] === true;
	}

	/**
	 * Check if element is a container.
	 *
	 * @param string $type Element type.
	 * @return bool Whether element is a container.
	 */
	public static function element_is_container( $type ) {
		$definition = self::get_element( $type );
		return isset( $definition['isContainer'] ) && $definition['isContainer'] === true;
	}

	/**
	 * Check if element is a heading.
	 *
	 * @param string $type Element type.
	 * @return bool Whether element is a heading.
	 */
	public static function element_is_heading( $type ) {
		$definition = self::get_element( $type );
		return isset( $definition['isHeading'] ) && $definition['isHeading'] === true;
	}

	/**
	 * Check whether an element type is allowed to appear in a document type.
	 *
	 * Each element may declare a positive `documentTypes` show-map in the schema,
	 * e.g. { "invoice": true, "receipt": false }. The element is allowed for a
	 * given document type unless that key is explicitly set to false. An absent
	 * `documentTypes` map, an absent key, or a true value all mean "allowed"
	 * (default-allow), so unrestricted elements need no schema entry.
	 *
	 * @param string $element_type Element type (e.g. 'payment_status').
	 * @param string $doc_type     Document type (invoice|receipt).
	 * @return bool True when the element may render in this document type.
	 */
	public static function is_element_allowed_in_type( $element_type, $doc_type ) {
		if ( empty( $doc_type ) ) {
			return true;
		}

		$definition = self::get_element( $element_type );
		if ( ! $definition || empty( $definition['documentTypes'] ) || ! is_array( $definition['documentTypes'] ) ) {
			return true;
		}

		$map = $definition['documentTypes'];

		// Only an explicit false hides the element; absent key ⇒ allowed.
		return ! ( array_key_exists( $doc_type, $map ) && $map[ $doc_type ] === false );
	}

	/**
	 * Get allowed sections for element type.
	 *
	 * @param string $type Element type.
	 * @return array Allowed section names.
	 */
	public static function get_allowed_sections( $type ) {
		$definition = self::get_element( $type );
		return $definition['allowedSections'] ?? array( 'header', 'content', 'footer' );
	}

	/**
	 * Get data source for element.
	 *
	 * @param string $type Element type.
	 * @return string|null Data source path or null.
	 */
	public static function get_data_source( $type ) {
		$definition = self::get_element( $type );
		return $definition['dataSource'] ?? null;
	}

	/**
	 * Get value formatting configuration.
	 *
	 * @param string $type Element type.
	 * @return array|null Value formatting config or null.
	 */
	public static function get_value_formatting( $type ) {
		$definition = self::get_element( $type );
		return $definition['valueFormatting'] ?? null;
	}

	/**
	 * Get default settings for element type.
	 *
	 * @param string $type Element type.
	 * @return array Default settings.
	 */
	public static function get_default_settings( $type ) {
		$definition = self::get_element( $type );
		if ( empty( $definition['properties'] ) ) {
			return array();
		}

		$defaults = array();
		foreach ( $definition['properties'] as $key => $prop ) {
			if ( isset( $prop['default'] ) ) {
				// Handle special date defaults
				if ( $prop['default'] === 'today' ) {
					$defaults[ $key ] = gmdate( 'Y-m-d' );
				} elseif ( $prop['default'] === 'today+30' ) {
					$defaults[ $key ] = gmdate( 'Y-m-d', strtotime( '+30 days' ) );
				} else {
					$defaults[ $key ] = $prop['default'];
				}
			} elseif ( isset( $prop['inherits'] ) ) {
				// Leave empty to trigger inheritance
				$defaults[ $key ] = '';
			}
		}

		return $defaults;
	}

	/**
	 * Get property definition for element.
	 *
	 * @param string $element_type Element type.
	 * @param string $prop_name    Property name.
	 * @return array|null Property definition or null.
	 */
	public static function get_property_definition( $element_type, $prop_name ) {
		$definition = self::get_element( $element_type );
		return $definition['properties'][ $prop_name ] ?? null;
	}

	/**
	 * Get schema defaults.
	 *
	 * @return array Default values for typography, etc.
	 */
	public static function get_schema_defaults() {
		$schema = self::get_schema();
		return $schema['defaults'] ?? array();
	}

	/**
	 * Apply inheritance to element settings.
	 *
	 * @param array  $settings          Element settings.
	 * @param string $element_type      Element type.
	 * @param array  $document_settings Document-level settings.
	 * @return array Settings with inheritance applied.
	 */
	public static function apply_inheritance( $settings, $element_type, $document_settings ) {
		$definition = self::get_element( $element_type );
		if ( empty( $definition['properties'] ) ) {
			return $settings;
		}

		$defaults = self::get_schema_defaults();
		$result   = $settings;

		foreach ( $definition['properties'] as $key => $prop ) {
			// Skip if already has a value
			if ( isset( $result[ $key ] ) && $result[ $key ] !== '' && $result[ $key ] !== null ) {
				continue;
			}

			// Try to inherit from document settings
			if ( ! empty( $prop['inherits'] ) && ! empty( $document_settings[ $prop['inherits'] ] ) ) {
				$result[ $key ] = $document_settings[ $prop['inherits'] ];
			} elseif ( ! empty( $prop['fallbackInherits'] ) && ! empty( $document_settings[ $prop['fallbackInherits'] ] ) ) {
				// Try fallback inheritance
				$result[ $key ] = $document_settings[ $prop['fallbackInherits'] ];
			} elseif ( isset( $prop['defaultFallback'] ) ) {
				// Use default fallback value
				$result[ $key ] = $prop['defaultFallback'];
			} elseif ( ! empty( $prop['inherits'] ) ) {
				// Use schema defaults
				$schema_key = strtolower( str_replace( 'default', '', $prop['inherits'] ) );
				if ( isset( $defaults[ $schema_key ] ) ) {
					$result[ $key ] = $defaults[ $schema_key ];
				}
			}
		}

		return $result;
	}

	/**
	 * Get list of all element types.
	 *
	 * @return array Element type names.
	 */
	public static function get_element_types() {
		return array_keys( self::get_elements() );
	}

	/**
	 * Get elements grouped by category.
	 *
	 * @return array Map of category to elements.
	 */
	public static function get_categorized_elements() {
		$schema     = self::get_schema();
		$categories = $schema['categories'] ?? array();
		$elements   = self::get_elements();

		// Initialize categories
		$categorized = array();
		foreach ( $categories as $name => $cat ) {
			$categorized[ $name ] = array(
				'label'    => $cat['label'],
				'order'    => $cat['order'],
				'elements' => array(),
			);
		}

		// Add elements to categories
		foreach ( $elements as $type => $definition ) {
			$category = $definition['category'] ?? 'common';
			if ( isset( $categorized[ $category ] ) ) {
				$categorized[ $category ]['elements'][] = array(
					'type'  => $type,
					'label' => $definition['label'],
					'icon'  => $definition['icon'],
				);
			}
		}

		return $categorized;
	}

	/**
	 * Clear cached schema (for testing or after updates).
	 *
	 * @return void
	 */
	public static function clear_cache() {
		self::$schema = null;
	}
}
