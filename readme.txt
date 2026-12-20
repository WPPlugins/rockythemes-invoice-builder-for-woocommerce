=== Rocky PDF Invoice Builder for WooCommerce ===
Contributors: rockythemes
Tags: woocommerce invoice, woocommerce pdf invoice, invoice generator, print invoice, invoice template
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.1.1
WC requires at least: 8.0
WC tested up to: 11.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Drag-and-drop designer for WooCommerce PDF invoices and receipts. Build your layout visually and attach it to order emails automatically.

== Description ==

Invoice Builder hands you a canvas instead of a fixed template and a colour picker.

Drag elements onto the page, move them where you want them, set the type and colours, and watch the invoice update as you work. What you see in the editor is what lands in the PDF.

https://www.youtube.com/watch?v=MDcHiMQV_Fg

Everything described below is in this plugin, free. Nothing is time-limited and nothing is locked behind an upgrade. There is a commercial version, WPInvoice Pro, and what it adds is listed at the end of this page.

= Design it yourself =

The editor works in three sections — header, content and footer — and you drop elements into any of them. Every element carries its own typography, spacing, colour and alignment controls. Put the logo where your letterhead has it, not where a template decided.

Two-column layouts, dividers, custom images and free text blocks let you match an existing paper invoice closely enough that customers do not notice the change.

= Elements you can place =

* Logo, or a text logo if you have no image
* Invoice heading and invoice number
* Company details and customer details
* Billing and shipping addresses
* Issue date and due date
* Products table, with the columns you choose and optional product thumbnails
* Subtotal, tax, discount, fees, shipping and total
* Payment method
* Thank-you message and terms
* Free text, images, dividers and two-column groups

= It fills itself in =

Drop a variable anywhere text is allowed and it resolves per order: order number, dates, totals, billing and shipping fields, customer name, your company details. Write the sentence once and every invoice reads correctly.

= Numbering that matches your books =

Set a prefix, a suffix, a starting number and zero-padding, and choose whether the sequence resets yearly, monthly or never. The prefix and suffix take {year}, {month} and {day}, so INV-{year}- prints the year of the invoice. Numbers are assigned once and stay put.

= Attach it to the emails you already send =

Pick which WooCommerce emails carry the PDF — order completed, processing, or the customer invoice mail. The document is generated and attached as the mail goes out; nobody has to remember anything.

Customers can also open and download the invoice from My Account, if you want them to. That is off until you turn it on.

= E-invoices as UBL XML =

Switch on e-invoices and every invoice gets an XML twin that accounting software reads without retyping: UBL 2.1, following the European standard EN 16931 and Peppol BIS Billing 3.0. It carries the same number and amounts as the PDF, with the VAT breakdown per rate.

The XML is attached to the emails that carry the PDF and can be downloaded from the order screen and from My Account. It is off until you turn it on in Settings > E-Invoices. The plugin creates the file; it does not send it through the Peppol network.

= Receipts too =

Invoices and receipts each get their own template and their own default, so a receipt can look genuinely different rather than being an invoice with a changed title.

= Templates to start from =

Five designs ship with the plugin — Zafir, Objekt, Pressroom, Vervaine and Wildbloom — covering professional, minimal and editorial looks. Import one, then change whatever you like: they are ordinary templates, not locked presets.

= Nothing leaves your server =

The plugin makes no external requests. Ten font families and all five designs ship inside it, so the editor, the preview and the PDF all work on a site with no outbound internet access — and your customers' details are never sent anywhere to render a document.

= Built for how WooCommerce works now =

* Compatible with High-Performance Order Storage (HPOS)
* Works with block themes and classic themes
* Ready for translation — every string is internationalized, and translations are delivered through translate.wordpress.org
* The editor talks to a REST API, so it stays responsive on large templates

= What WPInvoice Pro adds =

The free plugin above is complete on its own. WPInvoice Pro is for shops that need more document types and more design choice:

* **Packing slips** — a warehouse copy built from any invoice layout, with prices and totals hidden automatically
* **Credit notes** — proper refund documents with their own numbering sequence
* **Batch printing** — select orders in the list and print or download them in one pass
* **The full Google Fonts library** — instead of the ten families bundled here
* **Custom font uploads** — use the typeface your brand already licenses
* **A larger design library** — more starting designs, added over time

Full feature list and pricing at https://wpinvoice.pro

== Installation ==

1. Install through Plugins → Add New, or upload the plugin folder to `/wp-content/plugins/`.
2. Activate it from the Plugins screen.
3. Finish the setup wizard that opens — it asks for your company details and a starting design.
4. Open Invoices → Templates whenever you want to change the layout.

WooCommerce must be installed and active.

= Minimum requirements =

* WordPress 6.2 or later
* WooCommerce 8.0 or later
* PHP 7.4 or later

== Frequently Asked Questions ==

= How do I get help? =

We take support seriously. We read this plugin's support forum every day and reply there. If you want an answer faster, open the chat at https://wpinvoice.pro and you will reach us directly.

= What happens to my data if I delete the plugin? =

Nothing, by default. Your templates, company details, invoice numbering and invoice history stay in the database, so reinstalling picks up where you left off — deleting a plugin by accident should not cost you your invoice history. If you would rather everything went with the plugin, untick "Keep my invoice data and settings" under Invoices → Settings → Advanced before you delete it.

