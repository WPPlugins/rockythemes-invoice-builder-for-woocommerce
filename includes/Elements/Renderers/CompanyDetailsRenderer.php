<?php
/**
 * Company Details Renderer.
 *
 * @package RockyThemes\WPInvoicePro
 */

namespace RockyThemes\WPInvoicePro\Elements\Renderers;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use RockyThemes\WPInvoicePro\Elements\BaseRenderer;

/**
 * Renders company details, with a toggle per field.
 */
class CompanyDetailsRenderer extends BaseRenderer {

	/**
	 * Render the company details element.
	 *
	 * @return string HTML output.
	 */
	public function render() {
		// Settings are snake_case in the database and camelCase from the editor. Accept both.
		$company_name    = $this->plugin_settings['company_name'] ?? $this->plugin_settings['companyName'] ?? '';
		$company_address = $this->plugin_settings['company_address'] ?? $this->plugin_settings['companyAddress'] ?? '';
		$company_phone   = $this->plugin_settings['company_phone'] ?? $this->plugin_settings['companyPhone'] ?? '';
		$company_email   = $this->plugin_settings['company_email'] ?? $this->plugin_settings['companyEmail'] ?? '';
		// No website field in Settings: the editor and the viewer show the site address, so the PDF does too.
		$company_website = $this->plugin_settings['company_website'] ?? $this->plugin_settings['companyWebsite'] ?? home_url();
		$company_tax_id  = $this->plugin_settings['company_tax_id'] ?? $this->plugin_settings['companyTaxId'] ?? '';

		$show_name    = $this->get_setting( 'showCompanyName', true ) !== false;
		$show_address = $this->get_setting( 'showAddress', true ) !== false;
		$show_phone   = $this->get_setting( 'showPhone', true ) !== false;
		$show_email   = $this->get_setting( 'showEmail', true ) !== false;
		$show_website = $this->get_setting( 'showWebsite', false ) === true;
		$show_tax_id  = $this->get_setting( 'showTaxId', false ) === true;

		$style = $this->get_typography_style();
		$style .= ' text-align: ' . $this->get_alignment() . ';';
		$style .= ' ' . $this->get_margin_style();

		$lines = array();

		// Optional label, rendered above the company name as in the editor.
		$label = $this->replace_variables( $this->get_setting( 'label', '' ) );
		if ( '' !== trim( $label ) ) {
			$lines[] = '<strong>' . esc_html( $label ) . '</strong>';
		}

		if ( $show_name && ! empty( $company_name ) ) {
			$lines[] = '<strong>' . esc_html( $company_name ) . '</strong>';
		}

		if ( $show_address && ! empty( $company_address ) ) {
			$address_lines = preg_split( '/\r?\n/', $company_address );
			foreach ( $address_lines as $line ) {
				$lines[] = esc_html( $line );
			}
		}

		if ( $show_phone && ! empty( $company_phone ) ) {
			$lines[] = 'Phone: ' . esc_html( $company_phone );
		}

		if ( $show_email && ! empty( $company_email ) ) {
			$lines[] = 'Email: ' . esc_html( $company_email );
		}

		if ( $show_website && ! empty( $company_website ) ) {
			$lines[] = 'Website: ' . esc_html( $company_website );
		}

		if ( $show_tax_id && ! empty( $company_tax_id ) ) {
			$lines[] = 'Tax ID: ' . esc_html( $company_tax_id );
		}

		/*
		 * Block spans instead of <br>: they inherit the parent line-height, which divs reset.
		 * Zero margin and padding stop Dompdf adding block spacing.
		 */
		$lines_html = '';
		foreach ( $lines as $line ) {
			$lines_html .= '<span style="display: block; margin: 0; padding: 0;">' . $line . '</span>';
		}

		return sprintf(
			'<div style="%s">%s</div>',
			esc_attr( $style ),
			$lines_html
		);
	}
}
