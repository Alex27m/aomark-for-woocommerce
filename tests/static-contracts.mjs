import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

import {
	NPM_PACKAGE_FILES,
	PLUGIN_SLUG,
	ROOT_DIRECTORY,
	collectPackageFiles,
} from '../scripts/build-plugin.mjs';

const TEST_PATH = fileURLToPath(import.meta.url);
const EXPECTED_ROOT = path.resolve(path.dirname(TEST_PATH), '..');
assert.equal(ROOT_DIRECTORY, EXPECTED_ROOT, 'Build and test tooling must resolve the same repository root.');
assert.equal(PLUGIN_SLUG, 'aomark-for-woocommerce', 'The release package slug is a public contract.');

const read = (relativePath) => readFile(path.join(ROOT_DIRECTORY, relativePath), 'utf8');
const escapeRegex = (value) => value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

const packageJson = JSON.parse(await read('package.json'));
assert.equal(packageJson.private, true, 'The tooling package must never be published to npm.');
assert.equal(packageJson.name, PLUGIN_SLUG, 'The npm tooling name must match the plugin slug.');
assert.deepEqual(
	[...packageJson.files].sort(),
	[...NPM_PACKAGE_FILES].sort(),
	'package.json and the deterministic builder must expose the same top-level allowlist.',
);

const packageFiles = await collectPackageFiles();
assert.ok(packageFiles.length >= 7, 'The package must contain the bootstrap, metadata, runtime, and assets.');
assert.equal(
	packageFiles.filter((relativePath) => path.basename(relativePath) === 'aomark-for-woocommerce.php').length,
	1,
	'The package must contain exactly one canonical plugin bootstrap.',
);
assert.ok(
	! packageFiles.includes('veltom-catalog-widgets.php'),
	'The legacy Veltom bootstrap must not be distributable.',
);

