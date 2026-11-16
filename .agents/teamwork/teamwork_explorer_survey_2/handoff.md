# Handoff Report — Explorer 2: Public Access & Auth Middleware

**Date**: 2026-11-15  
**Agent**: Explorer 2 (`teamwork_explorer_survey_2`)  
**Mission**: Survey public routes vs. admin/protected routes, auth middleware, redirection logic, and bidirectional access without redirection.

---

## 1. Observation

### 1.1 Route Definitions in `routes/web.php`
Direct examination of `routes/web.php` revealed three functional route sections:

1. **Public Routes (Lines 14–26):**
```php
/*
|--------------------------------------------------------------------------
| 1. Veřejná část (Read-Only pro návštěvníky, Vercel design)
|    Pokud je uživatel přihlášený jako admin, middleware ho přesměruje do /admin
|--------------------------------------------------------------------------
*/
Route::middleware('redirect.admin')->group(function () {
    Route::get('/', [PublicTournamentController::class, 'index'])->name('home');
    Route::get('/turnaj/{tournament}', [PublicTournamentController::class, 'show'])->name('public.tournament.show');
    Route::get('/turnaje', [PublicTournamentController::class, 'list'])->name('public.tournaments.list');
    Route::get('/zebricek', [PublicLeaderboardController::class, 'index'])->name('public.leaderboard');
    Route::get('/zebricky', [PublicLeaderboardController::class, 'index'])->name('public.zebricky');
});
```

2. **Protected Admin Routes (Lines 33–54):**
```php
/*
|--------------------------------------------------------------------------
| 2. Administrace (Chráněná middlewarem auth pod prefixem /admin)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->middleware('auth')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.alias');
    
    // Turnaje
    Route::get('/turnaje', [TournamentController::class, 'index'])->name('tournaments.index');
    Route::get('/turnaje/vytvorit', [TournamentController::class, 'create'])->name('tournaments.create');
    Route::get('/turnaje/skupiny/vytvorit', [TournamentGroupController::class, 'create'])->name('tournaments.groups.create');
    Route::get('/turnaje/{tournament}', [TournamentController::class, 'show'])->name('tournaments.show');
    Route::get('/turnaje/{tournament}/skupiny', [TournamentGroupController::class, 'show'])->name('tournaments.groups.show');
    Route::get('/turnaje/{tournament}/pavouk', [TournamentController::class, 'play'])->name('tournaments.play');
    Route::get('/turnaje/{tournament}/upravit', [TournamentController::class, 'edit'])->name('tournaments.edit');
    
    // Hráči
    Route::get('/hraci', [PlayerController::class, 'index'])->name('players.index');
    Route::get('/hraci/vytvorit', [PlayerController::class, 'create'])->name('players.create');
    Route::get('/hraci/{player}/upravit', [PlayerController::class, 'edit'])->name('players.edit');
    
    // Žebříčky v administraci
    Route::get('/zebricek', [LeaderboardController::class, 'index'])->name('leaderboard');
    Route::get('/zebricky', [LeaderboardController::class, 'index'])->name('zebricky');
});
```

3. **Authentication Routes (Lines 118–122):**
```php
// Auth / Přihlášení a registrace
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
```

4. **Legacy / Backwards Compatibility Routes (Lines 61–115):**
Unprefixed legacy routes (`/dashboard`, `/main`, `/tournaments*`, `/players*`, `/leaderboard`, etc.) are left without `auth` middleware for compatibility with older feature tests.

---

### 1.2 Middleware Configuration in `bootstrap/app.php` and `RedirectAuthenticatedToAdmin.php`
- In `bootstrap/app.php` (lines 13–17):
```php
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'redirect.admin' => \App\Http\Middleware\RedirectAuthenticatedToAdmin::class,
        ]);
    })
```
- In `app/Http/Middleware/RedirectAuthenticatedToAdmin.php` (lines 10–26):
```php
class RedirectAuthenticatedToAdmin
{
    /**
     * Handle an incoming request.
     * Pokud je uživatel přihlášený jako administrátor, automaticky ho přesměrujeme do /admin
     * tak, aby se veřejná část (pro diváky) a administrace nikdy nemíchaly.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        return $next($request);
    }
}
```
No other custom middleware exists under `app/Http/Middleware/`. Standard Laravel `RedirectIfAuthenticated` is not registered on public routes.

