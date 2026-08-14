<?php
/**
 * Settings Page class.
 *
 * Handles the plugin settings page.
 *
 * @package RockyThemes\WPInvoicePro\Admin
 */

namespace RockyThemes\WPInvoicePro\Admin;

use RockyThemes\WPInvoicePro\Core\Activator;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class SettingsPage
 *
 * Manages plugin settings UI and storage.
 */
class SettingsPage {


    /**
     * Settings option name.
     *
     * @var string
     */
    const OPTION_NAME = 'wpinvoice_pro_settings';

    /**
     * Default settings.
     *
     * @var array
     */
    private $defaults = array(
        // Company details
        'company_name'    => '',
        'company_address' => '',
        'company_phone'   => '',
        'company_email'   => '',
        'company_tax_id'  => '',
        'company_logo'    => '',

        // Invoice numbering
        'invoice_number_mode'   => 'woocommerce', // woocommerce or custom
        'invoice_number_prefix' => 'INV-',
        'invoice_number_suffix' => '',
        'invoice_number_start'  => 1,
        'invoice_number_padding' => 4,
        'invoice_number_reset'  => 'never', // never, yearly, monthly


        // Email settings
        'attach_to_emails'      => true,
        'email_types'           => array( 'customer_completed_order' ),

        // Receipt email attachment
        'attach_receipt_to_emails' => true,
        'receipt_email_types'      => array( 'customer_completed_order', 'customer_processing_order' ),


        // Auto-generate invoice
        'auto_generate_invoice'   => true,
        'auto_generate_statuses'  => array( 'processing', 'completed' ),

        // Customer downloads
        'disable_customer_downloads' => false,

        // PDF settings
        'pdf_paper_size'   => 'A4',
        'default_orientation' => 'portrait',
    );

    /**
     * SettingsPage instance.
     *
     * @var SettingsPage|null
     */
    private static $instance = null;

    /**
     * Get SettingsPage instance.
     *
     * @return SettingsPage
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
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'wp_ajax_wpinvoice_save_settings', array( $this, 'ajax_save_settings' ) );
        add_action( 'wp_ajax_wpinvoice_fetch_woocommerce_info', array( $this, 'ajax_fetch_woocommerce_info' ) );
    }

    /**
     * Register settings.
     *
     * @return void
     */
    public function register_settings() {
        register_setting(
            'wpinvoice_pro_settings_group',
            self::OPTION_NAME,
            array(
                'type'              => 'array',
                'sanitize_callback' => array( $this, 'sanitize_settings' ),
                'default'           => $this->defaults,
            )
        );
    }

    /**
     * Get all settings.
     *
     * @return array
     */
    public function get_settings() {
        $settings = get_option( self::OPTION_NAME, array() );
        return wp_parse_args( $settings, $this->defaults );
    }

    /**
     * Get a single setting.
     *
     * @param string $key     Setting key.
     * @param mixed  $default Default value.
     * @return mixed
     */
    public function get( $key, $default = null ) {
        $settings = $this->get_settings();

        if ( isset( $settings[ $key ] ) ) {
            return $settings[ $key ];
        }

        return $default ?? ( $this->defaults[ $key ] ?? null );
    }

    /**
     * Update settings.
     *
     * @param array $new_settings Settings to update.
     * @return bool True on success or if no change was needed.
     */
    public function update_settings( $new_settings ) {
        $current_settings = $this->get_settings();
        $settings = wp_parse_args( $new_settings, $current_settings );
        $settings = $this->sanitize_settings( $settings );

        // update_option returns false if value is unchanged, so we check if update succeeded OR if values match.
        $result = update_option( self::OPTION_NAME, $settings );

        // If result is false, check if it's because the value is unchanged (which is not an error).
        if ( ! $result ) {
            $stored = get_option( self::OPTION_NAME );
            // If stored value matches what we tried to save, it's not an error.
            return $stored === $settings;
        }

        return $result;
    }

