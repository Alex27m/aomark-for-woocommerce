# Aomark for WooCommerce QA evidence

Kopirati ovaj fajl po run-u. Ne upisivati lozinke, cookies, nonce vrednosti,
session podatke, licence ili druge tajne.

## Run identitet

- Datum/vreme:
- Operator:
- Stage: `Veltom QA` / `Neutral QA`
- Scope:
- Git commit:
- Git branch/tag:
- Candidate ZIP:
- Candidate ZIP SHA-256:
- Baseline tag:
- Baseline ZIP SHA-256:
- Recovery bundle SHA-256:

## Environment

- Site URL:
- Production: `ne`
- WordPress:
- PHP:
- WooCommerce:
- Elementor:
- Elementor Pro:
- Theme:
- Browser/engine:
- Viewport:
- Permalink structure:
- Shop base:
- Product category base:
- Object/page cache:
- `WP_DEBUG`:
- `SCRIPT_DEBUG`:

## Recovery precheck

- Git tag peeled commit:
- Baseline ZIP hash PASS:
- Bundle verify PASS:
- Site snapshot/restore point:
- Elementor template export:
- Rollback operator:
- Recovery smoke spreman:

## Fixture

- Fixture verzija/hash:
- Broj proizvoda:
- Broj kategorija:
- Simple:
- Variable:
- Grouped:
- External:
- Draft/private/protected/hidden:
- Performance dataset:

## Test rezultati

| Test ID | Rezultat | Evidence | Issue |
|---|---|---|---|
| | PASS/FAIL/BLOCKED | screenshot/HAR/log | |

## Elementor i responsive

- Content/Layout/Style panel:
- Conditional controls:
- Responsive save/reload:
- Editor/frontend parity:
- 1440:
- 1024:
- 768:
- 390:
- 320:
- Mobile landscape:
- Theme bleed:
- Multi-widget isolation:

## AJAX, URL i history

- Initial server render:
- Search:
- Categories:
- Sorting:
- Pagination:
- Rapid/out-of-order requests:
- Timeout/error:
- Shop URL:
- Parent/child archive:
- Deep link/reload:
- Back/Forward:
- Modified click:
- Custom bases/subdirectory:
- Unrelated query retention:
- Descriptions:

## Product i cart

- Simple:
- Sale/free/no-price:
- Stock/backorder/sold-individually:
- Variable archive:
- Variable single:
- Grouped:
- External:
- Visibility:
- Cart URL:
- Fragments/count:
- Double click/retry:

## Accessibility

- Keyboard-only:
- Drawer focus trap/return:
- Live regions:
- Focus-visible:
- 200%/400% zoom:
- 320px reflow:
- High contrast:
- Reduced motion:
- JavaScript OFF:
- Axe critical:
- Axe serious:
- Screen reader:

## Security

- Missing/malformed descriptor/signature:
- Descriptor tamper/purpose/schema:
- Descriptor exact shape/settings array:
- Scalar-vs-array input shape:
- Request/descriptor size bounds:
- Page/search bounds:
- Orderby allowlist:
- Term taxonomy/base-branch scope:
- Settings/base-category tamper:
- XSS/escaping:
- Private/draft/protected visibility:
- Product type/quantity tamper:
- Direct PHP access:
- Debug/error disclosure:

## Performance

| Scenario | Samples | Median | P95 | Max | Bytes | Query count | Peak memory |
|---|---:|---:|---:|---:|---:|---:|---:|
| Initial | | | | | | | |
| Category | | | | | | | |
| Search | | | | | | | |
| Price sort | | | | | | | |
| Pagination | | | | | | | |

- Baseline comparison:
- Duplicate requests:
- Stale response:
- Asset transfer:
- Asset loaded without widget:
- Lighthouse performance:
- Lighthouse accessibility:
- CLS:
- 20-concurrent result:

## Nalazi

| ID | Severity | Opis | Reprodukcija | Owner | Status |
|---|---|---|---|---|---|
| | P0/P1/P2/P3 | | | | |

## Završetak

- P0 otvoren:
- P1 otvoren:
- Prihvaćeni P2/P3:
- Rollback izvršen:
- Candidate zadržan:
- Stage rezultat: `PASS` / `FAIL` / `BLOCKED`
- Sledeći korak:
- Owner sign-off:
- Vreme završetka:
