<?php
/**
 * Abstract Element class.
 *
 * Base implementation for invoice elements.
 *
 * @package RockyThemes\WPInvoicePro\Elements
 */

namespace RockyThemes\WPInvoicePro\Elements;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Abstract Class AbstractElement
 *
 * Provides base functionality for element implementations.
 */
abstract class AbstractElement implements ElementInterface {

    /**
     * Element type identifier.
     *
     * @var string
     */
    protected $type = '';

    /**
     * Element display name.
     *
     * @var string
     */
    protected $name = '';

    /**
     * Element icon.
     *
     * @var string
     */
    protected $icon = 'block-default';

    /**
     * Allowed sections.
     *
     * @var array
     */
    protected $allowed_sections = array( 'header', 'content', 'footer' );

    /**
     * Default settings.
     *
     * @var array
     */
    protected $default_settings = array();

    /**
     * Get element type identifier.
     *
     * @return string
     */
    public function get_type() {
        return $this->type;
    }

    /**
     * Get element display name.
     *
     * @return string
     */
    public function get_name() {
        return $this->name;
    }

    /**
     * Get element icon.
     *
     * @return string
     */
    public function get_icon() {
        return $this->icon;
    }

    /**
     * Get allowed sections for this element.
     *
     * @return array
     */
    public function get_allowed_sections() {
        return $this->allowed_sections;
    }

    /**
     * Get default settings for this element.
     *
     * @return array
     */
    public function get_default_settings() {
        return array_merge(
            array(
                'margin_top'    => 0,
                'margin_bottom' => 10,
                'padding'       => 0,
            ),
            $this->default_settings
        );
    }

    /**
     * Merge settings with defaults.
     *
     * @param array $settings Provided settings.
     * @return array Merged settings.
     */
    protected function merge_settings( $settings ) {
        return wp_parse_args( $settings, $this->get_default_settings() );
    }

    /**
     * Get CSS styles from settings.
     *
     * @param array $settings Element settings.
     * @return string CSS style string.
     */
    protected function get_styles( $settings ) {
        $styles = array();

        if ( ! empty( $settings['margin_top'] ) ) {
            $styles[] = 'margin-top: ' . absint( $settings['margin_top'] ) . 'px';
        }
        if ( ! empty( $settings['margin_bottom'] ) ) {
            $styles[] = 'margin-bottom: ' . absint( $settings['margin_bottom'] ) . 'px';
        }
        if ( ! empty( $settings['padding'] ) ) {
            $styles[] = 'padding: ' . absint( $settings['padding'] ) . 'px';
        }
        if ( ! empty( $settings['text_align'] ) ) {
            $styles[] = 'text-align: ' . sanitize_key( $settings['text_align'] );
        }
        if ( ! empty( $settings['font_size'] ) ) {
            $styles[] = 'font-size: ' . absint( $settings['font_size'] ) . 'px';
        }
        if ( ! empty( $settings['font_weight'] ) ) {
            $styles[] = 'font-weight: ' . sanitize_key( $settings['font_weight'] );
        }
        if ( ! empty( $settings['color'] ) ) {
            $styles[] = 'color: ' . sanitize_hex_color( $settings['color'] );
        }
        if ( ! empty( $settings['background_color'] ) ) {
            $styles[] = 'background-color: ' . sanitize_hex_color( $settings['background_color'] );
        }

        return implode( '; ', $styles );
    }

    /**
     * Get common settings schema.
     *
     * @return array
     */
    protected function get_common_settings_schema() {
        return array(
            'margin_top' => array(
                'type'    => 'number',
                'label'   => __( 'Margin Top', 'rockythemes-invoice-builder-for-woocommerce' ),
                'default' => 0,
                'min'     => 0,
                'max'     => 100,
            ),
            'margin_bottom' => array(
                'type'    => 'number',
                'label'   => __( 'Margin Bottom', 'rockythemes-invoice-builder-for-woocommerce' ),
                'default' => 10,
                'min'     => 0,
                'max'     => 100,
            ),
            'padding' => array(
                'type'    => 'number',
                'label'   => __( 'Padding', 'rockythemes-invoice-builder-for-woocommerce' ),
                'default' => 0,
                'min'     => 0,
                'max'     => 50,
            ),
        );
    }

    /**
     * Render element for editor preview.
     *
     * Default implementation just calls render() with null order.
     *
     * @param array $settings Element settings.
     * @return string HTML output.
     */
    public function render_preview( $settings ) {
        return $this->render( $settings, null );
    }

    /**
     * Get sample data for preview.
     *
     * @return array Sample order-like data.
     */
    protected function get_sample_data() {
        return array(
            'order_number'    => '1234',
            'invoice_number'  => 'INV-2024-001234',
            'order_date'      => current_time( 'mysql' ),
            'customer_name'   => 'John Doe',
            'customer_email'  => 'john@example.com',
            'billing_address' => "123 Main Street\nNew York, NY 10001\nUnited States",
            'company_name'    => get_bloginfo( 'name' ),
            'company_address' => "456 Business Ave\nLos Angeles, CA 90001",
            'subtotal'        => 100.00,
            'tax'             => 10.00,
            'shipping'        => 5.00,
            'discount'        => 0.00,
            'total'           => 115.00,
            'currency'        => get_woocommerce_currency_symbol(),
            'items'           => array(
                array(
                    'name'     => 'Sample Product 1',
                    'sku'      => 'SKU-001',
                    'quantity' => 2,
                    'price'    => 25.00,
                    'total'    => 50.00,
                ),
                array(
                    'name'     => 'Sample Product 2',
                    'sku'      => 'SKU-002',
                    'quantity' => 1,
                    'price'    => 50.00,
                    'total'    => 50.00,
                ),
            ),
        );
    }
}
