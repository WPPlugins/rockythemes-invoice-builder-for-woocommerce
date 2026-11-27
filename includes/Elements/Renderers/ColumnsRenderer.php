<?php
/**
 * Columns renderer.
 *
 * @package RockyThemes\WPInvoicePro
 */

namespace RockyThemes\WPInvoicePro\Elements\Renderers;

use RockyThemes\WPInvoicePro\Elements\BaseRenderer;
use RockyThemes\WPInvoicePro\Elements\RendererFactory;

/**
 * Renders the multi-column container layout.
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

		$factory = new RendererFactory(
			$this->document_settings,
			$this->order,
			$this->plugin_settings,
			$this->mode
		);

		// PDF mode: the margin goes on a wrapper div, as DomPDF overflows width:100% plus horizontal margin.
		$is_pdf       = ( $this->mode === 'pdf' );
		$margin_style = $this->get_margin_style();
		// Background and border of the whole table. Per-column ones are set on the cells.
		$element_bg     = $this->get_setting( 'backgroundColor', '' );
		$element_bg     = '' !== $element_bg ? ' background-color: ' . esc_attr( $element_bg ) . ';' : '';
		$element_border = $this->get_border_style(
			$this->get_setting( 'borderWidth', array( 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0 ) ),
			$this->get_setting( 'borderStyle', 'solid' ),
			$this->get_setting( 'borderColor', '#cccccc' ),
			intval( $this->get_setting( 'borderRadius', 0 ) )
		);
		/*
		 * Width: '50%', '400px' or a bare number as px. Anything else falls back to 100%.
		 * Mirrors normalizeElementWidth() in styleHelpers.js.
		 */
		$width = trim( (string) $this->get_setting( 'width', '100%' ) );
		if ( is_numeric( $width ) ) {
			$width .= 'px';
		} elseif ( ! preg_match( '/^\d+(\.\d+)?(px|%)$/', $width ) ) {
			$width = '100%';
		}

		/*
		 * Narrower container: the anchored side keeps its margin, the opposite side becomes auto.
		 * In PDF mode the user margins sit on the wrapper div, so the table only carries these.
		 */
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

		/*
		 * table-layout:fixed is browser-only. DomPDF's fixed path registers px cell widths as 0
		 * and falls back to equal columns. Auto layout honors them.
		 */
		$table_style  = sprintf(
			'width: %s; border-collapse: separate; border-spacing: 0;%s%s%s%s%s',
			$width,
			$is_pdf ? '' : ' table-layout: fixed;',
			$is_pdf ? '' : ' ' . $margin_style,
			$align_style,
			$element_bg,
			$element_border ? ' ' . $element_border : ''
		);

		/*
		 * Equal-height columns: the td carries all column visuals, as the cell is the only box
		 * DomPDF stretches to the row height. The gap lives in empty spacer cells between them.
		 */
		$column_gap = max( 0, floatval( $column_gap ) );
		$total_gap  = ( $column_count - 1 ) * $column_gap;

		/*
		 * Cell width plan. Browser modes use plain % cells with px spacers, since Chromium ignores
		 * calc() on table cells. DomPDF hands the whole gap to the last column in that mix, so PDF mode
		 * uses px widths from an estimated table width. The ratios hold even if the estimate is off.
		 */
		$table_px = 0.0;
		if ( $is_pdf ) {
			// Injected by TemplateRenderer (A4-portrait content width in px);
			// fallback = 210mm minus 2x20mm default padding at 96dpi.
			$content_px = floatval( $this->document_settings['_contentWidthPx'] ?? 642.52 );
			// The margin sits on the wrapper div and narrows what the table can fill.
			$margin     = is_array( $this->settings['margin'] ?? null ) ? $this->settings['margin'] : array();
			$content_px = max( 0, $content_px - floatval( $margin['left'] ?? 0 ) - floatval( $margin['right'] ?? 0 ) );
			if ( '100%' === $width ) {
				$table_px = $content_px;
			} elseif ( '%' === substr( $width, -1 ) ) {
				$table_px = $content_px * floatval( $width ) / 100;
			} else {
				$table_px = floatval( $width );
			}
		}

		$spacer_style = sprintf( 'width: %spx; padding: 0; font-size: 0; line-height: 0; border: none; background-color: transparent', $column_gap );

		$html = sprintf( '<table style="%s"><tbody><tr>', esc_attr( $table_style ) );

		for ( $i = 0; $i < $column_count; $i++ ) {
			$col_pct         = floatval( $column_widths[ $i ] ?? ( 100 / $column_count ) );
			$column_elements = $columns[ $i ] ?? array();
			$col_settings    = $column_settings[ $i ] ?? array();

			// Spacer cell between columns (none before the first).
			if ( $i > 0 && $column_gap > 0 ) {
				$html .= sprintf( '<td style="%s"></td>', esc_attr( $spacer_style ) );
			}

			// Padding and border first: in PDF mode they factor into the content-box width below.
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
				/*
				 * DomPDF ignores box-sizing on cells and adds padding and borders to the width,
				 * so emit the content-box width of the border-box target.
				 */
				$target    = max( 0, ( $table_px - $total_gap ) * $col_pct / 100 );
				$cell_w    = max( 0, $target - $pl - $pr - $bl - $br );
				$width_css = sprintf( 'width: %.2fpx', $cell_w );
				$cell_styles = array( $width_css, 'vertical-align: top' );
			} else {
				$width_css   = sprintf( 'width: %s%%', $col_pct );
				$cell_styles = array( $width_css, 'vertical-align: top', 'box-sizing: border-box' );
			}

			// Always explicit, so wp-admin td rules around the browser preview cannot bleed in.
			$cell_styles[] = sprintf( 'padding: %dpx %dpx %dpx %dpx', $pt, $pr, $pb, $pl );

			// Explicit transparent when unset, for the same reason.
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

			/*
			 * Background image as a positioned img inside a relative wrapper, since position:relative
			 * on a td is unreliable in DomPDF. The anchor is the cell's content box, so padding shifts the image.
			 */
			$has_bg_image = ! empty( $col_settings['backgroundImage'] );
			if ( $has_bg_image ) {
				$pos_x    = intval( $col_settings['backgroundPositionX'] ?? 0 );
				$pos_y    = intval( $col_settings['backgroundPositionY'] ?? 0 );
				$bg_scale = intval( $col_settings['backgroundWidth'] ?? 100 );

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

			// Explicit margin/padding reset on the wrapper prevents DomPDF default spacing.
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

		/*
		 * No site_url()/ABSPATH fallback: URL and filesystem layouts only line up for uploads,
		 * plugin and content URLs. False degrades to the image's own size.
		 */
		return false;
	}
}
