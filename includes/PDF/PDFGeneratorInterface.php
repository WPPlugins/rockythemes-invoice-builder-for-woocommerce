<?php
/**
 * PDF Generator Interface.
 *
 * Defines the contract for PDF generators.
 *
 * @package RockyThemes\WPInvoicePro\PDF
 */

namespace RockyThemes\WPInvoicePro\PDF;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Interface PDFGeneratorInterface
 *
 * Contract for PDF generation implementations.
 */
interface PDFGeneratorInterface {

    /**
     * Generate PDF from HTML content.
     *
     * @param string $html        HTML content to convert.
     * @param array  $options     PDF options (orientation, paper size, etc.).
     * @return string PDF binary content.
     */
    public function generate( $html, $options = array() );

    /**
     * Stream PDF directly to browser.
     *
     * @param string $html     HTML content to convert.
     * @param string $filename Filename for the PDF.
     * @param array  $options  PDF options.
     * @return void
     */
    public function stream( $html, $filename, $options = array() );

    /**
     * Save PDF to file.
     *
     * @param string $html     HTML content to convert.
     * @param string $filepath Full path to save the PDF.
     * @param array  $options  PDF options.
     * @return bool Success status.
     */
    public function save( $html, $filepath, $options = array() );

    /**
     * Set paper size.
     *
     * @param string $size Paper size (A4, Letter, etc.).
     * @return self
     */
    public function setPaperSize( $size );

    /**
     * Set orientation.
     *
     * @param string $orientation Orientation (portrait, landscape).
     * @return self
     */
    public function setOrientation( $orientation );
}
