# M7-03 QA evidence — neutralni Stage B

Datum: 2026-07-29
Okruženje: lokalni disposable WordPress Playground, nije production
Rezultat: **PARTIAL — exact `1.0.0` ZIP je prošao current/minimum Storefront,
Plugin Check i fresh-server security/concurrency; preostali master-plan release
gateovi još nisu zatvoreni**

`PASS` znači da je navedena provera neposredno potvrđena u opisanom run-u.
`PARTIAL` znači da je potvrđen samo navedeni deo. `BLOCKED` znači da dokaz
potreban za finalni Stage B ili release sign-off nije prikupljen.

## `1.0.0` submission-candidate overlay

Ovaj overlay dopunjuje, ali ne prepisuje istorijski RC8 dokaz ispod.

| Stavka | Rezultat |
|---|---|
| Exact ZIP | `dist/aomark-for-woocommerce.zip`, 275.575 B |
| ZIP SHA-256 | `F8B6AEC898375F977523DCBE390E8D5FC20F35D2E5D93E7925229C98F0C73A75` |
| Package hygiene | PASS, 12 byte-identičnih allowlisted fajlova u jednom `aomark-for-woocommerce/` wrapper-u; bez docs/tests/logova/mapova/nested ZIP-a ili Veltom/client tragova |
| Deterministički build | PASS, dva uzastopna builda imaju isti broj bajtova i SHA-256 |
| Current stack | PASS — WordPress 7.0.2, PHP 8.3.32, WooCommerce 10.9.4, Elementor 4.2.1, Storefront 4.6.2 |
| Declared minimum | PASS — WordPress 6.2, PHP 7.4.33, WooCommerce 8.0.0, Elementor 3.15.0, Storefront 4.4.1 |
| Plugin Check | PASS — Plugin Check 2.0.0, General/Plugin Repo/Security/Performance/Accessibility i Error/Warning: `Checks complete. No errors found.` |
| Readme validator | PASS — nema error-a ni warning-a; samo opcione napomene za Upgrade Notice, Screenshots i donate link |
| PHP/JS/static | PASS — JS syntax, static contracts, PHP 8.3.32/8.5.8 lint 11/11 i security runtime smoke |

Current exact-ZIP browser run potvrdio je dva kataloga, archive title/opis,
realne term URL-ove, AJAX `price-desc` redosled `$80/$79/$78`, SKU pretragu,
Back/Forward restore, variable `Small` (`$31`, stock `5`), native catalog
add-to-cart i live cart count.

Minimum exact-ZIP browser run potvrdio je dva kataloga, dva Product Purchase
widgeta, cart widget, realne parent/child term URL-ove, AJAX `price-desc`
redosled `$80/$79/$78`, SKU pretragu na jedan `Neutral Simple Product`,
SSR deep-link search i page 2, kao i variable `Small` (`$31`, stock `5`,
variation ID `17`, aktivno add-to-cart dugme). Anonymous security smoke je
vratio očekivane `405/200/400/413` granice, bez auth cookie-ja ili response
`Set-Cookie`, uz 10/10 uspešnih paralelnih payload-a za 11.998 ms. To je
funkcionalni SQLite smoke, ne performance ili MySQL dokaz.

Izolovani Plugin Check server nije aktivirao Aomark runtime dependency-je.
Time je source/package scan odvojen od poznatog Plugin Check isolated-runtime
konflikta sa aktivnim Elementorom i WooCommerce Action Scheduler tabelama na
Playground SQLite-u. Current i minimum dependency funkcionalnost potvrđene su
u zasebnim čistim serverima.

## Okruženje i fixture

| Stavka | Vrednost |
|---|---|
| URL tokom run-a | Lokalni disposable Playground worker; URL nije release artefakt |
| Runtime | WordPress Playground CLI 3.1.47 |
| Node.js | 20.20.2 portable |
| PHP | 8.3 |
| WordPress | 7.0.2 |
| WooCommerce | 10.9.4 |
| Elementor | 4.2.1 |
| Elementor Pro | Nije instaliran |
| Tema | Storefront 4.6.2 |
| Aomark kandidat | `1.0.0-rc.8`, exact ZIP, 279347 B |
| Aomark ZIP SHA-256 | `9529D0E7BD443226388BF42A97AC0A1F7F8FC920F4FE89E8B018A6E596E65719` |
| Instalacioni način | Clean install i activation iz tačnog kandidat ZIP-a |
| Baza | WordPress Playground SQLite, nije MySQL |
| Blueprint | `tests/qa/neutral-zip-storefront-blueprint.json` |
| Fixture | `tests/qa/neutral-fixture.php` |
| Test-only archive harness | MU plugin i `tests/qa/neutral-archive-template.php` |

