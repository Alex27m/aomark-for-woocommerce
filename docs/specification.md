# Aomark for WooCommerce — M7-02/M7-03 specifikacija

Status: M7-02 specifikacija završena; M7-03 implementacija/QA u toku
Datum: 2026-07-29  
Scope: M7-02 specifikacija i M7-03 rebrand, univerzalizacija, Git/CI i razvoj

## 1. Cilj

`Aomark for WooCommerce` je besplatan, univerzalan Elementor/WooCommerce
plugin. Mora da radi bez Veltom pretpostavki, klijentskih URL-ova, lokalnih
putanja, hardkodovanih jezika, tema ili DOM selektora.

Veltom Catalog Widgets 1.0.17 je ponašajni baseline, a ne budući javni
identitet niti compatibility obaveza. Baseline čuva dokaz šta je postojalo pre
M7 rada i omogućava poređenje i oporavak. Kanonski recovery podaci su u
[`recovery.md`](recovery.md).

## 2. Obavezujuće granice

- Ime proizvoda je **Aomark for WooCommerce**.
- Ciljni slug i text domain su `aomark-for-woocommerce`.
- Novi PHP, JavaScript, CSS, AJAX, shortcode i Elementor identifikatori moraju
  biti Aomark-prefiksovani i collision-safe.
- Release paket ne sme sadržati `Veltom`, `LinkBuilding.rs`, `/korpa/`,
  `veltom-*`, `vc_*`, klijentske boje, klijentske selektore ili druge
  client-specific tragove.
- Recovery dokumentacija i Git istorija smeju imenovati Veltom jer su
  provenance, ne release runtime.
- Nema direktnog production deploya. Redosled je lokalna provera, postojeći
  Veltom QA, neutralni WooCommerce QA, release checklist, pa zasebna odluka o
  objavi.
- Plugin ne menja checkout, payment, shipping, account ili WooCommerce
  podatkovni model.
- Plugin ne sme globalno skrivati ili prepisivati WooCommerce notice-e,
  template-e ili hook-ove koji nisu njegovi.
- Nema telemetrije, remote executable asseta ili eksternog tracking poziva.
- M7 ne zahteva Supabase, Cloudflare, Paddle niti DB promenu van WordPress
  instance.

## 3. Podržani runtime ugovor

Javni `1.0.0` support ugovor je:

- WordPress 6.2 ili noviji;
- PHP 7.4 ili noviji;
- WooCommerce 8.0 ili noviji;
- Elementor 3.15 ili noviji.

Tačan `1.0.0` ZIP je integraciono potvrđen na minimum paru WordPress 6.2,
PHP 7.4.33, WooCommerce 8.0.0, Elementor 3.15.0 i Storefront 4.4.1. QA fixture
na tom paru eksplicitno uključuje Elementor Flexbox Container zato što je sama
fixture stranica zapisana container strukturom; to nije dodatni runtime zahtev
za Aomark widgete.

Current par je potvrđen na WordPress 7.0.2, PHP 8.3.32, WooCommerce 10.9.4,
Elementor 4.2.1 i Storefront 4.6.2. PHP 8.5.8 prolazi source lint i security
runtime smoke; potpuna PHP 8.5 WordPress integracija ostaje zaseban matrix
gate. Stari Veltom `WordPress 6.0` header nije prenet u Aomark support ugovor.

## 4. Release widgeti

### 4.1 Aomark Product Catalog

Elementor widget za shop i product taxonomy arhive mora podržati:

- automatsko prepoznavanje trenutnog shop/product-category konteksta;
- eksplicitnu baznu kategoriju kada widget nije na arhivi;
- pretragu, kategorije, sortiranje i numbered pagination;
- AJAX progressive enhancement bez gubitka validnih linkova i formi;
- product grid, result count, loading, error i empty state;
- archive/shop opis koji prati trenutno izabranu arhivu;
- opcione image, category, title, excerpt, price, details i cart delove kartice;
- WooCommerce catalog visibility, stock setting i query semantiku;
- simple, variable, grouped i external product routing bez lažnog direct-add
  ponašanja.

### 4.2 Aomark Product Purchase

Single-product Elementor widget mora koristiti WooCommerce product context i
njegove validacione/template API-je:

