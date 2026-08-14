<?php
/**
 * Templates Page class.
 *
 * Handles the template listing and management page.
 *
 * @package RockyThemes\WPInvoicePro\Admin
 */

namespace RockyThemes\WPInvoicePro\Admin;

use RockyThemes\WPInvoicePro\Core\Assets;
use RockyThemes\WPInvoicePro\Database\TemplateRepository;
use RockyThemes\WPInvoicePro\Templates\PredefinedTemplateImporter;
use RockyThemes\WPInvoicePro\Templates\PredefinedTemplates;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class TemplatesPage
 *
 * Manages template listing UI.
 */
class TemplatesPage {


    /**
     * Template repository.
     *
     * @var TemplateRepository
     */
    private $repository;

    /**
     * TemplatesPage instance.
     *
     * @var TemplatesPage|null
     */
    private static $instance = null;

    /**
     * Get TemplatesPage instance.
     *
     * @return TemplatesPage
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
        $this->repository = new TemplateRepository();
        $this->init_hooks();
    }

    /**
     * Initialize hooks.
     *
     * @return void
     */
    private function init_hooks() {
        add_action( 'wp_ajax_wpinvoice_create_template', array( $this, 'ajax_create_template' ) );
        add_action( 'wp_ajax_wpinvoice_delete_template', array( $this, 'ajax_delete_template' ) );
        add_action( 'wp_ajax_wpinvoice_duplicate_template', array( $this, 'ajax_duplicate_template' ) );
        add_action( 'wp_ajax_wpinvoice_set_default_template', array( $this, 'ajax_set_default' ) );
        add_action( 'wp_ajax_wpinvoice_rename_template', array( $this, 'ajax_rename_template' ) );
        add_action( 'wp_ajax_wpinvoice_trash_template', array( $this, 'ajax_trash_template' ) );
        add_action( 'wp_ajax_wpinvoice_restore_template', array( $this, 'ajax_restore_template' ) );
        add_action( 'wp_ajax_wpinvoice_delete_permanently', array( $this, 'ajax_delete_permanently' ) );
        add_action( 'wp_ajax_wpinvoice_empty_trash', array( $this, 'ajax_empty_trash' ) );
        add_action( 'wp_ajax_wpinvoice_bulk_action_templates', array( $this, 'ajax_bulk_action_templates' ) );
    }

    /**
     * Render templates page.
     *
     * @return void
     */
    public function render() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $filter_type   = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $filter_status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'active';
        $is_trash          = 'trash' === $filter_status;
        $blank_template_id      = (int) get_option( 'wpinvoice_pro_blank_template_id', 0 );
        $blank_receipt_id       = (int) get_option( 'wpinvoice_pro_blank_receipt_template_id', 0 );
        $blank_ids              = array_filter( array( $blank_template_id, $blank_receipt_id ) );

        // Get templates based on filters.
        $query_args = array( 'status' => $filter_status );
        if ( $filter_type ) {
            $query_args['type'] = $filter_type;
        }
        $templates = $this->repository->get_all( $query_args );

        // Counts for filters.
        $count_all          = $this->repository->count( '', 'active' );
        $count_invoice      = $this->repository->count( 'invoice', 'active' );
        $count_receipt      = $this->repository->count( 'receipt', 'active' );
        $count_trash        = $this->repository->count( '', 'trash' );

