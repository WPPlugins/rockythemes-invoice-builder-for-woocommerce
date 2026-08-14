/**
 * Invoice Builder - Admin JavaScript
 *
 * @package RockyThemes\WPInvoicePro
 */

(function($) {
    'use strict';

    /**
     * Invoice Builder Admin Module
     */
    var WPInvoiceProAdmin = {

        /**
         * Initialize the module.
         */
        init: function() {
            this.bindEvents();
        },

        /**
         * Bind event handlers.
         */
        bindEvents: function() {

            // Template actions
            $(document).on('click', '.wpinvoice-trash-template', this.trashTemplate);
            $(document).on('click', '.wpinvoice-restore-template', this.restoreTemplate);
            $(document).on('click', '.wpinvoice-delete-permanently', this.deletePermanently);
            $(document).on('click', '.wpinvoice-empty-trash', this.emptyTrash);
            $(document).on('click', '.wpinvoice-duplicate-template', this.duplicateTemplate);
            $(document).on('click', '.wpinvoice-set-default', this.setDefaultTemplate);

            // Quick Edit
            $(document).on('click', '.wpinvoice-quick-edit', this.openQuickEdit);
            $(document).on('click', '.wpinvoice-quick-edit-cancel', this.cancelQuickEdit);
            $(document).on('click', '.wpinvoice-quick-edit-save', this.saveQuickEdit);
            $(document).on('keydown', '.wpinvoice-quick-edit-name', this.handleQuickEditKeydown);

            // Modal
            $(document).on('click', '.wpinvoice-add-template', this.openModal);
            $(document).on('click', '.wpinvoice-admin-modal-close, .wpinvoice-admin-modal-cancel, .wpinvoice-admin-modal-overlay', this.closeModal);
            $(document).on('click', '.wpinvoice-create-template-btn', this.createTemplate);

            // Template card selection
            $(document).on('change', '.wpinvoice-template-card input', this.selectTemplateCard);

            // Category filter
            $(document).on('click', '.wpinvoice-category-pill', this.filterByCategory);

            // Template preview (Add New modal - predefined templates)
            $(document).on('click', '.wpinvoice-template-preview-btn', this.showTemplatePreview.bind(this));
            $(document).on('click', '.wpinvoice-tpl-preview-back', this.hideTemplatePreview);
            $(document).on('click', '.wpinvoice-use-template-btn', this.useTemplateFromPreview);
            $(document).on('click', '.wpinvoice-tpl-preview-nav-btn', this.navigatePreview.bind(this));

            // Template list preview modal (scoped to #wpinvoice-template-preview-modal to avoid conflicts with Canvas Editor)
            $(document).on('click', '.wpinvoice-preview-template', this.openTemplatePreview);
            $(document).on('click', '#wpinvoice-template-preview-modal .wpinvoice-preview-modal-close, #wpinvoice-template-preview-modal .wpinvoice-preview-modal-overlay', this.closeTemplatePreview);
            $(document).on('keydown', this.handlePreviewEscape);

            // Settings
            $(document).on('submit', '#wpinvoice-settings-form', this.saveSettings);
            $(document).on('change', 'input[name="invoice_number_mode"]', this.toggleCustomNumberSettings);
            $(document).on('change', 'input[name="attach_to_emails"]', this.toggleEmailTypes);
            $(document).on('change', '#auto_generate_invoice', this.toggleAutoGenerateStatuses);

            // Invoice number live preview
            $(document).on('input', '#invoice_number_prefix, #invoice_number_start, #invoice_number_padding, #invoice_number_suffix', this.updateInvoiceNumberPreview);

            // Logo upload
            $(document).on('click', '.wpinvoice-upload-logo', this.uploadLogo);
            $(document).on('click', '.wpinvoice-remove-logo', this.removeLogo);

            // Fetch WooCommerce info
            $(document).on('click', '.wpinvoice-fetch-wc-info', this.fetchWooCommerceInfo);

            // Bulk actions (Templates page)
            $(document).on('change', '#cb-select-all-1, #cb-select-all-2', this.toggleSelectAll);
            $(document).on('change', 'input[name="template_ids[]"]', this.updateSelectAllState);
            $(document).on('submit', '#wpinvoice-templates-form', this.handleBulkAction);

            // Dashboard bulk selection
            $(document).on('change', '#wpinvoice-select-all', this.dashboardSelectAll);
            $(document).on('change', '#wpinvoice-dashboard-bulk-form input[name="order_ids[]"]', this.dashboardUpdateSelection);
            $(document).on('click', '#wpinvoice-bulk-bar button[value="generate_invoice"]', this.dashboardGenerateInvoices);

            // Dashboard order status filter
            $(document).on('change', '#wpinvoice-order-filter', this.dashboardApplyOrderFilter);

            // Category assignments (Settings -> Assignments tab)
            $(document).on('click', '.wpinvoice-add-assignment', this.addAssignment);
            $(document).on('click', '.wpinvoice-delete-assignment', this.deleteAssignment);
        },

        /**
         * Move template to trash.
         *
         * @param {Event} e Click event.
         */
        trashTemplate: function(e) {
            e.preventDefault();

            var templateId = $(this).data('template-id');

            $.ajax({
                url: wpinvoiceProAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpinvoice_trash_template',
                    nonce: wpinvoiceProAdmin.nonce,
                    template_id: templateId
                },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        WPInvoiceProAdmin.showNotice('error', response.data.message);
                    }
                },
                error: function() {
                    WPInvoiceProAdmin.showNotice('error', wpinvoiceProAdmin.i18n.error);
                }
            });
        },

        /**
         * Restore template from trash.
         *
         * @param {Event} e Click event.
         */
        restoreTemplate: function(e) {
            e.preventDefault();

            var templateId = $(this).data('template-id');

            $.ajax({
                url: wpinvoiceProAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpinvoice_restore_template',
                    nonce: wpinvoiceProAdmin.nonce,
                    template_id: templateId
                },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        WPInvoiceProAdmin.showNotice('error', response.data.message);
                    }
                },
                error: function() {
                    WPInvoiceProAdmin.showNotice('error', wpinvoiceProAdmin.i18n.error);
                }
            });
        },

        /**
         * Delete template permanently.
         *
         * @param {Event} e Click event.
         */
        deletePermanently: function(e) {
            e.preventDefault();

            if (!confirm('Delete this template permanently? This cannot be undone.')) {
                return;
            }

            var templateId = $(this).data('template-id');

            $.ajax({
                url: wpinvoiceProAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpinvoice_delete_permanently',
                    nonce: wpinvoiceProAdmin.nonce,
                    template_id: templateId
                },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        WPInvoiceProAdmin.showNotice('error', response.data.message);
                    }
                },
                error: function() {
                    WPInvoiceProAdmin.showNotice('error', wpinvoiceProAdmin.i18n.error);
                }
            });
        },

        /**
         * Empty trash.
         *
         * @param {Event} e Click event.
         */
        emptyTrash: function(e) {
            e.preventDefault();

            if (!confirm('Permanently delete all items in trash? This cannot be undone.')) {
                return;
            }

            $.ajax({
                url: wpinvoiceProAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpinvoice_empty_trash',
                    nonce: wpinvoiceProAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        WPInvoiceProAdmin.showNotice('success', response.data.message);
                        location.reload();
                    } else {
                        WPInvoiceProAdmin.showNotice('error', response.data.message);
                    }
                },
                error: function() {
                    WPInvoiceProAdmin.showNotice('error', wpinvoiceProAdmin.i18n.error);
                }
            });
        },

        /**
         * Duplicate template.
         *
         * @param {Event} e Click event.
         */
        duplicateTemplate: function(e) {
            e.preventDefault();

            var templateId = $(this).data('template-id');

            $.ajax({
                url: wpinvoiceProAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpinvoice_duplicate_template',
                    nonce: wpinvoiceProAdmin.nonce,
                    template_id: templateId
                },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        WPInvoiceProAdmin.showNotice('error', response.data.message);
                    }
                },
                error: function() {
                    WPInvoiceProAdmin.showNotice('error', wpinvoiceProAdmin.i18n.error);
                }
            });
        },

        /**
         * Set default template.
         *
         * @param {Event} e Click event.
         */
        setDefaultTemplate: function(e) {
            e.preventDefault();

            var templateId = $(this).data('template-id');

            $.ajax({
                url: wpinvoiceProAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpinvoice_set_default_template',
                    nonce: wpinvoiceProAdmin.nonce,
                    template_id: templateId
                },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        WPInvoiceProAdmin.showNotice('error', response.data.message);
                    }
                },
                error: function() {
                    WPInvoiceProAdmin.showNotice('error', wpinvoiceProAdmin.i18n.error);
                }
            });
        },

        /**
         * Open quick edit form.
         *
         * @param {Event} e Click event.
         */
        openQuickEdit: function(e) {
            e.preventDefault();

            var $row = $(this).closest('tr');
            var templateName = $(this).data('template-name');

            // Close any other open quick edit forms
            $('.wpinvoice-quick-edit-form').hide();
            $('.wpinvoice-template-name-display').show();

            // Show this row's quick edit form
            $row.find('.wpinvoice-template-name-display').hide();
            $row.find('.wpinvoice-quick-edit-form').show();
            $row.find('.wpinvoice-quick-edit-name').val(templateName).focus().select();
        },

        /**
         * Cancel quick edit.
         *
         * @param {Event} e Click event.
         */
        cancelQuickEdit: function(e) {
            e.preventDefault();

            var $row = $(this).closest('tr');

            $row.find('.wpinvoice-quick-edit-form').hide();
            $row.find('.wpinvoice-template-name-display').show();
        },

        /**
         * Handle quick edit keydown.
         *
         * @param {Event} e Keydown event.
         */
        handleQuickEditKeydown: function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $(this).closest('.wpinvoice-quick-edit-form').find('.wpinvoice-quick-edit-save').click();
            } else if (e.key === 'Escape') {
                e.preventDefault();
                $(this).closest('.wpinvoice-quick-edit-form').find('.wpinvoice-quick-edit-cancel').click();
            }
        },

        /**
         * Save quick edit.
         *
         * @param {Event} e Click event.
         */
        saveQuickEdit: function(e) {
            e.preventDefault();

            var $button = $(this);
            var $row = $button.closest('tr');
            var $spinner = $row.find('.wpinvoice-quick-edit-form .spinner');
            var $input = $row.find('.wpinvoice-quick-edit-name');
            var templateId = $row.data('template-id');
            var newName = $input.val().trim();

            if (!newName) {
                alert('Please enter a template name.');
                $input.focus();
                return;
            }

            $button.prop('disabled', true);
            $spinner.addClass('is-active');

            $.ajax({
                url: wpinvoiceProAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpinvoice_rename_template',
                    nonce: wpinvoiceProAdmin.nonce,
                    template_id: templateId,
                    name: newName
                },
                success: function(response) {
                    if (response.success) {
                        // Update the displayed name
                        $row.find('.row-title').text(response.data.name);
                        $row.find('.wpinvoice-quick-edit').data('template-name', response.data.name);

                        // Close the quick edit form
                        $row.find('.wpinvoice-quick-edit-form').hide();
                        $row.find('.wpinvoice-template-name-display').show();

                        WPInvoiceProAdmin.showNotice('success', response.data.message);
                    } else {
                        WPInvoiceProAdmin.showNotice('error', response.data.message);
                    }
                },
                error: function() {
                    WPInvoiceProAdmin.showNotice('error', wpinvoiceProAdmin.i18n.error);
                },
                complete: function() {
                    $button.prop('disabled', false);
                    $spinner.removeClass('is-active');
                }
            });
        },

        /**
         * Show admin notice.
         *
         * @param {string} type    Notice type (success, error, warning).
         * @param {string} message Notice message.
         */
        showNotice: function(type, message) {
            // Other pages: show at top.
            $('.wpinvoice-pro-wrap > .notice').remove();

            var $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p>' +
                '<button type="button" class="notice-dismiss"><span class="screen-reader-text">Dismiss this notice.</span></button></div>');

            $notice.on('click', '.notice-dismiss', function() {
                $notice.fadeOut(function() {
                    $(this).remove();
                });
            });

            $('.wpinvoice-pro-wrap h1').after($notice);
        },

        /**
         * Show a confirmation modal dialog.
         *
         * @param {Object} options Modal options.
         * @param {string} options.title       Modal title.
         * @param {string} options.message     Confirmation message.
         * @param {string} options.confirmText Confirm button text.
         * @param {string} options.cancelText  Cancel button text.
         * @param {boolean} options.destructive Whether this is a destructive action (red button).
         * @param {Function} options.onConfirm Callback when confirmed.
         */
        showConfirmModal: function(options) {
            var settings = $.extend({
                title: 'Confirm',
                message: 'Are you sure?',
                confirmText: 'Confirm',
                cancelText: 'Cancel',
                destructive: false,
                onConfirm: function() {}
            }, options);

            // Remove any existing confirm modal.
            $('#wpinvoice-confirm-modal').remove();

            var confirmBtnClass = settings.destructive
                ? 'button wpinvoice-confirm-danger'
                : 'button button-primary';

            var html = '<div id="wpinvoice-confirm-modal" class="wpinvoice-admin-modal">' +
                '<div class="wpinvoice-admin-modal-overlay wpinvoice-confirm-dismiss"></div>' +
                '<div class="wpinvoice-admin-modal-content" style="max-width: 440px;">' +
                    '<div class="wpinvoice-admin-modal-header">' +
                        '<h2>' + $('<span>').text(settings.title).html() + '</h2>' +
                        '<button type="button" class="wpinvoice-admin-modal-close wpinvoice-confirm-dismiss">&times;</button>' +
                    '</div>' +
                    '<div class="wpinvoice-admin-modal-body">' +
                        '<p style="margin: 0; font-size: 14px;">' + $('<span>').text(settings.message).html() + '</p>' +
                    '</div>' +
                    '<div class="wpinvoice-admin-modal-footer">' +
                        '<button type="button" class="button wpinvoice-confirm-dismiss">' + $('<span>').text(settings.cancelText).html() + '</button>' +
                        '<button type="button" class="' + confirmBtnClass + ' wpinvoice-confirm-accept">' + $('<span>').text(settings.confirmText).html() + '</button>' +
                    '</div>' +
                '</div>' +
            '</div>';

            $('body').append(html);

            // Close on dismiss buttons and overlay.
            $('#wpinvoice-confirm-modal').on('click', '.wpinvoice-confirm-dismiss', function(e) {
                e.preventDefault();
                // Don't close if clicking inside modal content (unless it's a dismiss button).
                if ($(e.target).closest('.wpinvoice-admin-modal-content').length &&
                    !$(e.target).hasClass('wpinvoice-confirm-dismiss')) {
                    return;
                }
                $('#wpinvoice-confirm-modal').remove();
            });

            // Confirm action.
            $('#wpinvoice-confirm-modal').on('click', '.wpinvoice-confirm-accept', function(e) {
                e.preventDefault();
                $('#wpinvoice-confirm-modal').remove();
                settings.onConfirm();
            });

            // Close on Escape key.
            $(document).one('keydown.wpinvoiceConfirm', function(e) {
                if (e.key === 'Escape' && $('#wpinvoice-confirm-modal').length) {
                    $('#wpinvoice-confirm-modal').remove();
                }
            });
        },

        /**
         * Open add template modal.
         *
         * @param {Event} e Click event.
         */
        openModal: function(e) {
            e.preventDefault();

            // Pre-select type based on current filter.
            var urlParams = new URLSearchParams(window.location.search);
            var currentType = urlParams.get('type');
            if (currentType === 'receipt' || currentType === 'invoice') {
                $('#template_type').val(currentType);
            }

            $('#wpinvoice-add-template-modal').show();
        },

        /**
         * Close modal.
         *
         * @param {Event} e Click event.
         */
        closeModal: function(e) {
            if (e) {
                e.preventDefault();
                // Don't close if clicking inside modal content
                if ($(e.target).closest('.wpinvoice-admin-modal-content').length &&
                    !$(e.target).hasClass('wpinvoice-admin-modal-close') &&
                    !$(e.target).hasClass('wpinvoice-admin-modal-cancel')) {
                    return;
                }
            }
            $('#wpinvoice-add-template-modal').hide();
            $('#wpinvoice-new-template-form')[0].reset();

            // Reset to main view and default states
            $('.wpinvoice-modal-preview-view').hide();
            $('.wpinvoice-modal-main-view').show();
            $('.wpinvoice-template-card').removeClass('selected hidden');
            $('.wpinvoice-template-card').first().addClass('selected');
            $('.wpinvoice-category-pill').removeClass('active');
            $('.wpinvoice-category-pill[data-category="all"]').addClass('active');
        },

        /**
         * Open template preview modal (from templates list).
         * Dispatches event for React preview component.
         *
         * @param {Event} e Click event.
         */
        openTemplatePreview: function(e) {
            e.preventDefault();

            var $btn = $(this);
            var templateId = $btn.data('template-id');
            var templateName = $btn.data('template-name');

            // Dispatch custom event for React preview component
            window.dispatchEvent(new CustomEvent('wpinvoiceOpenPreview', {
                detail: {
                    templateId: templateId,
                    name: templateName
                }
            }));
        },

        /**
         * Close template preview modal.
         * Note: React handles its own modal closing now.
         *
         * @param {Event} e Click event.
         */
        closeTemplatePreview: function(e) {
            // React preview handles its own closing
            if (e) {
                e.preventDefault();
            }
        },

        /**
         * Handle Escape key to close preview modal.
         * Note: React handles its own Escape key now.
         *
         * @param {Event} e Keydown event.
         */
        handlePreviewEscape: function(e) {
            // React preview handles its own Escape key
        },

        /**
         * Create new template.
         *
         * @param {Event} e Click event.
         */
        createTemplate: function(e) {
            e.preventDefault();

            var $form = $('#wpinvoice-new-template-form');
            var $button = $(this);
            var templateName = $('#template_name').val().trim();

            if (!templateName) {
                alert('Please enter a template name.');
                $('#template_name').focus();
                return;
            }

            $button.prop('disabled', true).text('Creating...');

            $.ajax({
                url: wpinvoiceProAdmin.ajaxUrl,
                type: 'POST',
                data: $form.serialize() + '&action=wpinvoice_create_template',
                success: function(response) {
                    if (response.success) {
                        if (response.data.redirect) {
                            window.location.href = response.data.redirect;
                        } else {
                            location.reload();
                        }
                    } else {
                        WPInvoiceProAdmin.showNotice('error', response.data.message);
                        $button.prop('disabled', false).text('Create Template');
                    }
                },
                error: function() {
                    WPInvoiceProAdmin.showNotice('error', 'An error occurred. Please try again.');
                    $button.prop('disabled', false).text('Create Template');
                }
            });
        },

        /**
         * Select template card.
         */
        selectTemplateCard: function() {
            var $card = $(this).closest('.wpinvoice-template-card');

            $('.wpinvoice-template-card').removeClass('selected');
            $card.addClass('selected');
        },

        /**
         * Filter templates by category.
         *
         * @param {Event} e Click event.
         */
        filterByCategory: function(e) {
            e.preventDefault();

            var $pill = $(this);
            var category = $pill.data('category');

            // Update active pill
            $('.wpinvoice-category-pill').removeClass('active');
            $pill.addClass('active');

            // Filter templates
            $('.wpinvoice-template-card').each(function() {
                var $card = $(this);
                var categories = $card.data('categories');

                if (category === 'all') {
                    $card.removeClass('hidden');
                } else if (categories === '' || categories === undefined) {
                    // Blank template - always show
                    $card.removeClass('hidden');
                } else {
                    var categoryArray = categories.split(',');
                    if (categoryArray.indexOf(category) !== -1) {
                        $card.removeClass('hidden');
                    } else {
                        $card.addClass('hidden');
                    }
                }
            });
        },

        /**
         * Show template preview.
         *
         * @param {Event} e Click event.
         */
        showTemplatePreview: function(e) {
            e.preventDefault();
            e.stopPropagation();

            var $btn = $(e.target).closest('.wpinvoice-template-preview-btn');
            var $card = $btn.closest('.wpinvoice-template-card');
            var $preview = $card.find('.wpinvoice-template-preview img');
            var templateName = $card.find('.wpinvoice-template-name').text();

            if ($preview.length) {
                var imgSrc = $preview.attr('src');

                // Store the template value for "Use This Template"
                var templateValue = $card.find('input[type="radio"]').val();
                $('.wpinvoice-modal-preview-view').data('template-value', templateValue);

                // Store current card for navigation
                $('.wpinvoice-modal-preview-view').data('current-card', $card);

                // Update preview view
                $('.wpinvoice-tpl-preview-title').text(templateName);
                $('.wpinvoice-tpl-preview-image').attr('src', imgSrc);

                // Switch views
                $('.wpinvoice-modal-main-view').hide();
                $('.wpinvoice-modal-preview-view').show();

                this.updatePreviewNavState();
            }
        },

        /**
         * Hide template preview and go back to main view.
         *
         * @param {Event} e Click event.
         */
        hideTemplatePreview: function(e) {
            e.preventDefault();

            $('.wpinvoice-modal-preview-view').hide();
            $('.wpinvoice-modal-main-view').show();
        },

        /**
         * Use template from preview.
         *
         * @param {Event} e Click event.
         */
        useTemplateFromPreview: function(e) {
            e.preventDefault();

            var templateValue = $('.wpinvoice-modal-preview-view').data('template-value');

            if (templateValue) {
                // Select the template
                var $radio = $('input[name="starting_point"][value="' + templateValue + '"]');
                $radio.prop('checked', true);
                $('.wpinvoice-template-card').removeClass('selected');
                $radio.closest('.wpinvoice-template-card').addClass('selected');

                // Go back to main view
                $('.wpinvoice-modal-preview-view').hide();
                $('.wpinvoice-modal-main-view').show();

                // Focus on template name input
                $('#template_name').focus();
            }
        },

        /**
         * Navigate to previous/next template in preview.
         *
         * @param {Event} e Click event.
         */
        navigatePreview: function(e) {
            e.preventDefault();
            var direction = parseInt($(e.currentTarget).data('direction'));
            var $currentCard = $('.wpinvoice-modal-preview-view').data('current-card');
            if (!$currentCard) return;

            // Get visible template cards with preview images (excludes blank)
            var $visibleCards = $('.wpinvoice-template-card:not(.hidden)').filter(function() {
                return $(this).find('.wpinvoice-template-preview img').length > 0;
            });
            var currentIndex = $visibleCards.index($currentCard);
            var newIndex = currentIndex + direction;
            if (newIndex < 0 || newIndex >= $visibleCards.length) return;

            var $newCard = $visibleCards.eq(newIndex);
            var $preview = $newCard.find('.wpinvoice-template-preview img');
            var templateName = $newCard.find('.wpinvoice-template-name').text();
            var templateValue = $newCard.find('input[type="radio"]').val();

            $('.wpinvoice-tpl-preview-title').text(templateName);
            $('.wpinvoice-tpl-preview-image').attr('src', $preview.attr('src'));
            $('.wpinvoice-modal-preview-view').data('template-value', templateValue);
            $('.wpinvoice-modal-preview-view').data('current-card', $newCard);
            this.updatePreviewNavState();
        },

        /**
         * Update disabled state of preview navigation buttons.
         */
        updatePreviewNavState: function() {
            var $currentCard = $('.wpinvoice-modal-preview-view').data('current-card');
            var $visibleCards = $('.wpinvoice-template-card:not(.hidden)').filter(function() {
                return $(this).find('.wpinvoice-template-preview img').length > 0;
            });
            var currentIndex = $visibleCards.index($currentCard);
            $('.wpinvoice-tpl-preview-nav-btn[data-direction="-1"]').prop('disabled', currentIndex <= 0);
            $('.wpinvoice-tpl-preview-nav-btn[data-direction="1"]').prop('disabled', currentIndex >= $visibleCards.length - 1);
        },

        /**
         * Save settings via AJAX.
         *
         * @param {Event} e Submit event.
         */
        saveSettings: function(e) {
            e.preventDefault();

            var $form = $(this);
            var $button = $form.find('.wpinvoice-save-settings');
            var $status = $form.find('.wpinvoice-save-status');

            $button.prop('disabled', true).text('Saving...');
            $status.text('');

            $.ajax({
                url: wpinvoiceProAdmin.ajaxUrl,
                type: 'POST',
                data: $form.serialize() + '&action=wpinvoice_save_settings',
                success: function(response) {
                    if (response.success) {
                        $status.text('Saved!');
                        setTimeout(function() {
                            $status.text('');
                        }, 3000);
                    } else {
                        WPInvoiceProAdmin.showNotice('error', response.data.message);
                    }
                },
                error: function() {
                    WPInvoiceProAdmin.showNotice('error', 'An error occurred. Please try again.');
                },
                complete: function() {
                    $button.prop('disabled', false).text('Save Settings');
                }
            });
        },

        /**
         * Toggle custom number settings visibility.
         */
        toggleCustomNumberSettings: function() {
            var mode = $('input[name="invoice_number_mode"]:checked').val();
            if (mode === 'custom') {
                $('.wpinvoice-custom-number-settings').slideDown();
            } else {
                $('.wpinvoice-custom-number-settings').slideUp();
            }
        },

        /**
         * Update invoice number preview in real-time.
         */
        updateInvoiceNumberPreview: function() {
            var prefix = $('#invoice_number_prefix').val() || '';
            var start = parseInt($('#invoice_number_start').val(), 10) || 1;
            var padding = parseInt($('#invoice_number_padding').val(), 10) || 4;
            var suffix = $('#invoice_number_suffix').val() || '';

            // Pad the number with leading zeros
            var paddedNumber = String(start).padStart(padding, '0');

            // Build preview
            var preview = prefix + paddedNumber + suffix;

            // Update preview element
            $('.wpinvoice-number-preview').text(preview);
        },

        /**
         * Toggle email types visibility.
         */
        toggleEmailTypes: function() {
            if ($(this).is(':checked')) {
                $('.wpinvoice-email-types').slideDown();
            } else {
                $('.wpinvoice-email-types').slideUp();
            }
        },

        /**
         * Toggle auto-generate statuses visibility.
         */
        toggleAutoGenerateStatuses: function() {
            if ($(this).is(':checked')) {
                $('.wpinvoice-auto-generate-statuses').slideDown();
            } else {
                $('.wpinvoice-auto-generate-statuses').slideUp();
            }
        },

        /**
         * Upload logo via media library.
         *
         * @param {Event} e Click event.
         */
        uploadLogo: function(e) {
            e.preventDefault();

            var frame = wp.media({
                title: 'Select Logo',
                button: { text: 'Use this image' },
                multiple: false
            });

            frame.on('select', function() {
                var attachment = frame.state().get('selection').first().toJSON();
                $('#company_logo').val(attachment.id);
                $('.wpinvoice-logo-preview img').attr('src', attachment.url);
                $('.wpinvoice-logo-preview').show();
                $('.wpinvoice-upload-logo').hide();
            });

            frame.open();
        },

        /**
         * Remove logo.
         *
         * @param {Event} e Click event.
         */
        removeLogo: function(e) {
            e.preventDefault();
            $('#company_logo').val('');
            $('.wpinvoice-logo-preview').hide();
            $('.wpinvoice-upload-logo').show();
        },

        /**
         * Fetch WooCommerce info.
         *
         * @param {Event} e Click event.
         */
        fetchWooCommerceInfo: function(e) {
            e.preventDefault();

            var $button = $(this);
            var $status = $('.wpinvoice-fetch-status');
            var originalText = $button.html();

            $button.prop('disabled', true).html('<span class="dashicons dashicons-update spin"></span> Fetching...');
            $status.text('');

            $.ajax({
                url: wpinvoiceProAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpinvoice_fetch_woocommerce_info',
                    nonce: wpinvoiceProAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        // Populate form fields
                        if (response.data.company_name) {
                            $('#company_name').val(response.data.company_name);
                        }
                        if (response.data.company_address) {
                            $('#company_address').val(response.data.company_address);
                        }
                        if (response.data.company_email) {
                            $('#company_email').val(response.data.company_email);
                        }

                        $status.css('color', '#46b450').text('Fields populated! Don\'t forget to save.');
                        setTimeout(function() {
                            $status.text('');
                        }, 5000);
                    } else {
                        WPInvoiceProAdmin.showNotice('error', response.data.message);
                    }
                },
                error: function() {
                    WPInvoiceProAdmin.showNotice('error', 'An error occurred. Please try again.');
                },
                complete: function() {
                    $button.prop('disabled', false).html(originalText);
                }
            });
        },

        /**
         * Toggle select all checkboxes.
         */
        toggleSelectAll: function() {
            var checked = $(this).prop('checked');
            $('input[name="template_ids[]"]:not(:disabled)').prop('checked', checked);
            $('#cb-select-all-1, #cb-select-all-2').prop('checked', checked);
        },

        /**
         * Update select all state when individual checkboxes change.
         */
        updateSelectAllState: function() {
            var $checkboxes = $('input[name="template_ids[]"]:not(:disabled)');
            var total = $checkboxes.length;
            var checked = $checkboxes.filter(':checked').length;
            var allChecked = total > 0 && total === checked;
            $('#cb-select-all-1, #cb-select-all-2').prop('checked', allChecked);
        },

        /**
         * Handle bulk action form submit.
         *
         * @param {Event} e Submit event.
         */
        handleBulkAction: function(e) {
            e.preventDefault();

            var action = $('#bulk-action-selector-top').val();

            // Check bottom selector if top is default
            if (action === '-1') {
                action = $('#bulk-action-selector-bottom').val();
            }

            if (action === '-1') {
                return;
            }

            var ids = $('input[name="template_ids[]"]:checked').map(function() {
                return $(this).val();
            }).get();

            if (ids.length === 0) {
                alert('Please select at least one template.');
                return;
            }

            // Confirmation messages by action
            var confirmMessages = {
                'trash': 'Move ' + ids.length + ' template(s) to trash?',
                'restore': 'Restore ' + ids.length + ' template(s)?',
                'delete_permanently': 'Permanently delete ' + ids.length + ' template(s)? This cannot be undone.'
            };

            if (confirmMessages[action] && !confirm(confirmMessages[action])) {
                return;
            }

            $.ajax({
                url: wpinvoiceProAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpinvoice_bulk_action_templates',
                    nonce: wpinvoiceProAdmin.nonce,
                    bulk_action: action,
                    template_ids: ids
                },
                success: function(response) {
                    if (response.success) {
                        WPInvoiceProAdmin.showNotice('success', response.data.message);
                        location.reload();
                    } else {
                        WPInvoiceProAdmin.showNotice('error', response.data.message);
                    }
                },
                error: function() {
                    WPInvoiceProAdmin.showNotice('error', 'An error occurred. Please try again.');
                }
            });
        },

        /**
         * Dashboard: Select all orders checkbox.
         */
        dashboardSelectAll: function() {
            var checked = $(this).prop('checked');
            $('#wpinvoice-dashboard-bulk-form input[name="order_ids[]"]').prop('checked', checked);
            WPInvoiceProAdmin.dashboardUpdateBulkBar();
        },

        /**
         * Dashboard: Update selection when individual checkbox changes.
         */
        dashboardUpdateSelection: function() {
            WPInvoiceProAdmin.dashboardUpdateBulkBar();
            WPInvoiceProAdmin.dashboardUpdateSelectAllState();
        },

        /**
         * Dashboard: Update bulk actions bar visibility and count.
         */
        dashboardUpdateBulkBar: function() {
            var $checked = $('#wpinvoice-dashboard-bulk-form input[name="order_ids[]"]:checked');
            var count = $checked.length;
            $('#wpinvoice-selected-num').text(count);

            if (count > 0) {
                // Check if any selected order doesn't have invoice
                var hasOrdersWithoutInvoice = false;
                $checked.each(function() {
                    if ($(this).data('has-invoice') == 0) {
                        hasOrdersWithoutInvoice = true;
                        return false; // break
                    }
                });

                // Nothing to do unless at least one selected order still needs a number.
                $('#wpinvoice-bulk-generate-btn').prop('disabled', !hasOrdersWithoutInvoice);

                $('#wpinvoice-bulk-bar').slideDown(200);
            } else {
                $('#wpinvoice-bulk-bar').slideUp(200);
            }
        },

        /**
         * Dashboard: Update select all checkbox state.
         */
        dashboardUpdateSelectAllState: function() {
            var $checkboxes = $('#wpinvoice-dashboard-bulk-form input[name="order_ids[]"]');
            var total = $checkboxes.length;
            var checked = $checkboxes.filter(':checked').length;
            $('#wpinvoice-select-all').prop('checked', total > 0 && total === checked);
        },

        /**
         * Dashboard: Generate invoices for selected orders without invoice.
         *
         * @param {Event} e Click event.
         */
        dashboardGenerateInvoices: function(e) {
            e.preventDefault();

            var $btn = $(this);
            var $checked = $('#wpinvoice-dashboard-bulk-form input[name="order_ids[]"]:checked');
            var ordersToGenerate = [];

            // Collect orders without invoice
            $checked.each(function() {
                if ($(this).data('has-invoice') == 0) {
                    ordersToGenerate.push($(this).val());
                }
            });

            if (ordersToGenerate.length === 0) {
                return;
            }

            // Disable button during processing
            $btn.prop('disabled', true).html('<span class="dashicons dashicons-update spin"></span> Generating...');

            // Show spinners in Actions column for orders being processed
            ordersToGenerate.forEach(function(orderId) {
                var $row = $('input[name="order_ids[]"][value="' + orderId + '"]').closest('tr');
                $row.find('td:last-child').html('<span class="spinner is-active" style="float:none;margin:0;"></span>');
            });

            // Generate invoices sequentially
            var generateNext = function(index) {
                if (index >= ordersToGenerate.length) {
                    // All done - update button
                    $btn.prop('disabled', false);
                    WPInvoiceProAdmin.dashboardUpdateBulkBar();
                    return;
                }

                var orderId = ordersToGenerate[index];
                $.ajax({
                    url: wpinvoiceProAdmin.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'wpinvoice_generate_invoice',
                        nonce: wpinvoiceProAdmin.nonce,
                        order_id: orderId
                    },
                    success: function(response) {
                        if (response.success) {
                            WPInvoiceProAdmin.dashboardUpdateOrderRow(orderId, response.data);
                        }
                        generateNext(index + 1);
                    },
                    error: function() {
                        // On error, show error icon or restore original
                        var $row = $('input[name="order_ids[]"][value="' + orderId + '"]').closest('tr');
                        $row.find('td:last-child').html('<span class="dashicons dashicons-warning" style="color:#d63638;"></span>');
                        generateNext(index + 1);
                    }
                });
            };

            generateNext(0);
        },

        /**
         * Dashboard: Update order row after invoice generation.
         *
         * @param {string} orderId Order ID.
         * @param {object} data    Response data with invoice_number and view_url.
         */
        dashboardUpdateOrderRow: function(orderId, data) {
            var $checkbox = $('input[name="order_ids[]"][value="' + orderId + '"]');
            var $row = $checkbox.closest('tr');

            // Update has-invoice data attribute
            $checkbox.data('has-invoice', 1);

            // Update Invoice # column (second column after checkbox)
            $row.find('td:eq(1)').html('<strong>' + data.invoice_number + '</strong>');

            // Update Actions column with view button
            $row.find('td:last-child').html(
                '<a href="' + data.view_url + '" class="button button-small" target="_blank" title="View Invoice">' +
                '<span class="dashicons dashicons-visibility"></span></a>'
            );
        },

        /**
         * Dashboard: Navigate when the order status filter changes.
         */
        dashboardApplyOrderFilter: function() {
            window.location.href = this.value;
        },

        /**
         * Settings: Add a category assignment via the REST API.
         */
        addAssignment: function() {
            var categoryId = $('#wpinvoice_category').val();
            var templateId = $('#wpinvoice_template').val();
            var priority = $('#wpinvoice_priority').val();

            if (!categoryId || !templateId) {
                alert(wpinvoiceProAdmin.i18n.assignmentMissingFields);
                return;
            }

            var $status = $('.wpinvoice-assignment-status');
            $status.text(wpinvoiceProAdmin.i18n.saving);

            $.ajax({
                url: wpinvoiceProAdmin.restUrl + 'wpinvoice/v1/category-assignments',
                method: 'POST',
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', wpinvoiceProAdmin.restNonce);
                },
                data: {
                    category_id: categoryId,
                    template_id: templateId,
                    priority: priority
                },
                success: function() {
                    $status.text(wpinvoiceProAdmin.i18n.assignmentSaved);
                    location.reload();
                },
                error: function() {
                    $status.text(wpinvoiceProAdmin.i18n.assignmentSaveError);
                }
            });
        },

        /**
         * Settings: Delete a category assignment via the REST API.
         */
        deleteAssignment: function() {
            if (!confirm(wpinvoiceProAdmin.i18n.assignmentDeleteConfirm)) {
                return;
            }

            var $btn = $(this);
            var id = $btn.data('id');

            $.ajax({
                url: wpinvoiceProAdmin.restUrl + 'wpinvoice/v1/category-assignments/' + id,
                method: 'DELETE',
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', wpinvoiceProAdmin.restNonce);
                },
                success: function() {
                    $btn.closest('tr').fadeOut(function() {
                        $(this).remove();
                        if ($('.wpinvoice-assignments-table tbody tr').length === 0) {
                            location.reload();
                        }
                    });
                },
                error: function() {
                    alert(wpinvoiceProAdmin.i18n.assignmentDeleteError);
                }
            });
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        WPInvoiceProAdmin.init();
    });

})(jQuery);