const plugin = await read('aomark-for-woocommerce.php');
const readme = await read('readme.txt');
const license = await read('LICENSE');
const headerVersion = plugin.match(/^ \* Version:\s*([^\r\n]+)$/m)?.[1]?.trim();
const runtimeVersion = plugin.match(
	/define\(\s*['"]AOMARK_FOR_WOOCOMMERCE_VERSION['"]\s*,\s*['"]([^'"]+)['"]\s*\)/,
)?.[1];
const stableVersion = readme.match(/^Stable tag:\s*([^\r\n]+)$/m)?.[1]?.trim();
const pluginLicense = plugin.match(/^ \* License:\s*([^\r\n]+)$/m)?.[1]?.trim();
const readmeLicense = readme.match(/^License:\s*([^\r\n]+)$/m)?.[1]?.trim();

assert.match(plugin, /^ \* Plugin Name:\s*Aomark for WooCommerce\s*$/m, 'The canonical plugin name must be present.');
assert.match(plugin, /^ \* Text Domain:\s*aomark-for-woocommerce\s*$/m, 'The text domain must match the slug.');
assert.match(
	plugin,
	/^ \* Author URI:\s*https:\/\/profiles\.wordpress\.org\/alex2703\/\s*$/m,
	'The public author URI must point to the verified WordPress.org owner profile.',
);
assert.doesNotMatch(plugin, /^ \* Plugin URI:/m, 'Plugin URI must stay omitted until a live plugin-specific page exists.');
assert.match(plugin, /^ \* Requires at least:\s*6\.2\s*$/m, 'The tested WordPress minimum version must remain explicit.');
assert.match(plugin, /^ \* Requires PHP:\s*7\.4\s*$/m, 'The tested PHP minimum version must remain explicit.');
assert.match(plugin, /^ \* WC requires at least:\s*8\.0\s*$/m, 'The tested WooCommerce minimum version must remain explicit.');
assert.ok(headerVersion, 'The plugin header must declare a version.');
assert.equal(headerVersion, runtimeVersion, 'Header and runtime versions must match.');
assert.equal(headerVersion, stableVersion, 'Plugin and WordPress readme versions must match.');
assert.match(stableVersion, /^\d+\.\d+\.\d+$/, 'The WordPress.org stable tag must be numeric and dot-separated.');
assert.match(readme, /^Contributors:\s*alex2703\s*$/m, 'The WordPress.org contributor must be the verified owner account.');
assert.equal(pluginLicense, readmeLicense, 'Plugin and WordPress readme license declarations must match exactly.');
assert.match(readme, /^Tested up to:\s*\d+\.\d+\s*$/m, 'readme.txt must declare Tested up to.');
assert.match(
	readme,
	/WooCommerce 8\.0 or newer and Elementor 3\.15 or newer/,
	'Dependency documentation must state the tested WooCommerce and Elementor minimums.',
);
assert.match(license, /GNU GENERAL PUBLIC LICENSE/i, 'The distributable license must contain the GPL text.');

const textExtensions = new Set([
	'',
	'.css',
	'.html',
	'.js',
	'.json',
	'.md',
	'.php',
	'.po',
	'.pot',
	'.svg',
	'.txt',
	'.xml',
]);
const releaseText = [];

for (const relativePath of packageFiles) {
	if (textExtensions.has(path.extname(relativePath).toLowerCase())) {
		releaseText.push(`${relativePath}\n${await read(relativePath)}`);
	}
}

const distributableSource = releaseText.join('\n');
assert.doesNotMatch(
	distributableSource,
	/veltom|linkbuilding\.rs|bvq\.snh\.mybluehost\.me/i,
	'The release package must not expose legacy client branding, ownership, or QA hosts.',
);
assert.doesNotMatch(
	distributableSource,
	/(?:^|[\\/])wp-content[\\/]uploads|(?:^|[\\/])wp-config\.php/i,
	'The release package must not contain site-specific paths or configuration.',
);

const phpFiles = packageFiles.filter((relativePath) => relativePath.endsWith('.php'));
const phpSource = (
	await Promise.all(phpFiles.map(async (relativePath) => `${relativePath}\n${await read(relativePath)}`))
).join('\n');
const javascriptFiles = packageFiles.filter((relativePath) => relativePath.endsWith('.js'));
const javascriptSource = (
	await Promise.all(javascriptFiles.map(async (relativePath) => `${relativePath}\n${await read(relativePath)}`))
).join('\n');
const catalogSource = await read('includes/class-catalog.php');
const catalogSearchClausesSource = catalogSource.match(
	/public static function filter_search_clauses\([\s\S]*?\n\t}\n\n\t\/\*\*\n\t \* Render product result cards\./,
)?.[0];
const catalogSanitizeSettingsSource = catalogSource.match(
	/public static function sanitize_settings\([\s\S]*?\n\t}\n\n\t\/\*\*\n\t \* Resolve an Elementor widget/,
)?.[0];
const catalogTitleFilterSource = catalogSource.match(
	/public static function filter_document_title_parts\([\s\S]*?\n\t}\n\n\t\/\*\*\n\t \* Register the one catalog/,
)?.[0];
const pluginSource = await read('includes/class-plugin.php');
const cartSource = await read('includes/class-cart.php');
const cartWidgetSource = await read('includes/class-elementor-widget-cart-button.php');
const catalogWidgetSource = await read('includes/class-elementor-widget-product-catalog.php');
const purchaseWidgetSource = await read('includes/class-elementor-widget-product-purchase.php');
const catalogJavascriptSource = await read('assets/js/catalog.js');
const purchaseJavascriptSource = await read('assets/js/purchase.js');

for (const widgetId of [
	'aomark_wc_product_catalog',
	'aomark_wc_cart_button',
	'aomark_wc_product_purchase',
]) {
	assert.match(
		phpSource,
		new RegExp(`return\\s+['"]${escapeRegex(widgetId)}['"]\\s*;`),
		`Elementor widget ID ${widgetId} must remain stable.`,
	);
}

for (const ajaxHook of [
	'wp_ajax_aomark_wc_catalog_query',
	'wp_ajax_nopriv_aomark_wc_catalog_query',
]) {
	assert.match(
		phpSource,
		new RegExp(`['"]${escapeRegex(ajaxHook)}['"]`),
		`The catalog must register ${ajaxHook}.`,
	);
}

assert.doesNotMatch(
	phpSource,
	/wp_ajax(?:_nopriv)?_[^'"]*add(?:-|_)?to(?:-|_)?cart/i,
	'Add-to-cart must use WooCommerce native endpoints, not a custom public AJAX action.',
);

for (const shortcode of [
	'aomark_wc_cart_link',
	'aomark_wc_cart_count',
]) {
	assert.match(
		phpSource,
		new RegExp(`add_shortcode\\(\\s*['"]${escapeRegex(shortcode)}['"]`),
		`Shortcode ${shortcode} must remain registered.`,
	);
}
assert.match(
	phpSource,
	/wp_enqueue_scripts['"]\s*,\s*array\(\s*\$this\s*,\s*['"]maybe_enqueue_shortcode_styles['"]\s*\)/,
	'Shortcode CSS must be detected before wp_head prints styles.',
);
assert.match(
	phpSource,
	/['"]woocommerce_get_stock_html['"]/,
	'The product purchase widget must scope WooCommerce stock output to avoid duplicate parent availability.',
);
assert.match(
	phpSource,
	/aomark-wc-purchase--hide-stock/,
	'The product purchase widget must identify instances that suppress native stock output.',
);
assert.match(
	distributableSource,
	/\.aomark-wc-purchase--hide-stock\s+\.woocommerce-variation-availability/,
	'Stock-disabled widgets must hide variation availability loaded after the initial render.',
);

assert.match(phpSource, /['"]AomarkWooConfig['"]/, 'PHP must publish the canonical JavaScript config object.');
assert.match(javascriptSource, /\bAomarkWooConfig\b/, 'Frontend JavaScript must consume the canonical config object.');
assert.match(
	phpSource,
	/wp_register_style\(\s*['"]aomark-for-woocommerce['"]/,
	'The stylesheet handle must match the plugin slug.',
);
assert.match(
	phpSource,
	/wp_register_script\(\s*['"]aomark-for-woocommerce-catalog['"]/,
	'The catalog runtime must have a feature-specific handle.',
);
assert.match(
	phpSource,
	/wp_register_script\(\s*['"]aomark-for-woocommerce-purchase['"]/,
	'The purchase initializer must have a feature-specific handle.',
);
assert.match(
	pluginSource,
	/wp_localize_script\(\s*['"]aomark-for-woocommerce-catalog['"]\s*,\s*['"]AomarkWooConfig['"]/,
	'Only the catalog runtime needs the AJAX configuration object.',
);
assert.match(
	catalogWidgetSource,
	/return\s+array\(\s*['"]aomark-for-woocommerce-catalog['"]\s*\)/,
	'The Product Catalog widget must declare only its catalog runtime.',
);
assert.match(
	purchaseWidgetSource,
	/return\s+array\(\s*['"]aomark-for-woocommerce-purchase['"]\s*\)/,
	'The Product Purchase widget must declare only its small initializer.',
);
assert.match(
	cartWidgetSource,
	/function\s+get_script_depends\(\)\s*\{\s*return\s+array\(\s*\)\s*;/,
	'The Cart Button widget must not declare a custom JavaScript runtime.',
);
assert.match(
	`${cartSource}\n${cartWidgetSource}`,
	/\benqueue_cart_assets\(/,
	'Cart widgets and shortcodes must use the cart-specific enqueue path.',
);
assert.doesNotMatch(
	`${cartSource}\n${cartWidgetSource}`,
	/aomark-for-woocommerce-catalog|enqueue_catalog_assets/,
	'Cart widgets and shortcodes must not load the catalog runtime.',
);
assert.match(
	pluginSource,
	/function\s+enqueue_cart_assets\(\s*\$needs_cart_fragments\s*=\s*false\s*\)[\s\S]*?wp_enqueue_style\(\s*['"]aomark-for-woocommerce['"]\s*\)[\s\S]*?wp_enqueue_script\(\s*['"]wc-cart-fragments['"]\s*\)/,
	'Cart assets must retain scoped CSS and optional WooCommerce cart fragments.',
);
for (const [surfaceSource, surfaceName] of [
	[cartSource, 'Cart Link shortcode'],
	[cartWidgetSource, 'Elementor Cart Button'],
]) {
	assert.match(
		surfaceSource,
		/aria-labelledby/,
		`${surfaceName} must combine its instance label and live count through aria-labelledby.`,
	);
	assert.doesNotMatch(
		surfaceSource,
		/<a[^>]*class=["'][^"']*aomark-wc-cart-link[^"']*["'][^>]*aria-label=/,
		`${surfaceName} must not use a fixed aria-label that suppresses the live count.`,
	);
	assert.match(
		surfaceSource,
		/aomark-wc-cart-link__label["']\s+aria-hidden=["']true["']/,
		`${surfaceName} visible label must not duplicate its explicit accessible label.`,
	);
	assert.match(
		surfaceSource,
		/get_count_shell_html\(/,
		`${surfaceName} must render the count inside the stable status shell.`,
	);
}
assert.match(
	cartSource,
	/function\s+cart_count_shortcode\([\s\S]*?return\s+self::get_count_shell_html\(/,
	'The standalone Cart Count shortcode must use the stable status shell.',
);
assert.match(
	cartSource,
	/function\s+get_count_shell_html\([\s\S]*?role=["']status["'][\s\S]*?aria-live=["']polite["'][\s\S]*?aria-atomic=["']true["']/,
	'Cart counts must retain a stable atomic polite status region.',
);
assert.match(
	cartSource,
	/\$fragments\[['"]span\.aomark-wc-cart-fragment['"]\]\s*=\s*self::get_count_html\(\)/,
	'WooCommerce must replace only the generic inner count fragment.',
);
assert.match(
	cartSource,
	/function\s+get_count_html\([\s\S]*?aomark-wc-cart-count["'][^>]*aria-hidden=["']true["'][\s\S]*?screen-reader-text/,
	'The visual count badge must defer to localized screen-reader text.',
);
assert.match(
	purchaseWidgetSource,
	/\$needs_variations\s*=\s*\$show_purchase_form\s*&&\s*\$product->is_type\(\s*['"]variable['"]\s*\)[\s\S]*?enqueue_purchase_assets\(\s*\$needs_variations\s*\)/,
	'Variation assets must be requested only for a rendered variable purchase form.',
);
assert.match(
	pluginSource,
	/function\s+enqueue_purchase_assets\(\s*\$needs_variations\s*=\s*false\s*\)[\s\S]*?\$needs_variations\s*&&\s*wp_script_is\(\s*['"]wc-add-to-cart-variation['"][\s\S]*?wp_enqueue_script\(\s*['"]wc-add-to-cart-variation['"]\s*\)/,
	'WooCommerce variation handling must remain a render-time conditional dependency.',
);
assert.doesNotMatch(
	catalogJavascriptSource,
	/aomark_wc_product_purchase|aomark-wc-purchase|initializeVariations/,
	'The catalog runtime must not contain Product Purchase initialization.',
);
assert.match(
	purchaseJavascriptSource,
	/frontend\/element_ready\/aomark_wc_product_purchase\.default/,
	'The purchase initializer must support dynamic Elementor renders.',
);
assert.match(
	purchaseJavascriptSource,
	/\.wc_variation_form\(\)/,
	'The purchase initializer must initialize WooCommerce variable forms.',
);

assert.match(
	phpSource,
	/function\s+create_signed_descriptor\(/,
	'The cache-safe public catalog endpoint must use a server-created descriptor.',
);
assert.match(phpSource, /\bhash_hmac\(/, 'The catalog descriptor must be signed server-side.');
assert.match(phpSource, /\bhash_equals\(/, 'Catalog signatures require timing-safe verification.');
assert.match(
	catalogSource,
	/function\s+sign_descriptor\([\s\S]*?signing_context\(\)[\s\S]*?function\s+signing_context\([\s\S]*?get_current_network_id\([\s\S]*?get_current_blog_id\([\s\S]*?get_option\(\s*['"]home['"][\s\S]*?get_option\(\s*['"]siteurl['"]/,
	'Descriptor HMACs must be bound to the current network, blog, and canonical site options.',
);
assert.match(
	catalogSource,
	/hash_equals\(\s*self::sign_descriptor\(\s*\$descriptor\s*\)/,
	'Descriptor verification must use the same site-bound signing context as creation.',
);
assert.match(
	catalogSource,
	/\barray_intersect_key\(\s*\$settings\s*,\s*\$defaults\s*\)/,
	'The signed catalog descriptor must discard unknown settings keys.',
);
assert.ok(catalogSanitizeSettingsSource, 'The catalog settings sanitizer must remain discoverable.');
assert.doesNotMatch(
	catalogSanitizeSettingsSource,
	/\$settings\[['"]base_term_id['"]\]\s*=\s*0/,
	'A stale positive base term must never be sanitized into the all-products scope.',
);
assert.match(
	catalogSource,
	/function\s+has_valid_base_scope\([\s\S]*?0\s*===\s*\$base_term_id[\s\S]*?term_belongs_to_taxonomy/,
	'Only an intentional zero base or an extant taxonomy term may define catalog scope.',
);
assert.match(
	catalogSource,
	/!\s*self::has_valid_base_scope\(\s*\$settings\s*\)[\s\S]*?Catalog scope is no longer available/,
	'The AJAX endpoint must reject a signed base term that no longer exists.',
);
assert.match(
	catalogSource,
	/!\s*\$base_scope_is_valid[\s\S]*?\$args\[['"]post__in['"]\]\s*=\s*array\(\s*0\s*\)/,
	'SSR queries must fail closed when a configured positive base term is stale.',
);
assert.match(
	catalogSource,
	/function\s+create_signed_descriptor\([\s\S]*?descriptor_is_within_limit\([\s\S]*?['"]settings['"]\s*=>\s*\$settings[\s\S]*?['"]valid['"]\s*=>\s*true/,
	'Descriptor creation must enforce MAX_DESCRIPTOR_BYTES and return the exact effective SSR settings.',
);
assert.match(
	catalogWidgetSource,
	/create_signed_descriptor\(\s*\$settings\s*\)[\s\S]*?\$settings\s*=\s*\$signed\[['"]settings['"]\][\s\S]*?get_initial_state\(\s*\$settings\s*\)/,
	'Initial rendering must consume the same effective settings encoded for AJAX.',
);
for (const functionalControl of [
	'pagination_previous_text',
	'pagination_next_text',
	'pagination_mid_size',
	'pagination_end_size',
	'archive_description_position',
	'product_link_target',
]) {
	assert.ok(
		catalogWidgetSource.includes(`'${functionalControl}'`) && catalogSource.includes(`'${functionalControl}'`),
		`${functionalControl} must be registered in Elementor and retained by signed catalog settings.`,
	);
}
assert.match(
	catalogSource,
	/\['pagination_mid_size'\]\s*=\s*max\(\s*0,\s*min\(\s*3,/,
	'The pagination current-page window must stay within its public descriptor bound.',
);
assert.match(
	catalogSource,
	/\['pagination_end_size'\]\s*=\s*max\(\s*1,\s*min\(\s*3,/,
	'The pagination edge window must stay within its public descriptor bound.',
);
assert.match(
	catalogSource,
	/function\s+pagination_window\(\s*\$current,\s*\$max,\s*\$mid_size,\s*\$end_size\s*\)/,
	'Initial and AJAX pagination must share the configurable bounded window builder.',
);
assert.match(
	catalogWidgetSource,
	/['"]before_products['"]\s*===\s*\$settings\[['"]archive_description_position['"]\][\s\S]*?['"]after_products['"]\s*===\s*\$settings\[['"]archive_description_position['"]\]/,
	'Archive descriptions must render in the selected before/after product position.',
);
assert.match(
	catalogSource,
	/\$is_direct_add[\s\S]*?['"]new_window['"][\s\S]*?['"]target['"]\]\s*=\s*['"]_blank['"][\s\S]*?['"]noopener['"]/,
	'New-window product targets must exclude direct add-to-cart and retain noopener.',
);
for (const responsiveControl of [
	'pagination_alignment',
	'pagination_item_gap',
	'pagination_top_spacing',
	'archive_description_width',
	'archive_description_alignment',
	'archive_description_top_spacing',
]) {
	assert.match(
		catalogWidgetSource,
		new RegExp(`add_responsive_control\\(\\s*['"]${responsiveControl}['"]`),
		`${responsiveControl} must use Elementor's responsive control API.`,
	);
}
assert.match(
	catalogSource,
	/MAX_PASSTHROUGH_ARGS/,
	'Unrelated query passthrough must have an explicit count bound.',
);
assert.match(
	catalogSource,
	/function\s+is_reserved_query_key\(/,
	'Catalog, mutation, and sensitive query keys must not be propagated.',
);
assert.match(
	catalogSource,
	/function\s+get_action_query_hidden_inputs\(/,
	'No-JavaScript GET forms must preserve plain-permalink routes and bounded passthrough parameters.',
);
assert.doesNotMatch(
	catalogSource,
	/\$product->is_visible\(\)/,
	'Catalog cards must not reapply WooCommerce visibility using ambient main-query context.',
);
assert.match(
	javascriptSource,
	/function\s+statesEqual\(/,
	'History transitions must deduplicate identical catalog state.',
);
assert.match(
	javascriptSource,
	/getAttribute\(\s*['"]data-state-url['"]\s*\)/,
	'Initial history must use the server-authoritative canonical state URL.',
);
assert.match(
	javascriptSource,
	/getAttribute\(\s*['"]data-history-enabled['"]\s*\)\s*!==\s*['"]false['"]/,
	'Catalog history ownership must honor the server render context.',
);
assert.match(
	javascriptSource,
	/if\s*\(\s*!instance\.historyEnabled\s*\)\s*\{\s*return;/,
	'Catalogs rendered without history permission must never own the browser URL.',
);
assert.match(
	phpSource,
	/data-history-enabled/,
	'Catalog markup must declare whether the current render may own browser history.',
);
assert.match(
	phpSource,
	/function\s+is_history_enabled\(\s*\$settings\s*\)[\s\S]*?\bis_preview\(\)[\s\S]*?is_edit_mode[\s\S]*?is_preview_mode/,
	'Only real WooCommerce archives may own history; embedded, preview, and edit renders must not.',
);
assert.match(
	catalogSource,
	/function\s+represents_current_archive\(\s*\$settings\s*\)[\s\S]*?\bis_shop\(\)[\s\S]*?\bis_product_taxonomy\(\)/,
	'History ownership must match the resolved taxonomy and base-term archive context.',
);
assert.match(
	phpSource,
	/private\s+static\s+\$history_owner_claimed\s*=\s*false/,
	'Only one server-rendered catalog may consume archive URL state in a document.',
);
assert.match(
	phpSource,
	/MAX_REQUEST_BYTES/,
	'The public catalog endpoint must enforce an explicit request-size bound.',
);
assert.match(
	catalogSource,
	/function\s+validate_post_payload\([\s\S]*?MAX_POST_FIELDS[\s\S]*?\$field_limits[\s\S]*?MAX_PARSED_POST_BYTES/,
	'Parsed POST data must have independent field-count, per-field, and aggregate byte bounds.',
);
assert.doesNotMatch(
	catalogSource,
	/(?:file_get_contents|fopen)\(\s*['"]php:\/\/input/i,
	'Catalog request validation must not consume the WordPress raw request stream.',
);
assert.ok(catalogTitleFilterSource, 'The document-title filter must remain discoverable.');
assert.match(
	catalogTitleFilterSource,
	/is_array\(\s*self::\$document_title_owner_settings\s*\)[\s\S]*?represents_current_archive\(\s*self::\$document_title_owner_settings\s*\)/,
	'Document-title changes require a proven render-time owner compatible with the current archive.',
);
assert.match(
	catalogWidgetSource,
	/if\s*\(\s*\$history_enabled\s*\)\s*\{[\s\S]*?register_document_title_owner\(\s*\$settings\s*\)[\s\S]*?get_initial_state\(\s*\$settings\s*\)/,
	'Only a valid catalog that actually claims archive history may register document-title context.',
);
assert.match(
	catalogWidgetSource,
	/if\s*\(\s*!\s*\$signed\[['"]valid['"]\]\s*\)[\s\S]*?return;[\s\S]*?if\s*\(\s*\$history_enabled\s*\)\s*\{[\s\S]*?self::\$history_owner_claimed\s*=\s*true/,
	'An invalid catalog must return before consuming the sole server-side history-owner claim.',
);
assert.match(
	catalogWidgetSource,
	/''\s*!==\s*\$state\[['"]search['"]\][\s\S]*?get_document_title\(\s*\$settings,\s*\$state\s*\)[\s\S]*?data-document-title=/,
	'Initial title synchronization must be limited to Aomark search state so default SEO/theme titles remain authoritative.',
);
assert.match(
	catalogJavascriptSource,
	/function\s+assignHistoryOwner\(\s*instance\s*\)[\s\S]*?historyOwner\s*=\s*instance[\s\S]*?instance\.initialDocumentTitle[\s\S]*?document\.title\s*=\s*instance\.initialDocumentTitle/,
	'Every client-side history-owner assignment, including failover, must synchronize its document title.',
);
assert.match(phpSource, /['"]post_type['"]\s*=>\s*['"]product['"]/, 'Catalog queries must be product-only.');
assert.match(phpSource, /['"]post_status['"]\s*=>\s*['"]publish['"]/, 'Public catalog queries must be publish-only.');
assert.match(phpSource, /\bwc_get_page_permalink\(\s*['"]shop['"]\s*\)/, 'The all-products URL must use WooCommerce.');
assert.match(phpSource, /\bget_term_link\(/, 'Product-category links must use WordPress term URLs.');
assert.match(phpSource, /\bterm_description\(/, 'Archive descriptions must use the canonical taxonomy description API.');
assert.match(phpSource, /function\s+build_state_url\(/, 'Filter and pagination state must have a canonical URL builder.');
assert.match(
	catalogSource,
	/const\s+PAGE_QUERY_KEY\s*=\s*['"]aomark_page['"]/,
	'Independent widget pagination must not reuse the main WordPress archive paged route.',
);
assert.match(
	catalogSource,
	/const\s+SEARCH_QUERY_KEY\s*=\s*['"]aomark_search['"]/,
	'Catalog search deep links must not trigger WordPress exact-search canonical redirects.',
);
assert.match(
	catalogSource,
	/function\s+get_state_query_key\(/,
	'Non-owner catalogs must use stable scoped URL-state keys.',
);
assert.match(
	catalogSource,
	/const\s+TERM_QUERY_KEY\s*=\s*['"]aomark_term['"]/,
	'Non-owner taxonomy selection must have a stable scoped query key.',
);
assert.match(
	catalogSource,
	/function\s+get_initial_state\([\s\S]*?''\s*===\s*\$settings\[['"]url_scope['"]\][\s\S]*?\$queried\s+instanceof\s+WP_Term[\s\S]*?isset\(\s*\$_GET\[\s*\$term_key\s*\]\s*\)/,
	'Only the URL owner may consume the global queried term; scoped catalogs must read their own term key.',
);
assert.match(
	catalogSource,
	/function\s+get_term_or_catalog_url\([\s\S]*?\$is_scoped\s*\?\s*\$settings\[['"]document_url['"]\][\s\S]*?\bget_term_link\(/,
	'Scoped catalogs must stay on the document route while owner term links remain canonical archives.',
);
assert.match(
	catalogSource,
	/function\s+render_product_card\([\s\S]*?foreach\s*\(\s*\$terms\s+as\s+\$candidate_term\s*\)[\s\S]*?is_allowed_term\(\s*\$candidate_term->term_id,\s*\$settings\s*\)/,
	'Product-card taxonomy links must stay within the signed catalog base branch.',
);
assert.match(
	catalogSource,
	/function\s+get_current_document_url\([\s\S]*?\bis_category\(\)[\s\S]*?\bis_author\(\)[\s\S]*?\bis_date\(\)[\s\S]*?\bis_search\(\)[\s\S]*?\bis_home\(\)/,
	'Embedded standard WordPress archives must retain their canonical host route.',
);
assert.match(
	catalogSource,
	/function\s+sanitize_document_state_query\([\s\S]*?aomark_\(term\|page\|search\|orderby\)_/,
	'Cross-widget no-JavaScript links must retain only bounded catalog-state keys.',
);
assert.match(
	javascriptSource,
	/function\s+mergeCatalogStateUrl\([\s\S]*?getAttribute\(\s*['"]data-url-state-enabled['"]\s*\)/,
	'Archive non-owners must be able to commit only their scoped URL state.',
);
assert.match(
	javascriptSource,
	/window\.addEventListener\(\s*['"]popstate['"][\s\S]*?instanceRegistry\.forEach[\s\S]*?restoreHistory/,
	'Back/Forward must restore every URL-enabled catalog instance independently.',
);
assert.match(
	catalogJavascriptSource,
	/Catalog\.prototype\.syncStateLinks\s*=\s*function\s*\(\)[\s\S]*?\.aomark-wc-product-card__taxonomy a\[href\][\s\S]*?mergeCatalogStateUrl\(\s*self,\s*link\.href\s*\)/,
	'State-link synchronization must refresh AJAX-rendered product taxonomy links for normal and modified navigation.',
);
assert.match(
	catalogJavascriptSource,
	/function\s+cleanupDisconnectedInstances\(\)[\s\S]*?!catalog\.root\.isConnected[\s\S]*?catalog\.destroy\(\)[\s\S]*?new\s+window\.MutationObserver\(\s*cleanupDisconnectedInstances\s*\)[\s\S]*?childList:\s*true[\s\S]*?subtree:\s*true/,
	'Disconnected dynamic catalog roots must destroy their instances and restore any inert mobile background.',
);
assert.match(
	catalogJavascriptSource,
	/Catalog\.prototype\.restoreBackground\s*=\s*function[\s\S]*?if\s*\(\s*element\s*\)[\s\S]*?element\.removeAttribute\(\s*['"]inert['"]\s*\)/,
	'Lifecycle cleanup must remove plugin-owned inert attributes even while sibling nodes are detached.',
);
assert.match(
	catalogJavascriptSource,
	/document\.readyState\s*===\s*['"]loading['"][\s\S]*?DOMContentLoaded[\s\S]*?else\s*\{[\s\S]*?initializeDocument\(\)/,
	'Lifecycle observation must also start when the catalog asset is loaded after DOMContentLoaded.',
);
assert.match(
	catalogJavascriptSource,
	/instanceRegistry\.get\(\s*this\.id\s*\)\s*===\s*this[\s\S]*?instanceRegistry\.delete\(\s*this\.id\s*\)/,
	'Destroying a stale duplicate instance must not unregister its live replacement.',
);
assert.match(
	catalogJavascriptSource,
	/function\s+debounce\(\s*callback,\s*delay,\s*signal\s*\)[\s\S]*?signal\.addEventListener\(\s*['"]abort['"][\s\S]*?clearTimeout\(\s*timeout\s*\)[\s\S]*?signal\.aborted/,
	'Destroying a catalog must cancel and suppress delayed search callbacks.',
);
assert.match(
	catalogJavascriptSource,
	/Catalog\.prototype\.query\s*=\s*function[\s\S]*?this\.lifecycleController\.signal\.aborted\s*\|\|\s*!this\.root\.isConnected[\s\S]*?return/,
	'Disconnected or destroyed instances must not start new AJAX/history work.',
);
assert.match(
	catalogJavascriptSource,
	/Catalog\.prototype\.destroy\s*=\s*function[\s\S]*?this\.requestSequence\+\+[\s\S]*?this\.requestController\.abort\(\)/,
	'Destroying a catalog must invalidate any response that races request abortion.',
);
assert.match(
	catalogJavascriptSource,
	/var\s+registerElementorCatalogHook\s*=\s*function[\s\S]*?elementorHookRegistered[\s\S]*?frontend\/element_ready\/aomark_wc_product_catalog\.default[\s\S]*?window\.jQuery\(window\)\.on\(\s*['"]elementor\/frontend\/init['"],\s*registerElementorCatalogHook\s*\)[\s\S]*?registerElementorCatalogHook\(\)/,
	'Dynamic Elementor initialization must register both before and after the global frontend init event.',
);
assert.match(
	catalogSource,
	/['"]woocommerce_product_query_tax_query['"]/,
	'Catalog queries must preserve WooCommerce visibility-extension filters.',
);
assert.ok(catalogSearchClausesSource, 'The catalog search SQL callback must remain discoverable.');
assert.match(
	catalogSearchClausesSource,
	/EXISTS\s*\(\s*SELECT\s+1\s+FROM\s+\{\$wpdb->postmeta\}[\s\S]*?meta_key\s*=\s*['"]_sku['"]/,
	'SKU search must use a correlated EXISTS predicate.',
);
assert.match(
	catalogSearchClausesSource,
	/EXISTS\s*\(\s*SELECT\s+1\s+FROM\s+\{\$wpdb->term_relationships\}[\s\S]*?taxonomy\s*=\s*%s[\s\S]*?name\s+LIKE\s+%s/,
	'Term-name search must use a prepared correlated EXISTS predicate scoped to the active product taxonomy.',
);
assert.doesNotMatch(
	catalogSearchClausesSource,
	/\bLEFT\s+JOIN\b|\$clauses\[['"]groupby['"]\]/,
	'Catalog search must not multiply product rows or repair duplicates with GROUP BY.',
);
assert.match(
	catalogSource,
	/\bupdate_post_thumbnail_cache\(/,
	'Image grids must prime WordPress thumbnail caches before card rendering.',
);
assert.match(
	catalogJavascriptSource,
	/should_send_ajax_request\.adding_to_cart\.aomarkWoo[\s\S]*?pendingCartButtons\.has\(\s*button\s*\)[\s\S]*?event\.stopImmediatePropagation\(\)[\s\S]*?return false/,
	'Catalog cart buttons must make an in-flight duplicate rejection final even when later Woo validators return true.',
);
assert.match(
	catalogJavascriptSource,
	/ajax_request_not_sent\.adding_to_cart\.aomarkWoo[\s\S]*?rejectedDuplicateButtons\.has\(\s*button\s*\)[\s\S]*?rejectedDuplicateButtons\.delete\(\s*button\s*\)[\s\S]*?clearPendingCartButton\(\s*\$button\s*\)/,
	'Woo validation failures must clear pending state without clearing the original request for a rejected duplicate.',
);
assert.match(
	phpSource,
	/esc_url\(\s*self::build_state_url\(/,
	'Pagination controls must retain crawlable normal links when JavaScript is unavailable.',
);
assert.match(phpSource, /\badd_responsive_control\(/, 'Elementor layout must expose responsive controls.');

for (const productType of ['simple', 'variable']) {
	assert.match(
		phpSource,
		new RegExp(`['"]${productType}['"]`),
		`The runtime must account for ${productType} products.`,
	);
}
assert.doesNotMatch(
	purchaseWidgetSource,
	/function\s+get_script_depends\(\)[\s\S]*?return\s+array\([^)]*wc-add-to-cart-variation/,
	'Simple Product Purchase widgets must not load WooCommerce variation handling through static dependencies.',
);

for (const accessibilityPrimitive of ['aria-live', 'aria-busy', 'aria-current']) {
	assert.ok(
		distributableSource.includes(accessibilityPrimitive),
		`The release markup must retain ${accessibilityPrimitive}.`,
	);
}

process.stdout.write(`Static release contracts passed for ${packageFiles.length} package files.\n`);
