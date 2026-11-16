# Public Area Style & Logo Investigation Report

## 1. Observation

### 1.1 User Request & Asset Analysis
- **User Request**: In the public and admin areas, update the primary brand/accent color to a modern red shade harmonizing with the supplied logo image, and update the application logo/profile image with the supplied graphic.
- **Supplied Image**: `C:/Users/matty/.gemini/antigravity/brain/5c7198fa-4a95-46e3-8c06-710e8d39ecaf/.user_uploaded/media_1794778281276_cbc494bf.jpg`.
- **Image Specifications** (verified via `System.Drawing.Bitmap`):
  - Width: `844px`, Height: `706px` (Aspect ratio: `1.195 : 1`).
  - Visual contents: Circular dartboard with crossed red darts, banner text "MILEVSKÁ LIGA", "ŠIPKY" at top, and "2024" at bottom.
  - Pixel Color Sampling (dominant red pixels in dart flights):
    - `#C91A17` (Dominant color, 1,087 pixel cluster)
    - Adjacent gradient tones: `#C91919`, `#CB1917`, `#C81B17`, `#A81512`
  - Harmonic palette tokens derived from image:
    - Primary Brand Red: `#C91A17`
    - Brand Red Hover: `#A81512`
    - Brand Red Light / Subtle Background: `#FEF2F2`
    - Brand Red Border: `#FECACA`

### 1.2 Public Architecture & Style Delivery System
- **Routes Inspection** (`routes/web.php:20-26`):
  - `/` -> `PublicTournamentController@index` (View: `public.tournament`)
  - `/turnaj/{tournament}` -> `PublicTournamentController@show` (View: `public.tournament`)
  - `/turnaje` -> `PublicTournamentController@list` (View: `public.list`)
  - `/zebricek`, `/zebricky` -> `PublicLeaderboardController@index` (View: `public.leaderboard`)
- **Asset Delivery in Public Area**:
  - `resources/views/public/layouts/app.blade.php:15-19`:
    Public layout does **not** rely on `@vite(['resources/css/app.css', 'resources/js/app.js'])`.
    It imports Bootstrap 5.3.3 from CDN (`https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css`) and MDI icons (`asset('assets/vendors/mdi/css/materialdesignicons.min.css')`).
    All Vercel/Geist custom aesthetics are defined in an internal `<style>` block in `resources/views/public/layouts/app.blade.php:20-288`.
  - Vite (`vite.config.js`) with Tailwind v4 (`@tailwindcss/vite ^4.0.0`) is configured for the project, with `@vite` called only in `welcome.blade.php`.
- **Existing Tests Status** (`php artisan test`):
  - 127 tests pass (1,473 assertions).
  - `ChallengerM1BrandingStressTest` checks:
    - Navigation header contains string `MILEVSKÁ LIGA` (`ChallengerM1BrandingStressTest.php:66`).
    - Title tags contain `Milevská liga`.
    - No `resulto` string leakage.
    - Assets in `public/assets/images/` (`favicon.png`, `favicon.ico`, `logo.svg`, `logo-mini.svg`) must exist and remain valid uncorrupted files.
  - `PublicAndAdminWorkflowTest` checks:
    - Clean Vercel public layout without admin sidebar (`PublicAndAdminWorkflowTest.php:214`).
    - Guest sees "Admin" button; authenticated admin sees "Administrace" button in public header (`PublicAndAdminWorkflowTest.php:289-304`).

### 1.3 Exact Current Locations of Colors and Logo in Public Section

#### A. Public Layout (`resources/views/public/layouts/app.blade.php`)
1. **Root Variables** (lines 20-39):
   - `--border-hover: #000000;`
   - `--accent-black: #000000;`
   - Currently monochrome; lacks brand red tokens.
2. **Top Navbar Header** (lines 61-70):
   - `.vercel-navbar`: white translucent background `rgba(255, 255, 255, 0.85)` with gray bottom border `--border-color: #EAEAEA`. Lacks top accent line.
3. **Active & Hover Navigation Links** (lines 80-91):
   - `.vercel-nav-link:hover` -> `color: var(--text-primary); background-color: var(--bg-subtle);`
   - `.vercel-nav-link.active` -> `color: var(--text-primary); background-color: #F0F0F0; font-weight: 600;`
4. **Primary & Outline Buttons** (lines 113-154):
   - `.vercel-btn-black` -> `background-color: #000000; border-color: #000000; color: #FFFFFF;` (Hover: `#262626`).
   - `.vercel-btn-outline:hover` -> `border-color: #000000; color: #000000;`
5. **Segmented Tabs** (lines 229-234):
   - `.vercel-tab-item.active` -> `background-color: #FFFFFF; color: #000000;`