    /**
     * Sanitize settings.
     *
     * @param array $settings Settings to sanitize.
     * @return array
     */
    public function sanitize_settings( $settings ) {
        /*
         * Start from what is stored rather than from an empty array. This is a
         * sanitize_option_ filter, so it intercepts every write to the shared
         * settings option - including writes on a site that also holds the paid
         * build, whose settings array carries keys this build knows nothing
         * about. Rebuilding from scratch would drop them on the first Save.
         * Every key this build does know is overwritten below regardless.
         */
        $sanitized = (array) get_option( self::OPTION_NAME, array() );

        // Company details
        $sanitized['company_name']    = sanitize_text_field( $settings['company_name'] ?? '' );
        $sanitized['company_address'] = sanitize_textarea_field( $settings['company_address'] ?? '' );
        $sanitized['company_phone']   = sanitize_text_field( $settings['company_phone'] ?? '' );
        $sanitized['company_email']   = sanitize_email( $settings['company_email'] ?? '' );
        $sanitized['company_tax_id']  = sanitize_text_field( $settings['company_tax_id'] ?? '' );
        $sanitized['company_logo']    = absint( $settings['company_logo'] ?? 0 );

        // Invoice numbering
        $sanitized['invoice_number_mode'] = in_array(
            $settings['invoice_number_mode'] ?? '',
            array( 'woocommerce', 'custom' ),
            true
        ) ? $settings['invoice_number_mode'] : 'woocommerce';

        $sanitized['invoice_number_prefix']  = sanitize_text_field( $settings['invoice_number_prefix'] ?? '' );
        $sanitized['invoice_number_suffix']  = sanitize_text_field( $settings['invoice_number_suffix'] ?? '' );
        $sanitized['invoice_number_start']   = absint( $settings['invoice_number_start'] ?? 1 );
        $sanitized['invoice_number_padding'] = min( 10, max( 1, absint( $settings['invoice_number_padding'] ?? 4 ) ) );

        $sanitized['invoice_number_reset'] = in_array(
            $settings['invoice_number_reset'] ?? '',
            array( 'never', 'yearly', 'monthly' ),
            true
        ) ? $settings['invoice_number_reset'] : 'never';


        // Email settings
        $sanitized['attach_to_emails'] = ! empty( $settings['attach_to_emails'] );

        $valid_email_types = array(
            'customer_completed_order',
            'customer_processing_order',
            'customer_invoice',
            'customer_on_hold_order',
        );
        $sanitized['email_types'] = array_intersect(
            (array) ( $settings['email_types'] ?? array() ),
            $valid_email_types
        );

        // Receipt email attachment settings
        $sanitized['attach_receipt_to_emails'] = ! empty( $settings['attach_receipt_to_emails'] );
        $sanitized['receipt_email_types'] = array_intersect(
            (array) ( $settings['receipt_email_types'] ?? array() ),
            $valid_email_types
        );


        // Auto-generate invoice settings
        $sanitized['auto_generate_invoice'] = ! empty( $settings['auto_generate_invoice'] );

        $valid_statuses = array( 'pending', 'processing', 'on-hold', 'completed' );
        $sanitized['auto_generate_statuses'] = array_intersect(
            (array) ( $settings['auto_generate_statuses'] ?? array() ),
            $valid_statuses
        );

        // Customer downloads
        $sanitized['disable_customer_downloads'] = ! empty( $settings['disable_customer_downloads'] );

        // PDF settings
        $sanitized['pdf_paper_size'] = in_array(
            $settings['pdf_paper_size'] ?? '',
            array( 'A4', 'A3', 'Letter', 'Legal' ),
            true
        ) ? $settings['pdf_paper_size'] : 'A4';

        $sanitized['default_orientation'] = in_array(
            $settings['default_orientation'] ?? '',
            array( 'portrait', 'landscape' ),
            true
        ) ? $settings['default_orientation'] : 'portrait';

        return $sanitized;
    }

