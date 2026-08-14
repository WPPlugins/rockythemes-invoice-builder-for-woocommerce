<?php
/**
 * Element Interface.
 *
 * Defines the contract for invoice elements.
 *
 * @package RockyThemes\WPInvoicePro\Elements
 */

namespace RockyThemes\WPInvoicePro\Elements;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Interface ElementInterface
 *
 * Contract for invoice element implementations.
 */
interface ElementInterface {

    /**
     * Get element type identifier.
     *
     * @return string
     */
    public function get_type();

    /**
     * Get element display name.
     *
     * @return string
     */
    public function get_name();

    /**
     * Get element icon.
     *
     * @return string Icon identifier or SVG.
     */
    public function get_icon();

    /**
     * Get allowed sections for this element.
     *
     * @return array Array of section identifiers (header, content, footer).
     */
    public function get_allowed_sections();

    /**
     * Get default settings for this element.
     *
     * @return array Default settings.
     */
    public function get_default_settings();

    /**
     * Get settings schema for the properties panel.
     *
     * @return array Settings schema.
     */
    public function get_settings_schema();

    /**
     * Render element to HTML.
     *
     * @param array           $settings Element settings.
     * @param \WC_Order|null  $order    Optional WooCommerce order for dynamic data.
     * @return string HTML output.
     */
    public function render( $settings, $order = null );

    /**
     * Render element for editor preview (may differ from PDF output).
     *
     * @param array $settings Element settings.
     * @return string HTML output for editor.
     */
    public function render_preview( $settings );
}
