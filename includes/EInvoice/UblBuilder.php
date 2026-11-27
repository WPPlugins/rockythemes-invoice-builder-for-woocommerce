<?php
/**
 * UBL 2.1 e-invoice (EN 16931, Peppol BIS Billing 3.0) for an order or a refund.
 *
 * @package RockyThemes\WPInvoicePro\EInvoice
 */

namespace RockyThemes\WPInvoicePro\EInvoice;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Builds the XML from WooCommerce data. No template is involved.
 */
class UblBuilder {

    const CUSTOMIZATION = 'urn:cen.eu:en16931:2017#compliant#urn:fdc:peppol.eu:2017:poacc:billing:3.0';
    const PROFILE       = 'urn:fdc:peppol.eu:2017:poacc:billing:01:1.0';
    const EN16931       = 'urn:cen.eu:en16931:2017';

    /**
     * Peppol electronic address schemes for a VAT number, by country.
     *
     * @var string[]
     */
    const VAT_SCHEMES = array(
        'AD' => '9922', 'AL' => '9923', 'AT' => '9914', 'BA' => '9924', 'BE' => '9925', 'BG' => '9926', 'CH' => '9927', 'CY' => '9928',
        'CZ' => '9929', 'DE' => '9930', 'EE' => '9931', 'ES' => '9920', 'FR' => '9957', 'GB' => '9932', 'GR' => '9933', 'HR' => '9934',
        'HU' => '9910', 'IE' => '9935', 'IT' => '0211', 'LI' => '9936', 'LT' => '9937', 'LU' => '9938', 'LV' => '9939', 'MC' => '9940',
        'ME' => '9941', 'MK' => '9942', 'MT' => '9943', 'NL' => '9944', 'PL' => '9945', 'PT' => '9946', 'RO' => '9947', 'RS' => '9948',
        'SI' => '9949', 'SK' => '9950', 'SM' => '9951', 'TR' => '9952', 'VA' => '9953',
    );

    /**
     * EU member states, for the reverse charge test.
     *
     * @var string[]
     */
    const EU = array( 'AT', 'BE', 'BG', 'CY', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'HU', 'IE', 'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK' );

    /**
     * Document currency.
     *
     * @var string
     */
    private $currency = '';

    /**
     * Problems found while building, for the log.
     *
     * @var string[]
     */
    private $warnings = array();

    /**
     * Invoice XML for an order.
     *
     * @param \WC_Order $order    Order.
     * @param array     $settings Plugin settings.
     * @return string
     */
    public function invoice( \WC_Order $order, array $settings ) {
        $number = (string) $order->get_meta( '_wpinvoice_number' );
        $date   = (string) $order->get_meta( '_wpinvoice_date' );

        return $this->document(
            array(
                'root'     => 'Invoice',
                'type'     => '380',
                'number'   => '' !== $number ? $number : (string) $order->get_order_number(),
                'date'     => $this->day( $date ? strtotime( $date ) : null, $order->get_date_created() ),
                'order'    => $order,
                'source'   => $order,
                'sign'     => 1,
                'prepaid'  => $order->is_paid(),
                'corrects' => '',
                'note'     => (string) $order->get_customer_note(),
            ),
            $settings
        );
    }

    /**
     * What the last build could not get right.
     *
     * @return string[]
     */
    public function warnings() {
        return $this->warnings;
    }

    /**
     * The VAT number the buyer gave at checkout, from the plugins that collect one.
     *
     * @param \WC_Order $order Order.
     * @return string
     */
    public static function buyer_vat( \WC_Order $order ) {
        $keys = apply_filters(
            'wpinvoice_pro_buyer_vat_meta_keys',
            array(
                '_billing_vat_number',
                '_vat_number',
                '_billing_vat_id',
                '_billing_vat',
                'billing_vat',
                'yweu_billing_vat',
                'vat_number',
                'VAT Number',
                '_eu_vat_evidence',
                '_billing_eu_vat_number',
                '_billing_eu_vat',
                '_billing_dic',
                '_billing_btw_nummer',
                '_billing_nif',
                '_billing_cif',
            )
        );

        foreach ( (array) $keys as $key ) {
            $value = $order->get_meta( $key );
            if ( is_array( $value ) ) {
                $value = $value['exemption']['vat_number'] ?? '';
            }
            if ( is_string( $value ) && '' !== trim( $value ) ) {
                return strtoupper( preg_replace( '/[\s.\-]/', '', $value ) );
            }
        }

        return '';
    }

