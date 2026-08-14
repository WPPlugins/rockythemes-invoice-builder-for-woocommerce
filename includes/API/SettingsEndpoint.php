<?php
/**
 * Plugin settings REST endpoint handlers.
 *
 * @package RockyThemes\WPInvoicePro\API
 */

namespace RockyThemes\WPInvoicePro\API;

use RockyThemes\WPInvoicePro\Admin\SettingsPage;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class SettingsEndpoint
 *
 * Hosts the REST callbacks for /settings — extracted from RestController.
 * Writes delegate to SettingsPage so the existing whitelist sanitizer is the
 * single source of truth for shape validation.
 */
class SettingsEndpoint {

    /**
     * Get plugin settings.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response
     */
    public function get_settings( $request ) {
        $settings = get_option( 'wpinvoice_pro_settings', array() );
        return rest_ensure_response( $settings );
    }

    /**
     * Update plugin settings.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function update_settings( $request ) {
        $input = $request->get_json_params();

        if ( ! is_array( $input ) ) {
            return new \WP_Error(
                'invalid_settings',
                __( 'Settings payload must be a JSON object.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 400 )
            );
        }

        SettingsPage::get_instance()->update_settings( $input );

        return rest_ensure_response( get_option( 'wpinvoice_pro_settings', array() ) );
    }
}
