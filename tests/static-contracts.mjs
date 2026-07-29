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

assert.match(plugin, /^ \* Plugin Name:\s*Aomark for WooCommerce\s*$/m, 'The canonical plugin name must be present.');
assert.match(plugin, /^ \* Text Domain:\s*aomark-for-woocommerce\s*$/m, 'The text domain must match the slug.');
assert.match(plugin, /^ \* Requires at least:\s*\d+\.\d+\s*$/m, 'The WordPress minimum version must be explicit.');
assert.match(plugin, /^ \* Requires PHP:\s*\d+\.\d+\s*$/m, 'The PHP minimum version must be explicit.');
assert.ok(headerVersion, 'The plugin header must declare a version.');
assert.equal(headerVersion, runtimeVersion, 'Header and runtime versions must match.');
assert.equal(headerVersion, stableVersion, 'Plugin and WordPress readme versions must match.');
assert.match(readme, /^Tested up to:\s*\d+\.\d+\s*$/m, 'readme.txt must declare Tested up to.');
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
	/wp_register_script\(\s*['"]aomark-for-woocommerce['"]/,
	'The script handle must match the plugin slug.',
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
	/\barray_intersect_key\(\s*\$settings\s*,\s*\$defaults\s*\)/,
	'The signed catalog descriptor must discard unknown settings keys.',
);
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
	/function\s+get_passthrough_hidden_inputs\(/,
	'No-JavaScript GET forms must preserve bounded unrelated query parameters.',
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
	/function\s+is_history_enabled\(\)[\s\S]*?\bis_preview\(\)[\s\S]*?is_edit_mode[\s\S]*?is_preview_mode/,
	'WordPress and Elementor preview or edit renders must disable catalog history ownership.',
);
assert.match(
	phpSource,
	/MAX_REQUEST_BYTES/,
	'The public catalog endpoint must enforce an explicit request-size bound.',
);
assert.match(phpSource, /['"]post_type['"]\s*=>\s*['"]product['"]/, 'Catalog queries must be product-only.');
assert.match(phpSource, /['"]post_status['"]\s*=>\s*['"]publish['"]/, 'Public catalog queries must be publish-only.');
assert.match(phpSource, /\bwc_get_page_permalink\(\s*['"]shop['"]\s*\)/, 'The all-products URL must use WooCommerce.');
assert.match(phpSource, /\bget_term_link\(/, 'Product-category links must use WordPress term URLs.');
assert.match(phpSource, /\bterm_description\(/, 'Archive descriptions must use the canonical taxonomy description API.');
assert.match(phpSource, /function\s+build_state_url\(/, 'Filter and pagination state must have a canonical URL builder.');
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
assert.match(
	phpSource,
	/return\s+array\(\s*['"]wc-add-to-cart-variation['"]\s*,\s*['"]aomark-for-woocommerce['"]\s*\)/,
	'The Product Purchase widget must load WooCommerce variation handling in dynamic Elementor renders.',
);

for (const accessibilityPrimitive of ['aria-live', 'aria-busy', 'aria-current']) {
	assert.ok(
		distributableSource.includes(accessibilityPrimitive),
		`The release markup must retain ${accessibilityPrimitive}.`,
	);
}

process.stdout.write(`Static release contracts passed for ${packageFiles.length} package files.\n`);