    /**
     * Build one document.
     *
     * @param array $doc      What differs between an invoice and a credit note.
     * @param array $settings Plugin settings.
     * @return string
     */
    private function document( array $doc, array $settings ) {
        $this->warnings = array();
        $order          = $doc['order'];
        $this->currency = $order->get_currency();

        $seller    = $this->seller( $settings );
        $buyer     = $this->buyer( $order );
        $reverse   = '' !== $buyer['vat'] && '' !== $seller['vat'] && $buyer['country'] !== $seller['country']
            && in_array( $buyer['country'], self::EU, true ) && in_array( $seller['country'], self::EU, true );
        $rates     = $this->rates( $order );
        $lines     = $this->lines( $doc['source'], $doc['sign'], $rates, $seller, $reverse );
        $extras    = $this->extras( $doc['source'], $doc['sign'], $rates, $seller, $reverse );
        $line_name = 'Invoice' === $doc['root'] ? 'InvoiceLine' : 'CreditNoteLine';
        $quantity  = 'Invoice' === $doc['root'] ? 'InvoicedQuantity' : 'CreditedQuantity';

        // A refund of an amount only, with no items ticked.
        if ( ! $lines && ! $extras ) {
            $gross = abs( (float) $doc['source']->get_total() );
            $tax   = abs( (float) $doc['source']->get_total_tax() );
            // WooCommerce stores no tax for such a refund, so the order's own rate splits the amount.
            if ( 0.0 === $tax && (float) $order->get_total_tax() > 0 ) {
                $order_net = (float) $order->get_total() - (float) $order->get_total_tax();
                $percent   = 1 === count( $rates ) ? (float) reset( $rates ) : round( (float) $order->get_total_tax() / max( 0.01, $order_net ) * 100, 2 );
                $tax       = $this->money( $gross - $gross / ( 1 + $percent / 100 ) );
                if ( count( $rates ) > 1 ) {
                    $this->warnings[] = 'A refund of an amount only, on an order with several tax rates: the tax is an average.';
                }
            }
            $net     = $gross - $tax;
            $percent = isset( $percent ) ? $percent : ( $net > 0 ? round( $tax / $net * 100, 2 ) : 0.0 );
            $lines[] = array(
                'name'  => '' !== $doc['note'] ? $doc['note'] : __( 'Refund', 'rockythemes-invoice-builder-for-woocommerce' ),
                'sku'   => '',
                'qty'   => 1,
                'net'   => $this->money( $net ),
                'tax'   => $this->money( $tax ),
                'group' => $this->category( $percent, $tax, $seller, $reverse ),
            );
        }

        $groups = array();
        foreach ( array_merge( $lines, $extras ) as $part ) {
            $key = $part['group']['id'] . '|' . $part['group']['percent'];
            if ( ! isset( $groups[ $key ] ) ) {
                $groups[ $key ] = array( 'group' => $part['group'], 'net' => 0.0, 'tax' => 0.0 );
            }
            $sign                    = ( isset( $part['charge'] ) && ! $part['charge'] ) ? -1 : 1;
            $groups[ $key ]['net'] += $sign * $part['net'];
            $groups[ $key ]['tax'] += $sign * $part['tax'];
        }

        $line_total = 0.0;
        foreach ( $lines as $line ) {
            $line_total += $line['net'];
        }
        $charges    = 0.0;
        $allowances = 0.0;
        foreach ( $extras as $extra ) {
            if ( $extra['charge'] ) {
                $charges += $extra['net'];
            } else {
                $allowances += $extra['net'];
            }
        }
        $tax_total = 0.0;
        foreach ( $groups as $group ) {
            $tax_total += $this->money( $group['tax'] );
        }

        $exclusive = $this->money( $line_total + $charges - $allowances );
        $inclusive = $this->money( $exclusive + $tax_total );
        $total     = $this->money( abs( (float) $doc['source']->get_total() ) );
        $rounding  = $this->money( $total - $inclusive );
        $prepaid   = $doc['prepaid'] ? $total : 0.0;
        $payable   = $this->money( $total - $prepaid );

        if ( abs( $rounding ) > 0.05 ) {
            $this->warnings[] = sprintf( 'The lines add up to %s but the order total is %s.', $inclusive, $total );
        }
        if ( '' === $seller['vat'] && '' === $seller['legal'] ) {
            $this->warnings[] = 'EN 16931 needs a Tax ID / VAT Number or a Company Registration Number for the seller; both are empty.';
        }
        if ( '' === $seller['vat'] && $tax_total > 0 ) {
            $this->warnings[] = 'The order has tax but Company Details has no Tax ID / VAT Number.';
        }

        $ns = 'urn:oasis:names:specification:ubl:schema:xsd:';
        $w  = new \XMLWriter();
        $w->openMemory();
        $w->setIndent( true );
        $w->setIndentString( '  ' );
        $w->startDocument( '1.0', 'UTF-8' );
        $w->startElement( $doc['root'] );
        $w->writeAttribute( 'xmlns', $ns . $doc['root'] . '-2' );
        $w->writeAttribute( 'xmlns:cac', $ns . 'CommonAggregateComponents-2' );
        $w->writeAttribute( 'xmlns:cbc', $ns . 'CommonBasicComponents-2' );

        if ( 'EM' !== $seller['scheme'] && 'EM' !== $buyer['scheme'] ) {
            $w->writeElement( 'cbc:CustomizationID', self::CUSTOMIZATION );
            $w->writeElement( 'cbc:ProfileID', self::PROFILE );
        } else {
            // An email address is not a Peppol address, so the file is a plain EN 16931 invoice.
            $w->writeElement( 'cbc:CustomizationID', self::EN16931 );
        }
        $w->writeElement( 'cbc:ID', $doc['number'] );
        $w->writeElement( 'cbc:IssueDate', $doc['date'] );
        if ( 'Invoice' === $doc['root'] ) {
            if ( $payable > 0 ) {
                $w->writeElement( 'cbc:DueDate', $doc['date'] );
            }
            $w->writeElement( 'cbc:InvoiceTypeCode', $doc['type'] );
        } else {
            $w->writeElement( 'cbc:CreditNoteTypeCode', $doc['type'] );
        }
        if ( '' !== trim( $doc['note'] ) ) {
            $w->writeElement( 'cbc:Note', $this->text( $doc['note'] ) );
        }
        $w->writeElement( 'cbc:DocumentCurrencyCode', $this->currency );
        // The shop's order number is the seller's reference; the buyer's purchase order is unknown.
        $w->startElement( 'cac:OrderReference' );
        $w->writeElement( 'cbc:ID', 'NA' );
        $w->writeElement( 'cbc:SalesOrderID', (string) $order->get_order_number() );
        $w->endElement();
        if ( '' !== $doc['corrects'] ) {
            $w->startElement( 'cac:BillingReference' );
            $w->startElement( 'cac:InvoiceDocumentReference' );
            $w->writeElement( 'cbc:ID', $doc['corrects'] );
            $w->endElement();
            $w->endElement();
        }

        $this->party( $w, 'cac:AccountingSupplierParty', $seller );
        $this->party( $w, 'cac:AccountingCustomerParty', $buyer );

        if ( $order->has_shipping_address() ) {
            $w->startElement( 'cac:Delivery' );
            $w->startElement( 'cac:DeliveryLocation' );
            $this->address(
                $w,
                'cac:Address',
                array(
                    'street'   => $order->get_shipping_address_1(),
                    'street2'  => $order->get_shipping_address_2(),
                    'city'     => $order->get_shipping_city(),
                    'postcode' => $order->get_shipping_postcode(),
                    'state'    => $order->get_shipping_state(),
                    'country'  => $order->get_shipping_country() ? $order->get_shipping_country() : $buyer['country'],
                )
            );
            $w->endElement();
            $w->endElement();
        }

        $means = $this->payment_means( $order, $settings );
        $w->startElement( 'cac:PaymentMeans' );
        $w->startElement( 'cbc:PaymentMeansCode' );
        if ( '' !== $means['name'] ) {
            $w->writeAttribute( 'name', $means['name'] );
        }
        $w->text( $means['code'] );
        $w->endElement();
        $w->writeElement( 'cbc:PaymentID', $doc['number'] );
        if ( '' !== $means['iban'] ) {
            $w->startElement( 'cac:PayeeFinancialAccount' );
            $w->writeElement( 'cbc:ID', $means['iban'] );
            if ( '' !== $means['bic'] ) {
                $w->startElement( 'cac:FinancialInstitutionBranch' );
                $w->writeElement( 'cbc:ID', $means['bic'] );
                $w->endElement();
            }
            $w->endElement();
        }
        $w->endElement();

        foreach ( $extras as $extra ) {
            $w->startElement( 'cac:AllowanceCharge' );
            $w->writeElement( 'cbc:ChargeIndicator', $extra['charge'] ? 'true' : 'false' );
            $w->writeElement( 'cbc:AllowanceChargeReason', $this->text( $extra['name'] ) );
            $this->amount( $w, 'cbc:Amount', $extra['net'] );
            $this->tax_category( $w, 'cac:TaxCategory', $extra['group'], false );
            $w->endElement();
        }

        $w->startElement( 'cac:TaxTotal' );
        $this->amount( $w, 'cbc:TaxAmount', $tax_total );
        foreach ( $groups as $group ) {
            $w->startElement( 'cac:TaxSubtotal' );
            $this->amount( $w, 'cbc:TaxableAmount', $group['net'] );
            $this->amount( $w, 'cbc:TaxAmount', $group['tax'] );
            $this->tax_category( $w, 'cac:TaxCategory', $group['group'], true );
            $w->endElement();
        }
        $w->endElement();

        $w->startElement( 'cac:LegalMonetaryTotal' );
        $this->amount( $w, 'cbc:LineExtensionAmount', $line_total );
        $this->amount( $w, 'cbc:TaxExclusiveAmount', $exclusive );
        $this->amount( $w, 'cbc:TaxInclusiveAmount', $inclusive );
        if ( $allowances > 0 ) {
            $this->amount( $w, 'cbc:AllowanceTotalAmount', $allowances );
        }
        if ( $charges > 0 ) {
            $this->amount( $w, 'cbc:ChargeTotalAmount', $charges );
        }
        if ( $prepaid > 0 ) {
            $this->amount( $w, 'cbc:PrepaidAmount', $prepaid );
        }
        if ( 0.0 !== $rounding ) {
            $this->amount( $w, 'cbc:PayableRoundingAmount', $rounding );
        }
        $this->amount( $w, 'cbc:PayableAmount', $payable );
        $w->endElement();

        foreach ( $lines as $index => $line ) {
            $w->startElement( 'cac:' . $line_name );
            $w->writeElement( 'cbc:ID', (string) ( $index + 1 ) );
            $w->startElement( 'cbc:' . $quantity );
            $w->writeAttribute( 'unitCode', 'C62' );
            $w->text( $this->number( $line['qty'], 4 ) );
            $w->endElement();
            $this->amount( $w, 'cbc:LineExtensionAmount', $line['net'] );
            $w->startElement( 'cac:Item' );
            $w->writeElement( 'cbc:Name', $this->text( $line['name'] ) );
            if ( '' !== $line['sku'] ) {
                $w->startElement( 'cac:SellersItemIdentification' );
                $w->writeElement( 'cbc:ID', $line['sku'] );
                $w->endElement();
            }
            $this->tax_category( $w, 'cac:ClassifiedTaxCategory', $line['group'], false );
            $w->endElement();
            $w->startElement( 'cac:Price' );
            $w->startElement( 'cbc:PriceAmount' );
            $w->writeAttribute( 'currencyID', $this->currency );
            $w->text( $this->number( $line['qty'] ? $line['net'] / $line['qty'] : $line['net'], 6 ) );
            $w->endElement();
            $w->endElement();
            $w->endElement();
        }

        $w->endElement();
        $w->endDocument();

        return $w->outputMemory();
    }