        ?>
        <div class="wpinvoice-templates-page">
            <!-- Header -->
            <div class="wpinvoice-page-header">
                <div class="wpinvoice-header-actions">
                    <?php if ( ! $is_trash ) : ?>
                        <button type="button" class="button button-primary wpinvoice-add-template">
                            <span class="dashicons dashicons-plus-alt2"></span>
                            <?php esc_html_e( 'Add New Template', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Filters -->
            <div class="wpinvoice-filters">
                <ul class="subsubsub">
                    <li>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpinvoice-templates' ) ); ?>"
                           class="<?php echo ! $is_trash && '' === $filter_type ? 'current' : ''; ?>">
                            <?php esc_html_e( 'All', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                            <span class="count">(<?php echo esc_html( $count_all ); ?>)</span>
                        </a> |
                    </li>
                    <li>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpinvoice-templates&type=invoice' ) ); ?>"
                           class="<?php echo ! $is_trash && 'invoice' === $filter_type ? 'current' : ''; ?>">
                            <?php esc_html_e( 'Invoices', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                            <span class="count">(<?php echo esc_html( $count_invoice ); ?>)</span>
                        </a> |
                    </li>
                    <li>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpinvoice-templates&type=receipt' ) ); ?>"
                           class="<?php echo ! $is_trash && 'receipt' === $filter_type ? 'current' : ''; ?>">
                            <?php esc_html_e( 'Receipts', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                            <span class="count">(<?php echo esc_html( $count_receipt ); ?>)</span>
                        </a>
                        <?php if ( $count_trash > 0 ) : ?>
                            |
                        <?php endif; ?>
                    </li>
                    <?php if ( $count_trash > 0 ) : ?>
                        <li>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpinvoice-templates&status=trash' ) ); ?>"
                               class="<?php echo $is_trash ? 'current' : ''; ?>">
                                <?php esc_html_e( 'Trash', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                <span class="count">(<?php echo esc_html( $count_trash ); ?>)</span>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Bulk Actions Form -->
            <form id="wpinvoice-templates-form" method="post" data-status="<?php echo esc_attr( $filter_status ); ?>">
                <div class="tablenav top">
                    <div class="alignleft actions bulkactions">
                        <label for="bulk-action-selector-top" class="screen-reader-text"><?php esc_html_e( 'Select bulk action', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                        <select name="action" id="bulk-action-selector-top">
                            <option value="-1"><?php esc_html_e( 'Bulk Actions', 'rockythemes-invoice-builder-for-woocommerce' ); ?></option>
                            <?php if ( $is_trash ) : ?>
                                <option value="restore"><?php esc_html_e( 'Restore', 'rockythemes-invoice-builder-for-woocommerce' ); ?></option>
                                <option value="delete_permanently"><?php esc_html_e( 'Delete Permanently', 'rockythemes-invoice-builder-for-woocommerce' ); ?></option>
                            <?php else : ?>
                                <option value="trash"><?php esc_html_e( 'Move to Trash', 'rockythemes-invoice-builder-for-woocommerce' ); ?></option>
                            <?php endif; ?>
                        </select>
                        <input type="submit" id="doaction" class="button action" value="<?php esc_attr_e( 'Apply', 'rockythemes-invoice-builder-for-woocommerce' ); ?>">
                        <?php if ( $is_trash && $count_trash > 0 ) : ?>
                            <a href="#" class="button wpinvoice-empty-trash"><?php esc_html_e( 'Empty Trash', 'rockythemes-invoice-builder-for-woocommerce' ); ?></a>
                        <?php endif; ?>
                    </div>
                    <br class="clear">
                </div>

                <!-- Templates Table -->
                <table class="wp-list-table widefat fixed striped wpinvoice-templates-table">
                <thead>
                    <tr>
                        <td id="cb" class="manage-column column-cb check-column">
                            <label class="screen-reader-text" for="cb-select-all-1"><?php esc_html_e( 'Select All', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                            <input id="cb-select-all-1" type="checkbox">
                        </td>
                        <th class="column-name"><?php esc_html_e( 'Name', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                        <th class="column-type"><?php esc_html_e( 'Type', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                        <th class="column-orientation"><?php esc_html_e( 'Orientation', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                        <th class="column-date"><?php esc_html_e( 'Last Modified', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ( empty( $templates ) ) : ?>
                        <tr>
                            <td colspan="5" class="wpinvoice-no-templates">
                                <p><?php esc_html_e( 'No templates found.', 'rockythemes-invoice-builder-for-woocommerce' ); ?></p>
                                <p>
                                    <button type="button" class="button button-primary wpinvoice-add-template">
                                        <?php esc_html_e( 'Create Your First Template', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                    </button>
                                </p>
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ( $templates as $template ) :
                            $is_blank  = in_array( (int) $template['id'], $blank_ids, true );
                        ?>
                            <tr data-template-id="<?php echo esc_attr( $template['id'] ); ?>">
                                <th scope="row" class="check-column">
                                    <?php if ( $is_trash || ( ! $template['is_default'] && ! $is_blank ) ) : ?>
                                        <input type="checkbox" name="template_ids[]" value="<?php echo esc_attr( $template['id'] ); ?>">
                                    <?php else : ?>
                                        <input type="checkbox" disabled>
                                    <?php endif; ?>
                                </th>
                                <td class="column-name">
                                    <div class="wpinvoice-template-name-display">
                                        <strong>
                                            <?php if ( $is_trash ) : ?>
                                                <span class="row-title"><?php echo esc_html( $template['name'] ); ?></span>
                                            <?php else : ?>
                                                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=wpinvoice-editor&template_id=' . $template['id'] ), 'wpinvoice_open_editor' ) ); ?>"
                                                   class="row-title">
                                                    <?php echo esc_html( $template['name'] ); ?>
                                                </a>
                                            <?php endif; ?>
                                            <?php if ( $template['is_default'] ) : ?>
                                                <span class="wpinvoice-default-badge wpinvoice-default-badge--<?php echo esc_attr( $template['type'] ); ?>"><?php esc_html_e( 'Default', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                                            <?php endif; ?>
                                            <?php if ( $is_blank ) : ?>
                                                <span class="wpinvoice-blank-badge"><?php esc_html_e( 'Blank', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                                            <?php endif; ?>
                                        </strong>
                                        <div class="row-actions">
                                            <?php if ( $is_trash ) : ?>
                                                <!-- Trash view actions -->
                                                <span class="restore">
                                                    <a href="#" class="wpinvoice-restore-template" data-template-id="<?php echo esc_attr( $template['id'] ); ?>">
                                                        <?php esc_html_e( 'Restore', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                                    </a> |
                                                </span>
                                                <span class="delete">
                                                    <a href="#" class="wpinvoice-delete-permanently" data-template-id="<?php echo esc_attr( $template['id'] ); ?>">
                                                        <?php esc_html_e( 'Delete Permanently', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                                    </a>
                                                </span>
                                            <?php else : ?>
                                                <!-- Active view actions -->
                                                <span class="edit">
                                                    <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=wpinvoice-editor&template_id=' . $template['id'] ), 'wpinvoice_open_editor' ) ); ?>">
                                                        <?php esc_html_e( 'Edit', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                                    </a> |
                                                </span>
                                                <span class="quick-edit">
                                                    <a href="#" class="wpinvoice-quick-edit" data-template-id="<?php echo esc_attr( $template['id'] ); ?>" data-template-name="<?php echo esc_attr( $template['name'] ); ?>">
                                                        <?php esc_html_e( 'Quick Edit', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                                    </a> |
                                                </span>
                                                <span class="duplicate">
                                                    <a href="#" class="wpinvoice-duplicate-template" data-template-id="<?php echo esc_attr( $template['id'] ); ?>">
                                                        <?php esc_html_e( 'Duplicate', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                                    </a> |
                                                </span>
                                                <?php if ( ! $template['is_default'] ) : ?>
                                                    <span class="set-default">
                                                        <a href="#" class="wpinvoice-set-default" data-template-id="<?php echo esc_attr( $template['id'] ); ?>">
                                                            <?php esc_html_e( 'Set as Default', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                                        </a> |
                                                    </span>
                                                <?php endif; ?>
                                                <span class="woo-inv-preview">
                                                    <a href="#" class="wpinvoice-preview-template" data-template-id="<?php echo esc_attr( $template['id'] ); ?>" data-template-name="<?php echo esc_attr( $template['name'] ); ?>">
                                                        <?php esc_html_e( 'Preview', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                                    </a>
                                                    <?php if ( ! $template['is_default'] && ! $is_blank ) : ?> |<?php endif; ?>
                                                </span>
                                                <?php if ( ! $template['is_default'] && ! $is_blank ) : ?>
                                                    <span class="trash">
                                                        <a href="#" class="wpinvoice-trash-template" data-template-id="<?php echo esc_attr( $template['id'] ); ?>">
                                                            <?php esc_html_e( 'Trash', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                                        </a>
                                                    </span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if ( ! $is_trash ) : ?>
                                    <div class="wpinvoice-quick-edit-form" style="display: none;">
                                        <div class="wpinvoice-quick-edit-row">
                                            <label><?php esc_html_e( 'Name:', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                                            <input type="text" class="wpinvoice-quick-edit-name" value="<?php echo esc_attr( $template['name'] ); ?>">
                                        </div>
                                        <div class="wpinvoice-quick-edit-actions">
                                            <button type="button" class="button button-primary wpinvoice-quick-edit-save">
                                                <?php esc_html_e( 'Update', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                            </button>
                                            <button type="button" class="button wpinvoice-quick-edit-cancel">
                                                <?php esc_html_e( 'Cancel', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                            </button>
                                            <span class="spinner"></span>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td class="column-type">
                                    <?php
                                    $type_labels = array(
                                        'invoice'      => __( 'Invoice', 'rockythemes-invoice-builder-for-woocommerce' ),
                                        'receipt'      => __( 'Receipt', 'rockythemes-invoice-builder-for-woocommerce' ),
                                    );
                                    echo esc_html( $type_labels[ $template['type'] ] ?? $template['type'] );
                                    ?>
                                </td>
                                <td class="column-orientation">
                                    <?php
                                    $orientation_labels = array(
                                        'portrait'  => __( 'Portrait', 'rockythemes-invoice-builder-for-woocommerce' ),
                                        'landscape' => __( 'Landscape', 'rockythemes-invoice-builder-for-woocommerce' ),
                                    );
                                    echo esc_html( $orientation_labels[ $template['orientation'] ] ?? $template['orientation'] );
                                    ?>
                                </td>
                                <td class="column-date">
                                    <?php
                                    $date = strtotime( $template['updated_at'] );
                                    echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $date ) );
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td class="manage-column column-cb check-column">
                            <label class="screen-reader-text" for="cb-select-all-2"><?php esc_html_e( 'Select All', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                            <input id="cb-select-all-2" type="checkbox">
                        </td>
                        <th class="column-name"><?php esc_html_e( 'Name', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                        <th class="column-type"><?php esc_html_e( 'Type', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                        <th class="column-orientation"><?php esc_html_e( 'Orientation', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                        <th class="column-date"><?php esc_html_e( 'Last Modified', 'rockythemes-invoice-builder-for-woocommerce' ); ?></th>
                    </tr>
                </tfoot>
            </table>

                <div class="tablenav bottom">
                    <div class="alignleft actions bulkactions">
                        <label for="bulk-action-selector-bottom" class="screen-reader-text"><?php esc_html_e( 'Select bulk action', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                        <select name="action2" id="bulk-action-selector-bottom">
                            <option value="-1"><?php esc_html_e( 'Bulk Actions', 'rockythemes-invoice-builder-for-woocommerce' ); ?></option>
                            <option value="delete"><?php esc_html_e( 'Move to Trash', 'rockythemes-invoice-builder-for-woocommerce' ); ?></option>
                        </select>
                        <input type="submit" id="doaction2" class="button action" value="<?php esc_attr_e( 'Apply', 'rockythemes-invoice-builder-for-woocommerce' ); ?>">
                    </div>
                    <br class="clear">
                </div>
            </form>
        </div>

        <!-- Add Template Modal -->
        <?php
        $categories           = PredefinedTemplates::get_categories();
        $predefined_templates = PredefinedTemplates::get_templates();
        ?>
        <div id="wpinvoice-add-template-modal" class="wpinvoice-admin-modal wpinvoice-template-modal-wide" style="display:none;">
            <div class="wpinvoice-admin-modal-overlay"></div>
            <div class="wpinvoice-admin-modal-content">
                <!-- Main View -->
                <div class="wpinvoice-modal-main-view">
                    <div class="wpinvoice-admin-modal-header">
                        <h2><?php esc_html_e( 'Create New Template', 'rockythemes-invoice-builder-for-woocommerce' ); ?></h2>
                        <button type="button" class="wpinvoice-admin-modal-close">&times;</button>
                    </div>
                    <div class="wpinvoice-admin-modal-body">
                        <form id="wpinvoice-new-template-form">
                            <?php wp_nonce_field( 'wpinvoice_template_nonce', 'wpinvoice_nonce' ); ?>

                            <div class="wpinvoice-form-row wpinvoice-form-row-inline">
                                <div class="wpinvoice-form-field" style="flex: 1;">
                                    <label for="template_name"><?php esc_html_e( 'Template Name', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                                    <input type="text"
                                           id="template_name"
                                           name="template_name"
                                           required
                                           placeholder="<?php esc_attr_e( 'e.g., My Invoice Template', 'rockythemes-invoice-builder-for-woocommerce' ); ?>">
                                </div>
                                <div class="wpinvoice-form-field" style="width: 160px;">
                                    <label for="template_type"><?php esc_html_e( 'Type', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>
                                    <select id="template_type" name="template_type">
                                        <option value="invoice"><?php esc_html_e( 'Invoice', 'rockythemes-invoice-builder-for-woocommerce' ); ?></option>
                                        <option value="receipt"><?php esc_html_e( 'Receipt', 'rockythemes-invoice-builder-for-woocommerce' ); ?></option>
                                    </select>
                                </div>
                            </div>

                            <div class="wpinvoice-form-row" style="margin-bottom: 0;">
                                <label><?php esc_html_e( 'Choose a Template', 'rockythemes-invoice-builder-for-woocommerce' ); ?></label>

                                <!-- Category Filter Pills -->
                                <div class="wpinvoice-category-filters">
                                    <button type="button" class="wpinvoice-category-pill active" data-category="all">
                                        <?php esc_html_e( 'All', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                                    </button>
                                    <?php foreach ( $categories as $category ) : ?>
                                        <button type="button" class="wpinvoice-category-pill" data-category="<?php echo esc_attr( $category['id'] ); ?>">
                                            <?php echo esc_html( $category['name'] ); ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Template Grid -->
                                <div class="wpinvoice-template-grid">
                                    <!-- Blank Template -->
                                    <label class="wpinvoice-template-card selected" data-categories="">
                                        <input type="radio" name="starting_point" value="blank" checked>
                                        <div class="wpinvoice-template-preview blank">
                                            <span class="dashicons dashicons-plus-alt2"></span>
                                        </div>
                                        <span class="wpinvoice-template-name"><?php esc_html_e( 'Blank Template', 'rockythemes-invoice-builder-for-woocommerce' ); ?></span>
                                    </label>

                                    <?php foreach ( $predefined_templates as $template ) : ?>
                                        <label class="wpinvoice-template-card" data-categories="<?php echo esc_attr( implode( ',', $template['categories'] ) ); ?>">
                                            <input type="radio" name="starting_point" value="<?php echo esc_attr( $template['slug'] ); ?>">
                                            <div class="wpinvoice-template-preview">
                                                <?php if ( ! empty( $template['image_url'] ) ) : ?>
                                                    <img src="<?php echo esc_url( $template['image_url'] ); ?>"
                                                         data-invoice-image="<?php echo esc_url( $template['image_url'] ); ?>"
                                                         alt="<?php echo esc_attr( $template['name'] ); ?>">
                                                <?php else : ?>
                                                    <span class="dashicons dashicons-media-document"></span>
                                                <?php endif; ?>
                                                <button type="button" class="wpinvoice-template-preview-btn" data-template-id="<?php echo esc_attr( $template['id'] ); ?>" title="<?php esc_attr_e( 'Preview', 'rockythemes-invoice-builder-for-woocommerce' ); ?>">
                                                    <span class="dashicons dashicons-search"></span>
                                                </button>
                                            </div>
                                            <span class="wpinvoice-template-name"><?php echo esc_html( $template['name'] ); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="wpinvoice-admin-modal-footer">
                        <button type="button" class="button wpinvoice-admin-modal-cancel">
                            <?php esc_html_e( 'Cancel', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </button>
                        <button type="button" class="button button-primary wpinvoice-create-template-btn">
                            <?php esc_html_e( 'Create Template', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </button>
                    </div>
                </div>

                <!-- Preview View -->
                <div class="wpinvoice-modal-preview-view" style="display:none;">
                    <div class="wpinvoice-admin-modal-header">
                        <button type="button" class="wpinvoice-tpl-preview-back">
                            <span class="dashicons dashicons-arrow-left-alt"></span>
                            <?php esc_html_e( 'Back', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </button>
                        <h2 class="wpinvoice-tpl-preview-title"></h2>
                        <div class="wpinvoice-tpl-preview-nav">
                            <button type="button" class="wpinvoice-tpl-preview-nav-btn" data-direction="-1" disabled>
                                <span class="dashicons dashicons-arrow-left-alt2"></span>
                            </button>
                            <button type="button" class="wpinvoice-tpl-preview-nav-btn" data-direction="1">
                                <span class="dashicons dashicons-arrow-right-alt2"></span>
                            </button>
                        </div>
                        <button type="button" class="wpinvoice-admin-modal-close">&times;</button>
                    </div>
                    <div class="wpinvoice-tpl-preview-content">
                        <img src="" alt="" class="wpinvoice-tpl-preview-image">
                    </div>
                    <div class="wpinvoice-admin-modal-footer">
                        <button type="button" class="button button-primary wpinvoice-use-template-btn">
                            <?php esc_html_e( 'Use This Template', 'rockythemes-invoice-builder-for-woocommerce' ); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- React Preview Root - Uses same preview component as Canvas Editor -->
        <div id="wpinvoice-preview-react-root"></div>
        <?php
    }

    /**
     * AJAX handler for creating template.
     *
     * @return void
     */
    public function ajax_create_template() {
        check_ajax_referer( 'wpinvoice_template_nonce', 'wpinvoice_nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $name = sanitize_text_field( wp_unslash( $_POST['template_name'] ?? '' ) );
        $type = sanitize_key( wp_unslash( $_POST['template_type'] ?? 'invoice' ) );
        $starting_point = sanitize_key( wp_unslash( $_POST['starting_point'] ?? 'blank' ) );

        if ( empty( $name ) ) {
            wp_send_json_error( array( 'message' => __( 'Template name is required.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        // Make this the default when the type has no default set yet, so
        // documents of this type are never generated from an empty template.
        $is_default = null === $this->repository->get_default( $type );

        if ( 'blank' === $starting_point ) {
            $template_id = $this->repository->create( array(
                'name'        => $name,
                'type'        => $type,
                'orientation' => 'portrait',
                'is_default'  => $is_default ? 1 : 0,
                'settings'    => array(),
            ) );

            if ( ! $template_id ) {
                wp_send_json_error( array( 'message' => __( 'Failed to create template.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
            }
        } else {
            $importer = new PredefinedTemplateImporter( $this->repository );
            $result   = $importer->import( array(
                'slug'       => $starting_point,
                'name'       => $name,
                'type'       => $type,
                'is_default' => $is_default,
            ) );

            if ( is_wp_error( $result ) ) {
                wp_send_json_error( array( 'message' => $result->get_error_message() ) );
            }

            $template_id = $result['id'];
        }

        wp_send_json_success( array(
            'message'     => __( 'Template created successfully.', 'rockythemes-invoice-builder-for-woocommerce' ),
            'template_id' => $template_id,
            'redirect'    => add_query_arg( '_wpnonce', wp_create_nonce( 'wpinvoice_open_editor' ), admin_url( 'admin.php?page=wpinvoice-editor&template_id=' . $template_id ) ),
        ) );
    }

    /**
     * AJAX handler for deleting template.
     *
     * @return void
     */
    public function ajax_delete_template() {
        check_ajax_referer( 'wpinvoice_pro_admin', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $template_id = absint( $_POST['template_id'] ?? 0 );

        if ( ! $template_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid template ID.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $template = $this->repository->get( $template_id );

        if ( ! $template ) {
            wp_send_json_error( array( 'message' => __( 'Template not found.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        if ( $template['is_default'] ) {
            wp_send_json_error( array( 'message' => __( 'Cannot delete the default template.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $result = $this->repository->delete( $template_id );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Template deleted.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Failed to delete template.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }
    }

    /**
     * AJAX handler for duplicating template.
     *
     * @return void
     */
    public function ajax_duplicate_template() {
        check_ajax_referer( 'wpinvoice_pro_admin', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $template_id = absint( $_POST['template_id'] ?? 0 );

        if ( ! $template_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid template ID.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $new_id = $this->repository->duplicate( $template_id );

        if ( $new_id ) {
            wp_send_json_success( array(
                'message'     => __( 'Template duplicated.', 'rockythemes-invoice-builder-for-woocommerce' ),
                'template_id' => $new_id,
            ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Failed to duplicate template.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }
    }

    /**
     * AJAX handler for setting default template.
     *
     * @return void
     */
    public function ajax_set_default() {
        check_ajax_referer( 'wpinvoice_pro_admin', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $template_id = absint( $_POST['template_id'] ?? 0 );

        if ( ! $template_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid template ID.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $result = $this->repository->set_default( $template_id );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Default template updated.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Failed to update default template.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }
    }

    /**
     * AJAX handler for renaming template.
     *
     * @return void
     */
    public function ajax_rename_template() {
        check_ajax_referer( 'wpinvoice_pro_admin', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $template_id = absint( $_POST['template_id'] ?? 0 );
        $new_name    = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );

        if ( ! $template_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid template ID.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        if ( empty( $new_name ) ) {
            wp_send_json_error( array( 'message' => __( 'Template name is required.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $template = $this->repository->get( $template_id );

        if ( ! $template ) {
            wp_send_json_error( array( 'message' => __( 'Template not found.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $result = $this->repository->update( $template_id, array( 'name' => $new_name ) );

        if ( $result ) {
            wp_send_json_success( array(
                'message' => __( 'Template renamed successfully.', 'rockythemes-invoice-builder-for-woocommerce' ),
                'name'    => $new_name,
            ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Failed to rename template.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }
    }

    /**
     * AJAX handler for moving template to trash.
     *
     * @return void
     */
    public function ajax_trash_template() {
        check_ajax_referer( 'wpinvoice_pro_admin', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $template_id = absint( $_POST['template_id'] ?? 0 );

        if ( ! $template_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid template ID.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        // Protect blank templates from deletion.
        $blank_ids = array(
            (int) get_option( 'wpinvoice_pro_blank_template_id', 0 ),
            (int) get_option( 'wpinvoice_pro_blank_receipt_template_id', 0 ),
        );
        if ( in_array( $template_id, $blank_ids, true ) ) {
            wp_send_json_error( array( 'message' => __( 'The Blank Template cannot be deleted.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $result = $this->repository->trash( $template_id );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Template moved to trash.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Failed to trash template. It may be the default template.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }
    }

    /**
     * AJAX handler for restoring template from trash.
     *
     * @return void
     */
    public function ajax_restore_template() {
        check_ajax_referer( 'wpinvoice_pro_admin', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $template_id = absint( $_POST['template_id'] ?? 0 );

        if ( ! $template_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid template ID.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $result = $this->repository->restore( $template_id );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Template restored.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Failed to restore template.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }
    }

    /**
     * AJAX handler for permanently deleting template.
     *
     * @return void
     */
    public function ajax_delete_permanently() {
        check_ajax_referer( 'wpinvoice_pro_admin', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $template_id = absint( $_POST['template_id'] ?? 0 );

        if ( ! $template_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid template ID.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        // Protect blank templates from deletion.
        $blank_ids = array(
            (int) get_option( 'wpinvoice_pro_blank_template_id', 0 ),
            (int) get_option( 'wpinvoice_pro_blank_receipt_template_id', 0 ),
        );
        if ( in_array( $template_id, $blank_ids, true ) ) {
            wp_send_json_error( array( 'message' => __( 'The Blank Template cannot be deleted.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $result = $this->repository->delete( $template_id );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Template permanently deleted.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Failed to delete template.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }
    }

    /**
     * AJAX handler for emptying trash.
     *
     * @return void
     */
    public function ajax_empty_trash() {
        check_ajax_referer( 'wpinvoice_pro_admin', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $deleted = $this->repository->empty_trash();

        wp_send_json_success( array(
            /* translators: %d: number of deleted templates */
            'message' => sprintf( __( '%d template(s) permanently deleted.', 'rockythemes-invoice-builder-for-woocommerce' ), $deleted ),
            'deleted' => $deleted,
        ) );
    }

    /**
     * AJAX handler for bulk actions on templates.
     *
     * @return void
     */
    public function ajax_bulk_action_templates() {
        check_ajax_referer( 'wpinvoice_pro_admin', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $action       = sanitize_key( wp_unslash( $_POST['bulk_action'] ?? '' ) );
        $template_ids = isset( $_POST['template_ids'] ) ? array_map( 'absint', (array) $_POST['template_ids'] ) : array();

        if ( empty( $template_ids ) ) {
            wp_send_json_error( array( 'message' => __( 'No templates selected.', 'rockythemes-invoice-builder-for-woocommerce' ) ) );
        }

        $processed        = 0;
        $skipped          = 0;
        $blank_ids        = array(
            (int) get_option( 'wpinvoice_pro_blank_template_id', 0 ),
            (int) get_option( 'wpinvoice_pro_blank_receipt_template_id', 0 ),
        );

        foreach ( $template_ids as $id ) {
            // Protect blank templates.
            if ( in_array( $id, $blank_ids, true ) ) {
                $skipped++;
                continue;
            }

            $template = $this->repository->get( $id );
            if ( ! $template ) {
                $skipped++;
                continue;
            }

            switch ( $action ) {
                case 'trash':
                    if ( ! $template['is_default'] && $this->repository->trash( $id ) ) {
                        $processed++;
                    } else {
                        $skipped++;
                    }
                    break;

                case 'restore':
                    if ( $this->repository->restore( $id ) ) {
                        $processed++;
                    } else {
                        $skipped++;
                    }
                    break;

                case 'delete_permanently':
                    if ( $this->repository->delete( $id ) ) {
                        $processed++;
                    } else {
                        $skipped++;
                    }
                    break;

                default:
                    $skipped++;
            }
        }

        $messages = array(
            /* translators: 1: number of templates acted on, 2: number skipped */
            'trash'              => __( '%1$d template(s) moved to trash, %2$d skipped.', 'rockythemes-invoice-builder-for-woocommerce' ),
            /* translators: 1: number of templates acted on, 2: number skipped */
            'restore'            => __( '%1$d template(s) restored, %2$d skipped.', 'rockythemes-invoice-builder-for-woocommerce' ),
            /* translators: 1: number of templates acted on, 2: number skipped */
            'delete_permanently' => __( '%1$d template(s) permanently deleted, %2$d skipped.', 'rockythemes-invoice-builder-for-woocommerce' ),
        );

        $message = isset( $messages[ $action ] )
            ? sprintf( $messages[ $action ], $processed, $skipped )
            : __( 'Action completed.', 'rockythemes-invoice-builder-for-woocommerce' );

        wp_send_json_success( array(
            'message'   => $message,
            'processed' => $processed,
            'skipped'   => $skipped,
        ) );
    }

}
