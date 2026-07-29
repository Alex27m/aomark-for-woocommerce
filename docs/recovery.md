# Veltom 1.0.17 baseline i recovery

Datum zaštite: 2026-07-29
Baseline: Veltom Catalog Widgets 1.0.17
Namena: nepromenljiv source/recovery oslonac pre M7-03 univerzalizacije

## Owner assertion i status baseline-a

Vlasnik je 2026-07-29 eksplicitno potvrdio da je Veltom baseline njegov
originalni plugin, besplatno izrađen za Veltom, i da Aomark Digital LLC ima
pravo da ga menja, relicencira i objavi kao Aomark plugin. Precizan zapis i
granice te izjave su u [`OWNERSHIP.md`](OWNERSHIP.md).

Baseline commit, tag, ZIP, snapshot i bundle ostaju nepromenljiva
recovery/provenance istorija. Oni više nisu legalni ownership/relicensing
blocker za Aomark for WooCommerce. Ovaj status ne ukida tehničke QA gateove,
third-party/assets provere, uklanjanje client-specific release materijala niti
zasebno odobrenje tačnog javnog release kandidata.

## 1. Kanonski Git oslonci

| Stavka | Vrednost |
|---|---|
| Baseline commit | `ebbbbbf2906389bb5b364d4dadd601840e9192cd` |
| Commit subject | `chore: preserve Veltom 1.0.17 baseline` |
| Commit vreme | `2026-07-29T06:35:00+02:00` |
| Baseline tag | `veltom-baseline-1.0.17` |
| Tag tip | annotated, nije GPG-potpisan |
| Tag object | `4a24277a0df31df00cfdf4172cf84eea6cd52f20` |
| Peeled tag commit | `ebbbbbf2906389bb5b364d4dadd601840e9192cd` |
| Razvojna grana | `feature/m7-03-universal-aomark-woocommerce` |
| Baseline `main` | `ebbbbbf2906389bb5b364d4dadd601840e9192cd` |

Tag poruka je:

```text
Immutable Veltom Catalog Widgets 1.0.17 baseline
```

## 2. Offline recovery artefakti

Kanonski backup folder:

```text
D:\Aomark Development\Aomark Software\Backups\M7-Aomark-for-WooCommerce
```

| Artefakt | Bajtovi | SHA-256 |
|---|---:|---|
| `veltom-catalog-widgets-1.0.17-baseline-20260729.zip` | 30,223 | `02B85A11A8AC15EEEC219865A138472814C314249D036FFD2DC1C62D7EA1A8E9` |
| `aomark-for-woocommerce-git-baseline-20260729.bundle` | 30,267 | `4317BCE7C1FFC8FC327E7847754702DB9D5B7DBE354D81031ABDE58C49F9B8D3` |

Bundle je 2026-07-29 prošao `git bundle verify`, beleži kompletan history i
sadrži:

```text
ebbbbbf2906389bb5b364d4dadd601840e9192cd refs/heads/feature/m7-03-universal-aomark-woocommerce
ebbbbbf2906389bb5b364d4dadd601840e9192cd refs/heads/main
4a24277a0df31df00cfdf4172cf84eea6cd52f20 refs/tags/veltom-baseline-1.0.17
ebbbbbf2906389bb5b364d4dadd601840e9192cd HEAD
```

ZIP je source recovery arhiva sa devet fajlova na rootu arhive. Nema wrapper
folder `veltom-catalog-widgets/`. Zato se ZIP ne uploaduje naslepo kroz
WordPress Plugin Installer. Za WordPress restore mora se prvo proveriti hash,
raspakovati u disposable folder, staviti sadržaj u jedan
`veltom-catalog-widgets/` wrapper i tek onda napraviti install ZIP.

Pored ZIP-a postoji i raspakovani snapshot:

```text
D:\Aomark Development\Aomark Software\Backups\M7-Aomark-for-WooCommerce\veltom-catalog-widgets-1.0.17-baseline-20260729
```

Svih devet snapshot fajlova je 2026-07-29 byte-identical sa baseline checkoutom.

### 2.1 RC8 razvojni checkpoint

