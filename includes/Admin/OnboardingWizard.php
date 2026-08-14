<?php
/**
 * Onboarding Wizard class.
 *
 * Handles the setup wizard for first-time users.
 *
 * @package RockyThemes\WPInvoicePro\Admin
 */

namespace RockyThemes\WPInvoicePro\Admin;

use RockyThemes\WPInvoicePro\Core\Activator;
use RockyThemes\WPInvoicePro\Core\Assets;
use RockyThemes\WPInvoicePro\Templates\PredefinedTemplateImporter;
use RockyThemes\WPInvoicePro\Templates\PredefinedTemplates;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class OnboardingWizard
 *
 * Setup wizard that guides users through initial configuration.
 */
class OnboardingWizard {


    /**
     * OnboardingWizard instance.
     *
     * @var OnboardingWizard|null
     */
    private static $instance = null;

    /**
     * Option name for wizard completion status.
     *
     * @var string
     */
    const WIZARD_COMPLETED_OPTION = 'wpinvoice_pro_wizard_completed';

    /**
     * Transient name for wizard redirect.
     *
     * @var string
     */
    const WIZARD_REDIRECT_TRANSIENT = 'wpinvoice_pro_wizard_redirect';

    /**
     * Capability required to access wizard.
     *
     * @var string
     */
    private $capability = 'manage_woocommerce';

    /**
     * Get OnboardingWizard instance.
     *
     * @return OnboardingWizard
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
        $this->init_hooks();
    }

    /**
     * Initialize hooks.
     *
     * @return void
     */
    private function init_hooks() {
        // Register wizard page.
        add_action( 'admin_menu', array( $this, 'register_wizard_page' ) );

        // AJAX handlers.
        add_action( 'wp_ajax_wpinvoice_wizard_save_company', array( $this, 'ajax_save_company' ) );
        add_action( 'wp_ajax_wpinvoice_wizard_save_email', array( $this, 'ajax_save_email_settings' ) );
        add_action( 'wp_ajax_wpinvoice_wizard_complete', array( $this, 'ajax_complete_wizard' ) );
        add_action( 'wp_ajax_wpinvoice_wizard_skip', array( $this, 'ajax_skip_wizard' ) );
        add_action( 'wp_ajax_wpinvoice_wizard_create_template', array( $this, 'ajax_create_template' ) );
        add_action( 'wp_ajax_wpinvoice_wizard_fetch_wc_info', array( $this, 'ajax_fetch_wc_info' ) );
    }

    /**
     * Register wizard page (hidden from menu).
     *
     * @return void
     */
    public function register_wizard_page() {
        add_submenu_page(
            '', // Hidden from menu (use empty string instead of null for PHP 8.1+ compatibility).
            __( 'Setup Wizard', 'rockythemes-invoice-builder-for-woocommerce' ),
            __( 'Setup Wizard', 'rockythemes-invoice-builder-for-woocommerce' ),
            $this->capability,
            'wpinvoice-wizard',
            array( $this, 'render_wizard_page' )
        );
    }

    /**
     * Check if wizard should be shown.
     *
     * @return bool
     */
    public function should_show_wizard() {
        return ! get_option( self::WIZARD_COMPLETED_OPTION, false );
    }

    /**
     * Mark wizard as completed.
     *
     * @return void
     */
    public function complete_wizard() {
        update_option( self::WIZARD_COMPLETED_OPTION, true );
    }

    /**
     * Reset wizard (for re-running).
     *
     * @return void
     */
    public function reset_wizard() {
        delete_option( self::WIZARD_COMPLETED_OPTION );
    }

    /**
     * Get demo templates data.
     *
     * @return array
     */
    private function get_demo_templates() {
        $templates = array(
            array(
                'id'        => 0,
                'name'      => __( 'Blank Template', 'rockythemes-invoice-builder-for-woocommerce' ),
                'image_url' => '',
            ),
        );

        foreach ( PredefinedTemplates::get_templates() as $tpl ) {
            $templates[] = array(
                'id'        => $tpl['id'],
                'name'      => $tpl['name'],
                'image_url' => $tpl['image_url'],
            );
        }

        return $templates;
    }