- simple: quantity i add-to-cart;
- variable: native variation attributes, dostupnost, cena i validacija;
- grouped: native grouped quantity/validation tok;
- external: bez lokalnog cart insert-a, sa WooCommerce external URL tokom;
- unavailable/out-of-stock: jasan, nedestruktivan status.

Widget ne sme implementirati paralelni variation engine niti zaobići
`woocommerce_add_to_cart_validation`.

### 4.3 Aomark Cart Button

Elementor widget mora nuditi:

- URL iz `wc_get_cart_url()`;
- text, icon ili text+icon prikaz;
- optional live count badge;
- WooCommerce fragment osvežavanje;
- pristupačnu labelu nezavisnu od vidljivog teksta;
- responsive alignment, size, spacing i badge poziciju.

Ako ostanu shortcode alternative, novi javni ugovor koristi isključivo
Aomark-prefiksovane shortcodes. Shortcode output ne sme emitovati globalni
inline `<style>` blok.

## 5. Elementor panel ugovor

Kontrole moraju biti organizovane u tri standardna taba. Kontrola se prikazuje
samo kada je relevantna za uključeni modul.

### 5.1 Content

Product Archive:

- Archive/Query: auto-detect, base category, products per page, default sort;
- Filters: search, search button, categories, result count, sorting;
- Pagination: enable, Previous/Next labels i bounded current/edge window
  (`0–3` susedne i `1–3` edge stranice);
- Description: enable, shop/category source i položaj pre ili posle product
  rezultata;
- Product Card: image, category, title, excerpt, price, details i add-to-cart;
- Labels: svi user-facing tekstovi kao localizable defaults;
- Product Actions: simple add, native option-product destination i isti/novi
  window target za navigacione product linkove. Novi window uvek dodaje
  `noopener`; direct add-to-cart nikada ne dobija `_blank`.

Product Add to Cart:

- product context/fallback product;
- quantity i stock status prikaz;
- button/availability labels;
- optional variation price/description.

Cart Button:

- link content, icon, badge, aria label i empty-badge behavior.

### 5.2 Layout

- columns po Elementor breakpointu;
- row/column gap;
- filter/sidebar širina i desktop položaj;
- toolbar direction, wrap, poravnanje i spacing;
- mobile filter drawer width/side;
- image ratio i object-fit;
- card content/footer alignment;
- button group direction i width;
- responsive pagination alignment, item gap i top spacing;
- responsive archive description maximum width, text alignment i top spacing.

Sve geometrijske kontrole koje realno variraju po viewportu moraju koristiti
Elementor responsive control API. Desktop, tablet i mobile vrednosti moraju
ostati nezavisne posle save/reload-a.

### 5.3 Style

Odvojene sekcije moraju postojati za:

- wrapper i loading/error/empty state;
- search input/button;
- category list, active state i count badge;
- result count i sorting;
- grid/card;
- image;
- category/title/excerpt/price;
- details dugme;
- add-to-cart/options dugme;
- pagination;
- archive description;
- mobile drawer/overlay;
- cart button/icon/count badge;
- product add-to-cart/quantity/variation controls.

Normal, hover, focus-visible, active i disabled stanja ne smeju biti stopljena u
jednu nekontrolisanu sekciju. Selektori moraju biti ograničeni na Elementor
`{{WRAPPER}}` ili Aomark widget root.

## 6. Archive, URL i history ugovor

- Category controls su pravi `<a>` linkovi čiji `href` dolazi iz
  `get_term_link()`.
- “All products” koristi `wc_get_page_permalink( 'shop' )` ili validan product
  archive fallback.
- URL-owner category putanja je stvarna WooCommerce archive putanja; plugin
  query parametri ne smeju da glume njegov taxonomy URL.
- Sort koristi standardni WooCommerce `orderby`, dok nezavisni Aomark search i
  pagination koriste bounded `aomark_search` i `aomark_page` parametre sa RFC
  3986 kodiranjem. Time widget state ne aktivira WordPress exact-search redirect
  niti 404 glavnog archive query-ja kada se products-per-page vrednosti razlikuju.
- Default vrednosti se ne upisuju nepotrebno u URL.
- Nepovezani parametri koje stranica već ima ne smeju nestati.
- Passthrough je potpisan i ograničen na najviše 16 kratkih scalar parametara;
  catalog/WP/Woo state, preview, nonce/token/secret i mutacioni ključevi se ne
  prenose.
