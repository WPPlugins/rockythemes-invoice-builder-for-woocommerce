<?php
/**
 * Template Renderer.
 *
 * Converts template JSON structure to HTML for PDF generation.
 *
 * @package RockyThemes\WPInvoicePro\PDF
 */

namespace RockyThemes\WPInvoicePro\PDF;

use RockyThemes\WPInvoicePro\Variables\VariableReplacer;
use RockyThemes\WPInvoicePro\Elements\RendererFactory;
use RockyThemes\WPInvoicePro\Schema\SchemaLoader;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class TemplateRenderer
 *
 * Renders invoice templates to HTML using WooCommerce order data.
 */
class TemplateRenderer {

    /**
     * WooCommerce order object.
     *
     * @var \WC_Order|null
     */
    private $order = null;

    /**
     * Template data.
     *
     * @var array
     */
    private $template = array();

    /**
     * Plugin settings.
     *
     * @var array
     */
    private $settings = array();

    /**
     * Document settings (template-level settings for typography inheritance).
     *
     * @var array
     */
    private $documentSettings = array();

    /**
     * Renderer factory instance.
     *
     * @var RendererFactory|null
     */
    private $factory = null;

    /**
     * Render mode: 'pdf' or 'preview'.
     * Preview mode uses different CSS for browser display.
     *
     * @var string
     */
    private $mode = 'pdf';

    /**
     * Document type for per-type element visibility.
     *
     * One of: invoice or receipt. When set, elements
     * whose schema marks the type as not allowed are dropped before rendering.
     * Empty string means no filtering (all elements render).
     *
     * @var string
     */
    private $documentType = '';

    /**
     * Constructor.
     *
     * @param \WC_Order|null $order    WooCommerce order object.
     * @param array          $template Template data.
     */
    public function __construct( $order = null, $template = array() ) {
        $this->order    = $order;
        $this->template = $template;
        $this->settings = get_option( 'wpinvoice_pro_settings', array() );
    }

    /**
     * Set order.
     *
     * @param \WC_Order $order WooCommerce order.
     * @return self
     */
    public function setOrder( $order ) {
        $this->order = $order;
        return $this;
    }

    /**
     * Set document type for per-type element visibility.
     *
     * @param string $type Document type (invoice|receipt).
     * @return self
     */
    public function setDocumentType( $type ) {
        $this->documentType = is_string( $type ) ? $type : '';
        return $this;
    }

    /**
     * Set template.
     *
     * @param array $template Template data.
     * @return self
     */
    public function setTemplate( $template ) {
        $this->template = $template;
        return $this;
    }

    /**
     * Set render mode.
     *
     * @param string $mode 'pdf' or 'preview'.
     * @return self
     */
    public function setMode( $mode ) {
        $this->mode = in_array( $mode, array( 'pdf', 'preview' ), true ) ? $mode : 'pdf';
        return $this;
    }

