<?php
/**
 * Predefined Templates Registry.
 *
 * Central source for all predefined template data, categories, and JSON files.
 * Used by Templates Page, Setup Wizard, and Import Modal.
 *
 * @package RockyThemes\WPInvoicePro\Templates
 */

namespace RockyThemes\WPInvoicePro\Templates;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PredefinedTemplates
 */
class PredefinedTemplates {

	/**
	 * Category constants.
	 */
	const CATEGORY_MINIMAL      = 'minimal';
	const CATEGORY_PROFESSIONAL = 'professional';
	const CATEGORY_MODERN       = 'modern';
	const CATEGORY_COLORFUL     = 'colorful';
	const CATEGORY_CLASSIC      = 'classic';
	const CATEGORY_CREATIVE     = 'creative';

	/**
	 * Get all available categories.
	 *
	 * @return array Categories with id, name, and description.
	 */
	public static function get_categories(): array {
		// Only categories that actually have a design behind them: an empty grid
		// in a plugin cut down from a paid one reads as removed functionality.
		$used = array();
		foreach ( self::get_templates() as $template ) {
			foreach ( $template['categories'] as $category ) {
				$used[ $category ] = true;
			}
		}

		$categories = array(
			array(
				'id'          => self::CATEGORY_MINIMAL,
				'name'        => __( 'Minimal', 'rockythemes-invoice-builder-for-woocommerce' ),
				'description' => __( 'Clean, simple designs', 'rockythemes-invoice-builder-for-woocommerce' ),
			),
			array(
				'id'          => self::CATEGORY_PROFESSIONAL,
				'name'        => __( 'Professional', 'rockythemes-invoice-builder-for-woocommerce' ),
				'description' => __( 'Business-focused templates', 'rockythemes-invoice-builder-for-woocommerce' ),
			),
			array(
				'id'          => self::CATEGORY_MODERN,
				'name'        => __( 'Modern', 'rockythemes-invoice-builder-for-woocommerce' ),
				'description' => __( 'Contemporary styles', 'rockythemes-invoice-builder-for-woocommerce' ),
			),
			array(
				'id'          => self::CATEGORY_COLORFUL,
				'name'        => __( 'Colorful', 'rockythemes-invoice-builder-for-woocommerce' ),
				'description' => __( 'Vibrant colors', 'rockythemes-invoice-builder-for-woocommerce' ),
			),
			array(
				'id'          => self::CATEGORY_CLASSIC,
				'name'        => __( 'Classic', 'rockythemes-invoice-builder-for-woocommerce' ),
				'description' => __( 'Traditional layouts', 'rockythemes-invoice-builder-for-woocommerce' ),
			),
			array(
				'id'          => self::CATEGORY_CREATIVE,
				'name'        => __( 'Creative', 'rockythemes-invoice-builder-for-woocommerce' ),
				'description' => __( 'Unique designs', 'rockythemes-invoice-builder-for-woocommerce' ),
			),
		);

		return array_values(
			array_filter(
				$categories,
				function ( $category ) use ( $used ) {
					return isset( $used[ $category['id'] ] );
				}
			)
		);
	}

