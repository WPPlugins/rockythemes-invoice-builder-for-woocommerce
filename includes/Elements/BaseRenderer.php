<?php
/**
 * Base Renderer abstract class.
 *
 * Provides common rendering utilities for all element renderers.
 *
 * @package RockyThemes\WPInvoicePro
 */

namespace RockyThemes\WPInvoicePro\Elements;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use RockyThemes\WPInvoicePro\Schema\SchemaLoader;
use RockyThemes\WPInvoicePro\Variables\VariableReplacer;

/**
 * Class BaseRenderer
 *
 * Abstract base class for all element renderers.
 */
abstract class BaseRenderer {

	/**
	 * Element settings.
	 *
	 * @var array
	 */
	protected $settings = array();

	/**
	 * Document settings for inheritance.
	 *
	 * @var array
	 */
	protected $document_settings = array();

	/**
	 * WooCommerce order object.
	 *
	 * @var \WC_Order|null
	 */
	protected $order = null;

	/**
	 * Plugin settings.
	 *
	 * @var array
	 */
	protected $plugin_settings = array();

	/**
	 * Element type.
	 *
	 * @var string
	 */
	protected $element_type = '';

	/**
	 * Render mode: 'pdf' or 'preview'.
	 *
	 * @var string
	 */
	protected $mode = 'pdf';

	/**
	 * Constructor.
	 *
	 * @param string    $element_type      Element type.
	 * @param array     $settings          Element settings.
	 * @param array     $document_settings Document settings.
	 * @param \WC_Order $order             WooCommerce order.
	 * @param array     $plugin_settings   Plugin settings.
	 * @param string    $mode              Render mode: 'pdf' or 'preview'.
	 */
	public function __construct( $element_type, $settings, $document_settings, $order, $plugin_settings, $mode = 'pdf' ) {
		$this->element_type      = $element_type;
		$this->document_settings = $document_settings;
		$this->order             = $order;
		$this->plugin_settings   = $plugin_settings;
		$this->mode              = $mode;

		// Apply schema-based inheritance to settings.
		$this->settings = SchemaLoader::apply_inheritance( $settings, $element_type, $document_settings );
	}

	/**
	 * Render the element.
	 *
	 * @return string HTML output.
	 */
	abstract public function render();

	/**
	 * Replace variables in text.
	 *
	 * @param string $text Text with variables.
	 * @return string Text with variables replaced.
	 */
	protected function replace_variables( $text ) {
		$replacer = VariableReplacer::get_instance();
		return $replacer->replace( $text, $this->order );
	}

