/**
 * Neon Visual Customizer - Main Customizer App
 *
 * @package Neon_Visual_Customizer
 * @since   2.0.0
 */

(function($) {
    'use strict';

    /**
     * Main Customizer Module
     */
    window.NVCCustomizer = {
        /**
         * Configuration
         */
        config: {},

        /**
         * Current design state
         */
        design: {
            text: '',
            font: '',
            fontSize: 48,
            color: '#ff0080',
            glowColor: '#ff0080',
            glowStrength: 20,
            tubeColor: '#ffffff',
            size: '',
            uploadedImage: '',
            imagePosition: 'center',
            imageManualPosition: null,
            imageScale: 50,
            imageRotation: 0,
            imageFlipX: false,
            imageFlipY: false,
            imageCrop: null,
            animation: 'static',
            textManualPosition: null,
            // Text enhancements
            textAlign: 'center',
            letterSpacing: 0,
            textCurve: 0,
            textLayers: [],
            // Design zones
            activeZone: 'front',
            zones: {
                front: null,
                back: null,
                left: null,
                right: null,
                sleeves: null
            },
            // Laser print effect
            laserEffect: {
                enabled: false,
                style: 'engraved',
                material: 'wood',
                intensity: 50,
                applyToText: true
            }
        },

        /**
         * Canvas engine instance
         */
        canvasEngine: null,

        /**
         * Neon effects instance
         */
        neonEffects: null,

        /**
         * Initialize the customizer
         */
        init: function() {
            // Store config from WordPress
            this.config = window.nvcConfig || {};

            // Set default design values
            if (this.config.fonts && this.config.fonts.length > 0) {
                this.design.font = this.config.fonts[0];
            }
            if (this.config.colors && this.config.colors.length > 0) {
                this.design.glowColor = this.config.colors[0];
                this.design.color = this.config.colors[0];
            }
            if (this.config.sizes) {
                const sizeKeys = Object.keys(this.config.sizes);
                if (sizeKeys.length > 0) {
                    this.design.size = sizeKeys[0];
                }
            }

            // Bind events
            this.bindEvents();

            // Load fonts
            this.loadFonts();
        },

        /**
         * Bind UI events
         */
        bindEvents: function() {
            const self = this;

            // Open modal
            $(document).on('click', '.nvc-open-customizer', function(e) {
                e.preventDefault();
                self.openModal();
            });

            // Close modal
            $(document).on('click', '.nvc-modal-close, .nvc-modal-overlay', function() {
                self.closeModal();
            });

            // Continue shopping
            $(document).on('click', '.nvc-continue-shopping', function() {
                self.closeModal();
            });

            // Tab switching
            $(document).on('click', '.nvc-tab', function() {
                self.switchTab($(this).data('tab'));
            });

            // Text input
            $(document).on('input', '#nvc-text-input', function() {
                self.design.text = $(this).val();
                self.updateCharCount();
                self.updatePreview();
                self.calculatePrice();
            });

            // Font selection
            $(document).on('change', '#nvc-font-select', function() {
                self.design.font = $(this).val();
                self.updatePreview();
            });

            // Font size slider
            $(document).on('input', '#nvc-font-size', function() {
                self.design.fontSize = parseInt($(this).val());
                $('#nvc-font-size-value').text(self.design.fontSize);
                self.updatePreview();
            });

            // Glow color selection
            $(document).on('click', '#nvc-glow-colors .nvc-color-swatch', function() {
                $('#nvc-glow-colors .nvc-color-swatch').removeClass('active');
                $(this).addClass('active');
                self.design.glowColor = $(this).data('color');
                $('#nvc-glow-color').val(self.design.glowColor);
                self.updatePreview();
            });

            // Text color selection (for non-neon products)
            $(document).on('click', '#nvc-text-colors .nvc-color-swatch', function() {
                $('#nvc-text-colors .nvc-color-swatch').removeClass('active');
                $(this).addClass('active');
                self.design.color = $(this).data('color');
                $('#nvc-text-color').val(self.design.color);
                self.updatePreview();
            });

            // Tube color selection
            $(document).on('click', '#nvc-tube-colors .nvc-color-swatch', function() {
                $('#nvc-tube-colors .nvc-color-swatch').removeClass('active');
                $(this).addClass('active');
                self.design.tubeColor = $(this).data('color');
                $('#nvc-tube-color').val(self.design.tubeColor);
                self.updatePreview();
            });

            // Glow strength slider
            $(document).on('input', '#nvc-glow-strength', function() {
                self.design.glowStrength = parseInt($(this).val());
                $('#nvc-glow-strength-value').text(self.design.glowStrength);
                self.updatePreview();
            });

            // Animation selection
            $(document).on('change', '#nvc-animation-select', function() {
                self.design.animation = $(this).val();
                self.updateAnimation();
            });

            // Size selection - handle both change event and click on label
            $(document).on('change', 'input[name="nvc_size"]', function() {
                self.design.size = $(this).val();
                $('.nvc-size-option').removeClass('active');
                $(this).closest('.nvc-size-option').addClass('active');
                self.updateCanvasSize();
                self.updatePreview();
                self.calculatePrice();
            });

            // Backup click handler for size options (fixes hidden input issue in some browsers)
            $(document).on('click', '.nvc-size-option', function(e) {
                const radio = $(this).find('input[name="nvc_size"]');
                if (radio.length && !radio.prop('checked')) {
                    radio.prop('checked', true).trigger('change');
                }
            });

            // Image upload area click
            $(document).on('click', '#nvc-upload-area', function(e) {
                if (!$(e.target).closest('.nvc-remove-upload').length) {
                    $('#nvc-image-upload').click();
                }
            });

            // Image file selection
            $(document).on('change', '#nvc-image-upload', function(e) {
                const file = e.target.files[0];
                if (file) {
                    self.uploadImage(file);
                }
            });

            // Drag and drop
            $('#nvc-upload-area').on('dragover dragenter', function(e) {
                e.preventDefault();
                $(this).addClass('dragover');
            }).on('dragleave drop', function(e) {
                e.preventDefault();
                $(this).removeClass('dragover');
            }).on('drop', function(e) {
                const file = e.originalEvent.dataTransfer.files[0];
                if (file) {
                    self.uploadImage(file);
                }
            });

            // Remove uploaded image
            $(document).on('click', '#nvc-remove-upload', function(e) {
                e.stopPropagation();
                self.removeUploadedImage();
            });

            // Image position preset buttons
            $(document).on('click', '.nvc-position-btn', function() {
                $('.nvc-position-btn').removeClass('active');
                $(this).addClass('active');
                self.design.imagePosition = $(this).data('position');
                // Reset manual position when using preset
                self.design.imageManualPosition = null;
                self.updatePreview();
            });

            // Image scale slider
            $(document).on('input', '#nvc-image-scale', function() {
                self.design.imageScale = parseInt($(this).val());
                $('#nvc-image-scale-value').text(self.design.imageScale);
                self.updatePreview();
            });

            // Reset text position button
            $(document).on('click', '#nvc-reset-text-btn', function() {
                self.design.textManualPosition = null;
                $('.nvc-text-position-coords').text('');
                self.updatePreview();
            });

            // ========================================
            // Image Rotation Controls
            // ========================================

            // Rotation slider
            $(document).on('input', '#nvc-image-rotation', function() {
                self.design.imageRotation = parseInt($(this).val());
                $('#nvc-rotation-value').text(self.design.imageRotation + '°');
                if (self.canvasEngine) {
                    self.canvasEngine.setImageRotation(self.design.imageRotation);
                }
            });

            // Rotation preset buttons
            $(document).on('click', '.nvc-rotation-preset', function() {
                const angle = parseInt($(this).data('angle'));
                self.design.imageRotation = angle;
                $('#nvc-image-rotation').val(angle);
                $('#nvc-rotation-value').text(angle + '°');
                $('.nvc-rotation-preset').removeClass('active');
                $(this).addClass('active');
                if (self.canvasEngine) {
                    self.canvasEngine.setImageRotation(angle);
                }
            });

            // ========================================
            // Image Flip Controls
            // ========================================

            // Flip horizontal
            $(document).on('click', '#nvc-flip-horizontal', function() {
                self.design.imageFlipX = !self.design.imageFlipX;
                $(this).toggleClass('active', self.design.imageFlipX);
                if (self.canvasEngine) {
                    self.canvasEngine.flipImageHorizontal();
                }
            });

            // Flip vertical
            $(document).on('click', '#nvc-flip-vertical', function() {
                self.design.imageFlipY = !self.design.imageFlipY;
                $(this).toggleClass('active', self.design.imageFlipY);
                if (self.canvasEngine) {
                    self.canvasEngine.flipImageVertical();
                }
            });

            // ========================================
            // Crop Tool Controls
            // ========================================

            // Enter crop mode
            $(document).on('click', '#nvc-crop-start', function() {
                if (self.canvasEngine && self.canvasEngine.enterCropMode()) {
                    $('.nvc-crop-inactive').hide();
                    $('.nvc-crop-active').show();
                }
            });

            // Apply crop
            $(document).on('click', '#nvc-crop-apply', function() {
                if (self.canvasEngine && self.canvasEngine.applyCrop()) {
                    $('.nvc-crop-active').hide();
                    $('.nvc-crop-inactive').show();
                }
            });

            // Cancel crop
            $(document).on('click', '#nvc-crop-cancel', function() {
                if (self.canvasEngine) {
                    self.canvasEngine.cancelCrop();
                    $('.nvc-crop-active').hide();
                    $('.nvc-crop-inactive').show();
                }
            });

            // ========================================
            // Undo/Redo Controls
            // ========================================

            // Undo button
            $(document).on('click', '#nvc-undo-btn', function() {
                if (self.canvasEngine) {
                    self.canvasEngine.undo();
                }
            });

            // Redo button
            $(document).on('click', '#nvc-redo-btn', function() {
                if (self.canvasEngine) {
                    self.canvasEngine.redo();
                }
            });

            // History change event - update button states
            $(document).on('nvc:historyChange', function(e, data) {
                $('#nvc-undo-btn').prop('disabled', !data.canUndo);
                $('#nvc-redo-btn').prop('disabled', !data.canRedo);
            });

            // Keyboard shortcuts for undo/redo
            $(document).on('keydown', function(e) {
                if (!$('#nvc-customizer-modal').is(':visible')) return;

                // Ctrl+Z = Undo
                if (e.ctrlKey && e.key === 'z' && !e.shiftKey) {
                    e.preventDefault();
                    if (self.canvasEngine) {
                        self.canvasEngine.undo();
                    }
                }
                // Ctrl+Shift+Z or Ctrl+Y = Redo
                if ((e.ctrlKey && e.shiftKey && e.key === 'z') || (e.ctrlKey && e.key === 'y')) {
                    e.preventDefault();
                    if (self.canvasEngine) {
                        self.canvasEngine.redo();
                    }
                }
            });

            // ========================================
            // Design Zone Controls
            // ========================================

            // Zone tab switching
            $(document).on('click', '.nvc-zone-tab', function() {
                const zoneName = $(this).data('zone');
                $('.nvc-zone-tab').removeClass('active');
                $(this).addClass('active');

                if (self.canvasEngine) {
                    self.canvasEngine.switchZone(zoneName);
                    self.design.activeZone = zoneName;
                }
            });

            // Toggle safe zone visualization
            $(document).on('change', '#nvc-show-safe-zone', function() {
                if (self.canvasEngine) {
                    if ($(this).is(':checked')) {
                        self.canvasEngine.showSafeZone(20);
                    } else {
                        self.canvasEngine.hideSafeZone();
                    }
                }
            });

            // Toggle bleed area visualization
            $(document).on('change', '#nvc-show-bleed', function() {
                if (self.canvasEngine) {
                    if ($(this).is(':checked')) {
                        self.canvasEngine.showBleedArea(10);
                    } else {
                        self.canvasEngine.hideBleedArea();
                    }
                }
            });

            // ========================================
            // Text Enhancement Controls
            // ========================================

            // Text alignment
            $(document).on('click', '.nvc-text-align-btn', function() {
                const align = $(this).data('align');
                $('.nvc-text-align-btn').removeClass('active');
                $(this).addClass('active');
                self.design.textAlign = align;
                if (self.canvasEngine) {
                    self.canvasEngine.setTextAlignment(align);
                }
            });

            // Letter spacing slider
            $(document).on('input', '#nvc-letter-spacing', function() {
                const spacing = parseInt($(this).val());
                self.design.letterSpacing = spacing;
                $('#nvc-letter-spacing-value').text(spacing);
                if (self.canvasEngine) {
                    self.canvasEngine.setLetterSpacing(spacing);
                }
            });

            // Text curve slider
            $(document).on('input', '#nvc-text-curve', function() {
                const curve = parseInt($(this).val());
                self.design.textCurve = curve;
                $('#nvc-text-curve-value').text(curve);
                if (self.canvasEngine) {
                    self.canvasEngine.setCurvedText(curve);
                }
            });

            // Add new text layer
            $(document).on('click', '#nvc-add-text-layer', function() {
                if (self.canvasEngine) {
                    self.canvasEngine.addTextLayer({
                        text: 'New Text',
                        font: self.design.font,
                        fontSize: self.design.fontSize,
                        color: self.design.color
                    });
                    self.updateLayersPanel();
                }
            });

            // ========================================
            // 3D View Controls
            // ========================================

            // 3D view switcher buttons
            $(document).on('click', '.nvc-3d-view-btn', function() {
                const view = $(this).data('view');
                $('.nvc-3d-view-btn').removeClass('active');
                $(this).addClass('active');
                if (window.NVCThreePreview) {
                    window.NVCThreePreview.setView(view);
                }
            });

            // Auto-rotate toggle
            $(document).on('change', '#nvc-3d-auto-rotate', function() {
                if (window.NVCThreePreview) {
                    window.NVCThreePreview.setAutoRotate($(this).is(':checked'));
                }
            });

            // Reset 3D view
            $(document).on('click', '#nvc-3d-reset-view', function() {
                if (window.NVCThreePreview) {
                    window.NVCThreePreview.resetView();
                }
            });

            // Add text layer from Layers tab button
            $(document).on('click', '#nvc-add-text-layer-btn', function() {
                if (self.canvasEngine) {
                    self.canvasEngine.addTextLayer({
                        text: 'New Text',
                        font: self.design.font || 'Pacifico',
                        fontSize: self.design.fontSize || 48,
                        color: self.design.color || '#ffffff'
                    });
                    self.updateLayersPanel();
                }
            });

            // Preview toggle (2D/3D)
            $(document).on('click', '.nvc-preview-btn', function() {
                const mode = $(this).data('preview');
                self.switchPreviewMode(mode);
            });

            // Quantity buttons
            $(document).on('click', '.nvc-qty-minus', function() {
                const input = $('#nvc-quantity');
                const val = parseInt(input.val()) || 1;
                if (val > 1) {
                    input.val(val - 1);
                }
            });

            $(document).on('click', '.nvc-qty-plus', function() {
                const input = $('#nvc-quantity');
                const val = parseInt(input.val()) || 1;
                if (val < 99) {
                    input.val(val + 1);
                }
            });

            // Add to cart
            $(document).on('click', '#nvc-add-to-cart', function() {
                self.addToCart();
            });

            // ========================================
            // Reset Customizer
            // ========================================

            // Reset button click
            $(document).on('click', '#nvc-reset-customizer', function(e) {
                e.preventDefault();
                e.stopPropagation();
                self.resetCustomizer();
            });

            // ========================================
            // Laser Print Effect Controls
            // ========================================

            // Laser effect enable/disable toggle
            $(document).on('change', '#nvc-laser-enabled', function() {
                const enabled = $(this).is(':checked');
                self.design.laserEffect.enabled = enabled;

                // Show/hide laser options
                if (enabled) {
                    $('.nvc-laser-options').slideDown(200);
                } else {
                    $('.nvc-laser-options').slideUp(200);
                }

                if (self.canvasEngine) {
                    self.canvasEngine.setLaserEnabled(enabled);
                }
            });

            // Laser effect style
            $(document).on('change', '#nvc-laser-style', function() {
                const style = $(this).val();
                self.design.laserEffect.style = style;
                if (self.canvasEngine) {
                    self.canvasEngine.setLaserStyle(style);
                }
            });

            // Laser effect material
            $(document).on('click', '.nvc-material-btn', function() {
                const material = $(this).data('material');
                $('.nvc-material-btn').removeClass('active');
                $(this).addClass('active');
                self.design.laserEffect.material = material;

                // Update preview container background
                $('.nvc-preview-container').attr('data-laser-material', material);

                if (self.canvasEngine) {
                    self.canvasEngine.setLaserMaterial(material);
                }
            });

            // Laser effect intensity
            $(document).on('input', '#nvc-laser-intensity', function() {
                const intensity = parseInt($(this).val());
                self.design.laserEffect.intensity = intensity;
                $('#nvc-laser-intensity-value').text(intensity);
                if (self.canvasEngine) {
                    self.canvasEngine.setLaserIntensity(intensity);
                }
            });

            // Laser effect apply to text
            $(document).on('change', '#nvc-laser-apply-text', function() {
                const applyToText = $(this).is(':checked');
                self.design.laserEffect.applyToText = applyToText;
                if (self.canvasEngine) {
                    self.canvasEngine.setLaserApplyToText(applyToText);
                }
            });

            // ========================================
            // Laser Text Effect Controls (Text Tab)
            // ========================================

            // Laser text effect enable/disable toggle
            $(document).on('change', '#nvc-laser-text-enabled', function() {
                var enabled = $(this).is(':checked');
                self.design.laserEffect.enabled = enabled;
                self.design.laserEffect.applyToText = enabled;

                // Show/hide laser text options
                if (enabled) {
                    $('.nvc-laser-text-options').slideDown(200);
                } else {
                    $('.nvc-laser-text-options').slideUp(200);
                }

                if (self.canvasEngine) {
                    self.canvasEngine.setLaserEnabled(enabled);
                    self.canvasEngine.setLaserApplyToText(enabled);
                }
                self.updatePreview();
            });

            // Laser text effect style
            $(document).on('change', '#nvc-laser-text-style', function() {
                var style = $(this).val();
                self.design.laserEffect.style = style;
                if (self.canvasEngine) {
                    self.canvasEngine.setLaserStyle(style);
                }
                self.updatePreview();
            });

            // Laser text effect material
            $(document).on('click', '.nvc-material-text-btn', function() {
                var material = $(this).data('material');
                $('.nvc-material-text-btn').removeClass('active');
                $(this).addClass('active');
                self.design.laserEffect.material = material;

                // Update preview container background
                $('.nvc-preview-container').attr('data-laser-material', material);

                if (self.canvasEngine) {
                    self.canvasEngine.setLaserMaterial(material);
                }
                self.updatePreview();
            });

            // Laser text effect intensity
            $(document).on('input change', '#nvc-laser-text-intensity', function() {
                var intensity = parseInt($(this).val()) || 50;
                self.design.laserEffect.intensity = intensity;
                $('#nvc-laser-text-intensity-value').text(intensity);
                console.log('Laser intensity changed to:', intensity);
                if (self.canvasEngine && typeof self.canvasEngine.setLaserIntensity === 'function') {
                    self.canvasEngine.setLaserIntensity(intensity);
                }
                if (typeof self.updatePreview === 'function') {
                    self.updatePreview();
                }
            });

            // ESC key to close modal
            $(document).on('keyup', function(e) {
                if (e.key === 'Escape') {
                    self.closeModal();
                }
            });
        },

        /**
         * Load Google Fonts
         */
        loadFonts: function() {
            if (!this.config.fonts || this.config.fonts.length === 0) {
                return;
            }

            if (typeof WebFont !== 'undefined') {
                WebFont.load({
                    google: {
                        families: this.config.fonts
                    },
                    active: () => {
                        // Fonts loaded, update preview if modal is open
                        if ($('#nvc-customizer-modal').is(':visible')) {
                            this.updatePreview();
                        }
                    }
                });
            }
        },

        /**
         * Open customizer modal
         */
        openModal: function() {
            var self = this;
            const modal = $('#nvc-customizer-modal');

            // Reset success message
            $('#nvc-success-message').hide();
            $('.nvc-modal-body, .nvc-modal-footer').show();

            // Show modal
            modal.fadeIn(300);

            // Prevent body scroll
            $('body').css('overflow', 'hidden');

            // Sync initial colors from active swatches
            this.syncInitialColors();

            // Initialize canvas engine
            this.initCanvasEngine();

            // Calculate initial price
            this.calculatePrice();

            // Refresh canvas after modal is fully visible to fix drag issues
            setTimeout(function() {
                if (self.canvasEngine && self.canvasEngine.canvas) {
                    self.canvasEngine.canvas.calcOffset();
                    self.canvasEngine.canvas.requestRenderAll();
                    console.log('Canvas refreshed for interactivity');
                }
            }, 350);
        },

        /**
         * Sync initial colors from UI
         */
        syncInitialColors: function() {
            // Get active text color
            const activeTextColor = $('#nvc-text-colors .nvc-color-swatch.active').data('color');
            if (activeTextColor) {
                this.design.color = activeTextColor;
            } else {
                // Set first color as active if none selected
                const firstTextSwatch = $('#nvc-text-colors .nvc-color-swatch').first();
                if (firstTextSwatch.length) {
                    firstTextSwatch.addClass('active');
                    this.design.color = firstTextSwatch.data('color');
                }
            }

            // Get active glow color
            const activeGlowColor = $('#nvc-glow-colors .nvc-color-swatch.active').data('color');
            if (activeGlowColor) {
                this.design.glowColor = activeGlowColor;
            }

            // Get active tube color
            const activeTubeColor = $('#nvc-tube-colors .nvc-color-swatch.active').data('color');
            if (activeTubeColor) {
                this.design.tubeColor = activeTubeColor;
            }
        },

        /**
         * Close customizer modal
         */
        closeModal: function() {
            const modal = $('#nvc-customizer-modal');

            modal.fadeOut(300);

            // Restore body scroll
            $('body').css('overflow', '');

            // Stop animations
            if (this.neonEffects) {
                this.neonEffects.stopAnimation();
            }
        },

        /**
         * Reset customizer to default values
         */
        resetCustomizer: function() {
            var self = this;

            console.log('NVC Reset: Function called');

            // Get confirmation message
            var confirmMsg = 'Are you sure you want to reset all customizations?';
            try {
                if (this.config && this.config.i18n && this.config.i18n.confirmReset) {
                    confirmMsg = this.config.i18n.confirmReset;
                } else if (this.config && this.config.strings && this.config.strings.confirmReset) {
                    confirmMsg = this.config.strings.confirmReset;
                }
            } catch(e) {
                console.log('NVC Reset: Error getting config', e);
            }

            // Confirm reset
            if (!confirm(confirmMsg)) {
                console.log('NVC Reset: User cancelled');
                return;
            }

            console.log('NVC Reset: User confirmed, resetting...');

            // Get default values from config
            var defaultFont = '';
            var defaultColor = '#ff0080';
            var defaultSize = '';

            if (this.config && this.config.fonts && this.config.fonts.length > 0) {
                defaultFont = this.config.fonts[0];
            }
            if (this.config && this.config.colors && this.config.colors.length > 0) {
                defaultColor = this.config.colors[0];
            }
            if (this.config && this.config.sizes) {
                var sizeKeys = Object.keys(this.config.sizes);
                if (sizeKeys.length > 0) {
                    defaultSize = sizeKeys[0];
                }
            }

            // Reset design state to defaults
            this.design = {
                text: '',
                font: defaultFont,
                fontSize: 48,
                color: defaultColor,
                glowColor: defaultColor,
                glowStrength: 20,
                tubeColor: '#ffffff',
                size: defaultSize,
                uploadedImage: '',
                imagePosition: 'center',
                imageManualPosition: null,
                imageScale: 50,
                imageRotation: 0,
                imageFlipX: false,
                imageFlipY: false,
                imageCrop: null,
                animation: 'static',
                textManualPosition: null,
                textAlign: 'center',
                letterSpacing: 0,
                textCurve: 0,
                textLayers: [],
                activeZone: 'front',
                zones: {
                    front: null,
                    back: null,
                    left: null,
                    right: null,
                    sleeves: null
                },
                laserEffect: {
                    enabled: false,
                    style: 'engraved',
                    material: 'wood',
                    intensity: 50,
                    applyToText: true
                }
            };

            // Reset UI elements
            $('#nvc-text-input').val('').trigger('input');
            $('#nvc-char-count').text('0');

            // Reset font select
            if (defaultFont) {
                $('#nvc-font-select').val(defaultFont).trigger('change');
            }

            // Reset font size
            $('#nvc-font-size').val(48).trigger('input');
            $('#nvc-font-size-value').text('48');

            // Reset colors - select first color
            $('#nvc-glow-colors .nvc-color-swatch').removeClass('active').first().addClass('active');
            $('#nvc-text-colors .nvc-color-swatch').removeClass('active').first().addClass('active');
            $('#nvc-tube-colors .nvc-color-swatch').removeClass('active').first().addClass('active');
            $('#nvc-glow-color').val(defaultColor);
            $('#nvc-text-color').val(defaultColor);

            // Reset glow strength
            $('#nvc-glow-strength').val(20).trigger('input');
            $('#nvc-glow-strength-value').text('20');

            // Reset size - select first size
            $('#nvc-size-options .nvc-size-option').removeClass('active').first().addClass('active');

            // Reset animation
            $('#nvc-animation-options .nvc-animation-option').removeClass('active');
            $('#nvc-animation-options .nvc-animation-option[data-animation="static"]').addClass('active');

            // Reset image upload
            $('#nvc-uploaded-image-url').val('');
            $('#nvc-image-upload').val('');
            $('.nvc-upload-preview').hide();
            $('#nvc-uploaded-image-preview').attr('src', '');
            $('.nvc-upload-placeholder').show();
            $('.nvc-image-position').hide();
            $('.nvc-image-controls').hide();
            $('.nvc-image-adjustments').hide();

            // Reset image controls
            $('#nvc-image-scale').val(50);
            $('#nvc-scale-value').text('50%');
            $('#nvc-image-rotation').val(0);
            $('#nvc-rotation-value').text('0°');
            $('#nvc-flip-horizontal').removeClass('active');
            $('#nvc-flip-vertical').removeClass('active');
            $('.nvc-rotation-preset').removeClass('active');
            $('.nvc-rotation-preset[data-angle="0"]').addClass('active');

            // Reset text enhancements
            $('.nvc-text-align-btn').removeClass('active');
            $('.nvc-text-align-btn[data-align="center"]').addClass('active');
            $('#nvc-letter-spacing').val(0);
            $('#nvc-letter-spacing-value').text('0');
            $('#nvc-text-curve').val(0);
            $('#nvc-text-curve-value').text('0');

            // Reset laser effect (image tab)
            $('#nvc-laser-enabled').prop('checked', false);
            $('.nvc-laser-options').hide();
            $('#nvc-laser-style').val('engraved');
            $('.nvc-material-btn').removeClass('active');
            $('.nvc-material-btn[data-material="wood"]').addClass('active');
            $('#nvc-laser-intensity').val(50);
            $('#nvc-laser-intensity-value').text('50');
            $('#nvc-laser-apply-text').prop('checked', true);

            // Reset laser effect (text tab)
            $('#nvc-laser-text-enabled').prop('checked', false);
            $('.nvc-laser-text-options').hide();
            $('#nvc-laser-text-style').val('engraved');
            $('.nvc-material-text-btn').removeClass('active');
            $('.nvc-material-text-btn[data-material="wood"]').addClass('active');
            $('#nvc-laser-text-intensity').val(50);
            $('#nvc-laser-text-intensity-value').text('50');

            // Reset laser effect in canvas
            if (this.canvasEngine && typeof this.canvasEngine.setLaserEnabled === 'function') {
                this.canvasEngine.setLaserEnabled(false);
            }
            if (this.canvasEngine && typeof this.canvasEngine.setLaserStyle === 'function') {
                this.canvasEngine.setLaserStyle('engraved');
            }
            if (this.canvasEngine && typeof this.canvasEngine.setLaserMaterial === 'function') {
                this.canvasEngine.setLaserMaterial('wood');
            }
            if (this.canvasEngine && typeof this.canvasEngine.setLaserIntensity === 'function') {
                this.canvasEngine.setLaserIntensity(50);
            }

            // Reset canvas
            if (this.canvasEngine && typeof this.canvasEngine.clear === 'function') {
                this.canvasEngine.clear();
            }
            if (this.canvasEngine && typeof this.canvasEngine.clearHistory === 'function') {
                this.canvasEngine.clearHistory();
            }

            // Reset 3D preview
            if (window.NVCThreePreview && window.NVCThreePreview.isInitialized) {
                window.NVCThreePreview.update(this.design);
            }

            // Update preview
            if (typeof this.updatePreview === 'function') {
                this.updatePreview();
            }

            // Recalculate price
            if (typeof this.calculatePrice === 'function') {
                this.calculatePrice();
            }

            // Switch to first tab
            this.switchTab('text');

            console.log('NVC Reset: Complete!');

            // Show user feedback
            alert('Customization has been reset!');
        },

        /**
         * Switch tab
         */
        switchTab: function(tabId) {
            // Update tab buttons
            $('.nvc-tab').removeClass('active');
            $(`.nvc-tab[data-tab="${tabId}"]`).addClass('active');

            // Update tab panes
            $('.nvc-tab-pane').removeClass('active');
            $(`#nvc-tab-${tabId}`).addClass('active');
        },

        /**
         * Switch preview mode (2D/3D)
         */
        switchPreviewMode: function(mode) {
            $('.nvc-preview-btn').removeClass('active');
            $(`.nvc-preview-btn[data-preview="${mode}"]`).addClass('active');

            $('.nvc-preview-area').removeClass('active').hide();
            $(`#nvc-preview-${mode}`).addClass('active').show();

            if (mode === '3d' && window.NVCThreePreview) {
                // Get product type from config
                const productType = this.config.productType || 'neon_sign';

                // Initialize or update 3D preview
                if (!window.NVCThreePreview.isInitialized) {
                    window.NVCThreePreview.init('nvc-three-container', this.design, productType);
                } else {
                    // Update texture from canvas
                    window.NVCThreePreview.update(this.design);
                }
            }
        },

        /**
         * Initialize canvas engine
         */
        initCanvasEngine: function() {
            if (!window.NVCCanvasEngine) {
                console.warn('NVC Canvas Engine not loaded');
                return;
            }

            // Calculate initial size based on selected size option
            let initialWidth = 600;
            let initialHeight = 400;

            if (this.config.sizes && this.design.size) {
                const sizeConfig = this.config.sizes[this.design.size];
                if (sizeConfig && sizeConfig.dimensions && sizeConfig.dimensions.length >= 2) {
                    const baseScale = 20;
                    initialWidth = Math.round(sizeConfig.dimensions[0] * baseScale);
                    initialHeight = Math.round(sizeConfig.dimensions[1] * baseScale);

                    // Clamp to reasonable display sizes
                    const maxWidth = 700;
                    const maxHeight = 500;
                    if (initialWidth > maxWidth || initialHeight > maxHeight) {
                        const scale = Math.min(maxWidth / initialWidth, maxHeight / initialHeight);
                        initialWidth = Math.round(initialWidth * scale);
                        initialHeight = Math.round(initialHeight * scale);
                    }
                }
            }

            // Initialize canvas
            this.canvasEngine = window.NVCCanvasEngine;
            this.canvasEngine.init('nvc-canvas', {
                width: initialWidth,
                height: initialHeight,
                mockupUrl: this.config.mockupUrl
            });

            // Initialize neon effects
            if (window.NVCNeonEffects && this.config.features && this.config.features.neon_effects) {
                this.neonEffects = window.NVCNeonEffects;
                this.neonEffects.init(this.canvasEngine);
            }

            // Set up image position tracking
            this.canvasEngine.onImageMoved((position) => {
                this.design.imageManualPosition = position;
                // Update position display
                this.updatePositionDisplay(position, 'image');
            });

            // Set up text position tracking
            this.canvasEngine.onTextMoved((position) => {
                this.design.textManualPosition = position;
                // Update position display
                this.updatePositionDisplay(position, 'text');
            });

            // Initialize undo/redo history
            this.canvasEngine.clearHistory();

            // Update layers panel when canvas objects change
            const self = this;
            if (this.canvasEngine.canvas) {
                this.canvasEngine.canvas.on('object:added', function() {
                    self.updateLayersPanel();
                });
                this.canvasEngine.canvas.on('object:removed', function() {
                    self.updateLayersPanel();
                });
            }

            // Initial preview update
            this.updatePreview();

            // Initial layers panel update
            this.updateLayersPanel();
        },

        /**
         * Update preview
         */
        updatePreview: function() {
            if (!this.canvasEngine) {
                return;
            }

            // Show loading
            $('.nvc-preview-loading').show();

            // Update canvas
            this.canvasEngine.render(this.design).then(() => {
                // Apply neon effects if enabled
                if (this.neonEffects && this.config.features && this.config.features.neon_effects) {
                    this.neonEffects.apply(this.design);
                }

                // Update 3D preview if visible
                if ($('#nvc-preview-3d').hasClass('active') && window.NVCThreePreview) {
                    window.NVCThreePreview.update(this.design);
                }

                // Hide loading
                $('.nvc-preview-loading').hide();
            });
        },

        /**
         * Update animation
         */
        updateAnimation: function() {
            if (!this.neonEffects) {
                return;
            }

            this.neonEffects.setAnimation(this.design.animation);
        },

        /**
         * Update canvas size based on selected size option
         */
        updateCanvasSize: function() {
            if (!this.canvasEngine || !this.config.sizes) {
                return;
            }

            const sizeKey = this.design.size;
            const sizeConfig = this.config.sizes[sizeKey];

            if (!sizeConfig) {
                return;
            }

            // Get dimensions from size config
            let width = 600;  // default
            let height = 400; // default

            if (sizeConfig.dimensions && sizeConfig.dimensions.length >= 2) {
                // Calculate canvas size proportionally (scale up for display)
                const baseScale = 20; // pixels per inch for display
                width = Math.round(sizeConfig.dimensions[0] * baseScale);
                height = Math.round(sizeConfig.dimensions[1] * baseScale);

                // Ensure minimum and maximum sizes for display
                const maxWidth = 700;
                const maxHeight = 500;
                const minWidth = 300;
                const minHeight = 200;

                // Scale proportionally if too large
                if (width > maxWidth || height > maxHeight) {
                    const scale = Math.min(maxWidth / width, maxHeight / height);
                    width = Math.round(width * scale);
                    height = Math.round(height * scale);
                }

                // Scale proportionally if too small
                if (width < minWidth && height < minHeight) {
                    const scale = Math.max(minWidth / width, minHeight / height);
                    width = Math.round(width * scale);
                    height = Math.round(height * scale);
                }
            }

            // Update canvas size
            this.canvasEngine.resize(width, height);

            // Update size display label
            this.updateSizeLabel(sizeConfig);
        },

        /**
         * Update size label display
         */
        updateSizeLabel: function(sizeConfig) {
            const label = sizeConfig.label || '';

            // Update any size display elements
            $('.nvc-current-size-label').text(label);

            // Update canvas container with size info
            const container = $('#nvc-preview-2d');
            container.attr('data-size', label);
        },

        /**
         * Update position display when element is dragged
         */
        updatePositionDisplay: function(position, type) {
            if (!position) return;

            const posX = Math.round(position.x);
            const posY = Math.round(position.y);

            if (type === 'image') {
                // Clear preset position selection when manually moved
                $('.nvc-position-btn').removeClass('active');
                // Update image position indicator
                $('.nvc-position-coords').text(`X: ${posX}, Y: ${posY}`);
            } else if (type === 'text') {
                // Update text position indicator
                $('.nvc-text-position-coords').text(`X: ${posX}, Y: ${posY}`);
            }
        },

        /**
         * Reset text position to center
         */
        resetTextPosition: function() {
            this.design.textManualPosition = null;
            this.updatePreview();
        },

        /**
         * Update character count
         */
        updateCharCount: function() {
            const count = this.design.text.length;
            $('#nvc-char-current').text(count);
        },

        /**
         * Upload image
         */
        uploadImage: function(file) {
            const self = this;
            const maxSize = (this.config.maxUploadSize || 5) * 1024 * 1024;

            // Validate file size
            if (file.size > maxSize) {
                alert(this.config.strings.uploadError + ' Max size: ' + (maxSize / 1024 / 1024) + 'MB');
                return;
            }

            // Show progress
            $('.nvc-upload-placeholder, .nvc-upload-preview').hide();
            $('.nvc-upload-progress').show();

            // Create form data
            const formData = new FormData();
            formData.append('action', 'nvc_upload_image');
            formData.append('nonce', this.config.nonce);
            formData.append('image', file);

            // Upload via AJAX
            $.ajax({
                url: this.config.ajaxUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        self.design.uploadedImage = response.data.url;
                        $('#nvc-uploaded-image-url').val(response.data.url);
                        $('#nvc-uploaded-image-preview').attr('src', response.data.url);

                        // Show preview
                        $('.nvc-upload-progress').hide();
                        $('.nvc-upload-preview').show();

                        // Show image controls
                        $('.nvc-image-position, .nvc-image-scale, .nvc-image-rotation, .nvc-image-flip, .nvc-image-crop, .nvc-laser-effect').show();

                        // Update preview
                        self.updatePreview();
                        self.calculatePrice();
                    } else {
                        alert(response.data.message || self.config.strings.uploadError);
                        $('.nvc-upload-progress').hide();
                        $('.nvc-upload-placeholder').show();
                    }
                },
                error: function() {
                    alert(self.config.strings.uploadError);
                    $('.nvc-upload-progress').hide();
                    $('.nvc-upload-placeholder').show();
                }
            });
        },

        /**
         * Remove uploaded image
         */
        removeUploadedImage: function() {
            this.design.uploadedImage = '';
            $('#nvc-uploaded-image-url').val('');
            $('#nvc-image-upload').val('');

            // Reset UI
            $('.nvc-upload-preview').hide();
            $('.nvc-upload-placeholder').show();
            $('.nvc-image-position, .nvc-image-scale, .nvc-image-rotation, .nvc-image-flip, .nvc-image-crop, .nvc-laser-effect').hide();

            // Reset image transform states
            this.design.imageRotation = 0;
            this.design.imageFlipX = false;
            this.design.imageFlipY = false;
            this.design.imageCrop = null;

            // Reset laser effect states
            this.design.laserEffect.enabled = false;
            $('#nvc-laser-enabled').prop('checked', false);
            $('.nvc-laser-options').hide();
            $('.nvc-preview-container').removeAttr('data-laser-material');
            if (this.canvasEngine) {
                this.canvasEngine.setLaserEnabled(false);
            }

            // Update preview
            this.updatePreview();
            this.calculatePrice();
        },

        /**
         * Calculate price
         */
        calculatePrice: function() {
            const self = this;

            $.ajax({
                url: this.config.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'nvc_calculate_price',
                    nonce: this.config.nonce,
                    product_id: this.config.productId,
                    design: this.design
                },
                success: function(response) {
                    if (response.success) {
                        $('#nvc-total-price').html(response.data.formatted_price);
                    }
                }
            });
        },

        /**
         * Add to cart
         */
        addToCart: function() {
            const self = this;
            const button = $('#nvc-add-to-cart');
            const quantity = parseInt($('#nvc-quantity').val()) || 1;

            // Disable button
            button.prop('disabled', true);
            button.find('.nvc-btn-text').hide();
            button.find('.nvc-btn-loading').show();

            // Generate preview image
            this.generatePreviewImage().then(function(previewUrl) {
                // Add to cart via AJAX
                $.ajax({
                    url: self.config.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'nvc_add_to_cart',
                        nonce: self.config.nonce,
                        product_id: self.config.productId,
                        quantity: quantity,
                        design: self.design,
                        preview_image: previewUrl
                    },
                    success: function(response) {
                        if (response.success) {
                            // Show success message
                            $('.nvc-modal-body, .nvc-modal-footer').hide();
                            $('#nvc-success-message').fadeIn(300);

                            // Update cart fragments if available
                            if (typeof wc_add_to_cart_params !== 'undefined') {
                                $(document.body).trigger('added_to_cart', [response.data.fragments, response.data.cart_hash]);
                            }

                            // Update mini cart count if visible
                            if (response.data.cart_count) {
                                $('.cart-count, .cart-contents-count').text(response.data.cart_count);
                            }

                            // Auto-close modal after 3 seconds
                            setTimeout(function() {
                                self.closeModal();
                                // Reset for next use
                                $('#nvc-success-message').hide();
                                $('.nvc-modal-body, .nvc-modal-footer').show();
                            }, 3000);
                        } else {
                            alert(response.data.message || self.config.strings.errorAddingToCart);
                        }
                    },
                    error: function() {
                        alert(self.config.strings.errorAddingToCart);
                    },
                    complete: function() {
                        // Re-enable button
                        button.prop('disabled', false);
                        button.find('.nvc-btn-loading').hide();
                        button.find('.nvc-btn-text').show();
                    }
                });
            });
        },

        /**
         * Generate preview image for cart/order
         */
        generatePreviewImage: function() {
            const self = this;

            return new Promise(function(resolve) {
                if (!self.canvasEngine) {
                    resolve('');
                    return;
                }

                // Get canvas data URL
                const imageData = self.canvasEngine.toDataURL();

                // Upload to server
                $.ajax({
                    url: self.config.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'nvc_generate_preview',
                        nonce: self.config.nonce,
                        product_id: self.config.productId,
                        image_data: imageData
                    },
                    success: function(response) {
                        if (response.success) {
                            resolve(response.data.preview_url);
                        } else {
                            resolve('');
                        }
                    },
                    error: function() {
                        resolve('');
                    }
                });
            });
        },

        /**
         * Save design to session
         */
        saveDesign: function() {
            $.ajax({
                url: this.config.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'nvc_save_design',
                    nonce: this.config.nonce,
                    product_id: this.config.productId,
                    design: this.design
                }
            });
        },

        /**
         * Load saved design
         */
        loadDesign: function() {
            const self = this;

            $.ajax({
                url: this.config.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'nvc_load_design',
                    nonce: this.config.nonce,
                    product_id: this.config.productId
                },
                success: function(response) {
                    if (response.success && response.data.design) {
                        self.design = $.extend({}, self.design, response.data.design);
                        self.populateFormFromDesign();
                        self.updatePreview();
                    }
                }
            });
        },

        /**
         * Populate form fields from design
         */
        populateFormFromDesign: function() {
            $('#nvc-text-input').val(this.design.text);
            $('#nvc-font-select').val(this.design.font);
            $('#nvc-font-size').val(this.design.fontSize);
            $('#nvc-font-size-value').text(this.design.fontSize);
            $('#nvc-glow-strength').val(this.design.glowStrength);
            $('#nvc-glow-strength-value').text(this.design.glowStrength);
            $('#nvc-animation-select').val(this.design.animation);

            // Update color selections
            $('#nvc-glow-colors .nvc-color-swatch').removeClass('active');
            $(`#nvc-glow-colors .nvc-color-swatch[data-color="${this.design.glowColor}"]`).addClass('active');

            // Update size selection
            $(`input[name="nvc_size"][value="${this.design.size}"]`).prop('checked', true).trigger('change');

            // Update image controls
            $('#nvc-image-rotation').val(this.design.imageRotation);
            $('#nvc-rotation-value').text(this.design.imageRotation + '°');
            $('#nvc-flip-horizontal').toggleClass('active', this.design.imageFlipX);
            $('#nvc-flip-vertical').toggleClass('active', this.design.imageFlipY);

            // Update text enhancement controls
            $('#nvc-letter-spacing').val(this.design.letterSpacing);
            $('#nvc-letter-spacing-value').text(this.design.letterSpacing);
            $('#nvc-text-curve').val(this.design.textCurve);
            $('#nvc-text-curve-value').text(this.design.textCurve);
            $(`.nvc-text-align-btn[data-align="${this.design.textAlign}"]`).addClass('active');

            // Update char count
            this.updateCharCount();
        },

        /**
         * Update layers panel UI
         */
        updateLayersPanel: function() {
            if (!this.canvasEngine) return;

            const layers = this.canvasEngine.getLayers();
            const $panel = $('#nvc-layers-list');

            if (!$panel.length) return;

            $panel.empty();

            // Show empty message if no layers
            if (!layers || layers.length === 0) {
                $panel.html('<div class="nvc-layers-empty">No layers yet. Add text or upload an image.</div>');
                return;
            }

            layers.forEach(function(layer, index) {
                const $item = $(`
                    <div class="nvc-layer-item" data-index="${layer.index}">
                        <span class="nvc-layer-icon">
                            ${layer.type === 'text' ? '📝' : (layer.type === 'image' ? '🖼️' : '📋')}
                        </span>
                        <span class="nvc-layer-name">${layer.name}</span>
                        <div class="nvc-layer-actions">
                            <button type="button" class="nvc-layer-visibility" data-index="${layer.index}" title="Toggle Visibility">
                                ${layer.visible ? '👁️' : '👁️‍🗨️'}
                            </button>
                            <button type="button" class="nvc-layer-lock" data-index="${layer.index}" title="Toggle Lock">
                                ${layer.locked ? '🔒' : '🔓'}
                            </button>
                            <button type="button" class="nvc-layer-up" data-index="${layer.index}" title="Move Up">⬆️</button>
                            <button type="button" class="nvc-layer-down" data-index="${layer.index}" title="Move Down">⬇️</button>
                        </div>
                    </div>
                `);
                $panel.append($item);
            });

            // Bind layer action events
            const self = this;

            $panel.find('.nvc-layer-visibility').off('click').on('click', function() {
                const idx = parseInt($(this).data('index'));
                self.canvasEngine.toggleLayerVisibility(idx);
                self.updateLayersPanel();
            });

            $panel.find('.nvc-layer-lock').off('click').on('click', function() {
                const idx = parseInt($(this).data('index'));
                self.canvasEngine.toggleLayerLock(idx);
                self.updateLayersPanel();
            });

            $panel.find('.nvc-layer-up').off('click').on('click', function() {
                const idx = parseInt($(this).data('index'));
                self.canvasEngine.moveLayerUp(idx);
                self.updateLayersPanel();
            });

            $panel.find('.nvc-layer-down').off('click').on('click', function() {
                const idx = parseInt($(this).data('index'));
                self.canvasEngine.moveLayerDown(idx);
                self.updateLayersPanel();
            });
        },

        /**
         * Get all zone designs for saving
         */
        getAllZoneDesigns: function() {
            if (!this.canvasEngine) return this.design.zones;

            return this.canvasEngine.getAllZones();
        }
    };

    /**
     * Document ready
     */
    $(document).ready(function() {
        if (typeof window.nvcConfig !== 'undefined') {
            NVCCustomizer.init();
        }
    });

})(jQuery);
