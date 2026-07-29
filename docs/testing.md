# Aomark for WooCommerce — dvostepeni QA plan

Datum: 2026-07-29  
Scope: M7-02/M7-03  
Redosled: Veltom QA prvo, neutralni WooCommerce setup zatim

## 1. Release pravilo

Testiranje ne daje dozvolu za production deploy ili javnu objavu. Kandidat
može napredovati samo ovim redom:

1. recovery precheck;
2. lokalni static/behavior checks;
3. postojeći Veltom QA;
4. potpuno neutralni WooCommerce QA;
5. ponovljeni lokalni/package gate;
6. dokumentovan sign-off;
7. zasebno owner odobrenje za bilo koji release/publication korak.

Baseline ownership/relicensing gate je zatvoren owner assertion zapisom iz
[`OWNERSHIP.md`](OWNERSHIP.md). Veltom baseline ostaje recovery/provenance
istorija, ne legalni blocker. Zeleni QA i dalje nije dozvola za objavu:
tehnički gateovi, third-party/assets i channel provere i zasebno owner
odobrenje tačnog release kandidata ostaju obavezni.

## 2. Poznati environment inventar

### 2.1 Veltom QA

Lokalni projektni QA zapis potvrđuje:

| Stavka | Poznata vrednost |
|---|---|
| URL | `https://bvq.snh.mybluehost.me/website_6b0907b1` |
| WordPress | 7.0.2 |
| WooCommerce | 10.9.4 |
| PHP | 8.5.8 |
| Namena | postojeći Veltom/Aomark QA, nije production |

Pre candidate instalacije još se moraju popisati:

- aktivna tema i verzija;
- Elementor i Elementor Pro verzija;
- aktivni archive template i display conditions;
- aktivne relevantne WooCommerce postavke;
- shop/product-category permalink baze;
- page/object cache;
- broj proizvoda, kategorija i tipova;
- `WP_DEBUG`, `SCRIPT_DEBUG` i log lokacija;
- restore point i rollback operator.

### 2.2 Lokalni inventar na 2026-07-29

- Node.js 26.4.0 i npm 11.17.0 postoje.
- Bundled PHP 8.3.32 i 8.5.8 postoje i pogodni su za lint/standalone testove.
- Svih 11 PHP source i QA fajlova prolazi native PHP 8.3.32 i 8.5.8 lint.
- Svih sedam PHP fajlova iz izgrađenog RC8 ZIP-a prolazi parser stvarnog
  PHP 7.4.33 WebAssembly runtime-a.
- Nema lokalnog WordPressa, Docker/wp-env, LocalWP, WP-CLI, Composer, MySQL,
  Playwright projekta ili PHPUnit konfiguracije.
- PHP buildovi nemaju sve ekstenzije potrebne za autoritativan native
  WordPress runtime.
- PHP 7.4 exact-ZIP Storefront Blueprint proces završen je bez fatal error-a,
  ali taj process-level dokaz nije pun browser acceptance ili autoritativni
  integration sign-off.

### 2.3 Neutralni setup

Neutralni QA ne sme biti samo druga stranica istog Veltom sajta. Potreban je
clean install sa:

- svežim WordPressom;
- samo WooCommerce-om, Elementorom, neophodnim Elementor Pro-om ako support
  ugovor ostane Pro-dependent, target pluginom i test alatom;
- neutralnom temom;
- determinističkim product fixture-om;
- odvojenim adminom i anonimnim browser contextom;
- bez Veltom CSS-a, template-a, opcija i sadržaja.

Obavezne teme:

1. Hello Elementor;
2. Storefront;
3. aktuelna WordPress block tema kao dodatni smoke.

WordPress Playground CLI je dozvoljen za brzi functional clean-install loop.
MySQL-backed disposable WordPress/wp-env/hosted setup ostaje autoritativan za
performance i finalni integration sign-off.

## 3. Recovery precheck

Pre svakog Veltom QA candidate install-a:

```powershell
git rev-parse "veltom-baseline-1.0.17^{}"

$backup = "D:\Aomark Development\Aomark Software\Backups\M7-Aomark-for-WooCommerce"
Get-FileHash -Algorithm SHA256 -LiteralPath `
  "$backup\veltom-catalog-widgets-1.0.17-baseline-20260729.zip"