6. **Card Hover Highlight** (lines 102-104):
   - `.vercel-card-hover:hover` -> `border-color: #A0A0A0;`
7. **Pagination Active Link**:
   - Currently uses uncustomized Bootstrap 5 default styles (`#0d6efd` blue or dark).
8. **Current Logo Occurrence** (lines 298-304):
   ```html
   <a href="{{ url('/') }}" class="d-flex align-items-center gap-2 text-decoration-none text-dark">
       <!-- Geometric Dart / Triangle Logo in Vercel Monochrome -->
       <svg width="22" height="22" viewBox="0 0 75 65" fill="#000000">
           <path d="M37.5 0L75 65H0L37.5 0Z"/>
       </svg>
       <span class="fw-bold tracking-tight" style="font-size: 0.95rem; letter-spacing: -0.03em;">MILEVSKÁ LIGA</span>
   </a>
   ```
   Currently uses an inline black triangle `<svg>`.
9. **Favicon Link** (`<head>` lines 3-18):
   - No explicit `<link rel="icon">` in public layout; falls back to default `/favicon.ico`.

#### B. Public Tournament View (`resources/views/public/tournament.blade.php`)
1. **Empty State Button** (line 19):
   - `<a href="{{ route('public.leaderboard') }}" class="vercel-btn-black">` (uses black button class).
2. **Playoff Badge** (line 36):
   - `<span class="vercel-badge" style="background-color: #000000; color: #FFFFFF; border-color: #000000;">Playoff fáze</span>`
3. **Winner Card on Podium** (lines 104-111):
   - `style="background: #000000; color: #FFFFFF; border-color: #000000; transform: translateY(-4px);"`
   - Black background for the champion card.
4. **Bracket Match Nodes - Winning Scores** (lines 203 & 220):
   - `<span class="font-mono text-center px-2 py-0.5 rounded {{ $p1Win ? 'bg-black text-white fw-bold' : 'bg-light text-secondary border' }}" ...>`
   - Uses `bg-black text-white`.
5. **Winning Player Row Bullet** (lines 199 & 212):
   - `<span class="text-dark me-1">&bull;</span>`

#### C. Public Tournaments List View (`resources/views/public/list.blade.php`)
1. **Header CTA Button** (line 17):
   - `<a href="{{ url('/') }}" class="vercel-btn-black" style="font-size: 0.8125rem;">` (uses black button class).
2. **Winner Info Block** (line 56):
   - `<div class="p-2 rounded mb-3 bg-light border d-flex align-items-center gap-2" ...>`
3. **Card Action Button** (line 64):
   - `<a href="{{ route('public.tournament.show', $t->id) }}" class="vercel-btn-outline w-100 justify-content-center" ...>`

#### D. Public Leaderboard View (`resources/views/public/leaderboard.blade.php`)
1. **Season Dropdown Active Item** (lines 26 & 33):
   - `class="dropdown-item {{ (!$isAllTime && $selectedYear === $year) ? 'active bg-dark' : '' }}"`
   - Uses Bootstrap `bg-dark`.
2. **Points Column Value** (lines 119 & 181):
   - `<td class="text-end font-mono fw-bold fs-6 text-dark">{{ $player->total_points }} b.</td>`

---

## 2. Logic Chain

1. **Brand Color Determination**:
   - Observation 1.1 shows the uploaded image features dart flights with dominant RGB `(201, 26, 23)` (`#C91A17`).
   - Establishing CSS custom properties `--brand-red: #c91a17`, `--brand-red-hover: #a81512`, `--brand-red-light: #fef2f2`, and `--brand-red-border: #fecaca` ensures exact chromatic harmony between the logo and UI components.
2. **Logo Asset Handling**:
   - The original image file is at `C:/Users/matty/.gemini/antigravity/brain/5c7198fa-4a95-46e3-8c06-710e8d39ecaf/.user_uploaded/media_1794778281276_cbc494bf.jpg`.
   - Observation 1.2 shows that `tests/Feature/ChallengerM1BrandingStressTest.php:183-212` explicitly validates the integrity of existing files `public/assets/images/favicon.png`, `public/assets/images/favicon.ico`, `public/assets/images/logo.svg`, and `public/assets/images/logo-mini.svg`.
   - Therefore, the worker MUST copy the supplied JPEG to a dedicated path: `public/assets/images/milevska-liga-logo.jpg`, and optionally create `public/assets/images/logo.png` / `public/assets/images/logo-main.jpg` without deleting or corrupting the files checked by test 5.
