<?php
/**
 * REST API Controller class.
 *
 * Handles REST API endpoints registration and routing.
 *
 * @package RockyThemes\WPInvoicePro\API
 */

namespace RockyThemes\WPInvoicePro\API;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class RestController
 *
 * Base REST API controller.
 */
class RestController {

    /**
     * API namespace.
     *
     * @var string
     */
    protected $namespace = 'wpinvoice/v1';

    /**
     * RestController instance.
     *
     * @var RestController|null
     */
    private static $instance = null;

    /**
     * Per-feature endpoint handlers.
     *
     * @var TemplatesEndpoint
     */
    private $templates_endpoint;

    /**
     * @var SettingsEndpoint
     */
    private $settings_endpoint;

    /**
     * @var PredefinedEndpoint
     */
    private $predefined_endpoint;

    /**
     * @var CategoriesEndpoint
     */
    private $categories_endpoint;

    /**
     * @var PdfEndpoint
     */
    private $pdf_endpoint;

    /**
     * @var OrdersEndpoint
     */
    private $orders_endpoint;

    /**
     * Get RestController instance.
     *
     * @return RestController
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
        $this->templates_endpoint  = new TemplatesEndpoint();
        $this->settings_endpoint   = new SettingsEndpoint();
        $this->predefined_endpoint = new PredefinedEndpoint();
        $this->categories_endpoint = new CategoriesEndpoint();
        $this->pdf_endpoint        = new PdfEndpoint();
        $this->orders_endpoint     = new OrdersEndpoint();
        $this->init_hooks();
    }

    /**
     * Initialize hooks.
     *
     * @return void
     */
    private function init_hooks() {
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }

