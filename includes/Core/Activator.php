<?php
/**
 * Plugin activator.
 *
 * @package RockyThemes\WPInvoicePro\Core
 */

namespace RockyThemes\WPInvoicePro\Core;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Activation, deactivation, schema upgrades and uninstall cleanup.
 */
class Activator {

    /**
     * Database version.
     *
     * @var string
     */
    const DB_VERSION = '1.3.0';

    /**
     * Database version option key.
     *
     * @var string
     */
    const DB_VERSION_OPTION = 'wpinvoice_pro_db_version';

    /**
     * Uploads-hardening revision. Bump to re-run secure_upload_dir() on
     * existing installs.
     *
     * @var string
     */
    const UPLOADS_SECURED_VERSION = '1';

    /**
     * Option key recording the applied uploads-hardening revision.
     *
     * @var string
     */
    const UPLOADS_SECURED_OPTION = 'wpinvoice_pro_uploads_secured';

    /**
     * Option holding the owner's choice to keep data when the plugin is removed.
     *
     * Absent means keep. Stored as 1 or 0: update_option() cannot save false to a new option.
     *
     * @var string
     */
    const KEEP_DATA_OPTION = 'wpinvoice_pro_keep_data_on_uninstall';

    /**
     * Run activation tasks.
     *
     * @return void
     */
    public static function activate() {
        self::create_tables();

        self::secure_upload_dir();
        update_option( self::UPLOADS_SECURED_OPTION, self::UPLOADS_SECURED_VERSION );

        self::ensure_blank_template();
        self::ensure_blank_template( 'receipt' );

        update_option( self::DB_VERSION_OPTION, self::DB_VERSION );

        // Set activation flag for redirect to welcome page.
        set_transient( 'wpinvoice_pro_activated', true, 30 );

        // 'init' has already fired during activation, so the endpoint is registered here before the flush.
        add_rewrite_endpoint( 'view-invoice', EP_ROOT | EP_PAGES );

        flush_rewrite_rules();

        // Mark the rewrite rules current so the on-init self-heal flush does not repeat.
        update_option( 'wpinvoice_pro_rewrite_version', defined( 'WPINVOICE_IBWC_VERSION' ) ? WPINVOICE_IBWC_VERSION : '1' );
    }

    /**
     * Run deactivation tasks.
     *
     * @return void
     */
    public static function deactivate() {
        wp_clear_scheduled_hook( 'wpinvoice_pro_daily_cleanup' );

        flush_rewrite_rules();
    }

    /**
     * Harden the plugin's uploads directory.
     *
     * No "deny from all" at the root: the fonts subdirectory must stay browser-readable.
     *
     * @return void
     */
    public static function secure_upload_dir() {
        $upload_dir = wp_upload_dir();

        if ( ! empty( $upload_dir['error'] ) ) {
            return;
        }

        $base_dir = $upload_dir['basedir'] . '/wpinvoice-pro';

        if ( ! file_exists( $base_dir ) && ! wp_mkdir_p( $base_dir ) ) {
            return;
        }

        /*
         * Blocks directory listing and requests for markup or scripts, leaves fonts readable.
         * Apache 2.2 and 2.4 syntax, so the rules apply with or without mod_access_compat.
         */
        $htaccess = $base_dir . '/.htaccess';
        if ( ! file_exists( $htaccess ) ) {
            $rules = "Options -Indexes\n"
                . "<FilesMatch \"\\.(?i:html?|phtml|php|phar)$\">\n"
                . "<IfModule mod_authz_core.c>\n"
                . "Require all denied\n"
                . "</IfModule>\n"
                . "<IfModule !mod_authz_core.c>\n"
                . "Order Allow,Deny\n"
                . "Deny from all\n"
                . "</IfModule>\n"
                . "</FilesMatch>\n";
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
            file_put_contents( $htaccess, $rules );
        }

        // Servers that ignore .htaccess still should not list the directory.
        $index = $base_dir . '/index.php';
        if ( ! file_exists( $index ) ) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
            file_put_contents( $index, "<?php\n// Silence is golden.\n" );
        }

        // Dompdf's temp directory holds intermediate render artifacts.
        $temp_dir = $base_dir . '/temp';
        if ( file_exists( $temp_dir ) || wp_mkdir_p( $temp_dir ) ) {
            $temp_htaccess = $temp_dir . '/.htaccess';
            if ( ! file_exists( $temp_htaccess ) ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
                file_put_contents( $temp_htaccess, "deny from all\n" );
            }
        }

