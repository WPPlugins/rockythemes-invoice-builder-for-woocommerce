<?php
/**
 * Variable Registry.
 *
 * Defines all available variables that can be used in templates.
 *
 * @package WPInvoicePro
 */

namespace RockyThemes\WPInvoicePro\Variables;

defined( 'ABSPATH' ) || exit;

/**
 * VariableRegistry class.
 */
class VariableRegistry {

    /**
     * Single instance.
     *
     * @var VariableRegistry
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @return VariableRegistry
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get all variables grouped by category.
     *
     * @param string|null $type Template type, reserved for type-specific groups.
     * @return array
     */
    public function get_all( $type = null ) {
        $groups = array(
            'order'    => array(
                'label'     => __( 'Order', 'rockythemes-invoice-builder-for-woocommerce' ),
                'variables' => array(
                    array(
                        'key'   => '{order_id}',
                        'label' => __( 'Order Number', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{order_date}',
                        'label' => __( 'Order Date', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{order_status}',
                        'label' => __( 'Order Status', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{order_total}',
                        'label' => __( 'Order Total', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{payment_method}',
                        'label' => __( 'Payment Method', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{order_notes}',
                        'label' => __( 'Customer Note', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                ),
            ),
            'customer' => array(
                'label'     => __( 'Customer', 'rockythemes-invoice-builder-for-woocommerce' ),
                'variables' => array(
                    array(
                        'key'   => '{customer_name}',
                        'label' => __( 'Customer Full Name', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{customer_first_name}',
                        'label' => __( 'Customer First Name', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{customer_last_name}',
                        'label' => __( 'Customer Last Name', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{customer_email}',
                        'label' => __( 'Customer Email', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{customer_phone}',
                        'label' => __( 'Customer Phone', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                ),
            ),
            'billing'  => array(
                'label'     => __( 'Billing Address', 'rockythemes-invoice-builder-for-woocommerce' ),
                'variables' => array(
                    array(
                        'key'   => '{billing_address}',
                        'label' => __( 'Full Billing Address', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{billing_city}',
                        'label' => __( 'Billing City', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{billing_state}',
                        'label' => __( 'Billing State/Province', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{billing_postcode}',
                        'label' => __( 'Billing Postcode', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{billing_country}',
                        'label' => __( 'Billing Country', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                ),
            ),
            'shipping' => array(
                'label'     => __( 'Shipping Address', 'rockythemes-invoice-builder-for-woocommerce' ),
                'variables' => array(
                    array(
                        'key'   => '{shipping_address}',
                        'label' => __( 'Full Shipping Address', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{shipping_address_1}',
                        'label' => __( 'Shipping Address Line 1', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{shipping_address_2}',
                        'label' => __( 'Shipping Address Line 2', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{shipping_city}',
                        'label' => __( 'Shipping City', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{shipping_state}',
                        'label' => __( 'Shipping State/Province', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{shipping_postcode}',
                        'label' => __( 'Shipping Postcode', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{shipping_country}',
                        'label' => __( 'Shipping Country', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                ),
            ),
            'company'  => array(
                'label'     => __( 'Company', 'rockythemes-invoice-builder-for-woocommerce' ),
                'variables' => array(
                    array(
                        'key'   => '{company_name}',
                        'label' => __( 'Company Name', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{company_address}',
                        'label' => __( 'Company Address', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{company_phone}',
                        'label' => __( 'Company Phone', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{company_email}',
                        'label' => __( 'Company Email', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{company_tax_id}',
                        'label' => __( 'Company Tax ID', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                    array(
                        'key'   => '{company_website}',
                        'label' => __( 'Company Website', 'rockythemes-invoice-builder-for-woocommerce' ),
                    ),
                ),
            ),
        );

        return $groups;
    }

    /**
     * Get flat list of all variable keys.
     *
     * @return array
     */
    public function get_all_keys() {
        $keys       = array();
        $categories = $this->get_all();

        foreach ( $categories as $category ) {
            foreach ( $category['variables'] as $variable ) {
                $keys[] = $variable['key'];
            }
        }

        return $keys;
    }
}
