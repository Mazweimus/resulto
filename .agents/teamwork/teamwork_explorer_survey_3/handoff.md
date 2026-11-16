# Survey Report: Navigation & Test Infrastructure

**Agent**: Explorer 3 (Survey: Navigation & Test Infrastructure)  
**State Folder**: `c:\xampp\htdocs\resulto\.agents\teamwork\teamwork_explorer_survey_3\`  
**Date**: 2026-11-15T20:53:00Z  

---

## 1. Observation

### 1.1 Public Navigation Bar & Header Templates
- **Template location**: `resources/views/public/layouts/app.blade.php`.
- **Page templates extending public layout**:
  - `resources/views/public/tournament.blade.php` (line 1: `@extends('public.layouts.app')`)
  - `resources/views/public/list.blade.php` (line 1: `@extends('public.layouts.app')`)
  - `resources/views/public/leaderboard.blade.php` (line 1: `@extends('public.layouts.app')`)
- **Top navigation bar markup** in `resources/views/public/layouts/app.blade.php` (lines 292–347):
  ```blade
  <!-- Vercel Top Navigation Bar -->
  <header class="vercel-navbar">
      <div class="container-fluid" style="max-width: 1160px; padding: 0 20px;">
          <div class="d-flex justify-content-between align-items-center">
              <!-- Brand / Logo -->
              <div class="d-flex align-items-center gap-3">
                  <a href="{{ url('/') }}" class="d-flex align-items-center gap-2 text-decoration-none text-dark">
                      <!-- Geometric Dart / Triangle Logo in Vercel Monochrome -->
                      <svg width="22" height="22" viewBox="0 0 75 65" fill="#000000">
                          <path d="M37.5 0L75 65H0L37.5 0Z"/>
                      </svg>
                      <span class="fw-bold tracking-tight" style="font-size: 0.95rem; letter-spacing: -0.03em;">RESULTO<span class="text-secondary fw-normal"> DARTS</span></span>
                  </a>

                  <!-- Navigation Links -->
                  <nav class="d-none d-md-flex align-items-center gap-1 ms-3 ps-3 border-start" style="border-color: var(--border-color) !important;">
                      <a href="{{ url('/') }}" class="vercel-nav-link {{ request()->is('/') || request()->is('turnaj*') ? 'active' : '' }}">
                          Aktuální turnaj
                      </a>
                      <a href="{{ route('public.tournaments.list') }}" class="vercel-nav-link {{ request()->is('turnaje') ? 'active' : '' }}">
                          Archiv turnajů
                      </a>
                      <a href="{{ route('public.leaderboard') }}" class="vercel-nav-link {{ request()->is('zebricek*') ? 'active' : '' }}">
                          Žebříček
                      </a>
                  </nav>
              </div>

              <!-- Right Side Actions -->
              <div class="d-flex align-items-center gap-2">
                  <span class="vercel-badge vercel-badge-live d-none d-sm-inline-flex">
                      <span class="live-dot"></span>
                      <span>LIVE ARÉNA</span>
                  </span>

                  <a href="{{ route('login') }}" class="vercel-btn-outline" style="padding: 6px 12px; font-size: 0.8125rem;">
                      <i class="mdi mdi-lock-outline"></i>
                      <span>Admin</span>
                  </a>
              </div>
          </div>

          <!-- Mobile Navigation -->
          <div class="d-flex d-md-none gap-2 mt-2 pt-2 border-top" style="border-color: var(--border-color) !important;">
              <a href="{{ url('/') }}" class="vercel-nav-link flex-fill text-center {{ request()->is('/') || request()->is('turnaj*') ? 'active' : '' }}">
                  Turnaj
              </a>
              <a href="{{ route('public.tournaments.list') }}" class="vercel-nav-link flex-fill text-center {{ request()->is('turnaje') ? 'active' : '' }}">
                  Archiv
              </a>
              <a href="{{ route('public.leaderboard') }}" class="vercel-nav-link flex-fill text-center {{ request()->is('zebricek*') ? 'active' : '' }}">
                  Žebříček
              </a>
          </div>
      </div>
  </header>
  ```
- **Observations on Public Navigation**:
  - The right-hand action currently unconditionally points to `route('login')` (lines 327–330):
    ```blade
    <a href="{{ route('login') }}" class="vercel-btn-outline" style="padding: 6px 12px; font-size: 0.8125rem;">
        <i class="mdi mdi-lock-outline"></i>
        <span>Admin</span>
    </a>
    ```
  - There is no `@auth` / `@guest` conditional rendering in `resources/views/public/layouts/app.blade.php`.
  - Brand header currently has `RESULTO` with `<span class="text-secondary fw-normal"> DARTS</span>` (line 303).
  - Title tag (line 7): `<title>@yield('title', 'Šipkový turnaj') — Resulto Darts</title>`.
  - Footer (line 359): `<strong>Resulto Darts Tournament</strong> &bull; Veřejné zobrazení live výsledků a žebříčku`.

### 1.2 Authentication System & Role Checks
- **User Model**: `app/Models/User.php`.
  - Standard Eloquent user (`id`, `name`, `email`, `password`, `remember_token`, timestamps).
  - No role, permissions, or `is_admin` column exists in the database migrations (`database/migrations/0001_01_01_000000_create_users_table.php`).
- **Route protection**:
  - In `routes/web.php` (line 33):
    `Route::prefix('admin')->middleware('auth')->name('admin.')->group(function () { ... });`
  - In this application, any authenticated user (`auth()->check()` or `@auth`) is treated as an administrator with full access to `/admin/*`.
- **Existing redirect middleware**:
  - `app/Http/Middleware/RedirectAuthenticatedToAdmin.php` (lines 19–26):
    ```php
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        return $next($request);
    }
    ```
  - In `bootstrap/app.php` (line 15):
    `'redirect.admin' => \App\Http\Middleware\RedirectAuthenticatedToAdmin::class`
  - In `routes/web.php` (lines 20–26):
    ```php
    Route::middleware('redirect.admin')->group(function () {
        Route::get('/', [PublicTournamentController::class, 'index'])->name('home');
        Route::get('/turnaj/{tournament}', [PublicTournamentController::class, 'show'])->name('public.tournament.show');
        Route::get('/turnaje', [PublicTournamentController::class, 'list'])->name('public.tournaments.list');
        Route::get('/zebricek', [PublicLeaderboardController::class, 'index'])->name('public.leaderboard');
        Route::get('/zebricky', [PublicLeaderboardController::class, 'index'])->name('public.zebricky');
    });
    ```
  - This middleware group is the sole mechanism that was blocking logged-in administrators from viewing public routes (`/`, `/turnaj/*`, `/turnaje`, `/zebricek`, `/zebricky`).

### 1.3 Admin Panel Layout & Navigation
- **Template location**: `resources/views/layouts/app.blade.php`.
- **Sidebar component**: `resources/views/components/sidebar.blade.php`, included via `<x-sidebar />` at line 197 of `resources/views/layouts/app.blade.php`.
- **Admin Top Navbar structure** (`resources/views/layouts/app.blade.php`, lines 118–192):
  - Brand Logo (lines 120–127):
    ```blade
    <a class="navbar-brand brand-logo d-flex align-items-center text-decoration-none" href="{{ url('/') }}">
        <i class="mdi mdi-bullseye-arrow text-primary me-2 fs-3"></i>
        <span class="fs-4 fw-bold" style="background: linear-gradient(to right, #da8cff, #9a55ff); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">RESULTO</span>
    </a>
    ```
  - Navbar menu wrapper (lines 128–191):
    Contains toggler, tournament manager badge, and `ul.navbar-nav.navbar-nav-right`.
  - Right-hand navbar items:
    - User profile dropdown (`#profileDropdown`, lines 140–170): Displays user name (`{{ auth()->check() ? auth()->user()->name : 'Host / Šipkař' }}`), user email, and logout form.
    - Fullscreen button (lines 171–175).
    - Quick logout power button (lines 176–186).
  - Missing element: There is currently **no explicit button or link** labeled "Zpět na veřejný web" / "Zobrazit web" in the top navbar or user dropdown.
- **Sidebar structure** (`resources/views/components/sidebar.blade.php`):
  - Has links to `Live` (`url('/')`) and `Archiv turnajů` (`route('public.tournaments.list')`) in lines 16–29, but without an explicit "Zpět na veřejný web" header or distinction.

### 1.4 Test Infrastructure
- **Framework**: PHPUnit 11.5.50 on Laravel Framework 12.0.
- **Runner command**: `php artisan test` (or `composer test` which executes `@php artisan config:clear --ansi && @php artisan test`).
- **Configuration** (`phpunit.xml`):
  - In-memory SQLite: `<env name="DB_CONNECTION" value="sqlite"/>`, `<env name="DB_DATABASE" value=":memory:"/>`.
  - Fast execution: runs full suite in ~14.5 seconds.
- **Current status**:
  - Test command execution: `php artisan test` exited with code 0.
  - Total: **109 tests passed, 1146 assertions, duration 14.46s**.
- **Existing Test Suites**:
  - `tests/Unit/ExampleTest.php` (1 test)
  - `tests/Feature/ExampleTest.php` (1 test)
  - `tests/Feature/DartsTournamentTest.php` (45 tests)
  - `tests/Feature/PlayoffAndConversionTest.php` (19 tests)
  - `tests/Feature/TournamentGroupTest.php` (33 tests)
  - `tests/Feature/PublicAndAdminWorkflowTest.php` (10 tests)
- **Specific tests directly impacted by R1 and R2**:
  1. `tests/Feature/PublicAndAdminWorkflowTest.php`:
     - Line 197: `test_authenticated_admin_is_redirected_from_public_pages_to_admin_dashboard()`:
       ```php
       $this->actingAs($admin)->get('/')->assertRedirect(route('admin.dashboard'));
       $this->actingAs($admin)->get('/zebricek')->assertRedirect(route('admin.dashboard'));
       $this->actingAs($admin)->get('/turnaje')->assertRedirect(route('admin.dashboard'));
       ```
       *This test directly enforces the obsolete redirect behavior that requirement R2 mandates removing.*
     - Line 209: `test_public_layout_is_clean_vercel_without_admin_sidebar()`:
       ```php
       $response->assertSee('RESULTO');
       ```
       *This assertion verifies the old name 'RESULTO' on the public homepage.*
  2. `tests/Feature/DartsTournamentTest.php`:
     - Line 1589: `test_leaderboard_filtering_by_season_and_all_time()`:
       Line 1594: `$responseCurrent->assertSee('Pořadí šipkařů Resulto');`
       Line 1600: `$responseAllTime->assertSee('Celkové pořadí šipkařů Resulto — All-Time');`
       *These assertions verify 'Resulto' on the admin leaderboard view (`resources/views/leaderboard/index.blade.php`).*

---

## 2. Logic Chain

### 2.1 Public Navigation Design (Requirement R2 & R1)
1. **Observation 1.1** shows that public pages are styled using Vercel design system (`.vercel-navbar`, `.vercel-btn-black`, `.vercel-btn-outline`). The right side of the navbar currently hardcodes a single button pointing to `route('login')`.
2. **Observation 1.2** shows that checking admin status is simply `Auth::check()` / `@auth`.
3. Therefore, conditional Blade rendering can be introduced in `resources/views/public/layouts/app.blade.php`:
   - If `@auth` (admin is logged in):
     Render a prominent Vercel button linking to `route('admin.dashboard')`:
     ```blade
     <a href="{{ route('admin.dashboard') }}" class="vercel-btn-black" style="padding: 6px 12px; font-size: 0.8125rem;">
         <i class="mdi mdi-shield-account-outline"></i>
         <span>Administrace</span>
     </a>
     ```
   - If `@guest` (unauthenticated visitor):
     Keep the existing outline button pointing to `route('login')`:
     ```blade
     <a href="{{ route('login') }}" class="vercel-btn-outline" style="padding: 6px 12px; font-size: 0.8125rem;">
         <i class="mdi mdi-lock-outline"></i>
         <span>Admin</span>
     </a>
     ```
4. This ensures that:
   - Guests still have access to the login screen.
   - Logged-in admins see a clear "Administrace" button that switches directly into `/admin` without going through `/login` or being blocked.
   - Branding in `resources/views/public/layouts/app.blade.php` is updated from `RESULTO DARTS` to `MILEVSKÁ LIGA`.

### 2.2 Admin Panel Navigation Design (Requirement R2 & R1)
1. **Observation 1.3** shows that the admin layout top navbar (`resources/views/layouts/app.blade.php`) has ample space in `navbar-nav-right` immediately before the user profile dropdown (`#profileDropdown`).
2. To allow smooth switching from admin back to public web:
   - **Primary Action (Top Navbar)**: Insert an explicit link button in `resources/views/layouts/app.blade.php` at line 139 (inside `ul.navbar-nav.navbar-nav-right`):
     ```blade
     <li class="nav-item d-flex align-items-center me-2">
         <a href="{{ url('/') }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1" title="Zpět na veřejný web">
             <i class="mdi mdi-earth fs-5"></i>
             <span class="d-none d-sm-inline">Zpět na veřejný web</span>
         </a>
     </li>
     ```
   - **Secondary Action (Profile Dropdown)**: Add an entry in `#profileDropdown` at line 150:
     ```blade
     <a class="dropdown-item" href="{{ url('/') }}">
         <i class="mdi mdi-earth me-2 text-success"></i> Zpět na veřejný web
     </a>
     <div class="dropdown-divider"></div>
     ```
   - **Tertiary Action (Sidebar)**: In `resources/views/components/sidebar.blade.php`, clarify the live section link:
     ```blade
     <li class="nav-item {{ request()->is('/', 'turnaj*') ? 'active' : '' }}">
       <a class="nav-link" href="{{ url('/') }}">
         <span class="menu-title">Zpět na veřejný web</span>
         <i class="mdi mdi-earth menu-icon text-success"></i>
       </a>
     </li>
     ```
3. Branding in `resources/views/layouts/app.blade.php` is updated from `RESULTO` to `MILEVSKÁ LIGA` (in logo and footer).

### 2.3 Route & Middleware Unblocking (Requirement R2)
1. **Observation 1.2** identified that `routes/web.php` wraps all public routes (`/`, `/turnaj/{tournament}`, `/turnaje`, `/zebricek`, `/zebricky`) in `Route::middleware('redirect.admin')->group(...)`.
2. By removing `redirect.admin` from this route group, authenticated admins can freely load `/`, `/turnaj/{id}`, `/turnaje`, and `/zebricek` without being redirected.
3. In `app/Http/Controllers/AuthController.php`:
   - `showLogin()`: If `Auth::check()`, redirect to `route('admin.dashboard')` instead of `/` (to prevent unnecessary roundtrips).
   - `login()`: Redirect to `intended(route('admin.dashboard'))` upon successful authentication, ensuring admins land in the dashboard upon logging in.

### 2.4 Test Suite Evolution & Strategy
1. **Observation 1.4** proved that all 109 tests currently pass.
2. When R2 is implemented, test 8 (`test_authenticated_admin_is_redirected_from_public_pages_to_admin_dashboard`) will fail because it expects a 302 redirect. It must be inverted to assert HTTP 200 OK.
3. When R1 is implemented, test 9 (`test_public_layout_is_clean_vercel_without_admin_sidebar`) will fail if it asserts `RESULTO`. It must assert `MILEVSKÁ LIGA`.
4. Adding dedicated assertions for bidirectional navigation will ensure ongoing regression prevention.

---

## 3. Caveats

1. **Third-party assets**: External vendor CSS/JS bundles (`assets/vendors/...`) may have vendor headers or class names that do not require renaming; only user-facing Blade templates, page titles, and configuration are affected.
2. **Database Seeder**: Database seeders populate tournament names and sample data. The requirements specify: *"Změna se týká textových názvů a konfigurace; stávající grafické soubory loga se nemění."* Existing database player/tournament names generated in previous seed runs are untouched unless seeders are re-run.
3. **Session handling**: When switching back and forth between public web and `/admin`, the admin session cookie remains active. No logout or re-login is performed or required.
4. No other caveats.

---

## 4. Conclusion

1. **Public Navigation**:
   - Located in `resources/views/public/layouts/app.blade.php`.
   - Right-side action must be updated using `@auth ... @else ... @endauth`:
     - Authenticated admin: `<a href="{{ route('admin.dashboard') }}" class="vercel-btn-black"><i class="mdi mdi-shield-account-outline"></i><span>Administrace</span></a>`
     - Guest: `<a href="{{ route('login') }}" class="vercel-btn-outline"><i class="mdi mdi-lock-outline"></i><span>Admin</span></a>`
   - Brand text changed to `MILEVSKÁ LIGA`.
2. **Admin Panel Navigation**:
   - Located in `resources/views/layouts/app.blade.php` and `resources/views/components/sidebar.blade.php`.
   - Add button `<a href="{{ url('/') }}" class="btn btn-sm btn-outline-primary ...">Zpět na veřejný web</a>` in `navbar-nav-right` before profile dropdown, and inside the profile dropdown menu.
   - Brand text changed to `MILEVSKÁ LIGA`.
3. **Middleware & Routes**:
   - In `routes/web.php`, remove `middleware('redirect.admin')` from the public routes group.
4. **Test Infrastructure**:
   - PHPUnit 11 with SQLite in-memory database (`php artisan test`).
   - Current status: 109 tests passing.
   - Update `PublicAndAdminWorkflowTest.php` (test 8 and test 9).
   - Add comprehensive tests for bidirectional navigation and Milevská Liga branding.

---

## 5. Verification Method

### 5.1 Test Execution Command
Run the project test suite using the standard project test script:
```powershell
php artisan test
```
Or via composer:
```powershell
composer test
```

### 5.2 Specific Test Cases to Implement and Verify

#### Case 1: Public route access for authenticated admin (Requirement R2)
```php
/**
 * Test, že přihlášený administrátor může přímo načíst všechny veřejné routy bez přesměrování.
 */