Get-FileHash -Algorithm SHA256 -LiteralPath `
  "$backup\aomark-for-woocommerce-git-baseline-20260729.bundle"
git bundle verify "$backup\aomark-for-woocommerce-git-baseline-20260729.bundle"
```

Očekivane vrednosti su u [`recovery.md`](recovery.md). Pored source oslonca
moraju postojati site snapshot i Elementor template export. Bez oba restore
puta Veltom candidate install je STOP.

## 4. Deterministički product fixture

Minimalni functional fixture ima najmanje 36 proizvoda da bi pagination bila
realna.

### 4.1 Kategorije

- parent kategorija sa dozvoljenim formatiranim opisom;
- child kategorija sa sopstvenim opisom;
- druga nezavisna kategorija;
- kategorija bez opisa;
- prazna kategorija;
- naziv sa `&`, navodnicima, Unicode karakterima i dugim tekstom.

### 4.2 Proizvodi

- najmanje 12 običnih simple proizvoda;
- simple regular + sale price;
- simple bez slike;
- simple sa dugim title/excerpt sadržajem;
- simple out-of-stock;
- simple backorder;
- simple sold-individually;
- variable sa najmanje dva atributa i više varijacija;
- variable sa kombinacijom in-stock/out-of-stock varijacija;
- grouped proizvod;
- external/affiliate proizvod;
- draft proizvod;
- private proizvod;
- password-protected proizvod;
- published `exclude-from-catalog` proizvod;
- proizvod bez javne cene ili bez kupovne dostupnosti;
- controlled escaping fixture sa navodnicima, HTML-om i URL specijalnim
  karakterima.

### 4.3 Performance fixture

Odvojeni neutralni dataset:

- 300 proizvoda za srednji smoke;
- približno 5.000 proizvoda za category/search/sort/page abuse i profil;
- raspoređene cene, datumi, kategorije, stock i visibility vrednosti;
- bez realnih klijentskih ili production podataka.

## 5. Stage A — postojeći Veltom QA

### A0. Baseline capture

Pre kandidata, na nepromenjenom Veltom 1.0.17:

- desktop/tablet/mobile screenshot archive-a;
- Elementor panel screenshot i export;
- Network/HAR za initial, search, category, sort, page i cart;
- DOM/URL rezultat posle svake akcije;
- term/shop description;
- simple add, variable link i cart count;
- browser Back/Forward;
- PHP/console error baseline;
- najmanje 20 ponovljenih AJAX timing uzoraka na istom datasetu.

### A1. Candidate install

- koristiti QA site snapshot;
- čuvati baseline i candidate ZIP hash;
- ne menjati production;
- ne prepisivati aktivni archive template bez exporta;
- poželjno je koristiti duplikat template-a sa uskom QA display condition;
- posle instalacije potvrditi tačnu plugin verziju i izvor.

### A2. Ponašajna regresija

Candidate mora sačuvati korisnu Veltom funkcionalnost:

- product grid;
- search;
- category filtering;
- sorting;
- numbered pagination;
- optional price/details/cart delove;
- simple direct add;
- option-product routing;
- cart button/count;
- archive/shop description;
- URL reload i Back/Forward.

Client-specific identifikatori, `/korpa/`, srpski hardkodovani defaults i
globalno skrivanje Woo notice-a nisu ponašajna compatibility obaveza.

### A3. Exit gate

Stage A je PASS kada:

- nema nove PHP fatal/warning, console error ili aktivnog template break-a;
- recovery smoke je spreman;
- sve funkcionalne matrice ispod su zelene;
- performance nije izvan definisanog relative budžeta;
- svi poznati nalazi imaju severity, dokaz i owner odluku;
- nema otvorenog P0/P1.

## 6. Stage B — neutralni WooCommerce QA

### B0. Brzi lokalni Playground loop

Source-mount Hello Elementor komanda je:

```powershell
& "C:\Program Files\nodejs\npx.cmd" @wp-playground/cli@latest server `
  --wp=latest `
  --php=8.3 `
  --blueprint=tests/qa/neutral-blueprint.json `
  --blueprint-may-read-adjacent-files `
  --mount=".:/wordpress/wp-content/plugins/aomark-for-woocommerce" `
  --login `
  --skip-browser `
  --port=9400
```

