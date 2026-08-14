/**
 * Invoice Builder - Setup Wizard JavaScript
 */

(function($) {
    'use strict';

    const WPInvoiceWizard = {
        currentStep: 1,
        totalSteps: 4,
        selectedTemplate: null,
        selectedTemplateName: null,
        createdTemplateId: null,

        /**
         * Initialize wizard
         */
        init: function() {
            this.bindEvents();
            this.preselectFirstTemplate();
        },

        /**
         * Pre-select the first included template so the user can continue
         */
        preselectFirstTemplate: function() {
            const $freeCard = $('.template-card.free').first();
            if ($freeCard.length) {
                const templateId = $freeCard.data('template-id');
                const templateName = $freeCard.find('.template-name').text();

                // Select the free template
                $freeCard.addClass('selected');
                this.selectedTemplate = templateId;
                this.selectedTemplateName = templateName;

                // Enable continue button
                $('.wizard-step[data-step="1"] .wizard-next').prop('disabled', false);
            }
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            const self = this;

            // Step 1: Template Selection
            $('.template-card').on('click', function(e) {
                // Don't select when clicking the preview button
                if ($(e.target).closest('.template-preview-btn').length) return;
                self.selectTemplate($(this));
            });

            // Template Preview
            $('.template-preview-btn').on('click', function(e) {
                e.stopPropagation();
                self.showPreview($(this).closest('.template-card'));
            });
            $('.wizard-preview-back').on('click', function() {
                self.hidePreview();
            });
            $('.wizard-preview-nav-btn').on('click', function() {
                self.navigateWizardPreview(parseInt($(this).data('direction')));
            });
            $('.wizard-preview-use').on('click', function() {
                self.useFromPreview();
            });

            // Step 3: Company Details
            $('#wizard-fetch-wc-info').on('click', function() {
                self.fetchWooCommerceInfo();
            });

            // Step 4: Email Settings - toggle dependent sub-field lists
            $('#wizard-attach-invoice').on('change', function() {
                $('.wizard-email-types')[this.checked ? 'slideDown' : 'slideUp'](150);
            });
            $('#wizard-attach-receipt').on('change', function() {
                $('.wizard-receipt-email-types')[this.checked ? 'slideDown' : 'slideUp'](150);
            });
            $('#wizard-auto-generate').on('change', function() {
                $('.wizard-auto-gen-statuses')[this.checked ? 'slideDown' : 'slideUp'](150);
            });

            // Navigation
            $('.wizard-back').on('click', function() {
                self.goToStep(self.currentStep - 1);
            });

            $('.wizard-next').on('click', function() {
                self.handleNextStep();
            });

            // Step 4: Finish
            $('.wizard-finish').on('click', function() {
                self.finishWizard();
            });

            // Skip all
            $('.wizard-skip-all').on('click', function(e) {
                e.preventDefault();
                self.skipWizard();
            });
        },

        /**
         * Restore a Continue button to the state it had before an AJAX call.
         *
         * The label is read back from the markup rather than hardcoded, so a
         * translated site does not end up with an English button.
         *
         * @param {jQuery} $button The button to reset.
         */
        resetNextButton: function($button) {
            const original = $button.data('label') || $button.text();
            $button.data('label', original);
            $button.removeClass('loading').prop('disabled', false).text(original);
        },

        /**
         * Go to specific step
         */
        goToStep: function(step) {
            if (step < 1 || step > this.totalSteps) return;

            // Update current step
            this.currentStep = step;

            // Update progress bar
            $('.progress-step').each(function(index) {
                const stepNum = index + 1;
                $(this).removeClass('active completed');
                if (stepNum < step) {
                    $(this).addClass('completed');
                } else if (stepNum === step) {
                    $(this).addClass('active');
                }
            });

            // Update progress lines
            $('.progress-line').each(function(index) {
                if (index < step - 1) {
                    $(this).addClass('completed');
                } else {
                    $(this).removeClass('completed');
                }
            });

            // Show current step content
            $('.wizard-step').removeClass('active');
            $(`.wizard-step[data-step="${step}"]`).addClass('active');

            // Scroll to top
            window.scrollTo(0, 0);

            // Step-specific actions
            if (step === 4) {
                this.showCompletion();
            }
        },

        /**
         * Handle next step button
         */
        handleNextStep: function() {
            const self = this;

            switch (this.currentStep) {
                case 1:
                    // Template selection - validate and create template
                    // Note: selectedTemplate can be 0 (Default Invoice), so check for null specifically
                    if (this.selectedTemplate === null) {
                        this.showToast(wpinvoiceWizard.i18n.selectTemplate, 'error');
                        return;
                    }
                    this.createTemplateFromSelection();
                    break;

                case 2:
                    // Company details - save and continue
                    this.saveCompanyDetails(function() {
                        self.goToStep(3);
                    });
                    break;

                case 3:
                    // Email settings - save and continue
                    this.saveEmailSettings(function() {
                        self.goToStep(4);
                    });
                    break;

                default:
                    this.goToStep(this.currentStep + 1);
            }
        },

        /**
         * Select template
         */
        selectTemplate: function($card) {
            const templateId = $card.data('template-id');
            const templateName = $card.find('.template-name').text();

            // Deselect others
            $('.template-card').removeClass('selected');

            // Select this one
            $card.addClass('selected');
            this.selectedTemplate = templateId;
            this.selectedTemplateName = templateName;

            // Enable continue button
            $('.wizard-step[data-step="1"] .wizard-next').prop('disabled', false);
        },

        /**
         * Show template preview.
         *
         * @param {jQuery} $card Template card element.
         */
        showPreview: function($card) {
            var imageUrl = $card.find('.template-thumbnail img').attr('src');
            var name = $card.find('.template-name').text();
            if (!imageUrl) return;

            this.$previewCard = $card;
            $('.wizard-preview-title').text(name);
            $('.wizard-preview-image').attr('src', imageUrl);
            $('.wizard-step[data-step="1"] .template-grid').hide();
            $('.wizard-step[data-step="1"] .step-actions').hide();
            $('.wizard-template-preview').show();
            this.updateWizardPreviewNav();
        },

        /**
         * Hide template preview and return to grid.
         */
        hidePreview: function() {
            $('.wizard-template-preview').hide();
            $('.wizard-step[data-step="1"] .template-grid').show();
            $('.wizard-step[data-step="1"] .step-actions').show();
        },

        /**
         * Navigate to previous/next template in preview.
         *
         * @param {number} direction -1 for previous, 1 for next.
         */
        navigateWizardPreview: function(direction) {
            var $cards = $('.template-card').filter(function() {
                return $(this).find('.template-thumbnail img').length > 0;
            });
            var currentIndex = $cards.index(this.$previewCard);
            var newIndex = currentIndex + direction;
            if (newIndex < 0 || newIndex >= $cards.length) return;

            var $newCard = $cards.eq(newIndex);
            this.$previewCard = $newCard;
            $('.wizard-preview-title').text($newCard.find('.template-name').text());
            $('.wizard-preview-image').attr('src', $newCard.find('.template-thumbnail img').attr('src'));
            this.updateWizardPreviewNav();
        },

        /**
         * Use the currently previewed template.
         */
        useFromPreview: function() {
            if (this.$previewCard) {
                this.selectTemplate(this.$previewCard);
            }
            this.hidePreview();
        },

        /**
         * Update disabled state of wizard preview navigation buttons.
         */
        updateWizardPreviewNav: function() {
            var $cards = $('.template-card').filter(function() {
                return $(this).find('.template-thumbnail img').length > 0;
            });
            var idx = $cards.index(this.$previewCard);
            $('.wizard-preview-nav-btn[data-direction="-1"]').prop('disabled', idx <= 0);
            $('.wizard-preview-nav-btn[data-direction="1"]').prop('disabled', idx >= $cards.length - 1);
        },

        /**
         * Create template from selection
         */
        createTemplateFromSelection: function() {
            const self = this;
            const $button = $('.wizard-step[data-step="1"] .wizard-next');

            // Prevent double submission
            if ($button.prop('disabled')) {
                return;
            }

            // Coming back to this step and pressing Continue again would otherwise
            // create a second template.
            if (this.createdTemplateId) {
                this.goToStep(2);
                return;
            }

            $button.data('label', $button.text());
            $button.addClass('loading').prop('disabled', true).text(wpinvoiceWizard.i18n.creating);

            $.ajax({
                url: wpinvoiceWizard.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpinvoice_wizard_create_template',
                    nonce: wpinvoiceWizard.nonce,
                    template_id: this.selectedTemplate,
                    template_name: this.selectedTemplateName
                },
                success: function(response) {
                    self.resetNextButton($button);

                    if (response.success) {
                        self.createdTemplateId = response.data.template_id;
                        self.goToStep(2);
                    } else {
                        self.showToast(response.data.message || wpinvoiceWizard.i18n.error, 'error');
                    }
                },
                error: function() {
                    self.resetNextButton($button);
                    self.showToast(wpinvoiceWizard.i18n.error, 'error');
                }
            });
        },

        /**
         * Fetch WooCommerce info
         */
        fetchWooCommerceInfo: function() {
            const $button = $('#wizard-fetch-wc-info');
            const $status = $('.fetch-status');

            $button.addClass('loading').prop('disabled', true);
            $status.removeClass('success').text(wpinvoiceWizard.i18n.fetching);

            // Use wizard AJAX endpoint
            $.ajax({
                url: wpinvoiceWizard.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpinvoice_wizard_fetch_wc_info',
                    nonce: wpinvoiceWizard.nonce
                },
                success: function(response) {
                    $button.removeClass('loading').prop('disabled', false);

                    if (response.success) {
                        const data = response.data;
                        $('#wizard-company-name').val(data.company_name || '');
                        $('#wizard-company-address').val(data.company_address || '');
                        $('#wizard-company-email').val(data.company_email || '');
                        $status.addClass('success').text(wpinvoiceWizard.i18n.fetched);

                        setTimeout(function() {
                            $status.text('');
                        }, 2000);
                    } else {
                        $status.text(wpinvoiceWizard.i18n.error);
                    }
                },
                error: function() {
                    $button.removeClass('loading').prop('disabled', false);
                    $status.text(wpinvoiceWizard.i18n.error);
                }
            });
        },

        /**
         * Save company details
         */
        saveCompanyDetails: function(callback) {
            const self = this;
            const $button = $('.wizard-step[data-step="2"] .wizard-next');
            const formData = {
                action: 'wpinvoice_wizard_save_company',
                nonce: wpinvoiceWizard.nonce,
                company_name: $('#wizard-company-name').val(),
                company_address: $('#wizard-company-address').val(),
                company_phone: $('#wizard-company-phone').val(),
                company_email: $('#wizard-company-email').val(),
                company_tax_id: $('#wizard-company-tax-id').val()
            };

            $button.data('label', $button.data('label') || $button.text());
            $button.addClass('loading').text(wpinvoiceWizard.i18n.saving);

            $.ajax({
                url: wpinvoiceWizard.ajaxUrl,
                type: 'POST',
                data: formData,
                success: function(response) {
                    self.resetNextButton($button);

                    if (response.success) {
                        if (callback) callback();
                    } else {
                        self.showToast(response.data.message || wpinvoiceWizard.i18n.error, 'error');
                    }
                },
                error: function() {
                    self.resetNextButton($button);
                    self.showToast(wpinvoiceWizard.i18n.error, 'error');
                }
            });
        },

        /**
         * Save email & automation settings
         */
        saveEmailSettings: function(callback) {
            const self = this;
            const $button = $('.wizard-step[data-step="3"] .wizard-next');
            const checkedValues = function(name) {
                return $('input[name="' + name + '"]:checked').map(function() {
                    return this.value;
                }).get();
            };

            const formData = {
                action: 'wpinvoice_wizard_save_email',
                nonce: wpinvoiceWizard.nonce,
                attach_to_emails: $('#wizard-attach-invoice').is(':checked') ? 1 : '',
                'email_types[]': checkedValues('email_types[]'),
                attach_receipt_to_emails: $('#wizard-attach-receipt').is(':checked') ? 1 : '',
                'receipt_email_types[]': checkedValues('receipt_email_types[]'),
                auto_generate_invoice: $('#wizard-auto-generate').is(':checked') ? 1 : '',
                'auto_generate_statuses[]': checkedValues('auto_generate_statuses[]'),
                enable_customer_downloads: $('#wizard-customer-downloads').is(':checked') ? 1 : ''
            };

            $button.data('label', $button.data('label') || $button.text());
            $button.addClass('loading').text(wpinvoiceWizard.i18n.saving);

            $.ajax({
                url: wpinvoiceWizard.ajaxUrl,
                type: 'POST',
                data: formData,
                success: function(response) {
                    self.resetNextButton($button);

                    if (response.success) {
                        if (callback) callback();
                    } else {
                        self.showToast((response.data && response.data.message) || wpinvoiceWizard.i18n.error, 'error');
                    }
                },
                error: function() {
                    self.resetNextButton($button);
                    self.showToast(wpinvoiceWizard.i18n.error, 'error');
                }
            });
        },

        /**
         * Show completion step
         */
        showCompletion: function() {
            // Update template name display
            const templateName = this.selectedTemplateName || 'My Invoice Template';
            $('.template-name-display').text(templateName);

            // Trigger confetti after a short delay (400ms for better visual effect)
            setTimeout(() => {
                this.triggerConfetti();
            }, 600);
        },

        /**
         * Finish wizard
         */
        finishWizard: function() {
            const self = this;
            const $button = $('.wizard-finish');

            $button.addClass('loading').text(wpinvoiceWizard.i18n.completing);

            $.ajax({
                url: wpinvoiceWizard.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpinvoice_wizard_complete',
                    nonce: wpinvoiceWizard.nonce
                },
                success: function(response) {
                    if (response.success) {
                        window.location.href = response.data.redirect_url;
                    } else {
                        $button.removeClass('loading').text('Go to Dashboard');
                        self.showToast(wpinvoiceWizard.i18n.error, 'error');
                    }
                },
                error: function() {
                    $button.removeClass('loading').text('Go to Dashboard');
                    self.showToast(wpinvoiceWizard.i18n.error, 'error');
                }
            });
        },

        /**
         * Skip wizard entirely
         */
        skipWizard: function() {
            $.ajax({
                url: wpinvoiceWizard.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpinvoice_wizard_skip',
                    nonce: wpinvoiceWizard.nonce
                },
                success: function(response) {
                    if (response.success) {
                        window.location.href = response.data.redirect_url;
                    }
                }
            });
        },

        /**
         * Complete wizard and redirect
         */
        completeAndRedirect: function(redirectUrl) {
            $.ajax({
                url: wpinvoiceWizard.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpinvoice_wizard_complete',
                    nonce: wpinvoiceWizard.nonce
                },
                complete: function() {
                    window.location.href = redirectUrl;
                }
            });
        },

        /**
         * Show toast notification
         */
        showToast: function(message, type = 'info') {
            // Remove existing toast
            $('.wizard-toast').remove();

            const $toast = $(`<div class="wizard-toast ${type}">${message}</div>`);
            $('body').append($toast);

            // Show toast
            setTimeout(function() {
                $toast.addClass('show');
            }, 10);

            // Hide after 3 seconds
            setTimeout(function() {
                $toast.removeClass('show');
                setTimeout(function() {
                    $toast.remove();
                }, 300);
            }, 3000);
        },

        /**
         * Trigger confetti animation (slow, smooth, longer duration)
         */
        triggerConfetti: function() {
            const canvas = document.getElementById('confetti-canvas');
            if (!canvas) return;

            const ctx = canvas.getContext('2d');
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;

            const particles = [];
            const particleCount = 300;
            const colors = ['#7f54b3', '#9b5c8f', '#7ad03a', '#ffba00', '#667eea', '#764ba2'];

            // Create particles with slower velocities for smoother effect
            for (let i = 0; i < particleCount; i++) {
                particles.push({
                    x: canvas.width / 2,
                    y: canvas.height / 2,
                    vx: (Math.random() - 0.5) * 12,      // Horizontal spread
                    vy: (Math.random() - 0.5) * 12 - 6, // Vertical spread
                    color: colors[Math.floor(Math.random() * colors.length)],
                    size: Math.random() * 8 + 4,
                    rotation: Math.random() * 360,
                    rotationSpeed: (Math.random() - 0.5) * 6,
                    gravity: 0.09,    // Moderate fall speed
                    friction: 0.996,  // Balanced slowdown
                    opacity: 1
                });
            }

            let animationFrame;
            const animate = () => {
                ctx.clearRect(0, 0, canvas.width, canvas.height);

                let activeParticles = 0;

                particles.forEach(particle => {
                    if (particle.opacity <= 0) return;

                    activeParticles++;

                    // Update position
                    particle.vy += particle.gravity;
                    particle.vx *= particle.friction;
                    particle.vy *= particle.friction;
                    particle.x += particle.vx;
                    particle.y += particle.vy;
                    particle.rotation += particle.rotationSpeed;

                    // Fade out more slowly when below screen
                    if (particle.y > canvas.height - 150) {
                        particle.opacity -= 0.004; // Balanced fade speed
                    }

                    // Draw particle
                    ctx.save();
                    ctx.translate(particle.x, particle.y);
                    ctx.rotate(particle.rotation * Math.PI / 180);
                    ctx.globalAlpha = particle.opacity;
                    ctx.fillStyle = particle.color;
                    ctx.fillRect(-particle.size / 2, -particle.size / 2, particle.size, particle.size);
                    ctx.restore();
                });

                if (activeParticles > 0) {
                    animationFrame = requestAnimationFrame(animate);
                } else {
                    cancelAnimationFrame(animationFrame);
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                }
            };

            animate();
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        if ($('.wpinvoice-wizard-wrap').length) {
            WPInvoiceWizard.init();
        }
    });

})(jQuery);
