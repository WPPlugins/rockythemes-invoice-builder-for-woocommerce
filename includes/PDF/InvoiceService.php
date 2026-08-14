<?php
/**
 * Invoice Service.
 *
 * Main service for generating invoice PDFs from WooCommerce orders.
 *
 * @package RockyThemes\WPInvoicePro\PDF
 */

namespace RockyThemes\WPInvoicePro\PDF;

use RockyThemes\WPInvoicePro\Database\TemplateRepository;
use RockyThemes\WPInvoicePro\Database\CategoryAssignmentRepository;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class InvoiceService
 *
 * Orchestrates invoice PDF generation.
 */
class InvoiceService {

    /**
     * PDF Generator instance.
     *
     * @var PDFGeneratorInterface
     */
    private $generator;

    /**
     * Template Renderer instance.
     *
     * @var TemplateRenderer
     */
    private $renderer;

    /**
     * Template Repository instance.
     *
     * @var TemplateRepository
     */
    private $template_repository;

    /**
     * Category Assignment Repository instance.
     *
     * @var CategoryAssignmentRepository
     */
    private $category_repository;

    /**
     * Constructor.
     *
     * @param PDFGeneratorInterface|null $generator PDF generator instance.
     */
    public function __construct( PDFGeneratorInterface $generator = null ) {
        $this->generator           = $generator ?? new DompdfGenerator();
        $this->renderer            = new TemplateRenderer();
        $this->template_repository = new TemplateRepository();
        $this->category_repository = new CategoryAssignmentRepository();
    }

    /**
     * Generate invoice PDF for an order.
     *
     * @param int      $order_id    WooCommerce order ID.
     * @param int|null $template_id Template ID (uses category-based or default if null).
     * @return string PDF binary content.
     * @throws \Exception If order not found or generation fails.
     */
    public function generateInvoice( $order_id, $template_id = null ) {
        $order = wc_get_order( $order_id );

        if ( ! $order ) {
            throw new \Exception( esc_html__( 'Order not found.', 'rockythemes-invoice-builder-for-woocommerce' ) );
        }

        $template = $this->getTemplate( $template_id, $order );
        $html     = $this->renderTemplate( $order, $template );

        return $this->generator->generate( $html );
    }

    /**
     * Stream invoice PDF directly to browser.
     *
     * @param int      $order_id    WooCommerce order ID.
     * @param int|null $template_id Template ID (uses category-based or default if null).
     * @param bool     $attachment  Whether to force download (true) or display inline (false).
     * @return void
     * @throws \Exception If order not found.
     */
    public function streamInvoice( $order_id, $template_id = null, $attachment = true ) {
        $order = wc_get_order( $order_id );

        if ( ! $order ) {
            throw new \Exception( esc_html__( 'Order not found.', 'rockythemes-invoice-builder-for-woocommerce' ) );
        }

        $template = $this->getTemplate( $template_id, $order );
        $html     = $this->renderTemplate( $order, $template );
        $filename = $this->generateFilename( $order );

        $this->generator->stream( $html, $filename, array( 'attachment' => $attachment ) );
    }

    /**
     * Save invoice PDF to file.
     *
     * @param int      $order_id    WooCommerce order ID.
     * @param string   $filepath    Full path to save the PDF.
     * @param int|null $template_id Template ID (uses category-based or default if null).
     * @return bool Success status.
     * @throws \Exception If order not found.
     */
    public function saveInvoice( $order_id, $filepath, $template_id = null ) {
        $order = wc_get_order( $order_id );

        if ( ! $order ) {
            throw new \Exception( esc_html__( 'Order not found.', 'rockythemes-invoice-builder-for-woocommerce' ) );
        }

        $template = $this->getTemplate( $template_id, $order );
        $html     = $this->renderTemplate( $order, $template );

        return $this->generator->save( $html, $filepath );
    }

    /**
     * Get invoice PDF file path for an order.
     *
     * @param int  $order_id WooCommerce order ID.
     * @param bool $create   Whether to create the file if it doesn't exist.
     * @return string|false File path or false if not found.
     */
    public function getInvoiceFilePath( $order_id, $create = false ) {
        return $this->getDocumentFilePath( $order_id, 'invoice', $create );
    }

    /**
     * Get receipt PDF file path for an order.
     *
     * @param int  $order_id WooCommerce order ID.
     * @param bool $create   Whether to create the file if it doesn't exist.
     * @return string|false File path or false if not found.
     */
    public function getReceiptFilePath( $order_id, $create = false ) {
        return $this->getDocumentFilePath( $order_id, 'receipt', $create );
    }

