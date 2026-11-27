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
 * REST callbacks that feed the editor and preview modals with real order data.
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
            // Without 'type' the query also returns refunds, which have no get_order_number().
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
            // Skip non-orders so one bad object cannot take the list down.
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
     * Get one order in the PreviewModal SAMPLE_ORDER shape.
     *
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response|\WP_Error
     */
    public function get_order( $request ) {
        $order_id = $request->get_param( 'id' );
        $order    = wc_get_order( $order_id );

        // wc_get_order() also resolves refund IDs, and a refund lacks the getters used below.
        if ( ! $order instanceof \WC_Order ) {
            return new \WP_Error(
                'order_not_found',
                __( 'Order not found.', 'rockythemes-invoice-builder-for-woocommerce' ),
                array( 'status' => 404 )
            );
        }

        $items = array();
        foreach ( $order->get_items() as $item ) {
            if ( ! $item instanceof \WC_Order_Item_Product ) {
                continue;
            }
            $product = $item->get_product();

            $image_url = '';
            if ( $product ) {
                $image_id = $product->get_image_id();
                if ( $image_id ) {
                    $image_url = wp_get_attachment_image_url( $image_id, 'thumbnail' );
                }
            }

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
            'currency'         => html_entity_decode( get_woocommerce_currency_symbol( $order->get_currency() ), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 ),
        );

        return rest_ensure_response( $result );
    }

    /**
     * Order tax total, with fallbacks for when get_total_tax() returns 0.
     *
     * @param \WC_Order $order WooCommerce order object.
     * @return float
     */
    private function get_total_tax_safe( $order ) {
        $total_tax = floatval( $order->get_total_tax() );

        if ( $total_tax <= 0 ) {
            foreach ( $order->get_items( 'tax' ) as $tax_item ) {
                if ( ! $tax_item instanceof \WC_Order_Item_Tax ) {
                    continue;
                }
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
            if ( ! $fee_item instanceof \WC_Order_Item_Fee ) {
                continue;
            }
            $total_fees += floatval( $fee_item->get_total() );
        }
        return max( 0, $total_fees );
    }

    /**
     * Tracking number from the common shipment-tracking plugins' meta keys.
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