    /**
     * The store, as the seller.
     *
     * @param array $settings Plugin settings.
     * @return array
     */
    private function seller( array $settings ) {
        $countries = WC()->countries;
        $name      = trim( (string) ( $settings['company_name'] ?? '' ) );
        $email     = trim( (string) ( $settings['company_email'] ?? '' ) );
        $country   = $countries->get_base_country();
        $vat       = $this->vat_id( (string) ( $settings['company_tax_id'] ?? '' ), $country );
        $scheme    = trim( (string) ( $settings['einvoice_endpoint_scheme'] ?? '' ) );
        $endpoint  = trim( (string) ( $settings['einvoice_endpoint_id'] ?? '' ) );

        if ( '' === $email ) {
            $email = (string) get_option( 'admin_email' );
        }
        if ( '' === $scheme || '' === $endpoint ) {
            list( $scheme, $endpoint ) = $this->endpoint( $vat, $country, $email );
        }

        return array(
            'name'     => '' !== $name ? $name : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
            'vat'      => $vat,
            'legal'    => trim( (string) ( $settings['einvoice_legal_id'] ?? '' ) ),
            'scheme'   => $scheme,
            'endpoint' => $endpoint,
            'street'   => $countries->get_base_address(),
            'street2'  => $countries->get_base_address_2(),
            'city'     => $countries->get_base_city(),
            'postcode' => $countries->get_base_postcode(),
            'state'    => $countries->get_base_state(),
            'country'  => $country,
            'email'    => $email,
            'phone'    => trim( (string) ( $settings['company_phone'] ?? '' ) ),
            'contact'  => '',
        );
    }

