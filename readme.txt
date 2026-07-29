=== Aomark for WooCommerce ===
Contributors: alex2703
Tags: woocommerce, elementor, product catalog, ajax, cart
Requires at least: 6.2
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Theme-neutral Elementor widgets for WooCommerce catalogs, native product purchase forms, and live cart links.

== Description ==

Aomark for WooCommerce provides three scoped Elementor widgets:

* Product Catalog: progressive product search, taxonomy filters, WooCommerce sorting, result counts, pagination, archive titles, and archive descriptions with optional AJAX enhancement.
* Cart Button: an accessible cart, checkout, or custom link with an optional live cart count.
* Product Purchase: WooCommerce's native simple, variable, grouped, external, and extension product-type purchase forms.

The URL-owning catalog uses real WordPress term archive URLs; additional catalogs keep independent state in bounded widget-scoped query keys. Search and sorting remain valid GET forms without JavaScript. AJAX requests are abortable, update browser history only after a successful response, and restore server-authoritative state on Back/Forward.

The plugin does not replace WooCommerce cart validation, notices, fragments, variation logic, or product-type templates.

All catalog requests stay on the WordPress site where the plugin is installed. The plugin does not contact Aomark services, add telemetry, track visitors, or send personal data to Aomark or another external service.

The distributed PHP, JavaScript, and CSS are human-readable source files and are not obfuscated.

== Installation ==

1. Use WordPress 6.2 or newer with PHP 7.4 or newer.
2. Install and activate WooCommerce 8.0 or newer and Elementor 3.15 or newer.
3. Upload the `aomark-for-woocommerce` plugin folder or ZIP.
4. Activate Aomark for WooCommerce.
5. Add an Aomark widget in Elementor and configure its Content, Layout, and Style sections.
6. Save permalinks if the site has just enabled WooCommerce archives.

== Frequently Asked Questions ==

= Does the catalog work without JavaScript? =

Yes. Search and sorting use GET forms, while taxonomy and pagination controls are normal links. JavaScript enhances them with AJAX and history management.

= Does it support variable products? =

Yes. Archive actions use WooCommerce's native loop behavior, while the Product Purchase widget renders WooCommerce's native variation form and variation script.

= Does it modify my theme or WooCommerce notices globally? =

No. CSS is scoped to plugin roots, and the plugin does not suppress or replace global WooCommerce notices.

= Why does the public catalog request not use a nonce? =

It is a read-only public query. Expiring logged-out nonces are not an authorization boundary and conflict with full-page caching. Immutable query policy is signed by the server, and all visitor-controlled state is independently validated and bounded.

= Does the plugin send data to Aomark or use an external service? =

No. It uses only the site's own WordPress and WooCommerce endpoints. It does not add telemetry, visitor tracking, or calls to an Aomark service.

== Changelog ==

= 1.0.0 =

* Initial public release.
* Added a theme-neutral Elementor product catalog with progressive AJAX search, taxonomy filters, sorting, result counts, pagination, archive titles, descriptions, and canonical archive links.
* Added responsive Content, Layout, and Style controls with independent multi-widget URL state and deterministic Back/Forward restoration.
* Added native WooCommerce purchase forms for simple, variable, grouped, external, and extension product types.
* Added accessible cart and checkout links with optional live cart counts.
* Added bounded, signed public catalog queries, scoped assets, package checks, and compatibility declarations.
