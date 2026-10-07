/**
 * Opens My Account invoice download links in a new tab.
 *
 * @package RockyThemes\WPInvoicePro
 */

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('a.wpinvoice_download').forEach(function(a) {
        a.setAttribute('target', '_blank');
    });
});
