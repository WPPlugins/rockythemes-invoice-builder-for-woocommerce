<?php
/**
 * Dompdf PDF generator.
 *
 * @package RockyThemes\WPInvoicePro\PDF
 */

namespace RockyThemes\WPInvoicePro\PDF;

use Dompdf\Dompdf;
use Dompdf\Options;
use RockyThemes\WPInvoicePro\Core\FontManager;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Generates PDFs with Dompdf.
 */
class DompdfGenerator implements PDFGeneratorInterface {

    /**
     * Dompdf instance.
     *
     * @var Dompdf|null
     */
    private $dompdf = null;

    /**
     * Paper size.
     *
     * @var string
     */
    private $paper_size = 'A4';

    /**
     * Orientation.
     *
     * @var string
     */
    private $orientation = 'portrait';

    /**
     * Constructor.
     */
    public function __construct() {
        $this->init_dompdf();
    }

    /**
     * Initialize Dompdf with options.
     *
     * @return void
     */
    private function init_dompdf() {
        $options = new Options();

        // Every asset is local, so Dompdf never fetches over the network.
        $options->set( 'isRemoteEnabled', false );

        /*
         * The default chroot spans only Dompdf's own directory. Widened to reach the bundled
         * fonts and the media library.
         */
        $upload_basedir = wp_upload_dir();
        $options->setChroot( array(
            WPINVOICE_IBWC_PATH . 'assets',
            WPINVOICE_IBWC_PATH . 'vendor/dompdf/dompdf',
            $upload_basedir['basedir'],
        ) );
        $options->set( 'isHtml5ParserEnabled', true );
        $options->set( 'isFontSubsettingEnabled', true );
        $options->set( 'defaultFont', 'DejaVu Sans' );

        $upload_dir = wp_upload_dir();
        $temp_dir   = $upload_dir['basedir'] . '/wpinvoice-pro/temp';
        $font_dir   = $upload_dir['basedir'] . '/wpinvoice-pro/fonts';

        if ( ! file_exists( $temp_dir ) ) {
            wp_mkdir_p( $temp_dir );
        }
        if ( ! file_exists( $font_dir ) ) {
            wp_mkdir_p( $font_dir );
        }

        // The temp directory may first be created here, not at activation, so it is protected here too.
        $temp_htaccess = $temp_dir . '/.htaccess';
        if ( is_dir( $temp_dir ) && ! file_exists( $temp_htaccess ) ) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
            file_put_contents( $temp_htaccess, "deny from all\n" );
        }

        $options->set( 'tempDir', $temp_dir );
        $options->set( 'fontDir', $font_dir );
        $options->set( 'fontCache', $font_dir );

        $this->dompdf = new Dompdf( $options );

