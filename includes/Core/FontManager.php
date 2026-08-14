<?php
/**
 * Font Manager class.
 *
 * Manages custom fonts, system fonts, and Google Fonts integration.
 *
 * @package RockyThemes\WPInvoicePro\Core
 */

namespace RockyThemes\WPInvoicePro\Core;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class FontManager
 *
 * Centralized font management for custom fonts, Google Fonts, and system fonts.
 */
class FontManager {


	/**
	 * Weights requested for Google Fonts.
	 *
	 * Must stay in sync with the JS loader's DESIRED set (googleFontLoader.js) and
	 * is the set BaseRenderer::normalize_font_weight resolves against, so the weights
	 * the weights offered in the picker == the weights available to Dompdf.
	 */
	const DESIRED_WEIGHTS = array( 300, 400, 500, 600, 700 );

	/**
	 * Plugin-relative directory holding the bundled font files.
	 *
	 * @var string
	 */
	const BUNDLED_DIR = 'assets/fonts/';

	/**
	 * FontManager instance.
	 *
	 * @var FontManager|null
	 */
	private static $instance = null;

	/**
	 * Get FontManager instance.
	 *
	 * @return FontManager
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * FontManager constructor.
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	private function init_hooks() {
		// AJAX handlers.
	}

	/**
	 * Get system fonts (expanded list).
	 *
	 * @return array
	 */
	public function get_system_fonts() {
		return array(
			'sansSerif' => array(
				array( 'value' => 'Arial, sans-serif', 'label' => 'Arial' ),
				array( 'value' => 'Helvetica, sans-serif', 'label' => 'Helvetica' ),
				array( 'value' => 'Verdana, sans-serif', 'label' => 'Verdana' ),
				array( 'value' => '"Trebuchet MS", sans-serif', 'label' => 'Trebuchet MS' ),
				array( 'value' => 'Tahoma, sans-serif', 'label' => 'Tahoma' ),
				array( 'value' => '"Segoe UI", sans-serif', 'label' => 'Segoe UI' ),
				array( 'value' => 'Calibri, sans-serif', 'label' => 'Calibri' ),
				array( 'value' => '"Lucida Sans", sans-serif', 'label' => 'Lucida Sans' ),
				array( 'value' => '"Century Gothic", sans-serif', 'label' => 'Century Gothic' ),
				array( 'value' => 'Candara, sans-serif', 'label' => 'Candara' ),
				array( 'value' => 'Optima, sans-serif', 'label' => 'Optima' ),
			),
			'serif' => array(
				array( 'value' => 'Georgia, serif', 'label' => 'Georgia' ),
				array( 'value' => '"Times New Roman", serif', 'label' => 'Times New Roman' ),
				array( 'value' => 'Palatino, serif', 'label' => 'Palatino' ),
				array( 'value' => 'Garamond, serif', 'label' => 'Garamond' ),
				array( 'value' => 'Cambria, serif', 'label' => 'Cambria' ),
				array( 'value' => '"Book Antiqua", serif', 'label' => 'Book Antiqua' ),
				array( 'value' => '"Bookman Old Style", serif', 'label' => 'Bookman' ),
				array( 'value' => 'Constantia, serif', 'label' => 'Constantia' ),
			),
			'monospace' => array(
				array( 'value' => '"Courier New", monospace', 'label' => 'Courier New' ),
				array( 'value' => '"Lucida Console", monospace', 'label' => 'Lucida Console' ),
				array( 'value' => 'Monaco, monospace', 'label' => 'Monaco' ),
				array( 'value' => 'Consolas, monospace', 'label' => 'Consolas' ),
			),
		);
	}

	/**
	 * Get Google Fonts list.
	 *
	 * @return array
	 */
	public function get_google_fonts() {
		return $this->get_google_fonts_list();
	}

	/**
	 * Get the full list of Google Font family names from the catalog.
	 *
	 * Ordered by popularity (catalog order), most-used first.
	 *
	 * @return array
	 */
	private function get_google_fonts_list() {
		return array_keys( $this->get_bundled_fonts() );
	}