    /**
     * Render template to HTML.
     *
     * @return string HTML output.
     */
    public function render() {
        $elements = isset( $this->template['elements'] ) ? $this->template['elements'] : array();
        $settings = isset( $this->template['settings'] ) ? $this->template['settings'] : array();

        // Enforce per-document-type visibility: drop elements (incl. nested in
        // columns) that the schema does not allow for this document type. This is
        // the authoritative guarantee — disallowed elements never reach a renderer,
        // regardless of what is stored in the template.
        $elements = $this->filterElementsByDocumentType( $elements );

        // Estimated usable content width in px, for renderers that must pre-compute
        // absolute widths for DomPDF (no calc() support) — e.g. the equal-height
        // Columns cells. Same generator invariant as renderStickyFooterLayout's
        // 297mm height: always A4 portrait (210mm wide), @page margin 0, body
        // padding = document padding in mm. 1mm = 96/25.4 px.
        $pad_left  = isset( $settings['paddingLeft'] ) ? intval( $settings['paddingLeft'] ) : 20;
        $pad_right = isset( $settings['paddingRight'] ) ? intval( $settings['paddingRight'] ) : 20;
        $settings['_contentWidthPx'] = max( 0, round( ( 210 - $pad_left - $pad_right ) * 96 / 25.4, 2 ) );

        // Store document settings for typography inheritance.
        $this->documentSettings = $settings;

        // Initialize renderer factory with mode.
        $this->factory = new RendererFactory( $settings, $this->order, $this->settings, $this->mode );

        // Build HTML document.
        $html = $this->getDocumentHeader( $settings );
        $html .= '<body>';


        // Add full-page background layer (DomPDF needs position:fixed for full coverage).
        $bg_color = isset( $settings['backgroundColor'] ) ? esc_attr( $settings['backgroundColor'] ) : '#ffffff';
        if ( $bg_color && $bg_color !== '#ffffff' ) {
            $html .= '<div class="page-background" style="background-color: ' . $bg_color . ';"></div>';
        }

        $html .= '<div class="invoice-container">';

        // Render each section. In PDF mode, when a footer exists, wrap the sections in a
        // full-height layout table so the footer is pinned to the bottom of the page
        // (emulating the editor's flexbox). DomPDF has no flexbox; see renderStickyFooterLayout().
        $footer_elements   = isset( $elements['footer'] ) ? $elements['footer'] : array();
        $use_sticky_footer = ( 'pdf' === $this->mode && ! empty( $footer_elements ) );

        if ( $use_sticky_footer ) {
            $html .= $this->renderStickyFooterLayout( $elements, $settings );
        } else {
            $html .= $this->renderSection( 'header', $elements );
            $html .= $this->renderSection( 'content', $elements );
            $html .= $this->renderSection( 'footer', $elements );
        }

        $html .= '</div>';
        $html .= '</body>';
        $html .= '</html>';

        return $html;
    }