        $this->register_bundled_fonts();
    }

    /**
     * Register the bundled font families with Dompdf.
     *
     * Dompdf reads TTF/OTF only, so the bundled set ships as TTF.
     *
     * @return void
     */
    private function register_bundled_fonts() {
        $font_metrics = $this->dompdf->getFontMetrics();

        foreach ( FontManager::get_instance()->get_bundled_font_files() as $font ) {
            try {
                $registered = $font_metrics->registerFont(
                    array(
                        'family' => $font['family'],
                        'style'  => 'normal',
                        'weight' => $font['weight'],
                    ),
                    $font['path']
                );

                // registerFont() returns false instead of throwing, and the font then falls back to DejaVu.
                if ( ! $registered ) {
                    wc_get_logger()->error( 'Dompdf refused bundled font ' . $font['family'] . ' ' . $font['weight'], array( 'source' => 'rockythemes-invoice-builder-for-woocommerce' ) );
                }
            } catch ( \Exception $e ) {
                wc_get_logger()->error( 'Could not register bundled font ' . $font['family'] . ': ' . $e->getMessage(), array( 'source' => 'rockythemes-invoice-builder-for-woocommerce' ) );
            }
        }
    }

    /**
     * Rewrite media-library URLs to their paths on disk.
     *
     * Dompdf fetches nothing over HTTP. The scheme is ignored when matching the upload base.
     *
     * @param string $html Rendered document HTML.
     * @return string HTML with local paths.
     */
    private function localize_media_urls( $html ) {
        $upload_dir = wp_upload_dir();
        if ( empty( $upload_dir['baseurl'] ) || empty( $upload_dir['basedir'] ) ) {
            return $html;
        }

        $base_url = preg_quote( preg_replace( '#^https?://#i', '', $upload_dir['baseurl'] ), '#' );
        $base_dir = rtrim( str_replace( '\\', '/', $upload_dir['basedir'] ), '/' ) . '/';

        return preg_replace(
            '#(?:https?:)?//' . $base_url . '/#i',
            $base_dir,
            $html
        );
    }

    /**
     * Generate PDF from HTML content.
     *
     * @param string $html    HTML content to convert.
     * @param array  $options PDF options.
     * @return string PDF binary content.
     */
    public function generate( $html, $options = array() ) {
        // Reinitialize for fresh state.
        $this->init_dompdf();
        $this->apply_options( $options );

        $this->dompdf->loadHtml( $this->localize_media_urls( $html ), 'UTF-8' );
        $this->dompdf->setPaper( $this->paper_size, $this->orientation );
        $this->dompdf->render();

        return $this->dompdf->output();
    }

    /**
     * Stream PDF directly to browser.
     *
     * @param string $html     HTML content to convert.
     * @param string $filename Filename for the PDF.
     * @param array  $options  PDF options.
     * @return void
     */
    public function stream( $html, $filename, $options = array() ) {
        // Reinitialize for fresh state.
        $this->init_dompdf();
        $this->apply_options( $options );

        $this->dompdf->loadHtml( $this->localize_media_urls( $html ), 'UTF-8' );
        $this->dompdf->setPaper( $this->paper_size, $this->orientation );
        $this->dompdf->render();

        $this->dompdf->stream( $filename, array(
            'Attachment' => isset( $options['attachment'] ) ? $options['attachment'] : true,
        ) );
    }

    /**
     * Save PDF to file.
     *
     * @param string $html     HTML content to convert.
     * @param string $filepath Full path to save the PDF.
     * @param array  $options  PDF options.
     * @return bool Success status.
     */
    public function save( $html, $filepath, $options = array() ) {
        $pdf_content = $this->generate( $html, $options );

        $dir = dirname( $filepath );
        if ( ! file_exists( $dir ) ) {
            wp_mkdir_p( $dir );
        }

        // Write file.
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
        $result = file_put_contents( $filepath, $pdf_content );

        return false !== $result;
    }

    /**
     * Set paper size.
     *
     * @param string $size Paper size (A4, Letter, etc.).
     * @return self
     */
    public function setPaperSize( $size ) {
        $valid_sizes = array( 'A4', 'A3', 'A5', 'Letter', 'Legal' );
        if ( in_array( $size, $valid_sizes, true ) ) {
            $this->paper_size = $size;
        }
        return $this;
    }

    /**
     * Set orientation.
     *
     * @param string $orientation Orientation (portrait, landscape).
     * @return self
     */
    public function setOrientation( $orientation ) {
        $valid_orientations = array( 'portrait', 'landscape' );
        if ( in_array( $orientation, $valid_orientations, true ) ) {
            $this->orientation = $orientation;
        }
        return $this;
    }

    /**
     * Apply options from array.
     *
     * @param array $options Options array.
     * @return void
     */
    private function apply_options( $options ) {
        if ( isset( $options['paper_size'] ) ) {
            $this->setPaperSize( $options['paper_size'] );
        }
        if ( isset( $options['orientation'] ) ) {
            $this->setOrientation( $options['orientation'] );
        }
    }

    /**
     * Get Dompdf instance.
     *
     * @return Dompdf
     */
    public function getDompdf() {
        return $this->dompdf;
    }
}
