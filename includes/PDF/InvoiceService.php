<?php
/**
 * Invoice service.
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
 * Generates, streams and caches invoice and receipt PDFs.
 */
class InvoiceService {

    /**
     * Option holding the random part of the stored-documents folder name.
     */
    const STORAGE_TOKEN_OPTION = 'wpinvoice_pro_storage_token';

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
    public function __construct( ?PDFGeneratorInterface $generator = null ) {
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

        // A receipt requested by template id is named after its own type.
        $type = 'invoice';
        if ( $template_id ) {
            $row  = $this->template_repository->get( $template_id );
            $type = ( $row && 'receipt' === ( $row['type'] ?? '' ) ) ? 'receipt' : 'invoice';
        }
        $filename = $this->generateFilename( $order, $type );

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
     * Get the cached PDF file path for an invoice or receipt.
     *
     * @param int    $order_id WooCommerce order ID.
     * @param string $type     Document type ('invoice' or 'receipt').
     * @param bool   $create   Whether to create the file if it doesn't exist.
     * @return string|false File path or false on failure.
     */
    private function getDocumentFilePath( $order_id, $type, $create = false ) {
        $doc_dir = $this->getStorageDir( ( 'receipt' === $type ) ? 'receipts' : 'invoices' );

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

                // No designed template yet: there is no document to send.
                if ( ! $this->templateHasElements( $this->getTemplate( $template_id, $order ) ) ) {
                    return false;
                }

                $this->saveInvoice( $order_id, $filepath, $template_id );
                return $filepath;
            } catch ( \Exception $e ) {
                return false;
            }
        }