    /**
     * Render header+content+footer with the footer pinned to the page bottom (PDF only).
     *
     * The editor pins the footer to the page bottom with flexbox (content grows,
     * footer has margin-top:auto). DomPDF has no flexbox and ignores table-row height
     * distribution, so we emulate it with a relative container that has a min-height of
     * the usable page area and an absolutely-positioned footer at bottom:0:
     *
     *  - Short document: the min-height fills the page, so the footer sits at the page
     *    bottom (verified: footer baseline ~2pt from the page edge).
     *  - Long document: the container grows with the in-flow content, so the footer
     *    follows the content at the end - it is never repeated (unlike position:fixed)
     *    and the bottom padding keeps content from colliding with it.
     *
     * @param array $elements Section-keyed element map.
     * @param array $settings Template settings (for page padding).
     * @return string HTML.
     */
    private function renderStickyFooterLayout( $elements, $settings ) {
        // DompdfGenerator always renders A4 portrait, so the page is 297mm tall.
        // Usable height = page height minus the body's top/bottom padding (in mm).
        // A small safety margin avoids spilling onto a blank second page from rounding.
        $page_height = 297;
        $pad_top     = isset( $settings['paddingTop'] ) ? intval( $settings['paddingTop'] ) : 20;
        $pad_bottom  = isset( $settings['paddingBottom'] ) ? intval( $settings['paddingBottom'] ) : 20;
        $usable      = max( 0, $page_height - $pad_top - $pad_bottom - 2 );

        // Reserve a band at the bottom for the absolutely-positioned footer so in-flow
        // content cannot collide with it on multi-page documents. DomPDF adds
        // padding-bottom on top of min-height, so subtract the reserve from min-height
        // to keep the container exactly one usable page tall (no blank second page).
        $reserve = min( $usable, 50 );
        $min_h   = max( 0, $usable - $reserve );

        $html  = '<div style="position: relative; min-height: ' . $min_h . 'mm; padding-bottom: ' . $reserve . 'mm;">';
        $html .= $this->renderSection( 'header', $elements );
        $html .= $this->renderSection( 'content', $elements );
        $html .= '<div style="position: absolute; bottom: 0; left: 0; right: 0;">';
        $html .= $this->renderSection( 'footer', $elements );
        $html .= '</div>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Get HTML document header with styles.
     *
     * @param array $settings Template settings.
     * @return string HTML header.
     */
    private function getDocumentHeader( $settings ) {
        $html = '<!DOCTYPE html>';
        $html .= '<html>';
        $html .= '<head>';
        $html .= '<meta charset="UTF-8">';
        $html .= '<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>';


        $html .= '<style>' . $this->getStyles( $settings ) . '</style>';
        $html .= '</head>';

        return $html;
    }

    /**
     * Get CSS styles for PDF.
     *
     * @param array $settings Template settings.
     * @return string CSS styles.
     */
    private function getStyles( $settings ) {
        // Get padding settings or use defaults (in mm).
        $padding_top    = isset( $settings['paddingTop'] ) ? intval( $settings['paddingTop'] ) : 20;
        $padding_right  = isset( $settings['paddingRight'] ) ? intval( $settings['paddingRight'] ) : 20;
        $padding_bottom = isset( $settings['paddingBottom'] ) ? intval( $settings['paddingBottom'] ) : 20;
        $padding_left   = isset( $settings['paddingLeft'] ) ? intval( $settings['paddingLeft'] ) : 20;

        // Get background color.
        $bg_color = isset( $settings['backgroundColor'] ) ? esc_attr( $settings['backgroundColor'] ) : '#ffffff';

        // Document-level (page) border. Per-side width; 0 means no border on that side.
        $doc_border_css = '';
        $b_width  = ( isset( $settings['borderWidth'] ) && is_array( $settings['borderWidth'] ) ) ? $settings['borderWidth'] : array();
        $b_style  = ! empty( $settings['borderStyle'] ) ? $settings['borderStyle'] : 'solid';
        $b_color  = ! empty( $settings['borderColor'] ) ? $settings['borderColor'] : '#000000';
        $b_radius = intval( $settings['borderRadius'] ?? 0 );
        foreach ( array( 'top', 'right', 'bottom', 'left' ) as $b_side ) {
            $bw = intval( $b_width[ $b_side ] ?? 0 );
            if ( $bw ) {
                $doc_border_css .= sprintf( ' border-%s: %dpx %s %s;', $b_side, $bw, esc_attr( $b_style ), esc_attr( $b_color ) );
            }
        }
        if ( $b_radius ) {
            $doc_border_css .= sprintf( ' border-radius: %dpx;', $b_radius );
        }

        // Get watermark settings.
        $watermark_image    = isset( $settings['watermarkImage'] ) ? esc_url( $settings['watermarkImage'] ) : '';
        $watermark_opacity  = isset( $settings['watermarkOpacity'] ) ? intval( $settings['watermarkOpacity'] ) / 100 : 0.3;
        $watermark_rotation = isset( $settings['watermarkRotation'] ) ? intval( $settings['watermarkRotation'] ) : 0;
        $watermark_scale    = isset( $settings['watermarkScale'] ) ? intval( $settings['watermarkScale'] ) / 100 : 0.5;
        $watermark_top      = isset( $settings['watermarkTop'] ) ? intval( $settings['watermarkTop'] ) : 50;
        $watermark_left     = isset( $settings['watermarkLeft'] ) ? intval( $settings['watermarkLeft'] ) : 50;

        // Calculate watermark size based on scale.
        $watermark_size = 300 * $watermark_scale;

        // Build watermark CSS if image is set.
        $watermark_css = '';
        if ( ! empty( $watermark_image ) ) {
            $watermark_css = '
            .invoice-container::before {
                content: "";
                position: absolute;
                top: ' . $watermark_top . '%;
                left: ' . $watermark_left . '%;
                transform: translate(-50%, -50%) rotate(' . $watermark_rotation . 'deg);
                width: ' . $watermark_size . 'px;
                height: ' . $watermark_size . 'px;
                background-image: url("' . $watermark_image . '");
                background-size: contain;
                background-repeat: no-repeat;
                background-position: center;
                opacity: ' . $watermark_opacity . ';
                z-index: -1;
            }';
        }

        $css = '
            @page {
                margin: 0;
            }
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            /* Force DomPDF to not add extra spacing to block spans */
            span {
                margin: 0;
                padding: 0;
            }
            body {
                font-family: DejaVu Sans, sans-serif;
                font-size: 12px;
                line-height: 12px; /* 12px * 1.3 * 0.75 correction for DomPDF */
                color: #333333;
                background-color: ' . $bg_color . ';
                padding: ' . $padding_top . 'mm ' . $padding_right . 'mm ' . $padding_bottom . 'mm ' . $padding_left . 'mm;' . $doc_border_css . '
            }
            .page-background {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                z-index: -1;
            }
            .invoice-container {
                width: 100%;
                position: relative;
            }
            ' . $watermark_css . '
            .invoice-section {
                margin-bottom: 20px;
            }
            .invoice-header {
                margin-bottom: 20px;
            }
            .invoice-content {
                margin-bottom: 0;
            }
            .invoice-footer {
                margin-bottom: 0;
                page-break-inside: avoid;
            }
            .invoice-header {
                page-break-inside: avoid;
            }
            .element {
                margin-bottom: 10px;
            }
            .element:last-child {
                margin-bottom: 0;
            }
            .columns-table {
                width: 100%;
                border-collapse: collapse;
                table-layout: fixed;
                margin-bottom: 10px;
            }
            .columns-table td {
                vertical-align: top;
            }
            .products-table {
                width: 100%;
                border-collapse: collapse;
                margin: 10px 0;
                page-break-inside: auto;
            }
            .products-table thead {
                display: table-header-group;
            }
            .products-table tbody {
                display: table-row-group;
            }
            .products-table tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }
            .products-table th,
            .products-table td {
                padding: 8px 12px;
                text-align: left;
                border-bottom: 1px solid #eeeeee;
            }
            .products-table th {
                font-weight: bold;
            }
            .products-table .text-right {
                text-align: right;
            }
            .label-value-table {
                width: 100%;
                border-collapse: collapse;
            }
            .label-value-table td {
                padding: 2px 0;
            }
            .label-value-table .label-cell {
                text-align: left;
            }
            .label-value-table .value-cell {
                text-align: right;
            }
            .total-row {
                font-weight: bold;
                font-size: 14px;
            }
            .divider {
                border: none;
                margin: 10px 0;
            }
            .text-left { text-align: left; }
            .text-center { text-align: center; }
            .text-right { text-align: right; }
            .signature-line {
                border-bottom: 1px solid #333333;
                width: 200px;
                margin-bottom: 5px;
                height: 40px;
            }
            .payment-status {
                display: inline-block;
                padding: 4px 12px;
                border-radius: 4px;
                font-weight: bold;
                text-transform: uppercase;
                font-size: 11px;
            }
            .payment-status.paid {
                background-color: #d4edda;
                color: #155724;
            }
            .payment-status.pending {
                background-color: #fff3cd;
                color: #856404;
            }
            .payment-status.failed {
                background-color: #f8d7da;
                color: #721c24;
            }
        ';

        return $css;
    }

