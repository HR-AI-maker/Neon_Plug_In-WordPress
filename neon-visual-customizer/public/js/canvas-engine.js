/**
 * Neon Visual Customizer - Canvas Engine
 *
 * 2D canvas rendering engine using Fabric.js
 *
 * @package Neon_Visual_Customizer
 * @since   2.0.0
 */

(function($) {
    'use strict';

    /**
     * Canvas Engine Module
     */
    window.NVCCanvasEngine = {
        /**
         * Fabric.js canvas instance
         */
        canvas: null,

        /**
         * Canvas element ID
         */
        canvasId: null,

        /**
         * Canvas options
         */
        options: {
            width: 600,
            height: 400,
            backgroundColor: '#1a1a2e',
            mockupUrl: '',
            snapThreshold: 10, // pixels from center for snapping
            showSnapGuides: true
        },

        /**
         * Canvas objects
         */
        objects: {
            mockup: null,
            text: null,
            textLayers: [], // Multiple text layers support
            uploadedImage: null,
            cropOverlay: null,
            snapGuideH: null,
            snapGuideV: null,
            safeZone: null,
            bleedZone: null
        },

        /**
         * Crop mode state
         */
        cropMode: {
            active: false,
            originalImage: null,
            cropRect: null
        },

        /**
         * History for undo/redo
         */
        history: {
            states: [],
            currentIndex: -1,
            maxStates: 50
        },

        /**
         * Design zones storage
         */
        designZones: {
            front: null,
            back: null,
            left: null,
            right: null,
            sleeves: null
        },

        /**
         * Current active zone
         */
        activeZone: 'front',

        /**
         * Initialize the canvas engine
         *
         * @param {string} canvasId - Canvas element ID
         * @param {object} options - Configuration options
         */
        init: function(canvasId, options) {
            this.canvasId = canvasId;
            this.options = $.extend({}, this.options, options);

            // Create Fabric.js canvas
            this.canvas = new fabric.Canvas(canvasId, {
                width: this.options.width,
                height: this.options.height,
                backgroundColor: this.options.backgroundColor,
                selection: true,
                preserveObjectStacking: true,
                renderOnAddRemove: true
            });

            // Create snap guide lines (hidden by default)
            this.createSnapGuides();

            // Set up snapping behavior
            this.setupSnapping();

            // Load mockup if provided
            if (this.options.mockupUrl) {
                this.loadMockup(this.options.mockupUrl);
            }

            // Initialize history
            this.history.states = [];
            this.history.currentIndex = -1;

            // Enable touch support for mobile devices
            fabric.isTouchSupported = true;

            // Add window resize handler to recalculate canvas offset
            var self = this;
            $(window).on('resize.nvcCanvas', function() {
                if (self.canvas) {
                    self.canvas.calcOffset();
                }
            });

            return this;
        },

        /**
         * Refresh canvas for interactivity
         * Call this when canvas visibility changes
         */
        refreshCanvas: function() {
            if (this.canvas) {
                this.canvas.calcOffset();
                this.canvas.requestRenderAll();
                console.log('Canvas refreshed');
            }
        },

        /**
         * Create snap guide lines
         */
        createSnapGuides: function() {
            // Horizontal center guide
            this.objects.snapGuideH = new fabric.Line(
                [0, this.options.height / 2, this.options.width, this.options.height / 2],
                {
                    stroke: '#00ff00',
                    strokeWidth: 1,
                    strokeDashArray: [5, 5],
                    selectable: false,
                    evented: false,
                    visible: false,
                    excludeFromExport: true
                }
            );

            // Vertical center guide
            this.objects.snapGuideV = new fabric.Line(
                [this.options.width / 2, 0, this.options.width / 2, this.options.height],
                {
                    stroke: '#00ff00',
                    strokeWidth: 1,
                    strokeDashArray: [5, 5],
                    selectable: false,
                    evented: false,
                    visible: false,
                    excludeFromExport: true
                }
            );

            this.canvas.add(this.objects.snapGuideH);
            this.canvas.add(this.objects.snapGuideV);
        },

        /**
         * Setup snapping behavior for objects
         */
        setupSnapping: function() {
            const self = this;
            const centerX = this.options.width / 2;
            const centerY = this.options.height / 2;

            this.canvas.on('object:moving', function(e) {
                const obj = e.target;
                if (!obj || !self.options.showSnapGuides) return;

                const objCenterX = obj.left;
                const objCenterY = obj.top;

                let snappedX = false;
                let snappedY = false;

                // Check horizontal center snap
                if (Math.abs(objCenterX - centerX) < self.options.snapThreshold) {
                    obj.set({ left: centerX });
                    snappedX = true;
                }

                // Check vertical center snap
                if (Math.abs(objCenterY - centerY) < self.options.snapThreshold) {
                    obj.set({ top: centerY });
                    snappedY = true;
                }

                // Show/hide snap guides
                self.objects.snapGuideV.set({ visible: snappedX });
                self.objects.snapGuideH.set({ visible: snappedY });

                self.canvas.bringToFront(self.objects.snapGuideH);
                self.canvas.bringToFront(self.objects.snapGuideV);
                self.canvas.renderAll();
            });

            this.canvas.on('object:modified', function() {
                // Hide guides when done moving
                self.objects.snapGuideH.set({ visible: false });
                self.objects.snapGuideV.set({ visible: false });
                self.canvas.renderAll();

                // Save state for undo
                self.saveState();
            });
        },

        /**
         * Load mockup background image
         *
         * @param {string} url - Mockup image URL
         */
        loadMockup: function(url) {
            const self = this;

            if (!url) {
                return;
            }

            fabric.Image.fromURL(url, function(img) {
                if (!img) {
                    return;
                }

                // Scale to fit canvas
                const scale = Math.min(
                    self.options.width / img.width,
                    self.options.height / img.height
                );

                img.set({
                    left: (self.options.width - img.width * scale) / 2,
                    top: (self.options.height - img.height * scale) / 2,
                    scaleX: scale,
                    scaleY: scale,
                    selectable: false,
                    evented: false
                });

                // Remove old mockup
                if (self.objects.mockup) {
                    self.canvas.remove(self.objects.mockup);
                }

                self.objects.mockup = img;
                self.canvas.add(img);
                self.canvas.sendToBack(img);
                self.canvas.renderAll();
            }, { crossOrigin: 'anonymous' });
        },

        /**
         * Render the design on canvas
         *
         * @param {object} design - Design configuration
         * @returns {Promise}
         */
        render: function(design) {
            const self = this;

            return new Promise(function(resolve) {
                // Clear ALL text objects from canvas to prevent duplicates
                const objectsToRemove = [];
                self.canvas.getObjects().forEach(function(obj) {
                    // Remove text objects and groups (but keep mockup/background)
                    if (obj.type === 'text' || obj.type === 'i-text' || obj.type === 'textbox') {
                        objectsToRemove.push(obj);
                    }
                    // Also remove groups that might be curved text
                    if (obj.type === 'group' && obj !== self.objects.mockup) {
                        objectsToRemove.push(obj);
                    }
                });
                objectsToRemove.forEach(function(obj) {
                    self.canvas.remove(obj);
                });

                // Clear tracked references
                self.objects.text = null;
                self.curvedTextGroup = null;

                // Clear uploaded image if exists
                if (self.objects.uploadedImage) {
                    self.canvas.remove(self.objects.uploadedImage);
                    self.objects.uploadedImage = null;
                }

                // Render uploaded image if present
                if (design.uploadedImage) {
                    self.renderUploadedImage(design).then(function() {
                        // Render text after image
                        self.renderText(design);
                        resolve();
                    });
                } else {
                    // Just render text
                    self.renderText(design);
                    resolve();
                }
            });
        },

        /**
         * Render text on canvas
         *
         * @param {object} design - Design configuration
         */
        renderText: function(design) {
            if (!design.text) {
                this.canvas.renderAll();
                return;
            }

            const self = this;

            // Use manual position if set, otherwise center
            let left = this.options.width / 2;
            let top = this.options.height / 2;

            if (design.textManualPosition && design.textManualPosition.x !== undefined) {
                left = design.textManualPosition.x;
                top = design.textManualPosition.y;
            }

            // Determine text color - use color for regular products, tubeColor for neon
            const textColor = design.color || design.tubeColor || '#ffffff';

            // Get text alignment and origin
            const textAlign = design.textAlign || 'center';
            let originX = 'center';
            if (textAlign === 'left') originX = 'left';
            else if (textAlign === 'right') originX = 'right';

            // Get letter spacing
            const charSpacing = (design.letterSpacing || 0) * 10;

            // Create text object
            const text = new fabric.Text(design.text, {
                left: left,
                top: top,
                fontFamily: design.font || 'Pacifico',
                fontSize: parseInt(design.fontSize) || 48,
                fill: textColor,
                textAlign: textAlign,
                originX: originX,
                originY: 'center',
                charSpacing: charSpacing,
                selectable: true,
                evented: true,
                hasControls: true,
                hasBorders: true,
                lockRotation: false,
                cornerColor: '#00ffff',
                cornerStyle: 'circle',
                cornerSize: 12,
                transparentCorners: false,
                borderColor: '#00ffff',
                borderScaleFactor: 2
            });

            // Store reference
            this.objects.text = text;

            // Add to canvas
            this.canvas.add(text);
            this.canvas.bringToFront(text);

            // Make text selectable and set as active
            text.setCoords();
            this.canvas.setActiveObject(text);
            this.canvas.requestRenderAll();

            // Apply text curve if set
            if (design.textCurve && design.textCurve !== 0) {
                this.setCurvedText(design.textCurve);
            }

            // Ensure canvas is interactive
            this.canvas.selection = true;
            this.canvas.interactive = true;
        },

        /**
         * Render uploaded image on canvas
         *
         * @param {object} design - Design configuration
         * @returns {Promise}
         */
        renderUploadedImage: function(design) {
            const self = this;

            return new Promise(function(resolve) {
                if (!design.uploadedImage) {
                    resolve();
                    return;
                }

                // Remove old uploaded image first
                if (self.objects.uploadedImage) {
                    self.canvas.remove(self.objects.uploadedImage);
                    self.objects.uploadedImage = null;
                }

                // Create a new image element to handle CORS properly
                const imgElement = new Image();
                imgElement.crossOrigin = 'anonymous';

                imgElement.onload = function() {
                    const img = new fabric.Image(imgElement);

                    if (!img) {
                        console.error('Failed to create fabric image');
                        resolve();
                        return;
                    }

                    // Calculate scale based on design settings
                    const imageScale = design.imageScale || 50;
                    const maxWidth = self.options.width * (imageScale / 100);
                    const maxHeight = self.options.height * (imageScale / 100);
                    const scale = Math.min(maxWidth / img.width, maxHeight / img.height);

                    // Use manual position if set, otherwise use preset or center
                    let left, top;

                    if (design.imageManualPosition && design.imageManualPosition.x !== undefined) {
                        // Use saved manual position
                        left = design.imageManualPosition.x;
                        top = design.imageManualPosition.y;
                    } else {
                        // Use preset position
                        left = self.options.width / 2;
                        top = self.options.height / 2;

                        switch (design.imagePosition) {
                            case 'top':
                                top = self.options.height * 0.25;
                                break;
                            case 'bottom':
                                top = self.options.height * 0.75;
                                break;
                            case 'center':
                            default:
                                // Already centered
                                break;
                        }
                    }

                    img.set({
                        left: left,
                        top: top,
                        scaleX: scale,
                        scaleY: scale,
                        originX: 'center',
                        originY: 'center',
                        selectable: true,
                        evented: true,
                        hasControls: true,
                        hasBorders: true,
                        lockMovementX: false,
                        lockMovementY: false,
                        lockRotation: false,
                        lockScalingX: false,
                        lockScalingY: false,
                        cornerColor: '#ff0080',
                        cornerStyle: 'circle',
                        cornerSize: 12,
                        transparentCorners: false,
                        borderColor: '#ff0080',
                        borderScaleFactor: 2,
                        hoverCursor: 'move',
                        moveCursor: 'move'
                    });

                    self.objects.uploadedImage = img;
                    self.canvas.add(img);

                    // Position between mockup and text
                    if (self.objects.mockup) {
                        self.canvas.sendToBack(self.objects.mockup);
                    }
                    if (self.objects.text) {
                        self.canvas.bringToFront(self.objects.text);
                    }

                    // Set as active object for immediate manipulation
                    self.canvas.setActiveObject(img);

                    // Force canvas to recognize interactivity
                    self.canvas.requestRenderAll();

                    console.log('Image loaded successfully:', design.uploadedImage);
                    resolve();
                };

                imgElement.onerror = function(err) {
                    console.error('Failed to load image:', design.uploadedImage, err);
                    // Try without crossOrigin as fallback
                    self.loadImageFallback(design, resolve);
                };

                // Add cache buster to avoid caching issues
                const separator = design.uploadedImage.indexOf('?') > -1 ? '&' : '?';
                imgElement.src = design.uploadedImage + separator + 't=' + Date.now();
            });
        },

        /**
         * Fallback image loading without CORS
         */
        loadImageFallback: function(design, resolve) {
            const self = this;

            fabric.Image.fromURL(design.uploadedImage, function(img) {
                if (!img) {
                    console.error('Fallback also failed');
                    resolve();
                    return;
                }

                const imageScale = design.imageScale || 50;
                const maxWidth = self.options.width * (imageScale / 100);
                const maxHeight = self.options.height * (imageScale / 100);
                const scale = Math.min(maxWidth / img.width, maxHeight / img.height);

                let left = self.options.width / 2;
                let top = self.options.height / 2;

                if (design.imageManualPosition && design.imageManualPosition.x !== undefined) {
                    left = design.imageManualPosition.x;
                    top = design.imageManualPosition.y;
                }

                img.set({
                    left: left,
                    top: top,
                    scaleX: scale,
                    scaleY: scale,
                    originX: 'center',
                    originY: 'center',
                    selectable: true,
                    evented: true,
                    hasControls: true,
                    hasBorders: true,
                    lockMovementX: false,
                    lockMovementY: false,
                    lockRotation: false,
                    lockScalingX: false,
                    lockScalingY: false,
                    cornerColor: '#ff0080',
                    cornerStyle: 'circle',
                    cornerSize: 12,
                    transparentCorners: false,
                    borderColor: '#ff0080',
                    hoverCursor: 'move',
                    moveCursor: 'move'
                });

                self.objects.uploadedImage = img;
                self.canvas.add(img);

                if (self.objects.mockup) {
                    self.canvas.sendToBack(self.objects.mockup);
                }
                if (self.objects.text) {
                    self.canvas.bringToFront(self.objects.text);
                }

                self.canvas.setActiveObject(img);
                self.canvas.requestRenderAll();
                console.log('Image loaded via fallback:', design.uploadedImage);
                resolve();
            });
        },

        /**
         * Get uploaded image position
         *
         * @returns {object|null}
         */
        getImagePosition: function() {
            if (!this.objects.uploadedImage) {
                return null;
            }
            return {
                x: this.objects.uploadedImage.left,
                y: this.objects.uploadedImage.top,
                scaleX: this.objects.uploadedImage.scaleX,
                scaleY: this.objects.uploadedImage.scaleY,
                angle: this.objects.uploadedImage.angle
            };
        },

        /**
         * Get text position
         *
         * @returns {object|null}
         */
        getTextPosition: function() {
            if (!this.objects.text) {
                return null;
            }
            return {
                x: this.objects.text.left,
                y: this.objects.text.top,
                scaleX: this.objects.text.scaleX,
                scaleY: this.objects.text.scaleY,
                angle: this.objects.text.angle
            };
        },

        /**
         * Set up image position change callback
         *
         * @param {function} callback
         */
        onImageMoved: function(callback) {
            const self = this;

            this.canvas.on('object:modified', function(e) {
                if (e.target === self.objects.uploadedImage) {
                    callback(self.getImagePosition());
                }
            });

            this.canvas.on('object:moving', function(e) {
                if (e.target === self.objects.uploadedImage) {
                    callback(self.getImagePosition());
                }
            });

            this.canvas.on('object:scaling', function(e) {
                if (e.target === self.objects.uploadedImage) {
                    callback(self.getImagePosition());
                }
            });

            this.canvas.on('object:rotating', function(e) {
                if (e.target === self.objects.uploadedImage) {
                    callback(self.getImagePosition());
                }
            });
        },

        /**
         * Set up text position change callback
         *
         * @param {function} callback
         */
        onTextMoved: function(callback) {
            const self = this;

            this.canvas.on('object:modified', function(e) {
                if (e.target === self.objects.text) {
                    callback(self.getTextPosition());
                }
            });

            this.canvas.on('object:moving', function(e) {
                if (e.target === self.objects.text) {
                    callback(self.getTextPosition());
                }
            });

            this.canvas.on('object:scaling', function(e) {
                if (e.target === self.objects.text) {
                    callback(self.getTextPosition());
                }
            });

            this.canvas.on('object:rotating', function(e) {
                if (e.target === self.objects.text) {
                    callback(self.getTextPosition());
                }
            });
        },

        /**
         * Apply neon glow effect using canvas filters
         *
         * @param {object} design - Design configuration
         */
        applyGlow: function(design) {
            if (!this.objects.text) {
                return;
            }

            const glowColor = design.glowColor || '#ff0080';
            const glowStrength = design.glowStrength || 20;

            // Apply shadow for glow effect
            this.objects.text.set({
                shadow: {
                    color: glowColor,
                    blur: glowStrength,
                    offsetX: 0,
                    offsetY: 0
                }
            });

            this.canvas.renderAll();
        },

        /**
         * Remove glow effect
         */
        removeGlow: function() {
            if (this.objects.text) {
                this.objects.text.set({ shadow: null });
                this.canvas.renderAll();
            }
        },

        /**
         * Get canvas data URL
         *
         * @param {object} options - Export options
         * @returns {string}
         */
        toDataURL: function(options) {
            const defaults = {
                format: 'png',
                quality: 1,
                multiplier: 2
            };

            options = $.extend({}, defaults, options);

            return this.canvas.toDataURL({
                format: options.format,
                quality: options.quality,
                multiplier: options.multiplier
            });
        },

        /**
         * Get canvas as Blob
         *
         * @param {object} options - Export options
         * @returns {Promise<Blob>}
         */
        toBlob: function(options) {
            const self = this;
            const defaults = {
                format: 'png',
                quality: 1,
                multiplier: 2
            };

            options = $.extend({}, defaults, options);

            return new Promise(function(resolve) {
                self.canvas.toBlob(function(blob) {
                    resolve(blob);
                }, 'image/' + options.format, options.quality);
            });
        },

        /**
         * Clear canvas
         */
        clear: function() {
            // Remove all objects except mockup
            if (this.objects.text) {
                this.canvas.remove(this.objects.text);
                this.objects.text = null;
            }
            if (this.objects.uploadedImage) {
                this.canvas.remove(this.objects.uploadedImage);
                this.objects.uploadedImage = null;
            }

            this.canvas.renderAll();
        },

        /**
         * Reset canvas completely
         */
        reset: function() {
            this.canvas.clear();
            this.objects = {
                mockup: null,
                text: null,
                uploadedImage: null
            };

            this.canvas.setBackgroundColor(this.options.backgroundColor);

            // Reload mockup if available
            if (this.options.mockupUrl) {
                this.loadMockup(this.options.mockupUrl);
            }
        },

        /**
         * Resize canvas
         *
         * @param {number} width - New width
         * @param {number} height - New height
         */
        resize: function(width, height) {
            const self = this;
            const oldWidth = this.options.width;
            const oldHeight = this.options.height;

            this.options.width = width;
            this.options.height = height;

            // Update canvas dimensions
            this.canvas.setWidth(width);
            this.canvas.setHeight(height);

            // Scale ratio for repositioning
            const scaleX = width / oldWidth;
            const scaleY = height / oldHeight;

            // Reposition mockup
            if (this.objects.mockup) {
                const mockupScale = Math.min(
                    width / (this.objects.mockup.width || width),
                    height / (this.objects.mockup.height || height)
                );
                this.objects.mockup.set({
                    left: (width - this.objects.mockup.width * mockupScale) / 2,
                    top: (height - this.objects.mockup.height * mockupScale) / 2,
                    scaleX: mockupScale,
                    scaleY: mockupScale
                });
            }

            // Reposition text to center
            if (this.objects.text) {
                this.objects.text.set({
                    left: width / 2,
                    top: height / 2
                });
            }

            // Reposition uploaded image
            if (this.objects.uploadedImage) {
                this.objects.uploadedImage.set({
                    left: this.objects.uploadedImage.left * scaleX,
                    top: this.objects.uploadedImage.top * scaleY
                });
            }

            this.canvas.renderAll();
        },

        /**
         * Get Fabric.js canvas instance
         *
         * @returns {fabric.Canvas}
         */
        getCanvas: function() {
            return this.canvas;
        },

        /**
         * Get text object
         *
         * @returns {fabric.Text}
         */
        getTextObject: function() {
            return this.objects.text;
        },

        /**
         * Update text properties directly
         *
         * @param {object} properties - Properties to update
         */
        updateTextProperties: function(properties) {
            if (!this.objects.text) {
                return;
            }

            this.objects.text.set(properties);
            this.canvas.renderAll();
        },

        /**
         * Animate text property
         *
         * @param {string} property - Property to animate
         * @param {number} endValue - Target value
         * @param {object} options - Animation options
         */
        animateText: function(property, endValue, options) {
            const self = this;

            if (!this.objects.text) {
                return;
            }

            const defaults = {
                duration: 500,
                easing: fabric.util.ease.easeOutCubic,
                onChange: function() {
                    self.canvas.renderAll();
                }
            };

            options = $.extend({}, defaults, options);

            this.objects.text.animate(property, endValue, options);
        },

        /**
         * Dispose of canvas and cleanup
         */
        dispose: function() {
            if (this.canvas) {
                this.canvas.dispose();
                this.canvas = null;
            }

            this.objects = {
                mockup: null,
                text: null,
                textLayers: [],
                uploadedImage: null,
                cropOverlay: null,
                snapGuideH: null,
                snapGuideV: null,
                safeZone: null,
                bleedZone: null
            };

            this.history.states = [];
            this.history.currentIndex = -1;
        },

        // ========================================
        // Image Rotation Methods
        // ========================================

        /**
         * Rotate uploaded image by specified degrees
         *
         * @param {number} degrees - Rotation angle in degrees
         */
        rotateImage: function(degrees) {
            if (!this.objects.uploadedImage) return;

            this.objects.uploadedImage.rotate(degrees);
            this.canvas.renderAll();
            this.saveState();
        },

        /**
         * Set image rotation to specific angle
         *
         * @param {number} angle - Absolute rotation angle (0-360)
         */
        setImageRotation: function(angle) {
            if (!this.objects.uploadedImage) return;

            this.objects.uploadedImage.set({ angle: angle });
            this.canvas.renderAll();
            this.saveState();
        },

        /**
         * Get current image rotation
         *
         * @returns {number} Current rotation angle
         */
        getImageRotation: function() {
            if (!this.objects.uploadedImage) return 0;
            return this.objects.uploadedImage.angle || 0;
        },

        // ========================================
        // Image Flip Methods
        // ========================================

        /**
         * Flip image horizontally
         */
        flipImageHorizontal: function() {
            if (!this.objects.uploadedImage) return;

            const currentFlipX = this.objects.uploadedImage.flipX || false;
            this.objects.uploadedImage.set({ flipX: !currentFlipX });
            this.canvas.renderAll();
            this.saveState();
        },

        /**
         * Flip image vertically
         */
        flipImageVertical: function() {
            if (!this.objects.uploadedImage) return;

            const currentFlipY = this.objects.uploadedImage.flipY || false;
            this.objects.uploadedImage.set({ flipY: !currentFlipY });
            this.canvas.renderAll();
            this.saveState();
        },

        /**
         * Set flip states
         *
         * @param {boolean} flipX - Horizontal flip state
         * @param {boolean} flipY - Vertical flip state
         */
        setImageFlip: function(flipX, flipY) {
            if (!this.objects.uploadedImage) return;

            this.objects.uploadedImage.set({
                flipX: flipX,
                flipY: flipY
            });
            this.canvas.renderAll();
            this.saveState();
        },

        /**
         * Get current flip states
         *
         * @returns {object} { flipX: boolean, flipY: boolean }
         */
        getImageFlip: function() {
            if (!this.objects.uploadedImage) {
                return { flipX: false, flipY: false };
            }
            return {
                flipX: this.objects.uploadedImage.flipX || false,
                flipY: this.objects.uploadedImage.flipY || false
            };
        },

        // ========================================
        // Crop Tool Methods
        // ========================================

        /**
         * Enter crop mode
         */
        enterCropMode: function() {
            if (!this.objects.uploadedImage || this.cropMode.active) return false;

            const img = this.objects.uploadedImage;
            this.cropMode.active = true;
            this.cropMode.originalImage = {
                left: img.left,
                top: img.top,
                scaleX: img.scaleX,
                scaleY: img.scaleY,
                width: img.width,
                height: img.height,
                angle: img.angle,
                clipPath: img.clipPath
            };

            // Make image non-selectable during crop
            img.set({
                selectable: false,
                evented: false
            });

            // Calculate image bounds
            const imgWidth = img.width * img.scaleX;
            const imgHeight = img.height * img.scaleY;
            const imgLeft = img.left - imgWidth / 2;
            const imgTop = img.top - imgHeight / 2;

            // Create crop rectangle (starts at 80% of image size, centered)
            const cropWidth = imgWidth * 0.8;
            const cropHeight = imgHeight * 0.8;

            this.cropMode.cropRect = new fabric.Rect({
                left: img.left,
                top: img.top,
                width: cropWidth,
                height: cropHeight,
                fill: 'rgba(0, 0, 0, 0)',
                stroke: '#00ff00',
                strokeWidth: 2,
                strokeDashArray: [5, 5],
                originX: 'center',
                originY: 'center',
                hasRotatingPoint: false,
                lockRotation: true,
                cornerColor: '#00ff00',
                cornerStyle: 'circle',
                cornerSize: 10,
                transparentCorners: false,
                borderColor: '#00ff00'
            });

            // Add darkened overlay outside crop area
            this.cropMode.overlay = new fabric.Rect({
                left: 0,
                top: 0,
                width: this.options.width,
                height: this.options.height,
                fill: 'rgba(0, 0, 0, 0.5)',
                selectable: false,
                evented: false,
                excludeFromExport: true
            });

            this.canvas.add(this.cropMode.overlay);
            this.canvas.add(this.cropMode.cropRect);
            this.canvas.setActiveObject(this.cropMode.cropRect);

            // Constrain crop rect to image bounds
            const self = this;
            this.canvas.on('object:moving', function cropMoveHandler(e) {
                if (e.target !== self.cropMode.cropRect) return;

                const rect = e.target;
                const rWidth = rect.width * rect.scaleX;
                const rHeight = rect.height * rect.scaleY;

                // Constrain to image bounds
                const minLeft = imgLeft + rWidth / 2;
                const maxLeft = imgLeft + imgWidth - rWidth / 2;
                const minTop = imgTop + rHeight / 2;
                const maxTop = imgTop + imgHeight - rHeight / 2;

                if (rect.left < minLeft) rect.set({ left: minLeft });
                if (rect.left > maxLeft) rect.set({ left: maxLeft });
                if (rect.top < minTop) rect.set({ top: minTop });
                if (rect.top > maxTop) rect.set({ top: maxTop });
            });

            this.canvas.on('object:scaling', function cropScaleHandler(e) {
                if (e.target !== self.cropMode.cropRect) return;

                const rect = e.target;
                const rWidth = rect.width * rect.scaleX;
                const rHeight = rect.height * rect.scaleY;

                // Constrain size to image bounds
                const maxWidth = imgWidth;
                const maxHeight = imgHeight;

                if (rWidth > maxWidth) {
                    rect.set({ scaleX: maxWidth / rect.width });
                }
                if (rHeight > maxHeight) {
                    rect.set({ scaleY: maxHeight / rect.height });
                }
            });

            this.canvas.renderAll();
            return true;
        },

        /**
         * Apply crop
         */
        applyCrop: function() {
            if (!this.cropMode.active || !this.cropMode.cropRect) return false;

            const img = this.objects.uploadedImage;
            const rect = this.cropMode.cropRect;

            // Calculate crop area relative to image
            const imgWidth = img.width * img.scaleX;
            const imgHeight = img.height * img.scaleY;
            const imgLeft = img.left - imgWidth / 2;
            const imgTop = img.top - imgHeight / 2;

            const cropWidth = rect.width * rect.scaleX;
            const cropHeight = rect.height * rect.scaleY;
            const cropLeft = rect.left - cropWidth / 2;
            const cropTop = rect.top - cropHeight / 2;

            // Calculate clip path coordinates relative to image origin
            const clipX = (cropLeft - imgLeft) / img.scaleX;
            const clipY = (cropTop - imgTop) / img.scaleY;
            const clipWidth = cropWidth / img.scaleX;
            const clipHeight = cropHeight / img.scaleY;

            // Create clip path
            const clipPath = new fabric.Rect({
                left: clipX - img.width / 2,
                top: clipY - img.height / 2,
                width: clipWidth,
                height: clipHeight,
                absolutePositioned: false
            });

            img.set({
                clipPath: clipPath,
                selectable: true,
                evented: true
            });

            // Clean up crop mode
            this.canvas.remove(this.cropMode.cropRect);
            this.canvas.remove(this.cropMode.overlay);
            this.cropMode.cropRect = null;
            this.cropMode.overlay = null;
            this.cropMode.active = false;

            // Remove crop event handlers
            this.canvas.off('object:moving');
            this.canvas.off('object:scaling');
            this.setupSnapping(); // Re-setup normal snapping

            this.canvas.renderAll();
            this.saveState();

            return true;
        },

        /**
         * Cancel crop mode
         */
        cancelCrop: function() {
            if (!this.cropMode.active) return false;

            // Restore original image state
            if (this.objects.uploadedImage && this.cropMode.originalImage) {
                this.objects.uploadedImage.set({
                    selectable: true,
                    evented: true
                });
            }

            // Remove crop overlay and rect
            if (this.cropMode.cropRect) {
                this.canvas.remove(this.cropMode.cropRect);
            }
            if (this.cropMode.overlay) {
                this.canvas.remove(this.cropMode.overlay);
            }

            this.cropMode.cropRect = null;
            this.cropMode.overlay = null;
            this.cropMode.originalImage = null;
            this.cropMode.active = false;

            // Remove crop event handlers
            this.canvas.off('object:moving');
            this.canvas.off('object:scaling');
            this.setupSnapping(); // Re-setup normal snapping

            this.canvas.renderAll();
            return true;
        },

        /**
         * Check if crop mode is active
         *
         * @returns {boolean}
         */
        isCropModeActive: function() {
            return this.cropMode.active;
        },

        // ========================================
        // Undo/Redo Methods
        // ========================================

        /**
         * Save current state to history
         */
        saveState: function() {
            // Don't save if crop mode is active
            if (this.cropMode.active) return;

            // Create state snapshot
            const state = this.canvas.toJSON(['selectable', 'evented', 'excludeFromExport']);

            // Remove states after current index if we're in middle of history
            if (this.history.currentIndex < this.history.states.length - 1) {
                this.history.states = this.history.states.slice(0, this.history.currentIndex + 1);
            }

            // Add new state
            this.history.states.push(JSON.stringify(state));
            this.history.currentIndex++;

            // Limit history size
            if (this.history.states.length > this.history.maxStates) {
                this.history.states.shift();
                this.history.currentIndex--;
            }

            // Trigger history change event
            $(document).trigger('nvc:historyChange', {
                canUndo: this.canUndo(),
                canRedo: this.canRedo()
            });
        },

        /**
         * Undo last action
         */
        undo: function() {
            if (!this.canUndo()) return false;

            this.history.currentIndex--;
            this.loadState(this.history.states[this.history.currentIndex]);
            return true;
        },

        /**
         * Redo last undone action
         */
        redo: function() {
            if (!this.canRedo()) return false;

            this.history.currentIndex++;
            this.loadState(this.history.states[this.history.currentIndex]);
            return true;
        },

        /**
         * Check if undo is available
         *
         * @returns {boolean}
         */
        canUndo: function() {
            return this.history.currentIndex > 0;
        },

        /**
         * Check if redo is available
         *
         * @returns {boolean}
         */
        canRedo: function() {
            return this.history.currentIndex < this.history.states.length - 1;
        },

        /**
         * Load state from history
         *
         * @param {string} stateJson - JSON state string
         */
        loadState: function(stateJson) {
            const self = this;
            const state = JSON.parse(stateJson);

            this.canvas.loadFromJSON(state, function() {
                // Restore object references
                self.canvas.getObjects().forEach(function(obj) {
                    if (obj.type === 'image' && !obj.evented) {
                        self.objects.mockup = obj;
                    } else if (obj.type === 'image' && obj.evented) {
                        self.objects.uploadedImage = obj;
                    } else if (obj.type === 'text' || obj.type === 'i-text') {
                        self.objects.text = obj;
                    }
                });

                self.canvas.renderAll();

                // Trigger history change event
                $(document).trigger('nvc:historyChange', {
                    canUndo: self.canUndo(),
                    canRedo: self.canRedo()
                });
            });
        },

        /**
         * Clear history
         */
        clearHistory: function() {
            this.history.states = [];
            this.history.currentIndex = -1;
            this.saveState(); // Save initial state
        },

        // ========================================
        // Design Zones Methods
        // ========================================

        /**
         * Switch to a different design zone
         *
         * @param {string} zoneName - Zone name (front, back, left, right, sleeves)
         */
        switchZone: function(zoneName) {
            if (!['front', 'back', 'left', 'right', 'sleeves'].includes(zoneName)) {
                return false;
            }

            // Save current zone state
            this.designZones[this.activeZone] = this.canvas.toJSON(['selectable', 'evented', 'excludeFromExport']);

            // Switch to new zone
            this.activeZone = zoneName;

            // Load new zone state or create empty canvas
            if (this.designZones[zoneName]) {
                const self = this;
                this.canvas.loadFromJSON(this.designZones[zoneName], function() {
                    self.restoreObjectReferences();
                    self.canvas.renderAll();
                });
            } else {
                this.clear();
                this.createSnapGuides();
                if (this.options.mockupUrl) {
                    this.loadMockup(this.options.mockupUrl);
                }
            }

            // Clear history for new zone
            this.clearHistory();

            return true;
        },

        /**
         * Get current zone name
         *
         * @returns {string}
         */
        getCurrentZone: function() {
            return this.activeZone;
        },

        /**
         * Get all zone data
         *
         * @returns {object}
         */
        getAllZones: function() {
            // Save current zone first
            this.designZones[this.activeZone] = this.canvas.toJSON(['selectable', 'evented', 'excludeFromExport']);
            return this.designZones;
        },

        /**
         * Load all zone data
         *
         * @param {object} zonesData - Zone data object
         */
        loadAllZones: function(zonesData) {
            this.designZones = zonesData;
            if (zonesData[this.activeZone]) {
                const self = this;
                this.canvas.loadFromJSON(zonesData[this.activeZone], function() {
                    self.restoreObjectReferences();
                    self.canvas.renderAll();
                });
            }
        },

        /**
         * Restore object references after loading state
         */
        restoreObjectReferences: function() {
            const self = this;
            this.objects.text = null;
            this.objects.uploadedImage = null;
            this.objects.textLayers = [];

            this.canvas.getObjects().forEach(function(obj) {
                if (obj.type === 'image' && !obj.evented) {
                    self.objects.mockup = obj;
                } else if (obj.type === 'image' && obj.evented) {
                    self.objects.uploadedImage = obj;
                } else if (obj.type === 'text' || obj.type === 'i-text') {
                    if (!self.objects.text) {
                        self.objects.text = obj;
                    }
                    self.objects.textLayers.push(obj);
                } else if (obj.type === 'line' && obj.stroke === '#00ff00') {
                    if (obj.x1 === obj.x2) {
                        self.objects.snapGuideV = obj;
                    } else {
                        self.objects.snapGuideH = obj;
                    }
                }
            });
        },

        // ========================================
        // Safe Zone & Bleed Visualization
        // ========================================

        /**
         * Show safe zone overlay
         *
         * @param {number} margin - Safe zone margin in pixels
         */
        showSafeZone: function(margin) {
            margin = margin || 20;

            // Remove existing safe zone
            if (this.objects.safeZone) {
                this.canvas.remove(this.objects.safeZone);
            }

            // Create safe zone rectangle
            this.objects.safeZone = new fabric.Rect({
                left: margin,
                top: margin,
                width: this.options.width - margin * 2,
                height: this.options.height - margin * 2,
                fill: 'transparent',
                stroke: '#00ff00',
                strokeWidth: 1,
                strokeDashArray: [10, 5],
                selectable: false,
                evented: false,
                excludeFromExport: true
            });

            this.canvas.add(this.objects.safeZone);
            this.canvas.bringToFront(this.objects.safeZone);
            this.canvas.renderAll();
        },

        /**
         * Hide safe zone overlay
         */
        hideSafeZone: function() {
            if (this.objects.safeZone) {
                this.canvas.remove(this.objects.safeZone);
                this.objects.safeZone = null;
                this.canvas.renderAll();
            }
        },

        /**
         * Show bleed area overlay
         *
         * @param {number} bleed - Bleed area size in pixels
         */
        showBleedArea: function(bleed) {
            bleed = bleed || 10;

            // Remove existing bleed zone
            if (this.objects.bleedZone) {
                this.canvas.remove(this.objects.bleedZone);
            }

            // Create bleed zone rectangle (outside canvas bounds visually)
            this.objects.bleedZone = new fabric.Rect({
                left: bleed,
                top: bleed,
                width: this.options.width - bleed * 2,
                height: this.options.height - bleed * 2,
                fill: 'transparent',
                stroke: '#ff0000',
                strokeWidth: 1,
                strokeDashArray: [5, 5],
                selectable: false,
                evented: false,
                excludeFromExport: true
            });

            this.canvas.add(this.objects.bleedZone);
            this.canvas.bringToFront(this.objects.bleedZone);
            this.canvas.renderAll();
        },

        /**
         * Hide bleed area overlay
         */
        hideBleedArea: function() {
            if (this.objects.bleedZone) {
                this.canvas.remove(this.objects.bleedZone);
                this.objects.bleedZone = null;
                this.canvas.renderAll();
            }
        },

        // ========================================
        // Text Enhancements
        // ========================================

        /**
         * Add a new text layer
         *
         * @param {object} design - Text design config
         * @returns {fabric.Text} The created text object
         */
        addTextLayer: function(design) {
            const text = new fabric.IText(design.text || 'New Text', {
                left: this.options.width / 2,
                top: this.options.height / 2,
                fontFamily: design.font || 'Pacifico',
                fontSize: design.fontSize || 48,
                fill: design.color || '#ffffff',
                textAlign: design.textAlign || 'center',
                originX: 'center',
                originY: 'center',
                selectable: true,
                evented: true,
                hasControls: true,
                hasBorders: true,
                cornerColor: '#00ffff',
                cornerStyle: 'circle',
                cornerSize: 12,
                transparentCorners: false,
                borderColor: '#00ffff'
            });

            // Apply letter spacing if provided
            if (design.letterSpacing) {
                text.set({ charSpacing: design.letterSpacing * 10 });
            }

            this.objects.textLayers.push(text);
            this.canvas.add(text);
            this.canvas.bringToFront(text);
            this.canvas.setActiveObject(text);
            this.canvas.renderAll();
            this.saveState();

            return text;
        },

        /**
         * Remove a text layer
         *
         * @param {number} index - Layer index
         */
        removeTextLayer: function(index) {
            if (index >= 0 && index < this.objects.textLayers.length) {
                const textObj = this.objects.textLayers[index];
                this.canvas.remove(textObj);
                this.objects.textLayers.splice(index, 1);

                // Update main text reference
                if (this.objects.text === textObj) {
                    this.objects.text = this.objects.textLayers[0] || null;
                }

                this.canvas.renderAll();
                this.saveState();
            }
        },

        /**
         * Set text alignment
         *
         * @param {string} alignment - 'left', 'center', or 'right'
         */
        setTextAlignment: function(alignment) {
            if (!this.objects.text) return;

            const text = this.objects.text;
            const currentLeft = text.left;
            const currentWidth = text.width * text.scaleX;

            // Update text alignment and origin
            let newOriginX = 'center';
            let newLeft = currentLeft;

            switch (alignment) {
                case 'left':
                    newOriginX = 'left';
                    // Adjust position to keep text in similar visual position
                    if (text.originX === 'center') {
                        newLeft = currentLeft - currentWidth / 2;
                    } else if (text.originX === 'right') {
                        newLeft = currentLeft - currentWidth;
                    }
                    break;
                case 'right':
                    newOriginX = 'right';
                    if (text.originX === 'center') {
                        newLeft = currentLeft + currentWidth / 2;
                    } else if (text.originX === 'left') {
                        newLeft = currentLeft + currentWidth;
                    }
                    break;
                case 'center':
                default:
                    newOriginX = 'center';
                    if (text.originX === 'left') {
                        newLeft = currentLeft + currentWidth / 2;
                    } else if (text.originX === 'right') {
                        newLeft = currentLeft - currentWidth / 2;
                    }
                    break;
            }

            text.set({
                textAlign: alignment,
                originX: newOriginX,
                left: newLeft
            });

            text.setCoords();
            this.canvas.renderAll();
            this.saveState();
        },

        /**
         * Set letter spacing
         *
         * @param {number} spacing - Spacing value (-100 to 100)
         */
        setLetterSpacing: function(spacing) {
            if (!this.objects.text) return;

            // Fabric.js uses charSpacing in 1/1000 em units
            this.objects.text.set({ charSpacing: spacing * 10 });
            this.canvas.renderAll();
            this.saveState();
        },

        /**
         * Stored curved text group reference
         */
        curvedTextGroup: null,

        /**
         * Apply curved text effect
         *
         * @param {number} curvature - Curvature value (-100 to 100, 0 = straight)
         */
        setCurvedText: function(curvature) {
            if (!this.objects.text) return;

            const self = this;
            const textObj = this.objects.text;

            // Store curvature value
            textObj.curvature = curvature;

            // If curvature is 0, show normal text
            if (curvature === 0) {
                // Remove curved text group if exists
                if (this.curvedTextGroup) {
                    this.canvas.remove(this.curvedTextGroup);
                    this.curvedTextGroup = null;
                }
                // Show original text
                textObj.set({ visible: true });
                this.canvas.renderAll();
                this.saveState();
                return;
            }

            // Hide original text
            textObj.set({ visible: false });

            // Remove existing curved text group
            if (this.curvedTextGroup) {
                this.canvas.remove(this.curvedTextGroup);
            }

            // Create curved text
            const text = textObj.text || '';
            if (!text) {
                this.canvas.renderAll();
                return;
            }

            const fontSize = textObj.fontSize || 48;
            const fontFamily = textObj.fontFamily || 'Pacifico';
            const fill = textObj.fill || '#ffffff';
            const centerX = textObj.left;
            const centerY = textObj.top;

            // Calculate radius based on curvature
            // Higher curvature = smaller radius = more curve
            const radius = Math.max(50, 5000 / Math.abs(curvature));
            const isArcUp = curvature > 0;

            // Create individual letter objects
            const letters = [];
            const letterSpacing = textObj.charSpacing ? textObj.charSpacing / 10 : 0;

            // Measure total text width
            const tempText = new fabric.Text(text, {
                fontSize: fontSize,
                fontFamily: fontFamily
            });
            const textWidth = tempText.width + (text.length - 1) * letterSpacing;

            // Calculate angle span
            const angleSpan = (textWidth / radius) * (180 / Math.PI);
            const startAngle = isArcUp ? (180 + angleSpan / 2) : (360 - angleSpan / 2);

            let currentAngle = startAngle;
            let accumulatedWidth = 0;

            for (let i = 0; i < text.length; i++) {
                const char = text[i];
                if (char === ' ') {
                    accumulatedWidth += fontSize * 0.3 + letterSpacing;
                    continue;
                }

                // Create letter
                const letter = new fabric.Text(char, {
                    fontSize: fontSize,
                    fontFamily: fontFamily,
                    fill: fill,
                    originX: 'center',
                    originY: 'center'
                });

                // Calculate position on arc
                const charWidth = letter.width;
                const charAngle = (accumulatedWidth + charWidth / 2) / radius * (180 / Math.PI);
                const angle = isArcUp
                    ? startAngle - charAngle
                    : startAngle + charAngle;

                const angleRad = angle * Math.PI / 180;

                // Position calculation
                let x, y, rotation;
                if (isArcUp) {
                    x = centerX + radius * Math.cos(angleRad);
                    y = centerY - radius - radius * Math.sin(angleRad);
                    rotation = 90 - angle;
                } else {
                    x = centerX + radius * Math.cos(angleRad);
                    y = centerY + radius - radius * Math.sin(angleRad);
                    rotation = angle - 90;
                }

                letter.set({
                    left: x,
                    top: y,
                    angle: rotation,
                    selectable: false,
                    evented: false
                });

                letters.push(letter);
                accumulatedWidth += charWidth + letterSpacing;
            }

            // Create group from letters
            if (letters.length > 0) {
                this.curvedTextGroup = new fabric.Group(letters, {
                    left: centerX,
                    top: centerY,
                    originX: 'center',
                    originY: 'center',
                    selectable: true,
                    evented: true,
                    hasControls: true,
                    hasBorders: true,
                    cornerColor: '#00ffff',
                    cornerStyle: 'circle',
                    cornerSize: 12,
                    transparentCorners: false,
                    borderColor: '#00ffff'
                });

                // Copy shadow if exists
                if (textObj.shadow) {
                    this.curvedTextGroup.set({ shadow: textObj.shadow });
                }

                this.canvas.add(this.curvedTextGroup);

                // Sync curved text position with original text (only add listener once)
                if (!this._curvedTextMovingHandler) {
                    this._curvedTextMovingHandler = function(e) {
                        if (e.target === self.curvedTextGroup && self.objects.text) {
                            self.objects.text.set({
                                left: e.target.left,
                                top: e.target.top
                            });
                        }
                    };
                    this.canvas.on('object:moving', this._curvedTextMovingHandler);
                }
            }

            this.canvas.renderAll();
            this.saveState();
        },

        // ========================================
        // Layer Management
        // ========================================

        /**
         * Get all layers info
         *
         * @returns {array} Array of layer info objects
         */
        getLayers: function() {
            const layers = [];
            const self = this;

            this.canvas.getObjects().forEach(function(obj, index) {
                if (obj.excludeFromExport) return;

                let type = 'unknown';
                let name = 'Layer ' + index;

                if (obj === self.objects.mockup) {
                    type = 'mockup';
                    name = 'Background';
                } else if (obj === self.objects.uploadedImage) {
                    type = 'image';
                    name = 'Uploaded Image';
                } else if (obj.type === 'text' || obj.type === 'i-text') {
                    type = 'text';
                    name = obj.text.substring(0, 20) || 'Text';
                }

                layers.push({
                    index: index,
                    type: type,
                    name: name,
                    visible: obj.visible !== false,
                    locked: !obj.selectable,
                    object: obj
                });
            });

            return layers.reverse(); // Top layer first
        },

        /**
         * Move layer up (bring forward)
         *
         * @param {number} index - Layer index
         */
        moveLayerUp: function(index) {
            const objects = this.canvas.getObjects();
            if (index >= 0 && index < objects.length - 1) {
                const obj = objects[index];
                this.canvas.bringForward(obj);
                this.canvas.renderAll();
                this.saveState();
            }
        },

        /**
         * Move layer down (send backward)
         *
         * @param {number} index - Layer index
         */
        moveLayerDown: function(index) {
            const objects = this.canvas.getObjects();
            if (index > 0 && index < objects.length) {
                const obj = objects[index];
                this.canvas.sendBackwards(obj);
                this.canvas.renderAll();
                this.saveState();
            }
        },

        /**
         * Toggle layer visibility
         *
         * @param {number} index - Layer index
         */
        toggleLayerVisibility: function(index) {
            const objects = this.canvas.getObjects();
            if (index >= 0 && index < objects.length) {
                const obj = objects[index];
                obj.set({ visible: !obj.visible });
                this.canvas.renderAll();
            }
        },

        /**
         * Toggle layer lock
         *
         * @param {number} index - Layer index
         */
        toggleLayerLock: function(index) {
            const objects = this.canvas.getObjects();
            if (index >= 0 && index < objects.length) {
                const obj = objects[index];
                const isLocked = !obj.selectable;
                obj.set({
                    selectable: isLocked,
                    evented: isLocked
                });
                this.canvas.renderAll();
            }
        },

        // ========================================
        // Laser Print Effect Methods
        // ========================================

        /**
         * Laser effect configuration
         */
        laserEffect: {
            enabled: false,
            style: 'engraved', // 'engraved' or 'burn'
            material: 'wood',
            intensity: 50,
            applyToText: true
        },

        /**
         * Material color configurations for laser effects
         */
        materialColors: {
            wood: {
                base: '#8b7355',
                engraved: '#3d2914',
                burn: '#2a1a0a',
                highlight: '#d4a574'
            },
            metal: {
                base: '#71797E',
                engraved: '#1a1a1a',
                burn: '#2d2d2d',
                highlight: '#a8a8a8'
            },
            acrylic: {
                base: '#e8e8e8',
                engraved: '#ffffff',
                burn: '#d0d0d0',
                highlight: '#ffffff'
            },
            leather: {
                base: '#8B4513',
                engraved: '#3d1f0a',
                burn: '#1a0d05',
                highlight: '#c9a06a'
            },
            glass: {
                base: '#c8dcff',
                engraved: '#ffffff',
                burn: '#e8e8e8',
                highlight: '#ffffff'
            },
            plastic: {
                base: '#2a2a2a',
                engraved: '#0a0a0a',
                burn: '#1a1a1a',
                highlight: '#4a4a4a'
            }
        },

        /**
         * Enable or disable laser effect
         *
         * @param {boolean} enabled - Whether to enable the effect
         */
        setLaserEnabled: function(enabled) {
            this.laserEffect.enabled = enabled;
            this.applyLaserEffect();
        },

        /**
         * Set laser effect style
         *
         * @param {string} style - 'engraved' or 'burn'
         */
        setLaserStyle: function(style) {
            this.laserEffect.style = style;
            if (this.laserEffect.enabled) {
                this.applyLaserEffect();
            }
        },

        /**
         * Set laser effect material
         *
         * @param {string} material - Material name
         */
        setLaserMaterial: function(material) {
            this.laserEffect.material = material;
            if (this.laserEffect.enabled) {
                this.applyLaserEffect();
            }
        },

        /**
         * Set laser effect intensity
         *
         * @param {number} intensity - Intensity value (0-100)
         */
        setLaserIntensity: function(intensity) {
            this.laserEffect.intensity = intensity;
            if (this.laserEffect.enabled) {
                this.applyLaserEffect();
            }
        },

        /**
         * Set whether to apply laser effect to text
         *
         * @param {boolean} apply - Whether to apply to text
         */
        setLaserApplyToText: function(apply) {
            this.laserEffect.applyToText = apply;
            if (this.laserEffect.enabled) {
                this.applyLaserEffect();
            }
        },

        /**
         * Apply laser effect to canvas objects
         */
        applyLaserEffect: function() {
            const self = this;

            if (!this.laserEffect.enabled) {
                // Remove laser effect
                this.removeLaserEffect();
                return;
            }

            const material = this.materialColors[this.laserEffect.material] || this.materialColors.wood;
            const intensity = this.laserEffect.intensity / 100;
            const style = this.laserEffect.style;

            // Apply to uploaded image
            if (this.objects.uploadedImage) {
                this.applyLaserToObject(this.objects.uploadedImage, material, intensity, style);
            }

            // Apply to text if enabled
            if (this.laserEffect.applyToText && this.objects.text) {
                this.applyLaserToObject(this.objects.text, material, intensity, style);
            }

            // Apply to all text layers
            if (this.laserEffect.applyToText && this.objects.textLayers) {
                this.objects.textLayers.forEach(function(textObj) {
                    self.applyLaserToObject(textObj, material, intensity, style);
                });
            }

            this.canvas.renderAll();
            this.saveState();
        },

        /**
         * Apply laser effect to a single object
         *
         * @param {fabric.Object} obj - The object to apply effect to
         * @param {object} material - Material color config
         * @param {number} intensity - Effect intensity (0-1)
         * @param {string} style - Effect style ('engraved' or 'burn')
         */
        applyLaserToObject: function(obj, material, intensity, style) {
            if (!obj) return;

            // Store original color if not already stored
            if (!obj._originalFill) {
                obj._originalFill = obj.fill || '#000000';
            }

            // Calculate effect color based on style and intensity
            let effectColor;
            if (style === 'engraved') {
                effectColor = this.blendColors(material.base, material.engraved, intensity);
            } else { // burn
                effectColor = this.blendColors(material.highlight, material.burn, intensity);
            }

            // Apply color
            obj.set({ fill: effectColor });

            // Apply filters for images
            if (obj.type === 'image') {
                obj.filters = obj.filters || [];

                // Remove existing laser filters
                obj.filters = obj.filters.filter(function(f) {
                    return !f._isLaserFilter;
                });

                // Add grayscale for engraved look
                if (style === 'engraved') {
                    const grayscale = new fabric.Image.filters.Grayscale();
                    grayscale._isLaserFilter = true;
                    obj.filters.push(grayscale);

                    // Add contrast based on intensity
                    const contrast = new fabric.Image.filters.Contrast({
                        contrast: 0.2 + (intensity * 0.4)
                    });
                    contrast._isLaserFilter = true;
                    obj.filters.push(contrast);

                    // Darken the image
                    const brightness = new fabric.Image.filters.Brightness({
                        brightness: -0.1 - (intensity * 0.3)
                    });
                    brightness._isLaserFilter = true;
                    obj.filters.push(brightness);
                } else { // burn effect
                    // Sepia for burn look
                    const sepia = new fabric.Image.filters.Sepia();
                    sepia._isLaserFilter = true;
                    obj.filters.push(sepia);

                    // Increase contrast
                    const contrast = new fabric.Image.filters.Contrast({
                        contrast: 0.3 + (intensity * 0.3)
                    });
                    contrast._isLaserFilter = true;
                    obj.filters.push(contrast);

                    // Darken based on intensity
                    const brightness = new fabric.Image.filters.Brightness({
                        brightness: -0.2 - (intensity * 0.2)
                    });
                    brightness._isLaserFilter = true;
                    obj.filters.push(brightness);
                }

                obj.applyFilters();
            }

            // Apply shadow for depth effect
            const shadowIntensity = intensity * 2;
            obj.set({
                shadow: {
                    color: style === 'engraved' ? 'rgba(0,0,0,0.5)' : 'rgba(139,69,19,0.5)',
                    blur: 2 + (shadowIntensity * 2),
                    offsetX: style === 'engraved' ? 1 : 0,
                    offsetY: style === 'engraved' ? 1 : 0
                }
            });
        },

        /**
         * Remove laser effect from all objects
         */
        removeLaserEffect: function() {
            const self = this;

            // Remove from uploaded image
            if (this.objects.uploadedImage) {
                this.removeLaserFromObject(this.objects.uploadedImage);
            }

            // Remove from text
            if (this.objects.text) {
                this.removeLaserFromObject(this.objects.text);
            }

            // Remove from all text layers
            if (this.objects.textLayers) {
                this.objects.textLayers.forEach(function(textObj) {
                    self.removeLaserFromObject(textObj);
                });
            }

            this.canvas.renderAll();
        },

        /**
         * Remove laser effect from a single object
         *
         * @param {fabric.Object} obj - The object to remove effect from
         */
        removeLaserFromObject: function(obj) {
            if (!obj) return;

            // Restore original color
            if (obj._originalFill) {
                obj.set({ fill: obj._originalFill });
                delete obj._originalFill;
            }

            // Remove filters from images
            if (obj.type === 'image' && obj.filters) {
                obj.filters = obj.filters.filter(function(f) {
                    return !f._isLaserFilter;
                });
                obj.applyFilters();
            }

            // Remove shadow
            obj.set({ shadow: null });
        },

        /**
         * Blend two colors
         *
         * @param {string} color1 - First color (hex)
         * @param {string} color2 - Second color (hex)
         * @param {number} ratio - Blend ratio (0-1)
         * @returns {string} Blended color (hex)
         */
        blendColors: function(color1, color2, ratio) {
            const hex = function(x) {
                x = x.toString(16);
                return (x.length === 1) ? '0' + x : x;
            };

            const r1 = parseInt(color1.substring(1, 3), 16);
            const g1 = parseInt(color1.substring(3, 5), 16);
            const b1 = parseInt(color1.substring(5, 7), 16);

            const r2 = parseInt(color2.substring(1, 3), 16);
            const g2 = parseInt(color2.substring(3, 5), 16);
            const b2 = parseInt(color2.substring(5, 7), 16);

            const r = Math.round(r1 + (r2 - r1) * ratio);
            const g = Math.round(g1 + (g2 - g1) * ratio);
            const b = Math.round(b1 + (b2 - b1) * ratio);

            return '#' + hex(r) + hex(g) + hex(b);
        },

        /**
         * Get current laser effect configuration
         *
         * @returns {object} Laser effect config
         */
        getLaserConfig: function() {
            return {
                enabled: this.laserEffect.enabled,
                style: this.laserEffect.style,
                material: this.laserEffect.material,
                intensity: this.laserEffect.intensity,
                applyToText: this.laserEffect.applyToText
            };
        }
    };

})(jQuery);
