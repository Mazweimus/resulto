## 2026-11-15T20:43:31Z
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

Working directory: c:\xampp\htdocs\resulto
State folder: c:\xampp\htdocs\resulto\.agents\teamwork\orchestrator\
Original request path: c:\xampp\htdocs\resulto\.agents\teamwork\ORIGINAL_REQUEST.md
Parent conversation ID: e899b351-bacd-4ed4-a165-1cdad07d310b