    /**
     * Render a section.
     *
     * @param string $section  Section name (header, content, footer).
     * @param array  $elements All elements organized by section.
     * @return string HTML output.
     */
    private function renderSection( $section, $elements ) {
        $section_elements = isset( $elements[ $section ] ) ? $elements[ $section ] : array();

        if ( empty( $section_elements ) ) {
            return '';
        }

        // Build section inline styles from document settings.
        // Footer uses flexbox margin-top:auto to push to bottom (set in CSS class).
        // We use position:relative for all sections to support background images.
        // Note: position:fixed was removed as it causes overlap with content.
        $section_styles = array( 'position: relative' );

        // Check for background image FIRST - affects padding placement.
        $bg_image_key = $section . 'BackgroundImage';
        $bg_image     = $this->documentSettings[ $bg_image_key ] ?? '';
        $has_bg_image = ! empty( $bg_image );

        // Section padding - store separately if bg image exists.
        // When bg image exists, padding goes on content wrapper, not section div.
        $padding_key     = $section . 'Padding';
        $padding         = $this->documentSettings[ $padding_key ] ?? null;
        $section_padding = null;

        if ( $padding && is_array( $padding ) ) {
            if ( $has_bg_image ) {
                // Store for content wrapper - don't add to section div.
                $section_padding = $padding;
            } else {
                // No bg image - padding goes on section div as normal.
                $section_styles[] = sprintf(
                    'padding: %dpx %dpx %dpx %dpx',
                    intval( $padding['top'] ?? 0 ),
                    intval( $padding['right'] ?? 0 ),
                    intval( $padding['bottom'] ?? 0 ),
                    intval( $padding['left'] ?? 0 )
                );
            }
        }

        // Section background color.
        $bg_color_key = $section . 'BackgroundColor';
        $bg_color     = $this->documentSettings[ $bg_color_key ] ?? '';
        if ( $bg_color ) {
            $section_styles[] = 'background-color: ' . esc_attr( $bg_color );
        }

        $style_attr = ' style="' . esc_attr( implode( '; ', $section_styles ) ) . '"';

        $html = '<div class="invoice-section invoice-' . esc_attr( $section ) . '"' . $style_attr . '>';

        // Track if this is a fixed footer (for potential future use).
        $is_fixed_footer = ( $section === 'footer' && $this->mode === 'pdf' );

        // For sections with bg image, add inner wrapper with position:relative.
        // This creates the positioning context for position:absolute on the image.
        // This is essential for DomPDF - same pattern as ColumnsRenderer.
        if ( $has_bg_image ) {
            $html .= '<div style="position: relative;">';
        }

        if ( $has_bg_image ) {
            // Get custom positioning values in pixels for precise DomPDF control.
            $pos_x     = intval( $this->documentSettings[ $section . 'BackgroundPositionX' ] ?? 0 );
            $pos_y     = intval( $this->documentSettings[ $section . 'BackgroundPositionY' ] ?? 0 );
            $bg_scale  = intval( $this->documentSettings[ $section . 'BackgroundWidth' ] ?? 100 );

            // Calculate actual pixel width based on original image size and scale factor.
            // Scale: 100 = original size, 50 = half, 200 = double.
            $width_style = 'width: auto'; // Default to original size.
            $image_path  = $this->urlToPath( $bg_image );

            if ( $image_path && file_exists( $image_path ) ) {
                $image_info = @getimagesize( $image_path );
                if ( $image_info && isset( $image_info[0] ) ) {
                    $original_width = $image_info[0];
                    $scaled_width   = intval( $original_width * $bg_scale / 100 );
                    $width_style    = "width: {$scaled_width}px";
                }
            }

            // Use wrapper div with text-align:center for horizontal centering, then
            // shift the image by the X offset. The editor positions the background
            // with `background-position: calc(50% + Xpx)`, which shifts by the FULL
            // offset. We must NOT use `margin-left` here: a margin on a text-align
            // centered image is absorbed into the centered margin-box, so it only
            // shifts by X/2 (confirmed: -177px landed the image at +62pt instead of
            // -4pt). `position: relative; left` shifts by the full X, matching the
            // editor exactly.
            $wrapper_styles = array(
                'position: absolute',
                'z-index: 0',
                'left: 0',
                'right: 0',
                "top: {$pos_y}px",
                'text-align: center',
            );

            $img_styles = array(
                'position: relative',
                "left: {$pos_x}px",
                $width_style,
                'height: auto',
            );

            $html .= sprintf(
                '<div style="%s"><img src="%s" style="%s" /></div>',
                esc_attr( implode( '; ', $wrapper_styles ) ),
                esc_url( $bg_image ),
                esc_attr( implode( '; ', $img_styles ) )
            );
        }

        // Content wrapper - includes section padding when bg image exists.
        $content_wrapper_style = 'position: relative; z-index: 1;';
        if ( $section_padding ) {
            $content_wrapper_style .= sprintf(
                ' padding: %dpx %dpx %dpx %dpx;',
                intval( $section_padding['top'] ?? 0 ),
                intval( $section_padding['right'] ?? 0 ),
                intval( $section_padding['bottom'] ?? 0 ),
                intval( $section_padding['left'] ?? 0 )
            );
        }
        $html .= '<div style="' . esc_attr( $content_wrapper_style ) . '">';

        foreach ( $section_elements as $element ) {
            $html .= $this->renderElement( $element );
        }

        $html .= '</div>'; // Close content wrapper.

        // Close bg image wrapper if present.
        if ( $has_bg_image ) {
            $html .= '</div>';
        }

        $html .= '</div>'; // Close section div.

        return $html;
    }