Za clean install iz izgrađenog ZIP-a na Storefront temi koristi se zaseban
Blueprint i dva VFS mount-a:

```powershell
& "C:\Program Files\nodejs\npx.cmd" @wp-playground/cli@latest server `
  --wp=latest `
  --php=8.3 `
  --blueprint=tests/qa/neutral-zip-storefront-blueprint.json `
  --blueprint-may-read-adjacent-files `
  --mount="dist:/tmp/aomark-dist" `
  --mount="tests/qa:/tmp/aomark-qa" `
  --login `
  --skip-browser `
  --port=9400
```

Prvi mount izlaže tačan `dist/aomark-for-woocommerce.zip` Blueprint VFS putanji
`/tmp/aomark-dist/aomark-for-woocommerce.zip`; drugi izlaže fixture
`/tmp/aomark-qa/neutral-fixture.php`. Source-mount Hello functional slice je
izvršen. Tačan `1.0.0` ZIP prošao je i current i declared-minimum Storefront
browser acceptance:

- current: WordPress 7.0.2, PHP 8.3.32, WooCommerce 10.9.4, Elementor 4.2.1,
  Storefront 4.6.2;
- minimum: WordPress 6.2, PHP 7.4.33, WooCommerce 8.0.0, Elementor 3.15.0,
  Storefront 4.4.1.

Minimum Blueprint eksplicitno aktivira Elementor Flexbox Container samo zato
što deterministic fixture koristi container dokument strukturu. To nije
dodatni dependency ili Aomark runtime uslov.

Fresh-server anonymous AJAX i functional concurrency smoke pokreće se tek kada
CLI ispiše `Ready!`, pre Plugin Check-a:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass `
  -File ".\tests\qa\security-concurrency.ps1" `
  -BaseUrl "http://127.0.0.1:9401" `
  -Concurrency 20