	/**
	 * Get all predefined templates.
	 *
	 * Metadata lives here; the layout and its images come out of the design folder.
	 *
	 * @return array Templates with metadata.
	 */
	public static function get_templates(): array {
		$service = BundledTemplateService::get_instance();

		$templates = array(
			array(
				'id'                 => 1,
				'slug'               => 'zafir',
				'name'               => 'Zafir',
				'image'              => 'zafir.jpg',
				'categories'         => array( self::CATEGORY_PROFESSIONAL, self::CATEGORY_MODERN ),
				'description'        => __( 'Understated and business-first, with the footer set aside for tax notes.', 'rockythemes-invoice-builder-for-woocommerce' ),
			),
			array(
				'id'                 => 2,
				'slug'               => 'objekt',
				'name'               => 'Objekt',
				'image'              => 'objekt.jpg',
				'categories'         => array( self::CATEGORY_MINIMAL, self::CATEGORY_MODERN ),
				'description'        => __( 'Boxed header and hairline rules, for a precise, product-led look.', 'rockythemes-invoice-builder-for-woocommerce' ),
			),
			array(
				'id'                 => 3,
				'slug'               => 'pressroom',
				'name'               => 'Pressroom',
				'image'              => 'pressroom.jpg',
				'categories'         => array( self::CATEGORY_MINIMAL, self::CATEGORY_MODERN ),
				'description'        => __( 'Editorial styling with a high-contrast serif masthead.', 'rockythemes-invoice-builder-for-woocommerce' ),
			),
			array(
				'id'                 => 4,
				'slug'               => 'vervaine',
				'name'               => 'Vervaine',
				'image'              => 'vervaine.jpg',
				'categories'         => array( self::CATEGORY_MINIMAL, self::CATEGORY_MODERN ),
				'description'        => __( 'Centred, softly spaced layout for boutique and wellness brands.', 'rockythemes-invoice-builder-for-woocommerce' ),
			),
			array(
				'id'                 => 5,
				'slug'               => 'wildbloom',
				'name'               => 'Wildbloom',
				'image'              => 'wildbloom.jpg',
				'categories'         => array( self::CATEGORY_MINIMAL, self::CATEGORY_MODERN ),
				'description'        => __( 'Deep colour band across the top, warm and confident.', 'rockythemes-invoice-builder-for-woocommerce' ),
			),
		);

		foreach ( $templates as &$template ) {
			$template['image_url'] = $service->get_image_url( $template['image'] );
		}

		return $templates;
	}

	/**
	 * Get a template by ID.
	 *
	 * @param int $id Template ID.
	 * @return array|null Template data or null if not found.
	 */
	public static function get_template_by_id( int $id ): ?array {
		$templates = self::get_templates();
		foreach ( $templates as $template ) {
			if ( $template['id'] === $id ) {
				return $template;
			}
		}
		return null;
	}

	/**
	 * Get a template by slug.
	 *
	 * @param string $slug Template slug.
	 * @return array|null Template data or null if not found.
	 */
	public static function get_template_by_slug( string $slug ): ?array {
		$templates = self::get_templates();
		foreach ( $templates as $template ) {
			if ( $template['slug'] === $slug ) {
				return $template;
			}
		}
		return null;
	}

	/**
	 * Get templates filtered by category.
	 *
	 * @param string|array $categories Category ID(s) to filter by.
	 * @return array Filtered templates.
	 */
	public static function get_templates_by_category( $categories ): array {
		if ( ! is_array( $categories ) ) {
			$categories = array( $categories );
		}

		$templates = self::get_templates();

		return array_filter(
			$templates,
			function ( $template ) use ( $categories ) {
				return ! empty( array_intersect( $template['categories'], $categories ) );
			}
		);
	}

	/**
	 * Read a bundled design.
	 *
	 * The ZIP carries the layout plus its images, which are sideloaded into the
	 * Media Library on import.
	 *
	 * @param int $id Template ID.
	 * @return array|null Template data, or null when the design is not bundled.
	 */
	public static function get_template_json( int $id ): ?array {
		$template = self::get_template_by_id( $id );
		if ( ! $template ) {
			return null;
		}

		return BundledTemplateService::get_instance()->get_design( $template['slug'] );
	}

	/**
	 * Get templates for REST API response.
	 *
	 * Returns templates without internal paths, suitable for public API.
	 *
	 * @return array Templates for API.
	 */
	public static function get_templates_for_api(): array {
		$templates = self::get_templates();

		return array_map(
			function ( $template ) {
				return array(
					'id'          => $template['id'],
					'slug'        => $template['slug'],
					'name'        => $template['name'],
					'image_url'   => $template['image_url'],
					'categories'  => $template['categories'],
					'description' => $template['description'],
				);
			},
			$templates
		);
	}

	/**
	 * Get categories for REST API response.
	 *
	 * @return array Categories for API.
	 */
	public static function get_categories_for_api(): array {
		return self::get_categories();
	}
}