public function test_authenticated_admin_can_access_all_public_routes_without_redirect(): void
{
    $admin = User::first() ?? User::factory()->create();

    $this->actingAs($admin)->get('/')->assertStatus(200);
    $this->actingAs($admin)->get('/turnaje')->assertStatus(200);
    $this->actingAs($admin)->get('/zebricek')->assertStatus(200);

    $tournament = Tournament::first();
    if ($tournament) {
        $this->actingAs($admin)->get('/turnaj/' . $tournament->id)->assertStatus(200);
    }
}
```

#### Case 2: Guest access preserved (Requirement R2)
```php
/**
 * Test, že nepřihlášený návštěvník má stále plný read-only přístup na veřejné routy.
 */
public function test_guest_can_access_all_public_routes_in_read_only_mode(): void
{
    $this->get('/')->assertStatus(200);
    $this->get('/turnaje')->assertStatus(200);
    $this->get('/zebricek')->assertStatus(200);
}
```

#### Case 3: Public navigation shows "Administrace" when logged in (Requirement R2)
```php
/**
 * Test, že na veřejných stránkách je pro přihlášeného admina zobrazen odkaz do administrace.
 */
public function test_public_navigation_displays_administrace_link_for_authenticated_admin(): void
{
    $admin = User::first() ?? User::factory()->create();

    $response = $this->actingAs($admin)->get('/');
    $response->assertStatus(200);
    $response->assertSee(route('admin.dashboard'));
    $response->assertSee('Administrace');
}
```

#### Case 4: Public navigation shows "Admin" (login) for guests (Requirement R2)
```php
/**
 * Test, že pro nepřihlášeného návštěvníka navigační lišta nabízí odkaz na přihlášení.
 */
