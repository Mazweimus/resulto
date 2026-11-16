# Handoff Report — Explorer 1 (Survey: Branding & Name)

## 1. Observation

A full workspace search using `git grep --no-index -n -i "resulto" -- ":!vendor" ":!.git" ":!storage" ":!node_modules" ":!.agents"` and local inspection of untracked files revealed every occurrence of "Resulto", "RESULTO", "Resulto Darts", and related branding strings.

### 1.1 Direct File Observations

#### A. Environment and Configuration
1. **`.env`** (Line 1):
   ```env
   APP_NAME=Laravel
   ```
   (Referenced in line 57 `MAIL_FROM_NAME="${APP_NAME}"` and line 65 `VITE_APP_NAME="${APP_NAME}"`).
2. **`.env.example`** (Line 1):
   ```env
   APP_NAME=Laravel
   ```
3. **`config/app.php`** (Line 16):
   ```php
   'name' => env('APP_NAME', 'Laravel'),
   ```

#### B. Blade Templates — Admin Layout and Auth Views
4. **`resources/views/layouts/app.blade.php`**:
   - **Line 7** (`<title>` tag):
     ```blade
     <title>@yield('title', 'Darts Tournament Manager') - Resulto</title>
     ```
   - **Line 122** (Admin Navbar brand text next to `<i class="mdi mdi-bullseye-arrow text-primary me-2 fs-3"></i>`):
     ```blade
     <span class="fs-4 fw-bold" style="background: linear-gradient(to right, #da8cff, #9a55ff); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">RESULTO</span>
     ```
   - **Line 233** (Footer copyright):
     ```blade
     <span class="text-muted text-center text-sm-left d-block d-sm-inline-block">Resulto &copy; {{ date('Y') }} — Systém pro správu šipkařských turnajů (501 / 301 Double Out)</span>
     ```
5. **`resources/views/auth/login.blade.php`**:
   - **Line 6** (`<title>` tag):
     ```blade
     <title>Přihlášení - Resulto Darts Manager</title>
     ```
   - **Line 26** (Modal brand text next to `<i class="mdi mdi-bullseye-arrow text-primary me-2 fs-1"></i>`):
     ```blade
     <span class="fs-2 fw-bold" style="background: linear-gradient(to right, #da8cff, #9a55ff); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">RESULTO</span>
     ```
6. **`resources/views/auth/register.blade.php`**:
   - **Line 6** (`<title>` tag):
     ```blade
     <title>Registrace - Resulto Darts Manager</title>
     ```
   - **Line 26** (Modal brand text next to `<i class="mdi mdi-bullseye-arrow text-primary me-2 fs-1"></i>`):
     ```blade
     <span class="fs-2 fw-bold" style="background: linear-gradient(to right, #da8cff, #9a55ff); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">RESULTO</span>
     ```

#### C. Blade Templates — Public (Vercel) Views
7. **`resources/views/public/layouts/app.blade.php`**:
   - **Line 7** (`<title>` tag):
     ```blade
     <title>@yield('title', 'Šipkový turnaj') — Resulto Darts</title>
     ```
   - **Line 303** (Public Navbar brand text next to geometric triangle SVG):
     ```blade
     <span class="fw-bold tracking-tight" style="font-size: 0.95rem; letter-spacing: -0.03em;">RESULTO<span class="text-secondary fw-normal"> DARTS</span></span>
     ```
   - **Line 359** (Public Footer brand):
     ```blade
     <strong>Resulto Darts Tournament</strong> &bull; Veřejné zobrazení live výsledků a žebříčku
     ```
8. **`resources/views/public/leaderboard.blade.php`**:
   - **Line 3** (`@section('title', ...)`):
     ```blade
     @section('title', 'Dlouhodobý žebříček hráčů — Resulto Darts')
     ```
9. **`resources/views/public/list.blade.php`**:
   - **Line 3** (`@section('title', ...)`):
     ```blade
     @section('title', 'Veřejný přehled turnajů — Resulto Darts')
     ```