        // Stale debug dump with the full HTML of the last document, customer data included.
        $stale_dump = $base_dir . '/debug-pdf-html.html';
        if ( file_exists( $stale_dump ) ) {
            wp_delete_file( $stale_dump );
        }
    }

    /**
     * Create database tables.
     *
     * @return void
     */
    public static function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $templates_table = $wpdb->prefix . 'wpinvoice_templates';
        $templates_sql = "CREATE TABLE {$templates_table} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            type varchar(20) NOT NULL DEFAULT 'invoice',
            orientation varchar(20) NOT NULL DEFAULT 'portrait',
            is_default tinyint(1) NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL DEFAULT 'active',
            settings longtext,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY type (type),
            KEY is_default (is_default),
            KEY status (status)
        ) {$charset_collate};";

        $elements_table = $wpdb->prefix . 'wpinvoice_template_elements';
        $elements_sql = "CREATE TABLE {$elements_table} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            template_id bigint(20) UNSIGNED NOT NULL,
            section varchar(20) NOT NULL,
            element_type varchar(50) NOT NULL,
            position int(10) UNSIGNED NOT NULL DEFAULT 0,
            settings longtext,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY template_id (template_id),
            KEY section (section),
            KEY position (position)
        ) {$charset_collate};";

        $category_table = $wpdb->prefix . 'wpinvoice_category_assignments';
        $category_sql = "CREATE TABLE {$category_table} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            category_id bigint(20) UNSIGNED NOT NULL,
            template_id bigint(20) UNSIGNED NOT NULL,
            priority int(10) UNSIGNED NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY category_template (category_id, template_id),
            KEY template_id (template_id),
            KEY priority (priority)
        ) {$charset_collate};";

        $numbers_table = $wpdb->prefix . 'wpinvoice_numbers';
        $numbers_sql = "CREATE TABLE {$numbers_table} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            order_id bigint(20) UNSIGNED NOT NULL,
            invoice_number varchar(100) NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY order_id (order_id),
            UNIQUE KEY invoice_number (invoice_number)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        dbDelta( $templates_sql );
        dbDelta( $elements_sql );
        dbDelta( $category_sql );
        dbDelta( $numbers_sql );
    }

    /**
     * Check if database needs upgrade.
     *
     * @return bool
     */
    public static function needs_upgrade() {
        $current_version = get_option( self::DB_VERSION_OPTION, '0.0.0' );
        return version_compare( $current_version, self::DB_VERSION, '<' );
    }

    /**
     * Run database upgrade if needed.
     *
     * @return void
     */
    public static function maybe_upgrade() {
        // Updates do not fire the activation hook, so existing installs are hardened here.
        if ( get_option( self::UPLOADS_SECURED_OPTION ) !== self::UPLOADS_SECURED_VERSION ) {
            self::secure_upload_dir();
            update_option( self::UPLOADS_SECURED_OPTION, self::UPLOADS_SECURED_VERSION );
        }

        if ( self::needs_upgrade() ) {
            $current_version = get_option( self::DB_VERSION_OPTION, '0.0.0' );

            if ( version_compare( $current_version, '1.1.0', '<' ) ) {
                self::migrate_to_1_1_0();
            }

            self::create_tables();
            self::ensure_blank_template();
            self::ensure_blank_template( 'receipt' );
                    update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
            set_transient( 'wpinvoice_pro_schema_ok', 1, DAY_IN_SECONDS );
            return;
        }

        /*
         * The tables can be dropped externally while the stored DB version still reads current.
         * A healthy schema is cached for a day, so SHOW TABLES does not run on every request.
         */
        if ( get_transient( 'wpinvoice_pro_schema_ok' ) ) {
            return;
        }

        if ( self::tables_exist() ) {
            set_transient( 'wpinvoice_pro_schema_ok', 1, DAY_IN_SECONDS );
            return;
        }

        self::create_tables();
        self::ensure_blank_template();
        self::ensure_blank_template( 'receipt' );

        // Cache only a schema that exists, so a blocked creation is retried on the next load.
        if ( self::tables_exist() ) {
            set_transient( 'wpinvoice_pro_schema_ok', 1, DAY_IN_SECONDS );
        }
    }

    /**
     * Check whether the plugin's core custom tables exist.
     *
     * Uses the templates table as a sentinel for the full schema.
     *
     * @return bool
     */
    private static function tables_exist() {
        global $wpdb;

        $table = $wpdb->prefix . 'wpinvoice_templates';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );

        return $found === $table;
    }

    /**
     * Ensure a blank template exists and store its ID in wp_options.
     *
     * @param string $type Template type ('invoice' or 'receipt').
     * @return void
     */
    public static function ensure_blank_template( $type = 'invoice' ) {
        global $wpdb;

        $option_key = 'invoice' === $type
            ? 'wpinvoice_pro_blank_template_id'
            : 'wpinvoice_pro_blank_' . $type . '_template_id';

        $blank_id = (int) get_option( $option_key, 0 );

        if ( $blank_id > 0 ) {
            $exists = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
                $wpdb->prepare(
                    "SELECT id FROM {$wpdb->prefix}wpinvoice_templates WHERE id = %d AND status = 'active'",
                    $blank_id
                )
            );
            if ( $exists ) {
                return;
            }
        }

        $type_labels = array(
            'invoice'      => 'Blank Template',
            'receipt'      => 'Blank Receipt',
        );

        $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $wpdb->prefix . 'wpinvoice_templates',
            array(
                'name'        => $type_labels[ $type ] ?? 'Blank Template',
                'type'        => $type,
                'orientation' => 'portrait',
                'is_default'  => 0,
                'status'      => 'active',
                'settings'    => wp_json_encode( array() ),
            ),
            array( '%s', '%s', '%s', '%d', '%s', '%s' )
        );

        $new_id = $wpdb->insert_id;
        if ( $new_id ) {
            update_option( $option_key, $new_id );
        }
    }

    /**
     * Migration to 1.1.0: add the status column to templates.
     *
     * @return void
     */
    private static function migrate_to_1_1_0() {
        global $wpdb;

        $table = $wpdb->prefix . 'wpinvoice_templates';

        // $table is $wpdb->prefix plus a literal, and it goes in through the %i
        // identifier placeholder, which quotes it.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-time schema upgrade for this plugin's own table; there is nothing to cache during an upgrade routine.
        $column_exists = $wpdb->get_results(
            $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $table, 'status' )
        );

        if ( empty( $column_exists ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-time schema upgrade for this plugin's own table.
            $wpdb->query(
                $wpdb->prepare(
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- one-time schema upgrade for this plugin's own table.
                    'ALTER TABLE %i ADD COLUMN status varchar(20) NOT NULL DEFAULT %s AFTER is_default',
                    $table,
                    'active'
                )
            );

            // Add index.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-time schema upgrade for this plugin's own table.
            $wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD INDEX status (status)', $table ) );
        }
    }

    /**
     * Remove all plugin data. Called from uninstall.php.
     *
     * @return void
     */
    public static function uninstall() {
        global $wpdb;

        /*
         * Absent means keep: removing the data has to be asked for.
         * Checked here, not in uninstall.php, so it holds whichever build's copy of this class runs.
         */
        if ( get_option( self::KEEP_DATA_OPTION, 1 ) ) {
            return;
        }

        // Paid builds write this flag when handing over, and read it here.
        $preserve_data = get_option( 'wpinvoice_pro_preserve_data', false );
        if ( $preserve_data ) {
            return;
        }

        $tables = array(
            $wpdb->prefix . 'wpinvoice_templates',
            $wpdb->prefix . 'wpinvoice_template_elements',
            $wpdb->prefix . 'wpinvoice_category_assignments',
            $wpdb->prefix . 'wpinvoice_numbers',
        );

        foreach ( $tables as $table ) {
            // Same as above: the name is built here, not received.
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
            $wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
        }

        $options = array(
            self::DB_VERSION_OPTION,
            'wpinvoice_pro_settings',
            'wpinvoice_pro_wizard_completed',
            self::UPLOADS_SECURED_OPTION,
            'wpinvoice_pro_preserve_data',
            'wpinvoice_pro_blank_template_id',
            'wpinvoice_pro_blank_receipt_template_id',
            'wpinvoice_pro_previous_default_template_id',
            'wpinvoice_pro_rewrite_version',
            'wpinvoice_pro_storage_token',
            self::KEEP_DATA_OPTION,
            'wpinvoice_handed_over_from_free',
        );

        foreach ( $options as $option ) {
            delete_option( $option );
        }

        delete_transient( 'wpinvoice_pro_activated' );

        delete_metadata( 'user', 0, 'wpinvoice_review_notice', '', true );

        // Clear remote template transients.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                '_transient_wpinvoice_rtpl_%',
                '_transient_timeout_wpinvoice_rtpl_%'
            )
        );

        /*
         * The paid build shares this namespace but not this class. An unguarded call could
         * fatal after the tables are already dropped.
         */
        if ( class_exists( '\RockyThemes\WPInvoicePro\Templates\BundledTemplateService' ) ) {
            \RockyThemes\WPInvoicePro\Templates\BundledTemplateService::clear_image_maps();
        }

    }
}
