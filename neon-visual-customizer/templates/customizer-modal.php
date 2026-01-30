<?php
/**
 * Customizer Modal Template
 *
 * @package Neon_Visual_Customizer
 * @since   1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $post;
$product = wc_get_product( $post->ID );
$product_type = get_post_meta( $post->ID, '_nvc_product_type', true );
if ( empty( $product_type ) ) {
    $product_type = 'neon_sign';
}
$type_config = NVC_Product_Types::get_product_type( $product_type );
$features = isset( $type_config['features'] ) ? $type_config['features'] : array();
$defaults = isset( $type_config['defaults'] ) ? $type_config['defaults'] : array();

// Get configurations
$fonts = get_post_meta( $post->ID, '_nvc_fonts', true );
if ( empty( $fonts ) ) {
    $fonts = get_option( 'nvc_default_fonts', array() );
}

$colors = get_post_meta( $post->ID, '_nvc_colors', true );
if ( empty( $colors ) ) {
    $colors = get_option( 'nvc_default_colors', array() );
}

$sizes = NVC_Product_Types::get_size_options( $product_type );
$enable_3d = get_option( 'nvc_enable_3d_preview', false );
?>

<div id="nvc-customizer-modal" class="nvc-modal" style="display: none;">
    <div class="nvc-modal-overlay"></div>
    <div class="nvc-modal-container">
        <div class="nvc-modal-header">
            <h2 class="nvc-modal-title">
                <?php
                printf(
                    /* translators: %s: product name */
                    esc_html__( 'Customize: %s', 'neon-visual-customizer' ),
                    esc_html( $product->get_name() )
                );
                ?>
            </h2>
            <button type="button" class="nvc-modal-close" aria-label="<?php esc_attr_e( 'Close', 'neon-visual-customizer' ); ?>">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <div class="nvc-modal-body">
            <div class="nvc-customizer-layout">
                <!-- Preview Panel -->
                <div class="nvc-preview-panel">
                    <div class="nvc-preview-header">
                        <?php if ( $enable_3d && ! empty( $features['3d_preview'] ) ) : ?>
                            <div class="nvc-preview-toggle">
                                <button type="button" class="nvc-preview-btn active" data-preview="2d">
                                    <?php esc_html_e( '2D', 'neon-visual-customizer' ); ?>
                                </button>
                                <button type="button" class="nvc-preview-btn" data-preview="3d">
                                    <?php esc_html_e( '3D', 'neon-visual-customizer' ); ?>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Undo/Redo Toolbar -->
                    <div class="nvc-canvas-toolbar">
                        <button type="button" id="nvc-undo-btn" class="nvc-toolbar-btn" disabled title="<?php esc_attr_e( 'Undo (Ctrl+Z)', 'neon-visual-customizer' ); ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M3 7v6h6"></path>
                                <path d="M21 17a9 9 0 0 0-9-9 9 9 0 0 0-6 2.3L3 13"></path>
                            </svg>
                        </button>
                        <button type="button" id="nvc-redo-btn" class="nvc-toolbar-btn" disabled title="<?php esc_attr_e( 'Redo (Ctrl+Y)', 'neon-visual-customizer' ); ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 7v6h-6"></path>
                                <path d="M3 17a9 9 0 0 1 9-9 9 9 0 0 1 6 2.3L21 13"></path>
                            </svg>
                        </button>
                        <span class="nvc-toolbar-separator"></span>
                        <label class="nvc-toolbar-checkbox">
                            <input type="checkbox" id="nvc-show-safe-zone">
                            <span><?php esc_html_e( 'Safe Zone', 'neon-visual-customizer' ); ?></span>
                        </label>
                        <label class="nvc-toolbar-checkbox">
                            <input type="checkbox" id="nvc-show-bleed">
                            <span><?php esc_html_e( 'Bleed', 'neon-visual-customizer' ); ?></span>
                        </label>
                    </div>

                    <!-- Design Zone Tabs -->
                    <?php if ( ! empty( $features['multi_zone'] ) ) : ?>
                    <div class="nvc-zone-tabs">
                        <button type="button" class="nvc-zone-tab active" data-zone="front"><?php esc_html_e( 'Front', 'neon-visual-customizer' ); ?></button>
                        <button type="button" class="nvc-zone-tab" data-zone="back"><?php esc_html_e( 'Back', 'neon-visual-customizer' ); ?></button>
                        <?php if ( $product_type === 'mug' || $product_type === 'bottle' || $product_type === 'tumbler' ) : ?>
                        <button type="button" class="nvc-zone-tab" data-zone="left"><?php esc_html_e( 'Left', 'neon-visual-customizer' ); ?></button>
                        <button type="button" class="nvc-zone-tab" data-zone="right"><?php esc_html_e( 'Right', 'neon-visual-customizer' ); ?></button>
                        <?php endif; ?>
                        <?php if ( $product_type === 'tshirt' ) : ?>
                        <button type="button" class="nvc-zone-tab" data-zone="sleeves"><?php esc_html_e( 'Sleeves', 'neon-visual-customizer' ); ?></button>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <div class="nvc-preview-container">
                        <!-- 2D Canvas Preview -->
                        <div id="nvc-preview-2d" class="nvc-preview-area active">
                            <canvas id="nvc-canvas"></canvas>
                            <?php if ( ! empty( $features['size'] ) && ! empty( $sizes ) ) : ?>
                                <div class="nvc-size-indicator">
                                    <span class="nvc-size-icon">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <polyline points="15,3 21,3 21,9"></polyline>
                                            <polyline points="9,21 3,21 3,15"></polyline>
                                            <line x1="21" y1="3" x2="14" y2="10"></line>
                                            <line x1="3" y1="21" x2="10" y2="14"></line>
                                        </svg>
                                    </span>
                                    <span class="nvc-current-size-label">
                                        <?php
                                        $first_size = reset( $sizes );
                                        echo esc_html( $first_size['label'] ?? '' );
                                        ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- 3D Preview -->
                        <?php if ( $enable_3d && ! empty( $features['3d_preview'] ) ) : ?>
                            <div id="nvc-preview-3d" class="nvc-preview-area" style="display: none;">
                                <div id="nvc-three-container"></div>
                                <!-- 3D View Controls -->
                                <div class="nvc-3d-controls">
                                    <div class="nvc-3d-view-switcher">
                                        <button type="button" class="nvc-3d-view-btn active" data-view="front"><?php esc_html_e( 'Front', 'neon-visual-customizer' ); ?></button>
                                        <button type="button" class="nvc-3d-view-btn" data-view="back"><?php esc_html_e( 'Back', 'neon-visual-customizer' ); ?></button>
                                        <button type="button" class="nvc-3d-view-btn" data-view="left"><?php esc_html_e( 'Left', 'neon-visual-customizer' ); ?></button>
                                        <button type="button" class="nvc-3d-view-btn" data-view="right"><?php esc_html_e( 'Right', 'neon-visual-customizer' ); ?></button>
                                    </div>
                                    <div class="nvc-3d-options">
                                        <label class="nvc-3d-auto-rotate-label">
                                            <input type="checkbox" id="nvc-3d-auto-rotate">
                                            <?php esc_html_e( 'Auto-rotate', 'neon-visual-customizer' ); ?>
                                        </label>
                                        <button type="button" id="nvc-3d-reset-view" class="nvc-btn-small">
                                            <?php esc_html_e( 'Reset View', 'neon-visual-customizer' ); ?>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Loading overlay -->
                        <div class="nvc-preview-loading" style="display: none;">
                            <div class="nvc-spinner"></div>
                            <span><?php esc_html_e( 'Updating preview...', 'neon-visual-customizer' ); ?></span>
                        </div>
                    </div>

                    <!-- Animation controls for neon -->
                    <?php if ( ! empty( $features['neon_effects'] ) ) : ?>
                        <div class="nvc-animation-controls">
                            <label><?php esc_html_e( 'Animation:', 'neon-visual-customizer' ); ?></label>
                            <select id="nvc-animation-select">
                                <option value="static"><?php esc_html_e( 'Static', 'neon-visual-customizer' ); ?></option>
                                <option value="flicker"><?php esc_html_e( 'Flicker', 'neon-visual-customizer' ); ?></option>
                                <option value="pulse"><?php esc_html_e( 'Pulse', 'neon-visual-customizer' ); ?></option>
                                <option value="glow"><?php esc_html_e( 'Breathing Glow', 'neon-visual-customizer' ); ?></option>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Options Panel -->
                <div class="nvc-options-panel">
                    <div class="nvc-tabs">
                        <?php if ( ! empty( $features['text'] ) ) : ?>
                            <button type="button" class="nvc-tab active" data-tab="text">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="4,7 4,4 20,4 20,7"></polyline>
                                    <line x1="9" y1="20" x2="15" y2="20"></line>
                                    <line x1="12" y1="4" x2="12" y2="20"></line>
                                </svg>
                                <?php esc_html_e( 'Text', 'neon-visual-customizer' ); ?>
                            </button>
                        <?php endif; ?>

                        <?php if ( ! empty( $features['colors'] ) ) : ?>
                            <button type="button" class="nvc-tab" data-tab="colors">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <circle cx="12" cy="12" r="4"></circle>
                                </svg>
                                <?php esc_html_e( 'Colors', 'neon-visual-customizer' ); ?>
                            </button>
                        <?php endif; ?>

                        <?php if ( ! empty( $features['image_upload'] ) ) : ?>
                            <button type="button" class="nvc-tab" data-tab="image">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                    <polyline points="21,15 16,10 5,21"></polyline>
                                </svg>
                                <?php esc_html_e( 'Image', 'neon-visual-customizer' ); ?>
                            </button>
                        <?php endif; ?>

                        <?php if ( ! empty( $features['size'] ) && ! empty( $sizes ) ) : ?>
                            <button type="button" class="nvc-tab" data-tab="size">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="15,3 21,3 21,9"></polyline>
                                    <polyline points="9,21 3,21 3,15"></polyline>
                                    <line x1="21" y1="3" x2="14" y2="10"></line>
                                    <line x1="3" y1="21" x2="10" y2="14"></line>
                                </svg>
                                <?php esc_html_e( 'Size', 'neon-visual-customizer' ); ?>
                            </button>
                        <?php endif; ?>

                        <button type="button" class="nvc-tab" data-tab="layers">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                                <polyline points="2 17 12 22 22 17"></polyline>
                                <polyline points="2 12 12 17 22 12"></polyline>
                            </svg>
                            <?php esc_html_e( 'Layers', 'neon-visual-customizer' ); ?>
                        </button>
                    </div>

                    <div class="nvc-tab-content">
                        <!-- Text Tab -->
                        <?php if ( ! empty( $features['text'] ) ) : ?>
                            <div id="nvc-tab-text" class="nvc-tab-pane active">
                                <div class="nvc-form-group">
                                    <label for="nvc-text-input"><?php esc_html_e( 'Your Text', 'neon-visual-customizer' ); ?></label>
                                    <textarea id="nvc-text-input" rows="3" placeholder="<?php esc_attr_e( 'Enter your text here...', 'neon-visual-customizer' ); ?>" maxlength="100"></textarea>
                                    <span class="nvc-char-count"><span id="nvc-char-current">0</span>/100</span>
                                </div>

                                <?php if ( ! empty( $features['fonts'] ) && ! empty( $fonts ) ) : ?>
                                    <div class="nvc-form-group">
                                        <label for="nvc-font-select"><?php esc_html_e( 'Font Style', 'neon-visual-customizer' ); ?></label>
                                        <select id="nvc-font-select">
                                            <?php foreach ( $fonts as $font ) : ?>
                                                <option value="<?php echo esc_attr( $font ); ?>"
                                                        style="font-family: '<?php echo esc_attr( $font ); ?>', cursive;"
                                                        <?php selected( $font, $defaults['font_family'] ?? '' ); ?>>
                                                    <?php echo esc_html( $font ); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>

                                <div class="nvc-form-group">
                                    <label for="nvc-font-size"><?php esc_html_e( 'Font Size', 'neon-visual-customizer' ); ?></label>
                                    <div class="nvc-slider-control">
                                        <input type="range" id="nvc-font-size" min="20" max="120" value="<?php echo esc_attr( $defaults['font_size'] ?? 48 ); ?>">
                                        <span class="nvc-slider-value"><span id="nvc-font-size-value"><?php echo esc_html( $defaults['font_size'] ?? 48 ); ?></span>px</span>
                                    </div>
                                </div>

                                <div class="nvc-form-group nvc-text-position-group">
                                    <label><?php esc_html_e( 'Text Position', 'neon-visual-customizer' ); ?></label>
                                    <div class="nvc-drag-hint nvc-drag-hint-text">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <polyline points="5,9 2,12 5,15"></polyline>
                                            <polyline points="9,5 12,2 15,5"></polyline>
                                            <polyline points="15,19 12,22 9,19"></polyline>
                                            <polyline points="19,9 22,12 19,15"></polyline>
                                            <line x1="2" y1="12" x2="22" y2="12"></line>
                                            <line x1="12" y1="2" x2="12" y2="22"></line>
                                        </svg>
                                        <span><?php esc_html_e( 'Drag text on preview to position', 'neon-visual-customizer' ); ?></span>
                                    </div>
                                    <div class="nvc-text-position-actions">
                                        <button type="button" class="nvc-reset-text-position" id="nvc-reset-text-btn">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path>
                                                <path d="M3 3v5h5"></path>
                                            </svg>
                                            <?php esc_html_e( 'Reset to Center', 'neon-visual-customizer' ); ?>
                                        </button>
                                        <span class="nvc-text-position-coords"></span>
                                    </div>
                                </div>

                                <!-- Text Alignment -->
                                <div class="nvc-form-group nvc-text-alignment">
                                    <label><?php esc_html_e( 'Text Alignment', 'neon-visual-customizer' ); ?></label>
                                    <div class="nvc-text-align-controls">
                                        <button type="button" class="nvc-text-align-btn" data-align="left" title="<?php esc_attr_e( 'Align Left', 'neon-visual-customizer' ); ?>">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <line x1="3" y1="6" x2="21" y2="6"></line>
                                                <line x1="3" y1="12" x2="15" y2="12"></line>
                                                <line x1="3" y1="18" x2="18" y2="18"></line>
                                            </svg>
                                        </button>
                                        <button type="button" class="nvc-text-align-btn active" data-align="center" title="<?php esc_attr_e( 'Align Center', 'neon-visual-customizer' ); ?>">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <line x1="3" y1="6" x2="21" y2="6"></line>
                                                <line x1="6" y1="12" x2="18" y2="12"></line>
                                                <line x1="4" y1="18" x2="20" y2="18"></line>
                                            </svg>
                                        </button>
                                        <button type="button" class="nvc-text-align-btn" data-align="right" title="<?php esc_attr_e( 'Align Right', 'neon-visual-customizer' ); ?>">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <line x1="3" y1="6" x2="21" y2="6"></line>
                                                <line x1="9" y1="12" x2="21" y2="12"></line>
                                                <line x1="6" y1="18" x2="21" y2="18"></line>
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <!-- Letter Spacing -->
                                <div class="nvc-form-group nvc-letter-spacing">
                                    <label for="nvc-letter-spacing"><?php esc_html_e( 'Letter Spacing', 'neon-visual-customizer' ); ?></label>
                                    <div class="nvc-slider-control">
                                        <input type="range" id="nvc-letter-spacing" min="-20" max="50" value="0">
                                        <span class="nvc-slider-value"><span id="nvc-letter-spacing-value">0</span></span>
                                    </div>
                                </div>

                                <!-- Curved Text -->
                                <div class="nvc-form-group nvc-text-curve">
                                    <label for="nvc-text-curve"><?php esc_html_e( 'Text Curve', 'neon-visual-customizer' ); ?></label>
                                    <div class="nvc-slider-control">
                                        <span class="nvc-curve-icon">⌒</span>
                                        <input type="range" id="nvc-text-curve" min="-100" max="100" value="0">
                                        <span class="nvc-slider-value"><span id="nvc-text-curve-value">0</span></span>
                                        <span class="nvc-curve-icon">⌣</span>
                                    </div>
                                    <small class="nvc-hint-text"><?php esc_html_e( 'Negative = arch down, Positive = arch up', 'neon-visual-customizer' ); ?></small>
                                </div>

                                <!-- Multiple Text Layers -->
                                <div class="nvc-form-group nvc-text-layers">
                                    <label><?php esc_html_e( 'Text Layers', 'neon-visual-customizer' ); ?></label>
                                    <button type="button" id="nvc-add-text-layer" class="nvc-add-layer-btn">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <line x1="12" y1="5" x2="12" y2="19"></line>
                                            <line x1="5" y1="12" x2="19" y2="12"></line>
                                        </svg>
                                        <?php esc_html_e( 'Add Text Layer', 'neon-visual-customizer' ); ?>
                                    </button>
                                </div>

                                <!-- Laser Print Effect for Text -->
                                <?php if ( ! empty( $features['laser_printing'] ) || ! empty( $features['text'] ) ) : ?>
                                <div class="nvc-form-group nvc-laser-effect-text">
                                    <label><?php esc_html_e( 'Laser Print Effect', 'neon-visual-customizer' ); ?></label>

                                    <div class="nvc-laser-toggle">
                                        <label class="nvc-switch">
                                            <input type="checkbox" id="nvc-laser-text-enabled">
                                            <span class="nvc-switch-slider"></span>
                                        </label>
                                        <span class="nvc-switch-label"><?php esc_html_e( 'Enable Laser Effect on Text', 'neon-visual-customizer' ); ?></span>
                                    </div>

                                    <div class="nvc-laser-text-options" style="display: none;">
                                        <!-- Effect Style -->
                                        <div class="nvc-laser-style">
                                            <label for="nvc-laser-text-style"><?php esc_html_e( 'Effect Style', 'neon-visual-customizer' ); ?></label>
                                            <select id="nvc-laser-text-style">
                                                <option value="engraved"><?php esc_html_e( 'Engraved / Etched', 'neon-visual-customizer' ); ?></option>
                                                <option value="burn"><?php esc_html_e( 'Burn / Scorch', 'neon-visual-customizer' ); ?></option>
                                            </select>
                                        </div>

                                        <!-- Material -->
                                        <div class="nvc-laser-material">
                                            <label><?php esc_html_e( 'Material', 'neon-visual-customizer' ); ?></label>
                                            <div class="nvc-material-grid">
                                                <button type="button" class="nvc-material-text-btn active" data-material="wood" title="<?php esc_attr_e( 'Wood', 'neon-visual-customizer' ); ?>">
                                                    <span class="nvc-material-icon">🪵</span>
                                                    <span class="nvc-material-name"><?php esc_html_e( 'Wood', 'neon-visual-customizer' ); ?></span>
                                                </button>
                                                <button type="button" class="nvc-material-text-btn" data-material="metal" title="<?php esc_attr_e( 'Metal', 'neon-visual-customizer' ); ?>">
                                                    <span class="nvc-material-icon">🔩</span>
                                                    <span class="nvc-material-name"><?php esc_html_e( 'Metal', 'neon-visual-customizer' ); ?></span>
                                                </button>
                                                <button type="button" class="nvc-material-text-btn" data-material="acrylic" title="<?php esc_attr_e( 'Acrylic', 'neon-visual-customizer' ); ?>">
                                                    <span class="nvc-material-icon">💎</span>
                                                    <span class="nvc-material-name"><?php esc_html_e( 'Acrylic', 'neon-visual-customizer' ); ?></span>
                                                </button>
                                                <button type="button" class="nvc-material-text-btn" data-material="leather" title="<?php esc_attr_e( 'Leather', 'neon-visual-customizer' ); ?>">
                                                    <span class="nvc-material-icon">🧳</span>
                                                    <span class="nvc-material-name"><?php esc_html_e( 'Leather', 'neon-visual-customizer' ); ?></span>
                                                </button>
                                                <button type="button" class="nvc-material-text-btn" data-material="glass" title="<?php esc_attr_e( 'Glass', 'neon-visual-customizer' ); ?>">
                                                    <span class="nvc-material-icon">🥃</span>
                                                    <span class="nvc-material-name"><?php esc_html_e( 'Glass', 'neon-visual-customizer' ); ?></span>
                                                </button>
                                                <button type="button" class="nvc-material-text-btn" data-material="plastic" title="<?php esc_attr_e( 'Plastic', 'neon-visual-customizer' ); ?>">
                                                    <span class="nvc-material-icon">🧴</span>
                                                    <span class="nvc-material-name"><?php esc_html_e( 'Plastic', 'neon-visual-customizer' ); ?></span>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Intensity -->
                                        <div class="nvc-laser-intensity">
                                            <label for="nvc-laser-text-intensity"><?php esc_html_e( 'Intensity', 'neon-visual-customizer' ); ?></label>
                                            <div class="nvc-slider-control">
                                                <span class="nvc-intensity-label"><?php esc_html_e( 'Light', 'neon-visual-customizer' ); ?></span>
                                                <input type="range" id="nvc-laser-text-intensity" min="0" max="100" value="50">
                                                <span class="nvc-intensity-label"><?php esc_html_e( 'Deep', 'neon-visual-customizer' ); ?></span>
                                            </div>
                                            <div class="nvc-intensity-value-wrap">
                                                <span class="nvc-slider-value"><span id="nvc-laser-text-intensity-value">50</span>%</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Colors Tab -->
                        <?php if ( ! empty( $features['colors'] ) ) : ?>
                            <div id="nvc-tab-colors" class="nvc-tab-pane">
                                <?php if ( ! empty( $features['neon_effects'] ) ) : ?>
                                    <div class="nvc-form-group">
                                        <label><?php esc_html_e( 'Neon Glow Color', 'neon-visual-customizer' ); ?></label>
                                        <div class="nvc-color-grid" id="nvc-glow-colors">
                                            <?php foreach ( $colors as $color ) : ?>
                                                <button type="button"
                                                        class="nvc-color-swatch <?php echo ( $color === ( $defaults['glow_color'] ?? '#ff0080' ) ) ? 'active' : ''; ?>"
                                                        data-color="<?php echo esc_attr( $color ); ?>"
                                                        style="background-color: <?php echo esc_attr( $color ); ?>; box-shadow: 0 0 10px <?php echo esc_attr( $color ); ?>;">
                                                    <span class="nvc-color-check">
                                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                                                            <polyline points="20,6 9,17 4,12"></polyline>
                                                        </svg>
                                                    </span>
                                                </button>
                                            <?php endforeach; ?>
                                        </div>
                                        <input type="hidden" id="nvc-glow-color" value="<?php echo esc_attr( $defaults['glow_color'] ?? '#ff0080' ); ?>">
                                    </div>

                                    <div class="nvc-form-group">
                                        <label for="nvc-glow-strength"><?php esc_html_e( 'Glow Intensity', 'neon-visual-customizer' ); ?></label>
                                        <div class="nvc-slider-control">
                                            <input type="range" id="nvc-glow-strength" min="5" max="40" value="<?php echo esc_attr( $defaults['glow_strength'] ?? 20 ); ?>">
                                            <span class="nvc-slider-value"><span id="nvc-glow-strength-value"><?php echo esc_html( $defaults['glow_strength'] ?? 20 ); ?></span></span>
                                        </div>
                                    </div>

                                    <div class="nvc-form-group">
                                        <label><?php esc_html_e( 'Tube Color', 'neon-visual-customizer' ); ?></label>
                                        <div class="nvc-color-grid nvc-tube-colors" id="nvc-tube-colors">
                                            <button type="button" class="nvc-color-swatch active" data-color="#ffffff" style="background-color: #ffffff;">
                                                <span class="nvc-color-check">
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#333" stroke-width="3">
                                                        <polyline points="20,6 9,17 4,12"></polyline>
                                                    </svg>
                                                </span>
                                            </button>
                                            <button type="button" class="nvc-color-swatch" data-color="#f5f5f5" style="background-color: #f5f5f5;">
                                                <span class="nvc-color-check">
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#333" stroke-width="3">
                                                        <polyline points="20,6 9,17 4,12"></polyline>
                                                    </svg>
                                                </span>
                                            </button>
                                            <button type="button" class="nvc-color-swatch" data-color="transparent" style="background: linear-gradient(45deg, #ccc 25%, transparent 25%), linear-gradient(-45deg, #ccc 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #ccc 75%), linear-gradient(-45deg, transparent 75%, #ccc 75%); background-size: 10px 10px;">
                                                <span class="nvc-color-check">
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#333" stroke-width="3">
                                                        <polyline points="20,6 9,17 4,12"></polyline>
                                                    </svg>
                                                </span>
                                            </button>
                                        </div>
                                        <input type="hidden" id="nvc-tube-color" value="<?php echo esc_attr( $defaults['tube_color'] ?? '#ffffff' ); ?>">
                                    </div>
                                <?php else : ?>
                                    <div class="nvc-form-group">
                                        <label><?php esc_html_e( 'Text Color', 'neon-visual-customizer' ); ?></label>
                                        <div class="nvc-color-grid" id="nvc-text-colors">
                                            <?php
                                            $first_color = true;
                                            $default_text_color = $defaults['text_color'] ?? '';
                                            $has_active = in_array( $default_text_color, $colors, true );
                                            foreach ( $colors as $color ) :
                                                $is_active = ( $has_active && $color === $default_text_color ) || ( ! $has_active && $first_color );
                                            ?>
                                                <button type="button"
                                                        class="nvc-color-swatch <?php echo $is_active ? 'active' : ''; ?>"
                                                        data-color="<?php echo esc_attr( $color ); ?>"
                                                        style="background-color: <?php echo esc_attr( $color ); ?>;">
                                                    <span class="nvc-color-check">
                                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                                                            <polyline points="20,6 9,17 4,12"></polyline>
                                                        </svg>
                                                    </span>
                                                </button>
                                            <?php
                                            $first_color = false;
                                            endforeach;
                                            ?>
                                        </div>
                                        <input type="hidden" id="nvc-text-color" value="<?php echo esc_attr( ! empty( $colors ) ? $colors[0] : '#000000' ); ?>">
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Image Upload Tab -->
                        <?php if ( ! empty( $features['image_upload'] ) ) : ?>
                            <div id="nvc-tab-image" class="nvc-tab-pane">
                                <div class="nvc-form-group">
                                    <label><?php esc_html_e( 'Upload Your Image', 'neon-visual-customizer' ); ?></label>
                                    <div class="nvc-upload-area" id="nvc-upload-area">
                                        <input type="file" id="nvc-image-upload" accept="image/*" style="display: none;">
                                        <div class="nvc-upload-placeholder">
                                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                <polyline points="17,8 12,3 7,8"></polyline>
                                                <line x1="12" y1="3" x2="12" y2="15"></line>
                                            </svg>
                                            <p><?php esc_html_e( 'Drag & drop or click to upload', 'neon-visual-customizer' ); ?></p>
                                            <span class="nvc-upload-formats">
                                                <?php
                                                $allowed_formats = get_option( 'nvc_allowed_formats', array( 'jpg', 'jpeg', 'png', 'svg' ) );
                                                printf(
                                                    /* translators: %s: allowed file formats */
                                                    esc_html__( 'Formats: %s', 'neon-visual-customizer' ),
                                                    esc_html( strtoupper( implode( ', ', $allowed_formats ) ) )
                                                );
                                                ?>
                                            </span>
                                        </div>
                                        <div class="nvc-upload-preview" style="display: none;">
                                            <img id="nvc-uploaded-image-preview" src="" alt="">
                                            <button type="button" class="nvc-remove-upload" id="nvc-remove-upload">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                                </svg>
                                            </button>
                                        </div>
                                        <div class="nvc-upload-progress" style="display: none;">
                                            <div class="nvc-progress-bar">
                                                <div class="nvc-progress-fill"></div>
                                            </div>
                                            <span><?php esc_html_e( 'Uploading...', 'neon-visual-customizer' ); ?></span>
                                        </div>
                                    </div>
                                    <input type="hidden" id="nvc-uploaded-image-url" value="">
                                </div>

                                <div class="nvc-form-group nvc-image-position" style="display: none;">
                                    <label><?php esc_html_e( 'Image Position', 'neon-visual-customizer' ); ?></label>
                                    <div class="nvc-drag-hint">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <polyline points="5,9 2,12 5,15"></polyline>
                                            <polyline points="9,5 12,2 15,5"></polyline>
                                            <polyline points="15,19 12,22 9,19"></polyline>
                                            <polyline points="19,9 22,12 19,15"></polyline>
                                            <line x1="2" y1="12" x2="22" y2="12"></line>
                                            <line x1="12" y1="2" x2="12" y2="22"></line>
                                        </svg>
                                        <span><?php esc_html_e( 'Drag image on preview to position manually', 'neon-visual-customizer' ); ?></span>
                                    </div>
                                    <div class="nvc-position-presets">
                                        <span class="nvc-preset-label"><?php esc_html_e( 'Quick Position:', 'neon-visual-customizer' ); ?></span>
                                        <div class="nvc-position-controls">
                                            <button type="button" class="nvc-position-btn" data-position="top"><?php esc_html_e( 'Top', 'neon-visual-customizer' ); ?></button>
                                            <button type="button" class="nvc-position-btn active" data-position="center"><?php esc_html_e( 'Center', 'neon-visual-customizer' ); ?></button>
                                            <button type="button" class="nvc-position-btn" data-position="bottom"><?php esc_html_e( 'Bottom', 'neon-visual-customizer' ); ?></button>
                                        </div>
                                    </div>
                                    <div class="nvc-position-coords-wrap">
                                        <span class="nvc-position-coords"></span>
                                    </div>
                                </div>

                                <div class="nvc-form-group nvc-image-scale" style="display: none;">
                                    <label for="nvc-image-scale"><?php esc_html_e( 'Image Size', 'neon-visual-customizer' ); ?></label>
                                    <div class="nvc-slider-control">
                                        <input type="range" id="nvc-image-scale" min="20" max="100" value="50">
                                        <span class="nvc-slider-value"><span id="nvc-image-scale-value">50</span>%</span>
                                    </div>
                                </div>

                                <!-- Image Rotation Controls -->
                                <div class="nvc-form-group nvc-image-rotation" style="display: none;">
                                    <label><?php esc_html_e( 'Rotation', 'neon-visual-customizer' ); ?></label>
                                    <div class="nvc-rotation-controls">
                                        <div class="nvc-rotation-presets">
                                            <button type="button" class="nvc-rotation-preset active" data-angle="0">0°</button>
                                            <button type="button" class="nvc-rotation-preset" data-angle="90">90°</button>
                                            <button type="button" class="nvc-rotation-preset" data-angle="180">180°</button>
                                            <button type="button" class="nvc-rotation-preset" data-angle="270">270°</button>
                                        </div>
                                        <div class="nvc-slider-control">
                                            <input type="range" id="nvc-image-rotation" min="0" max="360" value="0">
                                            <span class="nvc-slider-value"><span id="nvc-rotation-value">0</span>°</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Image Flip Controls -->
                                <div class="nvc-form-group nvc-image-flip" style="display: none;">
                                    <label><?php esc_html_e( 'Flip', 'neon-visual-customizer' ); ?></label>
                                    <div class="nvc-flip-controls">
                                        <button type="button" id="nvc-flip-horizontal" class="nvc-flip-btn" title="<?php esc_attr_e( 'Flip Horizontal', 'neon-visual-customizer' ); ?>">
                                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M12 3v18"></path>
                                                <polyline points="16 7 21 12 16 17"></polyline>
                                                <polyline points="8 7 3 12 8 17"></polyline>
                                            </svg>
                                            <span><?php esc_html_e( 'Horizontal', 'neon-visual-customizer' ); ?></span>
                                        </button>
                                        <button type="button" id="nvc-flip-vertical" class="nvc-flip-btn" title="<?php esc_attr_e( 'Flip Vertical', 'neon-visual-customizer' ); ?>">
                                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M3 12h18"></path>
                                                <polyline points="7 8 12 3 17 8"></polyline>
                                                <polyline points="7 16 12 21 17 16"></polyline>
                                            </svg>
                                            <span><?php esc_html_e( 'Vertical', 'neon-visual-customizer' ); ?></span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Image Crop Tool -->
                                <div class="nvc-form-group nvc-image-crop" style="display: none;">
                                    <label><?php esc_html_e( 'Crop', 'neon-visual-customizer' ); ?></label>
                                    <div class="nvc-crop-controls">
                                        <div class="nvc-crop-inactive">
                                            <button type="button" id="nvc-crop-start" class="nvc-crop-btn">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M6.13 1L6 16a2 2 0 0 0 2 2h15"></path>
                                                    <path d="M1 6.13L16 6a2 2 0 0 1 2 2v15"></path>
                                                </svg>
                                                <?php esc_html_e( 'Enter Crop Mode', 'neon-visual-customizer' ); ?>
                                            </button>
                                        </div>
                                        <div class="nvc-crop-active" style="display: none;">
                                            <p class="nvc-crop-hint"><?php esc_html_e( 'Drag the corners to adjust crop area', 'neon-visual-customizer' ); ?></p>
                                            <div class="nvc-crop-actions">
                                                <button type="button" id="nvc-crop-apply" class="nvc-btn-success">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <polyline points="20 6 9 17 4 12"></polyline>
                                                    </svg>
                                                    <?php esc_html_e( 'Apply', 'neon-visual-customizer' ); ?>
                                                </button>
                                                <button type="button" id="nvc-crop-cancel" class="nvc-btn-cancel">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <line x1="18" y1="6" x2="6" y2="18"></line>
                                                        <line x1="6" y1="6" x2="18" y2="18"></line>
                                                    </svg>
                                                    <?php esc_html_e( 'Cancel', 'neon-visual-customizer' ); ?>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Laser Print Effect -->
                                <div class="nvc-form-group nvc-laser-effect" style="display: none;">
                                    <label><?php esc_html_e( 'Laser Print Effect', 'neon-visual-customizer' ); ?></label>

                                    <div class="nvc-laser-toggle">
                                        <label class="nvc-switch">
                                            <input type="checkbox" id="nvc-laser-enabled">
                                            <span class="nvc-switch-slider"></span>
                                        </label>
                                        <span class="nvc-switch-label"><?php esc_html_e( 'Enable Laser Effect', 'neon-visual-customizer' ); ?></span>
                                    </div>

                                    <div class="nvc-laser-options" style="display: none;">
                                        <!-- Effect Style -->
                                        <div class="nvc-laser-style">
                                            <label for="nvc-laser-style"><?php esc_html_e( 'Effect Style', 'neon-visual-customizer' ); ?></label>
                                            <select id="nvc-laser-style">
                                                <option value="engraved"><?php esc_html_e( 'Engraved / Etched', 'neon-visual-customizer' ); ?></option>
                                                <option value="burn"><?php esc_html_e( 'Burn / Scorch', 'neon-visual-customizer' ); ?></option>
                                            </select>
                                        </div>

                                        <!-- Material -->
                                        <div class="nvc-laser-material">
                                            <label><?php esc_html_e( 'Material', 'neon-visual-customizer' ); ?></label>
                                            <div class="nvc-material-grid">
                                                <button type="button" class="nvc-material-btn active" data-material="wood" title="<?php esc_attr_e( 'Wood', 'neon-visual-customizer' ); ?>">
                                                    <span class="nvc-material-icon">🪵</span>
                                                    <span class="nvc-material-name"><?php esc_html_e( 'Wood', 'neon-visual-customizer' ); ?></span>
                                                </button>
                                                <button type="button" class="nvc-material-btn" data-material="metal" title="<?php esc_attr_e( 'Metal', 'neon-visual-customizer' ); ?>">
                                                    <span class="nvc-material-icon">🔩</span>
                                                    <span class="nvc-material-name"><?php esc_html_e( 'Metal', 'neon-visual-customizer' ); ?></span>
                                                </button>
                                                <button type="button" class="nvc-material-btn" data-material="acrylic" title="<?php esc_attr_e( 'Acrylic', 'neon-visual-customizer' ); ?>">
                                                    <span class="nvc-material-icon">💎</span>
                                                    <span class="nvc-material-name"><?php esc_html_e( 'Acrylic', 'neon-visual-customizer' ); ?></span>
                                                </button>
                                                <button type="button" class="nvc-material-btn" data-material="leather" title="<?php esc_attr_e( 'Leather', 'neon-visual-customizer' ); ?>">
                                                    <span class="nvc-material-icon">🧳</span>
                                                    <span class="nvc-material-name"><?php esc_html_e( 'Leather', 'neon-visual-customizer' ); ?></span>
                                                </button>
                                                <button type="button" class="nvc-material-btn" data-material="glass" title="<?php esc_attr_e( 'Glass', 'neon-visual-customizer' ); ?>">
                                                    <span class="nvc-material-icon">🥃</span>
                                                    <span class="nvc-material-name"><?php esc_html_e( 'Glass', 'neon-visual-customizer' ); ?></span>
                                                </button>
                                                <button type="button" class="nvc-material-btn" data-material="plastic" title="<?php esc_attr_e( 'Plastic', 'neon-visual-customizer' ); ?>">
                                                    <span class="nvc-material-icon">🧴</span>
                                                    <span class="nvc-material-name"><?php esc_html_e( 'Plastic', 'neon-visual-customizer' ); ?></span>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Intensity -->
                                        <div class="nvc-laser-intensity">
                                            <label for="nvc-laser-intensity"><?php esc_html_e( 'Intensity', 'neon-visual-customizer' ); ?></label>
                                            <div class="nvc-slider-control">
                                                <span class="nvc-intensity-label"><?php esc_html_e( 'Light', 'neon-visual-customizer' ); ?></span>
                                                <input type="range" id="nvc-laser-intensity" min="0" max="100" value="50">
                                                <span class="nvc-intensity-label"><?php esc_html_e( 'Deep', 'neon-visual-customizer' ); ?></span>
                                            </div>
                                            <div class="nvc-intensity-value-wrap">
                                                <span class="nvc-slider-value"><span id="nvc-laser-intensity-value">50</span>%</span>
                                            </div>
                                        </div>

                                        <!-- Apply to Text Toggle -->
                                        <div class="nvc-laser-apply-text">
                                            <label class="nvc-checkbox-label">
                                                <input type="checkbox" id="nvc-laser-apply-text" checked>
                                                <span><?php esc_html_e( 'Apply effect to text as well', 'neon-visual-customizer' ); ?></span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Size Tab -->
                        <?php if ( ! empty( $features['size'] ) && ! empty( $sizes ) ) : ?>
                            <div id="nvc-tab-size" class="nvc-tab-pane">
                                <div class="nvc-form-group">
                                    <label><?php esc_html_e( 'Select Size', 'neon-visual-customizer' ); ?></label>
                                    <div class="nvc-size-options">
                                        <?php
                                        $first = true;
                                        foreach ( $sizes as $size_key => $size_data ) :
                                        ?>
                                            <label class="nvc-size-option <?php echo $first ? 'active' : ''; ?>">
                                                <input type="radio" name="nvc_size" value="<?php echo esc_attr( $size_key ); ?>" <?php checked( $first ); ?>>
                                                <span class="nvc-size-label"><?php echo esc_html( $size_data['label'] ); ?></span>
                                                <?php if ( isset( $size_data['multiplier'] ) && $size_data['multiplier'] != 1 ) : ?>
                                                    <span class="nvc-size-multiplier">
                                                        <?php
                                                        if ( $size_data['multiplier'] > 1 ) {
                                                            echo '+' . ( ( $size_data['multiplier'] - 1 ) * 100 ) . '%';
                                                        }
                                                        ?>
                                                    </span>
                                                <?php endif; ?>
                                            </label>
                                        <?php
                                        $first = false;
                                        endforeach;
                                        ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Layers Tab -->
                        <div id="nvc-tab-layers" class="nvc-tab-pane">
                            <div class="nvc-form-group">
                                <label><?php esc_html_e( 'Layer Management', 'neon-visual-customizer' ); ?></label>
                                <p class="nvc-layers-hint"><?php esc_html_e( 'Drag layers to reorder. Top layer appears in front.', 'neon-visual-customizer' ); ?></p>
                                <div id="nvc-layers-list" class="nvc-layers-list">
                                    <!-- Layers will be dynamically populated -->
                                    <div class="nvc-layers-empty"><?php esc_html_e( 'No layers yet. Add text or upload an image.', 'neon-visual-customizer' ); ?></div>
                                </div>
                            </div>
                            <div class="nvc-form-group nvc-layers-actions">
                                <button type="button" id="nvc-add-text-layer-btn" class="nvc-btn-secondary">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <line x1="12" y1="5" x2="12" y2="19"></line>
                                        <line x1="5" y1="12" x2="19" y2="12"></line>
                                    </svg>
                                    <?php esc_html_e( 'Add Text Layer', 'neon-visual-customizer' ); ?>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="nvc-modal-footer">
            <div class="nvc-price-display">
                <span class="nvc-price-label"><?php esc_html_e( 'Total Price:', 'neon-visual-customizer' ); ?></span>
                <span class="nvc-price-value" id="nvc-total-price"><?php echo wp_kses_post( wc_price( $product->get_price() ) ); ?></span>
            </div>

            <div class="nvc-quantity-control">
                <label for="nvc-quantity"><?php esc_html_e( 'Qty:', 'neon-visual-customizer' ); ?></label>
                <div class="nvc-qty-wrapper">
                    <button type="button" class="nvc-qty-btn nvc-qty-minus">-</button>
                    <input type="number" id="nvc-quantity" value="1" min="1" max="99">
                    <button type="button" class="nvc-qty-btn nvc-qty-plus">+</button>
                </div>
            </div>

            <button type="button" class="nvc-reset-btn button" id="nvc-reset-customizer" onclick="if(window.NVCCustomizer && typeof window.NVCCustomizer.resetCustomizer === 'function'){ window.NVCCustomizer.resetCustomizer(); }" title="<?php esc_attr_e( 'Reset all customizations', 'neon-visual-customizer' ); ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path>
                    <path d="M3 3v5h5"></path>
                </svg>
                <span><?php esc_html_e( 'Reset', 'neon-visual-customizer' ); ?></span>
            </button>

            <button type="button" class="nvc-add-to-cart button alt" id="nvc-add-to-cart">
                <span class="nvc-btn-text"><?php esc_html_e( 'Add to Cart', 'neon-visual-customizer' ); ?></span>
                <span class="nvc-btn-loading" style="display: none;">
                    <span class="nvc-spinner-small"></span>
                    <?php esc_html_e( 'Adding...', 'neon-visual-customizer' ); ?>
                </span>
            </button>
        </div>

        <!-- Success message -->
        <div class="nvc-success-message" id="nvc-success-message" style="display: none;">
            <div class="nvc-success-icon">
                <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22,4 12,14.01 9,11.01"></polyline>
                </svg>
            </div>
            <h3><?php esc_html_e( 'Added to Cart!', 'neon-visual-customizer' ); ?></h3>
            <p><?php esc_html_e( 'Your customized product has been added to the cart.', 'neon-visual-customizer' ); ?></p>
            <p class="nvc-auto-close-msg"><?php esc_html_e( 'This window will close automatically...', 'neon-visual-customizer' ); ?></p>
            <div class="nvc-success-actions">
                <a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="button"><?php esc_html_e( 'View Cart', 'neon-visual-customizer' ); ?></a>
                <button type="button" class="button alt nvc-continue-shopping"><?php esc_html_e( 'Continue Shopping', 'neon-visual-customizer' ); ?></button>
            </div>
        </div>
    </div>
</div>

<!-- SVG Filters for Neon Effects -->
<svg class="nvc-svg-filters" style="position: absolute; width: 0; height: 0;">
    <defs>
        <filter id="nvc-neon-glow" x="-50%" y="-50%" width="200%" height="200%">
            <feGaussianBlur in="SourceGraphic" stdDeviation="4" result="blur1"/>
            <feGaussianBlur in="SourceGraphic" stdDeviation="8" result="blur2"/>
            <feGaussianBlur in="SourceGraphic" stdDeviation="12" result="blur3"/>
            <feMerge>
                <feMergeNode in="blur3"/>
                <feMergeNode in="blur2"/>
                <feMergeNode in="blur1"/>
                <feMergeNode in="SourceGraphic"/>
            </feMerge>
        </filter>
    </defs>
</svg>