#### D. Blade Templates — Leaderboard & Tournament Sub-Views
10. **`resources/views/leaderboard/index.blade.php`**:
    - **Line 64**:
      ```blade
      Celkové pořadí šipkařů Resulto — All-Time
      ```
    - **Line 66**:
      ```blade
      Pořadí šipkařů Resulto — Aktuální ročník {{ $selectedYear }}
      ```
    - **Line 68**:
      ```blade
      Pořadí šipkařů Resulto — Archiv ročníku {{ $selectedYear }}
      ```
    - **Line 301**:
      ```blade
      <small class="text-muted"><i class="mdi mdi-trophy-outline text-warning me-1"></i>Šipkařka Resulto</small>
      ```
11. **`resources/views/tournaments/groups/show.blade.php`**:
    - **Line 625**:
      ```blade
      <span class="fw-bold text-primary">Resulto Group Stage</span>
      ```

#### E. Controllers and User Notifications
12. **`app/Http/Controllers/AuthController.php`**:
    - **Line 74**:
      ```php
      return redirect('/')->with('success', 'Registrace proběhla úspěšně! Vítejte v systému Resulto.');
      ```

#### F. Automated Tests Asserting on Branding Strings
13. **`tests/Feature/DartsTournamentTest.php`**:
    - **Line 1594**:
      ```php
      $responseCurrent->assertSee('Pořadí šipkařů Resulto');
      ```
    - **Line 1600**:
      ```php
      $responseAllTime->assertSee('Celkové pořadí šipkařů Resulto — All-Time');
      ```
14. **`tests/Feature/PublicAndAdminWorkflowTest.php`**:
    - **Line 216**:
      ```php
      $response->assertSee('RESULTO');
      ```

#### G. Logo and Graphic Assets Inspection
- **Admin Navbar Logo**:
  - Implemented via Material Design Icon `<i class="mdi mdi-bullseye-arrow text-primary me-2 fs-3"></i>` (line 121 of `layouts/app.blade.php`) and mini logo `<i class="mdi mdi-bullseye-arrow text-primary fs-3"></i>` (line 125). No graphic file is loaded for the navbar logo.
- **Public Navbar Logo**:
  - Implemented via inline SVG triangle in `public/layouts/app.blade.php` (lines 300-302):
    ```svg
    <svg width="22" height="22" viewBox="0 0 75 65" fill="#000000">
        <path d="M37.5 0L75 65H0L37.5 0Z"/>
    </svg>
    ```
- **Auth Forms Logo**:
  - Implemented via `<i class="mdi mdi-bullseye-arrow text-primary me-2 fs-1"></i>` (line 25 in `login.blade.php` and `register.blade.php`).
- **Existing Graphic Assets in `public/assets/images/`**:
  - `public/assets/images/favicon.png` (referenced in `<link rel="shortcut icon">` on `layouts/app.blade.php:20`, `login.blade.php:14`, `register.blade.php:14`).
  - `public/assets/images/favicon.ico`, `public/favicon.ico`.
  - `public/assets/images/logo.svg` and `public/assets/images/logo-mini.svg` (legacy Purple template assets).
  - **Verdict on graphics**: All graphic assets remain 100% intact; no image files need to be deleted or replaced.

---

## 2. Logic Chain

