<?php
/**
 * Total Renderer.
 *
 * Renders the total element with background color.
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
 * Class TotalRenderer
 */
class TotalRenderer extends BaseRenderer {

	/**
	 * Render the total element.
	 *
	 * @return string HTML output.
	 */
	public function render() {
		$label    = $this->get_setting( 'label', 'Total:' );
		$label    = $this->replace_variables( $label );
		$bg_color = $this->get_setting( 'backgroundColor', '#f0f0f0' );

		// Get total value from order.
		$total = $this->order ? (float) $this->order->get_total() : 0;
		$value = $this->format_currency( $total );

		// Override font size and weight for total.
		$font_size   = $this->get_setting( 'fontSize', 18 );
		$font_weight = $this->get_setting( 'fontWeight', 'bold' );

		// Build style. In PDF mode keep the margin off the width:100% table
		// (DomPDF overflows on width:100% + horizontal margin) and carry it on a
		// wrapper div instead.
		$is_pdf       = ( $this->mode === 'pdf' );
		$margin_style = $this->get_margin_style();
		$style        = $this->get_typography_style( array(
			'fontSize'   => $font_size,
			'fontWeight' => $font_weight,
		) );
		$style       .= $is_pdf ? '' : ' ' . $margin_style;
		$style       .= " background-color: {$bg_color};";

		// Border (per-side). Defaults to none. Carried on the table in both modes
		// so editor and PDF match; the PDF margin wrapper stays margin-only.
		$border_style = $this->get_border_style(
			$this->get_setting( 'borderWidth', array( 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0 ) ),
			$this->get_setting( 'borderStyle', 'solid' ),
			$this->get_setting( 'borderColor', '#000000' ),
			intval( $this->get_setting( 'borderRadius', 0 ) )
		);
		$style       .= $border_style ? ' ' . $border_style : '';

		$alignment        = $this->get_alignment();
		$is_justify       = $this->is_justify();
		$is_justify_full  = $this->is_justify_full();
		$inner_alignment  = $this->settings['innerAlignment'] ?? 'right';
		$value_width      = $this->get_value_width();

		// Value-only typography. Each property is emitted only when set, so an
		// empty field inherits from the element typography on the table above.
		$value_css   = '';
		$value_fs    = $this->get_setting( 'valueFontSize', '' );
		$value_fw    = $this->get_setting( 'valueFontWeight', '' );
		$value_color = $this->get_setting( 'valueColor', '' );
		if ( '' !== $value_fs && null !== $value_fs ) {
			$value_css .= 'font-size: ' . intval( $value_fs ) . 'px;';
		}
		if ( ! empty( $value_fw ) ) {
			$value_css .= ' font-weight: ' . $value_fw . ';';
		}
		if ( ! empty( $value_color ) ) {
			$value_css .= ' color: ' . $value_color . ';';
		}
		$value_html = $value_css
			? '<span style="' . esc_attr( trim( $value_css ) ) . '">' . wp_kses_post( $value ) . '</span>'
			: wp_kses_post( $value );

		// Justify Full: two-column layout with label left, value right.
		// Use wrapper div for margin to prevent overflow (table width:100% + margin = overflow).
		if ( $is_justify_full ) {
			$typography_style = $this->get_typography_style( array(
				'fontSize'   => $font_size,
				'fontWeight' => $font_weight,
			) );
			$margin_style = $this->get_margin_style();
			return sprintf(
				'<div style="%s">
					<table style="width: 100%%; border-collapse: separate; border-spacing: 0; %s background-color: %s; %s">
						<tr>
							<td style="text-align: left; padding: 10px 12px; width: 100%%;">%s</td>
							<td style="text-align: right; padding: 10px 12px; white-space: nowrap;">%s</td>
						</tr>
					</table>
				</div>',
				esc_attr( $margin_style ),
				esc_attr( $typography_style ),
				esc_attr( $bg_color ),
				esc_attr( $border_style ),
				esc_html( $label ),
				$value_html
			);
		}

		// Use two-column table layout for consistent alignment in DomPDF.
		if ( $is_justify ) {
			// Justified: label on left, value on right (or vice versa).
			if ( $inner_alignment === 'left' ) {
				$content = sprintf(
					'<table style="width: 100%%; border-collapse: separate; border-spacing: 0; %s">
						<tr>
							<td style="text-align: left; padding: 2px 8px; width: %dpx;">%s</td>
							<td style="text-align: left; padding: 2px 8px;">%s</td>
						</tr>
					</table>',
					esc_attr( $style ),
					$value_width,
					$value_html,
					esc_html( $label )
				);
			} else {
				$content = sprintf(
					'<table style="width: 100%%; border-collapse: separate; border-spacing: 0; %s">
						<tr>
							<td style="text-align: right; padding: 2px 8px;">%s</td>
							<td style="text-align: right; padding: 2px 8px; width: %dpx;">%s</td>
						</tr>
					</table>',
					esc_attr( $style ),
					esc_html( $label ),
					$value_width,
					$value_html
				);
			}
		} else {
			// Non-justified: single cell with both values.
			$content = sprintf(
				'<table style="width: 100%%; border-collapse: separate; border-spacing: 0; %s">
					<tr>
						<td style="text-align: %s; padding: 2px 8px;">%s %s</td>
					</tr>
				</table>',
				esc_attr( $style ),
				esc_attr( $alignment ),
				esc_html( $label ),
				$value_html
			);
		}

		// PDF mode: wrap in a margin-carrying div so the width:100% table doesn't overflow.
		if ( $is_pdf ) {
			return sprintf( '<div style="%s">%s</div>', esc_attr( $margin_style ), $content );
		}

		return $content;
	}
}