3. **Logo Display in Public Layout**:
   - In `resources/views/public/layouts/app.blade.php:298-304`, the current monochrome SVG triangle must be replaced with `<img src="{{ asset('assets/images/milevska-liga-logo.jpg') }}" alt="Milevská liga" class="rounded" style="height: 36px; width: auto; object-fit: contain;">`.
   - The sibling text `<span class="fw-bold tracking-tight" style="font-size: 0.95rem; letter-spacing: -0.03em;">MILEVSKÁ LIGA</span>` must be retained to maintain 100% compliance with `ChallengerM1BrandingStressTest.php:66`.
   - Adding `<link rel="icon" type="image/jpeg" href="{{ asset('assets/images/milevska-liga-logo.jpg') }}">` in `<head>` ensures the favicon matches the new brand.
4. **Primary Color Implementation**:
   - In `resources/views/public/layouts/app.blade.php`:
     - Update `.vercel-btn-black` to use `background-color: var(--brand-red); border-color: var(--brand-red);` (and hover to `var(--brand-red-hover)`). This automatically transforms all primary action buttons ("Administrace" header button, "Aktuální živý turnaj", "Zobrazit žebříček") into vibrant brand-red buttons without touching class names in dependent views.
     - Add `border-top: 3px solid var(--brand-red);` to `.vercel-navbar` for a refined sports-league brand frame.
     - Update `.vercel-nav-link.active` and `:hover` to use `color: var(--brand-red); background-color: var(--brand-red-light);`.
     - Update `.vercel-btn-outline:hover` to use `border-color: var(--brand-red); color: var(--brand-red) !important; background-color: var(--brand-red-light);`.
     - Update `.vercel-tab-item.active` to use `color: var(--brand-red); border-bottom: 2px solid var(--brand-red);`.
     - Update `.vercel-card-hover:hover` to use `border-color: var(--brand-red-border);`.
     - Add `.pagination .page-item.active .page-link` with `background-color: var(--brand-red); border-color: var(--brand-red);`.
5. **Component Highlights in Public Views**:
   - `tournament.blade.php`:
     - Playoff phase badge: `style="background-color: var(--brand-red, #c91a17); color: #FFFFFF; border-color: var(--brand-red, #c91a17);"`
     - 1st place podium card: `style="background: var(--brand-red, #c91a17); color: #FFFFFF; border-color: #a81512; transform: translateY(-4px); box-shadow: 0 8px 24px rgba(201, 26, 23, 0.25);"`
     - Bracket winning leg score pill: change `bg-black text-white` to `style="{{ $p1Win ? 'background-color: var(--brand-red, #c91a17); color: #ffffff;' : '' }}"`
   - `list.blade.php`:
     - Add `border-left: 4px solid var(--brand-red, #c91a17) !important;` to the winner summary card.
   - `leaderboard.blade.php`:
     - Change active dropdown season styling from `bg-dark` to `style="{{ ... ? 'background-color: var(--brand-red, #c91a17) !important; color: #fff !important;' : '' }}"`.
     - Highlight points with `style="color: var(--brand-red, #c91a17);"` for visual prominence.

---

## 3. Caveats

1. **PowerShell Script Execution Restriction**:
   - Running `npm run build` directly in PowerShell fails with `PSSecurityException` because `npm.ps1` execution is disabled on the host system.
   - **Resolution for Worker**: Any NPM command MUST be invoked via `cmd /c npm run build` (or `powershell -ExecutionPolicy Bypass -Command "npm run build"`).
2. **Build Dependency of Public Area**:
   - Because `resources/views/public/layouts/app.blade.php` delivers styles via internal CSS and Bootstrap 5 CDN rather than Vite's compiled bundle, view and CSS variable updates take effect immediately on HTTP requests without requiring an asset compilation step.
   - However, if the worker updates `resources/css/app.css` to define `@theme { --color-brand-red: #c91a17; }`, they must run `cmd /c npm run build` to update `public/build/manifest.json`.
3. **Preservation of Existing Test Assets**:
   - `ChallengerM1BrandingStressTest.php` checks that `public/assets/images/logo.svg` contains valid SVG and `favicon.png` has mime type `image/png`. Do not overwrite `logo.svg` with JPEG data.
4. **Textual Branding Requirements**:
   - The string `MILEVSKÁ LIGA` must remain adjacent to the logo in the public navbar (`ChallengerM1BrandingStressTest::test_navigation_headers_branding`).

---

## 4. Conclusion & Actionable Worker Specifications

### File 1: Copy Image Asset
- **Source**: `C:/Users/matty/.gemini/antigravity/brain/5c7198fa-4a95-46e3-8c06-710e8d39ecaf/.user_uploaded/media_1794778281276_cbc494bf.jpg`
- **Destination**: `c:\xampp\htdocs\resulto\public\assets\images\milevska-liga-logo.jpg`
- **Action**: Copy the file into `public/assets/images/`.

