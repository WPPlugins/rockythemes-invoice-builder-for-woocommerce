<?php
/**
 * Element renderer factory.
 *
 * @package RockyThemes\WPInvoicePro
 */

namespace RockyThemes\WPInvoicePro\Elements;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use RockyThemes\WPInvoicePro\Schema\SchemaLoader;
use RockyThemes\WPInvoicePro\Elements\Renderers\TextRenderer;
use RockyThemes\WPInvoicePro\Elements\Renderers\LabelValueRenderer;
use RockyThemes\WPInvoicePro\Elements\Renderers\TotalRenderer;
use RockyThemes\WPInvoicePro\Elements\Renderers\CompanyDetailsRenderer;
use RockyThemes\WPInvoicePro\Elements\Renderers\CustomerDetailsRenderer;
use RockyThemes\WPInvoicePro\Elements\Renderers\ProductsTableRenderer;
use RockyThemes\WPInvoicePro\Elements\Renderers\ImageRenderer;
use RockyThemes\WPInvoicePro\Elements\Renderers\DividerRenderer;
use RockyThemes\WPInvoicePro\Elements\Renderers\ColumnsRenderer;

/**
 * Creates renderer instances by element type.
 */
class RendererFactory {

	/**
	 * Mapping of renderer names to classes.
	 *
	 * @var array
	 */
	private static $renderer_map = array(
		'Text'           => TextRenderer::class,
		'LabelValue'     => LabelValueRenderer::class,
		'Total'          => TotalRenderer::class,
		'CompanyDetails' => CompanyDetailsRenderer::class,
		'CustomerDetails' => CustomerDetailsRenderer::class,
		'ProductsTable'  => ProductsTableRenderer::class,
		'Image'          => ImageRenderer::class,
		'Divider'        => DividerRenderer::class,
		'Columns'        => ColumnsRenderer::class,
	);

	/**
	 * Document settings for inheritance.
	 *
	 * @var array
	 */
	private $document_settings = array();

	/**
	 * WooCommerce order.
	 *
	 * @var \WC_Order|null
	 */
	private $order = null;

	/**
	 * Plugin settings.
	 *
	 * @var array
	 */
	private $plugin_settings = array();

	/**
	 * Render mode: 'pdf' or 'preview'.
	 *
	 * @var string
	 */
	private $mode = 'pdf';

	/**
	 * Constructor.
	 *
	 * @param array     $document_settings Document settings.
	 * @param \WC_Order $order             WooCommerce order.
	 * @param array     $plugin_settings   Plugin settings.
	 * @param string    $mode              Render mode: 'pdf' or 'preview'.
	 */
	public function __construct( $document_settings, $order, $plugin_settings, $mode = 'pdf' ) {
		$this->document_settings = $document_settings;
		$this->order             = $order;
		$this->plugin_settings   = $plugin_settings;
		$this->mode              = $mode;
	}

	/**
	 * Set the width in px that elements of the section being rendered can fill.
	 *
	 * @param float $px Content width in px.
	 * @return void
	 */
	public function set_content_width( $px ) {
		$this->document_settings['_contentWidthPx'] = (float) $px;
	}

	/**
	 * Render an element.
	 *
	 * @param array $element Element data with 'element_type' and 'settings'.
	 * @return string HTML output.
	 */
	public function render( $element ) {
		if ( empty( $element['element_type'] ) ) {
			return '';
		}

		$element_type = $element['element_type'];
		$settings     = $element['settings'] ?? array();

		$renderer_name = SchemaLoader::get_element_renderer( $element_type );

		if ( ! isset( self::$renderer_map[ $renderer_name ] ) ) {
			$renderer_name = 'Text';
		}

		$renderer_class = self::$renderer_map[ $renderer_name ];

		$renderer = new $renderer_class(
			$element_type,
			$settings,
			$this->document_settings,
			$this->order,
			$this->plugin_settings,
			$this->mode
		);

		return $renderer->render();
	}

	/**
	 * Render multiple elements.
	 *
	 * @param array $elements Array of elements.
	 * @return string Combined HTML output.
	 */
	public function render_elements( $elements ) {
		$output = '';
		foreach ( $elements as $element ) {
			$output .= $this->render( $element );
		}
		return $output;
	}

	/**
	 * Create a renderer instance without rendering.
	 *
	 * @param string $element_type Element type.
	 * @param array  $settings     Element settings.
	 * @return BaseRenderer|null Renderer instance or null.
	 */
	public function create_renderer( $element_type, $settings ) {
		$renderer_name = SchemaLoader::get_element_renderer( $element_type );

		if ( ! isset( self::$renderer_map[ $renderer_name ] ) ) {
			return null;
		}

		$renderer_class = self::$renderer_map[ $renderer_name ];

		return new $renderer_class(
			$element_type,
			$settings,
			$this->document_settings,
			$this->order,
			$this->plugin_settings,
			$this->mode
		);
	}

	/**
	 * Check if renderer exists for element type.
	 *
	 * @param string $element_type Element type.
	 * @return bool True if renderer exists.
	 */
	public function has_renderer( $element_type ) {
		$renderer_name = SchemaLoader::get_element_renderer( $element_type );
		return isset( self::$renderer_map[ $renderer_name ] );
	}

	/**
	 * Get all available renderer names.
	 *
	 * @return array Renderer names.
	 */
	public static function get_renderer_names() {
		return array_keys( self::$renderer_map );
	}
}
