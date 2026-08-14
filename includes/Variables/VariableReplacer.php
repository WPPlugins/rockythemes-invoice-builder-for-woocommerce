<?php
/**
 * Variable Replacer.
 *
 * Replaces variable placeholders with actual order/company data.
 *
 * @package WPInvoicePro
 */

namespace RockyThemes\WPInvoicePro\Variables;

defined( 'ABSPATH' ) || exit;

/**
 * VariableReplacer class.
 */
class VariableReplacer {

    /**
     * Single instance.
     *
     * @var VariableReplacer
     */
    private static $instance = null;

    /**
     * Plugin settings.
     *
     * @var array
     */
    private $settings = array();

    /**
     * Get instance.
     *
     * @return VariableReplacer
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {
        $this->settings = get_option( 'wpinvoice_pro_settings', array() );
    }

    /**
     * Replace variables in text.
     *
     * @param string        $text  Text containing variables.
     * @param \WC_Order|null $order WooCommerce order object (optional).
     * @return string Text with variables replaced.
     */
    public function replace( $text, $order = null ) {
        if ( empty( $text ) ) {
            return $text ?? '';
        }

        // Find all variables in text.
        $pattern = '/\{([a-z_]+)\}/';

        return preg_replace_callback(
            $pattern,
            function ( $matches ) use ( $order ) {
                $variable = $matches[0]; // Full match like {order_id}
                $key      = $matches[1]; // Just the key like order_id

                return $this->get_value( $key, $order );
            },
            $text
        );
    }

    /**
     * Get value for a variable.
     *
     * @param string        $key   Variable key (without braces).
     * @param \WC_Order|null $order WooCommerce order object.
     * @return string Variable value or empty string.
     */
    private function get_value( $key, $order ) {
        // Order variables.
        if ( $order instanceof \WC_Order ) {
            switch ( $key ) {
                // Order.
                case 'order_id':
                    return $order->get_order_number() ?? '';

                case 'order_date':
                    $date = $order->get_date_created();
                    return $date ? $date->date_i18n( get_option( 'date_format' ) ) : '';

                case 'order_status':
                    return wc_get_order_status_name( $order->get_status() ) ?? '';

                case 'order_total':
                    return wp_strip_all_tags( wc_price( $order->get_total() ) ) ?? '';

                case 'payment_method':
                    return $order->get_payment_method_title() ?? '';

                case 'order_notes':
                    return $order->get_customer_note() ?? '';

                // Customer.
                case 'customer_name':
                    return $order->get_formatted_billing_full_name() ?? '';

                case 'customer_first_name':
                    return $order->get_billing_first_name() ?? '';

                case 'customer_last_name':
                    return $order->get_billing_last_name() ?? '';

                case 'customer_email':
                    return $order->get_billing_email() ?? '';

                case 'customer_phone':
                    return $order->get_billing_phone() ?? '';

                // Billing.
                case 'billing_address':
                    // Return address only (no name), inline with commas.
                    $parts = array_filter( array(
                        $order->get_billing_address_1() ?? '',
                        $order->get_billing_address_2() ?? '',
                        $order->get_billing_city() ?? '',
                        self::format_state_name( $order->get_billing_state() ?? '', $order->get_billing_country() ?? '' ),
                        $order->get_billing_postcode() ?? '',
                        self::format_country_with_code( $order->get_billing_country() ?? '' ),
                    ) );
                    return implode( ', ', $parts );

                case 'billing_address_full':
                    // Full formatted address (includes name, with line breaks).
                    return $order->get_formatted_billing_address() ?? '';

                case 'billing_city':
                    return $order->get_billing_city() ?? '';

                case 'billing_state':
                    return self::format_state_name( $order->get_billing_state() ?? '', $order->get_billing_country() ?? '' );

                case 'billing_postcode':
                    return $order->get_billing_postcode() ?? '';

                case 'billing_country':
                    return self::format_country_with_code( $order->get_billing_country() ?? '' );

                // Shipping.
                case 'shipping_address':
                    // Return address only (no name), inline with commas.
                    $parts = array_filter( array(
                        $order->get_shipping_address_1() ?? '',
                        $order->get_shipping_address_2() ?? '',
                        $order->get_shipping_city() ?? '',
                        self::format_state_name( $order->get_shipping_state() ?? '', $order->get_shipping_country() ?? '' ),
                        $order->get_shipping_postcode() ?? '',
                        self::format_country_with_code( $order->get_shipping_country() ?? '' ),
                    ) );
                    return implode( ', ', $parts );

                case 'shipping_address_full':
                    // Full formatted address (includes name, with line breaks).
                    return $order->get_formatted_shipping_address() ?? '';

                case 'shipping_address_1':
                    return $order->get_shipping_address_1() ?? '';

                case 'shipping_address_2':
                    return $order->get_shipping_address_2() ?? '';

                case 'shipping_city':
                    return $order->get_shipping_city() ?? '';

                case 'shipping_state':
                    return self::format_state_name( $order->get_shipping_state() ?? '', $order->get_shipping_country() ?? '' );

                case 'shipping_postcode':
                    return $order->get_shipping_postcode() ?? '';

                case 'shipping_country':
                    return self::format_country_with_code( $order->get_shipping_country() ?? '' );
            }
        }

        // Company variables (always available).
        switch ( $key ) {
            case 'company_name':
                return isset( $this->settings['company_name'] ) ? $this->settings['company_name'] : '';

            case 'company_address':
                return isset( $this->settings['company_address'] ) ? $this->settings['company_address'] : '';

            case 'company_phone':
                return isset( $this->settings['company_phone'] ) ? $this->settings['company_phone'] : '';

            case 'company_email':
                return isset( $this->settings['company_email'] ) ? $this->settings['company_email'] : '';

            case 'company_tax_id':
                return isset( $this->settings['tax_number'] ) ? $this->settings['tax_number'] : '';

            case 'company_website':
                return home_url();
        }

        // Unknown variable - return empty.
        return '';
    }