    /**
     * The customer, as the buyer.
     *
     * @param \WC_Order $order Order.
     * @return array
     */
    private function buyer( \WC_Order $order ) {
        $person  = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
        $company = trim( $order->get_billing_company() );
        $email   = $order->get_billing_email();
        $country = $order->get_billing_country() ? $order->get_billing_country() : WC()->countries->get_base_country();
        $vat     = $this->vat_id( self::buyer_vat( $order ), $country );

        list( $scheme, $endpoint ) = $this->endpoint( $vat, $country, $email );

        return array(
            'name'     => '' !== $company ? $company : $person,
            'vat'      => $vat,
            'legal'    => '',
            'scheme'   => $scheme,
            'endpoint' => $endpoint,
            'street'   => $order->get_billing_address_1(),
            'street2'  => $order->get_billing_address_2(),
            'city'     => $order->get_billing_city(),
            'postcode' => $order->get_billing_postcode(),
            'state'    => $order->get_billing_state(),
            'country'  => $country,
            'email'    => $email,
            'phone'    => $order->get_billing_phone(),
            'contact'  => '' !== $company ? $person : '',
        );
    }

    /**
     * A VAT number with its country prefix, as EN 16931 wants it.
     *
     * @param string $value   Number as typed.
     * @param string $country Country of the party.
     * @return string
     */
    private function vat_id( $value, $country ) {
        $vat = strtoupper( preg_replace( '/[\s.\-]/', '', (string) $value ) );
        if ( '' === $vat || preg_match( '/^[A-Z]{2}/', $vat ) ) {
            return $vat;
        }

        // Greece uses EL in VAT numbers.
        return ( 'GR' === $country ? 'EL' : $country ) . $vat;
    }

