# Project: Milevská liga Rebrand & Public Access Navigation

## Architecture
- **Framework**: Laravel 12.0 (PHP 8.2+) with Blade templating, SQLite in-memory test database, and PHPUnit 11.
- **Application Structure**:
  - **Public Interface (Read-Only)**: Vercel monochrome design system (`resources/views/public/layouts/app.blade.php`, `resources/views/public/tournament.blade.php`, `resources/views/public/list.blade.php`, `resources/views/public/leaderboard.blade.php`).
  - **Admin Interface (Protected)**: Purple Admin dashboard (`resources/views/layouts/app.blade.php`, `resources/views/components/sidebar.blade.php`, `resources/views/tournaments/*`, `resources/views/players/*`, `resources/views/leaderboard/*`).
  - **Authentication**: Session-based auth (`app/Http/Controllers/AuthController.php`, `app/Models/User.php`). Any authenticated user has admin access.
  - **Routing**: `routes/web.php` with public routes, protected `/admin/*` routes, and auth routes (`/login`, `/register`, `/logout`).

## Feature Inventory
| # | Feature | Description | Milestone | Source |
|---|---------|-------------|-----------|--------|
| F1 | Branding & App Name Rebranding | Rename all text occurrences of "RESULTO DARTS" and "Resulto" to "MILEVSKÁ LIGA" (uppercase in headers/navbars/modals) and "Milevská liga" / "Milevské ligy" (config, titles, footers, prose) across `.env`, `config/app.php`, Blade views, controllers, and tests. Preserve all graphic logo files intact. | M1 | ORIGINAL_REQUEST §R1, Explorer 1 Report |
| F2 | Public Route Access Unblocking | Remove `redirect.admin` middleware from public routes (`/`, `/turnaj/{tournament}`, `/turnaje`, `/zebricek`, `/zebricky`) in `routes/web.php` and clean up `RedirectAuthenticatedToAdmin` so authenticated admins can view public pages in read-only mode without being redirected. Ensure guests retain full read-only access. | M1 | ORIGINAL_REQUEST §R2, Explorer 2 Report |
| F3 | Bidirectional Navigation Links | In public navbar (`resources/views/public/layouts/app.blade.php`), conditionally display "Administrace" button (linking to `admin.dashboard`) for authenticated admins, and "Admin" button (linking to `login`) for guests. In admin layout (`resources/views/layouts/app.blade.php`), add a prominent "Zpět na veřejný web" link (linking to `url('/')`) in the top navbar and profile dropdown. | M1 | ORIGINAL_REQUEST §R2, Explorer 3 Report |
| F4 | Automated Tests & Verification | Invert test #8 in `tests/Feature/PublicAndAdminWorkflowTest.php` to assert status 200 without redirection; update branding assertions in `DartsTournamentTest` and `PublicAndAdminWorkflowTest`; add test coverage for public access, guest access, bidirectional navigation links, and branding. | M1 | ORIGINAL_REQUEST §Acceptance Criteria, Explorer 2/3 Reports |

## Milestones
| # | Name | Scope | Dependencies | Status |
|---|------|-------|-------------|--------|
| M1 | Rebranding, Public Access & Bidirectional Navigation | F1, F2, F3, F4: Complete branding update, route middleware unblocking, bidirectional navigation links in public and admin layouts, and test suite updates. | none | DONE |

## Code Layout & Modified Files
- **Configuration & Environment**:
  - `.env`
  - `.env.example`
  - `config/app.php`
- **Routing & Middleware**:
  - `routes/web.php`
  - `app/Http/Middleware/RedirectAuthenticatedToAdmin.php`
- **Controllers**:
  - `app/Http/Controllers/AuthController.php`
- **Blade Views (Public)**:
  - `resources/views/public/layouts/app.blade.php`
  - `resources/views/public/leaderboard.blade.php`
  - `resources/views/public/list.blade.php`
- **Blade Views (Admin & Auth)**:
  - `resources/views/layouts/app.blade.php`
  - `resources/views/components/sidebar.blade.php`
  - `resources/views/auth/login.blade.php`
  - `resources/views/auth/register.blade.php`
  - `resources/views/leaderboard/index.blade.php`
  - `resources/views/tournaments/groups/show.blade.php`
- **Test Suites**:
  - `tests/Feature/PublicAndAdminWorkflowTest.php`
  - `tests/Feature/DartsTournamentTest.php`
  - `tests/Feature/ChallengerM1Test.php`
  - `tests/Feature/ChallengerM1BrandingStressTest.php`

## Verification Summary
- Full test suite: **127 passed, 1473 assertions, 0 failures**.
- Reviewer 1: **APPROVE**
- Reviewer 2: **APPROVE**
- Challenger 1: **APPROVE** (9 stress tests, 205 assertions)
- Challenger 2: **APPROVE** (5 stress tests, 102 assertions)
- Forensic Auditor: **CLEAN** (zero integrity violations, genuine implementation)