    /**
     * Render wizard page.
     *
     * @return void
     */
    public function render_wizard_page() {
        // Check permissions.
        if ( ! current_user_can( $this->capability ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'rockythemes-invoice-builder-for-woocommerce' ) );
        }


        // Get settings (merged with defaults so the wizard's company + email fields
        // reflect the out-of-the-box defaults on a fresh install).
        $settings = SettingsPage::get_instance()->get_settings();

        // Demo templates.
        $demo_templates = $this->get_demo_templates();

        // The page renders outside the admin chrome, so the styles and scripts
        // Assets::enqueue_wizard_assets() already queued are printed by hand
        // below — including the wpinvoiceWizard payload attached to the script.

        ?>
        <!DOCTYPE html>
        <html <?php language_attributes(); ?>>
        <head>
            <meta charset="<?php bloginfo( 'charset' ); ?>">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?php
            /* translators: %s: plugin name */
            printf( esc_html__( '%s Setup', 'rockythemes-invoice-builder-for-woocommerce' ), 'Invoice Builder' );
            ?></title>
            <?php wp_print_styles( array( 'dashicons', 'wpinvoice-pro-wizard' ) ); ?>
        </head>
        <body class="wpinvoice-wizard-body">
            <div class="wpinvoice-wizard-wrap">
                <!-- Header with Logo -->
                <div class="wpinvoice-wizard-header">
                    <div class="wizard-logo">
                        <span class="dashicons dashicons-media-document"></span>
                        <span class="logo-text">Invoice Builder</span>
                    </div>
                </div>

