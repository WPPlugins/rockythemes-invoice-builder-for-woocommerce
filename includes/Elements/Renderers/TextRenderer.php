<?php
/**
 * Text Renderer.
 *
 * Renders text elements: text_logo, invoice_heading, custom_text, thank_you, terms.
 *
 * @package RockyThemes\WPInvoicePro
 */

namespace RockyThemes\WPInvoicePro\Elements\Renderers;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use RockyThemes\WPInvoicePro\Elements\BaseRenderer;

/**
 * Class TextRenderer
 */
class TextRenderer extends BaseRenderer {

	/**
	 * Render the text element.
	 *
	 * @return string HTML output.
	 */
	public function render() {
		$text = $this->get_setting( 'text', '' );

		// Replace variables.
		$text = $this->replace_variables( $text );

		// Build style.
		$style = $this->get_typography_style();
		$style .= ' text-align: ' . $this->get_alignment() . ';';
		$style .= ' ' . $this->get_margin_style();

		// Background color.
		$bg_color = $this->settings['backgroundColor'] ?? '';
		if ( ! empty( $bg_color ) ) {
			$style .= ' background-color: ' . $bg_color . ';';
		}

		// Padding.
		$padding = $this->settings['padding'] ?? array();
		if ( ! empty( $padding ) ) {
			$pt = $padding['top'] ?? 0;
			$pr = $padding['right'] ?? 0;
			$pb = $padding['bottom'] ?? 0;
			$pl = $padding['left'] ?? 0;
			if ( $pt || $pr || $pb || $pl ) {
				$style .= sprintf( ' padding: %dpx %dpx %dpx %dpx;', $pt, $pr, $pb, $pl );
			}
		}

		// Width and block alignment when not full width.
		$width = $this->settings['width'] ?? '100%';
		if ( ! empty( $width ) && $width !== '100%' ) {
			$style .= ' width: ' . $width . ';';
			$alignment = $this->settings['alignment'] ?? 'left';
			if ( $alignment === 'center' ) {
				$style .= ' margin-left: auto; margin-right: auto;';
			} elseif ( $alignment === 'right' ) {
				$style .= ' margin-left: auto;';
			}
		}

		// Replace newlines with spaces for inline display.
		// For multi-line display, use CompanyDetails element instead.
		$text = preg_replace( '/\r?\n/', ' ', $text );

		return sprintf(
			'<div style="%s">%s</div>',
			esc_attr( $style ),
			esc_html( $text )
		);
	}
}