    /**
     * Get the cached PDF file path for a document type (invoice or receipt).
     *
     * Invoices and receipts are cached in separate, .htaccess-protected
     * subdirectories so the two files never collide.
     *
     * @param int    $order_id WooCommerce order ID.
     * @param string $type     Document type ('invoice' or 'receipt').
     * @param bool   $create   Whether to create the file if it doesn't exist.
     * @return string|false File path or false on failure.
     */
    private function getDocumentFilePath( $order_id, $type, $create = false ) {
        $upload_dir = wp_upload_dir();
        $subdir     = ( 'receipt' === $type ) ? 'receipts' : 'invoices';
        $doc_dir    = $upload_dir['basedir'] . '/wpinvoice-pro/' . $subdir;

        // Create directory if needed.
        if ( ! file_exists( $doc_dir ) ) {
            wp_mkdir_p( $doc_dir );
        }

        // Protect the directory from direct access.
        $htaccess = $doc_dir . '/.htaccess';
        if ( ! file_exists( $htaccess ) ) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
            file_put_contents( $htaccess, 'deny from all' );
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return false;
        }

        $filename = $this->generateFilename( $order, $type );
        $filepath = $doc_dir . '/' . $filename;

        if ( file_exists( $filepath ) ) {
            return $filepath;
        }

        if ( $create ) {
            try {
                $template_id = ( 'receipt' === $type ) ? $this->getDefaultTemplateId( 'receipt' ) : null;
                $this->saveInvoice( $order_id, $filepath, $template_id );
                return $filepath;
            } catch ( \Exception $e ) {
                return false;
            }
        }