Fixture je napravio Elementor stranicu `/aomark-neutral-qa/` sa dva kataloga,
cart widgetom, simple i variable Product Purchase widgetima, kao i shop opis.
Test-only MU archive harness je potreban zato što Elementor Free nema Theme
Builder archive template; on proverava plugin ponašanje na stvarnim Woo shop
i category URL-ovima, ali nije zamena za Elementor Pro archive acceptance.

Raniji Hello Elementor source-mount run ostaje pomoćni dokaz. Glavni rezultat
ovog zapisa sada je clean exact-ZIP Storefront run sa gore navedenim hashom.

## Test matrica

| Oblast | Rezultat | Potvrđena evidencija / ograničenje |
|---|---|---|
| Clean neutral boot i activation | PASS | WordPress 7.0.2, WooCommerce 10.9.4, Elementor 4.2.1, Storefront 4.6.2 i Aomark exact ZIP aktivirani su na PHP 8.3 bez Aomark fatal error-a. |
| Exact release ZIP clean install | PASS | Instaliran je kandidat od 279347 B sa SHA-256 `9529D0E7BD443226388BF42A97AC0A1F7F8FC920F4FE89E8B018A6E596E65719`; exact-ZIP Blueprint završio je bez fatal error-a. |
| Shop render | PASS | `/shop/` je server-renderovao neutralni fixture, shop opis, filtere, proizvode i početni cart state. |
| Visibility | PASS | Hidden i draft fixture proizvodi nisu prikazani. |
| Product-card tipovi | PASS | Potvrđene su odgovarajuće simple, variable, OOS, external i grouped kartice. |
| Stock/variation UI | PASS | Simple purchase je prikazao stock 12; variable purchase je prikazao opcije Small i Large. |
| Real shop history ownership | PASS | Dva kataloga na `/shop/` imala su tačno jednog archive-compatible history owner-a; drugi katalog koristio je stabilan widget scope. |
| Embedded history isolation | PASS | Na `/aomark-neutral-qa/` oba kataloga imala su `data-history-enabled="false"`, nijedan nije bio owner i AJAX pretraga nije promenila host-page URL. |
| Search, SKU i deep reload | PASS | Tekstualna i SKU pretraga vratile su očekivane proizvode; `aomark_search` je ostao na shop archive-u bez single-product redirecta, a direktni reload rekonstruisao je isti state. |
| Child category archive URL | PASS | Link je koristio `/product-category/neutral-parent/neutral-child/`; AJAX i direktno učitavanje koristili su stvarni Woo archive URL. |
| Archive title i opis | PASS | Child archive je prikazao naslov `Neutral Child` i očekivani child opis. |
| Category deep-link reload | PASS | Direktno učitavanje child archive URL-a vratilo je server-authoritative stanje, očekivani naslov, opis i rezultate. |
| Pagination i page deep link | PASS | Owner pagination koristio je bounded `aomark_page`, direktni reload je vratio isto stanje, a scoped drugi katalog ostao je nezavisan. |
| Sorting | PASS | WooCommerce sort opcije, uključujući high-to-low price i Latest, dale su očekivani redosled. |
| Rapid/out-of-order search | PASS | Brze uzastopne pretrage završile su na poslednjem traženom stanju, bez zaglavljenog busy indikatora ili prikaza zastarelog rezultata. |
| Browser Back/Forward | PASS | Back i Forward vratili su owner i scoped non-owner state, odgovarajući URL i UI bez dodatnog history unosa. |
| Dva widgeta — scoped state | PASS | Non-owner je koristio stabilne scoped term/page/search/orderby ključeve; kombinovano owner i scoped stanje preživelo je direktni reload i Back/Forward. |
| Dva widgeta — term izolacija | PASS | Non-owner term promena nije menjala owner archive kontekst. Owner category linkovi ostali su kanonski realni Woo taxonomy URL-ovi i sačuvali scoped state drugog kataloga. |
| Simple add-to-cart | PASS | Archive i Product Purchase tokovi dodali su tačan simple proizvod; rapid/double click je prihvatio jednu mutation i korpa je pokazala količinu 1. |
| Variable add-to-cart | PASS | Izbor Small prikazao je stock 5 i cenu $31, a native variation forma je dodala tačnu Small varijaciju. |
| Cart fragments/count/restore | PASS | Cart widget/count se osvežio, korpa je prikazala simple ×1 i variable Small ×1, a zatim je vraćena na početno prazno stanje. |
| Responsive 390 px | PASS | Potvrđeni su mobile režim bez horizontalnog overflow-a, filter toggle, `dialog`/`aria-modal`, početni fokus na Close, Escape zatvaranje i povratak fokusa na toggle. |
| Responsive 320 px | PASS | Potvrđeni su mobile režim i odsustvo horizontalnog overflow-a (`scrollWidth == clientWidth`); viewport je posle provere vraćen. |
| Accessibility kompletan sign-off | PARTIAL | Keyboard/focus smoke iz responsive tokova je prošao; zoom, axe i screen-reader provere nisu izvršene. |
| Browser/runtime stabilnost | PASS | Exact-ZIP Blueprint i potvrđeni funkcionalni tokovi završili su bez Aomark fatal error-a. Fresh-server post-check nije našao Aomark fatal/warning/deprecated/database zapise; ranija kontaminacija jednog post-Plugin-Check worker-a dokumentovana je odvojeno. |
| Hello Elementor | PASS | Raniji source-mount functional slice ostaje pomoćni theme-neutral dokaz. |
| Storefront | PASS | Exact kandidat ZIP potvrđen je na Storefront 4.6.2. |
| Aktuelna WordPress block tema | BLOCKED | Nije testirana. |
| Elementor Pro archive template | BLOCKED | Nije testiran; test-only harness nije prihvatljiva zamena za Pro Theme Builder sign-off. |
| PHP 8.3 integration | PASS | Playground run je izvršen sa PHP 8.3 Blueprint konfiguracijom. |
| PHP 7.4 minimum compatibility | PARTIAL | PHP 7.4 parser gate je prošao; kompletan WordPress/WooCommerce integration run na PHP 7.4 nije izvršen. |
| PHP 8.5 / verziona matrica | PARTIAL | PHP lint je izvršavan u lokalnom toku, ali kompletan RC8 integration run na PHP 8.5 nije deo ove evidencije. |
| Plugin Check nad RC8 ZIP-om | PASS | Nad exact kandidat ZIP-om izabrane su sve dostupne kategorije i tipovi; rezultat je bio `No errors found.` |
| Anonymous AJAX security | PASS | Fresh server pre Plugin Check-a: method guard `405`; validni signed descriptor `200`; tampered signature/descriptor i neočekivano polje `400`; oversized descriptor/search `413`; bez request/response auth cookies. |
| Functional concurrency | PASS | Svih 20/20 paralelnih read-only page-2 zahteva vratilo je HTTP 200 i uspešan payload. Ovo je SQLite functional smoke, ne performance ili MySQL kvalifikacija. |
| MySQL integration | BLOCKED | Playground koristi SQLite; potreban je disposable MySQL-backed WordPress. |
| Performance dataset | BLOCKED | Nisu izvršeni 300/5.000 product dataset, timing/query/memory ili Lighthouse gateovi. |

