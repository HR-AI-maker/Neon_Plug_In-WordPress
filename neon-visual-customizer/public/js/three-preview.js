/**
 * Neon Visual Customizer - Three.js 3D Preview
 *
 * Complete 3D preview functionality with product-specific models
 *
 * @package Neon_Visual_Customizer
 * @since   2.0.0
 */

(function($) {
    'use strict';

    /**
     * Three.js Preview Module
     */
    window.NVCThreePreview = {
        /**
         * Three.js scene
         */
        scene: null,

        /**
         * Three.js camera
         */
        camera: null,

        /**
         * Three.js renderer
         */
        renderer: null,

        /**
         * Container element
         */
        container: null,

        /**
         * Animation frame ID
         */
        animationFrameId: null,

        /**
         * Product mesh
         */
        productMesh: null,

        /**
         * Texture from canvas
         */
        canvasTexture: null,

        /**
         * Controls
         */
        controls: null,

        /**
         * Is initialized
         */
        isInitialized: false,

        /**
         * Current design
         */
        currentDesign: null,

        /**
         * Product type
         */
        productType: 'neon_sign',

        /**
         * Auto-rotate enabled
         */
        autoRotate: false,

        /**
         * Current view angle
         */
        currentView: 'front',

        /**
         * Orbit control state
         */
        orbitState: {
            isDragging: false,
            previousMousePosition: { x: 0, y: 0 },
            rotation: { x: 0, y: 0 }
        },

        /**
         * Product configurations
         */
        productConfigs: {
            mug: {
                geometry: 'cylinder',
                params: {
                    radiusTop: 0.8,
                    radiusBottom: 0.7,
                    height: 1.5,
                    radialSegments: 64,
                    heightSegments: 1,
                    openEnded: false
                },
                textureWrap: 'cylindrical',
                cameraDistance: 4,
                views: {
                    front: { y: 0 },
                    back: { y: Math.PI },
                    left: { y: -Math.PI / 2 },
                    right: { y: Math.PI / 2 }
                }
            },
            bottle: {
                geometry: 'tapered_cylinder',
                params: {
                    radiusTop: 0.3,
                    radiusBottom: 0.6,
                    height: 2.5,
                    radialSegments: 64,
                    heightSegments: 1,
                    openEnded: false
                },
                textureWrap: 'cylindrical',
                cameraDistance: 5,
                views: {
                    front: { y: 0 },
                    back: { y: Math.PI },
                    left: { y: -Math.PI / 2 },
                    right: { y: Math.PI / 2 }
                }
            },
            tumbler: {
                geometry: 'tapered_cylinder',
                params: {
                    radiusTop: 0.5,
                    radiusBottom: 0.4,
                    height: 2,
                    radialSegments: 64,
                    heightSegments: 1,
                    openEnded: false
                },
                textureWrap: 'cylindrical',
                cameraDistance: 4.5,
                views: {
                    front: { y: 0 },
                    back: { y: Math.PI },
                    left: { y: -Math.PI / 2 },
                    right: { y: Math.PI / 2 }
                }
            },
            keychain: {
                geometry: 'plane',
                params: {
                    width: 1.5,
                    height: 2,
                    doubleSided: true
                },
                textureWrap: 'planar',
                cameraDistance: 3,
                views: {
                    front: { y: 0 },
                    back: { y: Math.PI },
                    left: { y: -Math.PI / 2 },
                    right: { y: Math.PI / 2 }
                }
            },
            tshirt: {
                geometry: 'plane',
                params: {
                    width: 3,
                    height: 3.5,
                    doubleSided: true
                },
                textureWrap: 'planar',
                cameraDistance: 5,
                views: {
                    front: { y: 0 },
                    back: { y: Math.PI },
                    left: { y: -Math.PI / 2 },
                    right: { y: Math.PI / 2 }
                }
            },
            neon_sign: {
                geometry: 'plane',
                params: {
                    width: 4,
                    height: 2.5,
                    doubleSided: false
                },
                textureWrap: 'planar',
                cameraDistance: 5,
                views: {
                    front: { y: 0 },
                    back: { y: Math.PI },
                    left: { y: -Math.PI / 2 },
                    right: { y: Math.PI / 2 }
                }
            }
        },

        /**
         * Initialize 3D preview
         *
         * @param {string} containerId - Container element ID
         * @param {object} design - Initial design
         * @param {string} productType - Product type
         */
        init: function(containerId, design, productType) {
            // Check if Three.js is available
            if (typeof THREE === 'undefined') {
                console.warn('Three.js is not loaded');
                return false;
            }

            this.container = document.getElementById(containerId);
            if (!this.container) {
                console.warn('Container not found:', containerId);
                return false;
            }

            this.currentDesign = design || {};
            this.productType = productType || 'neon_sign';

            // Create scene
            this.scene = new THREE.Scene();
            this.scene.background = new THREE.Color(0x1a1a2e);

            // Create camera
            const width = this.container.clientWidth || 600;
            const height = this.container.clientHeight || 400;
            const config = this.productConfigs[this.productType] || this.productConfigs.neon_sign;

            this.camera = new THREE.PerspectiveCamera(45, width / height, 0.1, 1000);
            this.camera.position.set(0, 0, config.cameraDistance);

            // Create renderer
            this.renderer = new THREE.WebGLRenderer({
                antialias: true,
                alpha: true
            });
            this.renderer.setSize(width, height);
            this.renderer.setPixelRatio(window.devicePixelRatio);
            this.renderer.outputColorSpace = THREE.SRGBColorSpace;
            this.renderer.toneMapping = THREE.ACESFilmicToneMapping;
            this.renderer.toneMappingExposure = 1;

            // Clear container and add canvas
            this.container.innerHTML = '';
            this.container.appendChild(this.renderer.domElement);

            // Add lights
            this.setupLights();

            // Create product mesh
            this.createProductMesh();

            // Setup controls
            this.setupControls();

            // Start animation loop
            this.animate();

            // Handle resize
            this.handleResize();

            this.isInitialized = true;

            // Update with initial design
            if (design) {
                this.update(design);
            }

            return true;
        },

        /**
         * Setup scene lighting
         */
        setupLights: function() {
            // Ambient light
            const ambientLight = new THREE.AmbientLight(0x404040, 0.5);
            this.scene.add(ambientLight);

            // Main directional light
            const mainLight = new THREE.DirectionalLight(0xffffff, 1);
            mainLight.position.set(5, 5, 5);
            this.scene.add(mainLight);

            // Fill light
            const fillLight = new THREE.DirectionalLight(0xffffff, 0.3);
            fillLight.position.set(-5, 0, 5);
            this.scene.add(fillLight);

            // Rim light
            const rimLight = new THREE.DirectionalLight(0xffffff, 0.2);
            rimLight.position.set(0, 5, -5);
            this.scene.add(rimLight);

            // Point lights for neon glow effect
            const glowLight1 = new THREE.PointLight(0xff0080, 2, 100);
            glowLight1.position.set(0, 2, 3);
            this.scene.add(glowLight1);

            const glowLight2 = new THREE.PointLight(0x00ffff, 1, 100);
            glowLight2.position.set(-3, -1, 2);
            this.scene.add(glowLight2);

            // Store lights for color updates
            this.lights = {
                ambient: ambientLight,
                main: mainLight,
                fill: fillLight,
                rim: rimLight,
                glow1: glowLight1,
                glow2: glowLight2
            };
        },

        /**
         * Create product mesh based on product type
         */
        createProductMesh: function() {
            const config = this.productConfigs[this.productType] || this.productConfigs.neon_sign;
            let geometry;

            switch (config.geometry) {
                case 'cylinder':
                case 'tapered_cylinder':
                    geometry = new THREE.CylinderGeometry(
                        config.params.radiusTop,
                        config.params.radiusBottom,
                        config.params.height,
                        config.params.radialSegments,
                        config.params.heightSegments,
                        config.params.openEnded
                    );
                    break;

                case 'plane':
                default:
                    geometry = new THREE.PlaneGeometry(
                        config.params.width,
                        config.params.height
                    );
                    break;
            }

            // Create material with placeholder texture
            const material = new THREE.MeshStandardMaterial({
                color: 0x333333,
                roughness: 0.5,
                metalness: 0.1,
                side: config.params.doubleSided ? THREE.DoubleSide : THREE.FrontSide
            });

            // Remove old mesh
            if (this.productMesh) {
                this.scene.remove(this.productMesh);
            }

            this.productMesh = new THREE.Mesh(geometry, material);

            // Rotate cylinder to face camera properly
            if (config.geometry === 'cylinder' || config.geometry === 'tapered_cylinder') {
                this.productMesh.rotation.y = Math.PI / 2;
            }

            this.scene.add(this.productMesh);
        },

        /**
         * Setup orbit controls
         */
        setupControls: function() {
            const self = this;

            // Mouse drag rotation
            this.container.addEventListener('mousedown', function(e) {
                self.orbitState.isDragging = true;
                self.orbitState.previousMousePosition = { x: e.clientX, y: e.clientY };
            });

            document.addEventListener('mouseup', function() {
                self.orbitState.isDragging = false;
            });

            document.addEventListener('mousemove', function(e) {
                if (!self.orbitState.isDragging || !self.productMesh) {
                    return;
                }

                const deltaMove = {
                    x: e.clientX - self.orbitState.previousMousePosition.x,
                    y: e.clientY - self.orbitState.previousMousePosition.y
                };

                self.orbitState.rotation.y += deltaMove.x * 0.01;
                self.orbitState.rotation.x += deltaMove.y * 0.01;

                // Limit vertical rotation
                self.orbitState.rotation.x = Math.max(-Math.PI / 4, Math.min(Math.PI / 4, self.orbitState.rotation.x));

                self.productMesh.rotation.y = self.orbitState.rotation.y;
                self.productMesh.rotation.x = self.orbitState.rotation.x;

                self.orbitState.previousMousePosition = { x: e.clientX, y: e.clientY };
            });

            // Mouse wheel zoom
            this.container.addEventListener('wheel', function(e) {
                e.preventDefault();
                self.camera.position.z += e.deltaY * 0.01;
                const config = self.productConfigs[self.productType] || self.productConfigs.neon_sign;
                self.camera.position.z = Math.max(2, Math.min(config.cameraDistance * 2, self.camera.position.z));
            });

            // Touch support
            let touchStartDistance = 0;

            this.container.addEventListener('touchstart', function(e) {
                if (e.touches.length === 1) {
                    self.orbitState.isDragging = true;
                    self.orbitState.previousMousePosition = {
                        x: e.touches[0].clientX,
                        y: e.touches[0].clientY
                    };
                } else if (e.touches.length === 2) {
                    touchStartDistance = Math.hypot(
                        e.touches[0].clientX - e.touches[1].clientX,
                        e.touches[0].clientY - e.touches[1].clientY
                    );
                }
            });

            this.container.addEventListener('touchmove', function(e) {
                e.preventDefault();

                if (e.touches.length === 1 && self.orbitState.isDragging && self.productMesh) {
                    const deltaMove = {
                        x: e.touches[0].clientX - self.orbitState.previousMousePosition.x,
                        y: e.touches[0].clientY - self.orbitState.previousMousePosition.y
                    };

                    self.orbitState.rotation.y += deltaMove.x * 0.01;
                    self.orbitState.rotation.x += deltaMove.y * 0.01;

                    self.orbitState.rotation.x = Math.max(-Math.PI / 4, Math.min(Math.PI / 4, self.orbitState.rotation.x));

                    self.productMesh.rotation.y = self.orbitState.rotation.y;
                    self.productMesh.rotation.x = self.orbitState.rotation.x;

                    self.orbitState.previousMousePosition = {
                        x: e.touches[0].clientX,
                        y: e.touches[0].clientY
                    };
                } else if (e.touches.length === 2) {
                    const newDistance = Math.hypot(
                        e.touches[0].clientX - e.touches[1].clientX,
                        e.touches[0].clientY - e.touches[1].clientY
                    );
                    const delta = touchStartDistance - newDistance;
                    self.camera.position.z += delta * 0.01;
                    touchStartDistance = newDistance;
                }
            });

            this.container.addEventListener('touchend', function() {
                self.orbitState.isDragging = false;
            });
        },

        /**
         * Handle window resize
         */
        handleResize: function() {
            const self = this;

            window.addEventListener('resize', function() {
                if (!self.container || !self.camera || !self.renderer) {
                    return;
                }

                const width = self.container.clientWidth;
                const height = self.container.clientHeight;

                self.camera.aspect = width / height;
                self.camera.updateProjectionMatrix();
                self.renderer.setSize(width, height);
            });
        },

        /**
         * Animation loop
         */
        animate: function() {
            const self = this;

            function loop() {
                self.animationFrameId = requestAnimationFrame(loop);

                // Auto-rotate if enabled
                if (self.autoRotate && self.productMesh && !self.orbitState.isDragging) {
                    self.productMesh.rotation.y += 0.005;
                }

                // Render
                if (self.renderer && self.scene && self.camera) {
                    self.renderer.render(self.scene, self.camera);
                }
            }

            loop();
        },

        /**
         * Update 3D preview with new design
         *
         * @param {object} design - Design configuration
         */
        update: function(design) {
            if (!this.isInitialized) {
                return;
            }

            this.currentDesign = design;

            // Update glow light color
            if (design.glowColor && this.lights) {
                const color = new THREE.Color(design.glowColor);
                this.lights.glow1.color = color;
            }

            // Update texture from canvas
            this.updateTextureFromCanvas();
        },

        /**
         * Update texture from 2D canvas
         */
        updateTextureFromCanvas: function() {
            const self = this;

            // Get canvas from canvas engine
            if (!window.NVCCanvasEngine || !window.NVCCanvasEngine.canvas) {
                return;
            }

            const fabricCanvas = window.NVCCanvasEngine.canvas;
            const canvasElement = fabricCanvas.getElement();

            if (!canvasElement) {
                return;
            }

            // Create texture from canvas
            if (this.canvasTexture) {
                this.canvasTexture.dispose();
            }

            this.canvasTexture = new THREE.CanvasTexture(canvasElement);
            this.canvasTexture.needsUpdate = true;
            this.canvasTexture.colorSpace = THREE.SRGBColorSpace;

            // Configure texture wrapping based on product type
            const config = this.productConfigs[this.productType] || this.productConfigs.neon_sign;

            if (config.textureWrap === 'cylindrical') {
                this.canvasTexture.wrapS = THREE.RepeatWrapping;
                this.canvasTexture.wrapT = THREE.ClampToEdgeWrapping;
                this.canvasTexture.repeat.set(1, 1);
            } else {
                this.canvasTexture.wrapS = THREE.ClampToEdgeWrapping;
                this.canvasTexture.wrapT = THREE.ClampToEdgeWrapping;
            }

            // Apply texture to mesh
            if (this.productMesh && this.productMesh.material) {
                this.productMesh.material.map = this.canvasTexture;
                this.productMesh.material.needsUpdate = true;
            }
        },

        /**
         * Set view angle
         *
         * @param {string} view - View name (front, back, left, right)
         */
        setView: function(view) {
            if (!this.productMesh) return;

            const config = this.productConfigs[this.productType] || this.productConfigs.neon_sign;
            const viewConfig = config.views[view];

            if (!viewConfig) return;

            this.currentView = view;

            // Animate to view position
            const targetY = viewConfig.y || 0;
            const self = this;

            // Simple animation
            const startY = this.orbitState.rotation.y;
            const duration = 500;
            const startTime = Date.now();

            function animateView() {
                const elapsed = Date.now() - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3); // easeOutCubic

                self.orbitState.rotation.y = startY + (targetY - startY) * eased;
                self.productMesh.rotation.y = self.orbitState.rotation.y;

                if (progress < 1) {
                    requestAnimationFrame(animateView);
                }
            }

            animateView();
        },

        /**
         * Set auto-rotate
         *
         * @param {boolean} enabled
         */
        setAutoRotate: function(enabled) {
            this.autoRotate = enabled;
        },

        /**
         * Reset view to default
         */
        resetView: function() {
            if (!this.productMesh) return;

            const config = this.productConfigs[this.productType] || this.productConfigs.neon_sign;

            this.orbitState.rotation = { x: 0, y: 0 };
            this.productMesh.rotation.set(0, 0, 0);

            // Reset camera distance
            this.camera.position.set(0, 0, config.cameraDistance);

            // Rotate cylinder properly
            if (config.geometry === 'cylinder' || config.geometry === 'tapered_cylinder') {
                this.productMesh.rotation.y = Math.PI / 2;
                this.orbitState.rotation.y = Math.PI / 2;
            }

            this.currentView = 'front';
        },

        /**
         * Set product type and recreate mesh
         *
         * @param {string} productType
         */
        setProductType: function(productType) {
            if (this.productConfigs[productType]) {
                this.productType = productType;
                this.createProductMesh();
                this.resetView();

                // Re-apply texture if available
                if (this.canvasTexture) {
                    this.updateTextureFromCanvas();
                }
            }
        },

        /**
         * Dispose and cleanup
         */
        dispose: function() {
            this.isInitialized = false;

            // Stop animation
            if (this.animationFrameId) {
                cancelAnimationFrame(this.animationFrameId);
                this.animationFrameId = null;
            }

            // Dispose texture
            if (this.canvasTexture) {
                this.canvasTexture.dispose();
                this.canvasTexture = null;
            }

            // Dispose Three.js objects
            if (this.renderer) {
                this.renderer.dispose();
                this.renderer = null;
            }

            if (this.scene) {
                // Dispose all objects in scene
                this.scene.traverse(function(object) {
                    if (object.geometry) {
                        object.geometry.dispose();
                    }
                    if (object.material) {
                        if (Array.isArray(object.material)) {
                            object.material.forEach(function(m) {
                                if (m.map) m.map.dispose();
                                m.dispose();
                            });
                        } else {
                            if (object.material.map) object.material.map.dispose();
                            object.material.dispose();
                        }
                    }
                });

                this.scene = null;
            }

            this.camera = null;
            this.productMesh = null;
            this.lights = null;
            this.container = null;
        }
    };

})(jQuery);
