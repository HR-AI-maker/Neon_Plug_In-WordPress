<?php
/**
 * Frontend Module
 *
 * Handles frontend display, scripts, and product page integration.
 *
 * @package Neon_Visual_Customizer
 * @since   1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class NVC_Frontend
 *
 * Manages all frontend functionality for the plugin.
 */
class NVC_Frontend {

    /**
     * Constructor
     */
    public function __construct() {
        // Constructor logic if needed
    }

    /**
     * Enqueue frontend styles
     */
    public function enqueue_styles() {
        // Only load on single product pages
        if ( ! is_product() ) {
            return;
        }

        global $post;

        // Check if customizer is enabled for this product
        if ( ! $this->is_customizer_enabled( $post->ID ) ) {
            return;
        }

        // Main customizer styles
        wp_enqueue_style(
            'nvc-customizer',
            NVC_PLUGIN_URL . 'public/css/customizer.css',
            array(),
            NVC_VERSION
        );
    }

    /**
     * Enqueue frontend scripts
     */
    public function enqueue_scripts() {
        // Only load on single product pages
        if ( ! is_product() ) {
            return;
        }

        global $post;

        // Check if customizer is enabled for this product
        if ( ! $this->is_customizer_enabled( $post->ID ) ) {
            return;
        }

        // Fabric.js for 2D canvas
        wp_enqueue_script(
            'fabric-js',
            'https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js',
            array(),
            '5.3.1',
            true
        );

        // GSAP for animations
        wp_enqueue_script(
            'gsap',
            'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js',
            array(),
            '3.12.2',
            true
        );

        // WebFont Loader
        wp_enqueue_script(
            'webfont-loader',
            'https://ajax.googleapis.com/ajax/libs/webfont/1.6.26/webfont.js',
            array(),
            '1.6.26',
            true
        );

        // Three.js for 3D preview (optional, loaded conditionally)
        $enable_3d = get_option( 'nvc_enable_3d_preview', false );
        if ( $enable_3d ) {
            wp_enqueue_script(
                'three-js',
                'https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js',
                array(),
                'r128',
                true
            );

            wp_enqueue_script(
                'nvc-three-preview',
                NVC_PLUGIN_URL . 'public/js/three-preview.js',
                array( 'three-js' ),
                NVC_VERSION,
                true
            );
        }

        // Canvas engine
        wp_enqueue_script(
            'nvc-canvas-engine',
            NVC_PLUGIN_URL . 'public/js/canvas-engine.js',
            array( 'jquery', 'fabric-js' ),
            NVC_VERSION,
            true
        );

        // Neon effects
        wp_enqueue_script(
            'nvc-neon-effects',
            NVC_PLUGIN_URL . 'public/js/neon-effects.js',
            array( 'jquery', 'nvc-canvas-engine', 'gsap' ),
            NVC_VERSION,
            true
        );

        // Main customizer app
        wp_enqueue_script(
            'nvc-customizer',
            NVC_PLUGIN_URL . 'public/js/customizer.js',
            array( 'jquery', 'nvc-canvas-engine', 'nvc-neon-effects', 'webfont-loader' ),
            NVC_VERSION,
            true
        );

        // Get product configuration
        $product_config = $this->get_product_config( $post->ID );

        // Localize script
        wp_localize_script( 'nvc-customizer', 'nvcConfig', array(
            'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
            'nonce'         => wp_create_nonce( 'nvc_frontend_nonce' ),
            'productId'     => $post->ID,
            'productType'   => $product_config['type'],
            'fonts'         => $product_config['fonts'],
            'colors'        => $product_config['colors'],
            'sizes'         => $product_config['sizes'],
            'mockupUrl'     => $product_config['mockup_url'],
            'basePrice'     => $product_config['base_price'],
            'pricingRules'  => $product_config['pricing_rules'],
            'features'      => $product_config['features'],
            'printAreas'    => $product_config['print_areas'],
            'rotationConfig'=> $product_config['rotation_config'],
            'enable3d'      => $enable_3d,
            'currencySymbol' => get_woocommerce_currency_symbol(),
            'strings'       => array(
                'customize'       => __( 'Customize Product', 'neon-visual-customizer' ),
                'addToCart'       => __( 'Add to Cart', 'neon-visual-customizer' ),
                'updatePreview'   => __( 'Update Preview', 'neon-visual-customizer' ),
                'textPlaceholder' => __( 'Enter your text here...', 'neon-visual-customizer' ),
                'uploading'       => __( 'Uploading...', 'neon-visual-customizer' ),
                'uploadError'     => __( 'Upload failed. Please try again.', 'neon-visual-customizer' ),
                'maxChars'        => __( 'Maximum characters reached', 'neon-visual-customizer' ),
                'selectFont'      => __( 'Select Font', 'neon-visual-customizer' ),
                'selectColor'     => __( 'Select Color', 'neon-visual-customizer' ),
                'selectSize'      => __( 'Select Size', 'neon-visual-customizer' ),
                'preview2d'       => __( '2D Preview', 'neon-visual-customizer' ),
                'preview3d'       => __( '3D Preview', 'neon-visual-customizer' ),
                'close'           => __( 'Close', 'neon-visual-customizer' ),
                'totalPrice'      => __( 'Total Price', 'neon-visual-customizer' ),
                'addedToCart'     => __( 'Added to cart!', 'neon-visual-customizer' ),
                'errorAddingToCart' => __( 'Error adding to cart. Please try again.', 'neon-visual-customizer' ),
                'confirmReset'    => __( 'Are you sure you want to reset all customizations?', 'neon-visual-customizer' ),
            ),
            'i18n' => array(
                'confirmReset'    => __( 'Are you sure you want to reset all customizations?', 'neon-visual-customizer' ),
            ),
        ));
    }