	/**
	 * Get typography CSS style string.
	 *
	 * @param array $overrides Optional style overrides.
	 * @return string CSS style string.
	 */
	protected function get_typography_style( $overrides = array() ) {
		$defaults = SchemaLoader::get_schema_defaults();
		$doc      = $this->document_settings;

		// Use overrides > element settings > document defaults > schema defaults > fallback.
		// Use !empty() to treat empty strings as unset.
		$font_size = ! empty( $overrides['fontSize'] ) ? $overrides['fontSize']
			: ( ! empty( $this->settings['fontSize'] ) ? $this->settings['fontSize']
			: ( ! empty( $doc['defaultFontSize'] ) ? $doc['defaultFontSize']
			: ( $defaults['fontSize'] ?? 12 ) ) );

		$font_family = ! empty( $overrides['fontFamily'] ) ? $overrides['fontFamily']
			: ( ! empty( $this->settings['fontFamily'] ) ? $this->settings['fontFamily']
			: ( ! empty( $doc['defaultFontFamily'] ) ? $doc['defaultFontFamily']
			: ( $defaults['fontFamily'] ?? 'Arial, sans-serif' ) ) );

		$font_weight = ! empty( $overrides['fontWeight'] ) ? $overrides['fontWeight']
			: ( ! empty( $this->settings['fontWeight'] ) ? $this->settings['fontWeight']
			: ( ! empty( $doc['defaultFontWeight'] ) ? $doc['defaultFontWeight']
			: ( $defaults['fontWeight'] ?? 'normal' ) ) );

		// Resolve font-weight for the renderer. For Google fonts the numeric weight
		// is preserved (Medium/SemiBold) so the PDF matches the editor; non-Google
		// fonts collapse to normal/bold. See normalize_font_weight().
		$font_weight = $this->normalize_font_weight( $font_weight, $font_family );

		$font_style = ! empty( $overrides['fontStyle'] ) ? $overrides['fontStyle']
			: ( ! empty( $this->settings['fontStyle'] ) ? $this->settings['fontStyle']
			: ( ! empty( $doc['defaultFontStyle'] ) ? $doc['defaultFontStyle']
			: ( $defaults['fontStyle'] ?? 'normal' ) ) );

		$color = ! empty( $overrides['color'] ) ? $overrides['color']
			: ( ! empty( $this->settings['color'] ) ? $this->settings['color']
			: ( ! empty( $doc['defaultColor'] ) ? $doc['defaultColor']
			: ( $defaults['color'] ?? '#333333' ) ) );

		$line_height = ! empty( $overrides['lineHeight'] ) ? $overrides['lineHeight']
			: ( ! empty( $this->settings['lineHeight'] ) ? $this->settings['lineHeight']
			: ( ! empty( $doc['defaultLineHeight'] ) ? $doc['defaultLineHeight'] : '' ) );

		$style = "font-size: {$font_size}px; font-family: {$font_family}; font-weight: {$font_weight}; font-style: {$font_style}; color: {$color};";

		// Line-height handling differs between PDF and preview modes.
		$effective_line_height = ! empty( $line_height ) ? floatval( $line_height ) : 1.3;

		if ( $this->mode === 'pdf' ) {
			// PDF mode: Convert to pixels with DomPDF correction factor.
			// Apply 0.75 correction factor because DomPDF renders with more spacing than browsers.
			$dompdf_correction     = 0.75;
			$corrected_line_height = $effective_line_height * $dompdf_correction;
			$line_height_px        = round( floatval( $font_size ) * $corrected_line_height );
			$style .= " line-height: {$line_height_px}px;";
		} else {
			// Preview mode: Use standard unitless line-height for browser rendering.
			$style .= " line-height: {$effective_line_height};";
		}

		// Text transform.
		$text_transform = ! empty( $this->settings['textTransform'] ) ? $this->settings['textTransform'] : '';
		if ( ! empty( $text_transform ) ) {
			$style .= ' text-transform: ' . esc_attr( $text_transform ) . ';';
		}

		// Letter spacing.
		$letter_spacing = $this->settings['letterSpacing'] ?? '';
		if ( $letter_spacing !== '' && $letter_spacing !== null ) {
			$style .= ' letter-spacing: ' . intval( $letter_spacing ) . 'px;';
		}

		return $style;
	}

	/**
	 * Get margin CSS style string.
	 *
	 * @return string CSS margin style string.
	 */
	protected function get_margin_style() {
		$margin = $this->settings['margin'] ?? array();
		$top    = $margin['top'] ?? 0;
		$right  = $margin['right'] ?? 0;
		$bottom = $margin['bottom'] ?? 10;
		$left   = $margin['left'] ?? 0;

		return "margin: {$top}px {$right}px {$bottom}px {$left}px;";
	}

	/**
	 * Build a CSS border string from a border spec.
	 *
	 * Each side is emitted only when its width > 0 (0/empty => that side has no
	 * border). Mirrors the JS getBorderStyle() so editor and PDF render the same.
	 *
	 * @param array  $width  Per-side widths { top, right, bottom, left } in px.
	 * @param string $style  solid | dashed | dotted | double (defaults to solid).
	 * @param string $color  Border color (defaults to #000000).
	 * @param int    $radius Border radius in px.
	 * @return string CSS string (may be empty).
	 */
	protected function get_border_style( $width, $style, $color, $radius ) {
		$style = ! empty( $style ) ? $style : 'solid';
		$color = ! empty( $color ) ? $color : '#000000';
		$width = is_array( $width ) ? $width : array();

		$parts = array();
		$t = intval( $width['top'] ?? 0 );
		$r = intval( $width['right'] ?? 0 );
		$b = intval( $width['bottom'] ?? 0 );
		$l = intval( $width['left'] ?? 0 );

		if ( $t ) {
			$parts[] = sprintf( 'border-top: %dpx %s %s', $t, esc_attr( $style ), esc_attr( $color ) );
		}
		if ( $r ) {
			$parts[] = sprintf( 'border-right: %dpx %s %s', $r, esc_attr( $style ), esc_attr( $color ) );
		}
		if ( $b ) {
			$parts[] = sprintf( 'border-bottom: %dpx %s %s', $b, esc_attr( $style ), esc_attr( $color ) );
		}
		if ( $l ) {
			$parts[] = sprintf( 'border-left: %dpx %s %s', $l, esc_attr( $style ), esc_attr( $color ) );
		}

		$radius = intval( $radius );
		if ( $radius ) {
			$parts[] = sprintf( 'border-radius: %dpx', $radius );
		}

		return $parts ? implode( '; ', $parts ) . ';' : '';
	}