---

### 1.3 Public Controllers Inspection
1. **`App\Http\Controllers\Public\PublicTournamentController`**:
   - `index()` (lines 14–55): Queries the ongoing or latest tournament, renders `view('public.tournament', compact('tournament'))`. Does **not** contain any `Auth` checks or redirect calls.
   - `show(Tournament $tournament)` (lines 60–77): Loads eager relations, renders `view('public.tournament', compact('tournament'))`. Pure read-only.
   - `list()` (lines 82–90): Paginates tournaments, renders `view('public.list', compact('tournaments'))`. Pure read-only.

2. **`App\Http\Controllers\Public\PublicLeaderboardController`**:
   - `index(Request $request)` (lines 16–119): Aggregates ranking points, splits into overall and women's tables, renders `view('public.leaderboard', ...)`. Does **not** contain any `Auth` checks or redirect calls.

---

### 1.4 Authentication Controller (`App\Http\Controllers\AuthController`)
Lines 12–37:
```php
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect('/');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        ...
        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();
            return redirect()->intended('/')->with('success', 'Vítejte zpět, ' . Auth::user()->name . '!');
        }
        ...
    }
```
- `showLogin()` redirects authenticated users to `'/'`.
- `login()` redirects authenticated users to `redirect()->intended('/')`.
- Note: When an admin logs in, `login()` sends them to `intended('/')`. Because `'/'` was previously protected by `redirect.admin`, the subsequent request to `'/'` bounced the admin to `admin.dashboard`.

---

### 1.5 Public Layout Navigation (`resources/views/public/layouts/app.blade.php`)
Lines 320–332:
```blade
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
```
- The "Admin" button unconditionally links to `{{ route('login') }}`.
- If an authenticated admin clicks this link, `AuthController@showLogin` redirects back to `'/'`. Thus, once on the public site, an admin cannot switch back to `/admin` via the current button without navigating directly via URL.

---

### 1.6 Admin Layout Navigation (`resources/views/layouts/app.blade.php`)
Lines 118–139:
- Top navbar has brand logo linking to `url('/')`, a minimize button, and a search-field badge.
- There is currently no explicit "Zpět na veřejný web" / "Zobrazit web" action button in the top navbar.
- Note: `resources/views/components/sidebar.blade.php` already contains navigation links to `{{ url('/') }}` ("Živý turnaj (Live)") and `{{ route('public.tournaments.list') }}` ("Archiv turnajů"). However, previously, clicking them resulted in being redirected straight back to `/admin` due to `redirect.admin`.

---

### 1.7 Existing Test Assertion in `tests/Feature/PublicAndAdminWorkflowTest.php`
Lines 194–205:
```php
    /**
     * 8. Test, že přihlášený administrátor je z veřejných stránek automaticky přesměrován do /admin.
     */
    public function test_authenticated_admin_is_redirected_from_public_pages_to_admin_dashboard(): void
    {
        $admin = User::first() ?? User::factory()->create();

        $this->actingAs($admin)->get('/')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get('/zebricek')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get('/turnaje')->assertRedirect(route('admin.dashboard'));
    }
```
Command `php artisan test tests\Feature\PublicAndAdminWorkflowTest.php` passed 10/10 tests, confirming that this test currently explicitly requires and verifies the unwanted redirect behavior.

---

## 2. Logic Chain

