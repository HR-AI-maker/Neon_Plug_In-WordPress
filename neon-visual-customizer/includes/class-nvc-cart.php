<?php
/**
 * Cart & Order Integration
 *
 * Handles cart item data, order meta storage, and display.
 *
 * @package Neon_Visual_Customizer
 * @since   1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class NVC_Cart
 *
 * Manages cart and order integration for customized products.
 */
class NVC_Cart {

    /**
     * Constructor
     */
    public function __construct() {
        // Constructor logic if needed
    }

    /**
     * Add customization data to cart item
     *
     * @param array $cart_item_data Cart item data
     * @param int   $product_id     Product ID
     * @param int   $variation_id   Variation ID
     * @return array
     */
    public function add_cart_item_data( $cart_item_data, $product_id, $variation_id ) {
        // Check if customization data was passed via POST
        if ( isset( $_POST['nvc_customization'] ) ) {
            $customization = $this->sanitize_customization( wp_unslash( $_POST['nvc_customization'] ) );
            if ( ! empty( $customization ) ) {
                $cart_item_data['nvc_customization'] = $customization;
            }
        }

        // Check for preview image
        if ( isset( $_POST['nvc_preview_image'] ) ) {
            $cart_item_data['nvc_preview_image'] = esc_url_raw( wp_unslash( $_POST['nvc_preview_image'] ) );
        }

        // Check for custom price
        if ( isset( $_POST['nvc_custom_price'] ) ) {
            $cart_item_data['nvc_custom_price'] = floatval( $_POST['nvc_custom_price'] );
        }

        // Make cart item unique by adding a unique key
        if ( ! empty( $cart_item_data['nvc_customization'] ) ) {
            $cart_item_data['nvc_unique_key'] = md5( microtime() . wp_rand() );
        }

        return $cart_item_data;
    }

    /**
     * Display customization data in cart
     *
     * @param array $item_data Item data to display
     * @param array $cart_item Cart item
     * @return array
     */
    public function display_cart_item_data( $item_data, $cart_item ) {
        if ( ! isset( $cart_item['nvc_customization'] ) ) {
            return $item_data;
        }

        $customization = $cart_item['nvc_customization'];

        // Display text
        if ( ! empty( $customization['text'] ) ) {
            $item_data[] = array(
                'key'   => __( 'Custom Text', 'neon-visual-customizer' ),
                'value' => esc_html( $customization['text'] ),
            );
        }

        // Display font
        if ( ! empty( $customization['font'] ) ) {
            $item_data[] = array(
                'key'   => __( 'Font', 'neon-visual-customizer' ),
                'value' => esc_html( $customization['font'] ),
            );
        }

        // Display color
        if ( ! empty( $customization['color'] ) ) {
            $item_data[] = array(
                'key'   => __( 'Color', 'neon-visual-customizer' ),
                'value' => '<span style="display:inline-block;width:16px;height:16px;background:' . esc_attr( $customization['color'] ) . ';vertical-align:middle;border:1px solid #ddd;border-radius:2px;"></span> ' . esc_html( $customization['color'] ),
            );
        }

        // Display glow color
        if ( ! empty( $customization['glow_color'] ) ) {
            $item_data[] = array(
                'key'   => __( 'Glow Color', 'neon-visual-customizer' ),
                'value' => '<span style="display:inline-block;width:16px;height:16px;background:' . esc_attr( $customization['glow_color'] ) . ';vertical-align:middle;border:1px solid #ddd;border-radius:2px;box-shadow:0 0 5px ' . esc_attr( $customization['glow_color'] ) . ';"></span> ' . esc_html( $customization['glow_color'] ),
            );
        }

        // Display size
        if ( ! empty( $customization['size'] ) ) {
            $product_id = $cart_item['product_id'];
            $product_type = get_post_meta( $product_id, '_nvc_product_type', true );
            $sizes = NVC_Product_Types::get_size_options( $product_type );

            $size_label = $customization['size'];
            if ( isset( $sizes[ $customization['size'] ]['label'] ) ) {
                $size_label = $sizes[ $customization['size'] ]['label'];
            }

            $item_data[] = array(
                'key'   => __( 'Size', 'neon-visual-customizer' ),
                'value' => esc_html( $size_label ),
            );
        }

        // Display uploaded image indicator
        if ( ! empty( $customization['uploaded_image'] ) ) {
            $item_data[] = array(
                'key'   => __( 'Custom Image', 'neon-visual-customizer' ),
                'value' => '<span class="nvc-has-image">' . esc_html__( 'Uploaded', 'neon-visual-customizer' ) . '</span>',
            );
        }

        return $item_data;
    }

