<?php
/**
 * Orders REST endpoint handlers.
 *
 * @package RockyThemes\WPInvoicePro\API
 */

namespace RockyThemes\WPInvoicePro\API;

use RockyThemes\WPInvoicePro\Integration\InvoiceNumberGenerator;
use RockyThemes\WPInvoicePro\Variables\VariableReplacer;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class OrdersEndpoint
 *
 * Hosts the /orders and /orders/{id} REST callbacks that feed the editor
 * and preview modals with real WooCommerce order data. Extracted from
 * RestController.
 */
class OrdersEndpoint {

    /**
     * Get a light list of recent orders for the preview picker.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response
     */
    public function get_orders( $request ) {
        $limit  = $request->get_param( 'limit' ) ?? 10;
        $search = $request->get_param( 'search' ) ?? '';

        $args = array(
            /*
             * 'type' is not optional here. Passing 'status' without it lets
             * refunds into the result set: a refund's status is 'completed'
             * too, and WC_Order_Refund has no get_order_number(), so the very
             * first refund fatals this endpoint and the editor's order picker
             * silently falls back to sample data. Any shop that has issued one
             * refund would hit it.
             */
            'type'    => 'shop_order',
            'limit'   => min( absint( $limit ), 50 ),
            'orderby' => 'date',
            'order'   => 'DESC',
            'status'  => array( 'completed', 'processing', 'on-hold' ),
        );

        if ( $search ) {
            $args['s'] = sanitize_text_field( $search );
        }

        $orders = wc_get_orders( $args );
        $result = array();

        foreach ( $orders as $order ) {
            // Second layer: never call order-only methods on whatever the
            // query hands back. One bad object must not take the list down.
            if ( ! $order instanceof \WC_Order ) {
                continue;
            }

            $result[] = array(
                'id'          => $order->get_id(),
                'number'      => $order->get_order_number(),
                'date'        => $order->get_date_created()->format( 'Y-m-d H:i:s' ),
                'status'      => $order->get_status(),
                'total'       => $order->get_total(),
                'customer'    => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
                'items_count' => $order->get_item_count(),
            );
        }

        return rest_ensure_response( $result );
    }