    /**
     * Load Google Fonts and Custom Fonts in head
     */
    public function load_google_fonts() {
        // Only load on single product pages
        if ( ! is_product() ) {
            return;
        }

        global $post;

        // Check if customizer is enabled for this product
        if ( ! $this->is_customizer_enabled( $post->ID ) ) {
            return;
        }

        // Get fonts for this product
        $fonts = get_post_meta( $post->ID, '_nvc_fonts', true );
        if ( empty( $fonts ) ) {
            $fonts = get_option( 'nvc_default_fonts', array() );
        }

        // Get custom fonts
        $custom_fonts = get_option( 'nvc_custom_fonts', array() );

        // Load custom fonts via @font-face
        if ( ! empty( $custom_fonts ) ) {
            echo '<style type="text/css">' . "\n";
            foreach ( $custom_fonts as $custom_font ) {
                $font_name = esc_attr( $custom_font['name'] );
                $font_url  = esc_url( $custom_font['file'] );
                $font_ext  = strtolower( pathinfo( $font_url, PATHINFO_EXTENSION ) );

                // Determine font format
                $format = 'truetype';
                switch ( $font_ext ) {
                    case 'woff2':
                        $format = 'woff2';
                        break;
                    case 'woff':
                        $format = 'woff';
                        break;
                    case 'otf':
                        $format = 'opentype';
                        break;
                    case 'ttf':
                    default:
                        $format = 'truetype';
                        break;
                }

                echo "@font-face {\n";
                echo "  font-family: '{$font_name}';\n";
                echo "  src: url('{$font_url}') format('{$format}');\n";
                echo "  font-weight: normal;\n";
                echo "  font-style: normal;\n";
                echo "  font-display: swap;\n";
                echo "}\n";
            }
            echo '</style>' . "\n";
        }

        // Load Google Fonts
        if ( ! empty( $fonts ) ) {
            // Filter out custom fonts (they're already loaded above)
            $custom_font_names = array_column( $custom_fonts, 'name' );
            $google_fonts = array_filter( $fonts, function( $font ) use ( $custom_font_names ) {
                return ! in_array( $font, $custom_font_names, true );
            });

            if ( ! empty( $google_fonts ) ) {
                // Build Google Fonts URL
                $font_families = array_map( function( $font ) {
                    return str_replace( ' ', '+', $font ) . ':400,700';
                }, $google_fonts );

                $google_fonts_url = 'https://fonts.googleapis.com/css2?family=' . implode( '&family=', $font_families ) . '&display=swap';

                echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
                echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
                echo '<link href="' . esc_url( $google_fonts_url ) . '" rel="stylesheet">' . "\n";
            }
        }
    }

    /**
     * Render customizer button on product page
     */
    public function render_customizer_button() {
        global $post;

        // Check if customizer is enabled for this product
        if ( ! $this->is_customizer_enabled( $post->ID ) ) {
            return;
        }

        $product = wc_get_product( $post->ID );
        if ( ! $product ) {
            return;
        }

        ?>
        <div class="nvc-customizer-button-wrap">
            <button type="button" class="button alt nvc-open-customizer" data-product-id="<?php echo esc_attr( $post->ID ); ?>">
                <span class="nvc-button-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                </span>
                <span class="nvc-button-text"><?php esc_html_e( 'Customize This Product', 'neon-visual-customizer' ); ?></span>
            </button>
        </div>
        <?php
    }

    /**
     * Render customizer modal in footer
     */
    public function render_customizer_modal() {
        // Only load on single product pages
        if ( ! is_product() ) {
            return;
        }

        global $post;

        // Check if customizer is enabled for this product
        if ( ! $this->is_customizer_enabled( $post->ID ) ) {
            return;
        }

        // Include the modal template
        $template_path = NVC_PLUGIN_DIR . 'templates/customizer-modal.php';
        if ( file_exists( $template_path ) ) {
            include $template_path;
        }
    }