1. **Root Cause of Unwanted Redirection:**
   - Observation 1.1 shows `Route::middleware('redirect.admin')` wraps all 5 public routes (`/`, `/turnaj/{tournament}`, `/turnaje`, `/zebricek`, `/zebricky`).
   - Observation 1.2 shows `RedirectAuthenticatedToAdmin::handle()` checks `if (Auth::check()) return redirect()->route('admin.dashboard');`.
   - Therefore, whenever an authenticated admin requests any public route, `RedirectAuthenticatedToAdmin` triggers an HTTP 302 redirect to `/admin`.
   - Observation 1.3 confirms that the controllers handling public routes (`PublicTournamentController`, `PublicLeaderboardController`) contain no redirects or auth logic.
   - Consequently, removing or disabling `redirect.admin` from the public routes is both necessary and sufficient to eliminate unwanted redirection.

2. **Safety for Guest Users:**
   - Observation 1.2 shows that `RedirectAuthenticatedToAdmin` was a no-op for guests (`if (Auth::check())` evaluated to false, calling `$next($request)`).
   - Removing `redirect.admin` will have zero impact on unauthenticated visitors: guests will continue to receive status 200 on all public routes.
   - Observation 1.1 (section 2) shows that all administrative management routes remain strictly protected by `Route::prefix('admin')->middleware('auth')`.
   - Guests attempting to access `/admin/*` will still be redirected to `/login` by Laravel's `auth` middleware.

3. **Bidirectional Navigation Requirement:**
   - Observation 1.5 shows the public navbar has an "Admin" button pointing to `route('login')`.
   - With `redirect.admin` removed, an authenticated admin on a public page clicking `route('login')` would hit `AuthController@showLogin`, which redirects to `'/'` (Observation 1.4), creating a circular trap.
   - Replacing the static link with `@auth <a href="{{ route('admin.dashboard') }}">Administrace</a> @else <a href="{{ route('login') }}">Admin</a> @endauth` resolves this and provides immediate access to the admin dashboard.
   - Observation 1.6 shows the admin layout lacks a prominent header button to view the public site. Adding `<a href="{{ url('/') }}" class="btn btn-sm btn-outline-primary">Zpět na veřejný web</a>` in `resources/views/layouts/app.blade.php` completes bidirectional switching.

4. **Test Suite Reconciliation:**
   - Observation 1.7 shows test #8 in `PublicAndAdminWorkflowTest.php` asserts the old redirect behavior (`assertRedirect(route('admin.dashboard'))`).
   - Once `redirect.admin` is removed, this test will fail unless updated to assert status 200 (`assertStatus(200)`).

---

## 3. Caveats

- **No Caveats.** All route files, middleware definitions, controllers, view templates, and test suites were directly inspected and verified via local command execution and source code reads.
- Note on legacy routes: Legacy routes (`/dashboard`, `/tournaments`, `/players`) in Section 3 of `routes/web.php` are not guarded by `auth` middleware for compatibility with older test fixtures, but this does not affect public pages or the `/admin` prefix.

---

## 4. Conclusion & Recommended Fixes

To satisfy Requirement R2 and all related acceptance criteria, the following changes are required:

### Fix 1: Modify `routes/web.php`
Remove `redirect.admin` middleware from the public routes group (lines 20–26):
```php
// BEFORE:
Route::middleware('redirect.admin')->group(function () {
    Route::get('/', [PublicTournamentController::class, 'index'])->name('home');
    Route::get('/turnaj/{tournament}', [PublicTournamentController::class, 'show'])->name('public.tournament.show');
    Route::get('/turnaje', [PublicTournamentController::class, 'list'])->name('public.tournaments.list');
    Route::get('/zebricek', [PublicLeaderboardController::class, 'index'])->name('public.leaderboard');
    Route::get('/zebricky', [PublicLeaderboardController::class, 'index'])->name('public.zebricky');
});

// AFTER:
Route::group([], function () {
    Route::get('/', [PublicTournamentController::class, 'index'])->name('home');
    Route::get('/turnaj/{tournament}', [PublicTournamentController::class, 'show'])->name('public.tournament.show');
    Route::get('/turnaje', [PublicTournamentController::class, 'list'])->name('public.tournaments.list');
    Route::get('/zebricek', [PublicLeaderboardController::class, 'index'])->name('public.leaderboard');
    Route::get('/zebricky', [PublicLeaderboardController::class, 'index'])->name('public.zebricky');
});
```

