<?php
/**
 * Plugin Loader Class
 *
 * Handles class autoloading and hook registration for the plugin.
 *
 * @package Neon_Visual_Customizer
 * @since   1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class NVC_Loader
 *
 * Responsible for loading plugin classes and registering hooks.
 */
class NVC_Loader {

    /**
     * Array of actions to register
     *
     * @var array
     */
    protected $actions = array();

    /**
     * Array of filters to register
     *
     * @var array
     */
    protected $filters = array();

    /**
     * Admin instance
     *
     * @var NVC_Admin
     */
    protected $admin;

    /**
     * Frontend instance
     *
     * @var NVC_Frontend
     */
    protected $frontend;

    /**
     * AJAX instance
     *
     * @var NVC_Ajax
     */
    protected $ajax;

    /**
     * Cart instance
     *
     * @var NVC_Cart
     */
    protected $cart;

    /**
     * Constructor
     */
    public function __construct() {
        $this->load_dependencies();
        $this->define_admin_hooks();
        $this->define_frontend_hooks();
        $this->define_ajax_hooks();
        $this->define_cart_hooks();
    }

    /**
     * Load required plugin files
     */
    private function load_dependencies() {
        $includes_dir = NVC_PLUGIN_DIR . 'includes/';

        // Required files
        $required_files = array(
            'class-nvc-admin.php',
            'class-nvc-frontend.php',
            'class-nvc-ajax.php',
            'class-nvc-cart.php',
            'class-nvc-product-types.php',
        );

        // Check and load each file
        foreach ( $required_files as $file ) {
            $file_path = $includes_dir . $file;
            if ( file_exists( $file_path ) ) {
                require_once $file_path;
            } else {
                // Log error for debugging
                error_log( 'Neon Visual Customizer: Missing file - ' . $file_path );
                return;
            }
        }

        // Instantiate classes
        $this->admin    = new NVC_Admin();
        $this->frontend = new NVC_Frontend();
        $this->ajax     = new NVC_Ajax();
        $this->cart     = new NVC_Cart();
    }

    /**
     * Register admin-related hooks
     */
    private function define_admin_hooks() {
        // Admin menu
        $this->add_action( 'admin_menu', $this->admin, 'add_admin_menu' );

        // Admin scripts and styles
        $this->add_action( 'admin_enqueue_scripts', $this->admin, 'enqueue_styles' );
        $this->add_action( 'admin_enqueue_scripts', $this->admin, 'enqueue_scripts' );

        // Register settings
        $this->add_action( 'admin_init', $this->admin, 'register_settings' );

        // WooCommerce product meta boxes
        $this->add_action( 'add_meta_boxes', $this->admin, 'add_product_meta_boxes' );
        $this->add_action( 'woocommerce_process_product_meta', $this->admin, 'save_product_meta' );

        // Product data tabs
        $this->add_filter( 'woocommerce_product_data_tabs', $this->admin, 'add_product_data_tab' );
        $this->add_action( 'woocommerce_product_data_panels', $this->admin, 'add_product_data_panel' );

        // Order admin display
        $this->add_action( 'woocommerce_admin_order_item_headers', $this->admin, 'admin_order_item_headers' );
        $this->add_action( 'woocommerce_admin_order_item_values', $this->admin, 'admin_order_item_values', 10, 3 );

        // Media upload handling
        $this->add_filter( 'upload_mimes', $this->admin, 'add_custom_mime_types' );
    }

    /**
     * Register frontend-related hooks
     */
    private function define_frontend_hooks() {
        // Frontend scripts and styles
        $this->add_action( 'wp_enqueue_scripts', $this->frontend, 'enqueue_styles' );
        $this->add_action( 'wp_enqueue_scripts', $this->frontend, 'enqueue_scripts' );

        // Customizer button on product page
        $this->add_action( 'woocommerce_before_add_to_cart_button', $this->frontend, 'render_customizer_button' );

        // Customizer modal in footer
        $this->add_action( 'wp_footer', $this->frontend, 'render_customizer_modal' );

        // Google Fonts
        $this->add_action( 'wp_head', $this->frontend, 'load_google_fonts' );
    }

