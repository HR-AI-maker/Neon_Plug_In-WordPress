<?php
/**
 * Plugin Name: Neon Visual Product Customizer
 * Plugin URI: https://alnafeesgifts.com/
 * Description: WooCommerce plugin enabling customers to customize and preview products (neon signs, mugs, t-shirts, LED frames) with real-time visualization before ordering.
 * Version: 2.0.0
 * Author: Al Nafees Gifts
 * Author URI: https://alnafeesgifts.com/
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: neon-visual-customizer
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.9
 * WC requires at least: 4.0
 * WC tested up to: 4.1.5
 * Requires PHP: 7.4
 *
 * @package Neon_Visual_Customizer
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Plugin version
 */
define( 'NVC_VERSION', '2.0.0' );

/**
 * Plugin directory path
 */
define( 'NVC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL
 */
define( 'NVC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Plugin basename
 */
define( 'NVC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Minimum PHP version required
 */
define( 'NVC_MIN_PHP_VERSION', '7.4' );

/**
 * Minimum WordPress version required
 */
define( 'NVC_MIN_WP_VERSION', '5.0' );

/**
 * Minimum WooCommerce version required
 */
define( 'NVC_MIN_WC_VERSION', '4.0' );

/**
 * Check if WooCommerce is active
 *
 * @return bool
 */
function nvc_is_woocommerce_active() {
    return class_exists( 'WooCommerce' );
}

/**
 * Check PHP version
 *
 * @return bool
 */
function nvc_check_php_version() {
    return version_compare( PHP_VERSION, NVC_MIN_PHP_VERSION, '>=' );
}

/**
 * Check WordPress version
 *
 * @return bool
 */
function nvc_check_wp_version() {
    return version_compare( get_bloginfo( 'version' ), NVC_MIN_WP_VERSION, '>=' );
}

/**
 * Check WooCommerce version
 *
 * @return bool
 */
function nvc_check_wc_version() {
    if ( ! nvc_is_woocommerce_active() ) {
        return false;
    }
    return version_compare( WC_VERSION, NVC_MIN_WC_VERSION, '>=' );
}

/**
 * Display admin notice for missing requirements
 *
 * @param string $message The error message to display
 */
function nvc_admin_notice_error( $message ) {
    ?>
    <div class="notice notice-error">
        <p>
            <strong><?php esc_html_e( 'Neon Visual Product Customizer', 'neon-visual-customizer' ); ?>:</strong>
            <?php echo esc_html( $message ); ?>
        </p>
    </div>
    <?php
}

/**
 * Admin notice for PHP version requirement
 */
function nvc_php_version_notice() {
    nvc_admin_notice_error(
        sprintf(
            /* translators: %s: minimum PHP version required */
            __( 'This plugin requires PHP version %s or higher. Please upgrade your PHP version.', 'neon-visual-customizer' ),
            NVC_MIN_PHP_VERSION
        )
    );
}

/**
 * Admin notice for WordPress version requirement
 */
function nvc_wp_version_notice() {
    nvc_admin_notice_error(
        sprintf(
            /* translators: %s: minimum WordPress version required */
            __( 'This plugin requires WordPress version %s or higher. Please upgrade WordPress.', 'neon-visual-customizer' ),
            NVC_MIN_WP_VERSION
        )
    );
}

/**
 * Admin notice for WooCommerce requirement
 */
function nvc_woocommerce_notice() {
    nvc_admin_notice_error(
        __( 'This plugin requires WooCommerce to be installed and activated.', 'neon-visual-customizer' )
    );
}

/**
 * Admin notice for WooCommerce version requirement
 */
function nvc_wc_version_notice() {
    nvc_admin_notice_error(
        sprintf(
            /* translators: %s: minimum WooCommerce version required */
            __( 'This plugin requires WooCommerce version %s or higher. Please upgrade WooCommerce.', 'neon-visual-customizer' ),
            NVC_MIN_WC_VERSION
        )
    );
}

/**
 * Check all requirements and return array of failures
 *
 * @return array Array of requirement failures
 */
function nvc_check_requirements() {
    $failures = array();

    if ( ! nvc_check_php_version() ) {
        $failures['php'] = 'nvc_php_version_notice';
    }

    if ( ! nvc_check_wp_version() ) {
        $failures['wp'] = 'nvc_wp_version_notice';
    }

    if ( ! nvc_is_woocommerce_active() ) {
        $failures['wc_active'] = 'nvc_woocommerce_notice';
    } elseif ( ! nvc_check_wc_version() ) {
        $failures['wc_version'] = 'nvc_wc_version_notice';
    }

    return $failures;
}

/**
 * Plugin activation hook
 */
function nvc_activate() {
    $failures = nvc_check_requirements();

    if ( ! empty( $failures ) ) {
        // Deactivate the plugin
        deactivate_plugins( plugin_basename( __FILE__ ) );

        // Build error message
        $errors = array();
        if ( isset( $failures['php'] ) ) {
            $errors[] = sprintf( 'PHP %s+', NVC_MIN_PHP_VERSION );
        }
        if ( isset( $failures['wp'] ) ) {
            $errors[] = sprintf( 'WordPress %s+', NVC_MIN_WP_VERSION );
        }
        if ( isset( $failures['wc_active'] ) ) {
            $errors[] = 'WooCommerce';
        }
        if ( isset( $failures['wc_version'] ) ) {
            $errors[] = sprintf( 'WooCommerce %s+', NVC_MIN_WC_VERSION );
        }

        wp_die(
            sprintf(
                /* translators: %s: comma-separated list of requirements */
                esc_html__( 'Neon Visual Product Customizer requires: %s', 'neon-visual-customizer' ),
                implode( ', ', $errors )
            ),
            esc_html__( 'Plugin Activation Error', 'neon-visual-customizer' ),
            array( 'back_link' => true )
        );
    }

    // Create upload directories
    $upload_dir = wp_upload_dir();
    $nvc_upload_dir = $upload_dir['basedir'] . '/neon-visual-customizer';

    if ( ! file_exists( $nvc_upload_dir ) ) {
        wp_mkdir_p( $nvc_upload_dir );
        wp_mkdir_p( $nvc_upload_dir . '/previews' );
        wp_mkdir_p( $nvc_upload_dir . '/mockups' );
        wp_mkdir_p( $nvc_upload_dir . '/fonts' );
    }

    // Set default options
    $default_options = array(
        'nvc_version'            => NVC_VERSION,
        'nvc_default_fonts'      => array( 'Pacifico', 'Satisfy', 'Great Vibes', 'Dancing Script', 'Lobster' ),
        'nvc_default_colors'     => array( '#ff0080', '#00ff80', '#0080ff', '#ff8000', '#ff00ff', '#00ffff', '#ffffff', '#ffff00' ),
        'nvc_enable_all_products'=> true, // Enable customizer for all products by default
        'nvc_enable_3d_preview'  => true, // Enable 3D preview by default
        'nvc_max_upload_size'    => 5, // MB
        'nvc_allowed_formats'    => array( 'jpg', 'jpeg', 'png', 'svg' ),
    );

    foreach ( $default_options as $option => $value ) {
        if ( get_option( $option ) === false ) {
            add_option( $option, $value );
        }
    }

    // Flush rewrite rules
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'nvc_activate' );

/**
 * Plugin deactivation hook
 */
function nvc_deactivate() {
    // Clear any scheduled events
    wp_clear_scheduled_hook( 'nvc_cleanup_previews' );

    // Flush rewrite rules
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'nvc_deactivate' );

/**
 * Initialize the plugin
 */
function nvc_init() {
    // Check requirements
    $failures = nvc_check_requirements();

    if ( ! empty( $failures ) ) {
        // Add admin notices for each failure
        foreach ( $failures as $notice_function ) {
            add_action( 'admin_notices', $notice_function );
        }
        return;
    }

    // Load plugin text domain
    load_plugin_textdomain(
        'neon-visual-customizer',
        false,
        dirname( NVC_PLUGIN_BASENAME ) . '/languages'
    );

    // Include required files
    $loader_file = NVC_PLUGIN_DIR . 'includes/class-nvc-loader.php';
    if ( ! file_exists( $loader_file ) ) {
        add_action( 'admin_notices', function() {
            echo '<div class="notice notice-error"><p><strong>Neon Visual Product Customizer:</strong> Plugin files are missing. Please reinstall the plugin.</p></div>';
        });
        return;
    }
    require_once $loader_file;

    // Initialize the loader
    $loader = new NVC_Loader();
    $loader->run();
}
add_action( 'plugins_loaded', 'nvc_init', 20 );

/**
 * Add settings link to plugins page
 *
 * @param array $links Existing plugin links
 * @return array Modified plugin links
 */
function nvc_plugin_action_links( $links ) {
    $settings_link = sprintf(
        '<a href="%s">%s</a>',
        admin_url( 'admin.php?page=nvc-settings' ),
        __( 'Settings', 'neon-visual-customizer' )
    );

    array_unshift( $links, $settings_link );

    return $links;
}
add_filter( 'plugin_action_links_' . NVC_PLUGIN_BASENAME, 'nvc_plugin_action_links' );

/**
 * Add plugin meta links
 *
 * @param array  $links Existing meta links
 * @param string $file  Plugin file
 * @return array Modified meta links
 */
function nvc_plugin_row_meta( $links, $file ) {
    if ( NVC_PLUGIN_BASENAME === $file ) {
        $links[] = sprintf(
            '<a href="%s" target="_blank">%s</a>',
            'https://alnafeesgifts.com/docs/neon-visual-customizer/',
            __( 'Documentation', 'neon-visual-customizer' )
        );
    }

    return $links;
}
add_filter( 'plugin_row_meta', 'nvc_plugin_row_meta', 10, 2 );

/**
 * Declare HPOS compatibility
 */
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
});
