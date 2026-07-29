=== Aomark for WooCommerce ===
Contributors: aomark
Tags: woocommerce, elementor, product catalog, ajax filters, cart
Requires at least: 6.0
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.0.0-rc.8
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

== Installation ==

1. Install and activate WooCommerce and Elementor.
2. Upload the `aomark-for-woocommerce` plugin folder or ZIP.
3. Activate Aomark for WooCommerce.
4. Add an Aomark widget in Elementor and configure its Content, Layout, and Style sections.
5. Save permalinks if the site has just enabled WooCommerce archives.

== Frequently Asked Questions ==

= Does the catalog work without JavaScript? =

Yes. Search and sorting use GET forms, while taxonomy and pagination controls are normal links. JavaScript enhances them with AJAX and history management.

= Does it support variable products? =

Yes. Archive actions use WooCommerce's native loop behavior, while the Product Purchase widget renders WooCommerce's native variation form and variation script.

= Does it modify my theme or WooCommerce notices globally? =

No. CSS is scoped to plugin roots, and the plugin does not suppress or replace global WooCommerce notices.

= Why does the public catalog request not use a nonce? =

It is a read-only public query. Expiring logged-out nonces are not an authorization boundary and conflict with full-page caching. Immutable query policy is signed by the server, and all visitor-controlled state is independently validated and bounded.

== Changelog ==

= 1.0.0-rc.8 =

* Made catalog search and pagination deep links reload-safe without colliding with WordPress search redirects or the main archive pagination query.
* Kept search and sort state in crawlable category links so modified clicks and no-JavaScript navigation match AJAX behavior.
* Gave non-owner catalogs stable scoped URL keys while limiting browser-history ownership to one archive-compatible widget.
* Fixed WooCommerce price-desc/latest mapping, preserved third-party catalog-visibility filters, and primed thumbnail caches.
* Rejected duplicate in-flight archive add-to-cart clicks and aligned direct-search document titles with visible results.
* Split catalog, purchase, and cart asset paths so each widget loads only the frontend runtime it needs.
* Kept the cart label and localized live item count in a stable accessible-name and status-region contract.

= 1.0.0-rc.7 =

* Limited browser-history ownership to real WooCommerce shop and product-taxonomy archives so embedded catalogs keep their host-page URL.

= 1.0.0-rc.6 =

* Kept catalog AJAX functional while preventing Elementor edit and preview renders from replacing the browser URL.

= 1.0.0-rc.5 =

* Declared WooCommerce variation handling as a Product Purchase widget dependency so dynamically rendered Elementor previews initialize correctly.

= 1.0.0-rc.4 =

* Made stock visibility deterministic for grouped and asynchronously loaded variable-product availability.
* Made native stock filtering re-entrant and final within the widget render scope.

= 1.0.0-rc.3 =

* Prevented duplicate parent stock output in native product purchase forms while preserving variation availability.

= 1.0.0-rc.2 =

* Resolved Plugin Check escaping, deprecated API, and forbidden-function findings.
* Documented intentional read-only request handling and required WooCommerce query/global integrations for static analysis.

= 1.0.0-rc.1 =

* Rebuilt the preserved catalog baseline as a universal Aomark plugin.
* Added secure AJAX catalog queries, standard archive URLs, deterministic history, and archive descriptions.
* Added responsive Elementor Content, Layout, and Style controls.
* Added native WooCommerce product purchase and live cart widgets.
* Added accessibility, release packaging, CI, recovery, and two-stage QA contracts.