1. **Brand Identity Separation (Uppercase vs Title Case)**:
   - **Rule for Uppercase (`MILEVSKÁ LIGA`)**:
     - Navbar brand titles next to logos (Admin navbar `layouts/app.blade.php:122`, Public navbar `public/layouts/app.blade.php:303`).
     - Auth card brand headings (`auth/login.blade.php:26`, `auth/register.blade.php:26`).
     - In the public navbar, the original styling was `RESULTO` (bold) + ` DARTS` (secondary). To retain the high-end Vercel design aesthetic, `<span class="fw-bold tracking-tight">MILEVSKÁ<span class="text-secondary fw-normal"> LIGA</span></span>` is recommended, or `<span class="fw-bold tracking-tight">MILEVSKÁ LIGA</span>`.
   - **Rule for Title Case (`Milevská liga`)**:
     - Configuration (`APP_NAME="Milevská liga"` in `.env` and `.env.example`, `'name' => env('APP_NAME', 'Milevská liga')` in `config/app.php`). This ensures standard capitalization in automated notifications, emails (`MAIL_FROM_NAME`), and fallback page titles.
     - HTML `<title>` tags across all Blade templates (`layouts/app.blade.php:7`, `public/layouts/app.blade.php:7`, `auth/login.blade.php:6`, `auth/register.blade.php:6`).
     - Footer text and notices (`layouts/app.blade.php:233`, `public/layouts/app.blade.php:359`).
     - User feedback flash messages (`AuthController.php:74` -> `Vítejte v systému Milevská liga.` or grammatically inflected genitive `Vítejte v systému Milevské ligy.`).
     - Group stage banners (`tournaments/groups/show.blade.php:625` -> `Milevská liga Group Stage`).
   - **Czech Inflection in Prose (`Milevské ligy`)**:
     - In Czech, "Pořadí šipkařů Resulto" translates to genitive: "Pořadí šipkařů Milevské ligy" (or nominative with dash "Pořadí šipkařů — Milevská liga"). Using "Pořadí šipkařů Milevské ligy" is the most natural Czech phrasing.

2. **Graphic Files Integrity**:
   - As observed, the application uses CSS/SVG/MDI icons for its branding rather than static raster files bearing the word "Resulto".
   - The SVG triangle in the public layout and the MDI bullseye arrow in the admin/auth layouts must not be changed.
   - Preserving existing image assets in `public/assets/images/` satisfies requirement R1.

3. **Impact on Automated Test Suite**:
   - Running `php artisan test` currently passes 109 tests (1146 assertions).
   - Test `DartsTournamentTest::test_leaderboard_filtering_by_season_and_all_time` explicitly tests `$responseCurrent->assertSee('Pořadí šipkařů Resulto')` and `$responseAllTime->assertSee('Celkové pořadí šipkařů Resulto — All-Time')`.
   - Test `PublicAndAdminWorkflowTest::test_public_layout_is_clean_vercel_without_admin_sidebar` tests `$response->assertSee('RESULTO')`.
   - Modifying view text without updating these test assertions will cause test failures. Therefore, the implementation plan must update both the Blade templates and these specific test assertions in tandem.

---

## 3. Caveats

1. **Untracked files in git**:
   - `resources/views/public/` is currently an untracked directory in git. Any grep search without `--no-index` skips it. Implementers must ensure changes in `resources/views/public/` are properly tracked.
2. **Subtitles / Descriptive Badges**:
   - Line 135 in `resources/views/layouts/app.blade.php` has a badge: `<i class="mdi mdi-bullseye me-1"></i> Darts Tournament Manager`, and lines 28 in `login.blade.php` / `register.blade.php` have `<p ...>Darts Tournament Manager</p>`. These are functional descriptors ("Správce šipkových turnajů"), not the brand name itself. They can remain as "Darts Tournament Manager" or be kept in English/Czech as desired.
3. **Event Names vs System Branding**:
   - Database seeders and tests contain tournament names such as "Czech Darts Masters 2026", "Prague Darts Open 2026", and "Exhibition Darts Masters 2025". These are specific tournament event names, not system branding, and should remain untouched.
4. **No Route or Controller Branding**:
   - Route names (e.g., `home`, `public.tournament.show`, `leaderboard`, `dashboard`) do not contain "resulto". No route URL breakage will occur during rebranding.

---

## 4. Conclusion & Recommended Replacements

Here is the exact, exhaustive replacement map:

