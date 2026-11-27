<?php
/**
 * Review request notice.
 *
 * @package RockyThemes\WPInvoicePro\Admin
 */

namespace RockyThemes\WPInvoicePro\Admin;

use RockyThemes\WPInvoicePro\Database\TemplateRepository;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Asks for a WordPress.org review once the store has created a few invoices.
 */
class ReviewNotice {

    /**
     * Invoices the store must have before the request appears.
     *
     * @var int
     */
    const THRESHOLD = 3;

    /**
     * User meta holding 'done' or the timestamp the request is snoozed until.
     *
     * @var string
     */
    const META_KEY = 'wpinvoice_review_notice';

    /**
     * Nonce action for the dismiss request.
     *
     * @var string
     */
    const NONCE_ACTION = 'wpinvoice_review_notice';

    /**
     * Review form on WordPress.org.
     *
     * @var string
     */
    const REVIEW_URL = 'https://wordpress.org/support/plugin/rockythemes-invoice-builder-for-woocommerce/reviews/#new-post';

    /**
     * ReviewNotice instance.
     *
     * @var ReviewNotice|null
     */
    private static $instance = null;

    /**
     * Capability required to see and dismiss the request.
     *
     * @var string
     */
    private $capability = 'manage_woocommerce';

    /**
     * Invoice count for this request.
     *
     * @var int|null
     */
    private $invoice_count = null;

    /**
     * Whether a usable invoice template exists, for this request.
     *
     * @var bool|null
     */
    private $has_invoice_template = null;

    /**
     * Get ReviewNotice instance.
     *
     * @return ReviewNotice
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_script' ) );
        add_action( 'admin_notices', array( $this, 'render' ) );
        add_action( 'wp_ajax_wpinvoice_review_notice', array( $this, 'ajax_dismiss' ) );
    }

    /**
     * Whether the current user should see the request on this screen.
     *
     * @return bool
     */
    private function should_show() {
        global $plugin_page;

        // The editor and the setup wizard stay free of notices.
        if ( ! in_array( $plugin_page, array( 'wpinvoice', 'wpinvoice-templates', 'wpinvoice-settings' ), true ) ) {
            return false;
        }

        if ( ! current_user_can( $this->capability ) ) {
            return false;
        }

        $state = get_user_meta( get_current_user_id(), self::META_KEY, true );
        if ( 'done' === $state || ( is_numeric( $state ) && (int) $state > time() ) ) {
            return false;
        }

        // Invoice numbers are assigned even with no template, so a store that never designed one is not asked.
        if ( ! $this->has_invoice_template() ) {
            return false;
        }

        return $this->get_invoice_count() >= self::THRESHOLD;
    }

    /**
     * Whether a default invoice template with at least one element exists.
     *
     * @return bool
     */
    private function has_invoice_template() {
        if ( null === $this->has_invoice_template ) {
            $template_repo = new TemplateRepository();
            $template      = $template_repo->get_default();

            $this->has_invoice_template = $template && ! empty( $template['elements'] );
        }

        return $this->has_invoice_template;
    }

    /**
     * Count the orders that have an invoice number.
     *
     * @return int
     */
    private function get_invoice_count() {
        if ( null === $this->invoice_count ) {
            // The meta_key shortcut works on both order stores; the posts store ignores meta_query.
            $result = wc_get_orders(
                array(
                    'limit'        => 1,
                    'return'       => 'ids',
                    'paginate'     => true,
                    'meta_key'     => '_wpinvoice_number', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
                    'meta_compare' => 'EXISTS',
                )
            );

            $this->invoice_count = is_object( $result ) ? (int) $result->total : 0;
        }

        return $this->invoice_count;
    }

    /**
     * Enqueue the dismiss script on the screens that show the request.
     *
     * @return void
     */
    public function enqueue_script() {
        if ( ! $this->should_show() ) {
            return;
        }

        wp_enqueue_script(
            'wpinvoice-pro-review-notice',
            WPINVOICE_IBWC_URL . 'assets/js/review-notice.js',
            array( 'jquery' ),
            WPINVOICE_IBWC_VERSION,
            true
        );
    }

    /**
     * Render the request.
     *
     * @return void
     */
    public function render() {
        if ( ! $this->should_show() ) {
            return;
        }

        $count = $this->get_invoice_count();
        ?>
        <div class="notice notice-info is-dismissible wpinvoice-review-notice" data-nonce="<?php echo esc_attr( wp_create_nonce( self::NONCE_ACTION ) ); ?>">
            <p>
                <?php
                echo esc_html(
                    sprintf(
                        /* translators: %s: number of invoices the store has created */
                        _n(
                            "You've created %s invoice with Invoice Builder. If it's been useful, a review on WordPress.org helps other store owners find it.",
                            "You've created %s invoices with Invoice Builder. If it's been useful, a review on WordPress.org helps other store owners find it.",
                            $count,
                            'rockythemes-invoice-builder-for-woocommerce'
                        ),
                        number_format_i18n( $count )
                    )
                );
                ?>
            </p>
            <p>
                <a href="<?php echo esc_url( self::REVIEW_URL ); ?>" class="button button-primary" target="_blank" rel="noopener noreferrer" data-choice="done"><?php esc_html_e( 'Leave a review', 'rockythemes-invoice-builder-for-woocommerce' ); ?></a>
                <button type="button" class="button" data-choice="later"><?php esc_html_e( 'Maybe later', 'rockythemes-invoice-builder-for-woocommerce' ); ?></button>
                <button type="button" class="button-link" data-choice="done"><?php esc_html_e( 'I already did', 'rockythemes-invoice-builder-for-woocommerce' ); ?></button>
            </p>
        </div>
        <?php
    }

    /**
     * AJAX handler: hide the request for good or for 30 days.
     *
     * @return void
     */
    public function ajax_dismiss() {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );

        if ( ! current_user_can( $this->capability ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ), 403 );
        }

        $choice = isset( $_POST['choice'] ) ? sanitize_key( wp_unslash( $_POST['choice'] ) ) : '';

        if ( 'done' === $choice ) {
            update_user_meta( get_current_user_id(), self::META_KEY, 'done' );
        } elseif ( 'later' === $choice ) {
            update_user_meta( get_current_user_id(), self::META_KEY, time() + MONTH_IN_SECONDS );
        } else {
            wp_send_json_error( null, 400 );
        }

        wp_send_json_success();
    }
}
