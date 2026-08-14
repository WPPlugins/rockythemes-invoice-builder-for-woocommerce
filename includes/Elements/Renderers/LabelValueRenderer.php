<?php
/**
 * Label Value Renderer.
 *
 * Renders label-value elements: invoice_number, issue_date, due_date,
 * payment_method, subtotal, tax, discount, shipping, fees.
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
 * Class LabelValueRenderer
 */
class LabelValueRenderer extends BaseRenderer {

	/**
	 * Render the label-value element.
	 *
	 * @return string HTML output.
	 */
	public function render() {
		$label = $this->settings['label'] ?? 'Label:';
		$label = $this->replace_variables( $label );
		$has_label = trim( $label ) !== '';

		// Get value based on element type.
		$value           = $this->get_value();
		$formatted_value = $this->format_value( $value );

		// Build styles. Keep typography and margin separate so PDF mode can carry
		// the margin on a wrapper div (DomPDF overflows on width:100% + margin).
		$typography_style = $this->get_typography_style();
		$margin_style     = $this->get_margin_style();
		$style            = $typography_style . ' ' . $margin_style;
		$is_pdf           = ( $this->mode === 'pdf' );

		$alignment         = $this->get_alignment();
		$is_justify        = $this->is_justify();
		$is_justify_full   = $this->is_justify_full();
		$inner_alignment   = $this->settings['innerAlignment'] ?? 'right';
		$value_width       = $this->get_value_width();

		// Check if value should be bold.
		$value_formatting = SchemaLoader::get_value_formatting( $this->element_type );
		if ( ! empty( $value_formatting['bold'] ) ) {
			$formatted_value = '<strong>' . $formatted_value . '</strong>';
		}

		// Justify Full: two-column layout with label left, value right.
		// Use wrapper div for margin to prevent overflow (table width:100% + margin = overflow).
		if ( $is_justify_full ) {
			$typography_style = $this->get_typography_style();
			$margin_style     = $this->get_margin_style();

			if ( $has_label ) {
				return sprintf(
					'<div style="%s">
						<table style="width: 100%%; border-collapse: collapse; %s">
							<tbody>
								<tr>
									<td style="text-align: left; padding: 3px 0; width: 100%%;">%s</td>
									<td style="text-align: right; padding: 3px 0; white-space: nowrap;">%s</td>
								</tr>
							</tbody>
						</table>
					</div>',
					esc_attr( $margin_style ),
					esc_attr( $typography_style ),
					esc_html( $label ),
					$formatted_value // Already escaped/formatted.
				);
			}

			return sprintf(
				'<div style="%s">
					<table style="width: 100%%; border-collapse: collapse; %s">
						<tbody>
							<tr>
								<td style="text-align: %s; padding: 3px 0;">%s</td>
							</tr>
						</tbody>
					</table>
				</div>',
				esc_attr( $margin_style ),
				esc_attr( $typography_style ),
				esc_attr( $alignment ),
				$formatted_value // Already escaped/formatted.
			);
		}

		// PDF mode: DomPDF ignores `display:inline-block; min-width`, so render
		// justify/default as real table cells, wrapped in a margin-carrying div to
		// avoid the width:100% + margin overflow. Preview keeps the inline-block spans.
		if ( $is_pdf ) {
			$inner = $is_justify
				? $this->render_justify_table( $label, $has_label, $formatted_value, $typography_style, $inner_alignment, $value_width )
				: $this->render_default_table( $label, $has_label, $formatted_value, $typography_style, $alignment );
			return sprintf( '<div style="%s">%s</div>', esc_attr( $margin_style ), $inner );
		}

		// Preview mode: inline-block spans (browsers honor min-width; DomPDF does not).
		// Build label and value styles for justify mode.
		$label_style = '';
		$value_style = '';
		if ( $is_justify && $inner_alignment === 'left' ) {
			$label_style = "display: inline-block; min-width: {$value_width}px; text-align: left;";
		}
		if ( $is_justify && $inner_alignment === 'right' ) {
			$value_style = "display: inline-block; min-width: {$value_width}px; text-align: right;";
		}

		if ( $has_label ) {
			return sprintf(
				'<table style="width: 100%%; border-collapse: collapse; %s">
					<tbody>
						<tr>
							<td style="text-align: %s; padding: 3px 0;">
								<span style="%s">%s</span>
								<span style="%s">%s</span>
							</td>
						</tr>
					</tbody>
				</table>',
				esc_attr( $style ),
				esc_attr( $alignment ),
				esc_attr( $label_style ),
				esc_html( $label ),
				esc_attr( $value_style ),
				$formatted_value // Already escaped/formatted.
			);
		}

		return sprintf(
			'<table style="width: 100%%; border-collapse: collapse; %s">
				<tbody>
					<tr>
						<td style="text-align: %s; padding: 3px 0;">
							<span style="%s">%s</span>
						</td>
					</tr>
				</tbody>
			</table>',
			esc_attr( $style ),
			esc_attr( $alignment ),
			esc_attr( $value_style ),
			$formatted_value // Already escaped/formatted.
		);
	}

