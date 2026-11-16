# Original User Request

## Initial Request — 2026-11-15T20:42:39Z

Úprava stávající Laravel aplikace pro správu šipkových turnajů v rámci průzkumu/experimentu: přejmenování brandingu na „MILEVSKÁ LIGA“ a zajištění volného přístupu na veřejnou část webu i pro přihlášeného administrátora s obousměrnou navigací.

Working directory: c:\xampp\htdocs\resulto
Integrity mode: development

## Requirements

### R1. Změna názvu a brandingu aplikace
- Přejmenovat aplikaci z „RESULTO DARTS“ (případně „Resulto“) na „MILEVSKÁ LIGA“ (nebo „Milevská liga“ podle kontextu).
- Aktualizovat název v hlavním navigačním panelu (vlevo nahoře vedle loga), v `<title>` tagu všech Blade šablon, v konfiguračním souboru `config/app.php` (`APP_NAME` v `.env`) a na všech ostatních místech, kde se původní název zobrazuje.
- Změna se týká textových názvů a konfigurace; stávající grafické soubory loga se nemění.

### R2. Volný přístup na veřejnou (public) část i pro přihlášeného admina
- Zkontrolovat routy v `routes/web.php` a příslušné middleware (např. `guest` nebo přesměrování v `RedirectIfAuthenticated` / `AuthenticatedSessionController`), které brání přihlášenému administrátorovi zobrazit veřejnou část webu (např. hlavní přehled turnaje `/`, archiv turnajů, žebříček, Live arénu – ekvivalent veřejného Vercel frontendu).
- Zajistit, aby přihlášený uživatel (admin) nebyl automaticky přesměrován do admin panelu při návštěvě veřejných rout. Veřejná část musí zůstat plně přístupná pro všechny uživatele (hosty i přihlášené adminy) jako read-only pohled pro diváky.
- Pokud je uživatel přihlášen jako admin, zachovat v pravém horním rohu navigační lišty tlačítko/odkaz pro rychlý přechod do administrace (např. „Admin“ nebo „Administrace“) a v administraci naopak přidat odkaz „Zpět na veřejný web“ / „Zobrazit web“, aby se mezi oběma pohledy dalo plynule přepínat bez nutnosti odhlašování.

## Acceptance Criteria

### Branding
- [ ] Všechny textové výskyty „RESULTO DARTS“ a „Resulto“ v navigaci (vedle loga), v `<title>` Blade šablon, v `config/app.php` a v `.env` jsou nahrazeny variantami „MILEVSKÁ LIGA“ nebo „Milevská liga“ podle kontextu.
- [ ] Grafické soubory loga zůstaly zachovány.

### Veřejný přístup a autentizace
- [ ] Přihlášený administrátor může přímo načíst veřejné routy (včetně `/`, archivu turnajů, žebříčku a Live arény) a zůstává na nich bez přesměrování do administrace.
- [ ] Nepřihlášený uživatel (host) má nadále plný přístup na veřejné routy v read-only režimu.

### Obousměrná navigace
- [ ] Na veřejných stránkách je pro přihlášeného administrátora v pravém horním rohu navigace zobrazen odkaz do administrace („Admin“ / „Administrace“).
- [ ] V administraci je zobrazen odkaz „Zpět na veřejný web“ / „Zobrazit web“, který vede na veřejnou část webu.
- [ ] Přepínání mezi veřejnou částí a administrací funguje v obou směrech bez nutnosti odhlašování.

## Verification Resources
- Využít stávající automatizované testy v projektu (např. PHPUnit/Pest) a ověřit chování rout a Blade šablon přes testy a HTTP požadavky.


## Follow-up — 2026-11-15T21:54:32Z

Úprava vizuálního stylu a identity aplikace v rámci průzkumu/experimentu: změna hlavní barvy na červenou ve veřejné části (public) i v administraci (admin) a nahrazení hlavní profilové fotky / loga aplikace za přiložený obrázek.

Working directory: c:\xampp\htdocs\resulto
Integrity mode: development

Přiložený obrázek:
C:/Users/matty/.gemini/antigravity/brain/5c7198fa-4a95-46e3-8c06-710e8d39ecaf/.user_uploaded/media_1794778281276_cbc494bf.jpg

## Requirements

### R1. Nastavení hlavní barvy na červenou
- Nastavit hlavní akcentovou / brandovou barvu aplikace na červenou jak ve veřejné složce (public část), tak v administraci (admin část).
- Zvolit moderní a vizuálně čistý odstín červené, který ladí s červenými prvky v přiloženém obrázku loga.
- Změna se týká hlavních prvků (navigace, tlačítka, aktivní odkazy, zvýraznění a související UI komponenty), kde byla dosud použita původní hlavní barva.

### R2. Aktualizace hlavní profilové fotky / loga aplikace
- Nahradit stávající hlavní profilovou fotku / logo aplikace dodaným grafickým souborem (`C:/Users/matty/.gemini/antigravity/brain/5c7198fa-4a95-46e3-8c06-710e8d39ecaf/.user_uploaded/media_1794778281276_cbc494bf.jpg`).
- Nový obrázek nasadit na všech místech v public i admin části, kde je stávající hlavní profilová fotka nebo logo používáno (např. v záhlaví, profilových kartách, navigaci).
- Zachovat správný poměr stran, zobrazení a responsivitu bez deformace obrazu.

## Acceptance Criteria

### Vizuální styl a barva
- [ ] Hlavní barva v celé veřejné části (public) je změněna na červenou (odstín ladící s logem).
- [ ] Hlavní barva v administraci (admin) je změněna na červenou konzistentně s veřejnou částí.
- [ ] Tlačítka, aktivní prvky, odkazy a klíčové akcenty používají nový červený odstín namísto původní barvy.

### Profilová fotka a logo
- [ ] Dodaný obrázek je nakopírován do projektu a zaveden na všech místech, kde se v public i admin sekci zobrazuje hlavní profilová fotka / logo.
- [ ] Původní hlavní profilová fotka / logo je kompletně nahrazena novým vizuálem.
- [ ] Obrázek se zobrazuje korektně, bez zkreslení nebo chybějících souborů (404).

## Verification Resources
- Tým provede revizi změn v souborech stylů, šablonách a ověří vizuální zobrazení a dostupnost assetů v public i admin rozhraní.
