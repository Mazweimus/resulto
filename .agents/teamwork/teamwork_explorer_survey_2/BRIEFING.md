# BRIEFING — 2026-11-15T21:52:00Z

## Mission
Investigate routes, middleware, and redirection logic for public vs admin access to ensure authenticated admins can view public pages read-only without redirection.

## 🔒 My Identity
- Archetype: Explorer
- Roles: Survey: Public Access & Auth Middleware
- Working directory: c:\xampp\htdocs\resulto
- State folder: c:\xampp\htdocs\resulto\.agents\teamwork\teamwork_explorer_survey_2\
- Original parent: 0bb12dc2-3ac2-4e01-a282-0362b2238c36
- Milestone: Survey & Investigation

## 🔒 Key Constraints
- Read-only investigation — do NOT implement
- Analyze routes/web.php and any other route files
- Map all public routes vs admin/protected routes
- Investigate middleware, RedirectIfAuthenticated, controllers
- Identify what prevents authenticated admin from staying on public routes in read-only mode
- Verify that guests retain full access to public pages
- Document affected files, route definitions, middleware configurations, recommended fixes

## Current Parent
- Conversation ID: 0bb12dc2-3ac2-4e01-a282-0362b2238c36
- Updated: 2026-11-15T20:45:00Z

## Investigation State
- **Explored paths**: `routes/web.php`, `bootstrap/app.php`, `app/Http/Middleware/RedirectAuthenticatedToAdmin.php`, `app/Http/Controllers/AuthController.php`, `app/Http/Controllers/Public/PublicTournamentController.php`, `app/Http/Controllers/Public/PublicLeaderboardController.php`, `resources/views/public/layouts/app.blade.php`, `resources/views/layouts/app.blade.php`, `tests/Feature/PublicAndAdminWorkflowTest.php`, `tests/Feature/DartsTournamentTest.php`.
- **Key findings**:
  1. All 5 public routes (`/`, `/turnaj/{id}`, `/turnaje`, `/zebricek`, `/zebricky`) are wrapped in `Route::middleware('redirect.admin')` in `routes/web.php:20`.
  2. Middleware `redirect.admin` is defined as `\App\Http\Middleware\RedirectAuthenticatedToAdmin` which issues `redirect()->route('admin.dashboard')` whenever `Auth::check()` is true.
  3. Controllers `PublicTournamentController` and `PublicLeaderboardController` are clean and strictly read-only; they do not perform any redirection or auth checks.
  4. Guest users have unrestricted read-only access to all public routes and will continue to have full access when `redirect.admin` is removed.
  5. `PublicAndAdminWorkflowTest::test_authenticated_admin_is_redirected_from_public_pages_to_admin_dashboard` currently asserts the redirect and must be updated to assert status 200 without redirection.
  6. In `resources/views/public/layouts/app.blade.php:327`, the "Admin" button unconditionally points to `route('login')`, which must be updated with `@auth` to point to `route('admin.dashboard')`.
  7. In `resources/views/layouts/app.blade.php:138`, a "Zpět na veřejný web" link pointing to `url('/')` should be added to provide seamless bidirectional navigation.
- **Unexplored areas**: None. Public access and auth middleware analysis is complete.

## Key Decisions Made
- Confirmed removal of `redirect.admin` middleware from public routes in `routes/web.php` as primary fix.
- Documented secondary cleanup in `bootstrap/app.php` and `RedirectAuthenticatedToAdmin.php`.
- Identified necessary test updates in `PublicAndAdminWorkflowTest.php`.

## Artifact Index
- DISPATCH.md — Received messages
- BRIEFING.md — Working memory
- progress.md — Liveness heartbeat
- handoff.md — 5-component handoff report