	/**
	 * Get alignment CSS.
	 *
	 * @return string CSS text-align value.
	 */
	protected function get_alignment() {
		$alignment = $this->settings['alignment'] ?? 'left';

		// For justify, use inner alignment.
		if ( $alignment === 'justify' ) {
			return $this->settings['innerAlignment'] ?? 'right';
		}

		return $alignment;
	}

	/**
	 * Check if using justify alignment.
	 *
	 * @return bool True if using justify.
	 */
	protected function is_justify() {
		return ( $this->settings['alignment'] ?? 'left' ) === 'justify';
	}

	/**
	 * Check if using justify-full alignment (space-between).
	 *
	 * @return bool True if using justify-full.
	 */
	protected function is_justify_full() {
		return ( $this->settings['alignment'] ?? 'left' ) === 'justify-full';
	}

	/**
	 * Get fixed width for justify alignment.
	 *
	 * @return int Width in pixels.
	 */
	protected function get_value_width() {
		return $this->settings['valueWidth'] ?? 100;
	}

	/**
	 * Format a number with thousand separators.
	 *
	 * @param float $value   Value to format.
	 * @param int   $decimals Number of decimals.
	 * @return string Formatted number.
	 */
	protected function format_number( $value, $decimals = 2 ) {
		return number_format( (float) $value, $decimals, '.', ',' );
	}

	/**
	 * Format currency value using WooCommerce.
	 *
	 * @param float $value   Value to format.
	 * @param array $options Formatting options (prefix, freeText).
	 * @return string Formatted currency string (HTML).
	 */
	protected function format_currency( $value, $options = array() ) {
		$prefix    = $options['prefix'] ?? '';
		$free_text = $options['freeText'] ?? null;

		if ( $free_text && (float) $value === 0.0 ) {
			return $free_text;
		}

		// Use WooCommerce wc_price() for proper formatting.
		if ( function_exists( 'wc_price' ) ) {
			$currency = $this->order ? $this->order->get_currency() : get_woocommerce_currency();
			return $prefix . wc_price( abs( $value ), array( 'currency' => $currency ) );
		}

		// Fallback to simple formatting.
		$currency  = $this->get_currency();
		$formatted = $this->format_number( abs( $value ) );
		return "{$prefix}{$currency}{$formatted}";
	}

	/**
	 * Get total tax from order with fallback mechanisms.
	 *
	 * Handles edge cases where get_total_tax() returns 0 but tax exists
	 * in other places (e.g., manually edited in WooCommerce admin).
	 *
	 * @return float Total tax amount.
	 */
	protected function get_total_tax_safe() {
		if ( ! $this->order ) {
			return 0;
		}

		// Method 1: Standard get_total_tax().
		$total_tax = floatval( $this->order->get_total_tax() );

		// Method 2: Try get_items('tax') - individual tax line items.
		if ( $total_tax <= 0 ) {
			foreach ( $this->order->get_items( 'tax' ) as $tax_item ) {
				$total_tax += floatval( $tax_item->get_tax_total() );
				$total_tax += floatval( $tax_item->get_shipping_tax_total() );
			}
		}

		// Method 3: Try get_tax_totals() - merged by tax code.
		if ( $total_tax <= 0 ) {
			foreach ( $this->order->get_tax_totals() as $tax_data ) {
				$total_tax += floatval( $tax_data->amount ?? 0 );
			}
		}

		// Method 4: Calculate from cart tax + shipping tax using proper getters.
		if ( $total_tax <= 0 ) {
			$cart_tax     = floatval( $this->order->get_cart_tax() );
			$shipping_tax = floatval( $this->order->get_shipping_tax() );
			if ( $cart_tax > 0 || $shipping_tax > 0 ) {
				$total_tax = $cart_tax + $shipping_tax;
			}
		}

		return max( 0, $total_tax );
	}

