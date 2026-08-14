<?php
/**
 * Plugin Activator class.
 *
 * Handles plugin activation and deactivation tasks.
 *
 * @package RockyThemes\WPInvoicePro\Core
 */

namespace RockyThemes\WPInvoicePro\Core;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class Activator
 *
 * Handles plugin activation and deactivation tasks including
 * database table creation and cleanup.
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
     * Option key holding the user's answer to "what happens to my data when
     * this plugin is removed?".
     *
     * Absent means keep, so an install that predates the setting - or one whose
     * owner never opened the screen - is protected. Deliberately a standalone
     * option rather than a key inside wpinvoice_pro_settings: that array is
     * itself deleted on uninstall, and both builds rewrite it through their own
     * sanitisers.
     *
     * Not to be confused with wpinvoice_pro_preserve_data, which is a machine
     * flag written by the free build when it hands over to the paid one, and
     * which exists only because paid builds already in the field read it.
     *
     * Stored as 1 or 0, never as a boolean. update_option( $key, false ) on an
     * option that does not exist yet writes NOTHING: get_option() returns the
     * false default, WordPress compares it to the new false, decides nothing
     * changed and returns early. Clearing the checkbox would silently not save.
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
        // Create database tables.
        self::create_tables();

        // Lock down the uploads directory.
        self::secure_upload_dir();
        update_option( self::UPLOADS_SECURED_OPTION, self::UPLOADS_SECURED_VERSION );

        // Ensure blank templates exist (invoice + receipt).
        self::ensure_blank_template();
        self::ensure_blank_template( 'receipt' );

        // Set database version.
        update_option( self::DB_VERSION_OPTION, self::DB_VERSION );

        // Set activation flag for redirect to welcome page.
        set_transient( 'wpinvoice_pro_activated', true, 30 );

        // Register the My Account "view-invoice" endpoint before flushing so the
        // regenerated rules include it. During activation 'init' has already fired,
        // so MyAccountIntegration's on-init registration has not run yet; without
        // this, pretty-permalink sites 404 on /my-account/view-invoice/{id}/.
        add_rewrite_endpoint( 'view-invoice', EP_ROOT | EP_PAGES );

        // Flush rewrite rules.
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
        // Clear scheduled events.
        wp_clear_scheduled_hook( 'wpinvoice_pro_daily_cleanup' );

        // Flush rewrite rules.
        flush_rewrite_rules();
    }

    /**
     * Harden the plugin's uploads directory.
     *
     * The per-document subdirectories (invoices, receipts, fonts)
     * write their own .htaccess, but the parent directory had none, so anything
     * sitting directly in it was served to anonymous visitors. Adds directory
     * protection at the root, locks down the Dompdf temp directory, and removes
     * a leftover HTML dump of the last generated document.
     *
     * Deliberately does NOT use "deny from all" at the root: the fonts
     * subdirectory has to stay browser-readable for @font-face to work.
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

        // Block directory listing and direct requests for markup/scripts, while
        // leaving font files readable. Both Apache 2.2 and 2.4 syntaxes so the
        // rules apply whether or not mod_access_compat is loaded.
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

        // Remove the leftover debug dump written by earlier versions. It held the
        // full HTML of the last generated document, including billing name and
        // address, line items and totals.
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

        // Templates table.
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

        // Template elements table.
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

        // Category assignments table.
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

        // Invoice numbers table.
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

        // Include WordPress database upgrade functions.
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // Create/update tables.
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
        // Plugin updates do not fire the activation hook, so existing installs
        // are hardened here instead. Cheap option read, runs its work once.
        if ( get_option( self::UPLOADS_SECURED_OPTION ) !== self::UPLOADS_SECURED_VERSION ) {
            self::secure_upload_dir();
            update_option( self::UPLOADS_SECURED_OPTION, self::UPLOADS_SECURED_VERSION );
        }

        if ( self::needs_upgrade() ) {
            $current_version = get_option( self::DB_VERSION_OPTION, '0.0.0' );

            // Run migrations based on version.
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

        // Self-heal: the custom tables can be dropped externally (e.g. by a
        // database reset tool) while the stored DB version still reads current,
        // which would short-circuit the upgrade above. Recreate them so the
        // plugin doesn't silently fail with "Failed to create template".
        // Cache the healthy result so the SHOW TABLES check runs at most once
        // per day instead of on every request.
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

        // Only cache the healthy state if the tables were actually created.
        // If creation is blocked (e.g. orphaned InnoDB tablespace files left
        // on disk), leave the transient unset so the next load retries instead
        // of masking the failure.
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
     * Ensure a Blank Template exists in the database.
     *
     * Creates a completely empty template that is always available
     * Stores its ID in wp_options.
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

        // Check if template still exists in DB.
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

        // Create blank template via direct INSERT.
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
     * Migration to version 1.1.0 - Add status column to templates.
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
     * Uninstall plugin - remove all data.
     *
     * Called from uninstall.php
     *
     * @return void
     */
    public static function uninstall() {
        global $wpdb;

        /*
         * The owner's own choice, from Settings -> Advanced. Absent means keep,
         * so deleting the plugin by accident cannot cost a shop its invoice
         * history; removing everything has to be asked for.
         *
         * This guard lives here rather than in uninstall.php on purpose. Both
         * builds declare this class, so whichever one is loaded first answers
         * class_exists() for both - putting the check here means the answer is
         * honoured no matter whose copy ends up running.
         */
        if ( get_option( self::KEEP_DATA_OPTION, 1 ) ) {
            return;
        }

        // Compatibility with paid builds already in the field: they write this
        // flag when handing over, and read it here.
        $preserve_data = get_option( 'wpinvoice_pro_preserve_data', false );
        if ( $preserve_data ) {
            return;
        }

        // Drop custom tables.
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

        // Delete options.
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
            self::KEEP_DATA_OPTION,
            'wpinvoice_handed_over_from_free',
        );

        foreach ( $options as $option ) {
            delete_option( $option );
        }

        // Clear any transients.
        delete_transient( 'wpinvoice_pro_activated' );

        // Clear remote template transients.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                '_transient_wpinvoice_rtpl_%',
                '_transient_timeout_wpinvoice_rtpl_%'
            )
        );

        // Clear predefined template image maps.
        /*
         * Guarded because the two builds share this namespace but not this
         * class: the paid build ships RemoteTemplateService instead. If the
         * wrong pairing of Activator copy and registered autoloader ever occurs,
         * an unguarded call here is a fatal AFTER the tables have already been
         * dropped - a half-finished uninstall with no way to resume.
         */
        if ( class_exists( '\RockyThemes\WPInvoicePro\Templates\BundledTemplateService' ) ) {
            \RockyThemes\WPInvoicePro\Templates\BundledTemplateService::clear_image_maps();
        }

    }
}