    /**
     * Detect product type from product name and categories
     *
     * @param WC_Product $product Product object
     * @return string Product type slug
     */
    private function detect_product_type( $product ) {
        if ( ! $product ) {
            return 'neon_sign';
        }

        $product_name = strtolower( $product->get_name() );
        $categories = array();

        // Get product categories
        $terms = get_the_terms( $product->get_id(), 'product_cat' );
        if ( $terms && ! is_wp_error( $terms ) ) {
            foreach ( $terms as $term ) {
                $categories[] = strtolower( $term->name );
                $categories[] = strtolower( $term->slug );
            }
        }

        $search_text = $product_name . ' ' . implode( ' ', $categories );

        // Detection patterns
        $patterns = array(
            'tshirt'     => array( 't-shirt', 'tshirt', 't shirt', 'shirt', 'tee', 'apparel' ),
            'mug'        => array( 'mug', 'cup', 'coffee', 'tea cup' ),
            'bottle'     => array( 'bottle', 'water bottle', 'flask' ),
            'tumbler'    => array( 'tumbler', 'travel mug', 'insulated' ),
            'keychain'   => array( 'keychain', 'key chain', 'keyring', 'key ring', 'key fob' ),
            'neon_sign'  => array( 'neon', 'led', 'sign', 'light', 'glow' ),
        );

        foreach ( $patterns as $type => $keywords ) {
            foreach ( $keywords as $keyword ) {
                if ( strpos( $search_text, $keyword ) !== false ) {
                    return $type;
                }
            }
        }

        // Default to neon_sign if no match
        return 'neon_sign';
    }

    /**
     * Check if customizer is enabled for a product
     *
     * @param int $product_id Product ID
     * @return bool
     */
    private function is_customizer_enabled( $product_id ) {
        // Check if product is explicitly enabled
        $enabled = get_post_meta( $product_id, '_nvc_enabled', true );
        if ( 'yes' === $enabled ) {
            return true;
        }

        // Check global setting to enable for all products
        $enable_all = get_option( 'nvc_enable_all_products', false );
        if ( $enable_all ) {
            return true;
        }

        // Check if product has a customizer product type set (implicit enable)
        $product_type = get_post_meta( $product_id, '_nvc_product_type', true );
        if ( ! empty( $product_type ) ) {
            return true;
        }

        return false;
    }

    /**
     * Get product configuration for the customizer
     *
     * @param int $product_id Product ID
     * @return array
     */
    private function get_product_config( $product_id ) {
        $product = wc_get_product( $product_id );

        $product_type = get_post_meta( $product_id, '_nvc_product_type', true );
        if ( empty( $product_type ) ) {
            // Try to detect product type from product name or categories
            $product_type = $this->detect_product_type( $product );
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
        $custom_sizes = get_post_meta( $product_id, '_nvc_sizes', true );
        if ( ! empty( $custom_sizes ) ) {
            $sizes = $custom_sizes;
        }

        // Get mockup
        $mockup_id = get_post_meta( $product_id, '_nvc_mockup_2d', true );
        $mockup_url = '';
        if ( $mockup_id ) {
            $mockup_url = wp_get_attachment_url( $mockup_id );
        }

        // Fallback 1: Use product featured image if no mockup set
        if ( empty( $mockup_url ) && $product ) {
            $featured_image_id = $product->get_image_id();
            if ( $featured_image_id ) {
                $mockup_url = wp_get_attachment_url( $featured_image_id );
            }
        }

        // Fallback 2: Use default mockup for product type
        if ( empty( $mockup_url ) ) {
            $mockup_url = NVC_Product_Types::get_default_mockup_url( $product_type );
        }

        // Get pricing rules
        $pricing_rules = get_post_meta( $product_id, '_nvc_pricing_rules', true );
        if ( ! is_array( $pricing_rules ) ) {
            $pricing_rules = array();
        }

        // Get features for this product type
        $type_config = NVC_Product_Types::get_product_type( $product_type );
        $features = isset( $type_config['features'] ) ? $type_config['features'] : array();

        // Get print areas and rotation config
        $print_areas = NVC_Product_Types::get_print_areas( $product_type );
        $rotation_config = NVC_Product_Types::get_rotation_config( $product_type );

        return array(
            'type'            => $product_type,
            'fonts'           => $fonts,
            'colors'          => $colors,
            'sizes'           => $sizes,
            'mockup_url'      => $mockup_url,
            'base_price'      => $product ? floatval( $product->get_price() ) : 0,
            'pricing_rules'   => $pricing_rules,
            'features'        => $features,
            'print_areas'     => $print_areas,
            'rotation_config' => $rotation_config,
        );
    }
}