	/**
	 * Render justify-mode label/value as a real two-cell table (DomPDF-safe).
	 *
	 * Mirrors TotalRenderer's table approach: DomPDF does not honor
	 * `display:inline-block; min-width`, so the value column needs a real
	 * fixed-width <td> to align consistently.
	 *
	 * @param string $label            Label text (raw, escaped on output).
	 * @param bool   $has_label        Whether a label is present.
	 * @param string $formatted_value  Pre-formatted value HTML.
	 * @param string $typography_style Typography CSS for the table.
	 * @param string $inner_alignment  'left' or 'right'.
	 * @param int    $value_width      Fixed value-column width in px.
	 * @return string HTML.
	 */
	private function render_justify_table( $label, $has_label, $formatted_value, $typography_style, $inner_alignment, $value_width ) {
		if ( ! $has_label ) {
			return sprintf(
				'<table style="width: 100%%; border-collapse: collapse; %s"><tbody><tr><td style="text-align: %s; padding: 3px 0;">%s</td></tr></tbody></table>',
				esc_attr( $typography_style ),
				esc_attr( $inner_alignment ),
				$formatted_value // Already escaped/formatted.
			);
		}

		if ( 'left' === $inner_alignment ) {
			// Label sits in the fixed-width column on the left, value follows.
			return sprintf(
				'<table style="width: 100%%; border-collapse: collapse; %s"><tbody><tr><td style="text-align: left; padding: 3px 0; width: %dpx;">%s</td><td style="text-align: left; padding: 3px 0;">%s</td></tr></tbody></table>',
				esc_attr( $typography_style ),
				intval( $value_width ),
				esc_html( $label ),
				$formatted_value // Already escaped/formatted.
			);
		}

		// innerAlignment right: value in the fixed-width right column, label beside it.
		return sprintf(
			'<table style="width: 100%%; border-collapse: collapse; %s"><tbody><tr><td style="text-align: right; padding: 3px 0;">%s</td><td style="text-align: right; padding: 3px 0; width: %dpx;">%s</td></tr></tbody></table>',
			esc_attr( $typography_style ),
			esc_html( $label ),
			intval( $value_width ),
			$formatted_value // Already escaped/formatted.
		);
	}

	/**
	 * Render default (left/center/right) label/value as a single-cell table.
	 *
	 * @param string $label            Label text (raw, escaped on output).
	 * @param bool   $has_label        Whether a label is present.
	 * @param string $formatted_value  Pre-formatted value HTML.
	 * @param string $typography_style Typography CSS for the table.
	 * @param string $alignment        text-align value.
	 * @return string HTML.
	 */
	private function render_default_table( $label, $has_label, $formatted_value, $typography_style, $alignment ) {
		$cell = $has_label
			? sprintf( '<span>%s</span> <span>%s</span>', esc_html( $label ), $formatted_value )
			: sprintf( '<span>%s</span>', $formatted_value );

		return sprintf(
			'<table style="width: 100%%; border-collapse: collapse; %s"><tbody><tr><td style="text-align: %s; padding: 3px 0;">%s</td></tr></tbody></table>',
			esc_attr( $typography_style ),
			esc_attr( $alignment ),
			$cell
		);
	}