| File Path | Line(s) | Current Content | Recommended Replacement | Context / Justification |
| :--- | :--- | :--- | :--- | :--- |
| **`.env`** | 1 | `APP_NAME=Laravel` | `APP_NAME="Milevská liga"` | Application name for emails, meta, Vite |
| **`.env.example`** | 1 | `APP_NAME=Laravel` | `APP_NAME="Milevská liga"` | Example configuration |
| **`config/app.php`** | 16 | `'name' => env('APP_NAME', 'Laravel'),` | `'name' => env('APP_NAME', 'Milevská liga'),` | Framework app name fallback |
| **`resources/views/layouts/app.blade.php`** | 7 | `<title>@yield('title', 'Darts Tournament Manager') - Resulto</title>` | `<title>@yield('title', 'Darts Tournament Manager') - Milevská liga</title>` | Browser window title suffix (Admin) |
| **`resources/views/layouts/app.blade.php`** | 122 | `<span class="fs-4 fw-bold" style="...">RESULTO</span>` | `<span class="fs-4 fw-bold" style="...">MILEVSKÁ LIGA</span>` | Admin Navbar Brand (Uppercase) |
| **`resources/views/layouts/app.blade.php`** | 233 | `Resulto &copy; {{ date('Y') }} — Systém pro správu...` | `Milevská liga &copy; {{ date('Y') }} — Systém pro správu...` | Admin Footer copyright |
| **`resources/views/auth/login.blade.php`** | 6 | `<title>Přihlášení - Resulto Darts Manager</title>` | `<title>Přihlášení - Milevská liga</title>` | Auth page title |
| **`resources/views/auth/login.blade.php`** | 26 | `<span class="fs-2 fw-bold" style="...">RESULTO</span>` | `<span class="fs-2 fw-bold" style="...">MILEVSKÁ LIGA</span>` | Login modal brand heading (Uppercase) |
| **`resources/views/auth/register.blade.php`** | 6 | `<title>Registrace - Resulto Darts Manager</title>` | `<title>Registrace - Milevská liga</title>` | Registration page title |
| **`resources/views/auth/register.blade.php`** | 26 | `<span class="fs-2 fw-bold" style="...">RESULTO</span>` | `<span class="fs-2 fw-bold" style="...">MILEVSKÁ LIGA</span>` | Register modal brand heading (Uppercase) |
| **`resources/views/public/layouts/app.blade.php`** | 7 | `<title>@yield('title', 'Šipkový turnaj') — Resulto Darts</title>` | `<title>@yield('title', 'Šipkový turnaj') — Milevská liga</title>` | Browser window title suffix (Public) |
| **`resources/views/public/layouts/app.blade.php`** | 303 | `<span class="fw-bold tracking-tight" style="...">RESULTO<span class="text-secondary fw-normal"> DARTS</span></span>` | `<span class="fw-bold tracking-tight" style="...">MILEVSKÁ<span class="text-secondary fw-normal"> LIGA</span></span>` | Public Vercel Navbar Brand (Uppercase, two-tone) |
| **`resources/views/public/layouts/app.blade.php`** | 359 | `<strong>Resulto Darts Tournament</strong> &bull; Veřejné zobrazení...` | `<strong>Milevská liga</strong> &bull; Veřejné zobrazení...` | Public Footer brand info |
| **`resources/views/public/leaderboard.blade.php`** | 3 | `@section('title', 'Dlouhodobý žebříček hráčů — Resulto Darts')` | `@section('title', 'Dlouhodobý žebříček hráčů — Milevská liga')` | Public leaderboard page title |
| **`resources/views/public/list.blade.php`** | 3 | `@section('title', 'Veřejný přehled turnajů — Resulto Darts')` | `@section('title', 'Veřejný přehled turnajů — Milevská liga')` | Public tournament list page title |
| **`resources/views/leaderboard/index.blade.php`** | 64 | `Celkové pořadí šipkařů Resulto — All-Time` | `Celkové pořadí šipkařů Milevské ligy — All-Time` | Admin leaderboard header (All-Time) |
| **`resources/views/leaderboard/index.blade.php`** | 66 | `Pořadí šipkařů Resulto — Aktuální ročník {{ $selectedYear }}` | `Pořadí šipkařů Milevské ligy — Aktuální ročník {{ $selectedYear }}` | Admin leaderboard header (Current year) |
| **`resources/views/leaderboard/index.blade.php`** | 68 | `Pořadí šipkařů Resulto — Archiv ročníku {{ $selectedYear }}` | `Pořadí šipkařů Milevské ligy — Archiv ročníku {{ $selectedYear }}` | Admin leaderboard header (Archive year) |
| **`resources/views/leaderboard/index.blade.php`** | 301 | `<small class="text-muted"><i class="mdi mdi-trophy-outline text-warning me-1"></i>Šipkařka Resulto</small>` | `<small class="text-muted"><i class="mdi mdi-trophy-outline text-warning me-1"></i>Šipkařka Milevské ligy</small>` | Female leaderboard badge |
| **`resources/views/tournaments/groups/show.blade.php`** | 625 | `<span class="fw-bold text-primary">Resulto Group Stage</span>` | `<span class="fw-bold text-primary">Milevská liga Group Stage</span>` | Group phase banner badge |
| **`app/Http/Controllers/AuthController.php`** | 74 | `...Vítejte v systému Resulto.` | `...Vítejte v systému Milevská liga.` | Post-registration success flash notice |
| **`tests/Feature/DartsTournamentTest.php`** | 1594 | `$responseCurrent->assertSee('Pořadí šipkařů Resulto');` | `$responseCurrent->assertSee('Pořadí šipkařů Milevské ligy');` | Synchronize test with view change |
| **`tests/Feature/DartsTournamentTest.php`** | 1600 | `$responseAllTime->assertSee('Celkové pořadí šipkařů Resulto — All-Time');` | `$responseAllTime->assertSee('Celkové pořadí šipkařů Milevské ligy — All-Time');` | Synchronize test with view change |
| **`tests/Feature/PublicAndAdminWorkflowTest.php`** | 216 | `$response->assertSee('RESULTO');` | `$response->assertSee('MILEVSKÁ LIGA');` | Synchronize test with public navbar change |