Posle RC8 implementacije i neutralne kvalifikacije napravljen je dodatni
recovery checkpoint. On ne menja niti zamenjuje gornji immutable Veltom
baseline.

| Stavka | Vrednost |
|---|---|
| RC8 runtime/test commit | `306490431fc2a6528c0bbd2efb65520644d5b354` |
| RC8 QA/spec commit | `383ce5f9729c1bf27bb925a67192f458d7a3f8c3` |
| Kandidat ZIP | `dist/aomark-for-woocommerce.zip` |
| ZIP bajtovi | 279,347 |
| ZIP SHA-256 | `9529D0E7BD443226388BF42A97AC0A1F7F8FC920F4FE89E8B018A6E596E65719` |
| Deterministički build | PASS, dva uzastopna builda imaju isti broj bajtova i SHA-256 |
| RC8 Git bundle | `aomark-for-woocommerce-git-rc8-20260729.bundle` |
| Bundle bajtovi | 162,552 |
| Bundle SHA-256 | `FCA6225FC43443EA2A63C979AAB114DA06883E237CC8FBC0B6D12121E8493338` |
| Bundle verify | PASS, complete history |

RC8 bundle sadrži:

```text
383ce5f9729c1bf27bb925a67192f458d7a3f8c3 refs/heads/feature/m7-03-universal-aomark-woocommerce
ebbbbbf2906389bb5b364d4dadd601840e9192cd refs/heads/main
4a24277a0df31df00cfdf4172cf84eea6cd52f20 refs/tags/veltom-baseline-1.0.17
383ce5f9729c1bf27bb925a67192f458d7a3f8c3 HEAD
```

Bundle obuhvata sav RC8 runtime/test kod i QA/spec evidence kroz
`383ce5f`. Ovaj manifest-only zapis njegovog hash-a namerno dolazi posle
bundle-a i zato nije deo tog bundle HEAD-a; time se izbegava nerešiva
self-hash rekurzija. Za proveru:

```powershell
$rc8Bundle = "D:\Aomark Development\Aomark Software\Backups\M7-Aomark-for-WooCommerce\aomark-for-woocommerce-git-rc8-20260729.bundle"
Get-FileHash -Algorithm SHA256 -LiteralPath $rc8Bundle
git bundle verify $rc8Bundle
git bundle list-heads $rc8Bundle
```

### 2.2 `1.0.0` WordPress.org submission checkpoint

Posle finalnih metadata, current/minimum exact-ZIP i WordPress.org package
provera napravljen je zaseban submission recovery checkpoint. On ne zamenjuje
Veltom baseline ni RC8 bundle.

| Stavka | Vrednost |
|---|---|
| Qualification/source commit | `57e457fe9ba4381363b29cf2e72ea756503706bd` |
| Kandidat ZIP | `dist/aomark-for-woocommerce.zip` |
| ZIP bajtovi | 275.575 |
| ZIP SHA-256 | `F8B6AEC898375F977523DCBE390E8D5FC20F35D2E5D93E7925229C98F0C73A75` |
| Package fajlovi | 12, jedan `aomark-for-woocommerce/` wrapper |
| Deterministički build | PASS, dva uzastopna builda imaju isti broj bajtova i SHA-256 |
| Current exact-ZIP QA | PASS |
| Declared-minimum exact-ZIP QA | PASS |
| Plugin Check | PASS, sve kategorije i Error/Warning: `Checks complete. No errors found.` |
| Readme validator | PASS, bez error-a i warning-a |
| Git bundle | `aomark-for-woocommerce-git-1.0.0-submission-20260729.bundle` |
| Bundle bajtovi | 174.858 |
| Bundle SHA-256 | `C679CD3AF5F720A5B4CDA480043C88474C5702BEC31E762CB4ECCBBFC815D8DC` |
| Bundle verify | PASS, complete history |
| Git remote/public push | Nema remote-a; nije pushovano |
| Release tag | Nije napravljen dok public-release HOLD ostaje otvoren |

Bundle sadrži:

```text
57e457fe9ba4381363b29cf2e72ea756503706bd refs/heads/feature/m7-03-universal-aomark-woocommerce
ebbbbbf2906389bb5b364d4dadd601840e9192cd refs/heads/main
4a24277a0df31df00cfdf4172cf84eea6cd52f20 refs/tags/veltom-baseline-1.0.17
```

