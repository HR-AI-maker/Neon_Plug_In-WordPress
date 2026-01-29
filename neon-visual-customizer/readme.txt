=== Neon Visual Product Customizer ===
Contributors: alnafeesgifts
Tags: woocommerce, product customizer, neon signs, product visualization, customization
Requires at least: 5.0
Tested up to: 6.9
Stable tag: 2.0.0
Requires PHP: 7.4
WC requires at least: 4.0
WC tested up to: 4.1.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WooCommerce plugin enabling customers to customize and preview products (neon signs, mugs, t-shirts, LED frames) with real-time visualization.

== Description ==

Neon Visual Product Customizer is a powerful WooCommerce extension that allows customers to customize products with real-time visual preview before ordering. Perfect for businesses selling customizable neon signs, personalized mugs, custom t-shirts, LED frames, and more.

= Key Features =

* **Real-time 2D Preview** - Instant visual feedback using Fabric.js canvas
* **Neon Glow Effects** - Realistic neon light simulation with adjustable glow
* **Multiple Product Types** - Neon signs, mugs, t-shirts, LED frames, and custom types
* **Custom Text Input** - Let customers add personalized text with various fonts
* **Color Selection** - Pre-defined color palettes for neon glow and text
* **Font Selection** - Google Fonts integration for neon-style typography
* **Image Upload** - Allow customers to upload custom images/logos
* **Size Options** - Multiple sizes with automatic price adjustments
* **Animation Effects** - Static, flicker, pulse, and breathing glow options
* **WooCommerce Integration** - Seamless cart, checkout, and order management
* **Admin Controls** - Full product configuration from WooCommerce product editor

= Product Types Supported =

1. **Neon Signs** - Full neon glow effect with tube rendering
2. **Mugs** - 2D/3D preview with custom text and images
3. **T-Shirts** - Text and image customization
4. **LED Frames** - Backlit text with glow effects
5. **Custom** - Fully configurable product type

= Technical Features =

* Fabric.js for smooth 2D canvas rendering
* Optional Three.js for 3D product preview
* GSAP animations for realistic neon effects
* WebFont Loader for custom typography
* AJAX-powered for no page reloads
* Responsive design for mobile devices
* HPOS compatible (WooCommerce High-Performance Order Storage)

== Installation ==

1. Upload the `neon-visual-customizer` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Ensure WooCommerce is installed and activated
4. Go to Neon Visual > Settings to configure default options
5. Edit any WooCommerce product and enable the Visual Customizer tab

== Configuration ==

= Global Settings =

Navigate to **Neon Visual > Settings** to configure:

* Default fonts available for customization
* Default neon color palette
* Enable/disable 3D preview globally
* Maximum upload size for customer images
* Allowed image formats

= Per-Product Configuration =

Edit any WooCommerce product and go to the **Visual Customizer** tab:

1. Check "Enable Customizer" to activate for this product
2. Select the product type (neon sign, mug, etc.)
3. Choose available fonts for this product
4. Set the color palette
5. Upload a mockup image for preview background
6. Configure pricing rules (per character, image upload fee)

== Frequently Asked Questions ==

= Does this work with variable products? =

Currently, the customizer works with simple products. Variable product support is planned for a future release.

= Can I add custom fonts? =

Yes! Navigate to Neon Visual > Fonts to upload custom font files (TTF, OTF, WOFF, WOFF2).

= How do customers see their customization in orders? =

Customization details and preview images are saved with the order and visible in:
- Cart page
- Checkout page
- Order confirmation
- Order emails
- Admin order details

= Is the 3D preview required? =

No, 3D preview is optional and disabled by default. The 2D preview provides full functionality.

== Screenshots ==

1. Customizer modal with text input and color selection
2. Neon glow effect preview
3. Admin product configuration
4. Cart with customized product preview
5. Order details with customization information

== Changelog ==

= 2.0.0 =
* NEW: Image rotation slider with preset buttons (0°, 90°, 180°, 270°)
* NEW: Image flip controls (horizontal/vertical)
* NEW: Center snapping with visual guide lines
* NEW: Crop tool with resizable overlay
* NEW: Complete 3D product preview rewrite with product-specific models
* NEW: Support for Mug (cylinder), Bottle (tapered), Tumbler, Keychain, T-Shirt
* NEW: 3D view switcher (Front/Back/Left/Right)
* NEW: 3D auto-rotate toggle and reset view
* NEW: Canvas-to-texture sync for real-time 3D updates
* NEW: Design zones for multi-area products (front, back, left, right, sleeves)
* NEW: Safe zone and bleed area visualization
* NEW: Text alignment controls (left/center/right)
* NEW: Letter spacing control slider
* NEW: Curved/arched text option
* NEW: Multiple text layers support
* NEW: Undo/Redo functionality with keyboard shortcuts (Ctrl+Z, Ctrl+Y)
* NEW: Layers panel for z-order management
* NEW: Layer visibility and lock toggles
* IMPROVED: Enhanced AJAX sanitization for all new design fields
* IMPROVED: Better touch support for 3D preview on mobile devices

= 1.0.1 =
* Bug fixes and improvements
* Enhanced image upload handling
* Better size selection UI

= 1.0.0 =
* Initial release
* 2D canvas preview with Fabric.js
* Neon glow effects with animations
* WooCommerce cart and order integration
* Admin product configuration
* Google Fonts integration
* Customer image upload support

== Upgrade Notice ==

= 2.0.0 =
Major update with image manipulation tools, complete 3D preview overhaul, design zones, text enhancements, and undo/redo functionality.

= 1.0.0 =
Initial release of Neon Visual Product Customizer.
