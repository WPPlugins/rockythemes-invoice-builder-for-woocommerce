<?php
/**
 * Image Renderer.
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
 * Renders image and logo elements.
 */
class ImageRenderer extends BaseRenderer {

	/**
	 * Render the image element.
	 *
	 * @return string HTML output.
	 */
	public function render() {
		$image_url = $this->get_setting( 'imageUrl', '' );
		$max_width = $this->get_setting( 'maxWidth', $this->element_type === 'logo' ? 200 : 300 );
		$alignment = $this->get_alignment();

		// A logo without its own image falls back to the company logo from the settings.
		if ( $this->element_type === 'logo' && empty( $image_url ) ) {
			$logo_id = $this->plugin_settings['company_logo'] ?? '';
			if ( ! empty( $logo_id ) ) {
				$image_url = wp_get_attachment_image_url( (int) $logo_id, 'full' );
			}
		}

		$container_style = sprintf(
			'text-align: %s; %s',
			$alignment,
			$this->get_margin_style()
		);

		$image_style = sprintf( 'max-width: %spx; height: auto;', $max_width );

		if ( ! empty( $image_url ) ) {
			$image_html = sprintf(
				'<img src="%s" alt="%s" style="%s">',
				esc_url( $image_url ),
				$this->element_type === 'logo' ? 'Logo' : 'Image',
				esc_attr( $image_style )
			);

			if ( $this->element_type === 'logo' ) {
				$image_link = $this->get_setting( 'imageLink', '' );
				if ( ! empty( $image_link ) ) {
					$image_html = sprintf(
						'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
						esc_url( $image_link ),
						$image_html
					);
				}
			}

			return sprintf(
				'<div style="%s">%s</div>',
				esc_attr( $container_style ),
				$image_html
			);
		}

		$placeholder_style = sprintf(
			'display: inline-block; padding: %s; background: #f5f5f5; border: 1px dashed #ccc; max-width: %spx;',
			$this->element_type === 'logo' ? '15px 30px' : '20px 40px',
			$max_width
		);

		return sprintf(
			'<div style="%s"><div style="%s">%s</div></div>',
			esc_attr( $container_style ),
			esc_attr( $placeholder_style ),
			$this->element_type === 'logo' ? 'Company Logo' : 'Image'
		);
	}
}