    /**
     * Get the full data for a single order, matching the PreviewModal
     * SAMPLE_ORDER shape so the React previews can render against either.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function get_order( $request ) {
        $order_id = $request->get_param( 'id' );
        $order    = wc_get_order( $order_id );

        // wc_get_order() resolves refund IDs too, and a refund is not an order:
        // it lacks the getters below. Treat it as not found rather than fatal.
        if ( ! $order instanceof \WC_Order ) {
            return new \WP_Error(
                'order_not_found',
                __( 'Order not found.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 404 )
            );
        }

        // Get order items.
        $items = array();
        foreach ( $order->get_items() as $item ) {
            $product = $item->get_product();

            // Get product image URL.
            $image_url = '';
            if ( $product ) {
                $image_id = $product->get_image_id();
                if ( $image_id ) {
                    $image_url = wp_get_attachment_image_url( $image_id, 'thumbnail' );
                }
            }

            // Get price information.
            $unit_price    = floatval( $order->get_item_subtotal( $item, false, true ) );
            $regular_price = $product ? floatval( $product->get_regular_price() ) : $unit_price;
            $sale_price    = $product && $product->is_on_sale() ? floatval( $product->get_sale_price() ) : null;
            $on_sale       = $product && $product->is_on_sale();

            $items[] = array(
                'name'          => $item->get_name(),
                'sku'           => $product ? $product->get_sku() : '',
                'quantity'      => $item->get_quantity(),
                'price'         => $unit_price,
                'regular_price' => $regular_price,
                'sale_price'    => $sale_price,
                'on_sale'       => $on_sale,
                'total'         => floatval( $item->get_total() ),
                'image'         => $image_url ? $image_url : '',
            );
        }

        // Calculate due date (30 days after creation).
        $date_created = $order->get_date_created();
        $due_date     = '';
        if ( $date_created ) {
            $due_timestamp = $date_created->getTimestamp() + ( 30 * DAY_IN_SECONDS );
            $due_date      = gmdate( 'Y-m-d', $due_timestamp );
        }

        $result = array(
            'id'               => $order->get_id(),
            'number'           => $order->get_order_number(),
            'invoice_number'   => InvoiceNumberGenerator::get_display_number( $order ),
            'date_created'     => $date_created ? $date_created->format( 'Y-m-d' ) : '',
            'date_due'         => $due_date,
            'status'           => $order->get_status(),
            'payment_method'   => $order->get_payment_method_title(),
            'shipping_method'  => $order->get_shipping_method() ?? '',
            'tracking_number'  => $this->get_order_tracking_number( $order ),
            'date_paid'        => $order->get_date_paid() ? $order->get_date_paid()->format( 'Y-m-d' ) : '',
            'transaction_id'   => $order->get_transaction_id() ?? '',
            'customer_note'    => $order->get_customer_note(),
            'customer'         => array(
                'name'      => $order->get_formatted_billing_full_name(),
                'email'     => $order->get_billing_email(),
                'address_1' => $order->get_billing_address_1(),
                'address_2' => $order->get_billing_address_2(),
                'city'      => $order->get_billing_city(),
                'state'     => VariableReplacer::format_state_name( $order->get_billing_state(), $order->get_billing_country() ),
                'postcode'  => $order->get_billing_postcode(),
                'country'   => VariableReplacer::format_country_with_code( $order->get_billing_country() ),
                'phone'     => $order->get_billing_phone(),
            ),
            'billing'          => array(
                'first_name' => $order->get_billing_first_name(),
                'last_name'  => $order->get_billing_last_name(),
                'address_1'  => $order->get_billing_address_1(),
                'address_2'  => $order->get_billing_address_2(),
                'city'       => $order->get_billing_city(),
                'state'      => VariableReplacer::format_state_name( $order->get_billing_state(), $order->get_billing_country() ),
                'postcode'   => $order->get_billing_postcode(),
                'country'    => VariableReplacer::format_country_with_code( $order->get_billing_country() ),
                'email'      => $order->get_billing_email(),
                'phone'      => $order->get_billing_phone(),
            ),
            'shipping_address' => array(
                'first_name' => $order->get_shipping_first_name(),
                'last_name'  => $order->get_shipping_last_name(),
                'address_1'  => $order->get_shipping_address_1(),
                'address_2'  => $order->get_shipping_address_2(),
                'city'       => $order->get_shipping_city(),
                'state'      => VariableReplacer::format_state_name( $order->get_shipping_state(), $order->get_shipping_country() ),
                'postcode'   => $order->get_shipping_postcode(),
                'country'    => VariableReplacer::format_country_with_code( $order->get_shipping_country() ),
            ),
            'items'            => $items,
            'subtotal'         => floatval( $order->get_subtotal() ),
            'discount'         => floatval( $order->get_total_discount() ),
            'shipping'         => floatval( $order->get_shipping_total() ),
            'fees'             => $this->get_total_fees_safe( $order ),
            'tax'              => $this->get_total_tax_safe( $order ),
            'total'            => floatval( $order->get_total() ),
            'currency'         => html_entity_decode( get_woocommerce_currency_symbol( $order->get_currency() ) ),
        );

        return rest_ensure_response( $result );
    }

    /**
     * Get total tax with fallback mechanisms.
     *
     * Handles cases where get_total_tax() returns 0 but tax exists in
     * other places (manual tax edits in WC admin, for example).
     *
     * @param \WC_Order $order WooCommerce order object.
     * @return float
     */
    private function get_total_tax_safe( $order ) {
        $total_tax = floatval( $order->get_total_tax() );

        if ( $total_tax <= 0 ) {
            foreach ( $order->get_items( 'tax' ) as $tax_item ) {
                $total_tax += floatval( $tax_item->get_tax_total() );
                $total_tax += floatval( $tax_item->get_shipping_tax_total() );
            }
        }

        if ( $total_tax <= 0 ) {
            foreach ( $order->get_tax_totals() as $tax_data ) {
                $total_tax += floatval( $tax_data->amount ?? 0 );
            }
        }

        if ( $total_tax <= 0 ) {
            $cart_tax     = floatval( $order->get_cart_tax() );
            $shipping_tax = floatval( $order->get_shipping_tax() );
            if ( $cart_tax > 0 || $shipping_tax > 0 ) {
                $total_tax = $cart_tax + $shipping_tax;
            }
        }

        return max( 0, $total_tax );
    }

    /**
     * Sum the fee line items on an order.
     *
     * @param \WC_Order $order
     * @return float
     */
    private function get_total_fees_safe( $order ) {
        $total_fees = 0;
        foreach ( $order->get_items( 'fee' ) as $fee_item ) {
            $total_fees += floatval( $fee_item->get_total() );
        }
        return max( 0, $total_fees );
    }

    /**
     * Look up the order tracking number from the common shipment-tracking
     * plugins' meta keys.
     *
     * @param \WC_Order $order
     * @return string
     */
    private function get_order_tracking_number( $order ) {
        // WC Shipment Tracking / AST / DHL.
        $tracking_items = $order->get_meta( '_wc_shipment_tracking_items' );
        if ( ! empty( $tracking_items ) && is_array( $tracking_items ) ) {
            return $tracking_items[0]['tracking_number'] ?? '';
        }

        // AfterShip.
        $aftership = $order->get_meta( '_aftership_tracking_number' );
        if ( ! empty( $aftership ) ) {
            return $aftership;
        }

        // YITH Order Tracking.
        $yith = $order->get_meta( 'ywot_tracking_code' );
        if ( ! empty( $yith ) ) {
            return $yith;
        }

        // WC Shipping Tracking.
        $wcst = $order->get_meta( '_wcst_order_trackno' );
        if ( ! empty( $wcst ) ) {
            return $wcst;
        }

        return '';
    }
}
