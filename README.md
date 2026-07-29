# Veltom Catalog Widgets

Custom Elementor widget for a WooCommerce AJAX product archive/catalog.

## Widget

**Veltom AJAX Product Archive**

Use it inside an Elementor **Product Archive** template.
Recommended condition: **All Product Archives**.

## What it includes

- AJAX product search
- AJAX category filtering
- AJAX sorting
- AJAX pagination
- Product grid
- Optional price display
- Optional icon-only cart button
- Simple products: AJAX add to cart from archive, with “Dodato!” tooltip
- Variable/grouped products: cart icon opens product page in a new tab, with “Izaberite opciju” tooltip
- Elementor controls for modules, product card and styles

## Notes

This plugin does not change checkout or single product templates. It only renders the archive/catalog widget.

## 1.0.9
- Added a visible AJAX loading spinner overlay instead of only washing out the catalog area.

## 1.0.8
- Added separate Elementor styling controls for the details button and cart icon button.
- Added circular category count badges and stronger active category state.

## 1.0.7
- Reset category filter buttons so theme/global button styles cannot add green backgrounds to every category item.
- Added optional category normal/hover background style controls while keeping the default category list clean and transparent.

## 1.0.6
- Added an Elementor toggle for the search submit button. The search field can now work without a visible button, while Enter key and live AJAX search still work.

## 1.0.5
- Added hover/focus tooltip for products that require options.

## 1.0.4
- Tooltip for cart actions is now rendered as a fixed floating element to avoid clipping inside product cards.
- Product cards no longer clip cart action feedback.

## 1.0.3

- Aligned product price/footer area so prices sit consistently above the card buttons.


## 1.0.10
- Added [veltom_cart_link] and [veltom_cart_count] shortcodes for a direct cart-page button with an AJAX-updated cart bubble.


## 1.0.11

- Added an editable Elementor widget named **Veltom Cart Button** for linking directly to the cart page with a live cart count bubble.
- Existing AJAX product archive widget styles were not changed.


== 1.0.12 ==
- Hide the default WooCommerce add-to-cart success banner on single product pages while preserving cart behavior and validation notices.


== 1.0.16 ==
- Added URL state preservation for the AJAX catalog filters. Selected category, search, sorting and page are restored when returning with the browser Back button.


= 1.0.17 =
* Added AJAX-updated archive/category description support, including optional external description selector.