        return false;
    }

    /**
     * Resolve the default template ID for a document type.
     *
     * @param string $type Document type ('invoice' or 'receipt').
     * @return int|null Template ID, or null to let getTemplate() decide.
     */
    private function getDefaultTemplateId( $type ) {
        $default = $this->template_repository->get_default( $type );
        if ( $default && ! empty( $default['id'] ) ) {
            return (int) $default['id'];
        }

        if ( 'invoice' !== $type ) {
            $blank = (int) get_option( 'wpinvoice_pro_blank_' . $type . '_template_id', 0 );
            return $blank > 0 ? $blank : null;
        }

        return null;
    }

    /**
     * Get template data.
     *
     * @param int|null       $template_id Template ID.
     * @param \WC_Order|null $order       Order for category-based selection.
     * @return array Template data.
     */
    private function getTemplate( $template_id = null, $order = null ) {
        if ( $template_id ) {
            // Use explicitly provided template.
            $template = $this->template_repository->get( $template_id );
        } else {
            // Try category-based selection if order is provided.
            if ( $order ) {
                $category_template_id = $this->category_repository->get_template_for_order( $order );
                if ( $category_template_id ) {
                    $template = $this->template_repository->get( $category_template_id );
                } else {
                    $template = $this->template_repository->get_default();
                }
            } else {
                $template = $this->template_repository->get_default();
            }
        }

        if ( ! $template ) {
            // Return empty template structure.
            return array(
                'elements' => array(
                    'header'  => array(),
                    'content' => array(),
                    'footer'  => array(),
                ),
                'settings' => array(),
            );
        }

        // Get elements - they come as a flat array from the database.
        $raw_elements = isset( $template['elements'] ) ? $template['elements'] : array();

        // Organize elements by section.
        $elements = array(
            'header'  => array(),
            'content' => array(),
            'footer'  => array(),
        );

        foreach ( $raw_elements as $element ) {
            $section = isset( $element['section'] ) ? $element['section'] : 'content';
            if ( isset( $elements[ $section ] ) ) {
                $elements[ $section ][] = $element;
            }
        }

        // Get settings.
        $settings = isset( $template['settings'] ) ? $template['settings'] : array();

        return array(
            'elements' => $elements,
            'settings' => $settings,
        );
    }

    /**
     * Render template to HTML.
     *
     * @param \WC_Order $order    WooCommerce order.
     * @param array     $template Template data.
     * @return string HTML content.
     */
    private function renderTemplate( $order, $template, $doc_type = null ) {
        // Resolve the document type so render-time visibility can be enforced.
        // Falls back to the template's own type.
        if ( null === $doc_type ) {
            $doc_type = ! empty( $template['type'] ) ? $template['type'] : 'invoice';
        }

        $this->renderer->setOrder( $order );
        $this->renderer->setTemplate( $template );
        $this->renderer->setDocumentType( $doc_type );

        return $this->renderer->render();
    }

    /**
     * Generate filename for invoice PDF.
     *
     * @param \WC_Order $order WooCommerce order.
     * @return string Filename.
     */
    private function generateFilename( $order, $type = 'invoice' ) {
        $prefix = apply_filters( 'wpinvoice_pro_filename_prefix', $type, $type );
        $number = $order->get_order_number();

        return sanitize_file_name( $prefix . '-' . $number . '.pdf' );
    }

    /**
     * Render preview HTML for browser display.
     *
     * Uses prefill order from template settings if available.
     * Renders in "preview" mode (no position:fixed footer).
     *
     * @param int|null $template_id Template ID.
     * @param bool     $for_browser Whether rendering for browser (vs PDF).
     * @return string HTML content.
     */
    public function renderPreview( $template_id = null, $for_browser = false ) {
        $template = $this->getTemplate( $template_id );

        // Check for prefill order in template settings.
        $order = null;
        $settings = isset( $template['settings'] ) ? $template['settings'] : array();
        $prefill_order_id = isset( $settings['previewOrderId'] ) ? absint( $settings['previewOrderId'] ) : 0;

        if ( $prefill_order_id && function_exists( 'wc_get_order' ) ) {
            $order = wc_get_order( $prefill_order_id );
        }

        $this->renderer->setOrder( $order );
        $this->renderer->setTemplate( $template );
        $this->renderer->setDocumentType( ! empty( $template['type'] ) ? $template['type'] : 'invoice' );

        // Set preview mode for browser display (no position:fixed footer).
        if ( $for_browser ) {
            $this->renderer->setMode( 'preview' );
        }

        $html = $this->renderer->render();

        // For browser display, extract just body content and inline styles.
        if ( $for_browser ) {
            $html = $this->extractBodyContent( $html );
        }

        return $html;
    }

    /**
     * Extract body content with inline styles for browser preview.
     *
     * Takes the full HTML document and returns just the body content
     * wrapped with a style tag containing the CSS. CSS selectors are
     * scoped to prevent style leakage to the page.
     *
     * @param string $html Full HTML document.
     * @return string Body content with scoped styles.
     */
    private function extractBodyContent( $html ) {
        // Extract styles from head.
        $styles = '';
        if ( preg_match( '/<style[^>]*>(.*?)<\/style>/is', $html, $style_matches ) ) {
            $styles = $style_matches[1];
        }

        // Scope all CSS selectors to .wpinvoice-preview-paper to prevent style leakage.
        $styles = $this->scopeCssSelectors( $styles, '.wpinvoice-preview-paper' );

        // Extract body content.
        $body = '';
        if ( preg_match( '/<body[^>]*>(.*?)<\/body>/is', $html, $body_matches ) ) {
            $body = $body_matches[1];
        }

        // Return scoped styles + body content.
        return '<style>' . $styles . '</style>' . $body;
    }

    /**
     * Scope CSS selectors to a container.
     *
     * Prefixes all CSS selectors with a container class to prevent style leakage
     * when injecting invoice HTML into the WordPress admin page.
     *
     * @param string $css       CSS content.
     * @param string $container Container selector to prefix.
     * @return string Scoped CSS.
     */
    private function scopeCssSelectors( $css, $container ) {
        // Replace 'body' selector with container (body styles apply to preview paper).
        $css = preg_replace( '/\bbody\b/', $container, $css );

        // Scope each CSS rule by prefixing selectors with container.
        // Match: selector { properties }
        $css = preg_replace_callback(
            '/([^{}]+)\{([^{}]*)\}/s',
            function( $matches ) use ( $container ) {
                $selectors  = $matches[1];
                $properties = $matches[2];

                // Skip @page, @font-face, @media, etc.
                if ( strpos( trim( $selectors ), '@' ) === 0 ) {
                    return $matches[0];
                }

                // Split multiple selectors by comma.
                $selector_list = explode( ',', $selectors );
                $scoped        = array();

                foreach ( $selector_list as $selector ) {
                    $selector = trim( $selector );
                    if ( empty( $selector ) ) {
                        continue;
                    }

                    // Don't double-scope if already scoped.
                    if ( strpos( $selector, $container ) !== false ) {
                        $scoped[] = $selector;
                        continue;
                    }

                    // Scope the selector.
                    $scoped[] = $container . ' ' . $selector;
                }

                return implode( ', ', $scoped ) . ' {' . $properties . '}';
            },
            $css
        );

        return $css;
    }

    /**
     * Generate preview PDF.
     *
     * @param int|null $template_id Template ID.
     * @return string PDF binary content.
     */
    public function generatePreview( $template_id = null ) {
        $html = $this->renderPreview( $template_id );
        return $this->generator->generate( $html );
    }

    /**
     * Delete cached invoice for an order.
     *
     * @param int $order_id WooCommerce order ID.
     * @return bool Success status.
     */
    public function deleteInvoiceCache( $order_id ) {
        $filepath = $this->getInvoiceFilePath( $order_id, false );

        if ( $filepath && file_exists( $filepath ) ) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
            return unlink( $filepath );
        }

        return true;
    }
}