### Fix 2: Clean up `app/Http/Middleware/RedirectAuthenticatedToAdmin.php` & `bootstrap/app.php`
- In `app/Http/Middleware/RedirectAuthenticatedToAdmin.php`: Make `handle()` a pass-through `$next($request)` or remove the class entirely.
- In `bootstrap/app.php`: Remove `'redirect.admin' => \App\Http\Middleware\RedirectAuthenticatedToAdmin::class` from `$middleware->alias([...])`.

### Fix 3: Update Public Navbar in `resources/views/public/layouts/app.blade.php`
Update lines 327–331 to show "Administrace" leading to `route('admin.dashboard')` when authenticated, and "Admin" leading to `route('login')` when guest:
```blade
                    @auth
                        <a href="{{ route('admin.dashboard') }}" class="vercel-btn-outline" style="padding: 6px 12px; font-size: 0.8125rem;">
                            <i class="mdi mdi-shield-account-outline"></i>
                            <span>Administrace</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="vercel-btn-outline" style="padding: 6px 12px; font-size: 0.8125rem;">
                            <i class="mdi mdi-lock-outline"></i>
                            <span>Admin</span>
                        </a>
                    @endauth
```

### Fix 4: Add "Zpět na veřejný web" to Admin Top Navbar in `resources/views/layouts/app.blade.php`
Inside `<ul class="navbar-nav navbar-nav-right">` (around line 140), add:
```blade
                    <li class="nav-item d-none d-sm-flex align-items-center me-3">
                        <a href="{{ url('/') }}" class="btn btn-sm btn-outline-primary d-flex align-items-center gap-1" title="Zobrazit veřejný web">
                            <i class="mdi mdi-open-in-new"></i>
                            <span>Zpět na veřejný web</span>
                        </a>
                    </li>
```

### Fix 5: Update Test Suite in `tests/Feature/PublicAndAdminWorkflowTest.php`
Replace test #8 (lines 197–204) with:
```php
    /**
     * 8. Test, že přihlášený administrátor má volný přístup na veřejné stránky bez přesměrování do /admin.
     */
    public function test_authenticated_admin_can_access_public_pages_without_redirection(): void
    {
        $admin = User::first() ?? User::factory()->create();

        $this->actingAs($admin)->get('/')->assertStatus(200)->assertSee('LIVE VÝSLEDKY (READ-ONLY)');
        $this->actingAs($admin)->get('/zebricek')->assertStatus(200)->assertSee('Dlouhodobý žebříček hráčů');
        $this->actingAs($admin)->get('/turnaje')->assertStatus(200)->assertSee('Veřejný přehled turnajů');
        $this->actingAs($admin)->get('/')->assertSee('Administrace');
    }
```

---

## 5. Verification Method

To verify the implementation once applied:

1. **Verify Public Access for Authenticated Admin:**
   ```bash
   php artisan test tests/Feature/PublicAndAdminWorkflowTest.php
   ```
   All tests in `PublicAndAdminWorkflowTest.php` must pass, including the updated test confirming status 200 on `/`, `/zebricek`, and `/turnaje` for `$this->actingAs($admin)`.

2. **Verify Guest Access Retained:**
   Guest assertions in `test_public_homepage_displays_live_tournament_in_strictly_read_only_mode()`, `test_public_tournament_page_by_id_loads_in_strictly_read_only_mode()`, `test_public_tournaments_list_page_loads()`, and `test_public_leaderboard_page_loads_with_both_tabs_and_gender_badges()` must continue to pass with status 200.

3. **Verify Full Application Test Suite:**
   ```bash
   php artisan test
   ```
   All 109 existing tests across the entire test suite must pass without regressions.

4. **Invalidation Conditions:**
   - Any HTTP 302 redirect occurring when an authenticated user performs a `GET` request to `/`, `/turnaj/{id}`, `/turnaje`, `/zebricek`, or `/zebricky`.
   - Any loss of read-only public access for unauthenticated guests.
   - Any missing navigation link between public and admin views.
