<?php
/**
 * Products Table Renderer.
 *
 * Renders order items table with header and body styling.
 *
 * @package RockyThemes\WPInvoicePro
 */

namespace RockyThemes\WPInvoicePro\Elements\Renderers;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use RockyThemes\WPInvoicePro\Elements\BaseRenderer;
use RockyThemes\WPInvoicePro\Schema\SchemaLoader;

/**
 * Class ProductsTableRenderer
 */
class ProductsTableRenderer extends BaseRenderer {

	/**
	 * Render the products table element.
	 *
	 * @return string HTML output.
	 */
	public function render() {
		$show_image         = $this->get_setting( 'showImage', false );
		$show_sku           = $this->get_setting( 'showSku', false );
		$hide_prices        = $this->get_setting( 'hidePrices', false );
		$show_sale_price    = $this->get_setting( 'showSalePrice', false );
		$regular_price_color = $this->get_setting( 'regularPriceColor', '#999999' );
		$sale_price_color    = $this->get_setting( 'salePriceColor', '#e74c3c' );

		// Body typography.
		$defaults     = SchemaLoader::get_schema_defaults();
		$font_size    = $this->get_setting( 'fontSize', $defaults['fontSize'] ?? 12 );
		$font_family  = $this->get_setting( 'fontFamily', $defaults['fontFamily'] ?? 'Arial, sans-serif' );
		$font_weight  = $this->get_setting( 'fontWeight', $defaults['fontWeight'] ?? 'normal' );
		$font_style   = $this->get_setting( 'fontStyle', $defaults['fontStyle'] ?? 'normal' );
		$line_height  = $this->get_setting( 'lineHeight', '' );
		$color        = $this->get_setting( 'color', $defaults['color'] ?? '#333333' );

		// Header typography.
		$header_font_size   = $this->get_setting( 'headerFontSize', $font_size );
		$header_font_family = $this->get_setting( 'headerFontFamily', $font_family );
		$header_font_weight = $this->get_setting( 'headerFontWeight', 'bold' );
		$header_font_style  = $this->get_setting( 'headerFontStyle', 'normal' );
		$header_bg          = $this->get_setting( 'headerBackground', '#f0f0f0' );
		$header_color       = $this->get_setting( 'headerColor', $this->document_settings['defaultHeadingColor'] ?? $color );

		// Other styles.
		$border_color       = $this->get_setting( 'borderColor', '#eeeeee' );
		$alternate_row_color = $this->get_setting( 'alternateRowColor', '' );

		// Build table style.
		// Line-height handling differs between PDF and preview modes.
		$effective_line_height = $line_height ? floatval( $line_height ) : 1.3;

		if ( $this->mode === 'pdf' ) {
			// PDF mode: Convert to pixels with DomPDF correction factor.
			$dompdf_correction = 0.75;
			$line_height_value = round( floatval( $font_size ) * $effective_line_height * $dompdf_correction ) . 'px';
		} else {
			// Preview mode: Use standard unitless line-height.
			$line_height_value = $effective_line_height;
		}

		// border-collapse: separate (+ zero spacing) so per-cell heading radius can
		// render; visually identical to collapse for bottom-only cell borders.
		$table_style = sprintf(
			'width: 100%%; border-collapse: separate; border-spacing: 0; font-size: %spx; font-family: %s; font-weight: %s; font-style: %s; line-height: %s;',
			$font_size,
			$font_family,
			$font_weight,
			$font_style,
			$line_height_value
		);

		// Heading border (per-side). Defaults reproduce the legacy 1px solid bottom
		// underline; empty color falls back to the row border color.
		$heading_border_color  = $this->get_setting( 'headingBorderColor', '' );
		$heading_border_color  = '' !== $heading_border_color ? $heading_border_color : $border_color;
		$heading_border_style  = $this->get_setting( 'headingBorderStyle', 'solid' );
		$heading_border_width  = $this->get_setting( 'headingBorderWidth', array( 'top' => 0, 'right' => 0, 'bottom' => 1, 'left' => 0 ) );
		$heading_border_radius = intval( $this->get_setting( 'headingBorderRadius', 0 ) );
		$heading_border_width  = is_array( $heading_border_width ) ? $heading_border_width : array();
		$hb_t = intval( $heading_border_width['top'] ?? 0 );
		$hb_r = intval( $heading_border_width['right'] ?? 0 );
		$hb_b = intval( $heading_border_width['bottom'] ?? 0 );
		$hb_l = intval( $heading_border_width['left'] ?? 0 );

		// Build header cell styles. top/bottom apply to every <th>; left/right and
		// the outer corner radii are added only to the first/last cell.
		$th_base = sprintf(
			'padding: 10px 12px; text-align: left; background-color: %s; color: %s; font-weight: %s; font-style: %s; font-size: %spx; font-family: %s;',
			$header_bg,
			$header_color,
			$header_font_weight,
			$header_font_style,
			$header_font_size,
			$header_font_family
		);
		if ( $hb_t ) {
			$th_base .= sprintf( ' border-top: %dpx %s %s;', $hb_t, $heading_border_style, $heading_border_color );
		}
		if ( $hb_b ) {
			$th_base .= sprintf( ' border-bottom: %dpx %s %s;', $hb_b, $heading_border_style, $heading_border_color );
		}
		$th_first = '';
		if ( $hb_l ) {
			$th_first .= sprintf( ' border-left: %dpx %s %s;', $hb_l, $heading_border_style, $heading_border_color );
		}
		if ( $heading_border_radius ) {
			$th_first .= sprintf( ' border-top-left-radius: %dpx; border-bottom-left-radius: %dpx;', $heading_border_radius, $heading_border_radius );
		}
		$th_last = '';
		if ( $hb_r ) {
			$th_last .= sprintf( ' border-right: %dpx %s %s;', $hb_r, $heading_border_style, $heading_border_color );
		}
		if ( $heading_border_radius ) {
			$th_last .= sprintf( ' border-top-right-radius: %dpx; border-bottom-right-radius: %dpx;', $heading_border_radius, $heading_border_radius );
		}

		// Build body cell style. The last row drops the bottom border so the table
		// doesn't end with a trailing line.
		$td_style = sprintf(
			'padding: 10px 12px; border-bottom: 1px solid %s; color: %s; line-height: %s;',
			$border_color,
			$color,
			$line_height_value
		);
		$td_style_last = sprintf(
			'padding: 10px 12px; color: %s; line-height: %s;',
			$color,
			$line_height_value
		);

		// Container style. The whole-table (exterior) border lives on the wrapper so
		// radius + corner clipping can work.
		$table_border = $this->get_border_style(
			$this->get_setting( 'tableBorderWidth', array( 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0 ) ),
			$this->get_setting( 'tableBorderStyle', 'solid' ),
			$this->get_setting( 'tableBorderColor', '#cccccc' ),
			intval( $this->get_setting( 'tableBorderRadius', 0 ) )
		);
		$container_style = $this->get_margin_style();
		if ( $table_border ) {
			$container_style .= ' ' . $table_border . ' box-sizing: border-box;';
			if ( intval( $this->get_setting( 'tableBorderRadius', 0 ) ) ) {
				$container_style .= ' overflow: hidden;';
			}
		}

		// Build HTML.
		$html = sprintf( '<div style="%s">', esc_attr( $container_style ) );
		$html .= sprintf( '<table class="products-table" style="%s">', esc_attr( $table_style ) );

		// Header. top/bottom borders on all cells; left/right + radius on first/last.
		$header_cells = array( array( 'label' => 'Item', 'align' => 'left' ) );
		if ( $show_sku ) {
			$header_cells[] = array( 'label' => 'SKU', 'align' => 'left' );
		}
		$header_cells[] = array( 'label' => 'Qty', 'align' => 'center' );
		if ( ! $hide_prices ) {
			$header_cells[] = array( 'label' => 'Price', 'align' => 'right' );
			$header_cells[] = array( 'label' => 'Total', 'align' => 'right' );
		}
		$last_idx = count( $header_cells ) - 1;

		$html .= '<thead><tr>';
		foreach ( $header_cells as $i => $cell ) {
			$cell_style = $th_base . ' text-align: ' . $cell['align'] . ';';
			if ( 0 === $i ) {
				$cell_style .= $th_first;
			}
			if ( $last_idx === $i ) {
				$cell_style .= $th_last;
			}
			$html .= sprintf( '<th style="%s">%s</th>', esc_attr( $cell_style ), esc_html( $cell['label'] ) );
		}
		$html .= '</tr></thead>';

		// Body.
		$html .= '<tbody>';

		$items      = $this->get_items();
		$item_count = count( $items );
		foreach ( $items as $index => $item ) {
			$row_style = '';
			if ( ! empty( $alternate_row_color ) && $index % 2 === 1 ) {
				$row_style = "background-color: {$alternate_row_color};";
			}

			// Add page-break-inside: avoid to prevent row splitting across pages.
			$row_style .= ' page-break-inside: avoid;';

			// Last row has no bottom border.
			$row_td = ( $index === $item_count - 1 ) ? $td_style_last : $td_style;

			$html .= sprintf( '<tr style="%s">', esc_attr( $row_style ) );

			// Item cell with optional image.
			// Match the editor's 60px product thumbnail (DomPDF defaults to 96 DPI, so no
			// down-scaling is needed for WYSIWYG parity with the editor preview).
			$image_size = 60;
			$item_content = '';
			if ( $show_image && ! empty( $item['image'] ) ) {
				// Use table layout for proper vertical alignment in DomPDF.
				$item_content .= sprintf(
					'<table cellpadding="0" cellspacing="0" style="border: none; border-collapse: collapse;"><tr>' .
					'<td style="vertical-align: middle; padding: 0; border: none; width: %dpx;">' .
					'<img src="%s" alt="%s" style="width: %dpx; height: %dpx; object-fit: cover; border-radius: 4px; display: block;" />' .
					'</td>' .
					'<td style="vertical-align: middle; padding: 0 0 0 10px; border: none;">%s</td>' .
					'</tr></table>',
					$image_size,
					esc_url( $item['image'] ),
					esc_attr( $item['name'] ),
					$image_size,
					$image_size,
					esc_html( $item['name'] )
				);
			} else {
				$item_content .= esc_html( $item['name'] );
			}
			$html .= sprintf( '<td style="%s">%s</td>', esc_attr( $row_td ), $item_content );

			if ( $show_sku ) {
				$html .= sprintf( '<td style="%s">%s</td>', esc_attr( $row_td ), esc_html( $item['sku'] ?? '' ) );
			}
			$html .= sprintf( '<td style="%s text-align: center;">%s</td>', esc_attr( $row_td ), esc_html( $item['quantity'] ) );

			if ( ! $hide_prices ) {
				// Price cell with optional sale price display.
				if ( $show_sale_price && ! empty( $item['on_sale'] ) ) {
					$price_content = sprintf(
						'<div style="text-decoration: line-through; color: %s;">%s</div><div style="color: %s; font-weight: 600;">%s</div>',
						esc_attr( $regular_price_color ),
						$this->format_currency( $item['regular_price'] ),
						esc_attr( $sale_price_color ),
						$this->format_currency( $item['sale_price'] )
					);
					$html .= sprintf( '<td style="%s text-align: right;">%s</td>', esc_attr( $row_td ), $price_content );
				} else {
					$html .= sprintf( '<td style="%s text-align: right;">%s</td>', esc_attr( $row_td ), $this->format_currency( $item['price'] ) );
				}

				$html .= sprintf( '<td style="%s text-align: right;">%s</td>', esc_attr( $row_td ), $this->format_currency( $item['total'] ) );
			}
			$html .= '</tr>';
		}

		$html .= '</tbody></table></div>';

		return $html;
	}

