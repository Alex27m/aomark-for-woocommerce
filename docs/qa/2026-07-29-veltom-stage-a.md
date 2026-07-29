# M7-03 QA evidence — Veltom Stage A

Datum: 2026-07-29
Okruženje: postojeći Veltom QA, nije production
Rezultat izvršenog run-a: **PASS za testirani RC6 scope**
Aktuelni RC8 ZIP: **IZGRAĐEN — lokalni package build je završen**
RC8 Veltom install/rerun: **BLOCKED — nedostaju site snapshot i Elementor export iz obaveznog testing recovery gate-a**

`PASS` znači da je navedena provera neposredno potvrđena u ovom run-u.
`PARTIAL` znači da je potvrđen samo navedeni deo. `BLOCKED` znači da dokaz
potreban za release sign-off nije prikupljen ili da obavezni preduslov za
bezbedan test nije ispunjen.

`1.0.0` submission kandidat je naknadno izgrađen kao exact ZIP od 275.575 B,
SHA-256
`F8B6AEC898375F977523DCBE390E8D5FC20F35D2E5D93E7925229C98F0C73A75`.
Njegovi neutralni current/minimum i Plugin Check gateovi su PASS, ali nije
uploadovan na Veltom QA: obavezni fresh site snapshot i Elementor template
export i dalje nisu zabeleženi. Zato prethodni RC6 Veltom funkcionalni dokaz
ostaje važeći istorijski dokaz, ali nije predstavljen kao exact `1.0.0` rerun.

## Kandidat i okruženje

| Stavka | Vrednost |
|---|---|
| QA URL | `https://bvq.snh.mybluehost.me/website_6b0907b1/` |
| WordPress | 7.0.2 |
| PHP | 8.5.8 |
| WooCommerce | 10.9.4 |
| Elementor | 4.2.1 |
| Elementor Pro | 4.2.1 |
| Tema | Hello Elementor |
| Aomark kandidat u potvrđenom run-u | `1.0.0-rc.6`, commit `b1bc3f1704c7f8321c340b124f2ef2d8b4accc68` |
| Aktuelni source kandidat | `1.0.0-rc.8`, worktree stanje u trenutku zapisa |
| Aktuelni lokalni RC8 ZIP build | `dist/aomark-for-woocommerce.zip`, SHA-256 `9529D0E7BD443226388BF42A97AC0A1F7F8FC920F4FE89E8B018A6E596E65719` |
| QA Elementor dokument | Draft ID 1304, `Aomark M7 QA – 2026-07-29` |
| WooCommerce shop | `/asortiman/`, 268 proizvoda, 12 po strani |
| Postojeći Veltom plugin | Veltom Catalog Widgets 1.0.16 ostao aktivan |
| Veltom Product Sync | Nije menjan |

RC8 sadrži dalje archive/history, multi-widget scoped state, sorting,
visibility/cache i duplicate add-to-cart hardening u odnosu na potvrđeni RC6.
Lokalni deterministički RC8 ZIP je izgrađen, ali taj build dokaz nije Veltom
install ili browser QA dokaz. Pre novog candidate install-a master-plan testing
recovery gate zahteva svež site restore snapshot i Elementor template/export
kopiju. Pošto ti artefakti nisu zabeleženi, RC8 upload, aktivacija i rerun nisu
započeti i ne smeju se predstavljati kao Stage A PASS.

## Test matrica

| Oblast | Rezultat | Potvrđena evidencija / ograničenje |
|---|---|---|
| Aktivacija i editor učitavanje | PASS | RC6 se učitao u postojećem QA okruženju; QA draft otvoren u Elementoru bez prijavljenog fatal error-a. |
| Elementor paneli | PASS | Potvrđene organizovane `Content`, `Layout` i `Style` sekcije i vidljive responsive kontrole za katalog, cart i product purchase widgete. |
| Elementor preview URL | PASS | Katalog u draft preview-u imao je `data-history-enabled="false"`, nije imao history owner-a i nije zamenio preview URL sa nonce-om. |
| Initial catalog render | PASS | Postojeći Veltom katalog se renderovao sa realnim proizvodima. |
| AJAX search | PASS | `Agril 19g 250m` vratio je jedan rezultat. |
| Reset i sorting | PASS | Reset stanja i `price-desc` sortiranje izvršeni su bez greške. |
| AJAX pagination i archive URL | PASS | Strana 2 prikazala je rezultate 13–24 od 268 i link `/asortiman/page/2/?orderby=price-desc`. |
| Kategorija, URL i opis | PASS | `Folija` je koristila `/k/folija/`, prikazala 46 proizvoda i ispravan archive naslov i opis. |
| Rapid search / stale response | PASS | Brzi niz nepostojeći pojam → `agrostrec` završio je sa dva rezultata, bez zaglavljenog busy stanja ili notice-a. |
| Browser Back/Forward | PARTIAL | Preview URL zaštita je potvrđena, ali zaseban kompletan Back/Forward scenario nije zabeležen kao izvršen. |
| Simple product | PASS | Product Purchase za proizvod ID 212 prikazao je jednu stock poruku i nativnu add-to-cart formu. |
| Variable product | PASS | Proizvod ID 214 učitao je nativni variation lifecycle; izbor 6.4 m prikazao je `1250 in stock`. |
| Simple add-to-cart | PASS | Količina proizvoda Adriatica porasla je sa 1 na 2 i rezultat je proveren. |
| Variable add-to-cart | PASS | Izabrana varijacija 6.4 m uspešno je dodata u korpu. |
| Cart stanje posle QA | PASS | Korpa je vraćena na početne dve stavke: Adriatica ×1 i Časa ×1. |
| Grouped/external i ostali product tipovi | BLOCKED | Nisu zabeleženi kao izvršeni na Veltom Stage A sajtu. |
| Mobile drawer, tastatura i fokus | PASS | Na 390×844 potvrđeni su mobile režim, vidljiv toggle, modalni dialog, početni fokus na Close, zatvaranje Escape tasterom i povratak fokusa. Viewport je vraćen. |
| 320 px, zoom, screen reader, axe | BLOCKED | Nisu zabeleženi kao izvršeni u ovom run-u. |
| Browser console | PASS | U proveravanom RC6 preview toku nije bilo `warn` ili `error` zapisa. |
| WordPress Plugin Check | PASS | RC6 je prošao General, Plugin Repo, Security, Performance i Accessibility kategorije sa uključenim Error/Warning nivoima: `Checks complete. No errors found.` |
| Adversarial security matrica | BLOCKED | Descriptor tamper, size/bounds i ostali negativni runtime slučajevi nisu izvršeni kroz Stage A UI run. |
| Performance profil | BLOCKED | Nisu prikupljeni timing uzorci, query/memory podaci, Lighthouse niti concurrency rezultat. |
| RC8 lokalni package build | PASS | Deterministički RC8 ZIP je izgrađen i hashovan; ovo zatvara build korak, ne Veltom install ili browser acceptance. |
| RC8 testing recovery gate | BLOCKED | Nisu sačuvani/zabeleženi svež site snapshot i Elementor template export potrebni pre candidate install-a. |
| RC8 upload, aktivacija i quick regression | BLOCKED | Nisu započeti zbog neispunjenog recovery gate-a; nema RC8 Veltom Plugin Check, preview, real archive ili Back/Forward dokaza. |

