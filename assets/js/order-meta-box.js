/**
 * Invoice Builder - Order edit screen meta box
 *
 * @package RockyThemes\WPInvoicePro
 */

(function($) {
    'use strict';

    $(document).on('click', '.wpinvoice-regenerate-btn', function(e) {
        e.preventDefault();

        var $btn = $(this);
        var orderId = $btn.data('order-id');

        if ($btn.hasClass('loading')) {
            return;
        }

        $btn.addClass('loading');

        $.post(wpinvoiceOrderMetaBox.ajaxUrl, {
            action: 'wpinvoice_regenerate_invoice',
            order_id: orderId,
            nonce: $('#wpinvoice_meta_box_nonce').val()
        }, function(response) {
            $btn.removeClass('loading');
            if (response.success) {
                location.reload();
            } else {
                alert(response.data || wpinvoiceOrderMetaBox.i18n.failed);
            }
        }).fail(function() {
            $btn.removeClass('loading');
            alert(wpinvoiceOrderMetaBox.i18n.requestFailed);
        });
    });

})(jQuery);
