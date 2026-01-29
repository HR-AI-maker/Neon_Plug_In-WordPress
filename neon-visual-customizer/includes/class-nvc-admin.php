<?php
/**
 * Admin Module
 *
 * Handles admin settings, product meta boxes, and backend functionality.
 *
 * @package Neon_Visual_Customizer
 * @since   1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class NVC_Admin
 *
 * Manages all admin functionality for the plugin.
 */
class NVC_Admin {

    /**
     * Settings page slug
     *
     * @var string
     */
    private $settings_page = 'nvc-settings';

    /**
     * Constructor
     */
    public function __construct() {
        // Constructor logic if needed
    }

    /**
     * Add admin menu pages
     */
    public function add_admin_menu() {
        add_menu_page(
            __( 'Neon Visual Customizer', 'neon-visual-customizer' ),
            __( 'Neon Visual', 'neon-visual-customizer' ),
            'manage_woocommerce',
            $this->settings_page,
            array( $this, 'render_settings_page' ),
            'dashicons-art',
            56
        );

        add_submenu_page(
            $this->settings_page,
            __( 'Settings', 'neon-visual-customizer' ),
            __( 'Settings', 'neon-visual-customizer' ),
            'manage_woocommerce',
            $this->settings_page,
            array( $this, 'render_settings_page' )
        );

        add_submenu_page(
            $this->settings_page,
            __( 'Fonts', 'neon-visual-customizer' ),
            __( 'Fonts', 'neon-visual-customizer' ),
            'manage_woocommerce',
            'nvc-fonts',
            array( $this, 'render_fonts_page' )
        );

        add_submenu_page(
            $this->settings_page,
            __( 'Mockups', 'neon-visual-customizer' ),
            __( 'Mockups', 'neon-visual-customizer' ),
            'manage_woocommerce',
            'nvc-mockups',
            array( $this, 'render_mockups_page' )
        );
    }

    /**
     * Enqueue admin styles
     *
     * @param string $hook Current admin page hook
     */
    public function enqueue_styles( $hook ) {
        // Load on plugin pages and product edit pages
        $allowed_hooks = array(
            'toplevel_page_nvc-settings',
            'neon-visual_page_nvc-fonts',
            'neon-visual_page_nvc-mockups',
            'post.php',
            'post-new.php',
        );

        if ( ! in_array( $hook, $allowed_hooks, true ) ) {
            return;
        }

        // Only load on product pages
        if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
            global $post_type;
            if ( 'product' !== $post_type ) {
                return;
            }
        }

        wp_enqueue_style(
            'nvc-admin',
            NVC_PLUGIN_URL . 'admin/css/admin.css',
            array(),
            NVC_VERSION
        );

        // Color picker
        wp_enqueue_style( 'wp-color-picker' );

