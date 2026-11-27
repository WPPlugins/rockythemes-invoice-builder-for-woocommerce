/**
 * Invoice Builder - Review request
 *
 * @package RockyThemes\WPInvoicePro
 */

(function($) {
    'use strict';

    function save($notice, choice) {
        $.post(window.ajaxurl, {
            action: 'wpinvoice_review_notice',
            choice: choice,
            nonce: $notice.data('nonce')
        });
    }

    // The review link is left to open its tab; the notice goes either way.
    $(document).on('click', '.wpinvoice-review-notice [data-choice]', function() {
        var $notice = $(this).closest('.wpinvoice-review-notice');

        save($notice, $(this).data('choice'));
        $notice.fadeTo(100, 0, function() {
            $notice.slideUp(100, function() {
                $notice.remove();
            });
        });
    });

    // Core hides the notice on the close button; this keeps it hidden for 30 days.
    $(document).on('click', '.wpinvoice-review-notice .notice-dismiss', function() {
        save($(this).closest('.wpinvoice-review-notice'), 'later');
    });
})(jQuery);