---

## 5. Verification Method

1. **Branding verification across workspace**:
   Run:
   ```bash
   git grep --no-index -i "resulto" -- ":!vendor" ":!.git" ":!storage" ":!node_modules" ":!.agents" ":!docs" ":!package-lock.json" ":!resulto.zip"
   ```
   *Expected outcome*: Zero matches returned in code and views.

2. **Automated test suite verification**:
   Run:
   ```bash
   php artisan test
   ```
   *Expected outcome*: All tests pass (including `DartsTournamentTest` and `PublicAndAdminWorkflowTest`).

3. **Visual / Layout inspection**:
   - Inspect `http://localhost/` (Public homepage): Header displays monochrome triangle logo followed by `MILEVSKÁ LIGA`. Browser tab title ends with `— Milevská liga`.
   - Inspect `http://localhost/login`: Centered header displays `MILEVSKÁ LIGA`. Browser tab title is `Přihlášení - Milevská liga`.
   - Inspect `http://localhost/admin` or `http://localhost/dashboard`: Top left navbar brand displays bullseye icon and `MILEVSKÁ LIGA`. Footer displays `Milevská liga © 2026`.
   - Inspect `http://localhost/admin/zebricek`: Title reads `Pořadí šipkařů Milevské ligy — Aktuální ročník 2026`.

4. **Invalidation conditions**:
   - Any test failure in `DartsTournamentTest` or `PublicAndAdminWorkflowTest` due to string mismatch.
   - Any missing Czech diacritics (e.g. "Milevska liga" instead of "Milevská liga").
   - Any modification or deletion of logo image assets in `public/assets/images/`.