    /**
     * Register REST API routes.
     *
     * @return void
     */
    public function register_routes() {
        // Templates endpoints.
        register_rest_route(
            $this->namespace,
            '/templates',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this->templates_endpoint, 'get_templates' ),
                    'permission_callback' => array( $this, 'check_admin_permission' ),
                ),
                array(
                    'methods'             => \WP_REST_Server::CREATABLE,
                    'callback'            => array( $this->templates_endpoint, 'create_template' ),
                    'permission_callback' => array( $this, 'check_admin_permission' ),
                ),
            )
        );

        register_rest_route(
            $this->namespace,
            '/templates/(?P<id>\d+)',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this->templates_endpoint, 'get_template' ),
                    'permission_callback' => array( $this, 'check_admin_permission' ),
                    'args'                => array(
                        'id' => array(
                            'required'          => true,
                            'validate_callback' => function( $param ) {
                                return is_numeric( $param );
                            },
                        ),
                    ),
                ),
                array(
                    'methods'             => \WP_REST_Server::EDITABLE,
                    'callback'            => array( $this->templates_endpoint, 'update_template' ),
                    'permission_callback' => array( $this, 'check_admin_permission' ),
                ),
                array(
                    'methods'             => \WP_REST_Server::DELETABLE,
                    'callback'            => array( $this->templates_endpoint, 'delete_template' ),
                    'permission_callback' => array( $this, 'check_admin_permission' ),
                ),
            )
        );

        register_rest_route(
            $this->namespace,
            '/templates/(?P<id>\d+)/duplicate',
            array(
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => array( $this->templates_endpoint, 'duplicate_template' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            )
        );

        // Template export endpoint.
        register_rest_route(
            $this->namespace,
            '/templates/(?P<id>\d+)/export',
            array(
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => array( $this->templates_endpoint, 'export_template' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
                'args'                => array(
                    'id' => array(
                        'required'          => true,
                        'validate_callback' => function( $param ) {
                            return is_numeric( $param );
                        },
                    ),
                ),
            )
        );

        // Template preview endpoint (HTML preview for admin templates list).
        register_rest_route(
            $this->namespace,
            '/templates/(?P<id>\d+)/preview',
            array(
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => array( $this->templates_endpoint, 'get_template_preview' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
                'args'                => array(
                    'id' => array(
                        'required'          => true,
                        'validate_callback' => function( $param ) {
                            return is_numeric( $param );
                        },
                    ),
                ),
            )
        );

        // Template import endpoint.
        register_rest_route(
            $this->namespace,
            '/templates/import',
            array(
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => array( $this->templates_endpoint, 'import_template' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            )
        );

        // Predefined templates endpoints.
        register_rest_route(
            $this->namespace,
            '/predefined-templates',
            array(
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => array( $this->predefined_endpoint, 'get_predefined_templates' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            )
        );

        register_rest_route(
            $this->namespace,
            '/predefined-templates/(?P<id>\d+)',
            array(
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => array( $this->predefined_endpoint, 'get_predefined_template' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
                'args'                => array(
                    'id' => array(
                        'required'          => true,
                        'validate_callback' => function( $param ) {
                            return is_numeric( $param );
                        },
                    ),
                ),
            )
        );

        register_rest_route(
            $this->namespace,
            '/predefined-templates/(?P<id>\d+)/import',
            array(
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => array( $this->predefined_endpoint, 'import_predefined_template' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
                'args'                => array(
                    'id' => array(
                        'required'          => true,
                        'validate_callback' => function( $param ) {
                            return is_numeric( $param );
                        },
                    ),
                ),
            )
        );

        // Settings endpoints.
        register_rest_route(
            $this->namespace,
            '/settings',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this->settings_endpoint, 'get_settings' ),
                    'permission_callback' => array( $this, 'check_admin_permission' ),
                ),
                array(
                    'methods'             => \WP_REST_Server::CREATABLE,
                    'callback'            => array( $this->settings_endpoint, 'update_settings' ),
                    'permission_callback' => array( $this, 'check_admin_permission' ),
                ),
            )
        );

        // PDF endpoints.
        register_rest_route(
            $this->namespace,
            '/pdf/(?P<order_id>\d+)',
            array(
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => array( $this->pdf_endpoint, 'generate_pdf' ),
                'permission_callback' => array( $this->pdf_endpoint, 'check_pdf_permission' ),
                'args'                => array(
                    'order_id' => array(
                        'required'          => true,
                        'validate_callback' => function( $param ) {
                            return is_numeric( $param );
                        },
                    ),
                    'template_id' => array(
                        'required' => false,
                        'default'  => null,
                    ),
                    'action' => array(
                        'required' => false,
                        'default'  => 'download',
                        'enum'     => array( 'download', 'view' ),
                    ),
                ),
            )
        );

        // PDF preview endpoint (without order).
        register_rest_route(
            $this->namespace,
            '/pdf/preview',
            array(
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => array( $this->pdf_endpoint, 'preview_pdf' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
                'args'                => array(
                    'template_id' => array(
                        'required' => false,
                        'default'  => null,
                    ),
                ),
            )
        );

        // Orders endpoint (for preview).
        register_rest_route(
            $this->namespace,
            '/orders',
            array(
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => array( $this->orders_endpoint, 'get_orders' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            )
        );

        // Single order endpoint (for preview with real data).
        register_rest_route(
            $this->namespace,
            '/orders/(?P<id>\d+)',
            array(
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => array( $this->orders_endpoint, 'get_order' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
                'args'                => array(
                    'id' => array(
                        'required'          => true,
                        'validate_callback' => function( $param ) {
                            return is_numeric( $param );
                        },
                    ),
                ),
            )
        );

        // Category assignments endpoints.
        register_rest_route(
            $this->namespace,
            '/category-assignments',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this->categories_endpoint, 'get_category_assignments' ),
                    'permission_callback' => array( $this, 'check_admin_permission' ),
                ),
                array(
                    'methods'             => \WP_REST_Server::CREATABLE,
                    'callback'            => array( $this->categories_endpoint, 'create_category_assignment' ),
                    'permission_callback' => array( $this, 'check_admin_permission' ),
                ),
            )
        );

        register_rest_route(
            $this->namespace,
            '/category-assignments/(?P<id>\d+)',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this->categories_endpoint, 'get_category_assignment' ),
                    'permission_callback' => array( $this, 'check_admin_permission' ),
                    'args'                => array(
                        'id' => array(
                            'required'          => true,
                            'validate_callback' => function( $param ) {
                                return is_numeric( $param );
                            },
                        ),
                    ),
                ),
                array(
                    'methods'             => \WP_REST_Server::EDITABLE,
                    'callback'            => array( $this->categories_endpoint, 'update_category_assignment' ),
                    'permission_callback' => array( $this, 'check_admin_permission' ),
                ),
                array(
                    'methods'             => \WP_REST_Server::DELETABLE,
                    'callback'            => array( $this->categories_endpoint, 'delete_category_assignment' ),
                    'permission_callback' => array( $this, 'check_admin_permission' ),
                ),
            )
        );

        // Batch save category assignments.
        register_rest_route(
            $this->namespace,
            '/category-assignments/batch',
            array(
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => array( $this->categories_endpoint, 'batch_save_category_assignments' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            )
        );

        // Get available categories for assignment.
        register_rest_route(
            $this->namespace,
            '/categories',
            array(
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => array( $this->categories_endpoint, 'get_product_categories' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            )
        );
    }

    /**
     * Check if user has admin permission.
     *
     * @return bool
     */
    public function check_admin_permission() {
        return current_user_can( 'manage_woocommerce' );
    }
}
