<?php
/**
 * Total Renderer.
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
 * Renders the order total element.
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

		$total = $this->order ? (float) $this->order->get_total() : 0;
		$value = $this->format_currency( $total );

		$font_size   = $this->get_setting( 'fontSize', 18 );
		$font_weight = $this->get_setting( 'fontWeight', 'bold' );

		// In PDF mode the margin goes on a wrapper div. DomPDF overflows on a width:100% table with horizontal margin.
		$is_pdf       = ( $this->mode === 'pdf' );
		$margin_style = $this->get_margin_style();
		$style        = $this->get_typography_style( array(
			'fontSize'   => $font_size,
			'fontWeight' => $font_weight,
		) );
		$style       .= $is_pdf ? '' : ' ' . $margin_style;
		$style       .= " background-color: {$bg_color};";

		// Border sits on the table in both modes so editor and PDF match. The PDF wrapper carries margin only.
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

		// Value typography is emitted only when set, so an empty field inherits from the table.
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

		// Justify full: label left, value right. Margin goes on a wrapper div, since a 100% table plus margin overflows.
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

		if ( $is_pdf ) {
			return sprintf( '<div style="%s">%s</div>', esc_attr( $margin_style ), $content );
		}

		return $content;
	}
}