- Reload i direktno otvaranje URL-a rekonstruišu isti state.
- Back/Forward rekonstruišu state i UI bez dodatnog history unosa.
- Modified click, middle click, copy link i otvoren novi tab ostaju normalno
  browser ponašanje.
- Samo jedan archive-kompatibilan katalog po dokumentu je URL owner i jedini
  menja stvarnu shop/taxonomy putanju i `document.title`. Ostali katalozi
  koriste stabilne `aomark_term|page|search|orderby_<widget-scope>` ključeve na
  trenutnoj owner putanji, ignorišu globalni queried term i čuvaju sopstveni
  state kroz no-JS, modified click, reload i Back/Forward. Ako scoped term nije
  naveden, non-owner deterministički polazi od svog konfigurisanog base termina.
- AJAX može uskladiti vidljivi archive title i `document.title` sa
  server-authoritative state-om. Plugin ne prepisuje `<link rel="canonical">`,
  SEO meta ili structured data; SEO plugin/theme ostaju vlasnici tih podataka.
- Custom shop base, custom product-category base, nested terms, subdirectory
  WordPress i non-English slugs moraju raditi.

## 7. Archive opisi

- Product category koristi opis odgovarajućeg `product_cat` termina.
- Shop fallback koristi dokumentovani WooCommerce shop-page izvor.
- Empty description ne ostavlja praznu, stilizovanu kutiju.
- Dozvoljeni HTML prolazi kroz WordPress allowlist sanitizaciju.
- AJAX i početni server render moraju dati isti markup contract.

## 8. AJAX i concurrency ugovor

- Početni prikaz je server-renderovan.
- Search, sort, category i pagination rade bez JavaScript-a; JavaScript samo
  unapređuje tok.
- Javni catalog endpoint je read-only i namerno ne koristi expiring nonce.
  Logged-out nonce nije authorization granica, a njegovo isticanje bi lomilo
  kataloge servirane iz full-page cache-a.
- Server kreira verzionisan schema descriptor sa immutable query politikom i
  potpisuje ga purpose-bound HMAC-SHA-256 potpisom.
- HMAC descriptor obezbeđuje integritet server-owned konfiguracije. Ne
  autentifikuje posetioca, ne skriva sadržaj descriptora i nije rate limit.
- Descriptor verifikacija koristi timing-safe poređenje.
- Descriptor ima tačno dozvoljenu top-level strukturu, podržanu schema verziju,
  array-shaped settings i eksplicitnu maksimalnu veličinu.
- Klijent ne sme proizvoljno menjati base category, products-per-page,
  taxonomy, catalog URL ili druge server-owned query postavke.
- Visitor-controlled state je odvojen od signed descriptora i svaki element se
  nezavisno validira: POST vrednosti moraju biti scalar, page i search su
  bounded, sort je allowlistovan, a term mora ostati u potpisanom
  taxonomy/base-term scope-u.
- Ceo request, descriptor, page, products-per-page i search length imaju
  eksplicitne granice. Oversized request ili nevalidan descriptor se odbija
  pre `WP_Query`; bounded state se normalizuje deterministički.
- Javna page vrednost je `1..min(1000, query max_num_pages)`. Vrednosti iznad
  1000 nisu navigabilne niti se prosleđuju kao neograničen query input.
- Sort vrednosti su allowlistovane.
- Samo `publish`, catalog-visible i prema WooCommerce postavkama dozvoljeni
  proizvodi ulaze u public rezultat.
- Svaka instanca ima svoj `AbortController` i/ili monotoni request sequence.
  Stari response nikada ne sme prepisati noviji state.
- Loading se gasi samo za trenutno aktivan request.
- Network, timeout, invalid JSON i server error ostavljaju prethodni validni
  sadržaj ili jasan retry state; ne prikazuju stack, filesystem putanju ili
  raw response.
- AJAX response vraća semantičke fragmente i kanonski state, ne izvršni kod.

## 9. Product i cart ugovor

- Simple direct-add poštuje purchasable, stock, sold-individually, min/max i
  sve WooCommerce validation hook-ove.