Za proveru:

```powershell
$submissionBundle = "D:\Aomark Development\Aomark Software\Backups\M7-Aomark-for-WooCommerce\aomark-for-woocommerce-git-1.0.0-submission-20260729.bundle"
Get-FileHash -Algorithm SHA256 -LiteralPath $submissionBundle
git bundle verify $submissionBundle
git bundle list-heads $submissionBundle
```

Ovaj manifest-only zapis je commitovan posle kreiranja bundle-a i zato nije
deo njegovog HEAD-a; time se izbegava self-hash rekurzija. Bundle sadrži sav
`1.0.0` runtime, package tooling, QA blueprint i submission handoff dokaz kroz
qualification commit iz tabele.

## 3. Source manifest

| Fajl | Bajtovi | SHA-256 |
|---|---:|---|
| `assets/css/catalog.css` | 14,528 | `0B4A4945265CC91F1A97B173547E75F7B98C5C2EC61AF4F28CDA2B3AE62E1758` |
| `assets/js/catalog.js` | 24,985 | `FFD7732E76ABDB6047653003A1DF6225E61EEE0479C16AA22AE986425FF3012C` |
| `includes/class-ajax.php` | 28,217 | `C9AE261233DA5C2D4DD4B50B2112177929DBB6AF8CA299F07D984152D561175D` |
| `includes/class-cart-shortcodes.php` | 4,810 | `81AA10B3AEE7AE7D251C6C8885C683467648DDCBAC60C359A58E4F94952509CF` |
| `includes/class-elementor-widget-cart-button.php` | 17,559 | `0D7BE5EA3F0C36995B7CBC7075DCA360124CBBAF0D52E20AB9EE825D90925A39` |
| `includes/class-elementor-widget-product-archive.php` | 44,825 | `455086D0A0489B986991D728011CA54AF3176C1E3B2DF9CA173D110FCCBE04DC` |
| `includes/class-plugin.php` | 4,761 | `FBAF70FE92B7FC6A618A9F4953121DEE03645538A5513D3175B73FAFFFB02CFC` |
| `README.md` | 2,639 | `94E572780B0B879CFCED818B2C82B4FA1A7D38EA2E1548A5F5ECE607AABC7841` |
| `veltom-catalog-widgets.php` | 728 | `EC2384425FE107D3EB906064D47B9548BAC795F3CC0D380D029B3BB1FC11B6A1` |

## 4. Read-only provera oslonaca

Pokrenuti iz repo foldera:

```powershell
git status --short --branch
git show -s --format="%H%n%aI%n%s" ebbbbbf2906389bb5b364d4dadd601840e9192cd
git show-ref --tags
git rev-parse "veltom-baseline-1.0.17^{}"
git cat-file -p veltom-baseline-1.0.17

$backup = "D:\Aomark Development\Aomark Software\Backups\M7-Aomark-for-WooCommerce"
Get-FileHash -Algorithm SHA256 -LiteralPath `
  "$backup\veltom-catalog-widgets-1.0.17-baseline-20260729.zip"
Get-FileHash -Algorithm SHA256 -LiteralPath `
  "$backup\aomark-for-woocommerce-git-baseline-20260729.bundle"
git bundle verify "$backup\aomark-for-woocommerce-git-baseline-20260729.bundle"
tar -tf "$backup\veltom-catalog-widgets-1.0.17-baseline-20260729.zip"
```

Svako odstupanje SHA-a, peeled tag commit-a, bundle verifikacije ili očekivanog
fajl spiska je STOP. Takav artefakt se ne koristi za rollback.

## 5. Bezbedan Git recovery

Ne koristiti `git reset --hard`, `git checkout -- .` niti brisati trenutni
worktree. Recovery se radi u novom folderu ili worktree-u.

### 5.1 Novi clone iz bundle-a