public function test_public_navigation_displays_admin_login_link_for_guest(): void
{
    $response = $this->get('/');
    $response->assertStatus(200);
    $response->assertSee(route('login'));
    $response->assertSee('Admin');
}
```

#### Case 5: Admin layout contains "Zpět na veřejný web" link (Requirement R2)
```php
/**
 * Test, že v administraci je zobrazen odkaz „Zpět na veřejný web“.
 */
public function test_admin_navigation_contains_link_back_to_public_web(): void
{
    $admin = User::first() ?? User::factory()->create();

    $response = $this->actingAs($admin)->get('/admin');
    $response->assertStatus(200);
    $response->assertSee(url('/'));
    $response->assertSee('Zpět na veřejný web');
}
```

#### Case 6: Branding "MILEVSKÁ LIGA" in public and admin layouts (Requirement R1)
```php
/**
 * Test, že veřejný i administrátorský layout obsahuje branding MILEVSKÁ LIGA namísto RESULTO.
 */
public function test_layouts_display_milevska_liga_branding(): void
{
    // Public web
    $publicResponse = $this->get('/');
    $publicResponse->assertStatus(200);
    $publicResponse->assertSee('MILEVSKÁ LIGA');
    $publicResponse->assertDontSee('RESULTO DARTS');

    // Admin panel
    $admin = User::first() ?? User::factory()->create();
    $adminResponse = $this->actingAs($admin)->get('/admin');
    $adminResponse->assertStatus(200);
    $adminResponse->assertSee('MILEVSKÁ LIGA');
}
```

### 5.3 Invalidation Conditions
- If running `php artisan test` produces less than 109 passing tests or any regressions in existing bracket / group / playoff logic.
- If an authenticated admin visits `/` and receives HTTP 302 redirecting to `/admin`.
- If a guest visits `/` and cannot see tournament matches in read-only mode.
- If the top-right button in public view fails to point directly to `route('admin.dashboard')` when logged in.
- If the admin panel top navigation lacks a clear link returning to `url('/')`.