## PASS — fresh-server security/concurrency rerun

Rezultat: **PASS — anonimni negativni slučajevi i 20/20 paralelnih read-only
zahteva prošli su na čistom serveru pre Plugin Check-a.**

Plugin Check je nad exact kandidat ZIP-om prethodno završio sa `No errors
found.` Nakon tog validnog rezultata, Plugin Check cleanup/runtime kontaminirao
je jedan lokalni Playground worker. Simptomi su uključili Elementor invalid
post stanje i SQLite Action Scheduler/object-cache platform problem. Taj worker
se zato ne koristi za završni security ili concurrency dokaz i problem se ne
pripisuje Aomark pluginu bez reprodukcije na čistom serveru.

Zato je PID 21280 ugašen, a isti exact ZIP je podignut na potpuno novom
šest-worker PID 20624. Tek posle Playground `Ready!` potvrde pokrenut je
`tests/qa/security-concurrency.ps1`, sa zasebnim `HttpClient`-om koji ima
`UseCookies=false`; AJAX odgovor takođe nije poslao `Set-Cookie`.

| Provera | Rezultat |
|---|---|
| Potpisani rootovi / descriptor | 2 root-a; prvi descriptor 1.308 UTF-8 B |
| Anonymous GET method guard | HTTP 405 |
| Validni signed POST, page 2 | HTTP 200; `success=true`; 36 dostupnih proizvoda |
| Promenjena signature | HTTP 400 |
| Promenjen descriptor | HTTP 400 |
| Neočekivano POST polje | HTTP 400 |
| Descriptor 16.897 znakova | HTTP 413 |
| Search 401 B | HTTP 413 |
| Page iznad javnog limita | Bezbedno sveden u query granice; odgovor HTTP 200 |
| Neallowlisted sort | Sveden na `menu_order`; odgovor HTTP 200 |
| SQL-like search tekst | Obrađen kao običan bounded search; odgovor HTTP 200 |
| Paralelni read-only zahtevi | 20/20 HTTP 200 i 20/20 uspešnih page-2 payload-a |