	/**
	 * Get setting with fallback.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value.
	 * @return mixed Setting value.
	 */
	protected function get_setting( $key, $default = '' ) {
		// Return default for null, unset, or empty string values.
		$value = $this->settings[ $key ] ?? null;
		if ( $value === null || $value === '' ) {
			return $default;
		}
		return $value;
	}

	/**
	 * Normalize font-weight for the PDF/HTML renderer.
	 *
	 * Dompdf 2.x DOES support numeric font-weights, and the Google Fonts loaded
	 * for the PDF are downloaded with the full 300/400/500/600/700 set (see
	 * the bundled font set). So for bundled fonts we preserve the
	 * numeric weight (snapped to an available step) so Medium/SemiBold render as
	 * designed instead of being flattened to bold - this matches the editor preview.
	 *
	 * System/bundled fonts only ship normal + bold variants, so for those we
	 * collapse to a keyword. Otherwise Dompdf would miss the numeric slot and fall
	 * back to the default font in its bold variant (FontMetrics::getFont()).
	 *
	 * @param string|int $weight      Font weight value.
	 * @param string     $font_family Resolved CSS font-family (decides if numeric weights are available).
	 * @return string Normalized font weight.
	 */
	protected function normalize_font_weight( $weight, $font_family = '' ) {
		// Resolve the input (keyword or numeric) to a numeric weight first.
		if ( $weight === 'bold' ) {
			$numeric = 700;
		} elseif ( $weight === 'normal' ) {
			$numeric = 400;
		} else {
			$numeric = intval( $weight );
		}

		if ( $numeric <= 0 ) {
			$numeric = 400;
		}

		// Google fonts: snap to the nearest weight ACTUALLY requested/downloaded for
		// this font. FontManager mirrors the css2 URL we build, so the resolved weight
		// always exists and Dompdf renders the right variant (Medium 500, SemiBold 600)
		// instead of falling back to the default font. Single-weight fonts (e.g.
		// Pacifico) correctly stay on their only available weight.
		if ( $font_family ) {
			$font_manager = \RockyThemes\WPInvoicePro\Core\FontManager::get_instance();
			if ( $font_manager->is_google_font( $font_family ) ) {
				$snapped = $font_manager->nearest_available_weight( $font_family, $numeric );
				if ( 400 === $snapped ) {
					return 'normal';
				}
				if ( 700 === $snapped ) {
					return 'bold';
				}
				return (string) $snapped;
			}
		}

		// Non-Google fonts only have normal + bold variants available in Dompdf, so
		// snap to the nearest standard step and collapse to a keyword.
		$steps     = array( 300, 400, 500, 600, 700 );
		$snapped   = 400;
		$best_diff = PHP_INT_MAX;
		foreach ( $steps as $step ) {
			$diff = abs( $step - $numeric );
			if ( $diff < $best_diff ) {
				$best_diff = $diff;
				$snapped   = $step;
			}
		}

		return $snapped >= 600 ? 'bold' : 'normal';
	}

	/**
	 * Get currency symbol from order.
	 *
	 * @return string Currency symbol.
	 */
	protected function get_currency() {
		if ( $this->order ) {
			return html_entity_decode( get_woocommerce_currency_symbol( $this->order->get_currency() ) );
		}
		return html_entity_decode( get_woocommerce_currency_symbol() );
	}

	/**
	 * Build HTML attributes string.
	 *
	 * @param array $attrs Attributes array.
	 * @return string HTML attributes string.
	 */
	protected function build_attrs( $attrs ) {
		$parts = array();
		foreach ( $attrs as $key => $value ) {
			$parts[] = sprintf( '%s="%s"', esc_attr( $key ), esc_attr( $value ) );
		}
		return implode( ' ', $parts );
	}

	/**
	 * Escape HTML output.
	 *
	 * @param string $text Text to escape.
	 * @return string Escaped text.
	 */
	protected function esc( $text ) {
		return esc_html( $text );
	}

	/**
	 * Allow HTML in output (for already-escaped content).
	 *
	 * @param string $html HTML content.
	 * @return string HTML content.
	 */
	protected function raw( $html ) {
		return $html;
	}
}
