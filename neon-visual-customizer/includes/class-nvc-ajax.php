<?php
/**
 * AJAX Handlers
 *
 * Handles all AJAX requests for the customizer.
 *
 * @package Neon_Visual_Customizer
 * @since   1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class NVC_Ajax
 *
 * Manages all AJAX functionality for the plugin.
 */
class NVC_Ajax {

    /**
     * Constructor
     */
    public function __construct() {
        // Constructor logic if needed
    }

    /**
     * Verify AJAX nonce
     *
     * @param string $nonce_name Name of the nonce
     * @return bool
     */
    private function verify_nonce( $nonce_name = 'nvc_frontend_nonce' ) {
        if ( ! isset( $_POST['nonce'] ) ) {
            return false;
        }
        return wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), $nonce_name );
    }

    /**
     * Send JSON success response
     *
     * @param mixed $data Data to send
     */
    private function send_success( $data ) {
        wp_send_json_success( $data );
    }

    /**
     * Send JSON error response
     *
     * @param string $message Error message
     * @param int    $code    Error code
     */
    private function send_error( $message, $code = 400 ) {
        wp_send_json_error( array( 'message' => $message ), $code );
    }

    /**
     * Save design to session
     */
    public function save_design() {
        if ( ! $this->verify_nonce() ) {
            $this->send_error( __( 'Security check failed.', 'neon-visual-customizer' ), 403 );
        }

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $design     = isset( $_POST['design'] ) ? $this->sanitize_design( wp_unslash( $_POST['design'] ) ) : array();

        if ( ! $product_id ) {
            $this->send_error( __( 'Invalid product ID.', 'neon-visual-customizer' ) );
        }

        // Store in session
        if ( ! session_id() ) {
            session_start();
        }

        if ( ! isset( $_SESSION['nvc_designs'] ) ) {
            $_SESSION['nvc_designs'] = array();
        }

        $_SESSION['nvc_designs'][ $product_id ] = $design;

        $this->send_success( array(
            'message'    => __( 'Design saved.', 'neon-visual-customizer' ),
            'product_id' => $product_id,
        ));
    }

    /**
     * Load saved design from session
     */
    public function load_design() {
        if ( ! $this->verify_nonce() ) {
            $this->send_error( __( 'Security check failed.', 'neon-visual-customizer' ), 403 );
        }

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;

        if ( ! $product_id ) {
            $this->send_error( __( 'Invalid product ID.', 'neon-visual-customizer' ) );
        }

        // Get from session
        if ( ! session_id() ) {
            session_start();
        }

        $design = array();
        if ( isset( $_SESSION['nvc_designs'][ $product_id ] ) ) {
            $design = $_SESSION['nvc_designs'][ $product_id ];
        }

        $this->send_success( array(
            'design'     => $design,
            'product_id' => $product_id,
        ));
    }

    /**
     * Calculate price based on customization
     */
    public function calculate_price() {
        if ( ! $this->verify_nonce() ) {
            $this->send_error( __( 'Security check failed.', 'neon-visual-customizer' ), 403 );
        }

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $design     = isset( $_POST['design'] ) ? $this->sanitize_design( wp_unslash( $_POST['design'] ) ) : array();

        if ( ! $product_id ) {
            $this->send_error( __( 'Invalid product ID.', 'neon-visual-customizer' ) );
        }

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            $this->send_error( __( 'Product not found.', 'neon-visual-customizer' ) );
        }

        // Get base price
        $base_price = floatval( $product->get_price() );

        // Get pricing rules
        $pricing_rules = get_post_meta( $product_id, '_nvc_pricing_rules', true );
        if ( ! is_array( $pricing_rules ) ) {
            $pricing_rules = array();
        }

        // Calculate additional costs
        $additional_cost = 0;

        // Per character pricing
        if ( ! empty( $pricing_rules['per_character'] ) && ! empty( $design['text'] ) ) {
            $char_count = mb_strlen( $design['text'] );
            $additional_cost += $char_count * floatval( $pricing_rules['per_character'] );
        }

        // Image upload fee
        if ( ! empty( $pricing_rules['image_upload'] ) && ! empty( $design['uploaded_image'] ) ) {
            $additional_cost += floatval( $pricing_rules['image_upload'] );
        }

        // Size multiplier
        if ( ! empty( $design['size'] ) ) {
            $product_type = get_post_meta( $product_id, '_nvc_product_type', true );
            if ( empty( $product_type ) ) {
                $product_type = 'neon_sign';
            }
            $sizes = NVC_Product_Types::get_size_options( $product_type );

            if ( isset( $sizes[ $design['size'] ]['multiplier'] ) ) {
                $multiplier = floatval( $sizes[ $design['size'] ]['multiplier'] );
                $base_price = $base_price * $multiplier;
            }
        }

        $total_price = $base_price + $additional_cost;

        $this->send_success( array(
            'base_price'      => $base_price,
            'additional_cost' => $additional_cost,
            'total_price'     => $total_price,
            'formatted_price' => wc_price( $total_price ),
            'currency_symbol' => get_woocommerce_currency_symbol(),
        ));
    }

    /**
     * Generate preview image server-side
     */
    public function generate_preview() {
        if ( ! $this->verify_nonce() ) {
            $this->send_error( __( 'Security check failed.', 'neon-visual-customizer' ), 403 );
        }

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $image_data = isset( $_POST['image_data'] ) ? sanitize_text_field( wp_unslash( $_POST['image_data'] ) ) : '';

        if ( ! $product_id || ! $image_data ) {
            $this->send_error( __( 'Invalid data.', 'neon-visual-customizer' ) );
        }

        // Validate base64 image data
        if ( strpos( $image_data, 'data:image/' ) !== 0 ) {
            $this->send_error( __( 'Invalid image format.', 'neon-visual-customizer' ) );
        }

        // Extract base64 data
        $parts = explode( ',', $image_data );
        if ( count( $parts ) !== 2 ) {
            $this->send_error( __( 'Invalid image data.', 'neon-visual-customizer' ) );
        }

        $image_binary = base64_decode( $parts[1] );
        if ( ! $image_binary ) {
            $this->send_error( __( 'Failed to decode image.', 'neon-visual-customizer' ) );
        }

        // Get upload directory
        $upload_dir = wp_upload_dir();
        $nvc_dir = $upload_dir['basedir'] . '/neon-visual-customizer/previews';

        if ( ! file_exists( $nvc_dir ) ) {
            wp_mkdir_p( $nvc_dir );
        }

        // Generate unique filename
        $filename = 'preview-' . $product_id . '-' . uniqid() . '.png';
        $filepath = $nvc_dir . '/' . $filename;

        // Save image
        $result = file_put_contents( $filepath, $image_binary );
        if ( ! $result ) {
            $this->send_error( __( 'Failed to save preview image.', 'neon-visual-customizer' ) );
        }

        // Generate URL
        $preview_url = $upload_dir['baseurl'] . '/neon-visual-customizer/previews/' . $filename;

        $this->send_success( array(
            'preview_url' => $preview_url,
            'filename'    => $filename,
        ));
    }

    /**
     * Add customized product to cart
     */
    public function add_to_cart() {
        if ( ! $this->verify_nonce() ) {
            $this->send_error( __( 'Security check failed.', 'neon-visual-customizer' ), 403 );
        }

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $design     = isset( $_POST['design'] ) ? $this->sanitize_design( wp_unslash( $_POST['design'] ) ) : array();
        $quantity   = isset( $_POST['quantity'] ) ? absint( $_POST['quantity'] ) : 1;

        if ( ! $product_id ) {
            $this->send_error( __( 'Invalid product ID.', 'neon-visual-customizer' ) );
        }

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            $this->send_error( __( 'Product not found.', 'neon-visual-customizer' ) );
        }

        // Store customization data
        $cart_item_data = array(
            'nvc_customization' => $design,
        );

        // Generate preview if image data provided
        if ( ! empty( $_POST['preview_image'] ) ) {
            $cart_item_data['nvc_preview_image'] = esc_url_raw( wp_unslash( $_POST['preview_image'] ) );
        }

        // Calculate custom price
        $custom_price = $this->calculate_custom_price( $product_id, $design );
        if ( $custom_price > 0 ) {
            $cart_item_data['nvc_custom_price'] = $custom_price;
        }

        // Add to cart
        $cart_item_key = WC()->cart->add_to_cart( $product_id, $quantity, 0, array(), $cart_item_data );

        if ( ! $cart_item_key ) {
            $this->send_error( __( 'Could not add product to cart.', 'neon-visual-customizer' ) );
        }

        // Get cart totals
        WC()->cart->calculate_totals();

        $this->send_success( array(
            'message'        => __( 'Product added to cart!', 'neon-visual-customizer' ),
            'cart_item_key'  => $cart_item_key,
            'cart_url'       => wc_get_cart_url(),
            'checkout_url'   => wc_get_checkout_url(),
            'cart_count'     => WC()->cart->get_cart_contents_count(),
            'cart_total'     => WC()->cart->get_cart_total(),
        ));
    }

    /**
     * Get product configuration
     */
    public function get_product_config() {
        if ( ! $this->verify_nonce() ) {
            $this->send_error( __( 'Security check failed.', 'neon-visual-customizer' ), 403 );
        }

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;

        if ( ! $product_id ) {
            $this->send_error( __( 'Invalid product ID.', 'neon-visual-customizer' ) );
        }

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            $this->send_error( __( 'Product not found.', 'neon-visual-customizer' ) );
        }

        $product_type = get_post_meta( $product_id, '_nvc_product_type', true );
        if ( empty( $product_type ) ) {
            $product_type = 'neon_sign';
        }

        // Get fonts
        $fonts = get_post_meta( $product_id, '_nvc_fonts', true );
        if ( empty( $fonts ) ) {
            $fonts = get_option( 'nvc_default_fonts', array() );
        }

        // Get colors
        $colors = get_post_meta( $product_id, '_nvc_colors', true );
        if ( empty( $colors ) ) {
            $colors = get_option( 'nvc_default_colors', array() );
        }

        // Get sizes
        $sizes = NVC_Product_Types::get_size_options( $product_type );

        // Get mockup
        $mockup_id = get_post_meta( $product_id, '_nvc_mockup_2d', true );
        $mockup_url = '';
        if ( $mockup_id ) {
            $mockup_url = wp_get_attachment_url( $mockup_id );
        }

        // Get pricing rules
        $pricing_rules = get_post_meta( $product_id, '_nvc_pricing_rules', true );
        if ( ! is_array( $pricing_rules ) ) {
            $pricing_rules = array();
        }

        // Get features for this product type
        $type_config = NVC_Product_Types::get_product_type( $product_type );
        $features = isset( $type_config['features'] ) ? $type_config['features'] : array();

        $this->send_success( array(
            'product_id'    => $product_id,
            'product_name'  => $product->get_name(),
            'type'          => $product_type,
            'fonts'         => $fonts,
            'colors'        => $colors,
            'sizes'         => $sizes,
            'mockup_url'    => $mockup_url,
            'base_price'    => floatval( $product->get_price() ),
            'pricing_rules' => $pricing_rules,
            'features'      => $features,
        ));
    }

    /**
     * Handle customer image upload
     */
    public function upload_image() {
        if ( ! $this->verify_nonce() ) {
            $this->send_error( __( 'Security check failed.', 'neon-visual-customizer' ), 403 );
        }

        if ( ! isset( $_FILES['image'] ) ) {
            $this->send_error( __( 'No image uploaded.', 'neon-visual-customizer' ) );
        }

        // Check file size
        $max_size = get_option( 'nvc_max_upload_size', 5 ) * 1024 * 1024; // Convert to bytes
        if ( $_FILES['image']['size'] > $max_size ) {
            $this->send_error(
                sprintf(
                    /* translators: %d: maximum file size in MB */
                    __( 'File too large. Maximum size is %d MB.', 'neon-visual-customizer' ),
                    get_option( 'nvc_max_upload_size', 5 )
                )
            );
        }

        // Check file type
        $allowed_formats = get_option( 'nvc_allowed_formats', array( 'jpg', 'jpeg', 'png', 'svg' ) );
        $file_ext = strtolower( pathinfo( $_FILES['image']['name'], PATHINFO_EXTENSION ) );

        if ( ! in_array( $file_ext, $allowed_formats, true ) ) {
            $this->send_error(
                sprintf(
                    /* translators: %s: comma-separated list of allowed formats */
                    __( 'Invalid file type. Allowed formats: %s', 'neon-visual-customizer' ),
                    implode( ', ', array_map( 'strtoupper', $allowed_formats ) )
                )
            );
        }

        // Handle upload
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        // Set upload directory
        add_filter( 'upload_dir', array( $this, 'set_upload_dir' ) );

        $uploaded = wp_handle_upload( $_FILES['image'], array(
            'test_form' => false,
            'mimes'     => array(
                'jpg|jpeg' => 'image/jpeg',
                'png'      => 'image/png',
                'gif'      => 'image/gif',
                'svg'      => 'image/svg+xml',
                'webp'     => 'image/webp',
            ),
        ));

        remove_filter( 'upload_dir', array( $this, 'set_upload_dir' ) );

        if ( isset( $uploaded['error'] ) ) {
            $this->send_error( $uploaded['error'] );
        }

        $this->send_success( array(
            'url'      => $uploaded['url'],
            'filename' => basename( $uploaded['file'] ),
        ));
    }

    /**
     * Set custom upload directory for customer uploads
     *
     * @param array $upload Upload directory info
     * @return array Modified upload directory info
     */
    public function set_upload_dir( $upload ) {
        $subdir = '/neon-visual-customizer/customer-uploads/' . date( 'Y/m' );

        $upload['subdir'] = $subdir;
        $upload['path']   = $upload['basedir'] . $subdir;
        $upload['url']    = $upload['baseurl'] . $subdir;

        if ( ! file_exists( $upload['path'] ) ) {
            wp_mkdir_p( $upload['path'] );
        }

        return $upload;
    }

    /**
     * Admin: Upload mockup image
     */
    public function admin_upload_mockup() {
        if ( ! $this->verify_nonce( 'nvc_admin_nonce' ) ) {
            $this->send_error( __( 'Security check failed.', 'neon-visual-customizer' ), 403 );
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            $this->send_error( __( 'Permission denied.', 'neon-visual-customizer' ), 403 );
        }

        $attachment_id = isset( $_POST['attachment_id'] ) ? absint( $_POST['attachment_id'] ) : 0;
        $product_type  = isset( $_POST['product_type'] ) ? sanitize_text_field( wp_unslash( $_POST['product_type'] ) ) : '';
        $mockup_name   = isset( $_POST['mockup_name'] ) ? sanitize_text_field( wp_unslash( $_POST['mockup_name'] ) ) : '';

        if ( ! $attachment_id || ! $product_type ) {
            $this->send_error( __( 'Invalid data.', 'neon-visual-customizer' ) );
        }

        $mockups = get_option( 'nvc_mockups', array() );
        if ( ! isset( $mockups[ $product_type ] ) ) {
            $mockups[ $product_type ] = array();
        }

        $mockups[ $product_type ][] = array(
            'id'   => $attachment_id,
            'url'  => wp_get_attachment_url( $attachment_id ),
            'name' => $mockup_name ? $mockup_name : 'Mockup ' . count( $mockups[ $product_type ] ) + 1,
        );

        update_option( 'nvc_mockups', $mockups );

        $this->send_success( array(
            'message' => __( 'Mockup uploaded successfully.', 'neon-visual-customizer' ),
        ));
    }

    /**
     * Admin: Upload custom font
     */
    public function admin_upload_font() {
        if ( ! $this->verify_nonce( 'nvc_admin_nonce' ) ) {
            $this->send_error( __( 'Security check failed.', 'neon-visual-customizer' ), 403 );
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            $this->send_error( __( 'Permission denied.', 'neon-visual-customizer' ), 403 );
        }

        // Get font URL and name from media library selection
        $font_url  = isset( $_POST['font_url'] ) ? esc_url_raw( wp_unslash( $_POST['font_url'] ) ) : '';
        $font_name = isset( $_POST['font_name'] ) ? sanitize_text_field( wp_unslash( $_POST['font_name'] ) ) : '';

        if ( empty( $font_url ) ) {
            $this->send_error( __( 'No font file selected.', 'neon-visual-customizer' ) );
        }

        if ( empty( $font_name ) ) {
            $font_name = pathinfo( $font_url, PATHINFO_FILENAME );
        }

        // Check file type
        $allowed_types = array( 'ttf', 'otf', 'woff', 'woff2' );
        $file_ext = strtolower( pathinfo( $font_url, PATHINFO_EXTENSION ) );

        if ( ! in_array( $file_ext, $allowed_types, true ) ) {
            $this->send_error(
                sprintf(
                    /* translators: %s: comma-separated list of allowed formats */
                    __( 'Invalid font format. Allowed: %s', 'neon-visual-customizer' ),
                    implode( ', ', array_map( 'strtoupper', $allowed_types ) )
                )
            );
        }

        // Save to options
        $custom_fonts = get_option( 'nvc_custom_fonts', array() );

        // Check if font already exists
        foreach ( $custom_fonts as $font ) {
            if ( $font['name'] === $font_name ) {
                $this->send_error( __( 'A font with this name already exists.', 'neon-visual-customizer' ) );
            }
        }

        $custom_fonts[] = array(
            'name' => $font_name,
            'file' => $font_url,
        );
        update_option( 'nvc_custom_fonts', $custom_fonts );

        $this->send_success( array(
            'message'   => __( 'Font uploaded successfully.', 'neon-visual-customizer' ),
            'font_name' => $font_name,
            'font_url'  => $font_url,
        ));
    }

    /**
     * Admin: Remove custom font
     */
    public function admin_remove_font() {
        if ( ! $this->verify_nonce( 'nvc_admin_nonce' ) ) {
            $this->send_error( __( 'Security check failed.', 'neon-visual-customizer' ), 403 );
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            $this->send_error( __( 'Permission denied.', 'neon-visual-customizer' ), 403 );
        }

        $font_name = isset( $_POST['font_name'] ) ? sanitize_text_field( wp_unslash( $_POST['font_name'] ) ) : '';

        if ( empty( $font_name ) ) {
            $this->send_error( __( 'No font specified.', 'neon-visual-customizer' ) );
        }

        $custom_fonts = get_option( 'nvc_custom_fonts', array() );
        $updated_fonts = array();

        foreach ( $custom_fonts as $font ) {
            if ( $font['name'] !== $font_name ) {
                $updated_fonts[] = $font;
            }
        }

        update_option( 'nvc_custom_fonts', $updated_fonts );

        $this->send_success( array(
            'message' => __( 'Font removed successfully.', 'neon-visual-customizer' ),
        ));
    }

    /**
     * Sanitize design data
     *
     * @param mixed $design Design data
     * @return array Sanitized design data
     */
    private function sanitize_design( $design ) {
        if ( ! is_array( $design ) ) {
            if ( is_string( $design ) ) {
                $design = json_decode( $design, true );
            }
            if ( ! is_array( $design ) ) {
                return array();
            }
        }

        $sanitized = array();

        if ( isset( $design['text'] ) ) {
            $sanitized['text'] = sanitize_textarea_field( $design['text'] );
        }

        if ( isset( $design['font'] ) ) {
            $sanitized['font'] = sanitize_text_field( $design['font'] );
        }

        if ( isset( $design['font_size'] ) ) {
            $sanitized['font_size'] = absint( $design['font_size'] );
        }

        if ( isset( $design['color'] ) ) {
            $sanitized['color'] = sanitize_hex_color( $design['color'] );
        }

        if ( isset( $design['glow_color'] ) ) {
            $sanitized['glow_color'] = sanitize_hex_color( $design['glow_color'] );
        }

        if ( isset( $design['glow_strength'] ) ) {
            $sanitized['glow_strength'] = absint( $design['glow_strength'] );
        }

        if ( isset( $design['size'] ) ) {
            $sanitized['size'] = sanitize_text_field( $design['size'] );
        }

        if ( isset( $design['uploaded_image'] ) ) {
            $sanitized['uploaded_image'] = esc_url_raw( $design['uploaded_image'] );
        }

        if ( isset( $design['animation'] ) ) {
            $sanitized['animation'] = sanitize_text_field( $design['animation'] );
        }

        if ( isset( $design['position'] ) && is_array( $design['position'] ) ) {
            $sanitized['position'] = array(
                'x' => isset( $design['position']['x'] ) ? floatval( $design['position']['x'] ) : 0,
                'y' => isset( $design['position']['y'] ) ? floatval( $design['position']['y'] ) : 0,
            );
        }

        // Image rotation (0-360)
        if ( isset( $design['imageRotation'] ) ) {
            $sanitized['imageRotation'] = intval( $design['imageRotation'] ) % 360;
            if ( $sanitized['imageRotation'] < 0 ) {
                $sanitized['imageRotation'] += 360;
            }
        }

        // Image flip states
        if ( isset( $design['imageFlipX'] ) ) {
            $sanitized['imageFlipX'] = (bool) $design['imageFlipX'];
        }

        if ( isset( $design['imageFlipY'] ) ) {
            $sanitized['imageFlipY'] = (bool) $design['imageFlipY'];
        }

        // Image crop data
        if ( isset( $design['imageCrop'] ) && is_array( $design['imageCrop'] ) ) {
            $sanitized['imageCrop'] = array(
                'x'      => isset( $design['imageCrop']['x'] ) ? floatval( $design['imageCrop']['x'] ) : 0,
                'y'      => isset( $design['imageCrop']['y'] ) ? floatval( $design['imageCrop']['y'] ) : 0,
                'width'  => isset( $design['imageCrop']['width'] ) ? floatval( $design['imageCrop']['width'] ) : 0,
                'height' => isset( $design['imageCrop']['height'] ) ? floatval( $design['imageCrop']['height'] ) : 0,
            );
        }

        // Text alignment
        if ( isset( $design['textAlign'] ) ) {
            $allowed_aligns = array( 'left', 'center', 'right' );
            $sanitized['textAlign'] = in_array( $design['textAlign'], $allowed_aligns, true )
                ? $design['textAlign']
                : 'center';
        }

        // Letter spacing (-100 to 100)
        if ( isset( $design['letterSpacing'] ) ) {
            $sanitized['letterSpacing'] = max( -100, min( 100, intval( $design['letterSpacing'] ) ) );
        }

        // Text curve (-100 to 100)
        if ( isset( $design['textCurve'] ) ) {
            $sanitized['textCurve'] = max( -100, min( 100, intval( $design['textCurve'] ) ) );
        }

        // Text layers
        if ( isset( $design['textLayers'] ) && is_array( $design['textLayers'] ) ) {
            $sanitized['textLayers'] = array();
            foreach ( $design['textLayers'] as $layer ) {
                if ( is_array( $layer ) ) {
                    $sanitized['textLayers'][] = array(
                        'text'          => isset( $layer['text'] ) ? sanitize_textarea_field( $layer['text'] ) : '',
                        'font'          => isset( $layer['font'] ) ? sanitize_text_field( $layer['font'] ) : '',
                        'fontSize'      => isset( $layer['fontSize'] ) ? absint( $layer['fontSize'] ) : 48,
                        'color'         => isset( $layer['color'] ) ? sanitize_hex_color( $layer['color'] ) : '#ffffff',
                        'textAlign'     => isset( $layer['textAlign'] ) ? sanitize_text_field( $layer['textAlign'] ) : 'center',
                        'letterSpacing' => isset( $layer['letterSpacing'] ) ? intval( $layer['letterSpacing'] ) : 0,
                        'position'      => isset( $layer['position'] ) && is_array( $layer['position'] ) ? array(
                            'x' => floatval( $layer['position']['x'] ),
                            'y' => floatval( $layer['position']['y'] ),
                        ) : null,
                    );
                }
            }
        }

        // Active zone
        if ( isset( $design['activeZone'] ) ) {
            $allowed_zones = array( 'front', 'back', 'left', 'right', 'sleeves' );
            $sanitized['activeZone'] = in_array( $design['activeZone'], $allowed_zones, true )
                ? $design['activeZone']
                : 'front';
        }

        // Zone designs (stored as JSON strings for each zone)
        if ( isset( $design['zones'] ) && is_array( $design['zones'] ) ) {
            $sanitized['zones'] = array();
            $allowed_zones = array( 'front', 'back', 'left', 'right', 'sleeves' );
            foreach ( $allowed_zones as $zone ) {
                if ( isset( $design['zones'][ $zone ] ) ) {
                    // Store zone data as serialized - will be unserialized when needed
                    $sanitized['zones'][ $zone ] = $design['zones'][ $zone ];
                }
            }
        }

        // Image manual position
        if ( isset( $design['imageManualPosition'] ) && is_array( $design['imageManualPosition'] ) ) {
            $sanitized['imageManualPosition'] = array(
                'x'      => isset( $design['imageManualPosition']['x'] ) ? floatval( $design['imageManualPosition']['x'] ) : 0,
                'y'      => isset( $design['imageManualPosition']['y'] ) ? floatval( $design['imageManualPosition']['y'] ) : 0,
                'scaleX' => isset( $design['imageManualPosition']['scaleX'] ) ? floatval( $design['imageManualPosition']['scaleX'] ) : 1,
                'scaleY' => isset( $design['imageManualPosition']['scaleY'] ) ? floatval( $design['imageManualPosition']['scaleY'] ) : 1,
                'angle'  => isset( $design['imageManualPosition']['angle'] ) ? floatval( $design['imageManualPosition']['angle'] ) : 0,
            );
        }

        // Text manual position
        if ( isset( $design['textManualPosition'] ) && is_array( $design['textManualPosition'] ) ) {
            $sanitized['textManualPosition'] = array(
                'x'      => isset( $design['textManualPosition']['x'] ) ? floatval( $design['textManualPosition']['x'] ) : 0,
                'y'      => isset( $design['textManualPosition']['y'] ) ? floatval( $design['textManualPosition']['y'] ) : 0,
                'scaleX' => isset( $design['textManualPosition']['scaleX'] ) ? floatval( $design['textManualPosition']['scaleX'] ) : 1,
                'scaleY' => isset( $design['textManualPosition']['scaleY'] ) ? floatval( $design['textManualPosition']['scaleY'] ) : 1,
                'angle'  => isset( $design['textManualPosition']['angle'] ) ? floatval( $design['textManualPosition']['angle'] ) : 0,
            );
        }

        // Image scale (20-100)
        if ( isset( $design['imageScale'] ) ) {
            $sanitized['imageScale'] = max( 20, min( 100, intval( $design['imageScale'] ) ) );
        }

        // Image position preset
        if ( isset( $design['imagePosition'] ) ) {
            $allowed_positions = array( 'top', 'center', 'bottom' );
            $sanitized['imagePosition'] = in_array( $design['imagePosition'], $allowed_positions, true )
                ? $design['imagePosition']
                : 'center';
        }

        // Tube color (for neon products)
        if ( isset( $design['tubeColor'] ) ) {
            if ( $design['tubeColor'] === 'transparent' ) {
                $sanitized['tubeColor'] = 'transparent';
            } else {
                $sanitized['tubeColor'] = sanitize_hex_color( $design['tubeColor'] );
            }
        }

        return $sanitized;
    }

    /**
     * Calculate custom price based on design
     *
     * @param int   $product_id Product ID
     * @param array $design     Design data
     * @return float
     */
    private function calculate_custom_price( $product_id, $design ) {
        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            return 0;
        }

        $base_price = floatval( $product->get_price() );
        $pricing_rules = get_post_meta( $product_id, '_nvc_pricing_rules', true );

        if ( ! is_array( $pricing_rules ) ) {
            return $base_price;
        }

        $additional_cost = 0;

        // Per character pricing
        if ( ! empty( $pricing_rules['per_character'] ) && ! empty( $design['text'] ) ) {
            $char_count = mb_strlen( $design['text'] );
            $additional_cost += $char_count * floatval( $pricing_rules['per_character'] );
        }

        // Image upload fee
        if ( ! empty( $pricing_rules['image_upload'] ) && ! empty( $design['uploaded_image'] ) ) {
            $additional_cost += floatval( $pricing_rules['image_upload'] );
        }

        // Size multiplier
        if ( ! empty( $design['size'] ) ) {
            $product_type = get_post_meta( $product_id, '_nvc_product_type', true );
            if ( empty( $product_type ) ) {
                $product_type = 'neon_sign';
            }
            $sizes = NVC_Product_Types::get_size_options( $product_type );

            if ( isset( $sizes[ $design['size'] ]['multiplier'] ) ) {
                $multiplier = floatval( $sizes[ $design['size'] ]['multiplier'] );
                $base_price = $base_price * $multiplier;
            }
        }

        return $base_price + $additional_cost;
    }
}
