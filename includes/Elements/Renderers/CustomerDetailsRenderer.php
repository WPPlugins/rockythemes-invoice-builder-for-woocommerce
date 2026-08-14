<?php
/**
 * Customer Details Renderer.
 *
 * Renders customer billing/shipping details.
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
 * Class CustomerDetailsRenderer
 */
class CustomerDetailsRenderer extends BaseRenderer {

	/**
	 * Render the customer details element.
	 *
	 * @return string HTML output.
	 */
	public function render() {
		$is_shipping = ( 'customer_shipping' === $this->element_type );
		$default_label = $is_shipping ? 'Ship To:' : 'Bill To:';
		$label = $this->get_setting( 'label', $default_label );
		$label = $this->replace_variables( $label );

		// Build style.
		$style = $this->get_typography_style();
		$style .= ' text-align: ' . $this->get_alignment() . ';';
		$style .= ' ' . $this->get_margin_style();

		// Get customer data from order.
		$lines = array();

		// Only add label if showLabel is true (default: true).
		$show_label = $this->get_setting( 'showLabel', true );
		if ( $show_label ) {
			$lines[] = '<strong>' . esc_html( $label ) . '</strong>';
		}

		// Field visibility toggles (default true) - match the editor (CustomerDetailsRenderer.jsx).
		$show_name    = $this->get_setting( 'showName', true ) !== false;
		$show_address = $this->get_setting( 'showAddress', true ) !== false;
		$show_city    = $this->get_setting( 'showCity', true ) !== false;
		$show_country = $this->get_setting( 'showCountry', true ) !== false;

		if ( $this->order ) {
			// The shipping element falls back to the billing address when the order
			// has no separate shipping address (e.g. the customer shipped to billing).
			$use_shipping = $is_shipping
				&& ( $this->order->get_shipping_address_1() || $this->order->get_shipping_address_2() );

			if ( $use_shipping ) {
				$first_name = $this->order->get_shipping_first_name() ?? '';
				$last_name  = $this->order->get_shipping_last_name() ?? '';
				$address_1  = $this->order->get_shipping_address_1();
				$address_2  = $this->order->get_shipping_address_2();
				$city       = $this->order->get_shipping_city();
				$state      = $this->order->get_shipping_state();
				$postcode   = $this->order->get_shipping_postcode();
				$country_code = $this->order->get_shipping_country();
			} else {
				$first_name = $this->order->get_billing_first_name() ?? '';
				$last_name  = $this->order->get_billing_last_name() ?? '';
				$address_1  = $this->order->get_billing_address_1();
				$address_2  = $this->order->get_billing_address_2();
				$city       = $this->order->get_billing_city();
				$state      = $this->order->get_billing_state();
				$postcode   = $this->order->get_billing_postcode();
				$country_code = $this->order->get_billing_country();
			}

			$name = trim( $first_name . ' ' . $last_name );
			if ( $show_name && ! empty( $name ) ) {
				$lines[] = esc_html( $name );
			}

			if ( $show_address && ! empty( $address_1 ) ) {
				$lines[] = esc_html( $address_1 );
			}

			if ( $show_address && ! empty( $address_2 ) ) {
				$lines[] = esc_html( $address_2 );
			}

			// City, State, Postcode - joined with ", " on every part to match the editor.
			if ( $show_city ) {
				$city_line = array();
				if ( ! empty( $city ) ) {
					$city_line[] = $city;
				}
				if ( ! empty( $state ) ) {
					$city_line[] = \RockyThemes\WPInvoicePro\Variables\VariableReplacer::format_state_name( $state, $country_code );
				}
				if ( ! empty( $postcode ) ) {
					$city_line[] = $postcode;
				}
				if ( ! empty( $city_line ) ) {
					$lines[] = esc_html( implode( ', ', $city_line ) );
				}
			}

			// Country.
			if ( $show_country && ! empty( $country_code ) ) {
				$lines[] = esc_html( \RockyThemes\WPInvoicePro\Variables\VariableReplacer::format_country_with_code( $country_code ) );
			}
		} else {
			// Sample data.
			if ( $is_shipping ) {
				$lines[] = 'Jane Smith';
				$lines[] = '456 Oak Avenue';
				$lines[] = 'Los Angeles, CA 90001';
				$lines[] = 'United States';
			} else {
				$lines[] = 'John Smith';
				$lines[] = '123 Main Street';
				$lines[] = 'Suite 400';
				$lines[] = 'New York, NY 10001';
				$lines[] = 'United States';
			}
		}

		// Use spans with display:block instead of <br> tags for better DomPDF spacing control.
		// Spans inherit line-height from parent, divs reset it.
		// Explicit margin:0; padding:0; prevents DomPDF from adding default block spacing.
		$lines_html = '';
		foreach ( $lines as $line ) {
			$lines_html .= '<span style="display: block; margin: 0; padding: 0;">' . $line . '</span>';
		}

		return sprintf(
			'<div style="%s">%s</div>',
			esc_attr( $style ),
			$lines_html
		);
	}
}
