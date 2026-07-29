# Aomark for WooCommerce — WordPress.org submission handoff

Datum: 2026-07-29
Status: **submission paket je spreman; upload nije izvršen zbog account-level
WordPress.org blokade**

## Identitet i kanal

- WordPress.org nalog: `alex2703`
- Profil: `https://profiles.wordpress.org/alex2703/`
- Contributor u `readme.txt`: `alex2703`
- Author: Aomark Digital LLC
- Author URI: verifikovani WordPress.org profil iznad
- Submission portal: `https://wordpress.org/plugins/developers/add/`

Plugin nema generički `Plugin URI` dok ne postoji stvarna plugin-specifična
stranica. Nema rezervisan WordPress.org slug, SVN repo niti directory listing.

## Tačan artefakt

| Stavka | Vrednost |
|---|---|
| Putanja | `dist/aomark-for-woocommerce.zip` |
| Verzija / Stable tag | `1.0.0` |
| Bajtovi | 275.575 |
| SHA-256 | `F8B6AEC898375F977523DCBE390E8D5FC20F35D2E5D93E7925229C98F0C73A75` |
| Fajlovi | 12 |
| Wrapper | jedan `aomark-for-woocommerce/` direktorijum |
| Build | deterministički; dva uzastopna builda imaju isti hash i veličinu |
| Qualification/source commit | `57e457fe9ba4381363b29cf2e72ea756503706bd` |
| Recovery bundle | `aomark-for-woocommerce-git-1.0.0-submission-20260729.bundle`, 174.858 B |
| Bundle SHA-256 | `C679CD3AF5F720A5B4CDA480043C88474C5702BEC31E762CB4ECCBBFC815D8DC` |
| Bundle verify | PASS, complete history |

ZIP sadrži samo javni runtime/readme/license allowlist. Ne sadrži repo
`README.md`, docs, tests, scripts, logove, source mapove, nested ZIP, Veltom
branding, client podatke ili QA hostove.

Svaka promena bilo kog upakovanog fajla poništava ovaj fingerprint i zahteva
novi build, hash i proporcionalno ponavljanje package/Plugin Check/runtime
gateova.

## Završene provere

- `npm.cmd run check`: PASS;
- JS syntax i static release contracts: PASS;
- PHP 8.3.32 i 8.5.8 lint: PASS, 11/11 source/QA PHP fajlova;
- security runtime smoke: PASS na PHP 8.3.32 i 8.5.8;
- official WordPress.org readme validator: bez error-a i warning-a; samo
  opcione napomene za Upgrade Notice, Screenshots i donate link;
- Plugin Check 2.0.0: svih pet kategorija i Error/Warning tipovi,
  `Checks complete. No errors found.`;
- current exact-ZIP Storefront browser/AJAX/cart/variation QA: PASS;
- declared-minimum WordPress 6.2 / PHP 7.4.33 / WooCommerce 8.0.0 /
  Elementor 3.15.0 / Storefront 4.4.1 browser/AJAX/SSR/security QA: PASS;
- anonymous current 20/20 i minimum 10/10 functional concurrency: PASS.

Plugin Check je izveden u izolovanom source-scan okruženju bez aktiviranja
Aomark runtime dependency-ja. Current i minimum dependency integracija
potvrđene su u odvojenim čistim serverima. Playground koristi SQLite; ovo nije
MySQL ili performance kvalifikacija.

## Licence, privatnost i ownership

- GPL deklaracija u headeru i readme-u je identična: `GPLv2 or later`;
- nema telemetrije, eksternog servisa, tracking-a ili prenosa podataka;
- nema obfuskacije ili nedostupnog build-source zahteva;
- owner assertion je zabeležen u [`OWNERSHIP.md`](OWNERSHIP.md);
- Veltom baseline ostaje recovery/provenance istorija i ne ulazi u paket.

## Trenutni portal blocker

Ulogovani `alex2703` portal prikazuje:

> You have 1 plugin being actively reviewed and have been sent an email
> regarding issues. You must complete this review before you can submit
> another plugin.

Blokirajući review:

- plugin: Aomark Writer;
- trenutni slug: `aomark-writer`;
- submitted: 2026-03-26;
- status: `Being Reviewed — waiting on action from user`;
- email: 2026-04-06;
- subject: `Re: [WordPress Plugin Directory] Review in Progress: Aomark Writer`.

Portal zato ne prikazuje formular za novi plugin. Aomark for WooCommerce ZIP
nije uploadovan i submission nije poslat. Ne pokušavati drugi nalog ili
zaobilaženje review procesa.

## Sledeći korak

1. Odgovoriti na navedeni Aomark Writer review email i zatvoriti traženu akciju.
2. Sačekati da `alex2703` portal ponovo dozvoli novu prijavu.
3. Ponovo potvrditi da je ZIP fingerprint identičan ovom dokumentu.
4. Uz action-time owner potvrdu uploadovati tačan ZIP i poslati prijavu.
5. Zabeležiti dodeljeni slug, submission timestamp i odgovor review tima.

Repo trenutno nema Git remote i ništa nije pushovano u public repo. Public Git
hosting nije WordPress.org preduslov, ali zahteva zasebno owner odobrenje i
posebnu publish akciju.

## Šta ovaj handoff ne zatvara

Submission paket može ući u manualni WordPress.org review kada se nalog
otključa, ali puni M7-03 public-release sign-off ostaje HOLD do fresh Veltom
snapshot/export/rerun-a, MySQL matrice, Elementor Pro Theme Builder i aktuelne
block teme, završnog Axe/screen-reader/zoom prolaza i performance
300/5.000-product matrice.