        // Media uploader
        wp_enqueue_media();
    }

    /**
     * Enqueue admin scripts
     *
     * @param string $hook Current admin page hook
     */
    public function enqueue_scripts( $hook ) {
        // Load on plugin pages and product edit pages
        $allowed_hooks = array(
            'toplevel_page_nvc-settings',
            'neon-visual_page_nvc-fonts',
            'neon-visual_page_nvc-mockups',
            'post.php',
            'post-new.php',
        );

        if ( ! in_array( $hook, $allowed_hooks, true ) ) {
            return;
        }

        // Only load on product pages
        if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
            global $post_type;
            if ( 'product' !== $post_type ) {
                return;
            }
        }

        wp_enqueue_script(
            'nvc-admin',
            NVC_PLUGIN_URL . 'admin/js/admin.js',
            array( 'jquery', 'wp-color-picker' ),
            NVC_VERSION,
            true
        );

        wp_localize_script( 'nvc-admin', 'nvcAdmin', array(
            'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
            'nonce'       => wp_create_nonce( 'nvc_admin_nonce' ),
            'strings'     => array(
                'selectImage'  => __( 'Select Image', 'neon-visual-customizer' ),
                'selectFont'   => __( 'Select Font', 'neon-visual-customizer' ),
                'useImage'     => __( 'Use this image', 'neon-visual-customizer' ),
                'removeImage'  => __( 'Remove', 'neon-visual-customizer' ),
                'confirmReset' => __( 'Are you sure you want to reset to defaults?', 'neon-visual-customizer' ),
            ),
            'productTypes' => NVC_Product_Types::get_product_type_options(),
        ));
    }

    /**
     * Register plugin settings
     */
    public function register_settings() {
        // General settings section
        add_settings_section(
            'nvc_general_section',
            __( 'General Settings', 'neon-visual-customizer' ),
            array( $this, 'render_general_section' ),
            $this->settings_page
        );

        // Default fonts
        register_setting( 'nvc_settings', 'nvc_default_fonts', array(
            'type'              => 'array',
            'sanitize_callback' => array( $this, 'sanitize_array' ),
            'default'           => array( 'Pacifico', 'Satisfy', 'Great Vibes', 'Dancing Script', 'Lobster' ),
        ));

        add_settings_field(
            'nvc_default_fonts',
            __( 'Default Fonts', 'neon-visual-customizer' ),
            array( $this, 'render_fonts_field' ),
            $this->settings_page,
            'nvc_general_section'
        );

        // Default colors
        register_setting( 'nvc_settings', 'nvc_default_colors', array(
            'type'              => 'array',
            'sanitize_callback' => array( $this, 'sanitize_colors' ),
            'default'           => array( '#ff0080', '#00ff80', '#0080ff', '#ff8000', '#ff00ff', '#00ffff', '#ffffff', '#ffff00' ),
        ));

        add_settings_field(
            'nvc_default_colors',
            __( 'Default Neon Colors', 'neon-visual-customizer' ),
            array( $this, 'render_colors_field' ),
            $this->settings_page,
            'nvc_general_section'
        );

        // Enable for all products
        register_setting( 'nvc_settings', 'nvc_enable_all_products', array(
            'type'              => 'boolean',
            'sanitize_callback' => 'rest_sanitize_boolean',
            'default'           => true,
        ));

        add_settings_field(
            'nvc_enable_all_products',
            __( 'Enable for All Products', 'neon-visual-customizer' ),
            array( $this, 'render_checkbox_field' ),
            $this->settings_page,
            'nvc_general_section',
            array(
                'id'          => 'nvc_enable_all_products',
                'description' => __( 'Show customizer button on all WooCommerce products by default', 'neon-visual-customizer' ),
            )
        );

        // Enable 3D preview
        register_setting( 'nvc_settings', 'nvc_enable_3d_preview', array(
            'type'              => 'boolean',
            'sanitize_callback' => 'rest_sanitize_boolean',
            'default'           => true,
        ));

        add_settings_field(
            'nvc_enable_3d_preview',
            __( 'Enable 3D Preview', 'neon-visual-customizer' ),
            array( $this, 'render_checkbox_field' ),
            $this->settings_page,
            'nvc_general_section',
            array(
                'id'          => 'nvc_enable_3d_preview',
                'description' => __( 'Enable 3D preview for supported products (may affect performance on mobile devices)', 'neon-visual-customizer' ),
            )
        );

        // Max upload size
        register_setting( 'nvc_settings', 'nvc_max_upload_size', array(
            'type'              => 'integer',
            'sanitize_callback' => 'absint',
            'default'           => 5,
        ));

        add_settings_field(
            'nvc_max_upload_size',
            __( 'Max Upload Size (MB)', 'neon-visual-customizer' ),
            array( $this, 'render_number_field' ),
            $this->settings_page,
            'nvc_general_section',
            array(
                'id'          => 'nvc_max_upload_size',
                'min'         => 1,
                'max'         => 20,
                'description' => __( 'Maximum file size for customer image uploads', 'neon-visual-customizer' ),
            )
        );

        // Allowed formats
        register_setting( 'nvc_settings', 'nvc_allowed_formats', array(
            'type'              => 'array',
            'sanitize_callback' => array( $this, 'sanitize_array' ),
            'default'           => array( 'jpg', 'jpeg', 'png', 'svg' ),
        ));

        add_settings_field(
            'nvc_allowed_formats',
            __( 'Allowed Image Formats', 'neon-visual-customizer' ),
            array( $this, 'render_formats_field' ),
            $this->settings_page,
            'nvc_general_section'
        );
    }

    /**
     * Render general section description
     */
    public function render_general_section() {
        echo '<p>' . esc_html__( 'Configure the default settings for the product customizer.', 'neon-visual-customizer' ) . '</p>';
    }

    /**
     * Render fonts field
     */
    public function render_fonts_field() {
        $fonts = get_option( 'nvc_default_fonts', array() );
        $available_fonts = NVC_Product_Types::get_neon_fonts();
        ?>
        <div class="nvc-fonts-field">
            <?php foreach ( $available_fonts as $font_family => $font_name ) : ?>
                <label>
                    <input type="checkbox"
                           name="nvc_default_fonts[]"
                           value="<?php echo esc_attr( $font_family ); ?>"
                           <?php checked( in_array( $font_family, $fonts, true ) ); ?>>
                    <span style="font-family: '<?php echo esc_attr( $font_family ); ?>', cursive;">
                        <?php echo esc_html( $font_name ); ?>
                    </span>
                </label><br>
            <?php endforeach; ?>
        </div>
        <p class="description"><?php esc_html_e( 'Select the fonts available for customization.', 'neon-visual-customizer' ); ?></p>
        <?php
    }

    /**
     * Render colors field
     */
    public function render_colors_field() {
        $colors = get_option( 'nvc_default_colors', array() );
        ?>
        <div class="nvc-colors-field">
            <div class="nvc-color-list" id="nvc-color-list">
                <?php foreach ( $colors as $index => $color ) : ?>
                    <div class="nvc-color-item">
                        <input type="text"
                               class="nvc-color-picker"
                               name="nvc_default_colors[]"
                               value="<?php echo esc_attr( $color ); ?>">
                        <button type="button" class="button nvc-remove-color">&times;</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="button" id="nvc-add-color">
                <?php esc_html_e( 'Add Color', 'neon-visual-customizer' ); ?>
            </button>
        </div>
        <p class="description"><?php esc_html_e( 'Configure the color palette for neon customization.', 'neon-visual-customizer' ); ?></p>
        <?php
    }

    /**
     * Render checkbox field
     *
     * @param array $args Field arguments
     */
    public function render_checkbox_field( $args ) {
        $value = get_option( $args['id'], false );
        ?>
        <label>
            <input type="checkbox"
                   id="<?php echo esc_attr( $args['id'] ); ?>"
                   name="<?php echo esc_attr( $args['id'] ); ?>"
                   value="1"
                   <?php checked( $value, true ); ?>>
            <?php if ( ! empty( $args['description'] ) ) : ?>
                <span class="description"><?php echo esc_html( $args['description'] ); ?></span>
            <?php endif; ?>
        </label>
        <?php
    }

    /**
     * Render number field
     *
     * @param array $args Field arguments
     */
    public function render_number_field( $args ) {
        $value = get_option( $args['id'], 5 );
        ?>
        <input type="number"
               id="<?php echo esc_attr( $args['id'] ); ?>"
               name="<?php echo esc_attr( $args['id'] ); ?>"
               value="<?php echo esc_attr( $value ); ?>"
               min="<?php echo esc_attr( $args['min'] ?? 1 ); ?>"
               max="<?php echo esc_attr( $args['max'] ?? 100 ); ?>"
               class="small-text">
        <?php if ( ! empty( $args['description'] ) ) : ?>
            <p class="description"><?php echo esc_html( $args['description'] ); ?></p>
        <?php endif; ?>
        <?php
    }

    /**
     * Render formats field
     */
    public function render_formats_field() {
        $formats = get_option( 'nvc_allowed_formats', array( 'jpg', 'jpeg', 'png', 'svg' ) );
        $available_formats = array( 'jpg', 'jpeg', 'png', 'gif', 'svg', 'webp' );
        ?>
        <div class="nvc-formats-field">
            <?php foreach ( $available_formats as $format ) : ?>
                <label>
                    <input type="checkbox"
                           name="nvc_allowed_formats[]"
                           value="<?php echo esc_attr( $format ); ?>"
                           <?php checked( in_array( $format, $formats, true ) ); ?>>
                    <?php echo esc_html( strtoupper( $format ) ); ?>
                </label>
            <?php endforeach; ?>
        </div>
        <?php
    }

    /**
     * Sanitize array input
     *
     * @param mixed $input Input value
     * @return array
     */
    public function sanitize_array( $input ) {
        if ( ! is_array( $input ) ) {
            return array();
        }
        return array_map( 'sanitize_text_field', $input );
    }

    /**
     * Sanitize color array
     *
     * @param mixed $input Input value
     * @return array
     */
    public function sanitize_colors( $input ) {
        if ( ! is_array( $input ) ) {
            return array();
        }
        return array_filter( array_map( 'sanitize_hex_color', $input ) );
    }

    /**
     * Render main settings page
     */
    public function render_settings_page() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

            <form method="post" action="options.php">
                <?php
                settings_fields( 'nvc_settings' );
                do_settings_sections( $this->settings_page );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    /**
     * Render fonts management page
     */
    public function render_fonts_page() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        $custom_fonts = get_option( 'nvc_custom_fonts', array() );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Font Management', 'neon-visual-customizer' ); ?></h1>

            <div class="nvc-fonts-management">
                <h2><?php esc_html_e( 'Google Fonts', 'neon-visual-customizer' ); ?></h2>
                <p><?php esc_html_e( 'The following Google Fonts are available for neon text:', 'neon-visual-customizer' ); ?></p>

                <div class="nvc-font-preview-grid">
                    <?php foreach ( NVC_Product_Types::get_neon_fonts() as $font_family => $font_name ) : ?>
                        <div class="nvc-font-preview-item">
                            <span class="font-name"><?php echo esc_html( $font_name ); ?></span>
                            <span class="font-sample" style="font-family: '<?php echo esc_attr( $font_family ); ?>', cursive;">
                                Neon Sign
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <h2><?php esc_html_e( 'Custom Fonts', 'neon-visual-customizer' ); ?></h2>
                <p><?php esc_html_e( 'Upload custom font files (TTF, OTF, WOFF, WOFF2) to use in the customizer.', 'neon-visual-customizer' ); ?></p>

                <div id="nvc-custom-fonts-list">
                    <?php if ( ! empty( $custom_fonts ) ) : ?>
                        <?php foreach ( $custom_fonts as $font ) : ?>
                            <div class="nvc-custom-font-item">
                                <span class="font-name"><?php echo esc_html( $font['name'] ); ?></span>
                                <span class="font-file"><?php echo esc_html( basename( $font['file'] ) ); ?></span>
                                <button type="button" class="button nvc-remove-font" data-font="<?php echo esc_attr( $font['name'] ); ?>">
                                    <?php esc_html_e( 'Remove', 'neon-visual-customizer' ); ?>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <p class="nvc-no-fonts"><?php esc_html_e( 'No custom fonts uploaded yet.', 'neon-visual-customizer' ); ?></p>
                    <?php endif; ?>
                </div>

                <div class="nvc-upload-font">
                    <button type="button" class="button button-primary" id="nvc-upload-font-btn">
                        <?php esc_html_e( 'Upload Custom Font', 'neon-visual-customizer' ); ?>
                    </button>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render mockups management page
     */
    public function render_mockups_page() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        $mockups = get_option( 'nvc_mockups', array() );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Mockup Management', 'neon-visual-customizer' ); ?></h1>

            <div class="nvc-mockups-management">
                <p><?php esc_html_e( 'Upload mockup images for product visualization. These mockups will be available when configuring individual products.', 'neon-visual-customizer' ); ?></p>

                <?php foreach ( NVC_Product_Types::get_product_type_options() as $type_key => $type_label ) : ?>
                    <div class="nvc-mockup-section">
                        <h2><?php echo esc_html( $type_label ); ?></h2>

                        <div class="nvc-mockup-list" data-type="<?php echo esc_attr( $type_key ); ?>">
                            <?php
                            $type_mockups = isset( $mockups[ $type_key ] ) ? $mockups[ $type_key ] : array();
                            if ( ! empty( $type_mockups ) ) :
                                foreach ( $type_mockups as $mockup ) :
                                    ?>
                                    <div class="nvc-mockup-item">
                                        <img src="<?php echo esc_url( $mockup['url'] ); ?>" alt="<?php echo esc_attr( $mockup['name'] ); ?>">
                                        <span class="mockup-name"><?php echo esc_html( $mockup['name'] ); ?></span>
                                        <button type="button" class="button nvc-remove-mockup" data-id="<?php echo esc_attr( $mockup['id'] ); ?>">
                                            <?php esc_html_e( 'Remove', 'neon-visual-customizer' ); ?>
                                        </button>
                                    </div>
                                    <?php
                                endforeach;
                            else :
                                ?>
                                <p class="nvc-no-mockups"><?php esc_html_e( 'No mockups uploaded for this product type.', 'neon-visual-customizer' ); ?></p>
                            <?php endif; ?>
                        </div>

                        <button type="button" class="button nvc-upload-mockup" data-type="<?php echo esc_attr( $type_key ); ?>">
                            <?php esc_html_e( 'Upload Mockup', 'neon-visual-customizer' ); ?>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Add WooCommerce product data tab
     *
     * @param array $tabs Existing tabs
     * @return array Modified tabs
     */
    public function add_product_data_tab( $tabs ) {
        $tabs['nvc_customizer'] = array(
            'label'    => __( 'Visual Customizer', 'neon-visual-customizer' ),
            'target'   => 'nvc_customizer_data',
            'class'    => array(),
            'priority' => 80,
        );
        return $tabs;
    }

    /**
     * Add WooCommerce product data panel
     */
    public function add_product_data_panel() {
        global $post;

        $enabled      = get_post_meta( $post->ID, '_nvc_enabled', true );
        $product_type = get_post_meta( $post->ID, '_nvc_product_type', true );
        $fonts        = get_post_meta( $post->ID, '_nvc_fonts', true );
        $colors       = get_post_meta( $post->ID, '_nvc_colors', true );
        $sizes        = get_post_meta( $post->ID, '_nvc_sizes', true );
        $mockup_2d    = get_post_meta( $post->ID, '_nvc_mockup_2d', true );
        $pricing      = get_post_meta( $post->ID, '_nvc_pricing_rules', true );

        // Defaults
        if ( empty( $fonts ) ) {
            $fonts = get_option( 'nvc_default_fonts', array() );
        }
        if ( empty( $colors ) ) {
            $colors = get_option( 'nvc_default_colors', array() );
        }
        ?>
        <div id="nvc_customizer_data" class="panel woocommerce_options_panel">
            <div class="options_group">
                <?php
                woocommerce_wp_checkbox( array(
                    'id'          => '_nvc_enabled',
                    'label'       => __( 'Enable Customizer', 'neon-visual-customizer' ),
                    'description' => __( 'Allow customers to customize this product', 'neon-visual-customizer' ),
                    'value'       => $enabled,
                ));

                woocommerce_wp_select( array(
                    'id'          => '_nvc_product_type',
                    'label'       => __( 'Product Type', 'neon-visual-customizer' ),
                    'description' => __( 'Select the type of customizable product', 'neon-visual-customizer' ),
                    'options'     => array_merge(
                        array( '' => __( 'Select type...', 'neon-visual-customizer' ) ),
                        NVC_Product_Types::get_product_type_options()
                    ),
                    'value'       => $product_type,
                ));
                ?>
            </div>

            <div class="options_group nvc-conditional-options" data-show-if="_nvc_enabled">
                <h4><?php esc_html_e( 'Available Fonts', 'neon-visual-customizer' ); ?></h4>
                <div class="nvc-fonts-checklist">
                    <?php foreach ( NVC_Product_Types::get_neon_fonts() as $font_family => $font_name ) : ?>
                        <label>
                            <input type="checkbox"
                                   name="_nvc_fonts[]"
                                   value="<?php echo esc_attr( $font_family ); ?>"
                                   <?php checked( is_array( $fonts ) && in_array( $font_family, $fonts, true ) ); ?>>
                            <?php echo esc_html( $font_name ); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="options_group nvc-conditional-options" data-show-if="_nvc_enabled">
                <h4><?php esc_html_e( 'Color Palette', 'neon-visual-customizer' ); ?></h4>
                <div class="nvc-product-colors">
                    <div id="nvc-product-color-list">
                        <?php
                        if ( is_array( $colors ) ) :
                            foreach ( $colors as $color ) :
                                ?>
                                <div class="nvc-color-item">
                                    <input type="text"
                                           class="nvc-color-picker"
                                           name="_nvc_colors[]"
                                           value="<?php echo esc_attr( $color ); ?>">
                                    <button type="button" class="button nvc-remove-color">&times;</button>
                                </div>
                                <?php
                            endforeach;
                        endif;
                        ?>
                    </div>
                    <button type="button" class="button" id="nvc-product-add-color">
                        <?php esc_html_e( 'Add Color', 'neon-visual-customizer' ); ?>
                    </button>
                </div>
            </div>

            <div class="options_group nvc-conditional-options" data-show-if="_nvc_enabled">
                <h4><?php esc_html_e( 'Mockup Image', 'neon-visual-customizer' ); ?></h4>
                <div class="nvc-mockup-upload">
                    <input type="hidden" id="_nvc_mockup_2d" name="_nvc_mockup_2d" value="<?php echo esc_attr( $mockup_2d ); ?>">
                    <div class="nvc-mockup-preview">
                        <?php if ( $mockup_2d ) : ?>
                            <img src="<?php echo esc_url( wp_get_attachment_url( $mockup_2d ) ); ?>" alt="">
                        <?php endif; ?>
                    </div>
                    <button type="button" class="button" id="nvc-upload-product-mockup">
                        <?php esc_html_e( 'Upload Mockup', 'neon-visual-customizer' ); ?>
                    </button>
                    <button type="button" class="button" id="nvc-remove-product-mockup" <?php echo $mockup_2d ? '' : 'style="display:none;"'; ?>>
                        <?php esc_html_e( 'Remove', 'neon-visual-customizer' ); ?>
                    </button>
                </div>
                <p class="description"><?php esc_html_e( 'Upload a mockup image for the 2D preview. The customization will be overlaid on this image.', 'neon-visual-customizer' ); ?></p>
            </div>

            <div class="options_group nvc-conditional-options" data-show-if="_nvc_enabled">
                <h4><?php esc_html_e( 'Pricing Rules', 'neon-visual-customizer' ); ?></h4>
                <?php
                woocommerce_wp_text_input( array(
                    'id'          => '_nvc_price_per_character',
                    'label'       => __( 'Price Per Character', 'neon-visual-customizer' ),
                    'description' => __( 'Additional price per character (leave empty for no per-character pricing)', 'neon-visual-customizer' ),
                    'type'        => 'number',
                    'custom_attributes' => array(
                        'step' => '0.01',
                        'min'  => '0',
                    ),
                    'value'       => isset( $pricing['per_character'] ) ? $pricing['per_character'] : '',
                ));

                woocommerce_wp_text_input( array(
                    'id'          => '_nvc_price_image_upload',
                    'label'       => __( 'Image Upload Fee', 'neon-visual-customizer' ),
                    'description' => __( 'Additional fee for custom image uploads', 'neon-visual-customizer' ),
                    'type'        => 'number',
                    'custom_attributes' => array(
                        'step' => '0.01',
                        'min'  => '0',
                    ),
                    'value'       => isset( $pricing['image_upload'] ) ? $pricing['image_upload'] : '',
                ));
                ?>
            </div>
        </div>
        <?php
    }

    /**
     * Add product meta boxes (legacy, kept for compatibility)
     */
    public function add_product_meta_boxes() {
        // Meta boxes are now handled via WooCommerce product data tabs
    }

    /**
     * Save product meta
     *
     * @param int $post_id Product ID
     */
    public function save_product_meta( $post_id ) {
        // Verify nonce is handled by WooCommerce

        // Enabled
        $enabled = isset( $_POST['_nvc_enabled'] ) ? 'yes' : 'no';
        update_post_meta( $post_id, '_nvc_enabled', $enabled );

        // Product type
        if ( isset( $_POST['_nvc_product_type'] ) ) {
            update_post_meta( $post_id, '_nvc_product_type', sanitize_text_field( wp_unslash( $_POST['_nvc_product_type'] ) ) );
        }

        // Fonts
        if ( isset( $_POST['_nvc_fonts'] ) && is_array( $_POST['_nvc_fonts'] ) ) {
            $fonts = array_map( 'sanitize_text_field', wp_unslash( $_POST['_nvc_fonts'] ) );
            update_post_meta( $post_id, '_nvc_fonts', $fonts );
        } else {
            delete_post_meta( $post_id, '_nvc_fonts' );
        }

        // Colors
        if ( isset( $_POST['_nvc_colors'] ) && is_array( $_POST['_nvc_colors'] ) ) {
            $colors = array_filter( array_map( 'sanitize_hex_color', wp_unslash( $_POST['_nvc_colors'] ) ) );
            update_post_meta( $post_id, '_nvc_colors', $colors );
        } else {
            delete_post_meta( $post_id, '_nvc_colors' );
        }

        // Mockup
        if ( isset( $_POST['_nvc_mockup_2d'] ) ) {
            update_post_meta( $post_id, '_nvc_mockup_2d', absint( $_POST['_nvc_mockup_2d'] ) );
        }

        // Pricing rules
        $pricing = array();
        if ( isset( $_POST['_nvc_price_per_character'] ) && '' !== $_POST['_nvc_price_per_character'] ) {
            $pricing['per_character'] = floatval( $_POST['_nvc_price_per_character'] );
        }
        if ( isset( $_POST['_nvc_price_image_upload'] ) && '' !== $_POST['_nvc_price_image_upload'] ) {
            $pricing['image_upload'] = floatval( $_POST['_nvc_price_image_upload'] );
        }
        update_post_meta( $post_id, '_nvc_pricing_rules', $pricing );
    }

    /**
     * Add admin order item headers
     */
    public function admin_order_item_headers() {
        echo '<th class="nvc-customization">' . esc_html__( 'Customization', 'neon-visual-customizer' ) . '</th>';
    }

    /**
     * Add admin order item values
     *
     * @param WC_Product|null  $product Product object
     * @param WC_Order_Item    $item    Order item
     * @param int              $item_id Item ID
     */
    public function admin_order_item_values( $product, $item, $item_id ) {
        // Try new key first, fallback to old key
        $customization = $item->get_meta( '_nvc_customization_json' );
        if ( ! $customization ) {
            $customization = $item->get_meta( '_nvc_customization' );
        }
        $preview_url = $item->get_meta( '_nvc_preview_image' );

        echo '<td class="nvc-customization" style="vertical-align:top;">';

        if ( $customization || $preview_url ) {
            $data = is_array( $customization ) ? $customization : json_decode( $customization, true );

            // Preview image
            if ( $preview_url ) {
                echo '<div class="nvc-order-preview" style="margin-bottom:10px;">';
                echo '<a href="' . esc_url( $preview_url ) . '" target="_blank">';
                echo '<img src="' . esc_url( $preview_url ) . '" alt="' . esc_attr__( 'Design Preview', 'neon-visual-customizer' ) . '" style="max-width:150px;height:auto;border:1px solid #ddd;border-radius:4px;">';
                echo '</a>';
                echo '</div>';
            }

            if ( is_array( $data ) && ! empty( $data ) ) {
                echo '<div class="nvc-order-details" style="font-size:12px;line-height:1.6;">';

                if ( ! empty( $data['text'] ) ) {
                    echo '<p style="margin:0 0 5px;"><strong>' . esc_html__( 'Custom Text:', 'neon-visual-customizer' ) . '</strong><br>' . esc_html( $data['text'] ) . '</p>';
                }

                if ( ! empty( $data['font'] ) ) {
                    echo '<p style="margin:0 0 5px;"><strong>' . esc_html__( 'Font:', 'neon-visual-customizer' ) . '</strong> ' . esc_html( $data['font'] ) . '</p>';
                }

                if ( ! empty( $data['fontSize'] ) ) {
                    echo '<p style="margin:0 0 5px;"><strong>' . esc_html__( 'Font Size:', 'neon-visual-customizer' ) . '</strong> ' . esc_html( $data['fontSize'] ) . 'px</p>';
                }

                if ( ! empty( $data['color'] ) ) {
                    echo '<p style="margin:0 0 5px;"><strong>' . esc_html__( 'Text Color:', 'neon-visual-customizer' ) . '</strong> ';
                    echo '<span style="display:inline-block;width:16px;height:16px;background:' . esc_attr( $data['color'] ) . ';vertical-align:middle;border:1px solid #ccc;border-radius:2px;margin-right:5px;"></span>';
                    echo esc_html( $data['color'] ) . '</p>';
                }

                if ( ! empty( $data['glowColor'] ) ) {
                    echo '<p style="margin:0 0 5px;"><strong>' . esc_html__( 'Glow Color:', 'neon-visual-customizer' ) . '</strong> ';
                    echo '<span style="display:inline-block;width:16px;height:16px;background:' . esc_attr( $data['glowColor'] ) . ';vertical-align:middle;border:1px solid #ccc;border-radius:2px;box-shadow:0 0 4px ' . esc_attr( $data['glowColor'] ) . ';margin-right:5px;"></span>';
                    echo esc_html( $data['glowColor'] ) . '</p>';
                }

                if ( ! empty( $data['glowStrength'] ) ) {
                    echo '<p style="margin:0 0 5px;"><strong>' . esc_html__( 'Glow Intensity:', 'neon-visual-customizer' ) . '</strong> ' . esc_html( $data['glowStrength'] ) . '%</p>';
                }

                if ( ! empty( $data['size'] ) ) {
                    // Get size label
                    $product_id = $item->get_product_id();
                    $product_type = get_post_meta( $product_id, '_nvc_product_type', true );
                    $sizes = NVC_Product_Types::get_size_options( $product_type ?: 'neon_sign' );
                    $size_label = isset( $sizes[ $data['size'] ]['label'] )
                        ? $sizes[ $data['size'] ]['label']
                        : $data['size'];
                    echo '<p style="margin:0 0 5px;"><strong>' . esc_html__( 'Size:', 'neon-visual-customizer' ) . '</strong> ' . esc_html( $size_label ) . '</p>';
                }

                if ( ! empty( $data['uploadedImage'] ) ) {
                    echo '<p style="margin:0 0 5px;"><strong>' . esc_html__( 'Custom Image:', 'neon-visual-customizer' ) . '</strong> <a href="' . esc_url( $data['uploadedImage'] ) . '" target="_blank">' . esc_html__( 'View Image', 'neon-visual-customizer' ) . '</a></p>';
                }

                if ( ! empty( $data['animation'] ) && $data['animation'] !== 'static' ) {
                    echo '<p style="margin:0 0 5px;"><strong>' . esc_html__( 'Animation:', 'neon-visual-customizer' ) . '</strong> ' . esc_html( ucfirst( $data['animation'] ) ) . '</p>';
                }

                echo '</div>';
            }
        } else {
            echo '<span class="na" style="color:#999;">&ndash;</span>';
        }

        echo '</td>';
    }

    /**
     * Add custom MIME types for font uploads
     *
     * @param array $mimes Existing MIME types
     * @return array Modified MIME types
     */
    public function add_custom_mime_types( $mimes ) {
        $mimes['ttf']   = 'font/ttf';
        $mimes['otf']   = 'font/otf';
        $mimes['woff']  = 'font/woff';
        $mimes['woff2'] = 'font/woff2';
        $mimes['glb']   = 'model/gltf-binary';
        $mimes['gltf']  = 'model/gltf+json';
        return $mimes;
    }
}
