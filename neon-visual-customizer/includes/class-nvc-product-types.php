<?php
/**
 * Product Types Configuration
 *
 * Defines available product types and their default configurations.
 *
 * @package Neon_Visual_Customizer
 * @since   1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class NVC_Product_Types
 *
 * Manages product type configurations for the customizer.
 */
class NVC_Product_Types {

    /**
     * Available product types
     *
     * @var array
     */
    private static $product_types = array(
        'neon_sign' => array(
            'label'       => 'Neon Sign',
            'description' => 'Custom neon sign with glow effects',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => true,
                'image_upload' => false,
                'neon_effects' => true,
                '3d_preview'   => true,
                'rotation'     => false,
                'multi_area'   => false,
            ),
            'defaults'    => array(
                'font_family'   => 'Pacifico',
                'font_size'     => 48,
                'glow_color'    => '#ff0080',
                'glow_strength' => 20,
                'tube_color'    => '#ffffff',
            ),
            'print_areas' => array( 'front' ),
        ),
        'mug' => array(
            'label'       => 'Mug',
            'description' => 'Customizable mug with text and images',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => false,
                'image_upload' => true,
                'neon_effects' => false,
                '3d_preview'   => true,
                'rotation'     => true,
                'multi_area'   => true,
            ),
            'defaults'    => array(
                'font_family' => 'Arial',
                'font_size'   => 24,
                'text_color'  => '#000000',
            ),
            'print_areas' => array( 'front', 'back', 'left', 'right' ),
            'rotation_angles' => array( 0, 180, 270, 90 ),
        ),
        't_shirt' => array(
            'label'       => 'T-Shirt',
            'description' => 'Custom t-shirt with text and graphics',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => true,
                'image_upload' => true,
                'neon_effects' => false,
                '3d_preview'   => false,
                'rotation'     => true,
                'multi_area'   => true,
            ),
            'defaults'    => array(
                'font_family' => 'Impact',
                'font_size'   => 36,
                'text_color'  => '#ffffff',
            ),
            'size_options' => array( 'S', 'M', 'L', 'XL', '2XL', '3XL' ),
            'print_areas' => array( 'front', 'back', 'left_sleeve', 'right_sleeve' ),
        ),
        'led_frame' => array(
            'label'       => 'LED Frame',
            'description' => 'LED backlit frame with customizable text',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => true,
                'image_upload' => true,
                'neon_effects' => true,
                '3d_preview'   => true,
                'rotation'     => true,
                'multi_area'   => true,
            ),
            'defaults'    => array(
                'font_family'   => 'Satisfy',
                'font_size'     => 36,
                'glow_color'    => '#00ff80',
                'glow_strength' => 15,
            ),
            'print_areas' => array( 'front', 'back' ),
        ),
        'custom' => array(
            'label'       => 'Custom Product',
            'description' => 'Fully customizable product type',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => true,
                'image_upload' => true,
                'neon_effects' => true,
                '3d_preview'   => true,
                'rotation'     => true,
                'multi_area'   => true,
            ),
            'defaults'    => array(
                'font_family' => 'Arial',
                'font_size'   => 24,
                'text_color'  => '#000000',
            ),
            'print_areas' => array( 'front', 'back' ),
        ),
        'keychain' => array(
            'label'       => 'Keychain',
            'description' => 'Custom keychain with text and images',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => true,
                'image_upload' => true,
                'neon_effects' => false,
                '3d_preview'   => true,
                'rotation'     => true,
                'multi_area'   => true,
            ),
            'defaults'    => array(
                'font_family' => 'Arial',
                'font_size'   => 12,
                'text_color'  => '#000000',
            ),
            'size_options' => array( 'Small', 'Medium', 'Large' ),
            'materials'    => array( 'Metal', 'Acrylic', 'Wood', 'Leather' ),
            'print_areas' => array( 'front', 'back' ),
        ),
        'tumbler' => array(
            'label'       => 'Tumbler',
            'description' => 'Vacuum-insulated stainless steel tumbler',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => true,
                'image_upload' => true,
                'neon_effects' => false,
                '3d_preview'   => true,
                'rotation'     => true,
                'multi_area'   => true,
            ),
            'defaults'    => array(
                'font_family' => 'Arial',
                'font_size'   => 18,
                'text_color'  => '#ffffff',
            ),
            'size_options'  => array( '20oz', '30oz', '40oz' ),
            'color_options' => array( 'Beige', 'Cream', 'Mint Green', 'Pink', 'Blue', 'Black', 'White' ),
            'print_areas' => array( 'front', 'back', 'left', 'right' ),
            'rotation_angles' => array( 0, 180, 270, 90 ),
        ),
        'pen' => array(
            'label'       => 'Pen',
            'description' => 'Custom engraved or printed pen',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => false,
                'image_upload' => false,
                'neon_effects' => false,
                '3d_preview'   => true,
                'rotation'     => true,
                'multi_area'   => false,
            ),
            'defaults'    => array(
                'font_family' => 'Arial',
                'font_size'   => 8,
                'text_color'  => '#000000',
            ),
            'materials' => array( 'Plastic', 'Metal', 'Wood' ),
            'print_areas' => array( 'front' ),
        ),
        'business_card' => array(
            'label'       => 'Business Card',
            'description' => 'Premium business cards with various finishes',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => true,
                'image_upload' => true,
                'neon_effects' => false,
                '3d_preview'   => false,
                'rotation'     => true,
                'multi_area'   => true,
            ),
            'defaults'    => array(
                'font_family' => 'Helvetica',
                'font_size'   => 10,
                'text_color'  => '#000000',
            ),
            'paper_options'  => array( '350gsm', '400gsm', '760gsm' ),
            'finish_options' => array( 'Matte', 'Glossy', 'Gold Foil', 'Silver Foil', 'Velvet', 'Spot UV' ),
            'print_areas' => array( 'front', 'back' ),
        ),
        'bottle' => array(
            'label'       => 'Bottle',
            'description' => 'Custom water bottle with text and images',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => true,
                'image_upload' => true,
                'neon_effects' => false,
                '3d_preview'   => true,
                'rotation'     => true,
                'multi_area'   => true,
            ),
            'defaults'    => array(
                'font_family' => 'Arial',
                'font_size'   => 16,
                'text_color'  => '#ffffff',
            ),
            'size_options' => array( '500ml', '750ml', '1000ml' ),
            'materials'    => array( 'Stainless Steel', 'Aluminum', 'Plastic' ),
            'print_areas' => array( 'front', 'back', 'left', 'right' ),
            'rotation_angles' => array( 0, 180, 270, 90 ),
        ),
        'cap' => array(
            'label'       => 'Cap',
            'description' => 'Custom cap with embroidery or print',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => true,
                'image_upload' => true,
                'neon_effects' => false,
                '3d_preview'   => true,
                'rotation'     => true,
                'multi_area'   => true,
            ),
            'defaults'    => array(
                'font_family' => 'Impact',
                'font_size'   => 24,
                'text_color'  => '#ffffff',
            ),
            'size_options' => array( 'One Size', 'Adjustable', 'S/M', 'L/XL' ),
            'styles'       => array( 'Baseball', 'Snapback', 'Trucker', 'Dad Hat', 'Bucket' ),
            'print_areas' => array( 'front', 'back', 'left', 'right' ),
        ),
        'rotating_frame' => array(
            'label'       => 'Rotating Frame',
            'description' => 'LED rotating frame with multiple sides',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => true,
                'image_upload' => true,
                'neon_effects' => true,
                '3d_preview'   => true,
                'rotation'     => true,
                'multi_area'   => true,
            ),
            'defaults'    => array(
                'font_family'   => 'Arial',
                'font_size'     => 24,
                'glow_color'    => '#00ffff',
                'glow_strength' => 15,
            ),
            'side_options' => array( '3-sided', '4-sided', '5-sided', '6-sided', '8-sided' ),
            'print_areas' => array( 'side_1', 'side_2', 'side_3', 'side_4', 'side_5', 'side_6' ),
        ),
        'sign_3d' => array(
            'label'       => '3D Sign',
            'description' => 'Three-dimensional signage with depth effects',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => true,
                'image_upload' => true,
                'neon_effects' => true,
                '3d_preview'   => true,
                'rotation'     => false,
                'multi_area'   => false,
            ),
            'defaults'    => array(
                'font_family'   => 'Impact',
                'font_size'     => 48,
                'text_color'    => '#ffffff',
                'glow_color'    => '#ff0080',
                'glow_strength' => 20,
            ),
            'materials' => array( 'Acrylic', 'Metal', 'PVC', 'Wood' ),
            'print_areas' => array( 'front' ),
        ),
        'sign_2d' => array(
            'label'       => '2D Sign',
            'description' => 'Flat signage with custom text and graphics',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => true,
                'image_upload' => true,
                'neon_effects' => false,
                '3d_preview'   => false,
                'rotation'     => true,
                'multi_area'   => true,
            ),
            'defaults'    => array(
                'font_family' => 'Arial',
                'font_size'   => 36,
                'text_color'  => '#000000',
            ),
            'materials' => array( 'Acrylic', 'Aluminum', 'PVC', 'Vinyl' ),
            'print_areas' => array( 'front', 'back' ),
        ),
        'led_digital_panel' => array(
            'label'       => 'LED Digital Panel',
            'description' => 'Digital LED display panel',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => true,
                'image_upload' => true,
                'neon_effects' => true,
                '3d_preview'   => true,
                'rotation'     => false,
                'multi_area'   => false,
            ),
            'defaults'    => array(
                'font_family'   => 'Arial',
                'font_size'     => 32,
                'glow_color'    => '#ff0000',
                'glow_strength' => 25,
            ),
            'resolution_options' => array( 'P2.5', 'P3', 'P4', 'P5', 'P6', 'P10' ),
            'print_areas' => array( 'front' ),
        ),
        'sublimation_sheet' => array(
            'label'       => 'Sublimation Aluminum Sheet',
            'description' => 'Sublimation-ready aluminum sheet for printing',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => true,
                'image_upload' => true,
                'neon_effects' => false,
                '3d_preview'   => false,
                'rotation'     => false,
                'multi_area'   => false,
            ),
            'defaults'    => array(
                'font_family' => 'Arial',
                'font_size'   => 24,
                'text_color'  => '#000000',
            ),
            'finish_options' => array( 'White', 'Silver', 'Golden', 'Brushed' ),
            'size_options'   => array( 'A4', 'A3', 'A2', '12x12', '24x36' ),
            'print_areas' => array( 'front' ),
        ),
        'bag' => array(
            'label'       => 'Bag',
            'description' => 'Custom printed bags for promotional use',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => true,
                'image_upload' => true,
                'neon_effects' => false,
                '3d_preview'   => true,
                'rotation'     => true,
                'multi_area'   => true,
            ),
            'defaults'    => array(
                'font_family' => 'Arial',
                'font_size'   => 24,
                'text_color'  => '#000000',
            ),
            'size_options' => array( 'Small', 'Medium', 'Large', 'Extra Large' ),
            'styles'       => array( 'Tote', 'Drawstring', 'Shopping', 'Gift Bag', 'Paper Bag' ),
            'print_areas' => array( 'front', 'back', 'left_side', 'right_side' ),
        ),
        'laser_printing' => array(
            'label'       => 'Laser Printing / Engraving',
            'description' => 'Laser engraved or printed items like keychains, medals, plaques, trophies',
            'features'    => array(
                'text'         => true,
                'colors'       => true,
                'fonts'        => true,
                'size'         => true,
                'image_upload' => true,
                'neon_effects' => false,
                '3d_preview'   => true,
                'rotation'     => true,
                'multi_area'   => true,
            ),
            'defaults'    => array(
                'font_family' => 'Arial',
                'font_size'   => 24,
                'text_color'  => '#000000',
            ),
            'size_options'    => array( 'Small', 'Medium', 'Large', 'Custom' ),
            'materials'       => array( 'Wood', 'Acrylic', 'Metal', 'Glass', 'Leather', 'MDF', 'Stainless Steel' ),
            'print_areas' => array( 'front', 'back' ),
            'finish_options'  => array( 'Natural', 'Polished', 'Matte', 'Glossy', 'Antique' ),
            'item_types'      => array( 'Keychain', 'Medal', 'Trophy', 'Plaque', 'Name Plate', 'Award', 'Photo Frame', 'Coaster', 'Bookmark', 'Pen Stand' ),
        ),
    );

    /**
     * Get all product types
     *
     * @return array
     */
    public static function get_product_types() {
        return apply_filters( 'nvc_product_types', self::$product_types );
    }

    /**
     * Get a specific product type configuration
     *
     * @param string $type Product type key
     * @return array|null
     */
    public static function get_product_type( $type ) {
        $types = self::get_product_types();
        return isset( $types[ $type ] ) ? $types[ $type ] : null;
    }

    /**
     * Get product type labels for select dropdown
     *
     * @return array
     */
    public static function get_product_type_options() {
        $options = array();
        foreach ( self::get_product_types() as $key => $type ) {
            $options[ $key ] = $type['label'];
        }
        return $options;
    }

    /**
     * Get default fonts for neon signs (includes Google Fonts + Custom Fonts)
     *
     * @return array
     */
    public static function get_neon_fonts() {
        // Default Google Fonts
        $fonts = array(
            'Pacifico'        => 'Pacifico',
            'Satisfy'         => 'Satisfy',
            'Great Vibes'     => 'Great Vibes',
            'Dancing Script'  => 'Dancing Script',
            'Lobster'         => 'Lobster',
            'Yellowtail'      => 'Yellowtail',
            'Sacramento'      => 'Sacramento',
            'Allura'          => 'Allura',
            'Alex Brush'      => 'Alex Brush',
            'Tangerine'       => 'Tangerine',
            'Kaushan Script'  => 'Kaushan Script',
            'Permanent Marker' => 'Permanent Marker',
        );

        // Add custom fonts
        $custom_fonts = get_option( 'nvc_custom_fonts', array() );
        if ( ! empty( $custom_fonts ) ) {
            foreach ( $custom_fonts as $custom_font ) {
                $font_name = $custom_font['name'];
                $fonts[ $font_name ] = $font_name . ' (Custom)';
            }
        }

        return apply_filters( 'nvc_neon_fonts', $fonts );
    }

    /**
     * Get default neon colors
     *
     * @return array
     */
    public static function get_neon_colors() {
        return apply_filters( 'nvc_neon_colors', array(
            '#ff0080' => 'Hot Pink',
            '#ff00ff' => 'Magenta',
            '#ff0040' => 'Crimson',
            '#ff4000' => 'Orange Red',
            '#ff8000' => 'Orange',
            '#ffff00' => 'Yellow',
            '#80ff00' => 'Lime',
            '#00ff00' => 'Green',
            '#00ff80' => 'Spring Green',
            '#00ffff' => 'Cyan',
            '#0080ff' => 'Sky Blue',
            '#0040ff' => 'Blue',
            '#8000ff' => 'Purple',
            '#ffffff' => 'White',
            '#ff9999' => 'Soft Pink',
            '#99ff99' => 'Soft Green',
        ));
    }

    /**
     * Get default size options with pricing multipliers
     *
     * @param string $type Product type
     * @return array
     */
    public static function get_size_options( $type = 'neon_sign' ) {
        $sizes = array(
            'neon_sign' => array(
                'small'  => array(
                    'label'      => 'Small (12" x 6")',
                    'dimensions' => array( 12, 6 ),
                    'multiplier' => 1.0,
                ),
                'medium' => array(
                    'label'      => 'Medium (18" x 9")',
                    'dimensions' => array( 18, 9 ),
                    'multiplier' => 1.5,
                ),
                'large'  => array(
                    'label'      => 'Large (24" x 12")',
                    'dimensions' => array( 24, 12 ),
                    'multiplier' => 2.0,
                ),
                'xlarge' => array(
                    'label'      => 'Extra Large (36" x 18")',
                    'dimensions' => array( 36, 18 ),
                    'multiplier' => 3.0,
                ),
            ),
            'led_frame' => array(
                'a4'     => array(
                    'label'      => 'A4 (8.3" x 11.7")',
                    'dimensions' => array( 8.3, 11.7 ),
                    'multiplier' => 1.0,
                ),
                'a3'     => array(
                    'label'      => 'A3 (11.7" x 16.5")',
                    'dimensions' => array( 11.7, 16.5 ),
                    'multiplier' => 1.5,
                ),
                'a2'     => array(
                    'label'      => 'A2 (16.5" x 23.4")',
                    'dimensions' => array( 16.5, 23.4 ),
                    'multiplier' => 2.0,
                ),
            ),
            'mug'       => array(
                'standard' => array(
                    'label'      => 'Standard (11 oz)',
                    'capacity'   => 11,
                    'multiplier' => 1.0,
                ),
                'large'    => array(
                    'label'      => 'Large (15 oz)',
                    'capacity'   => 15,
                    'multiplier' => 1.2,
                ),
            ),
            'keychain' => array(
                'small'  => array(
                    'label'      => 'Small (1.5" x 1.5")',
                    'dimensions' => array( 1.5, 1.5 ),
                    'multiplier' => 1.0,
                ),
                'medium' => array(
                    'label'      => 'Medium (2" x 2")',
                    'dimensions' => array( 2, 2 ),
                    'multiplier' => 1.2,
                ),
                'large'  => array(
                    'label'      => 'Large (2.5" x 2.5")',
                    'dimensions' => array( 2.5, 2.5 ),
                    'multiplier' => 1.4,
                ),
            ),
            'tumbler' => array(
                '20oz' => array(
                    'label'      => '20 oz',
                    'capacity'   => 20,
                    'multiplier' => 1.0,
                ),
                '30oz' => array(
                    'label'      => '30 oz',
                    'capacity'   => 30,
                    'multiplier' => 1.3,
                ),
                '40oz' => array(
                    'label'      => '40 oz',
                    'capacity'   => 40,
                    'multiplier' => 1.5,
                ),
            ),
            'business_card' => array(
                'standard' => array(
                    'label'      => 'Standard (3.5" x 2")',
                    'dimensions' => array( 3.5, 2 ),
                    'multiplier' => 1.0,
                ),
                'square'   => array(
                    'label'      => 'Square (2.5" x 2.5")',
                    'dimensions' => array( 2.5, 2.5 ),
                    'multiplier' => 1.1,
                ),
                'mini'     => array(
                    'label'      => 'Mini (3" x 1")',
                    'dimensions' => array( 3, 1 ),
                    'multiplier' => 0.8,
                ),
            ),
            'bottle' => array(
                '500ml'  => array(
                    'label'      => '500ml (17 oz)',
                    'capacity'   => 500,
                    'multiplier' => 1.0,
                ),
                '750ml'  => array(
                    'label'      => '750ml (25 oz)',
                    'capacity'   => 750,
                    'multiplier' => 1.3,
                ),
                '1000ml' => array(
                    'label'      => '1000ml (34 oz)',
                    'capacity'   => 1000,
                    'multiplier' => 1.5,
                ),
            ),
            'cap' => array(
                'one_size'   => array(
                    'label'      => 'One Size Fits All',
                    'multiplier' => 1.0,
                ),
                'adjustable' => array(
                    'label'      => 'Adjustable',
                    'multiplier' => 1.0,
                ),
                'sm'         => array(
                    'label'      => 'S/M',
                    'multiplier' => 1.0,
                ),
                'lxl'        => array(
                    'label'      => 'L/XL',
                    'multiplier' => 1.0,
                ),
            ),
            'rotating_frame' => array(
                '3_sided' => array(
                    'label'      => '3-Sided',
                    'sides'      => 3,
                    'multiplier' => 1.0,
                ),
                '4_sided' => array(
                    'label'      => '4-Sided',
                    'sides'      => 4,
                    'multiplier' => 1.2,
                ),
                '5_sided' => array(
                    'label'      => '5-Sided',
                    'sides'      => 5,
                    'multiplier' => 1.4,
                ),
                '6_sided' => array(
                    'label'      => '6-Sided',
                    'sides'      => 6,
                    'multiplier' => 1.6,
                ),
                '8_sided' => array(
                    'label'      => '8-Sided',
                    'sides'      => 8,
                    'multiplier' => 2.0,
                ),
            ),
            'sign_3d' => array(
                'small'  => array(
                    'label'      => 'Small (12" x 8")',
                    'dimensions' => array( 12, 8 ),
                    'multiplier' => 1.0,
                ),
                'medium' => array(
                    'label'      => 'Medium (24" x 16")',
                    'dimensions' => array( 24, 16 ),
                    'multiplier' => 2.0,
                ),
                'large'  => array(
                    'label'      => 'Large (36" x 24")',
                    'dimensions' => array( 36, 24 ),
                    'multiplier' => 3.0,
                ),
                'xlarge' => array(
                    'label'      => 'Extra Large (48" x 32")',
                    'dimensions' => array( 48, 32 ),
                    'multiplier' => 4.0,
                ),
            ),
            'sign_2d' => array(
                'small'  => array(
                    'label'      => 'Small (12" x 8")',
                    'dimensions' => array( 12, 8 ),
                    'multiplier' => 1.0,
                ),
                'medium' => array(
                    'label'      => 'Medium (24" x 16")',
                    'dimensions' => array( 24, 16 ),
                    'multiplier' => 1.8,
                ),
                'large'  => array(
                    'label'      => 'Large (36" x 24")',
                    'dimensions' => array( 36, 24 ),
                    'multiplier' => 2.5,
                ),
                'xlarge' => array(
                    'label'      => 'Extra Large (48" x 32")',
                    'dimensions' => array( 48, 32 ),
                    'multiplier' => 3.5,
                ),
            ),
            'led_digital_panel' => array(
                'p25_small'  => array(
                    'label'      => 'P2.5 Small (32" x 16")',
                    'resolution' => 'P2.5',
                    'dimensions' => array( 32, 16 ),
                    'multiplier' => 1.5,
                ),
                'p3_medium'  => array(
                    'label'      => 'P3 Medium (48" x 24")',
                    'resolution' => 'P3',
                    'dimensions' => array( 48, 24 ),
                    'multiplier' => 2.0,
                ),
                'p4_large'   => array(
                    'label'      => 'P4 Large (64" x 32")',
                    'resolution' => 'P4',
                    'dimensions' => array( 64, 32 ),
                    'multiplier' => 2.5,
                ),
                'p5_xlarge'  => array(
                    'label'      => 'P5 Extra Large (96" x 48")',
                    'resolution' => 'P5',
                    'dimensions' => array( 96, 48 ),
                    'multiplier' => 3.5,
                ),
            ),
            'sublimation_sheet' => array(
                'a4'     => array(
                    'label'      => 'A4 (8.3" x 11.7")',
                    'dimensions' => array( 8.3, 11.7 ),
                    'multiplier' => 1.0,
                ),
                'a3'     => array(
                    'label'      => 'A3 (11.7" x 16.5")',
                    'dimensions' => array( 11.7, 16.5 ),
                    'multiplier' => 1.5,
                ),
                'a2'     => array(
                    'label'      => 'A2 (16.5" x 23.4")',
                    'dimensions' => array( 16.5, 23.4 ),
                    'multiplier' => 2.0,
                ),
                '12x12'  => array(
                    'label'      => '12" x 12"',
                    'dimensions' => array( 12, 12 ),
                    'multiplier' => 1.2,
                ),
                '24x36'  => array(
                    'label'      => '24" x 36"',
                    'dimensions' => array( 24, 36 ),
                    'multiplier' => 3.0,
                ),
            ),
            'bag' => array(
                'small'  => array(
                    'label'      => 'Small (8" x 10")',
                    'dimensions' => array( 8, 10 ),
                    'multiplier' => 1.0,
                ),
                'medium' => array(
                    'label'      => 'Medium (12" x 14")',
                    'dimensions' => array( 12, 14 ),
                    'multiplier' => 1.3,
                ),
                'large'  => array(
                    'label'      => 'Large (16" x 18")',
                    'dimensions' => array( 16, 18 ),
                    'multiplier' => 1.6,
                ),
                'xlarge' => array(
                    'label'      => 'Extra Large (20" x 22")',
                    'dimensions' => array( 20, 22 ),
                    'multiplier' => 2.0,
                ),
            ),
            'laser_printing' => array(
                'small'  => array(
                    'label'      => 'Small (2" x 3")',
                    'dimensions' => array( 2, 3 ),
                    'multiplier' => 1.0,
                ),
                'medium' => array(
                    'label'      => 'Medium (4" x 6")',
                    'dimensions' => array( 4, 6 ),
                    'multiplier' => 1.5,
                ),
                'large'  => array(
                    'label'      => 'Large (6" x 8")',
                    'dimensions' => array( 6, 8 ),
                    'multiplier' => 2.0,
                ),
                'xlarge' => array(
                    'label'      => 'Extra Large (8" x 10")',
                    'dimensions' => array( 8, 10 ),
                    'multiplier' => 2.5,
                ),
                'a4' => array(
                    'label'      => 'A4 (8.3" x 11.7")',
                    'dimensions' => array( 8.3, 11.7 ),
                    'multiplier' => 3.0,
                ),
                'a3' => array(
                    'label'      => 'A3 (11.7" x 16.5")',
                    'dimensions' => array( 11.7, 16.5 ),
                    'multiplier' => 4.0,
                ),
                'custom' => array(
                    'label'      => 'Custom Size',
                    'dimensions' => array( 0, 0 ),
                    'multiplier' => 1.0,
                ),
            ),
        );

        return isset( $sizes[ $type ] ) ? $sizes[ $type ] : array();
    }

    /**
     * Check if a product type supports a specific feature
     *
     * @param string $type    Product type
     * @param string $feature Feature name
     * @return bool
     */
    public static function supports_feature( $type, $feature ) {
        $type_config = self::get_product_type( $type );
        if ( ! $type_config || ! isset( $type_config['features'][ $feature ] ) ) {
            return false;
        }
        return (bool) $type_config['features'][ $feature ];
    }

    /**
     * Get default values for a product type
     *
     * @param string $type Product type
     * @return array
     */
    public static function get_defaults( $type ) {
        $type_config = self::get_product_type( $type );
        if ( ! $type_config || ! isset( $type_config['defaults'] ) ) {
            return array();
        }
        return $type_config['defaults'];
    }

    /**
     * Get default mockup URL for a product type
     *
     * @param string $type Product type
     * @return string
     */
    public static function get_default_mockup_url( $type ) {
        // Default mockup images for each product type
        // Using SVG placeholder images with product-appropriate designs
        $default_mockups = array(
            'neon_sign'       => NVC_PLUGIN_URL . 'assets/mockups/neon-sign.svg',
            'mug'             => NVC_PLUGIN_URL . 'assets/mockups/mug.svg',
            't_shirt'         => NVC_PLUGIN_URL . 'assets/mockups/t-shirt.svg',
            'led_frame'       => NVC_PLUGIN_URL . 'assets/mockups/led-frame.svg',
            'custom'          => NVC_PLUGIN_URL . 'assets/mockups/custom.svg',
            'keychain'        => NVC_PLUGIN_URL . 'assets/mockups/keychain.svg',
            'tumbler'         => NVC_PLUGIN_URL . 'assets/mockups/tumbler.svg',
            'pen'             => NVC_PLUGIN_URL . 'assets/mockups/pen.svg',
            'business_card'   => NVC_PLUGIN_URL . 'assets/mockups/business-card.svg',
            'bottle'          => NVC_PLUGIN_URL . 'assets/mockups/bottle.svg',
            'cap'             => NVC_PLUGIN_URL . 'assets/mockups/cap.svg',
            'rotating_frame'  => NVC_PLUGIN_URL . 'assets/mockups/rotating-frame.svg',
            '3d_sign'         => NVC_PLUGIN_URL . 'assets/mockups/3d-sign.svg',
            '2d_sign'         => NVC_PLUGIN_URL . 'assets/mockups/2d-sign.svg',
            'led_panel'       => NVC_PLUGIN_URL . 'assets/mockups/led-panel.svg',
            'sublimation'     => NVC_PLUGIN_URL . 'assets/mockups/sublimation.svg',
            'bag'             => NVC_PLUGIN_URL . 'assets/mockups/bag.svg',
            'laser_printing'  => NVC_PLUGIN_URL . 'assets/mockups/laser-printing.svg',
        );

        // Return mockup URL or empty string if not found
        return isset( $default_mockups[ $type ] ) ? $default_mockups[ $type ] : '';
    }

    /**
     * Get print areas for a product type
     *
     * @param string $type Product type
     * @return array
     */
    public static function get_print_areas( $type ) {
        $type_config = self::get_product_type( $type );
        if ( ! $type_config || ! isset( $type_config['print_areas'] ) ) {
            return array( 'front' );
        }

        $areas = $type_config['print_areas'];
        $labeled_areas = array();

        // Add human-readable labels
        $labels = array(
            'front'       => __( 'Front', 'neon-visual-customizer' ),
            'back'        => __( 'Back', 'neon-visual-customizer' ),
            'left'        => __( 'Left Side', 'neon-visual-customizer' ),
            'right'       => __( 'Right Side', 'neon-visual-customizer' ),
            'left_side'   => __( 'Left Side', 'neon-visual-customizer' ),
            'right_side'  => __( 'Right Side', 'neon-visual-customizer' ),
            'left_sleeve' => __( 'Left Sleeve', 'neon-visual-customizer' ),
            'right_sleeve'=> __( 'Right Sleeve', 'neon-visual-customizer' ),
            'side_1'      => __( 'Side 1', 'neon-visual-customizer' ),
            'side_2'      => __( 'Side 2', 'neon-visual-customizer' ),
            'side_3'      => __( 'Side 3', 'neon-visual-customizer' ),
            'side_4'      => __( 'Side 4', 'neon-visual-customizer' ),
            'side_5'      => __( 'Side 5', 'neon-visual-customizer' ),
            'side_6'      => __( 'Side 6', 'neon-visual-customizer' ),
        );

        foreach ( $areas as $area ) {
            $labeled_areas[] = array(
                'id'    => $area,
                'label' => isset( $labels[ $area ] ) ? $labels[ $area ] : ucfirst( str_replace( '_', ' ', $area ) ),
            );
        }

        return $labeled_areas;
    }

    /**
     * Get rotation configuration for a product type
     *
     * @param string $type Product type
     * @return array
     */
    public static function get_rotation_config( $type ) {
        $type_config = self::get_product_type( $type );

        $rotation_enabled = false;
        $rotation_angles = array( 0, 90, 180, 270 );

        if ( $type_config ) {
            if ( isset( $type_config['features']['rotation'] ) ) {
                $rotation_enabled = (bool) $type_config['features']['rotation'];
            }
            if ( isset( $type_config['rotation_angles'] ) ) {
                $rotation_angles = $type_config['rotation_angles'];
            }
        }

        return array(
            'enabled' => $rotation_enabled,
            'angles'  => $rotation_angles,
        );
    }
}
