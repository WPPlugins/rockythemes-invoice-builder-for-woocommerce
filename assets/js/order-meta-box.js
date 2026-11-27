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
        var doc = $btn.data('doc') || 'invoice';

        if ($btn.hasClass('loading')) {
            return;
        }

        $btn.addClass('loading');

        $.post(wpinvoiceOrderMetaBox.ajaxUrl, {
            action: 'wpinvoice_regenerate_invoice',
            order_id: orderId,
            doc: doc,
            refund_id: $btn.data('refund-id') || 0,
            nonce: $('#wpinvoice_meta_box_nonce').val()
        }, function(response) {
            $btn.removeClass('loading');
            if (response.success) {
                location.reload();
            } else {
                alert((response.data && response.data.message) || wpinvoiceOrderMetaBox.i18n.failed);
            }
        }).fail(function() {
            $btn.removeClass('loading');
            alert(wpinvoiceOrderMetaBox.i18n.requestFailed);
        });
    });

})(jQuery);