	/**
	 * Get order items.
	 *
	 * @return array Items array.
	 */
	protected function get_items() {
		if ( ! $this->order ) {
			// Return sample data with placeholder images.
			$placeholder = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 40 40"%3E%3Crect fill="%23e0e0e0" width="40" height="40"/%3E%3Cpath fill="%23999" d="M16 12h8v2h-8zM12 16h16v2H12zM12 20h16v2H12zM12 24h12v2H12z"/%3E%3C/svg%3E';
			return array(
				array(
					'name'          => 'Premium WordPress Theme',
					'sku'           => 'WP-THEME-001',
					'quantity'      => 1,
					'price'         => 59.00,
					'regular_price' => 79.00,
					'sale_price'    => 59.00,
					'on_sale'       => true,
					'total'         => 59.00,
					'image'         => $placeholder,
				),
				array(
					'name'          => 'Plugin License - Annual',
					'sku'           => 'PLUGIN-ANN-002',
					'quantity'      => 2,
					'price'         => 29.00,
					'regular_price' => 29.00,
					'sale_price'    => null,
					'on_sale'       => false,
					'total'         => 58.00,
					'image'         => $placeholder,
				),
			);
		}

		$items = array();
		foreach ( $this->order->get_items() as $item ) {
			$product = $item->get_product();

			// Get product image URL.
			$image_url = '';
			if ( $product ) {
				$image_id = $product->get_image_id();
				if ( $image_id ) {
					$image_url = wp_get_attachment_image_url( $image_id, 'thumbnail' );
				}
			}

			// Get price information.
			$unit_price    = (float) ( $item->get_total() / max( 1, $item->get_quantity() ) );
			$regular_price = $product ? (float) $product->get_regular_price() : $unit_price;
			$sale_price    = $product && $product->is_on_sale() ? (float) $product->get_sale_price() : null;
			$on_sale       = $product && $product->is_on_sale();

			$items[] = array(
				'name'          => $item->get_name() ?? '',
				'sku'           => $product ? ( $product->get_sku() ?? '' ) : '',
				'quantity'      => $item->get_quantity(),
				'price'         => $unit_price,
				'regular_price' => $regular_price,
				'sale_price'    => $sale_price,
				'on_sale'       => $on_sale,
				'total'         => (float) $item->get_total(),
				'image'         => $image_url ? $image_url : '',
			);
		}

		return $items;
	}
}