    /**
     * Electronic address of a party: its VAT number where Peppol has a scheme for the country, else its email.
     *
     * @param string $vat     VAT number.
     * @param string $country Country.
     * @param string $email   Email.
     * @return array Scheme code and identifier.
     */
    private function endpoint( $vat, $country, $email ) {
        if ( '' !== $vat && isset( self::VAT_SCHEMES[ $country ] ) ) {
            return array( self::VAT_SCHEMES[ $country ], $vat );
        }

        return array( 'EM', $email );
    }

    /**
     * Tax rate percentages of the order, by rate id.
     *
     * @param \WC_Order $order Order.
     * @return array
     */
    private function rates( \WC_Order $order ) {
        $rates = array();
        foreach ( $order->get_items( 'tax' ) as $tax ) {
            $rates[ (int) $tax->get_rate_id() ] = (float) $tax->get_rate_percent();
        }

        return $rates;
    }

    /**
     * Product lines.
     *
     * @param \WC_Order|\WC_Order_Refund $source  Order or refund.
     * @param int                        $sign    1 for an order, -1 for a refund (its amounts are negative).
     * @param array                      $rates   Rate percentages by id.
     * @param array                      $seller  Seller.
     * @param bool                       $reverse Reverse charge applies.
     * @return array
     */
    private function lines( $source, $sign, array $rates, array $seller, $reverse ) {
        $lines = array();
        foreach ( $source->get_items( 'line_item' ) as $item ) {
            $net = $sign * (float) $item->get_total();
            $qty = abs( (float) $item->get_quantity() );
            if ( 0.0 === $qty && 0.0 === $net ) {
                continue;
            }
            $tax     = $sign * (float) $item->get_total_tax();
            $product = $item->get_product();
            $lines[] = array(
                'name'  => $item->get_name(),
                'sku'   => $product ? (string) $product->get_sku() : '',
                'qty'   => $qty > 0 ? $qty : 1,
                'net'   => $this->money( $net ),
                'tax'   => $this->money( $tax ),
                'group' => $this->category( $this->percent( $item, $rates, $net, $tax ), $tax, $seller, $reverse ),
            );
        }

        return $lines;
    }

