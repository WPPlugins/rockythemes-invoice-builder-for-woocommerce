<?php
/**
 * Columns Renderer.
 *
 * Renders multi-column container layout.
 *
 * @package RockyThemes\WPInvoicePro
 */

namespace RockyThemes\WPInvoicePro\Elements\Renderers;

use RockyThemes\WPInvoicePro\Elements\BaseRenderer;
use RockyThemes\WPInvoicePro\Elements\RendererFactory;

/**
 * Class ColumnsRenderer
 */
class ColumnsRenderer extends BaseRenderer {

	/**
	 * Render the columns element.
	 *
	 * @return string HTML output.
	 */
	public function render() {
		$column_count    = $this->get_setting( 'columnCount', 2 );
		$column_widths   = $this->get_setting( 'columnWidths', array_fill( 0, $column_count, 100 / $column_count ) );
		$columns         = $this->get_setting( 'columns', array() );
		$column_settings = $this->get_setting( 'columnSettings', array() );
		$column_gap      = $this->get_setting( 'columnGap', 20 );

		// Create renderer factory for nested elements (pass mode for consistent rendering).
		$factory = new RendererFactory(
			$this->document_settings,
			$this->order,
			$this->plugin_settings,
			$this->mode
		);

		// Build table style. In PDF mode keep the margin off the width:100% table
		// (DomPDF overflows on width:100% + horizontal margin) and carry it on a
		// wrapper div instead.
		$is_pdf       = ( $this->mode === 'pdf' );
		$margin_style = $this->get_margin_style();
		// Element-level background + border around the whole columns table (per-column
		// are handled per cell below).
		$element_bg     = $this->get_setting( 'backgroundColor', '' );
		$element_bg     = '' !== $element_bg ? ' background-color: ' . esc_attr( $element_bg ) . ';' : '';
		$element_border = $this->get_border_style(
			$this->get_setting( 'borderWidth', array( 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0 ) ),
			$this->get_setting( 'borderStyle', 'solid' ),
			$this->get_setting( 'borderColor', '#cccccc' ),
			intval( $this->get_setting( 'borderRadius', 0 ) )
		);
		// Container width: '50%', '400px' or a bare number (=> px); anything
		// else (empty/invalid) falls back to 100%. Mirrors normalizeElementWidth()
		// in styleHelpers.js so editor and PDF render identically.
		$width = trim( (string) $this->get_setting( 'width', '100%' ) );
		if ( is_numeric( $width ) ) {
			$width .= 'px';
		} elseif ( ! preg_match( '/^\d+(\.\d+)?(px|%)$/', $width ) ) {
			$width = '100%';
		}

		// Horizontal placement for a narrower container via auto margins (the
		// Divider pattern): the margin on the anchored side still applies, the
		// opposite side becomes auto. In PDF mode the user margins live on the
		// wrapper div below, so the table itself only carries the alignment
		// margins; otherwise they're appended after $margin_style to override
		// just the horizontal sides.
		$align_style = '';
		if ( '100%' !== $width ) {
			$block_align = $this->get_setting( 'blockAlign', 'left' );
			if ( 'center' === $block_align ) {
				$align_style = ' margin-left: auto; margin-right: auto;';
			} elseif ( 'right' === $block_align ) {
				$align_style = ' margin-left: auto;' . ( $is_pdf ? ' margin-right: 0;' : '' );
			} else {
				$align_style = ' margin-right: auto;' . ( $is_pdf ? ' margin-left: 0;' : '' );
			}
		}

		// NOTE: table-layout:fixed is browser-only. DomPDF's fixed-layout path
		// registers absolute (px) cell widths as 0 (Cellmap.php: $frame_min is
		// forced to 0, and absolute cells store $val = $frame_min), which makes
		// the reflower fall back to equal column distribution. Auto layout
		// honors them via TableCell::get_min_max_content_width().
		$table_style  = sprintf(
			'width: %s; border-collapse: separate; border-spacing: 0;%s%s%s%s%s',
			$width,
			$is_pdf ? '' : ' table-layout: fixed;',
			$is_pdf ? '' : ' ' . $margin_style,
			$align_style,
			$element_bg,
			$element_border ? ' ' . $element_border : ''
		);

		// Equal-height columns: the <td> itself carries ALL column visuals
		// (background, border, radius, padding). The cell is the only box DomPDF
		// extends to the full row height (Cellmap::assign_frame_heights), so the
		// painted columns match the editor canvas, which stretches columns via
		// flexbox. The gap therefore lives OUTSIDE the cells, in dedicated empty
		// spacer cells between them.
		$column_gap = max( 0, floatval( $column_gap ) );
		$total_gap  = ( $column_count - 1 ) * $column_gap;

		// Cell width plan. Browser-rendered modes use PLAIN percentages: Chromium
		// ignores calc() with mixed units on table cells/cols (treated as auto,
		// which under table-layout:fixed falls back to an equal split — the
		// "column widths reset in Preview" bug). Plain W% + px spacers make the
		// row over-constrained by exactly the total gap, and browsers resolve
		// that by shrinking the percentage columns proportionally — which equals
		// the canvas formula W% × (100% − total gap) exactly. DomPDF can't use
		// this (mixing %-cells with px spacers makes the LAST column absorb the
		// whole gap — FrameReflower/Table percent branch), so in PDF mode ALL
		// cells get absolute px widths derived from an estimated table width —
		// DomPDF distributes an all-absolute row proportionally, so the ratios
		// stay exact even if the estimate is off.
		$table_px = 0.0;
		if ( $is_pdf ) {
			// Injected by TemplateRenderer (A4-portrait content width in px);
			// fallback = 210mm minus 2x20mm default padding at 96dpi.
			$content_px = floatval( $this->document_settings['_contentWidthPx'] ?? 642.52 );
			if ( '100%' === $width ) {
				$table_px = $content_px;
			} elseif ( '%' === substr( $width, -1 ) ) {
				$table_px = $content_px * floatval( $width ) / 100;
			} else {
				$table_px = floatval( $width );
			}
		}

		$spacer_style = sprintf( 'width: %spx; padding: 0; font-size: 0; line-height: 0; border: none; background-color: transparent', $column_gap );

		// Build HTML.
		$html = sprintf( '<table style="%s"><tbody><tr>', esc_attr( $table_style ) );

		for ( $i = 0; $i < $column_count; $i++ ) {
			$col_pct         = floatval( $column_widths[ $i ] ?? ( 100 / $column_count ) );
			$column_elements = $columns[ $i ] ?? array();
			$col_settings    = $column_settings[ $i ] ?? array();

			// Spacer cell between columns (none before the first).
			if ( $i > 0 && $column_gap > 0 ) {
				$html .= sprintf( '<td style="%s"></td>', esc_attr( $spacer_style ) );
			}

			// Column padding + border first — in PDF mode they factor into the
			// content-box width below.
			$col_padding = $col_settings['padding'] ?? array();
			$pt = intval( $col_padding['top'] ?? 0 );
			$pr = intval( $col_padding['right'] ?? 0 );
			$pb = intval( $col_padding['bottom'] ?? 0 );
			$pl = intval( $col_padding['left'] ?? 0 );

			$border_width = $col_settings['borderWidth'] ?? array( 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0 );
			$border_color = ! empty( $col_settings['borderColor'] ) ? $col_settings['borderColor'] : '#000000';
			$border_style = ! empty( $col_settings['borderStyle'] ) ? $col_settings['borderStyle'] : 'solid';
			$border_radius = intval( $col_settings['borderRadius'] ?? 0 );
			$bl = intval( $border_width['left'] ?? 0 );
			$br = intval( $border_width['right'] ?? 0 );

			// Content cell width (see width plan above).
			if ( $is_pdf ) {
				// DomPDF's cellmap registers an absolute cell as its content
				// width + padding + borders (box-sizing is ignored for cells),
				// so emit the CONTENT-box width of the border-box target.
				$target    = max( 0, ( $table_px - $total_gap ) * $col_pct / 100 );
				$cell_w    = max( 0, $target - $pl - $pr - $bl - $br );
				$width_css = sprintf( 'width: %.2fpx', $cell_w );
				$cell_styles = array( $width_css, 'vertical-align: top' );
			} else {
				$width_css   = sprintf( 'width: %s%%', $col_pct );
				$cell_styles = array( $width_css, 'vertical-align: top', 'box-sizing: border-box' );
			}

			// Column padding — always explicit so foreign td rules (e.g. wp-admin
			// styles around the browser preview) can never bleed in.
			$cell_styles[] = sprintf( 'padding: %dpx %dpx %dpx %dpx', $pt, $pr, $pb, $pl );

			// Background color — explicit transparent when unset (same reason).
			$cell_styles[] = ! empty( $col_settings['backgroundColor'] )
				? 'background-color: ' . esc_attr( $col_settings['backgroundColor'] )
				: 'background-color: transparent';

			// Borders: explicit none baseline, then per-side overrides.
			$cell_styles[] = 'border: none';
			foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
				$bw = intval( $border_width[ $side ] ?? 0 );
				if ( $bw ) {
					$cell_styles[] = sprintf( 'border-%s: %dpx %s %s', $side, $bw, esc_attr( $border_style ), esc_attr( $border_color ) );
				}
			}
			if ( $border_radius ) {
				$cell_styles[] = sprintf( 'border-radius: %dpx', $border_radius );
			}

			$html .= sprintf( '<td style="%s">', esc_attr( implode( '; ', $cell_styles ) ) );

			// Background image using a positioned img tag (better DomPDF
			// compatibility), anchored to a relative wrapper INSIDE the cell —
			// position:relative directly on a td is unreliable in DomPDF. The
			// anchor is the cell's content box, so column padding shifts the
			// image origin accordingly (and the image layer does not stretch
			// with the equalized cell height).
			$has_bg_image = ! empty( $col_settings['backgroundImage'] );
			if ( $has_bg_image ) {
				// Get custom positioning values in pixels.
				$pos_x    = intval( $col_settings['backgroundPositionX'] ?? 0 );
				$pos_y    = intval( $col_settings['backgroundPositionY'] ?? 0 );
				$bg_scale = intval( $col_settings['backgroundWidth'] ?? 100 );

				// Calculate actual pixel width based on original image size and scale factor.
				$width_style = 'width: auto';
				$bg_image    = $col_settings['backgroundImage'];
				$image_path  = $this->urlToPath( $bg_image );

				if ( $image_path && file_exists( $image_path ) ) {
					$image_info = @getimagesize( $image_path );
					if ( $image_info && isset( $image_info[0] ) ) {
						$original_width = $image_info[0];
						$scaled_width   = intval( $original_width * $bg_scale / 100 );
						$width_style    = "width: {$scaled_width}px";
					}
				}

				// Use wrapper div with text-align:center for horizontal centering.
				$wrapper_style = sprintf(
					'position: absolute; z-index: 0; left: 0; right: 0; top: %dpx; text-align: center;',
					$pos_y
				);

				$img_style = sprintf(
					'margin-left: %dpx; %s; height: auto;',
					$pos_x,
					$width_style
				);

				$html .= '<div style="position: relative;">';
				$html .= sprintf(
					'<div style="%s"><img src="%s" style="%s" /></div>',
					esc_attr( $wrapper_style ),
					esc_url( $bg_image ),
					esc_attr( $img_style )
				);
				$html .= '<div style="position: relative; z-index: 1;">';
			}

			// Render nested elements.
			// Use explicit margin/padding reset on wrapper to prevent DomPDF default spacing.
			foreach ( $column_elements as $element ) {
				$html .= '<div style="margin: 0; padding: 0;">' . $factory->render( $element ) . '</div>';
			}

			if ( $has_bg_image ) {
				$html .= '</div>'; // Close content wrapper.
				$html .= '</div>'; // Close relative anchor.
			}

			$html .= '</td>';
		}