    /**
     * Render settings page.
     *
     * @return void
     */
    public function render() {
        $settings = $this->get_settings();
        $active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'company'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        ?>
        <div class="wpinvoice-settings-page">
            <ul class="subsubsub wpinvoice-settings-subnav">
                <li>
                    <a href="?page=wpinvoice-settings&tab=company"
                       class="<?php echo 'company' === $active_tab ? 'current' : ''; ?>">
                        <?php esc_html_e( 'Company Details', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </a> |
                </li>
                <li>
                    <a href="?page=wpinvoice-settings&tab=invoice"
                       class="<?php echo 'invoice' === $active_tab ? 'current' : ''; ?>">
                        <?php esc_html_e( 'Numbering', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </a> |
                </li>
                <li>
                    <a href="?page=wpinvoice-settings&tab=email"
                       class="<?php echo 'email' === $active_tab ? 'current' : ''; ?>">
                        <?php esc_html_e( 'Email Settings', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </a> |
                </li>
                <li>
                    <a href="?page=wpinvoice-settings&tab=pdf"
                       class="<?php echo 'pdf' === $active_tab ? 'current' : ''; ?>">
                        <?php esc_html_e( 'PDF Settings', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </a> |
                </li>
                <li>
                    <a href="?page=wpinvoice-settings&tab=assignments"
                       class="<?php echo 'assignments' === $active_tab ? 'current' : ''; ?>">
                        <?php esc_html_e( 'Template Assignments', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </a> |
                </li>
                <?php if ( current_user_can( 'activate_plugins' ) ) : ?>
                <li>
                    <a href="?page=wpinvoice-settings&tab=advanced"
                       class="<?php echo 'advanced' === $active_tab ? 'current' : ''; ?>">
                        <?php esc_html_e( 'Advanced', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
            <br class="clear">

            <form method="post" action="" id="wpinvoice-settings-form">
                <?php wp_nonce_field( 'wpinvoice_settings_nonce', 'wpinvoice_nonce' ); ?>

                <div class="wpinvoice-settings-content">
                    <?php
                    switch ( $active_tab ) {
                        case 'invoice':
                            $this->render_invoice_tab( $settings );
                            break;
                        case 'email':
                            $this->render_email_tab( $settings );
                            break;
                        case 'pdf':
                            $this->render_pdf_tab( $settings );
                            break;
                        case 'assignments':
                            $this->render_assignments_tab();
                            break;
                        case 'advanced':
                            $this->render_advanced_tab();
                            break;
                        case 'company':
                        default:
                            $this->render_company_tab( $settings );
                            break;
                    }
                    ?>
                </div>

                <p class="submit">
                    <button type="submit" class="button button-primary wpinvoice-save-settings">
                        <?php esc_html_e( 'Save Settings', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </button>
                    <span class="wpinvoice-save-status"></span>
                </p>
            </form>

            <!-- Setup Wizard Link -->
            <div class="wpinvoice-wizard-link-section">
                <hr style="margin: 30px 0;">
                <p>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpinvoice-wizard' ) ); ?>" class="button">
                        <span class="dashicons dashicons-admin-generic"></span>
                        <?php esc_html_e( 'Run Setup Wizard Again', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </a>
                    <span class="description" style="margin-left: 10px;">
                        <?php esc_html_e( 'Re-run the initial setup wizard to reconfigure your settings.', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </span>
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Render company details tab.
     *
     * @param array $settings Current settings.
     * @return void
     */
    private function render_company_tab( $settings ) {
        ?>
        <input type="hidden" name="current_tab" value="company">
        <div class="wpinvoice-company-header">
            <p class="description">
                <?php esc_html_e( 'Enter your company details. These will be used in your invoices.', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
            </p>
            <button type="button" class="button wpinvoice-fetch-wc-info">
                <span class="dashicons dashicons-download" style="margin-top: 3px; margin-right: 3px;"></span>
                <?php esc_html_e( 'Fetch WooCommerce Info', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
            </button>
            <span class="wpinvoice-fetch-status"></span>
        </div>

        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="company_name"><?php esc_html_e( 'Company Name', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                </th>
                <td>
                    <input type="text"
                           id="company_name"
                           name="company_name"
                           value="<?php echo esc_attr( $settings['company_name'] ); ?>"
                           class="regular-text">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="company_logo"><?php esc_html_e( 'Company Logo', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                </th>
                <td>
                    <div class="wpinvoice-logo-upload">
                        <?php
                        $logo_url = '';
                        if ( ! empty( $settings['company_logo'] ) ) {
                            $logo_url = wp_get_attachment_image_url( $settings['company_logo'], 'medium' );
                        }
                        ?>
                        <input type="hidden" id="company_logo" name="company_logo" value="<?php echo esc_attr( $settings['company_logo'] ); ?>">
                        <div class="wpinvoice-logo-preview" <?php echo $logo_url ? '' : 'style="display:none;"'; ?>>
                            <img src="<?php echo esc_url( $logo_url ); ?>" alt="">
                            <button type="button" class="button wpinvoice-remove-logo"><?php esc_html_e( 'Remove', 'rockythemes-invoice-builder-for-woocommerce' ); ?></button>
                        </div>
                        <button type="button" class="button wpinvoice-upload-logo" <?php echo $logo_url ? 'style="display:none;"' : ''; ?>>
                            <?php esc_html_e( 'Upload Logo', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </button>
                        <p class="description"><?php esc_html_e( 'Recommended size: 300x100 pixels', 'rockythemes-invoice-builder-for-woocommerce' ); ?></p>
                    </div>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="company_address"><?php esc_html_e( 'Address', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                </th>
                <td>
                    <textarea id="company_address"
                              name="company_address"
                              rows="4"
                              class="large-text"><?php echo esc_textarea( $settings['company_address'] ); ?></textarea>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="company_phone"><?php esc_html_e( 'Phone', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                </th>
                <td>
                    <input type="text"
                           id="company_phone"
                           name="company_phone"
                           value="<?php echo esc_attr( $settings['company_phone'] ); ?>"
                           class="regular-text">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="company_email"><?php esc_html_e( 'Email', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                </th>
                <td>
                    <input type="email"
                           id="company_email"
                           name="company_email"
                           value="<?php echo esc_attr( $settings['company_email'] ); ?>"
                           class="regular-text">
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="company_tax_id"><?php esc_html_e( 'Tax ID / VAT Number', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                </th>
                <td>
                    <input type="text"
                           id="company_tax_id"
                           name="company_tax_id"
                           value="<?php echo esc_attr( $settings['company_tax_id'] ); ?>"
                           class="regular-text">
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Render invoice numbering tab.
     *
     * @param array $settings Current settings.
     * @return void
     */
    private function render_invoice_tab( $settings ) {
        ?>
        <input type="hidden" name="current_tab" value="invoice">
        <h2><?php esc_html_e( 'Invoice Numbering', 'rockythemes-invoice-builder-for-woocommerce' ); ?></h2>
        <table class="form-table">
            <tr>
                <th scope="row"><?php esc_html_e( 'Invoice Number Mode', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                <td>
                    <fieldset>
                        <label>
                            <input type="radio"
                                   name="invoice_number_mode"
                                   value="woocommerce"
                                   <?php checked( $settings['invoice_number_mode'], 'woocommerce' ); ?>>
                            <?php esc_html_e( 'Use WooCommerce Order Number', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </label>
                        <br>
                        <label>
                            <input type="radio"
                                   name="invoice_number_mode"
                                   value="custom"
                                   <?php checked( $settings['invoice_number_mode'], 'custom' ); ?>>
                            <?php esc_html_e( 'Custom Invoice Number', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </label>
                    </fieldset>
                </td>
            </tr>
        </table>

        <div class="wpinvoice-custom-number-settings" <?php echo 'custom' !== $settings['invoice_number_mode'] ? 'style="display:none;"' : ''; ?>>
            <h3><?php esc_html_e( 'Custom Number Format', 'rockythemes-invoice-builder-for-woocommerce' ); ?></h3>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="invoice_number_prefix"><?php esc_html_e( 'Prefix', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                    </th>
                    <td>
                        <input type="text"
                               id="invoice_number_prefix"
                               name="invoice_number_prefix"
                               value="<?php echo esc_attr( $settings['invoice_number_prefix'] ); ?>"
                               class="small-text">
                        <p class="description"><?php esc_html_e( 'e.g., INV- or INV-2024-', 'rockythemes-invoice-builder-for-woocommerce' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="invoice_number_start"><?php esc_html_e( 'Starting Number', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                    </th>
                    <td>
                        <input type="number"
                               id="invoice_number_start"
                               name="invoice_number_start"
                               value="<?php echo esc_attr( $settings['invoice_number_start'] ); ?>"
                               min="1"
                               class="small-text">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="invoice_number_padding"><?php esc_html_e( 'Number Padding', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                    </th>
                    <td>
                        <input type="number"
                               id="invoice_number_padding"
                               name="invoice_number_padding"
                               value="<?php echo esc_attr( $settings['invoice_number_padding'] ); ?>"
                               min="1"
                               max="10"
                               class="small-text">
                        <p class="description"><?php esc_html_e( 'Number of digits (e.g., 4 = 0001)', 'rockythemes-invoice-builder-for-woocommerce' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="invoice_number_suffix"><?php esc_html_e( 'Suffix', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                    </th>
                    <td>
                        <input type="text"
                               id="invoice_number_suffix"
                               name="invoice_number_suffix"
                               value="<?php echo esc_attr( $settings['invoice_number_suffix'] ); ?>"
                               class="small-text">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Reset Counter', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                    <td>
                        <select name="invoice_number_reset" id="invoice_number_reset">
                            <option value="never" <?php selected( $settings['invoice_number_reset'], 'never' ); ?>>
                                <?php esc_html_e( 'Never', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                            </option>
                            <option value="yearly" <?php selected( $settings['invoice_number_reset'], 'yearly' ); ?>>
                                <?php esc_html_e( 'Yearly', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                            </option>
                            <option value="monthly" <?php selected( $settings['invoice_number_reset'], 'monthly' ); ?>>
                                <?php esc_html_e( 'Monthly', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                            </option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Preview', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                    <td>
                        <code class="wpinvoice-number-preview">
                            <?php echo esc_html( $this->get_number_preview( $settings ) ); ?>
                        </code>
                    </td>
                </tr>
            </table>
        </div>
        <?php
    }

    /**
     * Render email settings tab.
     *
     * @param array $settings Current settings.
     * @return void
     */
    private function render_email_tab( $settings ) {
        ?>
        <input type="hidden" name="current_tab" value="email">
        <table class="form-table">
            <tr>
                <th scope="row"><?php esc_html_e( 'Attach Invoice to Emails', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox"
                               name="attach_to_emails"
                               value="1"
                               <?php checked( $settings['attach_to_emails'] ); ?>>
                        <?php esc_html_e( 'Automatically attach invoice PDF to order emails', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </label>
                </td>
            </tr>
            <tr class="wpinvoice-email-types" <?php echo ! $settings['attach_to_emails'] ? 'style="display:none;"' : ''; ?>>
                <th scope="row"><?php esc_html_e( 'Email Types', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                <td>
                    <fieldset>
                        <label>
                            <input type="checkbox"
                                   name="email_types[]"
                                   value="customer_completed_order"
                                   <?php checked( in_array( 'customer_completed_order', $settings['email_types'], true ) ); ?>>
                            <?php esc_html_e( 'Completed Order', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </label>
                        <br>
                        <label>
                            <input type="checkbox"
                                   name="email_types[]"
                                   value="customer_processing_order"
                                   <?php checked( in_array( 'customer_processing_order', $settings['email_types'], true ) ); ?>>
                            <?php esc_html_e( 'Processing Order', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </label>
                        <br>
                        <label>
                            <input type="checkbox"
                                   name="email_types[]"
                                   value="customer_invoice"
                                   <?php checked( in_array( 'customer_invoice', $settings['email_types'], true ) ); ?>>
                            <?php esc_html_e( 'Customer Invoice', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </label>
                        <br>
                        <label>
                            <input type="checkbox"
                                   name="email_types[]"
                                   value="customer_on_hold_order"
                                   <?php checked( in_array( 'customer_on_hold_order', $settings['email_types'], true ) ); ?>>
                            <?php esc_html_e( 'On-Hold Order', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </label>
                    </fieldset>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e( 'Attach Receipt to Emails', 'rockythemes-invoice-builder-for-woocommerce' ); ?></h2>
        <table class="form-table">
            <tr>
                <th scope="row"><?php esc_html_e( 'Attach Receipt to Emails', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox"
                               name="attach_receipt_to_emails"
                               value="1"
                               <?php checked( ! empty( $settings['attach_receipt_to_emails'] ) ); ?>>
                        <?php esc_html_e( 'Automatically attach receipt PDF to order emails', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </label>
                </td>
            </tr>
            <tr class="wpinvoice-receipt-email-types">
                <th scope="row"><?php esc_html_e( 'Email Types', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                <td>
                    <fieldset>
                        <?php
                        $receipt_types         = (array) ( $settings['receipt_email_types'] ?? array() );
                        $receipt_email_options = array(
                            'customer_completed_order'  => __( 'Completed Order', 'rockythemes-invoice-builder-for-woocommerce' ),
                            'customer_processing_order' => __( 'Processing Order', 'rockythemes-invoice-builder-for-woocommerce' ),
                            'customer_invoice'          => __( 'Customer Invoice', 'rockythemes-invoice-builder-for-woocommerce' ),
                            'customer_on_hold_order'    => __( 'On-Hold Order', 'rockythemes-invoice-builder-for-woocommerce' ),
                        );
                        foreach ( $receipt_email_options as $value => $label ) :
                            ?>
                            <label>
                                <input type="checkbox"
                                       name="receipt_email_types[]"
                                       value="<?php echo esc_attr( $value ); ?>"
                                       <?php checked( in_array( $value, $receipt_types, true ) ); ?>>
                                <?php echo esc_html( $label ); ?>
                            </label>
                            <br>
                        <?php endforeach; ?>
                    </fieldset>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e( 'Auto-Generate Invoice', 'rockythemes-invoice-builder-for-woocommerce' ); ?></h2>
        <table class="form-table">
            <tr>
                <th scope="row"><?php esc_html_e( 'Auto-Generate', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox"
                               name="auto_generate_invoice"
                               id="auto_generate_invoice"
                               value="1"
                               <?php checked( $settings['auto_generate_invoice'] ); ?>>
                        <?php esc_html_e( 'Automatically generate invoice number when order status changes', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </label>
                </td>
            </tr>
            <tr class="wpinvoice-auto-generate-statuses" <?php echo ! $settings['auto_generate_invoice'] ? 'style="display:none;"' : ''; ?>>
                <th scope="row"><?php esc_html_e( 'Generate on Status', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                <td>
                    <fieldset>
                        <label>
                            <input type="checkbox"
                                   name="auto_generate_statuses[]"
                                   value="pending"
                                   <?php checked( in_array( 'pending', $settings['auto_generate_statuses'], true ) ); ?>>
                            <?php esc_html_e( 'Pending Payment', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </label>
                        <br>
                        <label>
                            <input type="checkbox"
                                   name="auto_generate_statuses[]"
                                   value="processing"
                                   <?php checked( in_array( 'processing', $settings['auto_generate_statuses'], true ) ); ?>>
                            <?php esc_html_e( 'Processing', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </label>
                        <br>
                        <label>
                            <input type="checkbox"
                                   name="auto_generate_statuses[]"
                                   value="on-hold"
                                   <?php checked( in_array( 'on-hold', $settings['auto_generate_statuses'], true ) ); ?>>
                            <?php esc_html_e( 'On Hold', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </label>
                        <br>
                        <label>
                            <input type="checkbox"
                                   name="auto_generate_statuses[]"
                                   value="completed"
                                   <?php checked( in_array( 'completed', $settings['auto_generate_statuses'], true ) ); ?>>
                            <?php esc_html_e( 'Completed', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </label>
                    </fieldset>
                    <p class="description">
                        <?php esc_html_e( 'Select which order statuses should trigger automatic invoice generation.', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </p>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e( 'Customer Downloads', 'rockythemes-invoice-builder-for-woocommerce' ); ?></h2>
        <table class="form-table">
            <tr>
                <th scope="row"><?php esc_html_e( 'Enable Customer Downloads', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox"
                               name="enable_customer_downloads"
                               value="1"
                               <?php checked( empty( $settings['disable_customer_downloads'] ) ); ?>>
                        <?php esc_html_e( 'Show invoice buttons in the customer My Account area', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </label>
                    <p class="description">
                        <?php esc_html_e( 'When enabled, customers can view and download their invoices from their orders in My Account. Disabled by default; customers can still receive documents via email attachments if configured above.', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </p>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Render PDF settings tab.
     *
     * @param array $settings Current settings.
     * @return void
     */
    private function render_pdf_tab( $settings ) {
        ?>
        <input type="hidden" name="current_tab" value="pdf">
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="pdf_paper_size"><?php esc_html_e( 'Paper Size', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                </th>
                <td>
                    <select name="pdf_paper_size" id="pdf_paper_size">
                        <option value="A4" <?php selected( $settings['pdf_paper_size'], 'A4' ); ?>>A4</option>
                        <option value="A3" <?php selected( $settings['pdf_paper_size'], 'A3' ); ?>>A3</option>
                        <option value="Letter" <?php selected( $settings['pdf_paper_size'], 'Letter' ); ?>>Letter</option>
                        <option value="Legal" <?php selected( $settings['pdf_paper_size'], 'Legal' ); ?>>Legal</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Default Orientation', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                <td>
                    <label>
                        <input type="radio"
                               name="default_orientation"
                               value="portrait"
                               <?php checked( $settings['default_orientation'], 'portrait' ); ?>>
                        <?php esc_html_e( 'Portrait', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </label>
                    &nbsp;&nbsp;
                    <label>
                        <input type="radio"
                               name="default_orientation"
                               value="landscape"
                               <?php checked( $settings['default_orientation'], 'landscape' ); ?>>
                        <?php esc_html_e( 'Landscape', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </label>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Render advanced tab.
     *
     * Takes no $settings argument: the option it edits is stored on its own,
     * outside the settings array. See Activator::KEEP_DATA_OPTION.
     *
     * @return void
     */
    private function render_advanced_tab() {
        // The nav item is hidden for anyone who cannot save this, and a typed
        // URL must not get further than the nav does.
        if ( ! current_user_can( 'activate_plugins' ) ) {
            return;
        }

        $keep_data = (bool) get_option( Activator::KEEP_DATA_OPTION, 1 );
        ?>
        <input type="hidden" name="current_tab" value="advanced">
        <h2><?php esc_html_e( 'When removing the plugin', 'rockythemes-invoice-builder-for-woocommerce' ); ?></h2>
        <table class="form-table">
            <tr>
                <th scope="row"><?php esc_html_e( 'Your data', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox"
                               name="keep_data_on_uninstall"
                               value="1"
                               <?php checked( $keep_data ); ?>>
                        <?php esc_html_e( 'Keep my invoice data and settings', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </label>
                    <p class="description">
                        <?php esc_html_e( 'Your templates, company details, invoice numbering and generated invoice history stay in the database if this plugin is deleted, so reinstalling picks up where you left off.', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </p>
                    <p class="description">
                        <?php esc_html_e( 'Unchecking it removes the templates, settings and invoice records from the database when the plugin is deleted, and that cannot be undone. PDF files already generated, and invoice numbers already recorded on orders, are left alone.', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                    </p>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Render template assignments tab.
     *
     * @return void
     */
    private function render_assignments_tab() {
        $category_repo = new \RockyThemes\WPInvoicePro\Database\CategoryAssignmentRepository();
        $template_repo = new \RockyThemes\WPInvoicePro\Database\TemplateRepository();

        $assignments = $category_repo->get_all_with_details();
        $templates   = $template_repo->get_all();
        $categories  = get_terms( array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ) );

        if ( is_wp_error( $categories ) ) {
            $categories = array();
        }
        ?>
        <div class="wpinvoice-assignments-wrapper">
            <p class="description" style="margin-bottom: 20px;">
                <?php esc_html_e( 'Assign different invoice templates to product categories. When generating an invoice, the template with the highest priority matching the order products will be used. If no match is found, the default template will be used.', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
            </p>

            <h3><?php esc_html_e( 'Current Assignments', 'rockythemes-invoice-builder-for-woocommerce' ); ?></h3>

            <?php if ( empty( $assignments ) ) : ?>
                <p class="wpinvoice-no-assignments">
                    <?php esc_html_e( 'No category assignments configured. All invoices will use the default template.', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                </p>
            <?php else : ?>
                <table class="wp-list-table widefat fixed striped wpinvoice-assignments-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Category', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                            <th><?php esc_html_e( 'Template', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                            <th><?php esc_html_e( 'Priority', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                            <th><?php esc_html_e( 'Actions', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $assignments as $assignment ) : ?>
                            <tr data-id="<?php echo esc_attr( $assignment['id'] ); ?>">
                                <td><?php echo esc_html( $assignment['category_name'] ); ?></td>
                                <td><?php echo esc_html( $assignment['template_name'] ); ?></td>
                                <td><?php echo esc_html( $assignment['priority'] ); ?></td>
                                <td>
                                    <button type="button" class="button button-small wpinvoice-delete-assignment" data-id="<?php echo esc_attr( $assignment['id'] ); ?>">
                                        <?php esc_html_e( 'Delete', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <h3 style="margin-top: 30px;"><?php esc_html_e( 'Add New Assignment', 'rockythemes-invoice-builder-for-woocommerce' ); ?></h3>

            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="wpinvoice_category"><?php esc_html_e( 'Product Category', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                    </th>
                    <td>
                        <select id="wpinvoice_category" name="wpinvoice_category" class="regular-text">
                            <option value=""><?php esc_html_e( '— Select Category —', 'rockythemes-invoice-builder-for-woocommerce' ); ?></option>
                            <?php foreach ( $categories as $category ) : ?>
                                <option value="<?php echo esc_attr( $category->term_id ); ?>">
                                    <?php echo esc_html( $category->name ); ?>
                                    (<?php echo esc_html( $category->count ); ?> <?php esc_html_e( 'products', 'rockythemes-invoice-builder-for-woocommerce' ); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="wpinvoice_template"><?php esc_html_e( 'Invoice Template', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                    </th>
                    <td>
                        <select id="wpinvoice_template" name="wpinvoice_template" class="regular-text">
                            <option value=""><?php esc_html_e( '— Select Template —', 'rockythemes-invoice-builder-for-woocommerce' ); ?></option>
                            <?php foreach ( $templates as $template ) : ?>
                                <option value="<?php echo esc_attr( $template['id'] ); ?>">
                                    <?php echo esc_html( $template['name'] ); ?>
                                    <?php if ( $template['is_default'] ) : ?>
                                        (<?php esc_html_e( 'Default', 'rockythemes-invoice-builder-for-woocommerce' ); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="wpinvoice_priority"><?php esc_html_e( 'Priority', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                    </th>
                    <td>
                        <input type="number" id="wpinvoice_priority" name="wpinvoice_priority" value="10" min="0" max="100" class="small-text">
                        <p class="description"><?php esc_html_e( 'Higher priority = used first when order has products from multiple categories', 'rockythemes-invoice-builder-for-woocommerce' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th></th>
                    <td>
                        <button type="button" class="button button-primary wpinvoice-add-assignment">
                            <?php esc_html_e( 'Add Assignment', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </button>
                        <span class="wpinvoice-assignment-status"></span>
                    </td>
                </tr>
            </table>
        </div>

        <?php
    }

    /**
     * Get invoice number preview.
     *
     * @param array $settings Settings.
     * @return string
     */
    private function get_number_preview( $settings ) {
        $number = str_pad(
            $settings['invoice_number_start'],
            $settings['invoice_number_padding'],
            '0',
            STR_PAD_LEFT
        );

        return $settings['invoice_number_prefix'] . $number . $settings['invoice_number_suffix'];
    }

    /**
     * AJAX handler for saving settings.
     *
     * @return void
     */
    public function ajax_save_settings() {
        check_ajax_referer( 'wpinvoice_settings_nonce', 'wpinvoice_nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        // Collect only the settings that are actually submitted.
        // This allows saving from any tab without losing other tabs' data.
        $settings = array();
        $current_tab = isset( $_POST['current_tab'] ) ? sanitize_key( wp_unslash( $_POST['current_tab'] ) ) : '';

        // Company tab fields.
        if ( 'company' === $current_tab ) {
            $settings['company_name'] = sanitize_text_field( wp_unslash( $_POST['company_name'] ?? '' ) );
            $settings['company_address'] = sanitize_textarea_field( wp_unslash( $_POST['company_address'] ?? '' ) );
            $settings['company_phone'] = sanitize_text_field( wp_unslash( $_POST['company_phone'] ?? '' ) );
            $settings['company_email'] = sanitize_email( wp_unslash( $_POST['company_email'] ?? '' ) );
            $settings['company_tax_id'] = sanitize_text_field( wp_unslash( $_POST['company_tax_id'] ?? '' ) );
            $settings['company_logo'] = absint( $_POST['company_logo'] ?? 0 );
        }

        // Invoice tab fields.
        if ( 'invoice' === $current_tab ) {
            $settings['invoice_number_mode'] = sanitize_key( wp_unslash( $_POST['invoice_number_mode'] ?? 'woocommerce' ) );
            $settings['invoice_number_prefix'] = sanitize_text_field( wp_unslash( $_POST['invoice_number_prefix'] ?? '' ) );
            $settings['invoice_number_suffix'] = sanitize_text_field( wp_unslash( $_POST['invoice_number_suffix'] ?? '' ) );
            $settings['invoice_number_start'] = absint( $_POST['invoice_number_start'] ?? 1 );
            $settings['invoice_number_padding'] = absint( $_POST['invoice_number_padding'] ?? 4 );
            $settings['invoice_number_reset'] = sanitize_key( wp_unslash( $_POST['invoice_number_reset'] ?? 'never' ) );

        }

        // Email tab fields - checkboxes need special handling.
        if ( 'email' === $current_tab ) {
            $settings['attach_to_emails'] = ! empty( $_POST['attach_to_emails'] );
            $settings['email_types'] = isset( $_POST['email_types'] ) ? array_map( 'sanitize_key', (array) $_POST['email_types'] ) : array();
            $settings['attach_receipt_to_emails'] = ! empty( $_POST['attach_receipt_to_emails'] );
            $settings['receipt_email_types'] = isset( $_POST['receipt_email_types'] ) ? array_map( 'sanitize_key', (array) $_POST['receipt_email_types'] ) : array();
            $settings['auto_generate_invoice'] = ! empty( $_POST['auto_generate_invoice'] );
            $settings['auto_generate_statuses'] = isset( $_POST['auto_generate_statuses'] ) ? array_map( 'sanitize_key', (array) $_POST['auto_generate_statuses'] ) : array();
            // Positive "Enable Customer Downloads" checkbox maps to the stored
            // negative flag (default disabled). Previously this was never saved
            // from the Email tab AJAX submit at all.
            $settings['disable_customer_downloads'] = empty( $_POST['enable_customer_downloads'] );
        }

        // PDF tab fields.
        if ( 'pdf' === $current_tab ) {
            $settings['pdf_paper_size'] = sanitize_key( wp_unslash( $_POST['pdf_paper_size'] ?? 'A4' ) );
            $settings['default_orientation'] = sanitize_key( wp_unslash( $_POST['default_orientation'] ?? 'portrait' ) );
        }

        /*
         * Advanced tab. Stored on its own, outside the settings array, so it
         * returns here rather than falling through to update_settings().
         *
         * Held to a higher capability than the rest of this screen: it decides
         * what happens when the plugin is deleted, and only an administrator can
         * delete a plugin. The checks at the top of this handler cleared the
         * nonce and manage_woocommerce, which a shop manager also has.
         */
        if ( 'advanced' === $current_tab ) {
            if ( ! current_user_can( 'activate_plugins' ) ) {
                wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
            }

            // 1 or 0, never a boolean - see Activator::KEEP_DATA_OPTION for why
            // update_option( $key, false ) on a missing option saves nothing.
            update_option( Activator::KEEP_DATA_OPTION, empty( $_POST['keep_data_on_uninstall'] ) ? 0 : 1 );
            wp_send_json_success( array( 'message' => __( 'Settings saved successfully.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $result = $this->update_settings( $settings );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Settings saved successfully.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Failed to save settings.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }
    }

    /**
     * AJAX handler for fetching WooCommerce info.
     *
     * @return void
     */
    public function ajax_fetch_woocommerce_info() {
        check_ajax_referer( 'wpinvoice_pro_admin', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        // Get site/company name.
        $company_name = get_option( 'blogname', '' );

        // Get WooCommerce store address.
        $address_parts = array();
        $store_address = get_option( 'woocommerce_store_address', '' );
        $store_address_2 = get_option( 'woocommerce_store_address_2', '' );
        $store_city = get_option( 'woocommerce_store_city', '' );
        $store_postcode = get_option( 'woocommerce_store_postcode', '' );
        $store_country_state = get_option( 'woocommerce_default_country', '' );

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
        if ( $store_country_state ) {
            $country_code = explode( ':', $store_country_state )[0];
            $countries = WC()->countries->get_countries();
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

        wp_send_json_success( array(
            'company_name'    => $company_name,
            'company_address' => $company_address,
            'company_email'   => $company_email,
            'message'         => __( 'WooCommerce info loaded successfully.', 'rockythemes-invoice-builder-for-woocommerce' ),
        ) );
    }
}