## Recovery evidencija

Kanonski recovery folder:

`D:\Aomark Development\Aomark Software\Backups\M7-Aomark-for-WooCommerce`

| Artefakt | Vrednost |
|---|---|
| Baseline commit | `ebbbbbf2906389bb5b364d4dadd601840e9192cd` |
| Annotated tag | `veltom-baseline-1.0.17` |
| Baseline source ZIP | `veltom-catalog-widgets-1.0.17-baseline-20260729.zip` |
| Baseline ZIP SHA-256 | `02B85A11A8AC15EEEC219865A138472814C314249D036FFD2DC1C62D7EA1A8E9` |
| Baseline Git bundle | `aomark-for-woocommerce-git-baseline-20260729.bundle` |
| Baseline bundle SHA-256 | `4317BCE7C1FFC8FC327E7847754702DB9D5B7DBE354D81031ABDE58C49F9B8D3` |
| RC8 runtime/test commit | `306490431fc2a6528c0bbd2efb65520644d5b354` |
| RC8 QA/spec commit | `383ce5f9729c1bf27bb925a67192f458d7a3f8c3` |
| Post-RC8 Git bundle | `aomark-for-woocommerce-git-rc8-20260729.bundle`, 162552 B |
| Post-RC8 bundle SHA-256 | `FCA6225FC43443EA2A63C979AAB114DA06883E237CC8FBC0B6D12121E8493338`; verify PASS |
| RC6 candidate ZIP SHA-256 | `6747B5469642F2404BC49C35037F67C4F3141F9880182C44C5148075141153BF` |
| Aktuelni lokalni RC8 ZIP SHA-256 | `9529D0E7BD443226388BF42A97AC0A1F7F8FC920F4FE89E8B018A6E596E65719` |
| Svež Veltom site snapshot za RC8 test | Nedostaje / nije zabeležen |
| Elementor template export za RC8 test | Nedostaje / nije zabeležen |

Baseline ZIP, raspakovani snapshot, Git commit/tag i bundle postoje, a bundle
je ranije prošao `git bundle verify`. Oni štite izvorni plugin baseline, ali
nisu zamena za restore point živog QA sajta i export konkretnog Elementor
dokumenta. Svež host/site snapshot, Elementor template export sa relevantnim
display conditions i imenovani rollback operator nisu zabeleženi; zato
testing recovery gate za RC8 nije ispunjen.

## Ograničenja

- Rezultat važi za RC6 i opisane tokove na postojećem Veltom QA sajtu.
- Stari Veltom plugin i Product Sync nisu uklanjani ili menjani.
- RC8 nije uploadovan ili testiran na Veltom QA sajtu zbog neispunjenog
  testing recovery gate-a.
- Nisu sprovedeni performance, concurrency, kompletan accessibility ili
  adversarial security sign-off.
- Nije izvršen production deploy niti ga ovaj dokument odobrava.
- Owner assertion iz [`../OWNERSHIP.md`](../OWNERSHIP.md) zatvara baseline
  ownership/relicensing pitanje. Immutable Veltom baseline ostaje
  recovery/provenance istorija, ali nije legalni blocker.
- Public release ostaje HOLD do preostalih tehničkih QA gateova i zasebnog
  odobrenja tačnog release kandidata.

## Sledeći gate-ovi

1. Sačuvati i zabeležiti svež Veltom QA site snapshot/restore point.
2. Exportovati QA Elementor dokument/template i relevantne display conditions
   i imenovati rollback operatora.
3. Posle ispunjenog recovery gate-a ponovo potvrditi zabeleženi RC8 ZIP
   SHA-256 i instalirati upravo taj paket na Veltom QA.
4. Ponoviti Plugin Check nad tačnim RC8 paketom.
5. Ponoviti embedded Elementor preview proveru: URL sa nonce-om mora ostati
   nepromenjen i nijedan embedded katalog ne sme postati history owner.
6. Ponoviti real shop/category AJAX URL, deep-link i Back/Forward smoke, kao
   i simple/variable/cart lifecycle.
7. Nastaviti odvojeni neutralni QA; bez njega nema M7-03 release sign-off-a.