```

Tačan `1.0.0` ZIP je PASS na oba para: method guard `405`, validni signed
request `200`, tampered/unknown input `400`, oversized input `413`, bez AJAX
auth cookies i bez response `Set-Cookie`. Current par je prošao 20/20, a
minimum par 10/10 paralelnih read-only payload-a. Ovo je lokalni WASM/SQLite
functional smoke, ne Lighthouse/performance ili MySQL kvalifikacija.

Playground komande mogu preuzeti runtime/dependencies. Blueprint mora
pinovati/provizionisati:

- WooCommerce;
- Elementor;
- neutralnu temu;
- permalinks i Woo pages;
- WP-CLI extra library ili ekvivalentan fixture loader;
- deterministic product/category fixture;
- `WP_DEBUG`/`SCRIPT_DEBUG`;
- login i landing page.

Komercijalni Elementor Pro ne sme se preuzimati ili commitovati. Ako je
neophodan za archive Theme Builder acceptance, koristi se vlasnikov legalan,
lokalni QA artefakt van repoa.

### B1. Autoritativni neutralni runtime

Za finalni integration/performance sign-off koristiti jedno:

- `wp-env` sa Docker/MySQL kada Docker bude dostupan; ili
- disposable, potpuno novi hosted WordPress/MySQL setup.

Environment mora biti moguće resetovati. Nema reuse-a production podataka.

### B2. Compatibility parovi

| Par | Obavezno |
|---|---|
| Veltom actual | poznate WP/Woo/PHP + popisani Elementor/theme |
| Current neutral | latest stable međusobno kompatibilni WP/Woo/Elementor + PHP 8.3 |
| PHP edge | isti current stack na PHP 8.5 ako ga host/runtime podržava |
| Declared minimum | najstariji zaista podržani WP/Woo/Elementor/PHP par |

Ako declared minimum nije integraciono testiran, release header se podiže.

### B3. Clean-install i lifecycle

- clean install/activation;
- aktivacija bez WooCommerce-a;
- aktivacija bez Elementora;
- dependency aktivacija posle target plugina;
- deactivate/reactivate;
- upgrade sa ranog Aomark kandidata;
- no-data-loss provera;
- dva widgeta na istoj stranici;
- različite Elementor style vrednosti;
- standard i custom permalink/product-category base.

## 7. Funkcionalna matrica

| ID | Test | Očekivani rezultat |
|---|---|---|
| ELM-01 | Product Catalog panel | Jasne Content/Layout/Style sekcije; bez client termina |
| ELM-02 | Product Add to Cart panel | Kontrole prate product type/context; editor ne fataluje |
| ELM-03 | Cart Button panel | Text/icon/badge/aria i responsive kontrole opstaju |
| ELM-04 | Conditional controls | Isključeni modul skriva samo svoje zavisne kontrole |
| ELM-05 | Responsive save/reload | Desktop/tablet/mobile vrednosti ostaju nezavisne |
| ELM-06 | Editor/frontend parity | Saved editor vrednosti daju isti frontend state |
| AJAX-01 | Initial render | Proizvodi postoje bez AJAX-a i bez JS-a |
| AJAX-02 | Search submit/live | Tačan rezultat; bounded/debounced request |
| AJAX-03 | Category | Tačan term, descendants i visibility |
| AJAX-04 | Svaki sort | Stabilan i allowlistovan rezultat |
| AJAX-05 | Pagination | Page 1, sredina, max i out-of-range rade |
| AJAX-06 | Empty/error | Semantički status; prethodni validni DOM nije korumpiran |
| AJAX-07 | Rapid search | Poslednji unos pobeđuje bez stale response-a |
| AJAX-08 | Sort tokom searcha | Poslednja kombinacija state-a pobeđuje |
| AJAX-09 | Category/page tokom requesta | Stari request je abortovan ili ignorisan |
| AJAX-10 | Timeout/500/invalid JSON | Jasan retry state; nema stack/raw response-a |
| URL-01 | Shop default | Pravi shop URL bez nepotrebnih parametara |
| URL-02 | Parent/child category | Pravi `get_term_link()` archive path |
| URL-03 | Deep link/reload | State i UI se identično rekonstruišu |
| URL-04 | Back/Forward | State, URL, opis i rezultati ostaju sinhroni |
| URL-05 | Modified/middle click | Browser-native ponašanje ostaje |
| URL-06 | Custom bases/subdirectory | Nema root-path ili slug pretpostavke |
| URL-07 | Unrelated query | Benign scalar parametri opstaju; state/token/mutation ključevi se ne prenose |
| URL-08 | Dva widgeta | Nema cross-request/DOM/history curenja |
| DESC-01 | Shop description | Početni i AJAX markup su isti |
| DESC-02 | Term descriptions | Svaka kategorija prikazuje svoj sanitizovani opis |
| DESC-03 | Empty description | Nema prazne wrapper kutije |
| DESC-04 | Hostile HTML | Script/event atributi ne ulaze u DOM |
| PRD-01 | Simple in-stock | Jedan click daje jedan validan cart insert |
| PRD-02 | Sale/free/no-price | Prikaz i availability su WooCommerce-tačni |
| PRD-03 | Out-of-stock/backorder | Tačno WooCommerce ponašanje i labela |
| PRD-04 | Sold individually | Dvostruki pokušaj poštuje core validaciju |
| PRD-05 | Variable archive | Nema nepotpunog direct-add-a; product URL je validan |
| PRD-06 | Variable single widget | Add je moguć tek posle validne varijacije |
| PRD-07 | Grouped/external | Koristi odgovarajući native tok |
| PRD-08 | Draft/private/protected | Ne pojavljuju se anonimno |
| PRD-09 | Exclude-from-catalog | Ne pojavljuje se u public katalogu |
| CART-01 | Cart URL | Koristi `wc_get_cart_url()`, uključujući custom endpoint |
| CART-02 | Fragments/count | Mini-cart i svi Aomark count primerci se osvežavaju |
| CART-03 | Text/icon/badge | Svaka varijanta ima programatsko ime |
| CART-04 | Double click/retry | Nema nenamernog duplog insert-a |

## 8. Responsive i theme-neutral matrica

Svaku obaveznu temu testirati na:

| Viewport | Obavezna provera |
|---:|---|
| 1440×900 | desktop sidebar/grid/toolbar |
| 1024×768 | tablet landscape i Elementor breakpoint |
| 768×1024 | tablet portrait/drawer prelaz |
| 390×844 | standard mobile |
| 320×568 | minimal reflow |
| mobile landscape | drawer, sticky/overlay i keyboard |

Za svaki viewport:

- nema horizontalnog page overflow-a;
- grid columns/gaps odgovaraju saved responsive vrednosti;
- text i price ne preklapaju actions;
- long title, sale price i missing image ne lome card;
- drawer ostaje unutar viewporta;
- tooltip/status nije odsečen;
- dva widgeta ne dele CSS/state;
- tema ne menja sve category/action elemente globalnim button pravilom;
- plugin ne menja theme/WooCommerce elemente van svog wrappera.

## 9. Accessibility matrica

| ID | Test | PASS |
|---|---|---|
| A11Y-01 | Keyboard-only kompletan katalog | Sve akcije dostupne logičnim redom |
| A11Y-02 | Mobile drawer | Focus trap, Escape, close, return-focus |
| A11Y-03 | AJAX status | Jedna razumljiva loading/result/error objava |
| A11Y-04 | Active category/page | Ispravna current-state semantika |
| A11Y-05 | Icon actions | Contextual label sadrži ime proizvoda |
| A11Y-06 | Focus-visible | Jasno vidljiv na svim interaktivnim elementima |
| A11Y-07 | 200%/400% zoom | Nema gubitka sadržaja/funkcije |
| A11Y-08 | 320 CSS px | Reflow bez horizontalnog page scrolla |
| A11Y-09 | High contrast/reduced motion | State nije samo boja; motion je smanjen |
| A11Y-10 | Axe | Nula critical/serious plugin-owned nalaza |
| A11Y-11 | JavaScript OFF | Search/category/sort/pagination i dalje rade |

Ručno testiranje screen readerom obuhvata najmanje Windows Narrator ili NVDA
za search, category, result update, drawer i cart feedback.

## 10. Security/abuse matrica

| ID | Ulaz/napad | Očekivanje |
|---|---|---|
| SEC-01 | descriptor nedostaje ili je prazan | kontrolisan 400 pre `WP_Query` |
| SEC-02 | signature nedostaje, ima pogrešnu dužinu ili non-hex znak | kontrolisan 400 |
| SEC-03 | descriptor izmenjen za jedan bajt uz originalni signature | timing-safe HMAC reject |
| SEC-04 | validan descriptor sa signature-om iz drugog purpose/schema contexta | reject |
| SEC-05 | malformed descriptor JSON | kontrolisan 400 pre settings/query obrade |
| SEC-06 | pogrešna top-level shape, dodat/missing key ili schema verzija | exact-schema reject |
| SEC-07 | `settings` nije array | exact-schema reject |
| SEC-08 | descriptor preko 16,384 bajta | kontrolisan 400 pre JSON/query obrade |
| SEC-09 | ceo request preko 65,536 bajta | 413 pre descriptor/query obrade |
| SEC-10 | descriptor/signature/state poslati kao array umesto scalar | fail-closed ili dokumentovan bezbedan default |
| SEC-11 | page 0, negativan, preko 1,000 ili van max pages | bounded na dozvoljen/current max |
| SEC-12 | search duži od 100 karaktera | deterministički skraćen na 100, bez memory spike-a |
| SEC-13 | nepoznat `orderby` ili array shape | allowlisted bezbedan default |
| SEC-14 | term iz druge taxonomy ili van signed base-term grane | vraćen na signed base term |
| SEC-15 | base term/taxonomy/catalog URL/settings tamper | HMAC reject; scope se ne proširuje |
| SEC-16 | title/excerpt/term XSS payload | bez executable DOM-a |
| SEC-17 | private/draft/protected/catalog-hidden ID | nema public output-a |
| SEC-18 | hidden/non-purchasable product add | native WooCommerce validacija odbija |
| SEC-19 | variable ID poslat kao simple | nema custom direct-add endpointa; native tok odbija |
| SEC-20 | quantity negativna/ogromna/decimalna | WooCommerce bounds/validation |
| SEC-21 | direktno učitan PHP fajl | bez output-a/fatal-a van WordPressa |
| SEC-22 | timeout/debug mode | nema tajni, stacka ili filesystem putanje u response-u |
| SEC-23 | dva widgeta/concurrent calls | nema cross-instance state-a |

Read-only public catalog endpoint namerno nema expiring nonce da full-page cache
ne bi servirao istekle request podatke. HMAC signed schema descriptor je
integritet server-owned query politike, ne visitor autentifikacija, tajnost ili
rate limit. Svaki visitor-controlled state element zato se zasebno validira i
ograničava, a rezultat uvek ostaje samo javni catalog output.

Za aktuelni exact RC8 ZIP fresh-server prolaz iz
`tests/qa/security-concurrency.ps1` je potvrdio SEC-02/03/08/11/13/23 runtime
slice i request-shape/byte granice: svih 20/20 paralelnih read-only zahteva
vratilo je HTTP 200 i validan page-2 payload. Detaljni statusi, hash kandidata i
debug post-check zapisani su u `docs/qa/2026-07-29-neutral-stage-b.md`.

## 11. Performance metod

### 11.1 Merenje

- isti host, theme, dataset, cache state i account context;
- najmanje 5 warm-up i 20 merena requesta po ključnoj akciji;
- odvojeno initial HTML, category, search, price sort i pagination;
- zapisati median, p95, max, response bytes, status i broj requestova;
- Query Monitor ili ekvivalent za query count, duplicate queries, peak memory i
  slow query;
- browser Performance/Lighthouse za main-thread, layout shift i asset transfer;
- testirati 30, 300 i približno 5.000 proizvoda;
- testirati 20 concurrent public filter requestova bez 5xx/memory spike-a.

### 11.2 Release budžet

- candidate Veltom p95 nije više od 20% sporiji od istog baseline slučaja bez
  dokumentovanog razloga;
- jedna settled UI akcija ne proizvodi više od jednog filter requesta;
- stale request nikad ne menja DOM;
- plugin asset se ne učitava na stranici bez target widgeta/shortcode-a;
- CSS/JS se ne registruju ili izvršavaju više puta;
- nema novog N+1 ili nekontrolisanog full-catalog query-a;
- Lighthouse performance na istoj stranici ne pada više od 5 poena zbog
  plugin-owned regresije;
- plugin-attributable CLS cilj je najviše 0.05;
- nijedan apsolutni hosted timing se ne proglašava univerzalnim bez istog-host
  baseline-a.

Ako 5.000-product price/search sort pokaže spor query, release je STOP dok
query put ili support granica nisu dokumentovani.

## 12. Lokalni checks

PHP lint na dostupnim runtime-ima:

```powershell
$repo = "D:\Aomark Development\Aomark Software\Aomark Plugins\Aomark for Woocommerce"
$phpFiles = Get-ChildItem -File -Recurse -Path $repo -Filter "*.php"
$runtimes = @(
  "D:\Aomark Development\Aomark Software\.tmp-tools\php-8.3\php.exe",
  "D:\Aomark Development\Aomark Software\.codex-tools\php-8.5.8\php.exe"
)