    /**
     * Shipping and fees, as document level charges and allowances.
     *
     * @param \WC_Order|\WC_Order_Refund $source  Order or refund.
     * @param int                        $sign    1 for an order, -1 for a refund.
     * @param array                      $rates   Rate percentages by id.
     * @param array                      $seller  Seller.
     * @param bool                       $reverse Reverse charge applies.
     * @return array
     */
    private function extras( $source, $sign, array $rates, array $seller, $reverse ) {
        $extras = array();
        foreach ( array( 'shipping', 'fee' ) as $type ) {
            foreach ( $source->get_items( $type ) as $item ) {
                $net = $sign * (float) $item->get_total();
                $tax = $sign * (float) $item->get_total_tax();
                if ( 0.0 === $this->money( $net ) ) {
                    continue;
                }
                $extras[] = array(
                    'name'   => 'shipping' === $type ? sprintf( '%s: %s', __( 'Shipping', 'rockythemes-invoice-builder-for-woocommerce' ), $item->get_name() ) : $item->get_name(),
                    'charge' => $net > 0,
                    'net'    => $this->money( abs( $net ) ),
                    'tax'    => $this->money( abs( $tax ) ),
                    'group'  => $this->category( $this->percent( $item, $rates, $net, $tax ), $tax, $seller, $reverse ),
                );
            }
        }

        return $extras;
    }

    /**
     * Tax percentage of one item: from its rates, else worked out from the amounts.
     *
     * @param \WC_Order_Item $item  Item.
     * @param array          $rates Rate percentages by id.
     * @param float          $net   Net amount.
     * @param float          $tax   Tax amount.
     * @return float
     */
    private function percent( $item, array $rates, $net, $tax ) {
        $percent = 0.0;
        $found   = false;
        $taxes   = $item->get_taxes();
        foreach ( (array) ( $taxes['total'] ?? array() ) as $rate_id => $amount ) {
            if ( '' !== $amount && 0.0 !== (float) $amount && isset( $rates[ (int) $rate_id ] ) ) {
                $percent += $rates[ (int) $rate_id ];
                $found    = true;
            }
        }
        if ( $found ) {
            return round( $percent, 4 );
        }

        return ( 0.0 !== (float) $net && 0.0 !== (float) $tax ) ? round( abs( $tax / $net ) * 100, 2 ) : 0.0;
    }

    /**
     * VAT category of an amount.
     *
     * @param float $percent Rate.
     * @param float $tax     Tax amount.
     * @param array $seller  Seller.
     * @param bool  $reverse Reverse charge applies.
     * @return array
     */
    private function category( $percent, $tax, array $seller, $reverse ) {
        if ( 0.0 !== (float) $tax && $percent > 0 ) {
            return array( 'id' => 'S', 'percent' => $this->number( $percent, 2 ), 'reason' => '' );
        }
        if ( '' === $seller['vat'] ) {
            return array( 'id' => 'O', 'percent' => '', 'reason' => 'Not subject to VAT' );
        }
        if ( $reverse ) {
            return array( 'id' => 'AE', 'percent' => '0', 'reason' => 'Reverse charge' );
        }

        return array( 'id' => 'Z', 'percent' => '0', 'reason' => '' );
    }

    /**
     * Payment means of the order.
     *
     * @param \WC_Order $order    Order.
     * @param array     $settings Plugin settings.
     * @return array
     */
    private function payment_means( \WC_Order $order, array $settings ) {
        $method = (string) $order->get_payment_method();
        $iban   = strtoupper( preg_replace( '/\s/', '', (string) ( $settings['einvoice_iban'] ?? '' ) ) );
        $means  = array(
            'code' => 'ZZZ',
            'name' => (string) $order->get_payment_method_title(),
            'iban' => '',
            'bic'  => '',
        );

        if ( 'bacs' === $method ) {
            $bic      = strtoupper( trim( (string) ( $settings['einvoice_bic'] ?? '' ) ) );
            $accounts = (array) get_option( 'woocommerce_bacs_accounts', array() );
            $account  = $accounts ? (array) reset( $accounts ) : array();
            if ( '' === $iban ) {
                // The account WooCommerce shows the customer for a bank transfer.
                $iban = strtoupper( preg_replace( '/\s/', '', (string) ( ! empty( $account['iban'] ) ? $account['iban'] : ( $account['account_number'] ?? '' ) ) ) );
                $bic  = '' !== $bic ? $bic : strtoupper( trim( (string) ( $account['bic'] ?? '' ) ) );
            }
            // A credit transfer without an account number is not valid, so the code stays general.
            if ( '' !== $iban ) {
                $means['code'] = '30';
                $means['iban'] = $iban;
                $means['bic']  = $bic;
            }
        } elseif ( 'cod' === $method ) {
            $means['code'] = '10';
        } elseif ( 'cheque' === $method ) {
            $means['code'] = '20';
        } elseif ( preg_match( '/stripe|card|braintree|square|mollie|adyen|authorize|woocommerce_payments|ppcp-credit/', $method ) ) {
            $means['code'] = '48';
        }

        return $means;
    }

    /**
     * Write a party.
     *
     * @param \XMLWriter $w     Writer.
     * @param string     $role  Wrapper element.
     * @param array      $party Party data.
     * @return void
     */
    private function party( \XMLWriter $w, $role, array $party ) {
        $w->startElement( $role );
        $w->startElement( 'cac:Party' );
        if ( '' !== $party['endpoint'] ) {
            $w->startElement( 'cbc:EndpointID' );
            $w->writeAttribute( 'schemeID', $party['scheme'] );
            $w->text( $party['endpoint'] );
            $w->endElement();
        }
        $w->startElement( 'cac:PartyName' );
        $w->writeElement( 'cbc:Name', $this->text( $party['name'] ) );
        $w->endElement();
        $this->address( $w, 'cac:PostalAddress', $party );
        if ( '' !== $party['vat'] ) {
            $w->startElement( 'cac:PartyTaxScheme' );
            $w->writeElement( 'cbc:CompanyID', $party['vat'] );
            $w->startElement( 'cac:TaxScheme' );
            $w->writeElement( 'cbc:ID', 'VAT' );
            $w->endElement();
            $w->endElement();
        }
        $w->startElement( 'cac:PartyLegalEntity' );
        $w->writeElement( 'cbc:RegistrationName', $this->text( $party['name'] ) );
        if ( '' !== $party['legal'] ) {
            $w->writeElement( 'cbc:CompanyID', $party['legal'] );
        }
        $w->endElement();
        if ( '' !== $party['contact'] || '' !== $party['phone'] || '' !== $party['email'] ) {
            $w->startElement( 'cac:Contact' );
            if ( '' !== $party['contact'] ) {
                $w->writeElement( 'cbc:Name', $this->text( $party['contact'] ) );
            }
            if ( '' !== $party['phone'] ) {
                $w->writeElement( 'cbc:Telephone', $party['phone'] );
            }
            if ( '' !== $party['email'] ) {
                $w->writeElement( 'cbc:ElectronicMail', $party['email'] );
            }
            $w->endElement();
        }
        $w->endElement();
        $w->endElement();
    }