- Variable proizvod iz archive kartice vodi na njegovu product stranicu ili
  eksplicitno konfigurisan native variation tok; ne šalje nepotpun simple
  request.
- Single-product widget ne dozvoljava add dok validna varijacija nije izabrana.
- Grouped i external proizvod imaju svoj WooCommerce tok.
- Cart response osvežava fragments/count i okida očekivani WooCommerce event.
- Dvostruki click ili ponovljeni response ne dodaje nenamernu dodatnu stavku.
- `_blank` link ima `noopener`; podrazumevani target ne sme biti
  client-specific.
- Product target kontrola važi za plugin-owned image/title/details linkove i
  native loop akcije koje navigiraju. Simple purchasable/in-stock direct-add
  ostaje u trenutnom dokumentu.
- Plugin koristi WooCommerce cart/session API i nikada ne hardkoduje cart
  slug.

## 10. Accessibility

Cilj je WCAG 2.2 AA za plugin-owned UI.

- Sve kontrole imaju programatsko ime i odgovarajući element tip.
- Search je semantička forma sa labelom.
- Active archive link koristi odgovarajuću current-state semantiku.
- Results status, loading, empty, error i cart feedback imaju kontrolisanu live
  objavu bez višestrukog čitanja.
- Root koristi `aria-busy` samo dok je njegov aktivni request u toku.
- Mobile drawer ima ime, focus trap, Escape close, inert/skriven background i
  vraća fokus na opener.
- Posle pagination/search akcije fokus ostaje logičan i predvidiv.
- Focus-visible stil nije samo promena boje niskog kontrasta.
- UI radi tastaturom, pri 200% i 400% zoom-u, high contrast režimu i širini
  320 CSS px bez horizontalnog page overflow-a.
- Animacije poštuju `prefers-reduced-motion`.
- Icon-only akcije imaju kontekstualnu labelu sa imenom proizvoda.

## 11. Theme neutrality i responsive

- CSS je potpuno scoped; nema stylinga nad golim `button`, `a`, `form`,
  `select`, WooCommerce globalnim klasama ili theme wrapperima.
- Tipografija podrazumevano nasleđuje temu. Elementor kontrole mogu je
  eksplicitno promeniti.
- Reset pravila su minimalna i ne koriste široki `!important`.
- Asseti se enqueue-uju samo kada je plugin widget/shortcode stvarno potreban.
- Više widgeta sa različitim Elementor style vrednostima ne sme deliti runtime
  state.
- Obavezne neutralne teme za QA su Hello Elementor i Storefront; aktuelna
  WordPress block tema je dodatni compatibility smoke.
- Obavezne širine su 1440, 1024, 768, 390 i 320 CSS px, plus mobile landscape.

## 12. Security i privacy

- Svaki input se validira po tipu, dozvoljenom opsegu i vlasništvu.
- Svaki output koristi kontekstualni `esc_*`, `wp_kses_post()` ili odgovarajući
  Elementor/WooCommerce renderer.
- Product title, excerpt, price HTML, term description, labels i URL-ovi
  tretiraju se kao untrusted.
- Admin/editor save zahteva odgovarajuću capability i Elementor nonce tok.
- Public AJAX ne otkriva draft/private/password-protected/catalog-hidden
  proizvode.
- Add-to-cart endpoint ne prihvata arbitrary product type ili neograničenu
  quantity vrednost.
- Direktno učitavanje PHP fajla mora fail-closed.
- Nema tajni, korisničkih podataka, debug dumpova ili session vrednosti u
  JavaScript konfiguraciji, HTML atributima i logovima.
- Plugin ne dodaje sopstvene tracking cookies niti šalje podatke trećim
  stranama.
- Treće strane i privacy disclosure moraju biti dokumentovani pre objave.

## 13. Performance ugovor

- Prvi prikaz ne zavisi od AJAX-a.
- Filter akcija proizvodi najviše jedan settled request.
- Stari request se prekida ili ignoriše.
- Query koristi WooCommerce query/visibility/lookup mehanizme; price sort ne
  sme uvoditi nepotreban neindeksiran puni meta scan kada WooCommerce nudi
  lookup put.
- Nema N+1 učitavanja slika, termina ili product objekata po kartici.
- Products-per-page, category tree, page (`MAX_PAGE = 1000`) i pagination
  window su bounded.