foreach ($runtime in $runtimes) {
  foreach ($file in $phpFiles) {
    & $runtime -l $file.FullName
    if ($LASTEXITCODE -ne 0) { throw "PHP lint failed: $($file.FullName)" }
  }
}
```

Rezultat za aktuelni source/QA skup: **PASS**, 11/11 PHP fajlova na PHP 8.3.32
i 11/11 na PHP 8.5.8.

Declared-minimum provera nad tačnim izgrađenim paketom: **PASS**. Svih 7/7
upakovanih PHP fajlova parsirano je stvarnim PHP 7.4.33 WebAssembly runtime-om,
a WordPress 6.2 / WooCommerce 8.0.0 / Elementor 3.15.0 / Storefront 4.4.1
browser run potvrdio je dva kataloga, cart widget, simple i variable Product
Purchase, realne term URL-ove, AJAX sort/search, SSR deep-link fallback i
variable izbor `Small` sa cenom `$31.00`, stockom `5` i aktivnim add-to-cart
dugmetom.

JavaScript syntax:

```powershell
Get-ChildItem -File -Recurse -Path ".\assets" -Filter "*.js" |
  ForEach-Object {
    node --check $_.FullName
    if ($LASTEXITCODE -ne 0) { throw "JS syntax failed: $($_.FullName)" }
  }