### File 2: `resources/views/public/layouts/app.blade.php`
- **Changes**:
  1. Add `<link rel="icon" type="image/jpeg" href="{{ asset('assets/images/milevska-liga-logo.jpg') }}">` in `<head>`.
  2. In `<style>` `:root`, add:
     ```css
     --brand-red: #c91a17;
     --brand-red-hover: #a81512;
     --brand-red-light: #fef2f2;
     --brand-red-border: #fecaca;
     --border-hover: var(--brand-red);
     ```
  3. In `.vercel-navbar`, add `border-top: 3px solid var(--brand-red);`.
  4. In `.vercel-nav-link:hover` and `.vercel-nav-link.active`, set `color: var(--brand-red); background-color: var(--brand-red-light);`.
  5. In `.vercel-btn-black`, change background and border to `var(--brand-red);` and hover to `var(--brand-red-hover);`.
  6. In `.vercel-btn-outline:hover`, change border and text to `var(--brand-red);` and background to `var(--brand-red-light);`.
  7. In `.vercel-tab-item.active`, set `color: var(--brand-red); border-bottom: 2px solid var(--brand-red);`.
  8. In `.vercel-card-hover:hover`, set `border-color: var(--brand-red-border);`.
  9. Add pagination styling:
     ```css
     .pagination .page-item.active .page-link {
         background-color: var(--brand-red) !important;
         border-color: var(--brand-red) !important;
         color: #FFFFFF !important;
     }
     .pagination .page-link {
         color: var(--text-primary);
     }
     .pagination .page-link:hover {
         color: var(--brand-red);
     }
     ```
  10. Replace lines 298-304 (`<!-- Geometric Dart / Triangle Logo... -->` `<svg>...</svg>`) with:
      ```html
      <img src="{{ asset('assets/images/milevska-liga-logo.jpg') }}" alt="Milevská liga" class="rounded" style="height: 36px; width: auto; object-fit: contain;">
      ```
      (Retain `<span class="fw-bold tracking-tight" style="font-size: 0.95rem; letter-spacing: -0.03em;">MILEVSKÁ LIGA</span>`).

### File 3: `resources/views/public/tournament.blade.php`
- **Changes**:
  1. Line 36 (Playoff badge): Replace `#000000` with `var(--brand-red, #c91a17)`.
  2. Line 104 (Podium 1st place card): Replace `background: #000000; ... border-color: #000000;` with `background: var(--brand-red, #c91a17); color: #FFFFFF; border-color: #a81512; transform: translateY(-4px); box-shadow: 0 8px 24px rgba(201, 26, 23, 0.25);`.
  3. Lines 203 & 220 (Bracket score indicator for winner): Replace `bg-black text-white` with `style="{{ $p1Win ? 'background-color: var(--brand-red, #c91a17); color: #ffffff;' : '' }}"`.
  4. Lines 199 & 212 (Winner bullet indicator): Style bullet with `color: var(--brand-red, #c91a17);`.

### File 4: `resources/views/public/list.blade.php`
- **Changes**:
  1. Line 56 (Winner box): Add `border-left: 4px solid var(--brand-red, #c91a17) !important;`.

### File 5: `resources/views/public/leaderboard.blade.php`
- **Changes**:
  1. Lines 26 & 33 (Dropdown items): Replace `bg-dark` with `style="{{ ... ? 'background-color: var(--brand-red, #c91a17) !important; color: #fff !important;' : '' }}"`.
  2. Lines 119 & 181 (Points column): Add `style="color: var(--brand-red, #c91a17);"`.

---

## 5. Verification Method

To verify the changes independently:

1. **Test Suite Execution**:
   ```powershell
   php artisan test
   ```
   Must pass all tests (specifically `ChallengerM1BrandingStressTest` and `PublicAndAdminWorkflowTest`).
2. **HTTP Response & Content Inspection**:
   ```powershell
   php -r "require 'vendor/autoload.php'; \$app = require_once 'bootstrap/app.php'; \$kernel = \$app->make(Illuminate\Contracts\Http\Kernel::class); \$response = \$kernel->handle(Illuminate\Http\Request::create('/', 'GET')); echo 'Status: ' . \$response->getStatusCode() . PHP_EOL; echo 'Contains Logo Image: ' . (strpos(\$response->getContent(), 'milevska-liga-logo.jpg') !== false ? 'YES' : 'NO') . PHP_EOL; echo 'Contains Brand Red: ' . (strpos(\$response->getContent(), '#c91a17') !== false ? 'YES' : 'NO') . PHP_EOL;"
   ```
3. **Asset Verification**:
   ```powershell
   Test-Path public/assets/images/milevska-liga-logo.jpg
   ```
   Must return `True` and file size must match `844x706` JPEG (~100 KB).
4. **Vite Build (if applicable)**:
   ```powershell
   cmd /c npm run build
   ```
   Must exit with code 0.
