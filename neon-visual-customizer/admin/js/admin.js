/**
 * Neon Visual Customizer - Admin Scripts
 *
 * @package Neon_Visual_Customizer
 * @since   1.0.0
 */

(function($) {
    'use strict';

    /**
     * Admin module
     */
    const NVCAdmin = {
        /**
         * Initialize
         */
        init: function() {
            this.bindEvents();
            this.initColorPickers();
            this.initConditionalFields();
        },

        /**
         * Bind events
         */
        bindEvents: function() {
            // Add color button (settings page)
            $(document).on('click', '#nvc-add-color', this.addColor.bind(this));

            // Add color button (product page)
            $(document).on('click', '#nvc-product-add-color', this.addProductColor.bind(this));

            // Remove color
            $(document).on('click', '.nvc-remove-color', this.removeColor);

            // Upload mockup (product page)
            $(document).on('click', '#nvc-upload-product-mockup', this.uploadProductMockup);

            // Remove mockup (product page)
            $(document).on('click', '#nvc-remove-product-mockup', this.removeProductMockup);

            // Upload mockup (mockups page)
            $(document).on('click', '.nvc-upload-mockup', this.uploadMockup);

            // Remove mockup (mockups page)
            $(document).on('click', '.nvc-remove-mockup', this.removeMockup);

            // Upload font
            $(document).on('click', '#nvc-upload-font-btn', this.uploadFont);

            // Remove font
            $(document).on('click', '.nvc-remove-font', this.removeFont);

            // Customizer enabled checkbox
            $(document).on('change', '#_nvc_enabled', this.toggleConditionalFields);
        },

        /**
         * Initialize color pickers
         */
        initColorPickers: function() {
            $('.nvc-color-picker').each(function() {
                if (!$(this).hasClass('wp-color-picker')) {
                    $(this).wpColorPicker({
                        change: function(event, ui) {
                            $(event.target).val(ui.color.toString());
                        }
                    });
                }
            });
        },

        /**
         * Initialize conditional fields
         */
        initConditionalFields: function() {
            this.toggleConditionalFields();
        },

        /**
         * Toggle conditional fields visibility
         */
        toggleConditionalFields: function() {
            const isEnabled = $('#_nvc_enabled').is(':checked');

            $('.nvc-conditional-options').each(function() {
                if (isEnabled) {
                    $(this).addClass('nvc-visible');
                } else {
                    $(this).removeClass('nvc-visible');
                }
            });
        },

        /**
         * Add color (settings page)
         */
        addColor: function(e) {
            e.preventDefault();

            const colorItem = $('<div class="nvc-color-item">' +
                '<input type="text" class="nvc-color-picker" name="nvc_default_colors[]" value="#ffffff">' +
                '<button type="button" class="button nvc-remove-color">&times;</button>' +
                '</div>');

            $('#nvc-color-list').append(colorItem);
            colorItem.find('.nvc-color-picker').wpColorPicker({
                change: function(event, ui) {
                    $(event.target).val(ui.color.toString());
                }
            });
        },

        /**
         * Add color (product page)
         */
        addProductColor: function(e) {
            e.preventDefault();

            const colorItem = $('<div class="nvc-color-item">' +
                '<input type="text" class="nvc-color-picker" name="_nvc_colors[]" value="#ffffff">' +
                '<button type="button" class="button nvc-remove-color">&times;</button>' +
                '</div>');

            $('#nvc-product-color-list').append(colorItem);
            colorItem.find('.nvc-color-picker').wpColorPicker({
                change: function(event, ui) {
                    $(event.target).val(ui.color.toString());
                }
            });
        },

        /**
         * Remove color
         */
        removeColor: function(e) {
            e.preventDefault();
            $(this).closest('.nvc-color-item').remove();
        },

        /**
         * Upload product mockup
         */
        uploadProductMockup: function(e) {
            e.preventDefault();

            const button = $(this);

            const mediaUploader = wp.media({
                title: nvcAdmin.strings.selectImage,
                button: {
                    text: nvcAdmin.strings.useImage
                },
                multiple: false
            });

            mediaUploader.on('select', function() {
                const attachment = mediaUploader.state().get('selection').first().toJSON();

                $('#_nvc_mockup_2d').val(attachment.id);
                $('.nvc-mockup-preview').html('<img src="' + attachment.url + '" alt="">');
                $('#nvc-remove-product-mockup').show();
            });

            mediaUploader.open();
        },

        /**
         * Remove product mockup
         */
        removeProductMockup: function(e) {
            e.preventDefault();

            $('#_nvc_mockup_2d').val('');
            $('.nvc-mockup-preview').empty();
            $(this).hide();
        },

        /**
         * Upload mockup (mockups page)
         */
        uploadMockup: function(e) {
            e.preventDefault();

            const button = $(this);
            const productType = button.data('type');

            const mediaUploader = wp.media({
                title: nvcAdmin.strings.selectImage,
                button: {
                    text: nvcAdmin.strings.useImage
                },
                multiple: false
            });

            mediaUploader.on('select', function() {
                const attachment = mediaUploader.state().get('selection').first().toJSON();

                // Send AJAX request to save mockup
                $.ajax({
                    url: nvcAdmin.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'nvc_admin_upload_mockup',
                        nonce: nvcAdmin.nonce,
                        attachment_id: attachment.id,
                        product_type: productType,
                        mockup_name: attachment.title || attachment.filename
                    },
                    success: function(response) {
                        if (response.success) {
                            // Add mockup to list
                            const mockupHtml = '<div class="nvc-mockup-item">' +
                                '<img src="' + attachment.url + '" alt="' + attachment.title + '">' +
                                '<span class="mockup-name">' + (attachment.title || attachment.filename) + '</span>' +
                                '<button type="button" class="button nvc-remove-mockup" data-id="' + attachment.id + '">' +
                                nvcAdmin.strings.removeImage +
                                '</button>' +
                                '</div>';

                            const list = button.siblings('.nvc-mockup-list');
                            list.find('.nvc-no-mockups').remove();
                            list.append(mockupHtml);
                        }
                    }
                });
            });

            mediaUploader.open();
        },

        /**
         * Remove mockup
         */
        removeMockup: function(e) {
            e.preventDefault();

            if (!confirm(nvcAdmin.strings.confirmReset)) {
                return;
            }

            $(this).closest('.nvc-mockup-item').remove();
        },

        /**
         * Upload font
         */
        uploadFont: function(e) {
            e.preventDefault();

            const mediaUploader = wp.media({
                title: nvcAdmin.strings.selectFont,
                button: {
                    text: nvcAdmin.strings.useImage
                },
                multiple: false,
                library: {
                    type: ['font/ttf', 'font/otf', 'font/woff', 'font/woff2', 'application/x-font-ttf', 'application/x-font-otf']
                }
            });

            mediaUploader.on('select', function() {
                const attachment = mediaUploader.state().get('selection').first().toJSON();

                // Send AJAX request to save font
                $.ajax({
                    url: nvcAdmin.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'nvc_admin_upload_font',
                        nonce: nvcAdmin.nonce,
                        font_url: attachment.url,
                        font_name: attachment.title || attachment.filename.replace(/\.[^/.]+$/, '')
                    },
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        }
                    }
                });
            });

            mediaUploader.open();
        },

        /**
         * Remove font
         */
        removeFont: function(e) {
            e.preventDefault();

            if (!confirm(nvcAdmin.strings.confirmReset)) {
                return;
            }

            const fontName = $(this).data('font');
            const item = $(this).closest('.nvc-custom-font-item');

            $.ajax({
                url: nvcAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'nvc_admin_remove_font',
                    nonce: nvcAdmin.nonce,
                    font_name: fontName
                },
                success: function(response) {
                    if (response.success) {
                        item.fadeOut(300, function() {
                            $(this).remove();
                        });
                    }
                }
            });
        }
    };

    /**
     * Document ready
     */
    $(document).ready(function() {
        NVCAdmin.init();
    });

})(jQuery);