Paralelni slice trajao je 29.793 ms u lokalnom WASM/SQLite worker pool-u.
Vreme se beleži samo radi reprodukcije i **nije** performance budžet,
Lighthouse rezultat ili MySQL concurrency dokaz.

Posle testa pregledan je jedini `debug.log` ovog fresh servera. Nije bilo
Aomark fatal, warning, deprecated, uncaught ili database grešaka. Četiri
relevantna zapisa bili su tri WooCommerce early-translation notice-a i jedan
Playground auto-login notice. Plugin Check nije ponovo pokrenut na ovom serveru,
pa je security dokaz odvojen od ranije platform-specifične kontaminacije.

## Recovery i kandidat artefakti

| Artefakt | Vrednost |
|---|---|
| Veltom baseline commit | `ebbbbbf2906389bb5b364d4dadd601840e9192cd` |
| Baseline tag | `veltom-baseline-1.0.17` |
| Baseline ZIP SHA-256 | `02B85A11A8AC15EEEC219865A138472814C314249D036FFD2DC1C62D7EA1A8E9` |
| Baseline Git bundle SHA-256 | `4317BCE7C1FFC8FC327E7847754702DB9D5B7DBE354D81031ABDE58C49F9B8D3` |
| Exact RC8 kandidat ZIP | 279347 B |
| Exact RC8 kandidat ZIP SHA-256 | `9529D0E7BD443226388BF42A97AC0A1F7F8FC920F4FE89E8B018A6E596E65719` |
| Post-RC8 recovery bundle | `aomark-for-woocommerce-git-rc8-20260729.bundle`, 162552 B |
| Post-RC8 bundle SHA-256 | `FCA6225FC43443EA2A63C979AAB114DA06883E237CC8FBC0B6D12121E8493338`; `git bundle verify` PASS |

Node 20.20.2 portable ZIP je pre upotrebe upoređen sa zvaničnim Node
SHASUMS fajlom; SHA-256 je
`DC3700FDD57A63EEDB8FD7E3C7BAAA32E6A740A1B904167FF4204BC68ED8BF77`.
Ovo potvrđuje lokalni QA runtime artefakt, ne Aomark release paket.

## Poznata ograničenja run-a

- Playground je brz functional clean-install loop, ali SQLite rezultat nije
  autoritativan za MySQL upite, locking, query count ili performance.
- Exact ZIP rezultat važi samo za kandidat sa zapisanim hashom. Svaka kasnija
  source ili package izmena zahteva novi hash i ponavljanje proporcionalnih
  gateova.
- Test-only archive harness proverava realne Woo archive URL-ove i history
  pravilo, ali ne Elementor Pro Theme Builder template i display conditions.
- Storefront je potvrđen, ali aktuelna block tema nije testirana.
- RC8 je imao samo PHP 7.4 parser dokaz. Exact `1.0.0` je naknadno prošao
  declared-minimum WordPress/WooCommerce/Elementor browser integraciju; PHP
  8.5 full integration, kompletna šira verziona matrica i MySQL-backed run
  nisu izvršeni.
- Završni axe, screen-reader, zoom i performance dataset sign-off nisu
  izvršeni.
- Fresh-server 20-request rezultat potvrđuje funkcionalnu izolaciju i stabilan
  odgovor na SQLite-u; ne potvrđuje throughput, memory budget ili MySQL locking.
- Nije izvršen production deploy niti ga ovaj dokument odobrava.
- Owner assertion iz [`../OWNERSHIP.md`](../OWNERSHIP.md) zatvara baseline
  ownership/relicensing pitanje. Immutable baseline i post-RC8 bundle ostaju
  recovery/provenance istorija, ali nisu legalni blocker.
- Public release ostaje HOLD do preostalih tehničkih QA gateova i zasebnog
  odobrenja tačnog release kandidata.

## Sledeći gate-ovi

1. Ako se kandidat ZIP promeni, generisati novi tačan artefakt, zapisati novi
   hash i ponoviti package-proporcionalne gateove.
2. Ponoviti funkcionalnu matricu na aktuelnoj WordPress block temi.
3. Proveriti Elementor Pro archive template i display conditions u
   odgovarajućem QA okruženju.
4. Pokrenuti MySQL-backed integration run i PHP 8.5 full integration.
5. Izvršiti zoom, axe i screen-reader proveru, zatim performance dataset
   gateove.
6. Zadržati post-RC8 recovery bundle i immutable baseline do isteka retentiona;
   završiti tehničke gateove i zasebno odobriti tačan public release kandidat.