```

Kada testovi postoje:

```powershell
node --test tests\*.test.mjs
& "D:\Aomark Development\Aomark Software\.tmp-tools\php-8.3\php.exe" `
  tests\model-contract.php
```

Finalni `1.0.0` package rezultat:

- `npm.cmd run check`: PASS;
- static release contracts: PASS, 12 package fajlova;
- PHP 8.3.32 i 8.5.8 lint: PASS, 11/11 source/QA PHP fajlova;
- security runtime smoke: PASS na PHP 8.3.32 i 8.5.8;
- dva uzastopna builda: 275.575 B i isti SHA-256
  `F8B6AEC898375F977523DCBE390E8D5FC20F35D2E5D93E7925229C98F0C73A75`;
- official WordPress.org readme validator: bez error-a i warning-a; prijavljene
  su samo opcione napomene za Upgrade Notice, Screenshots i donate link;
- Plugin Check 2.0.0 u izolovanom WordPress 7.0.2 / PHP 8.3.32 okruženju,
  svih pet kategorija i oba tipa: `Checks complete. No errors found.`

Plugin Check je namerno pokrenut sa instaliranim, ali neaktivnim Aomark
paketom i bez aktivnih WooCommerce/Elementor plugina. Time source/package scan
ne zavisi od poznatog Plugin Check isolated-runtime konflikta sa Elementorom i
WooCommerce Action Scheduler tabelama na Playground SQLite-u. Funkcionalna
dependency integracija je odvojeno potvrđena na current i minimum stack-u.