    /**
     * Custom cart item thumbnail
     *
     * @param string $thumbnail     Product thumbnail HTML
     * @param array  $cart_item     Cart item
     * @param string $cart_item_key Cart item key
     * @return string
     */
    public function cart_item_thumbnail( $thumbnail, $cart_item, $cart_item_key ) {
        if ( ! isset( $cart_item['nvc_preview_image'] ) || empty( $cart_item['nvc_preview_image'] ) ) {
            return $thumbnail;
        }

        $preview_url = $cart_item['nvc_preview_image'];

        return sprintf(
            '<img src="%s" alt="%s" class="nvc-cart-preview" style="max-width:100%%;height:auto;">',
            esc_url( $preview_url ),
            esc_attr__( 'Customization Preview', 'neon-visual-customizer' )
        );
    }

    /**
     * Calculate custom price for cart item
     *
     * @param WC_Cart $cart Cart object
     */
    public function calculate_cart_item_price( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
            return;
        }

        if ( did_action( 'woocommerce_before_calculate_totals' ) >= 2 ) {
            return;
        }

        foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
            // Check if custom price is set
            if ( isset( $cart_item['nvc_custom_price'] ) && $cart_item['nvc_custom_price'] > 0 ) {
                $cart_item['data']->set_price( $cart_item['nvc_custom_price'] );
                continue;
            }

            // Calculate price from customization if present
            if ( ! isset( $cart_item['nvc_customization'] ) ) {
                continue;
            }

            $product_id = $cart_item['product_id'];
            $customization = $cart_item['nvc_customization'];

            $custom_price = $this->calculate_custom_price( $product_id, $customization );