		$html .= '</tr></tbody></table>';

		// PDF mode: wrap in a margin-carrying div so the width:100% table doesn't overflow.
		if ( $is_pdf ) {
			$html = sprintf( '<div style="%s">%s</div>', esc_attr( $margin_style ), $html );
		}

		return $html;
	}

	/**
	 * Convert URL to local file path.
	 *
	 * @param string $url Image URL.
	 * @return string|false Local file path or false if not found.
	 */
	private function urlToPath( $url ) {
		if ( empty( $url ) ) {
			return false;
		}

		$upload_dir = wp_upload_dir();
		$base_url   = $upload_dir['baseurl'];
		$base_dir   = $upload_dir['basedir'];

		if ( strpos( $url, $base_url ) === 0 ) {
			return str_replace( $base_url, $base_dir, $url );
		}

		$plugin_url = WPINVOICE_IBWC_URL;
		if ( strpos( $url, $plugin_url ) === 0 ) {
			return str_replace( $plugin_url, WPINVOICE_IBWC_PATH, $url );
		}

		$content_url = content_url( '/' );
		if ( strpos( $url, $content_url ) === 0 ) {
			return str_replace( $content_url, trailingslashit( WP_CONTENT_DIR ), $url );
		}

		// No site_url()/ABSPATH fallback: URL and filesystem layouts only line
		// up for uploads, plugin and content URLs; anything else may live
		// outside those roots, and false just degrades to the image's own size.
		return false;
	}
}
