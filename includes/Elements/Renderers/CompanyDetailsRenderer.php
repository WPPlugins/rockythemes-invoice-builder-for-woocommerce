<?php
/**
 * Company Details Renderer.
 *
 * Renders company details with toggle fields.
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
 * Class CompanyDetailsRenderer
 */
class CompanyDetailsRenderer extends BaseRenderer {

	/**
	 * Render the company details element.
	 *
	 * @return string HTML output.
	 */
	public function render() {
		// Get company data from plugin settings.
		// Note: Settings in DB use snake_case (company_name), React uses camelCase (companyName).
		// Support both formats for compatibility.
		$company_name    = $this->plugin_settings['company_name'] ?? $this->plugin_settings['companyName'] ?? '';
		$company_address = $this->plugin_settings['company_address'] ?? $this->plugin_settings['companyAddress'] ?? '';
		$company_phone   = $this->plugin_settings['company_phone'] ?? $this->plugin_settings['companyPhone'] ?? '';
		$company_email   = $this->plugin_settings['company_email'] ?? $this->plugin_settings['companyEmail'] ?? '';
		$company_website = $this->plugin_settings['company_website'] ?? $this->plugin_settings['companyWebsite'] ?? '';
		$company_tax_id  = $this->plugin_settings['company_tax_id'] ?? $this->plugin_settings['companyTaxId'] ?? '';

		// Get toggle settings.
		$show_name    = $this->get_setting( 'showCompanyName', true ) !== false;
		$show_address = $this->get_setting( 'showAddress', true ) !== false;
		$show_phone   = $this->get_setting( 'showPhone', true ) !== false;
		$show_email   = $this->get_setting( 'showEmail', true ) !== false;
		$show_website = $this->get_setting( 'showWebsite', false ) === true;
		$show_tax_id  = $this->get_setting( 'showTaxId', false ) === true;

		// Build style.
		$style = $this->get_typography_style();
		$style .= ' text-align: ' . $this->get_alignment() . ';';
		$style .= ' ' . $this->get_margin_style();

		// Build content.
		$lines = array();

		// Optional label (matches the editor, which renders it above the company name).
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

		// Use spans with display:block instead of <br> tags for better DomPDF spacing control.
		// Spans inherit line-height from parent, divs reset it.
		// Explicit margin:0; padding:0; prevents DomPDF from adding default block spacing.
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