- Asseti se registruju idempotentno i učitavaju jednom.
- Nema remote fonta, icon biblioteke ili CDN runtime zavisnosti.
- Candidate performance se meri na istom hostu i datasetu kao baseline.
  Release gate je opisan u [`testing.md`](testing.md).

## 14. Degraded i dependency stanja

- Bez WooCommerce-a plugin prikazuje jednu capability-protected admin poruku i
  ne registruje product runtime.
- Bez Elementora WooCommerce-safe non-Elementor delovi ne fataluju; Elementor
  widgeti se ne registruju.
- Elementor editor bez archive/product konteksta prikazuje jasan placeholder,
  ne fatal ili pogrešan proizvod.
- Prazna prodavnica, obrisana kategorija, nedostajuća slika/cena, ugašen JS,
  timeout i malformed response imaju determinističan fallback.
- Aktivacija, deaktivacija i upgrade ne brišu WooCommerce proizvode, termine,
  korpu ili Elementor dokumente.

## 15. Out of scope za M7-02/M7-03

- Checkout, payment gateway, shipping i account builder widgeti.
- WooCommerce subscription/membership/business logika.
- Product import/export, inventory sync i ERP integracije.
- Sopstvena analytics/telemetry platforma.
- AI funkcije, Supabase, Cloudflare ili Aomark Hub povezivanje.
- Automatsko prepisivanje postojećih Elementor Veltom dokumenata.
- Production install ili javna distribucija pre odvojenog release odobrenja.

## 16. Owner assertion i publication hold

Owner assertion iz [`OWNERSHIP.md`](OWNERSHIP.md) potvrđuje da je Veltom
baseline originalni vlasnikov plugin i da Aomark Digital LLC ima pravo da ga
menja, relicencira i objavi. Baseline ownership/relicensing zato nije legalni
blocker; njegovi commit/tag/ZIP/bundle oslonci ostaju recovery/provenance
istorija.

Javna objava je i dalje **HOLD** dok vlasnik ne odobri tačan release kandidat i
dok nisu završeni:

- provera WooCommerce/WordPress/Elementor trademark i directory naming pravila;
- potvrda GPL-kompatibilnih licenci za third-party kod i sve assete;
- potrebni third-party notices i attribution;
- privacy disclosure i readme;
- autor/publisher identitet Aomark Digital LLC;
- security, accessibility, compatibility i package review;
- uklanjanje Veltom/client materijala iz release paketa;
- finalni ZIP hash, tag, changelog i rollback owner;
- odluka o WordPress.org, Aomark sajtu ili drugom kanalu objave.

Vlasnik je 2026-07-29 eksplicitno zatražio pripremu i, kada portal dozvoli,
WordPress.org submission preko naloga `alex2703`. To ne ukida tehnički HOLD za
javnu stabilnu objavu. Portal trenutno ne nudi novu prijavu zato što je
postojeći Aomark Writer review označen kao `waiting on action from user`;
`1.0.0` upload zato nije izvršen.

M7-04 freebie stranica nije implicitno odobrena ovim zahtevom.

## 17. Definition of Done

M7-02/M7-03 se mogu zatvoriti tek kada:

1. Veltom 1.0.17 recovery commit, tag, ZIP i bundle ostaju proverljivi.
2. Release source/package nema client-specific runtime tragove.
3. Elementor Content/Layout/Style paneli i responsive kontrole prolaze editor
   i frontend test.
4. AJAX, concurrency, Back/Forward, deep-link i real archive URL matrica je
   zelena.
5. Archive/shop opisi su tačni i bezbedni.
6. Simple/variable minimum, kao i grouped/external graceful routing, prolaze.
7. Product Add to Cart i Cart Button/Count prolaze native WooCommerce tokove.
8. No-JS, keyboard, zoom, responsive i Axe matrica nema release nalaz.
9. Security tampering i performance matrica prolaze.
10. Veltom QA i potpuno neutralni WooCommerce setup imaju zabeležen PASS.
11. PHP/JS checks, behavioral contracts, Plugin Check, package hygiene i
    clean-install smoke su zeleni.
12. Nema direktnog production deploya; tačan public release kandidat zahteva
    zasebno owner odobrenje, dok baseline ownership/relicensing nije blocker.