    /**
     * Check if text contains any variables.
     *
     * @param string $text Text to check.
     * @return bool True if contains variables.
     */
    /**
     * Format state/county code to full name.
     *
     * WooCommerce stores state codes (e.g. "DJ" for Dolj, "CA" for California).
     * This resolves them to full names.
     *
     * @param string $state_code   State code.
     * @param string $country_code Country code (needed to look up states).
     * @return string Full state name or original code if not found.
     */
    public static function format_state_name( $state_code, $country_code ) {
        if ( empty( $state_code ) || empty( $country_code ) || ! WC()->countries ) {
            return $state_code;
        }

        $states = WC()->countries->get_states( $country_code );

        if ( ! empty( $states ) && isset( $states[ $state_code ] ) ) {
            return $states[ $state_code ];
        }

        return $state_code;
    }

    /**
     * Format country name with code in parentheses.
     *
     * WooCommerce includes the code for some countries (e.g. "United Kingdom (UK)")
     * but not others (e.g. "Romania"). This ensures all countries show the code.
     *
     * @param string $country_code ISO country code.
     * @return string Formatted country name, e.g. "Romania (RO)".
     */
    public static function format_country_with_code( $country_code ) {
        if ( empty( $country_code ) || ! WC()->countries ) {
            return $country_code;
        }

        $name = WC()->countries->countries[ $country_code ] ?? $country_code;

        // If name already has a code in parentheses at the end, return as is.
        if ( preg_match( '/\([A-Z]{2,3}\)\s*$/', $name ) ) {
            return $name;
        }

        return $name . ' (' . $country_code . ')';
    }

    public function has_variables( $text ) {
        if ( empty( $text ) ) {
            return false;
        }

        return (bool) preg_match( '/\{[a-z_]+\}/', $text );
    }
}
