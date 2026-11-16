# Scope: Visual Style & Identity Update (Red Theme & New Logo)

## Architecture
- Laravel application with Blade templates, Tailwind / CSS / JS assets (public frontend and admin panel).
- Assets located in `public/` or `resources/` (CSS, images, icons, logos).

## Feature Inventory
| # | Feature | Description | Milestone | Source |
|---|---------|-------------|-----------|--------|
| 1 | Nastavení hlavní barvy na červenou | Nastavení brandové/akcentové barvy na moderní červenou v public i admin části (navigace, tlačítka, aktivní prvky, odkazy, zvýraznění) | M1 | ORIGINAL_REQUEST §Follow-up R1 |
| 2 | Aktualizace hlavní profilové fotky / loga aplikace | Nahrazení stávajícího loga/profilové fotky za dodaný obrázek (`media_1794778281276_cbc494bf.jpg`) ve všech místech (public i admin) s dodržením poměru stran a responsivity | M1 | ORIGINAL_REQUEST §Follow-up R2 |

## Milestones
| # | Name | Scope | Dependencies | Status |
|---|------|-------|-------------|--------|
| 1 | M1: Visual Redesign & Logo Update | Implement red color palette across public and admin interfaces; replace logo/profile images with supplied image | none | DONE |

## Interface Contracts & Guidelines
- Primary red color shade: `#C91A17` (harmonized directly with the dominant crimson red in the dart flights of the logo image).
- Companion palette: hover `#A81512`, light tint `#FEF2F2`, border `#FECACA`, gradient `linear-gradient(to right, #EF4444, #C91A17)`.
- Image asset source: `C:/Users/matty/.gemini/antigravity/brain/5c7198fa-4a95-46e3-8c06-710e8d39ecaf/.user_uploaded/media_1794778281276_cbc494bf.jpg`.
- Deployed graphic assets:
  - `public/assets/images/milevska-liga-logo.jpg`: 844x706 master image (SHA-256: `626ebe58...`) for landscape headers/navbars.
  - `public/assets/images/logo-milevska-liga-square.png`: 1000x1000 square padded emblem on white canvas for circular avatars (41.55px safety clearance margin, 0 pixels clipped).
  - `public/assets/images/favicon.png`: 64x64 valid PNG.
  - `public/favicon.ico` and `public/assets/images/favicon.ico`: 93,062-byte valid multi-resolution Windows icon.
- Views updated:
  - Public: `resources/views/public/layouts/app.blade.php`, `tournament.blade.php`, `list.blade.php`, `leaderboard.blade.php`.
  - Admin: `resources/views/layouts/app.blade.php`, `components/sidebar.blade.php`, `auth/login.blade.php`, `auth/register.blade.php`, `tournaments/play.blade.php`, `tournaments/show.blade.php`, `tournaments/create.blade.php`, `tournaments/groups/create.blade.php`, `tournaments/groups/show.blade.php`, `main.blade.php`, and `public/assets/css/style.css`.
- Verification outcome: 140 tests pass (1,797 assertions, 0 failures), Vite build 0 errors, 100% clean audit verdict.
