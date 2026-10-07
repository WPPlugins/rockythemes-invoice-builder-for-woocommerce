<?php
/**
 * Divider Renderer.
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
 * Renders a horizontal line separator.
 */
class DividerRenderer extends BaseRenderer {

	/**
	 * Render the divider element.
	 *
	 * @return string HTML output.
	 */
	public function render() {
		$divider_style = $this->get_setting( 'dividerStyle', $this->get_setting( 'style', 'solid' ) );
		$color         = $this->get_setting( 'color', '#dddddd' );
		$thickness     = $this->get_setting( 'thickness', 1 );
		$width         = $this->get_setting( 'width', '100%' );
		$alignment     = $this->get_setting( 'alignment', 'center' );

		// Width may be "100%", "200px" or a bare number, which means pixels.
		if ( is_numeric( $width ) ) {
			$width = $width . 'px';
		}

		$margin_left  = 'auto';
		$margin_right = 'auto';
		if ( $alignment === 'left' ) {
			$margin_left  = '0';
			$margin_right = 'auto';
		} elseif ( $alignment === 'right' ) {
			$margin_left  = 'auto';
			$margin_right = '0';
		}

		$margin        = $this->settings['margin'] ?? array();
		$margin_top    = $margin['top'] ?? 10;
		$margin_bottom = $margin['bottom'] ?? 10;

		$style = sprintf(
			'border: none; border-top: %spx %s %s; width: %s; margin-left: %s; margin-right: %s; margin-top: %spx; margin-bottom: %spx;',
			$thickness,
			$divider_style,
			$color,
			$width,
			$margin_left,
			$margin_right,
			$margin_top,
			$margin_bottom
		);

		return sprintf( '<hr style="%s">', esc_attr( $style ) );
	}
}
