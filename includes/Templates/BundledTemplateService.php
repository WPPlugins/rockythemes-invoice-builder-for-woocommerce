<?php
/**
 * Bundled Template Service.
 *
 * Reads the designs that ship with the plugin: loads a design folder, sideloads
 * its images into the Media Library and rewrites the layout to point at them.
 *
 * @package RockyThemes\WPInvoicePro\Templates
 */

namespace RockyThemes\WPInvoicePro\Templates;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BundledTemplateService
 */
class BundledTemplateService {

	/**
	 * Plugin-relative directory holding the designs bundled with this build.
	 *
	 * @var string
	 */
	const TEMPLATES_DIR = 'assets/predefined-templates/';

	/**
	 * Transient key prefix for individual template JSON cache.
	 *
	 * @var string
	 */
	const TRANSIENT_JSON_PREFIX = 'wpinvoice_rtpl_';

	/**
	 * Transient TTL for template JSON (24 hours).
	 *
	 * @var int
	 */
	const TRANSIENT_JSON_TTL = 86400;

	/**
	 * Option key prefix for persistent image maps.
	 *
	 * @var string
	 */
	const IMAGE_MAP_PREFIX = 'wpinvoice_predefined_images_';

	/**
	 * Singleton instance.
	 *
	 * @var BundledTemplateService|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return BundledTemplateService
	 */
	public static function get_instance(): BundledTemplateService {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {}

	/**
	 * Get the preview image URL for a design.
	 *
	 * @param string $filename Image filename (e.g. 'stripe.jpg').
	 * @return string Full URL, or an empty string if the file is missing.
	 */
	public function get_image_url( string $filename ): string {
		$filename = sanitize_file_name( $filename );

		if ( ! file_exists( WPINVOICE_IBWC_PATH . self::TEMPLATES_DIR . 'images/' . $filename ) ) {
			return '';
		}

		return WPINVOICE_IBWC_URL . self::TEMPLATES_DIR . 'images/' . $filename;
	}

	/**
	 * Read a bundled design and point it at Media Library copies of its images.
	 *
	 * Each design is a folder holding template.json plus an optional images/
	 * directory. Those images are sideloaded once and remembered in an option,
	 * so re-importing a design does not duplicate them; the processed layout is
	 * cached in a transient.
	 *
	 * @param string $slug Design slug (e.g. 'pressroom').
	 * @return array|null Processed design data, or null when it is not bundled.
	 */
	public function get_design( string $slug ): ?array {
		$slug          = sanitize_key( $slug );
		$transient_key = self::TRANSIENT_JSON_PREFIX . $slug;

		$cached = get_transient( $transient_key );
		if ( false !== $cached && is_array( $cached ) ) {
			return $cached;
		}

		// Nothing is ever downloaded, so a design that is not shipped here does
		// not exist as far as this build is concerned.
		$dir = WPINVOICE_IBWC_PATH . self::TEMPLATES_DIR . 'designs/' . $slug;
		if ( ! is_dir( $dir ) || ! file_exists( $dir . '/template.json' ) ) {
			return null;
		}

		$data = $this->process_design( $dir, $slug );
		if ( ! $data ) {
			return null;
		}

		set_transient( $transient_key, $data, self::TRANSIENT_JSON_TTL );

		return $data;
	}

	/**
	 * Sideload a design's images and rewrite the layout to use their URLs.
	 *
	 * @param string $dir  Absolute path of the design folder.
	 * @param string $slug Design slug, used to key the image map.
	 * @return array|null Processed design data, or null if the JSON is unreadable.
	 */
	private function process_design( string $dir, string $slug ): ?array {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$json_string = file_get_contents( $dir . '/template.json' );
		if ( false === $json_string ) {
			return null;
		}

		$image_map_key = self::IMAGE_MAP_PREFIX . $slug;
		$image_map     = get_option( $image_map_key, array() );

		if ( ! function_exists( 'media_handle_sideload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		foreach ( glob( $dir . '/images/*' ) as $image_path ) {
			if ( ! is_file( $image_path ) ) {
				continue;
			}

			$filename = basename( $image_path );
			// How the path appears inside template.json.
			$relative_path = 'images/' . $filename;

			if ( ! empty( $image_map[ $relative_path ]['id'] ) ) {
				if ( get_post( $image_map[ $relative_path ]['id'] ) ) {
					continue;
				}
				unset( $image_map[ $relative_path ] );
			}

			// media_handle_sideload() moves the file it is given, so it gets a copy.
			$tmp_image = wp_tempnam( $filename );
			if ( ! copy( $image_path, $tmp_image ) ) {
				continue;
			}

			$attachment_id = media_handle_sideload(
				array(
					'name'     => sanitize_file_name( $filename ),
					'tmp_name' => $tmp_image,
				),
				0
			);

			if ( is_wp_error( $attachment_id ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
				@unlink( $tmp_image );
				continue;
			}

			$image_map[ $relative_path ] = array(
				'id'  => $attachment_id,
				'url' => wp_get_attachment_url( $attachment_id ),
			);
		}

		update_option( $image_map_key, $image_map, false );

		foreach ( $image_map as $relative_path => $attachment ) {
			$json_string = str_replace( $relative_path, $attachment['url'], $json_string );
		}

		$data = json_decode( $json_string, true );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $data ) ) {
			return null;
		}

		return $data;
	}

	/**
	 * Clear all persistent image maps.
	 *
	 * Called on plugin uninstall to clean up options.
	 *
	 * @return void
	 */
	public static function clear_image_maps(): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
				self::IMAGE_MAP_PREFIX . '%'
			)
		);
	}
}