    /**
     * Register AJAX hooks
     */
    private function define_ajax_hooks() {
        // Save design
        $this->add_action( 'wp_ajax_nvc_save_design', $this->ajax, 'save_design' );
        $this->add_action( 'wp_ajax_nopriv_nvc_save_design', $this->ajax, 'save_design' );

        // Load design
        $this->add_action( 'wp_ajax_nvc_load_design', $this->ajax, 'load_design' );
        $this->add_action( 'wp_ajax_nopriv_nvc_load_design', $this->ajax, 'load_design' );

        // Calculate price
        $this->add_action( 'wp_ajax_nvc_calculate_price', $this->ajax, 'calculate_price' );
        $this->add_action( 'wp_ajax_nopriv_nvc_calculate_price', $this->ajax, 'calculate_price' );

        // Generate preview image
        $this->add_action( 'wp_ajax_nvc_generate_preview', $this->ajax, 'generate_preview' );
        $this->add_action( 'wp_ajax_nopriv_nvc_generate_preview', $this->ajax, 'generate_preview' );

        // Add to cart with customization
        $this->add_action( 'wp_ajax_nvc_add_to_cart', $this->ajax, 'add_to_cart' );
        $this->add_action( 'wp_ajax_nopriv_nvc_add_to_cart', $this->ajax, 'add_to_cart' );

        // Get product config
        $this->add_action( 'wp_ajax_nvc_get_product_config', $this->ajax, 'get_product_config' );
        $this->add_action( 'wp_ajax_nopriv_nvc_get_product_config', $this->ajax, 'get_product_config' );

        // Upload image
        $this->add_action( 'wp_ajax_nvc_upload_image', $this->ajax, 'upload_image' );
        $this->add_action( 'wp_ajax_nopriv_nvc_upload_image', $this->ajax, 'upload_image' );

        // Admin AJAX
        $this->add_action( 'wp_ajax_nvc_admin_upload_mockup', $this->ajax, 'admin_upload_mockup' );
        $this->add_action( 'wp_ajax_nvc_admin_upload_font', $this->ajax, 'admin_upload_font' );
        $this->add_action( 'wp_ajax_nvc_admin_remove_font', $this->ajax, 'admin_remove_font' );
    }

    /**
     * Register cart/order hooks
     */
    private function define_cart_hooks() {
        // Add customization data to cart item
        $this->add_filter( 'woocommerce_add_cart_item_data', $this->cart, 'add_cart_item_data', 10, 3 );

        // Display customization in cart
        $this->add_filter( 'woocommerce_get_item_data', $this->cart, 'display_cart_item_data', 10, 2 );

        // Custom cart item thumbnail
        $this->add_filter( 'woocommerce_cart_item_thumbnail', $this->cart, 'cart_item_thumbnail', 10, 3 );

        // Calculate cart item price
        $this->add_action( 'woocommerce_before_calculate_totals', $this->cart, 'calculate_cart_item_price', 20, 1 );

        // Save customization to order item meta
        $this->add_action( 'woocommerce_checkout_create_order_line_item', $this->cart, 'save_order_item_meta', 10, 4 );

        // Display customization in order details
        $this->add_filter( 'woocommerce_order_item_display_meta_key', $this->cart, 'order_item_display_meta_key', 10, 3 );
        $this->add_filter( 'woocommerce_order_item_display_meta_value', $this->cart, 'order_item_display_meta_value', 10, 3 );

        // Email order item meta
        $this->add_filter( 'woocommerce_email_order_item_quantity', $this->cart, 'email_order_item_meta', 10, 2 );

        // Make cart item unique
        $this->add_filter( 'woocommerce_cart_item_data_to_validate', $this->cart, 'make_cart_item_unique', 10, 2 );
    }

    /**
     * Add an action hook
     *
     * @param string $hook          The WordPress hook name
     * @param object $component     Class instance
     * @param string $callback      Method name
     * @param int    $priority      Priority
     * @param int    $accepted_args Number of accepted arguments
     */
    public function add_action( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
        $this->actions = $this->add( $this->actions, $hook, $component, $callback, $priority, $accepted_args );
    }

    /**
     * Add a filter hook
     *
     * @param string $hook          The WordPress hook name
     * @param object $component     Class instance
     * @param string $callback      Method name
     * @param int    $priority      Priority
     * @param int    $accepted_args Number of accepted arguments
     */
    public function add_filter( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
        $this->filters = $this->add( $this->filters, $hook, $component, $callback, $priority, $accepted_args );
    }

    /**
     * Utility to add hooks to array
     *
     * @param array  $hooks         The current hooks array
     * @param string $hook          The WordPress hook name
     * @param object $component     Class instance
     * @param string $callback      Method name
     * @param int    $priority      Priority
     * @param int    $accepted_args Number of accepted arguments
     * @return array Modified hooks array
     */
    private function add( $hooks, $hook, $component, $callback, $priority, $accepted_args ) {
        $hooks[] = array(
            'hook'          => $hook,
            'component'     => $component,
            'callback'      => $callback,
            'priority'      => $priority,
            'accepted_args' => $accepted_args,
        );

        return $hooks;
    }

    /**
     * Register all hooks with WordPress
     */
    public function run() {
        // Register filters
        foreach ( $this->filters as $hook ) {
            add_filter(
                $hook['hook'],
                array( $hook['component'], $hook['callback'] ),
                $hook['priority'],
                $hook['accepted_args']
            );
        }

        // Register actions
        foreach ( $this->actions as $hook ) {
            add_action(
                $hook['hook'],
                array( $hook['component'], $hook['callback'] ),
                $hook['priority'],
                $hook['accepted_args']
            );
        }
    }

    /**
     * Get admin instance
     *
     * @return NVC_Admin
     */
    public function get_admin() {
        return $this->admin;
    }

    /**
     * Get frontend instance
     *
     * @return NVC_Frontend
     */
    public function get_frontend() {
        return $this->frontend;
    }

    /**
     * Get AJAX instance
     *
     * @return NVC_Ajax
     */
    public function get_ajax() {
        return $this->ajax;
    }

    /**
     * Get cart instance
     *
     * @return NVC_Cart
     */
    public function get_cart() {
        return $this->cart;
    }
}