	/**
	 * Font families bundled with this build.
	 *
	 * Read from the manifest written when the set was assembled, so the picker
	 * can never offer a family whose files are not present.
	 *
	 * @return array family => list of available weights.
	 */
	public function get_bundled_fonts() {
		static $manifest = null;

		if ( null !== $manifest ) {
			return $manifest;
		}

		$path = WPINVOICE_IBWC_PATH . self::BUNDLED_DIR . 'manifest.json';
		if ( ! file_exists( $path ) ) {
			$manifest = array();
			return $manifest;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$decoded  = json_decode( (string) file_get_contents( $path ), true );
		$manifest = is_array( $decoded ) ? $decoded : array();

		return $manifest;
	}

	/**
	 * Directory-name form of a bundled family ("Libre Franklin" -> "libre-franklin").
	 *
	 * @param string $family Family name.
	 * @return string
	 */
	public static function bundled_slug( $family ) {
		return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $family ) ), '-' );
	}

	/**
	 * Absolute paths of every bundled font file.
	 *
	 * @return array List of array( family, weight, path ).
	 */
	public function get_bundled_font_files() {
		$files = array();

		foreach ( $this->get_bundled_fonts() as $family => $weights ) {
			$slug = self::bundled_slug( $family );
			foreach ( (array) $weights as $weight ) {
				$path = WPINVOICE_IBWC_PATH . self::BUNDLED_DIR . $slug . '/' . $slug . '-' . $weight . '.ttf';
				if ( file_exists( $path ) ) {
					$files[] = array(
						'family' => $family,
						'weight' => (int) $weight,
						'path'   => $path,
					);
				}
			}
		}

		return $files;
	}

	/**
	 * @font-face rules for the bundled families.
	 *
	 * Browsers load these lazily, so a page only fetches the faces its template
	 * actually uses. Nothing is requested from a third party.
	 *
	 * @return string CSS.
	 */
	public function get_bundled_fonts_css() {
		$css = '';

		foreach ( $this->get_bundled_fonts() as $family => $weights ) {
			$slug = self::bundled_slug( $family );
			foreach ( (array) $weights as $weight ) {
				$url = WPINVOICE_IBWC_URL . self::BUNDLED_DIR . $slug . '/' . $slug . '-' . $weight . '.ttf';
				$css .= sprintf(
					"@font-face{font-family:'%s';src:url('%s') format('truetype');font-weight:%d;font-style:normal;font-display:swap;}\n",
					esc_attr( $family ),
					esc_url( $url ),
					(int) $weight
				);
			}
		}

		return $css;
	}

	/**
	 * Get all fonts for editor (categorized).
	 *
	 * @return array
	 */
	public function get_all_fonts_for_editor() {
		return array(
			'system' => $this->get_system_fonts(),
			'google' => $this->get_google_fonts(),
		);
	}

	/**
	 * Check whether a font family ships with this build.
	 *
	 * @param string $family Font family name.
	 * @return bool
	 */
	public function is_google_font( $family ) {
		// Extract font name from CSS value.
		$name = preg_replace( '/["\']|,.*$/', '', $family );
		$name = trim( $name );

		return isset( $this->get_bundled_fonts()[ $name ] );
	}

	/**
	 * Get the available weights for a bundled font family.
	 *
	 * @param string $family Font family name or CSS value.
	 * @return array { weights: int[], italic: bool }
	 */
	public function get_google_font_variants( $family ) {
		$name = trim( preg_replace( '/["\']|,.*$/', '', $family ) );
		$bundled = $this->get_bundled_fonts();

		if ( isset( $bundled[ $name ] ) && is_array( $bundled[ $name ] ) ) {
			return array(
				'weights' => array_map( 'intval', $bundled[ $name ] ),
				// The bundled set is upright only; italics are synthesised.
				'italic'  => false,
			);
		}

		return array(
			'weights' => array( 400 ),
			'italic'  => false,
		);
	}

	/**
	 * Reduce a font's available weights to the set we actually request/download.
	 *
	 * Intersects available weights with DESIRED_WEIGHTS; if none overlap, falls back
	 * to the single available weight nearest 400. Shared with the PDF weight
	 * resolver so requested and resolved weights always agree.
	 *
	 * @param array $available Available numeric weights.
	 * @return array Requested numeric weights (ascending, non-empty).
	 */
	private function requested_weights( $available ) {
		if ( empty( $available ) ) {
			return array( 400 );
		}

		$requested = array_values( array_intersect( self::DESIRED_WEIGHTS, $available ) );

		if ( empty( $requested ) ) {
			$best      = 400;
			$best_diff = PHP_INT_MAX;
			foreach ( $available as $w ) {
				$diff = abs( $w - 400 );
				if ( $diff < $best_diff ) {
					$best_diff = $diff;
					$best      = $w;
				}
			}
			$requested = array( $best );
		}

		sort( $requested );
		return $requested;
	}

	/**
	 * Resolve a desired numeric weight to the nearest weight actually requested/
	 * downloaded for a Google font, so the weight referenced in PDF CSS matches a
	 * variant that exists (otherwise Dompdf falls back to the default font).
	 *
	 * @param string $family  Font family name or CSS value.
	 * @param int    $numeric Desired numeric weight.
	 * @return int Nearest available requested weight.
	 */
	public function nearest_available_weight( $family, $numeric ) {
		$variants  = $this->get_google_font_variants( $family );
		$requested = $this->requested_weights( $variants['weights'] );

		$best      = $requested[0];
		$best_diff = PHP_INT_MAX;
		foreach ( $requested as $w ) {
			$diff = abs( $w - $numeric );
			if ( $diff < $best_diff ) {
				$best_diff = $diff;
				$best      = $w;
			}
		}

		return (int) $best;
	}

}