	/**
	 * Get value based on element type.
	 *
	 * @return mixed Value.
	 */
	protected function get_value() {
		if ( ! $this->order ) {
			return 0;
		}

		switch ( $this->element_type ) {
			case 'invoice_number':
				return \RockyThemes\WPInvoicePro\Integration\WooCommerceIntegration::get_display_invoice_number( $this->order );

			case 'issue_date':
				return $this->order->get_date_created() ? $this->order->get_date_created()->date( 'Y-m-d' ) : '';

			case 'due_date':
				// Due date is issue date + days.
				$days_after = $this->get_setting( 'daysAfterIssue', 30 );
				$created    = $this->order->get_date_created();
				if ( $created ) {
					return gmdate( 'Y-m-d', strtotime( "+{$days_after} days", $created->getTimestamp() ) );
				}
				return '';

			case 'subtotal':
				return (float) $this->order->get_subtotal();

			case 'tax':
				return $this->get_total_tax_safe();

			case 'discount':
				return (float) $this->order->get_total_discount();

			case 'shipping':
				return (float) $this->order->get_shipping_total();

			case 'fees':
				$fees = 0;
				foreach ( $this->order->get_fees() as $fee ) {
					$fees += (float) $fee->get_total();
				}
				return $fees;

			case 'payment_method':
				return $this->order->get_payment_method_title() ?? '';

			case 'payment_date':
				$date_paid = $this->order->get_date_paid();
				return $date_paid ? $date_paid->date( 'Y-m-d' ) : '';

			case 'transaction_id':
				return $this->order->get_transaction_id() ?? '';

			case 'shipping_method':
				return $this->order->get_shipping_method() ?? '';

			case 'tracking_number':
				return $this->get_tracking_number();

			default:
				return '';
		}
	}

	/**
	 * Format value based on element type.
	 *
	 * @param mixed $value Raw value.
	 * @return string Formatted value.
	 */
	protected function format_value( $value ) {
		$value_formatting = SchemaLoader::get_value_formatting( $this->element_type );

		if ( ! $value_formatting ) {
			return esc_html( (string) $value );
		}

		$type = $value_formatting['type'] ?? 'text';

		if ( $type === 'currency' ) {
			// format_currency returns HTML from wc_price, use wp_kses_post.
			return wp_kses_post( $this->format_currency( $value, $value_formatting ) );
		}

		if ( $type === 'date' ) {
			return esc_html( $this->format_date( $value ) );
		}

		return esc_html( (string) $value );
	}

	/**
	 * Format date value.
	 *
	 * @param string $date_str ISO date string.
	 * @return string Formatted date.
	 */
	protected function format_date( $date_str ) {
		if ( empty( $date_str ) ) {
			return '';
		}

		$format = $this->get_setting( 'dateFormat', 'MM/DD/YYYY' );
		$date   = strtotime( $date_str );

		if ( ! $date ) {
			return $date_str;
		}

		// Convert format string to PHP format.
		$php_format = $this->convert_date_format( $format );
		return gmdate( $php_format, $date );
	}

	/**
	 * Convert date format from JS format to PHP format.
	 *
	 * @param string $format JS date format.
	 * @return string PHP date format.
	 */
	protected function convert_date_format( $format ) {
		$formats = array(
			'MM/DD/YYYY'   => 'm/d/Y',
			'DD/MM/YYYY'   => 'd/m/Y',
			'YYYY-MM-DD'   => 'Y-m-d',
			'DD-MM-YYYY'   => 'd-m-Y',
			'MMM DD, YYYY' => 'M j, Y',
			'DD MMM YYYY'  => 'j M Y',
			'MMMM DD, YYYY' => 'F j, Y',
		);

		return $formats[ $format ] ?? 'm/d/Y';
	}

	/**
	 * Get tracking number from order meta.
	 *
	 * Checks multiple tracking plugins in priority order:
	 * 1. WC Shipment Tracking / AST / DHL (_wc_shipment_tracking_items)
	 * 2. AfterShip (_aftership_tracking_number)
	 * 3. YITH Order Tracking (ywot_tracking_code)
	 * 4. WC Shipping Tracking (_wcst_order_trackno)
	 *
	 * @return string Tracking number or empty string.
	 */
	protected function get_tracking_number() {
		// WC Shipment Tracking / AST / DHL (de facto standard).
		$tracking_items = $this->order->get_meta( '_wc_shipment_tracking_items' );
		if ( ! empty( $tracking_items ) && is_array( $tracking_items ) ) {
			return $tracking_items[0]['tracking_number'] ?? '';
		}

		// AfterShip.
		$aftership = $this->order->get_meta( '_aftership_tracking_number' );
		if ( ! empty( $aftership ) ) {
			return $aftership;
		}

		// YITH Order Tracking.
		$yith = $this->order->get_meta( 'ywot_tracking_code' );
		if ( ! empty( $yith ) ) {
			return $yith;
		}

		// WC Shipping Tracking.
		$wcst = $this->order->get_meta( '_wcst_order_trackno' );
		if ( ! empty( $wcst ) ) {
			return $wcst;
		}

		return '';
	}
}