    /**
     * Render a single element.
     *
     * Uses the RendererFactory to delegate to appropriate renderer.
     *
     * @param array $element Element data.
     * @return string HTML output.
     */
    private function renderElement( $element ) {
        if ( $this->factory ) {
            return $this->factory->render( $element );
        }
        return '';
    }

    /**
     * Filter elements by the current document type.
     *
     * Walks the section-keyed element map (header/content/footer) and removes
     * any element the schema does not allow for $this->documentType, recursing
     * into columns containers. No-op when no document type is set.
     *
     * @param array $elements Section-keyed element map.
     * @return array Filtered element map.
     */
    private function filterElementsByDocumentType( $elements ) {
        if ( empty( $this->documentType ) || ! is_array( $elements ) ) {
            return $elements;
        }

        $filtered = array();
        foreach ( $elements as $section => $section_elements ) {
            $filtered[ $section ] = is_array( $section_elements )
                ? $this->filterElementList( $section_elements )
                : $section_elements;
        }

        return $filtered;
    }

    /**
     * Filter a flat list of elements, recursing into columns children.
     *
     * @param array $list List of element arrays.
     * @return array Filtered list.
     */
    private function filterElementList( $list ) {
        $result = array();

        foreach ( $list as $element ) {
            if ( ! is_array( $element ) ) {
                continue;
            }

            $type = $element['element_type'] ?? ( $element['type'] ?? '' );

            if ( $type && ! SchemaLoader::is_element_allowed_in_type( $type, $this->documentType ) ) {
                continue;
            }

            // Recurse into columns container children.
            if ( 'columns' === $type && ! empty( $element['settings']['columns'] ) && is_array( $element['settings']['columns'] ) ) {
                $columns = array();
                foreach ( $element['settings']['columns'] as $column ) {
                    $columns[] = is_array( $column ) ? $this->filterElementList( $column ) : $column;
                }
                $element['settings']['columns'] = $columns;
            }

            $result[] = $element;
        }

        return $result;
    }