        return false;
    }

    /**
     * Folder that holds one type of stored document, created on first use.
     *
     * @param string $subdir 'invoices', 'receipts' or 'credit-notes'.
     * @return string Absolute path without a trailing slash.
     */
    public function getStorageDir( $subdir ) {
        // Random per site: nginx ignores .htaccess, so a fixed path would serve invoice-{number}.pdf to anyone.
        $token = get_option( self::STORAGE_TOKEN_OPTION, '' );
        if ( ! is_string( $token ) || ! preg_match( '/^[a-z0-9]{32}$/', $token ) ) {
            $token = strtolower( wp_generate_password( 32, false ) );
            update_option( self::STORAGE_TOKEN_OPTION, $token, false );
        }

        $upload_dir = wp_upload_dir();
        $base_dir   = $upload_dir['basedir'] . '/wpinvoice-pro';
        $doc_root   = $base_dir . '/documents-' . $token;
        $dir        = $doc_root . '/' . $subdir;

        if ( ! file_exists( $dir ) ) {
            wp_mkdir_p( $dir );
        }

        // Empty index files stop a directory listing from revealing the folder name.
        foreach ( array( $base_dir, $doc_root, $dir ) as $path ) {
            if ( is_dir( $path ) && ! file_exists( $path . '/index.html' ) ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
                file_put_contents( $path . '/index.html', '' );
            }
        }

        if ( is_dir( $doc_root ) && ! file_exists( $doc_root . '/.htaccess' ) ) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
            file_put_contents(
                $doc_root . '/.htaccess',
                "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder Allow,Deny\nDeny from all\n</IfModule>\n"
            );
        }

        return $dir;
    }

    /**
     * Whether a template resolved by getTemplate() has any elements.
     *
     * Blank and placeholder templates render an empty page, so no PDF is created from them.
     *
     * @param array $template Template as returned by getTemplate().
     * @return bool
     */
    private function templateHasElements( $template ) {
        foreach ( array( 'header', 'content', 'footer' ) as $section ) {
            if ( ! empty( $template['elements'][ $section ] ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the default receipt template has anything to print.
     *
     * @return bool
     */
    public function hasDesignedReceiptTemplate() {
        $template_id = $this->getDefaultTemplateId( 'receipt' );

        return $template_id && $this->templateHasElements( $this->getTemplate( $template_id, null ) );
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
            $template = $this->template_repository->get( $template_id );
        } else {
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
            return array(
                'elements' => array(
                    'header'  => array(),
                    'content' => array(),
                    'footer'  => array(),
                ),
                'settings' => array(),
            );
        }

        // Elements come from the database as a flat array.
        $raw_elements = isset( $template['elements'] ) ? $template['elements'] : array();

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

        $settings = isset( $template['settings'] ) ? $template['settings'] : array();

        return array(
            'elements'    => $elements,
            'settings'    => $settings,
            'orientation' => isset( $template['orientation'] ) ? $template['orientation'] : 'portrait',
        );
    }

    /**
     * Give the generator the paper the renderer just laid the document out on.
     *
     * @return void
     */
    private function applyPaper() {
        $paper = $this->renderer->getPaper();
        $this->generator->setPaperSize( $paper['size'] );
        $this->generator->setOrientation( $paper['orientation'] );
    }

    /**
     * Render template to HTML.
     *
     * @param \WC_Order $order    WooCommerce order.
     * @param array     $template Template data.
     * @return string HTML content.
     */
    private function renderTemplate( $order, $template, $doc_type = null ) {
        if ( null === $doc_type ) {
            $doc_type = ! empty( $template['type'] ) ? $template['type'] : 'invoice';
        }

        $this->renderer->setOrder( $order );
        $this->renderer->setTemplate( $template );
        $this->renderer->setDocumentType( $doc_type );

        $html = $this->renderer->render();
        $this->applyPaper();

        return $html;
    }

    /**
     * Generate filename for invoice PDF.
     *
     * @param \WC_Order $order WooCommerce order.
     * @return string Filename.
     */
    private function generateFilename( $order, $type = 'invoice' ) {
        $prefix = apply_filters( 'wpinvoice_pro_filename_prefix', str_replace( '_', '-', $type ), $type );
        $number = $order->get_order_number();

        return sanitize_file_name( $prefix . '-' . $number . '.pdf' );
    }

    /**
     * Render the template preview as HTML.
     *
     * Uses the preview order saved in the template settings, if any.
     *
     * @param int|null $template_id Template ID.
     * @param bool     $for_browser Whether rendering for browser (vs PDF).
     * @return string HTML content.
     */
    public function renderPreview( $template_id = null, $for_browser = false ) {
        $template = $this->getTemplate( $template_id );

        $order = null;
        $settings = isset( $template['settings'] ) ? $template['settings'] : array();
        $prefill_order_id = isset( $settings['previewOrderId'] ) ? absint( $settings['previewOrderId'] ) : 0;

        if ( $prefill_order_id && function_exists( 'wc_get_order' ) ) {
            $order = wc_get_order( $prefill_order_id );
        }

        $this->renderer->setOrder( $order );
        $this->renderer->setTemplate( $template );
        $this->renderer->setDocumentType( ! empty( $template['type'] ) ? $template['type'] : 'invoice' );

        // Preview mode drops the position:fixed footer.
        if ( $for_browser ) {
            $this->renderer->setMode( 'preview' );
        }

        $html = $this->renderer->render();
        $this->applyPaper();

        if ( $for_browser ) {
            $html = $this->extractBodyContent( $html );
        }

        return $html;
    }

    /**
     * Reduce a full HTML document to its body content plus a scoped style tag.
     *
     * @param string $html Full HTML document.
     * @return string Body content with scoped styles.
     */
    private function extractBodyContent( $html ) {
        $styles = '';
        if ( preg_match( '/<style[^>]*>(.*?)<\/style>/is', $html, $style_matches ) ) {
            $styles = $style_matches[1];
        }

        $styles = $this->scopeCssSelectors( $styles, '.wpinvoice-preview-paper' );

        $body = '';
        if ( preg_match( '/<body[^>]*>(.*?)<\/body>/is', $html, $body_matches ) ) {
            $body = $body_matches[1];
        }

        return '<style>' . $styles . '</style>' . $body;
    }

    /**
     * Prefix every CSS selector with a container selector.
     *
     * Keeps invoice styles from leaking into the admin page.
     *
     * @param string $css       CSS content.
     * @param string $container Container selector to prefix.
     * @return string Scoped CSS.
     */
    private function scopeCssSelectors( $css, $container ) {
        // Body styles apply to the container itself.
        $css = preg_replace( '/\bbody\b/', $container, $css );

        // Matches each "selector { properties }" rule.
        $css = preg_replace_callback(
            '/([^{}]+)\{([^{}]*)\}/s',
            function( $matches ) use ( $container ) {
                $selectors  = $matches[1];
                $properties = $matches[2];

                // Skip @page, @font-face, @media, etc.
                if ( strpos( trim( $selectors ), '@' ) === 0 ) {
                    return $matches[0];
                }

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
        return $this->deleteCachedFile( $this->getInvoiceFilePath( $order_id, false ) );
    }

    /**
     * Delete the stored receipt PDF for an order.
     *
     * @param int $order_id WooCommerce order ID.
     * @return bool Success status.
     */
    public function deleteReceiptCache( $order_id ) {
        return $this->deleteCachedFile( $this->getReceiptFilePath( $order_id, false ) );
    }

    /**
     * Delete a stored PDF, if there is one.
     *
     * @param string|false $filepath File path from one of the get*FilePath() methods.
     * @return bool Success status.
     */
    private function deleteCachedFile( $filepath ) {
        if ( $filepath && file_exists( $filepath ) ) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
            return unlink( $filepath );
        }

        return true;
    }
}