## 13. Obavezni budući automated gates

Reutilizovati Aomark Listings obrazac:

- PHP syntax matrix 7.4/8.3/8.5, usklađena sa stvarnim support headerom;
- standalone PHP model/query/security contracts;
- Node static/runtime contracts;
- JavaScript syntax;
- WordPress Plugin Check;
- clean package allowlist;
- forbidden Veltom/client runtime scan;
- version/header/readme contract;
- Playwright browser E2E;
- Axe;
- screenshot artifacts;
- clean install i dependency-degraded smoke.

Predložena test struktura, kada implementation task odobri test fajlove:

```text
tests/
  model-contract.php
  static-contracts.test.mjs
  fixtures/
  e2e/
    archive.spec.*
    history.spec.*
    cart.spec.*
    elementor-editor.spec.*
    accessibility.spec.*
    security.spec.*
    performance.spec.*
  qa/
    neutral-blueprint.json
```

Static regex contract nije zamena za realan WordPress/browser behavior test.

## 14. Evidence i severity

Za svaki QA run kopirati
[`qa/evidence-template.md`](qa/evidence-template.md) i popuniti:

- exact commit/tag/ZIP SHA;
- environment verzije;
- theme i Elementor template;
- recovery anchor;
- test ID/result;
- screenshot/HAR/log putanje;
- performance statistiku;
- Axe/manual a11y rezultat;
- security negativne slučajeve;
- issue severity i owner;
- rollback odluku;
- operator i vreme.

Severity:

- P0: gubitak podataka, security exposure, production uticaj;
- P1: fatal, broken archive/cart, private product leak, recovery failure;
- P2: važna funkcionalna/a11y/theme regresija sa workaroundom;
- P3: polish ili ograničena compatibility ivica.

Nema sign-off-a sa otvorenim P0/P1. P2/P3 zahtevaju dokumentovan scope,
workaround i owner odluku.

## 15. Finalni go/no-go

Deterministički ZIP sme se izgraditi i koristiti za lokalni/package i
disposable neutralni QA pre završnog sign-off-a. Uspešan build nije dozvola za
Veltom install: za njega su svež site snapshot i Elementor template/export
obavezan prethodni recovery gate.

GO za završni release-candidate sign-off postoji samo kada:

- recovery hashovi i site restore plan su zeleni;
- Stage A Veltom QA je PASS;
- Stage B neutralni Hello + Storefront QA je PASS;
- current i declared-minimum support odluka je dokazana;
- simple/variable, archive URL/history, descriptions i cart su zeleni;
- no-JS, responsive, a11y, security i performance gateovi su zeleni;
- clean-install/degraded dependency/package checks su zeleni;
- exact commit i ZIP hash su zabeleženi;
- nema otvorenog P0/P1;
- nije urađen production deploy;
- owner assertion iz [`OWNERSHIP.md`](OWNERSHIP.md) je zabeležen;
- tehnički i non-baseline publication gateovi su eksplicitno pregledani.

Ovaj GO znači samo tehnički release kandidat. Javno objavljivanje i production
instalacija i dalje zahtevaju zasebno odobrenje.
