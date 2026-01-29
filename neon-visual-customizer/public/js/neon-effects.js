/**
 * Neon Visual Customizer - Neon Effects Module
 *
 * SVG/Canvas-based neon glow effects with animations
 *
 * @package Neon_Visual_Customizer
 * @since   1.0.0
 */

(function($) {
    'use strict';

    /**
     * Neon Effects Module
     */
    window.NVCNeonEffects = {
        /**
         * Canvas engine reference
         */
        canvasEngine: null,

        /**
         * Current animation
         */
        currentAnimation: 'static',

        /**
         * Animation timeline (GSAP)
         */
        timeline: null,

        /**
         * Animation frame ID
         */
        animationFrameId: null,

        /**
         * Is animation running
         */
        isAnimating: false,

        /**
         * Glow layers for multi-layer effect
         */
        glowLayers: [],

        /**
         * Initialize neon effects
         *
         * @param {object} canvasEngine - Canvas engine instance
         */
        init: function(canvasEngine) {
            this.canvasEngine = canvasEngine;

            // Create GSAP timeline if available
            if (typeof gsap !== 'undefined') {
                this.timeline = gsap.timeline({ repeat: -1 });
            }

            return this;
        },

        /**
         * Apply neon effect to design
         *
         * @param {object} design - Design configuration
         */
        apply: function(design) {
            if (!this.canvasEngine || !this.canvasEngine.getTextObject()) {
                return;
            }

            const textObject = this.canvasEngine.getTextObject();
            const curvedTextGroup = this.canvasEngine.curvedTextGroup;
            const glowColor = design.glowColor || '#ff0080';
            const glowStrength = design.glowStrength || 20;
            const tubeColor = design.tubeColor || '#ffffff';

            // Apply multi-layer glow effect to text object
            this.applyMultiLayerGlow(textObject, glowColor, glowStrength, tubeColor);

            // Also apply to curved text group if it exists
            if (curvedTextGroup) {
                this.applyMultiLayerGlow(curvedTextGroup, glowColor, glowStrength, tubeColor);
            }

            // Apply animation if set
            if (design.animation && design.animation !== 'static') {
                this.setAnimation(design.animation);
            }
        },

        /**
         * Apply multi-layer glow effect for realistic neon look
         *
         * @param {fabric.Text} textObject - Fabric text object
         * @param {string} glowColor - Glow color
         * @param {number} glowStrength - Glow strength/blur
         * @param {string} tubeColor - Tube/fill color
         */
        applyMultiLayerGlow: function(textObject, glowColor, glowStrength, tubeColor) {
            if (!textObject) {
                return;
            }

            // Determine if tube should be visible or transparent
            const fillColor = tubeColor === 'transparent' ? 'transparent' : tubeColor;

            // Create multi-layer shadow for realistic glow
            // Layer 1: Soft outer glow
            const outerGlow = {
                color: glowColor,
                blur: glowStrength * 2,
                offsetX: 0,
                offsetY: 0
            };

            // Apply to text object
            textObject.set({
                fill: fillColor,
                stroke: this.lightenColor(glowColor, 30),
                strokeWidth: 1,
                shadow: outerGlow
            });

            this.canvasEngine.getCanvas().renderAll();

            // Store glow settings for animations
            this.glowSettings = {
                color: glowColor,
                strength: glowStrength,
                tubeColor: tubeColor
            };
        },

        /**
         * Set animation type
         *
         * @param {string} animationType - Animation type: static, flicker, pulse, glow
         */
        setAnimation: function(animationType) {
            // Stop current animation
            this.stopAnimation();

            this.currentAnimation = animationType;

            // Start new animation
            switch (animationType) {
                case 'flicker':
                    this.startFlickerAnimation();
                    break;
                case 'pulse':
                    this.startPulseAnimation();
                    break;
                case 'glow':
                    this.startBreathingGlow();
                    break;
                case 'static':
                default:
                    // No animation needed
                    break;
            }
        },

        /**
         * Start flicker animation (realistic neon flicker)
         */
        startFlickerAnimation: function() {
            const self = this;
            const textObject = this.canvasEngine.getTextObject();

            if (!textObject) {
                return;
            }

            this.isAnimating = true;

            // Flicker pattern - random intensity changes
            const flicker = function() {
                if (!self.isAnimating) {
                    return;
                }

                // Random opacity flicker
                const intensity = 0.7 + Math.random() * 0.3;
                const glowMultiplier = 0.5 + Math.random() * 0.5;

                textObject.set({
                    opacity: intensity,
                    shadow: {
                        color: self.glowSettings.color,
                        blur: self.glowSettings.strength * glowMultiplier,
                        offsetX: 0,
                        offsetY: 0
                    }
                });

                self.canvasEngine.getCanvas().renderAll();

                // Random flicker timing
                const nextFlicker = 50 + Math.random() * 150;
                setTimeout(flicker, nextFlicker);
            };

            flicker();
        },

        /**
         * Start pulse animation (smooth pulsing glow)
         */
        startPulseAnimation: function() {
            const self = this;
            const textObject = this.canvasEngine.getTextObject();

            if (!textObject) {
                return;
            }

            this.isAnimating = true;

            if (typeof gsap !== 'undefined') {
                // Use GSAP for smooth animation
                const minGlow = this.glowSettings.strength * 0.5;
                const maxGlow = this.glowSettings.strength * 1.5;

                this.timeline = gsap.timeline({ repeat: -1, yoyo: true });

                const updateGlow = { value: minGlow };

                this.timeline.to(updateGlow, {
                    value: maxGlow,
                    duration: 1,
                    ease: 'sine.inOut',
                    onUpdate: function() {
                        if (!self.isAnimating) {
                            return;
                        }

                        textObject.set({
                            shadow: {
                                color: self.glowSettings.color,
                                blur: updateGlow.value,
                                offsetX: 0,
                                offsetY: 0
                            }
                        });

                        self.canvasEngine.getCanvas().renderAll();
                    }
                });
            } else {
                // Fallback animation without GSAP
                let direction = 1;
                let currentGlow = this.glowSettings.strength;
                const minGlow = this.glowSettings.strength * 0.5;
                const maxGlow = this.glowSettings.strength * 1.5;
                const step = (maxGlow - minGlow) / 30;

                const pulse = function() {
                    if (!self.isAnimating) {
                        return;
                    }

                    currentGlow += step * direction;

                    if (currentGlow >= maxGlow) {
                        direction = -1;
                    } else if (currentGlow <= minGlow) {
                        direction = 1;
                    }

                    textObject.set({
                        shadow: {
                            color: self.glowSettings.color,
                            blur: currentGlow,
                            offsetX: 0,
                            offsetY: 0
                        }
                    });

                    self.canvasEngine.getCanvas().renderAll();

                    self.animationFrameId = requestAnimationFrame(pulse);
                };

                pulse();
            }
        },

        /**
         * Start breathing glow animation (subtle smooth glow variation)
         */
        startBreathingGlow: function() {
            const self = this;
            const textObject = this.canvasEngine.getTextObject();

            if (!textObject) {
                return;
            }

            this.isAnimating = true;

            if (typeof gsap !== 'undefined') {
                const minOpacity = 0.8;
                const maxOpacity = 1;
                const minGlow = this.glowSettings.strength * 0.8;
                const maxGlow = this.glowSettings.strength * 1.2;

                const updateValues = {
                    opacity: minOpacity,
                    glow: minGlow
                };

                this.timeline = gsap.timeline({ repeat: -1, yoyo: true });

                this.timeline.to(updateValues, {
                    opacity: maxOpacity,
                    glow: maxGlow,
                    duration: 2,
                    ease: 'sine.inOut',
                    onUpdate: function() {
                        if (!self.isAnimating) {
                            return;
                        }

                        textObject.set({
                            opacity: updateValues.opacity,
                            shadow: {
                                color: self.glowSettings.color,
                                blur: updateValues.glow,
                                offsetX: 0,
                                offsetY: 0
                            }
                        });

                        self.canvasEngine.getCanvas().renderAll();
                    }
                });
            } else {
                // Simple breathing animation without GSAP
                let phase = 0;
                const breathe = function() {
                    if (!self.isAnimating) {
                        return;
                    }

                    phase += 0.02;
                    const breathFactor = (Math.sin(phase) + 1) / 2; // 0 to 1
                    const currentGlow = self.glowSettings.strength * (0.8 + breathFactor * 0.4);
                    const currentOpacity = 0.8 + breathFactor * 0.2;

                    textObject.set({
                        opacity: currentOpacity,
                        shadow: {
                            color: self.glowSettings.color,
                            blur: currentGlow,
                            offsetX: 0,
                            offsetY: 0
                        }
                    });

                    self.canvasEngine.getCanvas().renderAll();

                    self.animationFrameId = requestAnimationFrame(breathe);
                };

                breathe();
            }
        },

        /**
         * Stop current animation
         */
        stopAnimation: function() {
            this.isAnimating = false;

            // Kill GSAP timeline
            if (this.timeline) {
                this.timeline.kill();
                this.timeline = null;
            }

            // Cancel animation frame
            if (this.animationFrameId) {
                cancelAnimationFrame(this.animationFrameId);
                this.animationFrameId = null;
            }

            // Reset to static state
            const textObject = this.canvasEngine ? this.canvasEngine.getTextObject() : null;
            if (textObject && this.glowSettings) {
                textObject.set({
                    opacity: 1,
                    shadow: {
                        color: this.glowSettings.color,
                        blur: this.glowSettings.strength,
                        offsetX: 0,
                        offsetY: 0
                    }
                });

                this.canvasEngine.getCanvas().renderAll();
            }
        },

        /**
         * Lighten a hex color
         *
         * @param {string} color - Hex color
         * @param {number} percent - Lighten percentage
         * @returns {string}
         */
        lightenColor: function(color, percent) {
            const num = parseInt(color.replace('#', ''), 16);
            const amt = Math.round(2.55 * percent);
            const R = Math.min(255, (num >> 16) + amt);
            const G = Math.min(255, ((num >> 8) & 0x00FF) + amt);
            const B = Math.min(255, (num & 0x0000FF) + amt);

            return '#' + (0x1000000 + R * 0x10000 + G * 0x100 + B).toString(16).slice(1);
        },

        /**
         * Darken a hex color
         *
         * @param {string} color - Hex color
         * @param {number} percent - Darken percentage
         * @returns {string}
         */
        darkenColor: function(color, percent) {
            const num = parseInt(color.replace('#', ''), 16);
            const amt = Math.round(2.55 * percent);
            const R = Math.max(0, (num >> 16) - amt);
            const G = Math.max(0, ((num >> 8) & 0x00FF) - amt);
            const B = Math.max(0, (num & 0x0000FF) - amt);

            return '#' + (0x1000000 + R * 0x10000 + G * 0x100 + B).toString(16).slice(1);
        },

        /**
         * Convert hex to RGBA
         *
         * @param {string} hex - Hex color
         * @param {number} alpha - Alpha value (0-1)
         * @returns {string}
         */
        hexToRgba: function(hex, alpha) {
            const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
            if (!result) {
                return hex;
            }

            const r = parseInt(result[1], 16);
            const g = parseInt(result[2], 16);
            const b = parseInt(result[3], 16);

            return `rgba(${r}, ${g}, ${b}, ${alpha})`;
        },

        /**
         * Get complementary color
         *
         * @param {string} hex - Hex color
         * @returns {string}
         */
        getComplementaryColor: function(hex) {
            const num = parseInt(hex.replace('#', ''), 16);
            const comp = 0xFFFFFF ^ num;
            return '#' + comp.toString(16).padStart(6, '0');
        },

        /**
         * Generate neon color palette
         *
         * @param {string} baseColor - Base hex color
         * @returns {object}
         */
        generateNeonPalette: function(baseColor) {
            return {
                base: baseColor,
                light: this.lightenColor(baseColor, 30),
                dark: this.darkenColor(baseColor, 20),
                glow: this.lightenColor(baseColor, 50),
                tube: '#ffffff'
            };
        },

        /**
         * Cleanup and destroy
         */
        destroy: function() {
            this.stopAnimation();
            this.canvasEngine = null;
            this.glowSettings = null;
            this.glowLayers = [];
        }
    };

})(jQuery);