= Does it need WooCommerce? =

Yes. The plugin builds documents from WooCommerce orders and does nothing without it.

= Will the PDF look like the editor? =

That is the point of the editor, and it holds for the fonts and designs that ship with the plugin. If you pick a font your server does not have, the PDF falls back to a default face — stay on the bundled families and the two match.

= Can customers download their own invoices? =

Yes, from My Account → Orders, once you enable it in the settings. It is off by default.

= Can I change the invoice numbers? =

Yes. Prefix, suffix, starting number, zero-padding, and a yearly, monthly or never reset.

= Does it work with HPOS? =

Yes, the plugin declares compatibility with High-Performance Order Storage.

= Can I move a template between sites? =

Yes. Export it to a file from one site and import that file on the other.

= Does it phone home? =

No. There are no external requests, no analytics and no tracking. Fonts and designs are files inside the plugin.

= Is there a paid version? =

Yes — WPInvoice Pro, described at the end of the plugin description above. This plugin is complete on its own; nothing here is a trial and nothing is locked.

== Screenshots ==

1. The visual editor: element palette on the left, the live A4 canvas in the middle, and the order you are previewing against on the right
2. Image elements — swap the logo, set a link, control width and alignment
3. Section properties — padding, background colour and background image
4. Typography per element, with the bundled font library one click away
5. Column rows with adjustable widths and one-click layout presets
6. Preview the template against any real WooCommerce order
7. Full-page preview before you save
8. The dashboard — recent orders, invoice totals and one-click generation
9. Start from a bundled design or from a blank page
10. Preview a starting design before you import it
11. The finished invoice, ready to print or download as PDF
12. Company details, applied to every document

== Changelog ==

= 1.1.1 =
* Changed: the plugin is now named Rocky PDF Invoice Builder for WooCommerce.

= 1.1.0 =
* New: e-invoices as UBL 2.1 XML (EN 16931, Peppol BIS 3.0), by email and download.

= 1.0.3 =
* New: {year}, {month} and {day} codes in the invoice number prefix and suffix.
* Button icons line up with the button text on every plugin screen.
* The customer's invoice viewer keeps the alignment of logos and images on themes that make every image a block.
* Stricter order item type checks, clean PHPStan report.
* Bundled designs print the store logo from Settings, not the demo logo.
* Empty Logo and Image elements show a placeholder in the editor only, not in previews.
* Every bundled design prints Subtotal, Discount, Shipping, Fees, Tax and Total, so the lines add up to the total, and carries no sample details (emails, VAT ID, bank accounts, brand names, logo links) onto real invoices.
* New "Hide when zero" option for the Discount, Shipping, Fees and Tax lines.
* The products table shows amounts before coupons, so the items add up to the Subtotal.
* PDF: rows of columns in a padded section no longer run off the right edge.
* Paper Size and orientation now apply to PDFs; they were always A4 portrait.
* Receipts on the order screen: View, Download and Regenerate.
* Fixed: {company_tax_id} in PDFs and the Company Details website line.
* The setup wizard leaves receipt attachments off while the receipt template is blank, and says where to design one.
* Security: stored invoices and receipts were protected only by .htaccess, which nginx ignores, so a guessed invoice-{number}.pdf address opened any customer's invoice. They now live in a folder with a random name made for each site.

= 1.0.2 =
* The Invoice column, Print Invoice and the order Invoice box appear once an invoice template is designed.

= 1.0.1 =
* Fixed: an order email could carry a blank PDF. With no receipt template, an empty receipt was attached to the Processing and Completed emails. A document whose template has no elements is no longer attached.
* Fixed: the default settings (attach invoices and receipts to emails, show the invoice buttons in My Account) only took effect after the settings had been saved once. They now apply from the first order.
* The My Account invoice buttons appear once the default invoice template has at least one element, instead of opening an empty page.
* Fixed: the customer's invoice page in My Account could turn into a 404 after the rewrite rules were rebuilt from wp-admin, for example by saving Settings > Permalinks. Its address is now registered on every request.
* In the setup wizard, Back and Continue stay visible while you scroll the template list.
* Once the store has three invoices and a designed invoice template, the plugin's Dashboard, Templates and Settings screens ask for a review on WordPress.org. "Maybe later" hides the request for 30 days; "Leave a review" and "I already did" hide it for good. It never appears on other admin screens or in the editor.
* The Support link on the plugin's Dashboard opens this plugin's support forum on WordPress.org.
* Errors while attaching a PDF to an email, or loading a font into a PDF, go to the WooCommerce log (WooCommerce > Status > Logs) instead of the PHP error log.
* Compatibility: explicit html_entity_decode() flags for PHP 8.1 and later, and no PHP 8.4 deprecation notice from the PDF service.
* Compatibility: tested with WordPress 7.1 and WooCommerce 11.1.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.1 =
New plugin name. Nothing else changes.

= 1.1.0 =
Adds e-invoices as UBL 2.1 XML and date codes in invoice numbers.

= 1.0.3 =
Button icons sit centred in their buttons.

= 1.0.2 =
Hides the order invoice links until a template is designed.

= 1.0.1 =
Stops blank PDF attachments on order emails and makes the default email settings work without saving them first.

= 1.0.0 =
First release.