    /**
     * Convert URL to local file path.
     *
     * @param string $url Image URL.
     * @return string|false Local file path or false if not found.
     */
    private function urlToPath( $url ) {
        if ( empty( $url ) ) {
            return false;
        }

        // Get upload directory info.
        $upload_dir = wp_upload_dir();
        $base_url   = $upload_dir['baseurl'];
        $base_dir   = $upload_dir['basedir'];

        // Check if URL is from uploads directory.
        if ( strpos( $url, $base_url ) === 0 ) {
            return str_replace( $base_url, $base_dir, $url );
        }

        // The plugin's own bundled assets (predefined template images).
        $plugin_url = WPINVOICE_IBWC_URL;
        if ( strpos( $url, $plugin_url ) === 0 ) {
            return str_replace( $plugin_url, WPINVOICE_IBWC_PATH, $url );
        }

        // Anything else under wp-content (themes, other plugins).
        $content_url = content_url( '/' );
        if ( strpos( $url, $content_url ) === 0 ) {
            return str_replace( $content_url, trailingslashit( WP_CONTENT_DIR ), $url );
        }

        // No site_url()/ABSPATH fallback: URL and filesystem layouts only line
        // up for uploads, plugin and content URLs; anything else may live
        // outside those roots, and false just degrades to the image's own size.
        return false;
    }
}