                <!-- Progress Bar -->
                <div class="wpinvoice-wizard-progress">
                    <div class="progress-step active" data-step="1">
                        <span class="step-number">1</span>
                        <span class="step-label"><?php esc_html_e( 'Template', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                    </div>
                    <div class="progress-line"></div>
                    <div class="progress-step" data-step="2">
                        <span class="step-number">2</span>
                        <span class="step-label"><?php esc_html_e( 'Company', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                    </div>
                    <div class="progress-line"></div>
                    <div class="progress-step" data-step="3">
                        <span class="step-number">3</span>
                        <span class="step-label"><?php esc_html_e( 'Email', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                    </div>
                    <div class="progress-line"></div>
                    <div class="progress-step" data-step="4">
                        <span class="step-number">4</span>
                        <span class="step-label"><?php esc_html_e( 'Done', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                    </div>
                </div>

                <!-- Step Content Container -->
                <div class="wpinvoice-wizard-content">

                    <!-- Step 1: Template Selection -->
                    <div class="wizard-step active" data-step="1">
                        <h2><?php esc_html_e( 'Choose Your Template', 'rockythemes-invoice-builder-for-woocommerce' ); ?></h2>
                        <p class="step-description"><?php esc_html_e( 'Select a professional template to get started, or create your own from scratch.', 'rockythemes-invoice-builder-for-woocommerce' ); ?></p>

                        <div class="template-grid">
                            <?php foreach ( $demo_templates as $template ) : ?>
                                <div class="template-card" data-template-id="<?php echo esc_attr( $template['id'] ); ?>">
                                    <div class="template-thumbnail">
                                        <?php if ( ! empty( $template['image_url'] ) ) : ?>
                                            <img src="<?php echo esc_url( $template['image_url'] ); ?>" alt="<?php echo esc_attr( $template['name'] ); ?>">
                                        <?php else : ?>
                                            <div class="blank-placeholder">
                                                <span class="dashicons dashicons-edit-large"></span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ( ! empty( $template['image_url'] ) ) : ?>
                                        <button type="button" class="template-preview-btn" title="<?php esc_attr_e( 'Preview', 'rockythemes-invoice-builder-for-woocommerce' ); ?>">
                                            <span class="dashicons dashicons-search"></span>
                                        </button>
                                        <?php endif; ?>
                                        <div class="template-selected-badge">
                                            <span class="dashicons dashicons-yes-alt"></span>
                                        </div>
                                    </div>
                                    <div class="template-name"><?php echo esc_html( $template['name'] ); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Template Preview -->
                        <div class="wizard-template-preview" style="display:none;">
                            <div class="wizard-preview-header">
                                <button type="button" class="wizard-preview-back">
                                    <span class="dashicons dashicons-arrow-left-alt"></span>
                                    <?php esc_html_e( 'Back', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                </button>
                                <h3 class="wizard-preview-title"></h3>
                                <div class="wizard-preview-nav">
                                    <button type="button" class="wizard-preview-nav-btn" data-direction="-1" disabled>
                                        <span class="dashicons dashicons-arrow-left-alt2"></span>
                                    </button>
                                    <button type="button" class="wizard-preview-nav-btn" data-direction="1">
                                        <span class="dashicons dashicons-arrow-right-alt2"></span>
                                    </button>
                                </div>
                            </div>
                            <div class="wizard-preview-body">
                                <img src="" alt="" class="wizard-preview-image">
                            </div>
                            <div class="wizard-preview-footer">
                                <button type="button" class="button button-primary wizard-preview-use">
                                    <?php esc_html_e( 'Use This Template', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                </button>
                            </div>
                        </div>

                        <div class="step-actions">
                            <button type="button" class="button wizard-back"><?php esc_html_e( 'Back', 'rockythemes-invoice-builder-for-woocommerce' ); ?></button>
                            <button type="button" class="button button-primary wizard-next" disabled><?php esc_html_e( 'Continue', 'rockythemes-invoice-builder-for-woocommerce' ); ?></button>
                        </div>
                    </div>

                    <!-- Step 2: Company Details -->
                    <div class="wizard-step" data-step="2">
                        <h2><?php esc_html_e( 'Company Information', 'rockythemes-invoice-builder-for-woocommerce' ); ?></h2>
                        <p class="step-description"><?php esc_html_e( 'This information will appear on your invoices. You can change it later in Settings.', 'rockythemes-invoice-builder-for-woocommerce' ); ?></p>

                        <button type="button" class="button wizard-fetch-wc" id="wizard-fetch-wc-info">
                            <span class="dashicons dashicons-download"></span>
                            <?php esc_html_e( 'Fetch from WooCommerce', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </button>
                        <span class="fetch-status"></span>

                        <form id="wizard-company-form" class="wizard-form">
                            <div class="form-row">
                                <label for="wizard-company-name"><?php esc_html_e( 'Company Name', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                                <input type="text" name="company_name" id="wizard-company-name" value="<?php echo esc_attr( $settings['company_name'] ?? '' ); ?>">
                            </div>
                            <div class="form-row">
                                <label for="wizard-company-address"><?php esc_html_e( 'Address', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                                <textarea name="company_address" id="wizard-company-address" rows="3"><?php echo esc_textarea( $settings['company_address'] ?? '' ); ?></textarea>
                            </div>
                            <div class="form-row form-row-half">
                                <div>
                                    <label for="wizard-company-phone"><?php esc_html_e( 'Phone', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                                    <input type="text" name="company_phone" id="wizard-company-phone" value="<?php echo esc_attr( $settings['company_phone'] ?? '' ); ?>">
                                </div>
                                <div>
                                    <label for="wizard-company-email"><?php esc_html_e( 'Email', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                                    <input type="email" name="company_email" id="wizard-company-email" value="<?php echo esc_attr( $settings['company_email'] ?? '' ); ?>">
                                </div>
                            </div>
                            <div class="form-row">
                                <label for="wizard-company-tax-id"><?php esc_html_e( 'Tax ID / VAT Number', 'rockythemes-invoice-builder-for-woocommerce' ); ?> <span class="optional">(<?php esc_html_e( 'optional', 'rockythemes-invoice-builder-for-woocommerce' ); ?>)</span></label>
                                <input type="text" name="company_tax_id" id="wizard-company-tax-id" value="<?php echo esc_attr( $settings['company_tax_id'] ?? '' ); ?>">
                            </div>
                        </form>

                        <div class="step-actions">
                            <button type="button" class="button wizard-back"><?php esc_html_e( 'Back', 'rockythemes-invoice-builder-for-woocommerce' ); ?></button>
                            <button type="button" class="button button-primary wizard-next"><?php esc_html_e( 'Continue', 'rockythemes-invoice-builder-for-woocommerce' ); ?></button>
                        </div>
                    </div>

                    <!-- Step 3: Email Settings -->
                    <div class="wizard-step" data-step="3">
                        <h2><?php esc_html_e( 'Email & Automation', 'rockythemes-invoice-builder-for-woocommerce' ); ?></h2>
                        <p class="step-description"><?php esc_html_e( 'Choose which WooCommerce emails include the invoice and receipt PDF, when invoices are generated, and whether customers can download documents from My Account. You can change all of this later in Settings → Email Settings.', 'rockythemes-invoice-builder-for-woocommerce' ); ?></p>

                        <?php
                        $wizard_email_types = array(
                            'customer_completed_order'  => __( 'Completed Order', 'rockythemes-invoice-builder-for-woocommerce' ),
                            'customer_processing_order' => __( 'Processing Order', 'rockythemes-invoice-builder-for-woocommerce' ),
                            'customer_invoice'          => __( 'Customer Invoice', 'rockythemes-invoice-builder-for-woocommerce' ),
                            'customer_on_hold_order'    => __( 'On-Hold Order', 'rockythemes-invoice-builder-for-woocommerce' ),
                        );
                        $wizard_invoice_types = (array) ( $settings['email_types'] ?? array() );
                        $wizard_receipt_types = (array) ( $settings['receipt_email_types'] ?? array() );
                        $wizard_gen_statuses  = (array) ( $settings['auto_generate_statuses'] ?? array() );
                        ?>

                        <form id="wizard-email-form" class="wizard-form">

                            <!-- Attach Invoice to Emails -->
                            <div class="wizard-email-group">
                                <label class="wizard-toggle">
                                    <input type="checkbox" name="attach_to_emails" id="wizard-attach-invoice" value="1" <?php checked( ! empty( $settings['attach_to_emails'] ) ); ?>>
                                    <span class="wizard-toggle-text">
                                        <strong><?php esc_html_e( 'Attach invoice PDF to emails', 'rockythemes-invoice-builder-for-woocommerce' ); ?></strong>
                                        <small><?php esc_html_e( 'Automatically attach the invoice PDF to the selected WooCommerce order emails.', 'rockythemes-invoice-builder-for-woocommerce' ); ?></small>
                                    </span>
                                </label>
                                <div class="wizard-subfields wizard-email-types"<?php echo empty( $settings['attach_to_emails'] ) ? ' style="display:none;"' : ''; ?>>
                                    <span class="wizard-subfields-label"><?php esc_html_e( 'Send invoice with:', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                                    <?php foreach ( $wizard_email_types as $wt_value => $wt_label ) : ?>
                                        <label class="wizard-checkbox">
                                            <input type="checkbox" name="email_types[]" value="<?php echo esc_attr( $wt_value ); ?>" <?php checked( in_array( $wt_value, $wizard_invoice_types, true ) ); ?>>
                                            <?php echo esc_html( $wt_label ); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Attach Receipt to Emails -->
                            <div class="wizard-email-group">
                                <label class="wizard-toggle">
                                    <input type="checkbox" name="attach_receipt_to_emails" id="wizard-attach-receipt" value="1" <?php checked( ! empty( $settings['attach_receipt_to_emails'] ) ); ?>>
                                    <span class="wizard-toggle-text">
                                        <strong><?php esc_html_e( 'Attach receipt PDF to emails', 'rockythemes-invoice-builder-for-woocommerce' ); ?></strong>
                                        <small><?php esc_html_e( 'Automatically attach the receipt PDF to the selected WooCommerce order emails.', 'rockythemes-invoice-builder-for-woocommerce' ); ?></small>
                                    </span>
                                </label>
                                <div class="wizard-subfields wizard-receipt-email-types"<?php echo empty( $settings['attach_receipt_to_emails'] ) ? ' style="display:none;"' : ''; ?>>
                                    <span class="wizard-subfields-label"><?php esc_html_e( 'Send receipt with:', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                                    <?php foreach ( $wizard_email_types as $wt_value => $wt_label ) : ?>
                                        <label class="wizard-checkbox">
                                            <input type="checkbox" name="receipt_email_types[]" value="<?php echo esc_attr( $wt_value ); ?>" <?php checked( in_array( $wt_value, $wizard_receipt_types, true ) ); ?>>
                                            <?php echo esc_html( $wt_label ); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Auto-Generate Invoice -->
                            <div class="wizard-email-group">
                                <label class="wizard-toggle">
                                    <input type="checkbox" name="auto_generate_invoice" id="wizard-auto-generate" value="1" <?php checked( ! empty( $settings['auto_generate_invoice'] ) ); ?>>
                                    <span class="wizard-toggle-text">
                                        <strong><?php esc_html_e( 'Auto-generate invoice number', 'rockythemes-invoice-builder-for-woocommerce' ); ?></strong>
                                        <small><?php esc_html_e( 'Assign an invoice number automatically when an order reaches the selected status.', 'rockythemes-invoice-builder-for-woocommerce' ); ?></small>
                                    </span>
                                </label>
                                <div class="wizard-subfields wizard-auto-gen-statuses"<?php echo empty( $settings['auto_generate_invoice'] ) ? ' style="display:none;"' : ''; ?>>
                                    <span class="wizard-subfields-label"><?php esc_html_e( 'Generate on status:', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                                    <?php
                                    $wizard_status_options = array(
                                        'pending'    => __( 'Pending Payment', 'rockythemes-invoice-builder-for-woocommerce' ),
                                        'processing' => __( 'Processing', 'rockythemes-invoice-builder-for-woocommerce' ),
                                        'on-hold'    => __( 'On Hold', 'rockythemes-invoice-builder-for-woocommerce' ),
                                        'completed'  => __( 'Completed', 'rockythemes-invoice-builder-for-woocommerce' ),
                                    );
                                    foreach ( $wizard_status_options as $ws_value => $ws_label ) :
                                        ?>
                                        <label class="wizard-checkbox">
                                            <input type="checkbox" name="auto_generate_statuses[]" value="<?php echo esc_attr( $ws_value ); ?>" <?php checked( in_array( $ws_value, $wizard_gen_statuses, true ) ); ?>>
                                            <?php echo esc_html( $ws_label ); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Customer Downloads -->
                            <div class="wizard-email-group">
                                <label class="wizard-toggle">
                                    <input type="checkbox" name="enable_customer_downloads" id="wizard-customer-downloads" value="1" <?php checked( empty( $settings['disable_customer_downloads'] ) ); ?>>
                                    <span class="wizard-toggle-text">
                                        <strong><?php esc_html_e( 'Enable customer downloads', 'rockythemes-invoice-builder-for-woocommerce' ); ?></strong>
                                        <small><?php esc_html_e( 'Show invoice download buttons in the customer My Account area.', 'rockythemes-invoice-builder-for-woocommerce' ); ?></small>
                                    </span>
                                </label>
                            </div>

                        </form>

                        <div class="step-actions">
                            <button type="button" class="button wizard-back"><?php esc_html_e( 'Back', 'rockythemes-invoice-builder-for-woocommerce' ); ?></button>
                            <button type="button" class="button button-primary wizard-next"><?php esc_html_e( 'Continue', 'rockythemes-invoice-builder-for-woocommerce' ); ?></button>
                        </div>
                    </div>

                    <!-- Step 4: Completion -->
                    <div class="wizard-step" data-step="4">
                        <div class="completion-icon">
                            <span class="dashicons dashicons-yes-alt"></span>
                        </div>
                        <h2><?php esc_html_e( "You're All Set!", 'rockythemes-invoice-builder-for-woocommerce' ); ?></h2>
                        <p class="step-description"><?php esc_html_e( 'Your invoice template is ready to use. You can customize it anytime from the template editor.', 'rockythemes-invoice-builder-for-woocommerce' ); ?></p>

                        <div class="completion-summary">
                            <div class="summary-item">
                                <span class="dashicons dashicons-yes-alt"></span>
                                <span class="summary-text">
                                    <?php esc_html_e( 'Template created:', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                    <strong class="template-name-display">-</strong>
                                </span>
                            </div>
                            <div class="summary-item">
                                <span class="dashicons dashicons-yes-alt"></span>
                                <span class="summary-text"><?php esc_html_e( 'Company details saved', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                            </div>
                            <div class="summary-item">
                                <span class="dashicons dashicons-yes-alt"></span>
                                <span class="summary-text"><?php esc_html_e( 'Email settings saved', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                            </div>
                        </div>

                        <div class="step-actions">
                            <button type="button" class="button button-primary button-hero wizard-finish">
                                <?php esc_html_e( 'Go to Dashboard', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                            </button>
                        </div>
                    </div>

                </div>

                <!-- Footer -->
                <div class="wpinvoice-wizard-footer">
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpinvoice' ) ); ?>" class="wizard-skip-all">
                        <?php esc_html_e( 'Skip setup wizard', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </a>
                </div>
            </div>

            <!-- Confetti Canvas -->
            <canvas id="confetti-canvas"></canvas>

            <?php wp_print_scripts( array( 'wpinvoice-pro-wizard' ) ); ?>
        </body>
        </html>
        <?php
    }

    /**
     * AJAX handler: Save company details.
     *
     * @return void
     */
    public function ajax_save_company() {
        check_ajax_referer( 'wpinvoice_wizard_nonce', 'nonce' );

        if ( ! current_user_can( $this->capability ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        // Get existing settings.
        $settings = get_option( 'wpinvoice_pro_settings', array() );

        // Update company fields.
        $settings['company_name']    = isset( $_POST['company_name'] ) ? sanitize_text_field( wp_unslash( $_POST['company_name'] ) ) : '';
        $settings['company_address'] = isset( $_POST['company_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['company_address'] ) ) : '';
        $settings['company_phone']   = isset( $_POST['company_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['company_phone'] ) ) : '';
        $settings['company_email']   = isset( $_POST['company_email'] ) ? sanitize_email( wp_unslash( $_POST['company_email'] ) ) : '';
        $settings['company_tax_id']  = isset( $_POST['company_tax_id'] ) ? sanitize_text_field( wp_unslash( $_POST['company_tax_id'] ) ) : '';

        // Save settings.
        update_option( 'wpinvoice_pro_settings', $settings );

        wp_send_json_success( array( 'message' => __( 'Company details saved.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
    }

    /**
     * AJAX handler: Save email & automation settings from the wizard.
     *
     * Mirrors the Email Settings tab of the main Settings page. Note the inverted
     * `enable_customer_downloads` (positive UI) -> `disable_customer_downloads` (stored) flag.
     *
     * @return void
     */
    public function ajax_save_email_settings() {
        check_ajax_referer( 'wpinvoice_wizard_nonce', 'nonce' );

        if ( ! current_user_can( $this->capability ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        // Get existing settings.
        $settings = get_option( 'wpinvoice_pro_settings', array() );

        $valid_email_types = array(
            'customer_completed_order',
            'customer_processing_order',
            'customer_invoice',
            'customer_on_hold_order',
        );
        $valid_statuses = array( 'pending', 'processing', 'on-hold', 'completed' );

        // Invoice attachment.
        $settings['attach_to_emails'] = ! empty( $_POST['attach_to_emails'] );
        $settings['email_types']      = isset( $_POST['email_types'] )
            ? array_values( array_intersect( array_map( 'sanitize_key', (array) wp_unslash( $_POST['email_types'] ) ), $valid_email_types ) )
            : array();

        // Receipt attachment.
        $settings['attach_receipt_to_emails'] = ! empty( $_POST['attach_receipt_to_emails'] );
        $settings['receipt_email_types']      = isset( $_POST['receipt_email_types'] )
            ? array_values( array_intersect( array_map( 'sanitize_key', (array) wp_unslash( $_POST['receipt_email_types'] ) ), $valid_email_types ) )
            : array();

        // Auto-generate invoice.
        $settings['auto_generate_invoice']  = ! empty( $_POST['auto_generate_invoice'] );
        $settings['auto_generate_statuses'] = isset( $_POST['auto_generate_statuses'] )
            ? array_values( array_intersect( array_map( 'sanitize_key', (array) wp_unslash( $_POST['auto_generate_statuses'] ) ), $valid_statuses ) )
            : array();

        // Customer downloads (positive UI checkbox maps to the stored negative flag).
        $settings['disable_customer_downloads'] = empty( $_POST['enable_customer_downloads'] );

        // Save settings.
        update_option( 'wpinvoice_pro_settings', $settings );

        wp_send_json_success( array( 'message' => __( 'Email settings saved.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
    }

    /**
     * AJAX handler: Create template.
     *
     * @return void
     */
    public function ajax_create_template() {
        check_ajax_referer( 'wpinvoice_wizard_nonce', 'nonce' );

        if ( ! current_user_can( $this->capability ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $template_id   = isset( $_POST['template_id'] ) ? absint( $_POST['template_id'] ) : 0;
        $template_name = isset( $_POST['template_name'] ) ? sanitize_text_field( wp_unslash( $_POST['template_name'] ) ) : '';

        global $wpdb;
        $table_name = $wpdb->prefix . 'wpinvoice_templates';

        // Blank Template (id=0): reuse the existing one from activation.
        if ( 0 === $template_id ) {
            $blank_id = (int) get_option( 'wpinvoice_pro_blank_template_id', 0 );

            if ( $blank_id > 0 ) {
                $exists = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom plugin table with no WP_Query equivalent, and the wizard has to see rows created earlier in the same run.
                    $wpdb->prepare(
                        "SELECT id FROM %i WHERE id = %d AND status = 'active'",
                        $table_name,
                        $blank_id
                    )
                );

                if ( $exists ) {
                    // Set Blank Template as default.
                    $wpdb->update( $table_name, array( 'is_default' => 1 ), array( 'id' => $blank_id ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
                    $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom plugin table with no WP_Query equivalent; clearing the other default rows is a single write that must not be cached.
                        $wpdb->prepare(
                            "UPDATE %i SET is_default = 0 WHERE id != %d AND type = 'invoice'",
                            $table_name,
                            $blank_id
                        )
                    );

                    wp_send_json_success(
                        array(
                            'template_id' => $blank_id,
                            'message'     => __( 'Blank Template set as default.', 'rockythemes-invoice-builder-for-woocommerce' ),
                            'name'        => 'Blank Template',
                        )
                    );
                }
            }

            // Blank Template missing — create via Activator and retry.
            Activator::ensure_blank_template();
            $blank_id = (int) get_option( 'wpinvoice_pro_blank_template_id', 0 );

            if ( $blank_id > 0 ) {
                $wpdb->update( $table_name, array( 'is_default' => 1 ), array( 'id' => $blank_id ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
                $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom plugin table with no WP_Query equivalent; clearing the other default rows is a single write that must not be cached.
                    $wpdb->prepare(
                        "UPDATE %i SET is_default = 0 WHERE id != %d AND type = 'invoice'",
                        $table_name,
                        $blank_id
                    )
                );

                wp_send_json_success(
                    array(
                        'template_id' => $blank_id,
                        'message'     => __( 'Blank Template set as default.', 'rockythemes-invoice-builder-for-woocommerce' ),
                        'name'        => 'Blank Template',
                    )
                );
            }

            wp_send_json_error( array( 'message' => __( 'Failed to create template.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        // Predefined template (id > 0): get name from demo list.
        if ( empty( $template_name ) ) {
            $demo_templates = $this->get_demo_templates();
            foreach ( $demo_templates as $demo ) {
                if ( $demo['id'] === $template_id ) {
                    $template_name = $demo['name'];
                    break;
                }
            }
        }

        if ( empty( $template_name ) ) {
            $template_name = __( 'My Invoice Template', 'rockythemes-invoice-builder-for-woocommerce' );
        }

        // Check if template with same name already exists (prevent duplicates when re-running wizard).
        $existing = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom plugin table with no WP_Query equivalent, and the wizard has to see rows created earlier in the same run.
            $wpdb->prepare(
                "SELECT id FROM %i WHERE name = %s AND status = 'active' LIMIT 1",
                $table_name,
                $template_name
            )
        );

        if ( $existing ) {
            wp_send_json_success(
                array(
                    'template_id' => $existing->id,
                    'message'     => __( 'Template already exists.', 'rockythemes-invoice-builder-for-woocommerce' ),
                )
            );
        }

        // Import via the shared predefined-template pipeline (free-flag check,
        // design fetch, create + elements, default flag). Nothing is created
        // when the design cannot be fetched.
        $importer = new PredefinedTemplateImporter();
        $result   = $importer->import( array(
            'id'         => $template_id,
            'name'       => $template_name,
            'type'       => 'invoice',
            'is_default' => true,
        ) );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        wp_send_json_success(
            array(
                'message'     => __( 'Template created successfully!', 'rockythemes-invoice-builder-for-woocommerce' ),
                'template_id' => $result['id'],
                'name'        => $result['name'],
            )
        );
    }

    /**
     * AJAX handler: Complete wizard.
     *
     * @return void
     */
    public function ajax_complete_wizard() {
        check_ajax_referer( 'wpinvoice_wizard_nonce', 'nonce' );

        if ( ! current_user_can( $this->capability ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        // Mark wizard as completed.
        $this->complete_wizard();

        wp_send_json_success(
            array(
                'message'      => __( 'Setup complete!', 'rockythemes-invoice-builder-for-woocommerce' ),
                'redirect_url' => admin_url( 'admin.php?page=wpinvoice' ),
            )
        );
    }

    /**
     * AJAX handler: Skip wizard.
     *
     * @return void
     */
    public function ajax_skip_wizard() {
        check_ajax_referer( 'wpinvoice_wizard_nonce', 'nonce' );

        if ( ! current_user_can( $this->capability ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        // Mark wizard as completed (skipped).
        $this->complete_wizard();

        wp_send_json_success(
            array(
                'message'      => __( 'Wizard skipped.', 'rockythemes-invoice-builder-for-woocommerce' ),
                'redirect_url' => admin_url( 'admin.php?page=wpinvoice' ),
            )
        );
    }

    /**
     * AJAX handler: Fetch WooCommerce info.
     *
     * @return void
     */
    public function ajax_fetch_wc_info() {
        check_ajax_referer( 'wpinvoice_wizard_nonce', 'nonce' );

        if ( ! current_user_can( $this->capability ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        // Get site/company name.
        $company_name = get_option( 'blogname', '' );

        // Get WooCommerce store address.
        $address_parts   = array();
        $store_address   = get_option( 'woocommerce_store_address', '' );
        $store_address_2 = get_option( 'woocommerce_store_address_2', '' );
        $store_city      = get_option( 'woocommerce_store_city', '' );
        $store_postcode  = get_option( 'woocommerce_store_postcode', '' );
        $store_country   = get_option( 'woocommerce_default_country', '' );

        // Build address.
        if ( $store_address ) {
            $address_parts[] = $store_address;
        }
        if ( $store_address_2 ) {
            $address_parts[] = $store_address_2;
        }

        $city_line = array();
        if ( $store_city ) {
            $city_line[] = $store_city;
        }
        if ( $store_postcode ) {
            $city_line[] = $store_postcode;
        }
        if ( ! empty( $city_line ) ) {
            $address_parts[] = implode( ', ', $city_line );
        }

        // Get country name.
        if ( $store_country && function_exists( 'WC' ) ) {
            $country_code = explode( ':', $store_country )[0];
            $countries    = WC()->countries->get_countries();
            if ( isset( $countries[ $country_code ] ) ) {
                $address_parts[] = $countries[ $country_code ];
            }
        }

        $company_address = implode( "\n", $address_parts );

        // Get email.
        $company_email = get_option( 'woocommerce_email_from_address', '' );
        if ( empty( $company_email ) ) {
            $company_email = get_option( 'admin_email', '' );
        }

        wp_send_json_success(
            array(
                'company_name'    => $company_name,
                'company_address' => $company_address,
                'company_email'   => $company_email,
            )
        );
    }
}