            if ( $custom_price > 0 ) {
                $cart_item['data']->set_price( $custom_price );
            }
        }
    }

    /**
     * Calculate custom price based on customization
     *
     * @param int   $product_id    Product ID
     * @param array $customization Customization data
     * @return float
     */
    private function calculate_custom_price( $product_id, $customization ) {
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
        if ( ! empty( $pricing_rules['per_character'] ) && ! empty( $customization['text'] ) ) {
            $char_count = mb_strlen( $customization['text'] );
            $additional_cost += $char_count * floatval( $pricing_rules['per_character'] );
        }

        // Image upload fee
        if ( ! empty( $pricing_rules['image_upload'] ) && ! empty( $customization['uploaded_image'] ) ) {
            $additional_cost += floatval( $pricing_rules['image_upload'] );
        }

        // Size multiplier
        if ( ! empty( $customization['size'] ) ) {
            $product_type = get_post_meta( $product_id, '_nvc_product_type', true );
            $sizes = NVC_Product_Types::get_size_options( $product_type );

            if ( isset( $sizes[ $customization['size'] ]['multiplier'] ) ) {
                $multiplier = floatval( $sizes[ $customization['size'] ]['multiplier'] );
                $base_price = $base_price * $multiplier;
            }
        }

        return $base_price + $additional_cost;
    }

    /**
     * Save customization to order item meta
     *
     * @param WC_Order_Item_Product $item          Order item
     * @param string                $cart_item_key Cart item key
     * @param array                 $values        Cart item values
     * @param WC_Order              $order         Order object
     */
    public function save_order_item_meta( $item, $cart_item_key, $values, $order ) {
        if ( isset( $values['nvc_customization'] ) ) {
            $customization = $values['nvc_customization'];

            // Save full JSON for reference
            $item->add_meta_data( '_nvc_customization_json', wp_json_encode( $customization ), true );

            // Save individual fields for clear display
            if ( ! empty( $customization['text'] ) ) {
                $item->add_meta_data( __( 'Custom Text', 'neon-visual-customizer' ), $customization['text'], true );
            }

            if ( ! empty( $customization['font'] ) ) {
                $item->add_meta_data( __( 'Font Style', 'neon-visual-customizer' ), $customization['font'], true );
            }

            if ( ! empty( $customization['fontSize'] ) ) {
                $item->add_meta_data( __( 'Font Size', 'neon-visual-customizer' ), $customization['fontSize'] . 'px', true );
            }

            if ( ! empty( $customization['color'] ) ) {
                $item->add_meta_data( __( 'Text Color', 'neon-visual-customizer' ), $customization['color'], true );
            }

            if ( ! empty( $customization['glowColor'] ) ) {
                $item->add_meta_data( __( 'Glow Color', 'neon-visual-customizer' ), $customization['glowColor'], true );
            }

            if ( ! empty( $customization['glowStrength'] ) ) {
                $item->add_meta_data( __( 'Glow Intensity', 'neon-visual-customizer' ), $customization['glowStrength'] . '%', true );
            }

            if ( ! empty( $customization['size'] ) ) {
                // Get size label
                $product_id = $item->get_product_id();
                $product_type = get_post_meta( $product_id, '_nvc_product_type', true );
                $sizes = NVC_Product_Types::get_size_options( $product_type ?: 'neon_sign' );
                $size_label = isset( $sizes[ $customization['size'] ]['label'] )
                    ? $sizes[ $customization['size'] ]['label']
                    : $customization['size'];
                $item->add_meta_data( __( 'Size', 'neon-visual-customizer' ), $size_label, true );
            }

            if ( ! empty( $customization['uploadedImage'] ) ) {
                $item->add_meta_data( __( 'Custom Image', 'neon-visual-customizer' ), __( 'Yes - Uploaded', 'neon-visual-customizer' ), true );
                $item->add_meta_data( '_nvc_uploaded_image_url', $customization['uploadedImage'], true );
            }

            if ( ! empty( $customization['animation'] ) && $customization['animation'] !== 'static' ) {
                $item->add_meta_data( __( 'Animation', 'neon-visual-customizer' ), ucfirst( $customization['animation'] ), true );
            }
        }

        if ( isset( $values['nvc_preview_image'] ) ) {
            $item->add_meta_data( '_nvc_preview_image', $values['nvc_preview_image'], true );
        }

        if ( isset( $values['nvc_custom_price'] ) ) {
            $item->add_meta_data( '_nvc_custom_price', $values['nvc_custom_price'], true );
        }
    }

    /**
     * Format order item meta key for display
     *
     * @param string       $display_key Display key
     * @param WC_Meta_Data $meta        Meta object
     * @param WC_Order_Item $item       Order item
     * @return string
     */
    public function order_item_display_meta_key( $display_key, $meta, $item ) {
        $key = $meta->key;

        // Hide internal meta keys from display
        $hidden_keys = array(
            '_nvc_customization_json',
            '_nvc_custom_price',
            '_nvc_uploaded_image_url',
        );

        if ( in_array( $key, $hidden_keys, true ) ) {
            return '';
        }

        switch ( $key ) {
            case '_nvc_preview_image':
                $display_key = __( 'Design Preview', 'neon-visual-customizer' );
                break;
        }

        return $display_key;
    }

    /**
     * Format order item meta value for display
     *
     * @param string       $display_value Display value
     * @param WC_Meta_Data $meta          Meta object
     * @param WC_Order_Item $item         Order item
     * @return string
     */
    public function order_item_display_meta_value( $display_value, $meta, $item ) {
        $key = $meta->key;
        $value = $meta->value;

        // Hide internal meta values
        $hidden_keys = array(
            '_nvc_customization_json',
            '_nvc_custom_price',
            '_nvc_uploaded_image_url',
        );

        if ( in_array( $key, $hidden_keys, true ) ) {
            return '';
        }

        switch ( $key ) {
            case '_nvc_preview_image':
                $display_value = sprintf(
                    '<a href="%s" target="_blank" style="display:inline-block;"><img src="%s" alt="%s" style="max-width:150px;height:auto;border:1px solid #ddd;border-radius:4px;margin-top:5px;"></a>',
                    esc_url( $value ),
                    esc_url( $value ),
                    esc_attr__( 'Design Preview', 'neon-visual-customizer' )
                );
                break;

            // Add color swatch for color fields
            case __( 'Text Color', 'neon-visual-customizer' ):
            case __( 'Glow Color', 'neon-visual-customizer' ):
                if ( preg_match( '/^#[a-fA-F0-9]{6}$/', $value ) ) {
                    $display_value = sprintf(
                        '<span style="display:inline-flex;align-items:center;gap:6px;"><span style="display:inline-block;width:18px;height:18px;background:%s;border:1px solid #ccc;border-radius:3px;vertical-align:middle;"></span> %s</span>',
                        esc_attr( $value ),
                        esc_html( $value )
                    );
                }
                break;
        }

        return $display_value;
    }

    /**
     * Format customization data for display
     *
     * @param array $customization Customization data
     * @return string
     */
    private function format_customization_display( $customization ) {
        $parts = array();

        if ( ! empty( $customization['text'] ) ) {
            $parts[] = '<strong>' . esc_html__( 'Text:', 'neon-visual-customizer' ) . '</strong> ' . esc_html( $customization['text'] );
        }

        if ( ! empty( $customization['font'] ) ) {
            $parts[] = '<strong>' . esc_html__( 'Font:', 'neon-visual-customizer' ) . '</strong> ' . esc_html( $customization['font'] );
        }

        if ( ! empty( $customization['color'] ) ) {
            $parts[] = '<strong>' . esc_html__( 'Color:', 'neon-visual-customizer' ) . '</strong> <span style="display:inline-block;width:12px;height:12px;background:' . esc_attr( $customization['color'] ) . ';vertical-align:middle;border:1px solid #ccc;"></span> ' . esc_html( $customization['color'] );
        }

        if ( ! empty( $customization['glow_color'] ) ) {
            $parts[] = '<strong>' . esc_html__( 'Glow:', 'neon-visual-customizer' ) . '</strong> <span style="display:inline-block;width:12px;height:12px;background:' . esc_attr( $customization['glow_color'] ) . ';vertical-align:middle;border:1px solid #ccc;box-shadow:0 0 3px ' . esc_attr( $customization['glow_color'] ) . ';"></span> ' . esc_html( $customization['glow_color'] );
        }

        if ( ! empty( $customization['size'] ) ) {
            $parts[] = '<strong>' . esc_html__( 'Size:', 'neon-visual-customizer' ) . '</strong> ' . esc_html( $customization['size'] );
        }

        if ( ! empty( $customization['uploaded_image'] ) ) {
            $parts[] = '<strong>' . esc_html__( 'Has Custom Image', 'neon-visual-customizer' ) . '</strong>';
        }

        return implode( '<br>', $parts );
    }

    /**
     * Add customization info to email
     *
     * @param string                $html Order item quantity HTML
     * @param WC_Order_Item_Product $item Order item
     * @return string
     */
    public function email_order_item_meta( $html, $item ) {
        $customization_json = $item->get_meta( '_nvc_customization_json' );
        $preview_url = $item->get_meta( '_nvc_preview_image' );

        if ( ! $customization_json && ! $preview_url ) {
            return $html;
        }

        $customization = json_decode( $customization_json, true );
        $extra_html = '';

        // Add preview image
        if ( $preview_url ) {
            $extra_html .= '<div style="margin-top:10px;"><img src="' . esc_url( $preview_url ) . '" alt="' . esc_attr__( 'Design Preview', 'neon-visual-customizer' ) . '" style="max-width:200px;height:auto;border:1px solid #ddd;border-radius:4px;"></div>';
        }

        // Add customization details in a nice table format
        if ( is_array( $customization ) && ! empty( $customization ) ) {
            $extra_html .= '<table style="margin-top:10px;border-collapse:collapse;font-size:12px;color:#555;">';

            if ( ! empty( $customization['text'] ) ) {
                $extra_html .= '<tr><td style="padding:3px 10px 3px 0;font-weight:bold;">' . esc_html__( 'Custom Text:', 'neon-visual-customizer' ) . '</td><td style="padding:3px 0;">' . esc_html( $customization['text'] ) . '</td></tr>';
            }

            if ( ! empty( $customization['font'] ) ) {
                $extra_html .= '<tr><td style="padding:3px 10px 3px 0;font-weight:bold;">' . esc_html__( 'Font:', 'neon-visual-customizer' ) . '</td><td style="padding:3px 0;">' . esc_html( $customization['font'] ) . '</td></tr>';
            }

            if ( ! empty( $customization['fontSize'] ) ) {
                $extra_html .= '<tr><td style="padding:3px 10px 3px 0;font-weight:bold;">' . esc_html__( 'Font Size:', 'neon-visual-customizer' ) . '</td><td style="padding:3px 0;">' . esc_html( $customization['fontSize'] ) . 'px</td></tr>';
            }

            if ( ! empty( $customization['color'] ) ) {
                $extra_html .= '<tr><td style="padding:3px 10px 3px 0;font-weight:bold;">' . esc_html__( 'Text Color:', 'neon-visual-customizer' ) . '</td><td style="padding:3px 0;"><span style="display:inline-block;width:12px;height:12px;background:' . esc_attr( $customization['color'] ) . ';border:1px solid #ccc;vertical-align:middle;margin-right:5px;"></span>' . esc_html( $customization['color'] ) . '</td></tr>';
            }

            if ( ! empty( $customization['glowColor'] ) ) {
                $extra_html .= '<tr><td style="padding:3px 10px 3px 0;font-weight:bold;">' . esc_html__( 'Glow Color:', 'neon-visual-customizer' ) . '</td><td style="padding:3px 0;"><span style="display:inline-block;width:12px;height:12px;background:' . esc_attr( $customization['glowColor'] ) . ';border:1px solid #ccc;vertical-align:middle;margin-right:5px;"></span>' . esc_html( $customization['glowColor'] ) . '</td></tr>';
            }

            if ( ! empty( $customization['size'] ) ) {
                // Get size label
                $product_id = $item->get_product_id();
                $product_type = get_post_meta( $product_id, '_nvc_product_type', true );
                $sizes = NVC_Product_Types::get_size_options( $product_type ?: 'neon_sign' );
                $size_label = isset( $sizes[ $customization['size'] ]['label'] )
                    ? $sizes[ $customization['size'] ]['label']
                    : $customization['size'];
                $extra_html .= '<tr><td style="padding:3px 10px 3px 0;font-weight:bold;">' . esc_html__( 'Size:', 'neon-visual-customizer' ) . '</td><td style="padding:3px 0;">' . esc_html( $size_label ) . '</td></tr>';
            }

            if ( ! empty( $customization['uploadedImage'] ) ) {
                $extra_html .= '<tr><td style="padding:3px 10px 3px 0;font-weight:bold;">' . esc_html__( 'Custom Image:', 'neon-visual-customizer' ) . '</td><td style="padding:3px 0;">' . esc_html__( 'Yes - Uploaded', 'neon-visual-customizer' ) . '</td></tr>';
            }

            $extra_html .= '</table>';
        }

        return $html . $extra_html;
    }

    /**
     * Make cart item unique to allow multiple customizations
     *
     * @param array $cart_item_data Cart item data
     * @param int   $product_id     Product ID
     * @return array
     */
    public function make_cart_item_unique( $cart_item_data, $product_id ) {
        if ( isset( $cart_item_data['nvc_customization'] ) ) {
            $cart_item_data['nvc_unique_key'] = md5( wp_json_encode( $cart_item_data['nvc_customization'] ) . microtime() );
        }

        return $cart_item_data;
    }

    /**
     * Sanitize customization data
     *
     * @param mixed $customization Customization data
     * @return array
     */
    private function sanitize_customization( $customization ) {
        if ( ! is_array( $customization ) ) {
            if ( is_string( $customization ) ) {
                $customization = json_decode( $customization, true );
            }
            if ( ! is_array( $customization ) ) {
                return array();
            }
        }

        $sanitized = array();

        if ( isset( $customization['text'] ) ) {
            $sanitized['text'] = sanitize_textarea_field( $customization['text'] );
        }

        if ( isset( $customization['font'] ) ) {
            $sanitized['font'] = sanitize_text_field( $customization['font'] );
        }

        if ( isset( $customization['font_size'] ) ) {
            $sanitized['font_size'] = absint( $customization['font_size'] );
        }

        if ( isset( $customization['color'] ) ) {
            $sanitized['color'] = sanitize_hex_color( $customization['color'] );
        }

        if ( isset( $customization['glow_color'] ) ) {
            $sanitized['glow_color'] = sanitize_hex_color( $customization['glow_color'] );
        }

        if ( isset( $customization['glow_strength'] ) ) {
            $sanitized['glow_strength'] = absint( $customization['glow_strength'] );
        }

        if ( isset( $customization['size'] ) ) {
            $sanitized['size'] = sanitize_text_field( $customization['size'] );
        }

        if ( isset( $customization['uploaded_image'] ) ) {
            $sanitized['uploaded_image'] = esc_url_raw( $customization['uploaded_image'] );
        }

        if ( isset( $customization['animation'] ) ) {
            $sanitized['animation'] = sanitize_text_field( $customization['animation'] );
        }

        return $sanitized;
    }
}