    /**
     * Write an address.
     *
     * @param \XMLWriter $w       Writer.
     * @param string     $element Element name.
     * @param array      $address Address parts.
     * @return void
     */
    private function address( \XMLWriter $w, $element, array $address ) {
        $w->startElement( $element );
        foreach ( array( 'street' => 'cbc:StreetName', 'street2' => 'cbc:AdditionalStreetName', 'city' => 'cbc:CityName', 'postcode' => 'cbc:PostalZone', 'state' => 'cbc:CountrySubentity' ) as $key => $name ) {
            if ( '' !== trim( (string) $address[ $key ] ) ) {
                $w->writeElement( $name, $this->text( $address[ $key ] ) );
            }
        }
        $w->startElement( 'cac:Country' );
        $w->writeElement( 'cbc:IdentificationCode', $address['country'] );
        $w->endElement();
        $w->endElement();
    }

    /**
     * Write a tax category.
     *
     * @param \XMLWriter $w       Writer.
     * @param string     $element Element name.
     * @param array      $group   Category id, percent and reason.
     * @param bool       $reason  Whether the exemption reason belongs here.
     * @return void
     */
    private function tax_category( \XMLWriter $w, $element, array $group, $reason ) {
        $w->startElement( $element );
        $w->writeElement( 'cbc:ID', $group['id'] );
        if ( '' !== $group['percent'] ) {
            $w->writeElement( 'cbc:Percent', $group['percent'] );
        }
        if ( $reason && '' !== $group['reason'] ) {
            $w->writeElement( 'cbc:TaxExemptionReason', $group['reason'] );
        }
        $w->startElement( 'cac:TaxScheme' );
        $w->writeElement( 'cbc:ID', 'VAT' );
        $w->endElement();
        $w->endElement();
    }

    /**
     * Write an amount with its currency.
     *
     * @param \XMLWriter $w       Writer.
     * @param string     $element Element name.
     * @param float      $value   Amount.
     * @return void
     */
    private function amount( \XMLWriter $w, $element, $value ) {
        $w->startElement( $element );
        $w->writeAttribute( 'currencyID', $this->currency );
        $w->text( number_format( $this->money( $value ), 2, '.', '' ) );
        $w->endElement();
    }

    /**
     * Round to cents.
     *
     * @param float $value Amount.
     * @return float
     */
    private function money( $value ) {
        $rounded = round( (float) $value, 2 );

        return 0.0 === $rounded ? 0.0 : $rounded;
    }

    /**
     * A number without trailing zeros.
     *
     * @param float $value    Number.
     * @param int   $decimals Most decimals kept.
     * @return string
     */
    private function number( $value, $decimals ) {
        $text = number_format( (float) $value, $decimals, '.', '' );

        return false !== strpos( $text, '.' ) ? rtrim( rtrim( $text, '0' ), '.' ) : $text;
    }

    /**
     * Plain text for an element.
     *
     * @param string $value Text.
     * @return string
     */
    private function text( $value ) {
        return trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( wp_specialchars_decode( (string) $value, ENT_QUOTES ) ) ) );
    }

    /**
     * A date as YYYY-MM-DD.
     *
     * @param int|null          $timestamp Timestamp, when known.
     * @param \WC_DateTime|null $fallback  Date used otherwise.
     * @return string
     */
    private function day( $timestamp, $fallback ) {
        if ( $timestamp ) {
            return gmdate( 'Y-m-d', $timestamp );
        }

        return $fallback ? $fallback->date( 'Y-m-d' ) : wp_date( 'Y-m-d' );
    }
}