```powershell
$bundle = "D:\Aomark Development\Aomark Software\Backups\M7-Aomark-for-WooCommerce\aomark-for-woocommerce-git-baseline-20260729.bundle"
$destination = "D:\Aomark Development\Aomark Software\Backups\M7-Aomark-for-WooCommerce\recovered-veltom-1.0.17"

git bundle verify "$bundle"
git clone --branch main "$bundle" "$destination"
git -C "$destination" rev-parse HEAD
git -C "$destination" rev-parse "veltom-baseline-1.0.17^{}"
git -C "$destination" status --short --branch
```

Oba `rev-parse` rezultata moraju biti
`ebbbbbf2906389bb5b364d4dadd601840e9192cd`, a status čist.

### 5.2 Novi recovery worktree iz postojećeg repoa

Ovo se radi samo kada je target folder nov i izričito proveren:

```powershell
git worktree add --detach `
  "D:\Aomark Development\Aomark Software\Backups\M7-Aomark-for-WooCommerce\worktree-veltom-1.0.17" `
  "veltom-baseline-1.0.17^{}"
```

Ne koristiti postojeći aktivni M7 folder kao worktree target.

## 6. Source recovery iz ZIP-a

ZIP je poslednji source fallback kada Git checkout/bundle nije dostupan:

1. proveriti tačan ZIP SHA-256;
2. raspakovati u novi disposable folder;
3. proveriti svih devet per-file SHA vrednosti iz ovog dokumenta;
4. nikada ne prepisivati aktivni repo ili WordPress plugin folder;
5. za WordPress napraviti wrapper folder `veltom-catalog-widgets`;
6. zipovati wrapper i ponovo zapisati hash install paketa;
7. install paket prvo testirati na disposable/QA WordPress instanci.

Originalni recovery ZIP ostaje nepromenjen. Repackaged install ZIP je izvedeni,
novi artefakt i ne sme preuzeti originalni SHA ili provenance.

## 7. Veltom QA rollback

Pre svakog candidate install-a na Veltom QA moraju postojati:

- verified source/tag/ZIP oslonac iz ovog dokumenta;
- svež site/host snapshot ili potvrđen restore point;
- export aktivnog Elementor archive template-a i njegovih display conditions;
- popis aktivne teme, WordPressa, WooCommerce-a, Elementora i Elementor Pro-a;
- screenshot/HAR osnovnih Veltom tokova;
- candidate ZIP hash i kopija kandidata koji se uklanja;
- imenovan rollback operator.

Rollback sled:

1. zaustaviti dalje candidate izmene;
2. sačuvati failure evidence i candidate ZIP;
3. deaktivirati samo target candidate ako je to bezbedno;
4. instalirati posebno napravljen, verified wrapper ZIP baseline-a;
5. aktivirati baseline 1.0.17;
6. po potrebi vratiti Elementor template export/display conditions;
7. očistiti samo bezbedne site/page cache-eve, ne WooCommerce podatke;
8. proveriti plugin verziju i osnovni katalog;
9. pokrenuti minimalni smoke ispod;
10. zabeležiti vreme, operatora, rezultat i preostali incident.

Minimalni rollback smoke:

- archive početni render;
- category filter;
- search;
- sort;
- pagination;
- realan product link;
- simple add-to-cart;
- variable/options link;
- cart count/link;
- category/shop description;
- browser reload i Back.

Ako rollback zahteva DB, Elementor dokument ili druge promene izvan unapred
snimljenog restore plana, STOP i tražiti odluku vlasnika.

## 8. Šta recovery ne dozvoljava

- Nema direktnog production rollback/install-a.
- Nema prepisivanja aktivnog worktree-a.
- Nema brisanja Git istorije, tagova ili backup artefakata.
- Nema menjanja baseline ZIP-a ili bundle-a pod istim imenom.
- Nema prikazivanja izvedenog/repacked ZIP-a kao byte-identical originala.
- Nema automatskog Elementor document rewrite-a.
- Nema brisanja proizvoda, termina, porudžbina, cart/session ili Woo podataka.

## 9. Retention

Baseline commit, annotated tag, source ZIP, raspakovani snapshot, bundle i ovaj
manifest čuvaju se najmanje do:

1. završenog M7-03 neutralnog QA;
2. finalnog Aomark release taga i verified ZIP-a;
3. isteka dogovorenog rollback retention perioda.

Njihovo kasnije uklanjanje je zasebna, eksplicitna odluka.
