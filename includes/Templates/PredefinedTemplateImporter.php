<?php
/**
 * Shared importer for the designs bundled with the plugin.
 *
 * @package RockyThemes\WPInvoicePro\Templates
 */

namespace RockyThemes\WPInvoicePro\Templates;

use RockyThemes\WPInvoicePro\Database\TemplateRepository;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PredefinedTemplateImporter
 *
 * Single import pipeline for predefined templates, shared by the admin
 * Templates page (Add New Template), the onboarding wizard and the editor
 * Import modal (REST). Resolves a registry entry by id or slug, checks the
 * registry's own free flag, fetches the design JSON and creates the local
 * template — or returns a WP_Error without creating anything when any step
 * fails (no more silent blank templates).
 */
class PredefinedTemplateImporter {

	/**
	 * Template repository.
	 *
	 * @var TemplateRepository
	 */
	private $repository;

	/**
	 * Constructor.
	 *
	 * @param TemplateRepository|null $repository Optional repository instance to reuse.
	 */
	public function __construct( ?TemplateRepository $repository = null ) {
		$this->repository = $repository ?: new TemplateRepository();
	}

	/**
	 * Resolve a predefined template and read its design from the bundled ZIP.
	 *
	 * @param int|string $id_or_slug Registry id (int) or slug (string).
	 * @param string     $type       Target template type.
	 * @return array|\WP_Error {
	 *     @type array $meta   Registry entry.
	 *     @type array $design Decoded design JSON ({'template' => {...}}).
	 * }
	 */
	public function get_design( $id_or_slug, string $type = 'invoice' ) {
		$meta = is_int( $id_or_slug )
			? PredefinedTemplates::get_template_by_id( $id_or_slug )
			: PredefinedTemplates::get_template_by_slug( (string) $id_or_slug );

		if ( ! $meta ) {
			return new \WP_Error(
				'template_not_found',
				__( 'Predefined template not found.', 'rockythemes-invoice-builder-for-woocommerce' ),
				array( 'status' => 404 )
			);
		}

		$design = PredefinedTemplates::get_template_json( $meta['id'] );

		if ( ! $design || ! isset( $design['template'] ) ) {
			return new \WP_Error(
				'template_unavailable',
				__( 'This design could not be read. Please reinstall the plugin and try again.', 'rockythemes-invoice-builder-for-woocommerce' ),
				array( 'status' => 503 )
			);
		}

		// previewOrderId is a per-site pointer to a local WooCommerce order —
		// meaningless on the importing site.
		if ( isset( $design['template']['settings'] ) && is_array( $design['template']['settings'] ) ) {
			unset( $design['template']['settings']['previewOrderId'] );
		}

		return array(
			'meta'   => $meta,
			'design' => $design,
		);
	}

	/**
	 * Import a predefined template into the local database.
	 *
	 * Nothing is created when the design cannot be resolved or read.
	 *
	 * @param array $args {
	 *     @type int    $id         Registry id (this or 'slug' is required).
	 *     @type string $slug       Registry slug.
	 *     @type string $name       Optional name override (default: registry name).
	 *     @type string $type       invoice|receipt (default 'invoice').
	 *     @type bool   $is_default Make this the default template for its type.
	 * }
	 * @return array|\WP_Error Full template row (settings decoded, elements included) or WP_Error.
	 */
	public function import( array $args ) {
		$valid_types = array( 'invoice', 'receipt' );
		$type        = $args['type'] ?? 'invoice';
		if ( ! in_array( $type, $valid_types, true ) ) {
			$type = 'invoice';
		}

		$result = $this->get_design( isset( $args['id'] ) ? (int) $args['id'] : (string) ( $args['slug'] ?? '' ), $type );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$tpl      = $result['design']['template'];
		$elements = is_array( $tpl['elements'] ?? null ) ? $tpl['elements'] : array();
		$settings = is_array( $tpl['settings'] ?? null ) ? $tpl['settings'] : array();

		$orientation = in_array( $tpl['orientation'] ?? '', array( 'portrait', 'landscape' ), true )
			? $tpl['orientation']
			: 'portrait';

		$name = trim( (string) ( $args['name'] ?? '' ) );
		if ( '' === $name ) {
			$name = $result['meta']['name'];
		}

		$template_id = $this->repository->create( array(
			'name'        => $name,
			'type'        => $type,
			'orientation' => $orientation,
			'is_default'  => 0,
			'settings'    => $settings,
		) );

		if ( ! $template_id ) {
			return new \WP_Error(
				'template_create_failed',
				__( 'Failed to create template.', 'rockythemes-invoice-builder-for-woocommerce' ),
				array( 'status' => 500 )
			);
		}

		if ( ! empty( $elements ) ) {
			// Same allowlist the REST import uses, so a design carrying an
			// element from another edition loses it instead of falling back to
			// a degraded text block.
			$this->repository->save_elements(
				$template_id,
				\RockyThemes\WPInvoicePro\API\ImportSanitizer::filter_supported_elements( $elements )
			);
		}

		if ( ! empty( $args['is_default'] ) ) {
			$this->repository->set_default( $template_id );
		}

		return $this->repository->get( $template_id );
	}

}
