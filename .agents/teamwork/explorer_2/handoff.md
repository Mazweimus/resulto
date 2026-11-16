# Admin Area Visual Style, Color Palette & Identity Investigation Report

## 1. Observation

### 1.1 Objective & Input Context
- **Objective**: Investigate all visual styles, colors, and logo/profile image occurrences in the ADMIN area of Resulto. Recommend exact changes and file targets needed to switch the admin area to a modern red brand color (consistent with the public area) and update the logo.
- **Supplied Asset**: `C:/Users/matty/.gemini/antigravity/brain/5c7198fa-4a95-46e3-8c06-710e8d39ecaf/.user_uploaded/media_1794778281276_cbc494bf.jpg`.
- **Image Specifications & Color Extraction** (verified via `System.Drawing.Bitmap`):
  - Dimensions: `844px` wide × `706px` high (Aspect ratio: `1.195 : 1`).
  - Dominant red pixel cluster in dart flights and accents:
    - Dominant mode: `#C91A17` (26,456 sampled pure red pixels).
    - Average red: `RGB (198.6, 34.5, 32.3)` -> `#C72220`.
    - Harmonious red palette tokens:
      - Primary Solid Brand Red: `#C91A17` (RGB: `201, 26, 23`)
      - Brand Red Hover / Dark Shade: `#A81512` (RGB: `168, 21, 18`)
      - Brand Red Gradient Start: `#EF4444` (Tailwind red-500) or `#E52E2A`
      - Brand Red Gradient End: `#C91A17` (Image primary red)
      - Brand Red Light Tint (backgrounds): `#FEF2F2` (replaces `#f1e9ff`, `#faf9ff`, `#f7f4fd`)
      - Brand Red Border Accent: `#FECACA` (replaces `#d4beff`, `#ebedf2`)

### 1.2 Admin Architecture & Style Delivery System
- **Framework & Foundation**:
  - The admin area is built on Laravel 11 Blade templates utilizing Bootstrap 5 and the **Bootstrapdash "Purple / Corona" admin dashboard template**.
  - It does **not** use Filament or Nova.
  - Master Admin Layout: `resources/views/layouts/app.blade.php`.
  - Admin Sidebar Component: `resources/views/components/sidebar.blade.php` (included as `<x-sidebar />` in `layouts/app.blade.php:207`).
  - Auth Views: `resources/views/auth/login.blade.php` and `resources/views/auth/register.blade.php` share the same visual branding, layout stylesheet (`public/assets/css/style.css`), vendor bundles, and typography.
- **CSS Delivery Mechanism**:
  - `layouts/app.blade.php:19` imports `public/assets/css/style.css` (`<link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">`).
  - `layouts/app.blade.php:22-112` contains an internal `<style>` block configuring sidebar fixation, scrollbar styling, brand font properties, and hover effects.
  - Views push page-specific CSS into `@push('styles')` which is rendered by `@stack('styles')` in `layouts/app.blade.php:113`.
  - SCSS source files exist in `public/assets/scss/`, specifically `public/assets/scss/light/_variables.scss` and `public/assets/scss/_variables.scss`.
- **Existing Automated Test Constraints** (127 tests, 1,473 assertions passing):
  - `tests/Feature/ChallengerM1BrandingStressTest.php:180-212` explicitly asserts that existing files `public/assets/images/favicon.png`, `public/assets/images/favicon.ico`, `public/assets/images/logo.svg`, and `public/assets/images/logo-mini.svg` exist and are uncorrupted.
  - `tests/Feature/ChallengerM1BrandingStressTest.php:66` and `tests/Feature/PublicAndAdminWorkflowTest.php:322-335` verify that `<title>` tags and navigation headers in both public and admin display `MILEVSKÁ LIGA`.
  - `tests/Feature/PublicAndAdminWorkflowTest.php:309-317` verifies that the admin navigation contains the link "Zpět na veřejný web" pointing to `url('/')`.

---

### 1.3 Exact Current Locations of Primary Colors & Accents in Admin

The admin area currently uses a purple theme based on primary color `#b66dff` (RGB: `182, 109, 255`) and gradient `#da8cff` to `#9a55ff`.

#### A. Master Stylesheet (`public/assets/css/style.css`)
- **Root CSS Variables**:
  - Line 8385: `--bs-primary: #b66dff;`
  - Line 8393: `--bs-primary-rgb: 182, 109, 255;`
- **Primary Buttons (`.btn-primary`, `.btn-gradient-primary`, `.btn-outline-primary`)**:
  - Lines 11431-11443: `--bs-btn-bg: #b66dff; --bs-btn-border-color: #b66dff;`
  - Lines 11566-11578: `--bs-btn-color: #b66dff; --bs-btn-border-color: #b66dff; --bs-btn-hover-bg: #b66dff; --bs-btn-focus-shadow-rgb: 182, 109, 255; --bs-btn-active-bg: #b66dff;`
  - Lines 22259-22292: `.btn-inverse-primary` (`background-color: rgba(182, 109, 255, 0.2); color: #b66dff;`), `.btn-primary` (`background: #b66dff; border-color: #b66dff;`)
  - Lines 22593-22605: `.btn-gradient-primary` (`background: linear-gradient(to right, #da8cff, #9a55ff);`)
  - Line 22296: `.btn-outline-primary:hover` (`background: linear-gradient(to right, #da8cff, #9a55ff);`)
- **Sidebar Highlights & Active Navigation Items**:
  - Lines 25742, 25746:
    ```css
    .sidebar .nav .nav-item.active > .nav-link .menu-title { color: #b66dff; }
    .sidebar .nav .nav-item.active > .nav-link i { color: #b66dff; }
    ```
  - Line 25836:
    ```css
    .sidebar .nav.sub-menu .nav-item .nav-link.active { color: #b66dff; }
    ```
  - Line 25874:
    ```css
    .sidebar-dark .sidebar .nav .nav-item.active > .nav-link .menu-title { color: #b66dff; }
    ```
- **Badges**:
  - Line 21586: `.badge-primary { background: #b66dff; }`
  - Line 21629: `.badge-outline-primary { color: #b66dff; border: 1px solid #b66dff; }`
  - Line 21848: `.badge-gradient-primary { background: linear-gradient(to right, #da8cff, #9a55ff); color: #ffffff; }`
  - Line 21889: `.badge-inverse-primary { color: #b66dff; }`
- **Backgrounds, Utilities & Typography**:
  - Line 21213: `.bg-gradient-primary { background: linear-gradient(to right, #da8cff, #9a55ff) !important; }`
  - Line 21154: `.text-primary { color: #b66dff !important; }`
- **Forms, Checkboxes, Radios & Focus**:
  - Line 23152: `.form-control:focus { border: 1px solid #b66dff; }`
  - Lines 23351, 23421, 23450: `.form-check input[type=checkbox]:checked + .input-helper:before, .form-check input[type=radio]:checked + .input-helper:before { background: linear-gradient(to right, #da8cff, #9a55ff); }`
  - Lines 23600-23694: Select2 / Datepicker outline focus `#b66dff`
- **Pagination**:
  - Lines 20794, 20798: `.page-item.active .page-link { border-color: #b66dff; background-color: #b66dff; }`
- **Tabs**:
  - Lines 22858-22883: Nav tabs active `#b66dff`
  - Lines 24743-24750: `.pws_tabs_container .pws_tab_active { background: linear-gradient(to right, #da8cff, #9a55ff); }`

#### B. Master Admin Layout (`resources/views/layouts/app.blade.php`)
- Lines 23-27:
  ```css
  .navbar .navbar-brand-wrapper .navbar-brand {
      color: #b66dff;
  }
  ```
- Line 44:
  ```css
  .bracket-node:hover {
      box-shadow: 0 4px 15px rgba(182,109,255,0.15);
  }
  ```
- Lines 77, 81:
  ```css
  .sidebar::-webkit-scrollbar-thumb {
      background: rgba(182, 109, 255, 0.25);
  }
  .sidebar::-webkit-scrollbar-thumb:hover {
      background: rgba(182, 109, 255, 0.6);
  }
  ```
- Line 122:
  ```html
  <span class="fs-4 fw-bold" style="background: linear-gradient(to right, #da8cff, #9a55ff); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">MILEVSKÁ LIGA</span>
  ```
- Line 134: `<span class="badge badge-gradient-primary py-2 px-3">`
- Line 141: `<a ... class="btn btn-sm btn-outline-primary ...">`
- Line 148: Navbar profile avatar container: `<div class="nav-profile-img ... bg-gradient-primary ...">`

#### C. Admin Sidebar Component (`resources/views/components/sidebar.blade.php`)
- Line 5: Sidebar user profile avatar container: `<div class="nav-profile-image ... bg-gradient-primary ...">`
- Lines 17, 24, 32, 47, 55, 61, 64, 69, 74, 83, 89, 92, 97, 106, 112, 125, 130: Navigation item `active` states and sub-menu open states mapped to `#b66dff` in `style.css`.

#### D. Authentication Views (`resources/views/auth/login.blade.php` & `register.blade.php`)
- Lines 25-26 in both files:
  - `<i class="mdi mdi-bullseye-arrow text-primary me-2 fs-1"></i>`
  - `<span class="fs-2 fw-bold" style="background: linear-gradient(to right, #da8cff, #9a55ff); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">MILEVSKÁ LIGA</span>`
- Line 80 in both files:
  - `<button type="submit" class="btn btn-gradient-primary btn-lg ...">`
- Line 86 in both files:
  - `<a href="..." class="text-primary fw-bold">`

#### E. Admin Dashboard (`resources/views/main.blade.php`)
- Line 8: `<span class="page-title-icon bg-gradient-primary text-white me-2">`
- Line 15: `<i class="mdi mdi-trophy text-primary align-middle ms-1"></i>`
- Line 25: Metric Card 1 (Celkem turnajů): `<div class="card bg-gradient-primary card-img-holder text-white">`
- Lines 79, 186, 226: Card titles: `<h4 class="card-title text-primary ...">`
- Lines 85, 105, 167, 211, 261, 293: Buttons: `.btn-gradient-primary`
- Line 92: History tournament box: `style="background: #faf9ff;"` (purple-tinted background)
- Lines 121, 137, 153: Gender badge: `bg-primary`
- Line 229: Badge: `badge-gradient-primary`
- Line 274: Score edit modal header: `bg-gradient-primary text-white`

#### F. Tournament Views
1. `resources/views/tournaments/index.blade.php`:
   - Line 8: `page-title-icon bg-gradient-primary`
   - Lines 30, 100: `btn-outline-primary`
   - Lines 33, 109, 127: `btn-gradient-primary`
   - Line 144: Pagination (`pagination::bootstrap-5`) with active link styling `#b66dff`
2. `resources/views/tournaments/create.blade.php`:
   - Lines 17-19: `.selected-player-item:hover { border-color: #b66dff; background: #fafbff; }`
   - Lines 50, 53: `.player-table-row:hover { background-color: #f7f4fd !important; }`, `.is-selected { background-color: #f0eaff !important; }`
   - Lines 93-94: `.group-dropzone.drag-over { background-color: #f3ecff !important; border-color: #b66dff !important; }`
   - Line 102: `page-title-icon bg-gradient-primary`
   - Lines 114, 299, 376, 377, 378: `btn-outline-primary`
   - Lines 140, 152, 169, 190, 335, 345, 370, 384, 425, 461, 479, 490: `text-primary`
   - Lines 238, 258: `border border-primary`
   - Lines 241, 261, 720: `bg-primary`
   - Lines 296, 504: `btn-gradient-primary`
   - Line 625: `table-primary is-selected`
   - Line 683: `badge badge-gradient-primary`
3. `resources/views/tournaments/edit.blade.php`:
   - Line 8: `page-title-icon bg-gradient-primary`
   - Lines 28, 59, 73, 86, 101: `text-primary`
   - Line 148: `btn-gradient-primary`
4. `resources/views/tournaments/play.blade.php` & `show.blade.php`:
   - Lines 59-63: `.header-winners { background: #f1e9ff; color: #7922ff; border: 1px solid #d4beff; }` (purple winner header)
   - Lines 91-93: `.match-card.scheduled { border-left: 4px solid #b66dff; }` (purple match accent)
   - Lines 120-126: `.podium-box { border: 2px solid #b66dff; box-shadow: 0 6px 20px rgba(182, 109, 255, 0.15); }`
   - Lines 299, 363: `style="background: #faf9ff;"` and `style="background: #faf8ff;"`
   - Lines 189, 210, 216, 217, 241, 247, 303, 348, 367, 368, 376, 397, 439, 440, 452, 464, 469, 515, 553, 569, 598, 599, 601: `text-primary`, `border-primary`, `bg-primary`, `btn-outline-primary`, `btn-gradient-primary`, `badge-gradient-primary`
5. `resources/views/tournaments/partials/match-card.blade.php`:
   - Line 17: `border-primary`
   - Line 29: `text-primary`
   - Lines 52, 94: `badge bg-primary`
   - Lines 273, 275: `text-primary`
   - Line 281: `btn-outline-primary`, `btn-gradient-primary`
   - Line 305: `modal-header bg-gradient-primary text-white`
   - Lines 317, 327: `bg-primary`
   - Line 334: `btn-gradient-primary`
6. `resources/views/tournaments/groups/create.blade.php` & `show.blade.php`:
   - In `groups/create.blade.php`: Lines 17, 52, 53, 71, 105: `#b66dff`, `rgba(182, 109, 255, 0.2)`
   - In `groups/show.blade.php`: Line 101 (`box-shadow: inset 0 0 0 2px #b66dff !important;`), Lines 215-216 (`border-color: #b66dff; box-shadow: 0 0 0 0.2rem rgba(182, 109, 255, 0.25);`)

#### G. Players & Leaderboard Views
- `resources/views/players/index.blade.php`: Line 8 (`page-title-icon bg-gradient-primary`), Line 23 (Metric card `bg-gradient-primary`), Lines 65, 112 (`btn-gradient-primary`, `btn-outline-primary`)
- `resources/views/players/create.blade.php` & `edit.blade.php`: Line 8 (`page-title-icon bg-gradient-primary`), Line 27 (`text-primary`), Line 76 (`btn-gradient-primary`)
- `resources/views/leaderboard/index.blade.php`: Line 8 (`page-title-icon bg-gradient-primary`), Line 23 (Metric card `bg-gradient-primary`), Lines 61, 84, 104, 163, 206, 227, 234, 239 (`text-primary`, `btn-gradient-primary`, `bg-gradient-primary`, `bg-primary-subtle text-primary`)

---

### 1.4 Exact Current Locations of Logo & Profile Picture in Admin

1. **Admin Navbar Brand Logo (`resources/views/layouts/app.blade.php:120-127`)**:
   ```html
   <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-start">
       <a class="navbar-brand brand-logo d-flex align-items-center text-decoration-none" href="{{ url('/') }}">
           <i class="mdi mdi-bullseye-arrow text-primary me-2 fs-3"></i>
           <span class="fs-4 fw-bold" style="background: linear-gradient(to right, #da8cff, #9a55ff); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">MILEVSKÁ LIGA</span>
       </a>
       <a class="navbar-brand brand-logo-mini" href="{{ url('/') }}">
           <i class="mdi mdi-bullseye-arrow text-primary fs-3"></i>
       </a>
   </div>
   ```
   - Current state: Icon + text with purple gradient. Currently lacks an `<img>` tag.
   - Associated CSS: `style.css:25183-25198` (.navbar .navbar-brand-wrapper .navbar-brand img has `height: 28px; width: calc(260px - 120px)` and .brand-logo-mini img has `height: 28px`).
2. **Admin Navbar User Profile Avatar (`resources/views/layouts/app.blade.php:147-154`)**:
   ```html
   <li class="nav-item nav-profile dropdown">
       <a class="nav-link dropdown-toggle" id="profileDropdown" href="#" data-bs-toggle="dropdown" aria-expanded="false">
           <div class="nav-profile-img d-inline-flex align-items-center justify-content-center bg-gradient-primary rounded-circle text-white me-2" style="width: 32px; height: 32px;">
               <i class="mdi mdi-account"></i>
           </div>
           <div class="nav-profile-text">
               <p class="mb-1 text-black">{{ auth()->check() ? auth()->user()->name : 'Host / Šipkař' }}</p>
           </div>
       </a>
   ```
   - Current state: 32×32px circular container with `bg-gradient-primary` and `mdi-account` icon.
3. **Admin Sidebar User Profile Avatar (`resources/views/components/sidebar.blade.php:3-14`)**:
   ```html
   <li class="nav-item nav-profile">
       <a href="{{ url('/') }}" class="nav-link">
           <div class="nav-profile-image d-flex align-items-center justify-content-center bg-gradient-primary rounded-circle text-white shadow-sm" style="width: 42px; height: 42px;">
               <i class="mdi mdi-account fs-4"></i>
           </div>
           <div class="nav-profile-text d-flex flex-column ms-3">
               <span class="font-weight-bold mb-1">{{ auth()->check() ? auth()->user()->name : 'Host / Návštěvník' }}</span>
               <span class="text-secondary text-small">{{ auth()->check() ? auth()->user()->email : 'Veřejná sekce' }}</span>
           </div>
           <i class="mdi mdi-bullseye-arrow text-success nav-profile-badge"></i>
       </a>
   </li>
   ```
   - Current state: 42×42px circular container with `bg-gradient-primary` and `mdi-account fs-4` icon.
   - Associated CSS: `style.css:25752-25763` (`.sidebar .nav .nav-item.nav-profile .nav-link .nav-profile-image img { width: 44px; height: 44px; border-radius: 100%; }`).
4. **Auth Screens Logo (`resources/views/auth/login.blade.php:23-28` & `resources/views/auth/register.blade.php:23-28`)**:
   ```html
   <div class="brand-logo text-center mb-4">
       <a href="{{ url('/') }}" class="text-decoration-none d-inline-flex align-items-center">
           <i class="mdi mdi-bullseye-arrow text-primary me-2 fs-1"></i>
           <span class="fs-2 fw-bold" style="background: linear-gradient(to right, #da8cff, #9a55ff); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">MILEVSKÁ LIGA</span>
       </a>
       <p class="text-muted text-small mt-1 mb-0">Darts Tournament Manager</p>
   </div>
   ```
   - Current state: Icon + purple gradient text.
5. **Favicon in Admin & Auth (`layouts/app.blade.php:20`, `login.blade.php:14`, `register.blade.php:14`)**:
   - `<link rel="shortcut icon" href="{{ asset('assets/images/favicon.png') }}" />`

---

## 2. Logic Chain

1. **Color Harmony Alignment**:
   - The user requested modern red brand styling across both public and admin sections.
   - Color sampling of the user's uploaded logo proves that `#C91A17` is the primary authentic red.
   - Public area analysis (Explorer 1) adopted `#C91A17` as `--brand-red`.
   - Applying the identical red palette (`#C91A17` solid, `linear-gradient(to right, #EF4444, #C91A17)` gradient, `#FEF2F2` tint, `#FECACA` border accent) guarantees consistent visual identity between the public view and admin management interface.
2. **Clean & Robust CSS Override Strategy**:
   - The Bootstrapdash template in admin utilizes hundreds of Bootstrap utility classes (`bg-gradient-primary`, `text-primary`, `btn-gradient-primary`, `btn-outline-primary`, `badge-gradient-primary`, etc.) throughout its views.
   - Editing all 26,000 lines of `public/assets/css/style.css` manually could introduce regressions in untested components.
   - The optimal, fail-safe engineering approach is a **Two-Tier Style Strategy**:
     - **Tier 1 (Master Layout Overrides)**: In `resources/views/layouts/app.blade.php` within `<style>`, declare `:root` variables `--bs-primary: #C91A17; --bs-primary-rgb: 201, 26, 23;` and override `.bg-gradient-primary`, `.btn-gradient-primary`, `.btn-outline-primary`, `.btn-primary`, `.text-primary`, `.badge-gradient-primary`, `.sidebar .nav .nav-item.active`, form focus, and scrollbars. This immediately converts all existing admin views without modifying every single Blade view!
     - **Tier 2 (Targeted CSS & Scoped Fixes)**: Update root variables in `public/assets/css/style.css` (lines 8385, 8393, 21213, 21848, 22296, 22596, 22605) and targeted template inline styles in `tournaments/play.blade.php`, `tournaments/show.blade.php`, and `tournaments/create.blade.php` (such as `.header-winners` and `.selected-player-item:hover`) where hardcoded `#b66dff` or `#f1e9ff` are used.
3. **Image Asset Placement & Preservation of Existing Tests**:
   - `tests/Feature/ChallengerM1BrandingStressTest.php:180-212` strictly asserts that `public/assets/images/logo.svg`, `public/assets/images/logo-mini.svg`, `public/assets/images/favicon.png`, and `public/assets/images/favicon.ico` exist and are uncorrupted.
   - The worker MUST copy the supplied file `media_1794778281276_cbc494bf.jpg` to `public/assets/images/milevska-liga-logo.jpg`.
   - Do NOT overwrite `logo.svg` with JPEG data.
4. **Logo & Avatar Integration**:
   - In `layouts/app.blade.php:120-127`:
     - In `brand-logo`, include `<img src="{{ asset('assets/images/milevska-liga-logo.jpg') }}" alt="Milevská liga" style="height: 38px; width: auto; object-fit: contain;" class="me-2 rounded">` alongside the required text `<span class="fs-4 fw-bold" style="background: linear-gradient(to right, #EF4444, #C91A17); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">MILEVSKÁ LIGA</span>`.
     - In `brand-logo-mini`, include `<img src="{{ asset('assets/images/milevska-liga-logo.jpg') }}" alt="ML" style="height: 32px; width: auto; object-fit: contain;" class="rounded">`.
   - In `components/sidebar.blade.php:4-7`:
     - Embed the logo as the profile picture: `<div class="nav-profile-image d-flex align-items-center justify-content-center rounded-circle shadow-sm overflow-hidden me-2" style="width: 42px; height: 42px; min-width: 42px;"><img src="{{ asset('assets/images/milevska-liga-logo.jpg') }}" alt="Milevská liga" style="width: 100%; height: 100%; object-fit: cover;"></div>`.
   - In `layouts/app.blade.php:147-151`:
     - Embed the logo into the top navbar profile dropdown: `<div class="nav-profile-img d-inline-flex align-items-center justify-content-center rounded-circle overflow-hidden me-2" style="width: 32px; height: 32px; min-width: 32px;"><img src="{{ asset('assets/images/milevska-liga-logo.jpg') }}" alt="Profil" style="width: 100%; height: 100%; object-fit: cover;"></div>`.
   - In `auth/login.blade.php` & `register.blade.php`:
     - Add `<img src="{{ asset('assets/images/milevska-liga-logo.jpg') }}" alt="Milevská liga" class="mb-3 rounded shadow-sm" style="max-height: 85px; width: auto; object-fit: contain;">` above or beside the title and update the gradient text to red.

---

## 3. Caveats

1. **Preservation of Existing Assets & Tests**:
   - `ChallengerM1BrandingStressTest::test_graphic_logo_assets_exist_and_uncorrupted` strictly checks the file size and mime types of `favicon.png`, `favicon.ico`, `logo.svg`, and `logo-mini.svg`. Do NOT delete, rename, or overwrite these files.
2. **Textual Brand Name Verification**:
   - `ChallengerM1BrandingStressTest::test_navigation_headers_branding` and `PublicAndAdminWorkflowTest::test_layouts_display_milevska_liga_branding` assert that the string `MILEVSKÁ LIGA` is directly visible in the rendered HTML of `layouts/app.blade.php`. Keep the text adjacent to the `<img>` tag in the navbar brand.
3. **Bidirectional Navigation Requirement**:
   - `PublicAndAdminWorkflowTest::test_admin_navigation_contains_link_back_to_public_web` asserts that `layouts/app.blade.php` and `components/sidebar.blade.php` contain the exact text "Zpět na veřejný web" pointing to `url('/')`. Do not alter this link text or URL.
4. **View Cache Invalidation**:
   - Laravel compiles Blade templates into `storage/framework/views/`. After editing Blade files, the Worker must execute `php artisan view:clear` to avoid serving cached views.
5. **CLI Command Execution in Windows/PowerShell**:
   - PowerShell security policies may restrict `.ps1` execution. Any build command or script should be run via `cmd /c npm run build` or with `-ExecutionPolicy Bypass`.

---

## 4. Conclusion & Actionable Worker Specifications

### File 1: Asset Placement
- **Source**: `C:/Users/matty/.gemini/antigravity/brain/5c7198fa-4a95-46e3-8c06-710e8d39ecaf/.user_uploaded/media_1794778281276_cbc494bf.jpg`
- **Destination**: `c:\xampp\htdocs\resulto\public\assets\images\milevska-liga-logo.jpg`
- **Action**: Copy the file into `public/assets/images/`.

---

### File 2: Master Admin Layout (`resources/views/layouts/app.blade.php`)
- **Action 1 (Brand Logo in Navbar)**:
  Replace lines 120-127 with:
  ```html
  <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-start">
      <a class="navbar-brand brand-logo d-flex align-items-center text-decoration-none" href="{{ url('/') }}">
          <img src="{{ asset('assets/images/milevska-liga-logo.jpg') }}" alt="Milevská liga" class="rounded me-2" style="height: 38px; width: auto; object-fit: contain;">
          <span class="fs-4 fw-bold" style="background: linear-gradient(to right, #EF4444, #C91A17); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">MILEVSKÁ LIGA</span>
      </a>
      <a class="navbar-brand brand-logo-mini" href="{{ url('/') }}">
          <img src="{{ asset('assets/images/milevska-liga-logo.jpg') }}" alt="ML" class="rounded" style="height: 32px; width: auto; object-fit: contain;">
      </a>
  </div>
  ```
- **Action 2 (User Profile Avatar in Top Navbar)**:
  Replace lines 147-151 with:
  ```html
  <li class="nav-item nav-profile dropdown">
      <a class="nav-link dropdown-toggle" id="profileDropdown" href="#" data-bs-toggle="dropdown" aria-expanded="false">
          <div class="nav-profile-img d-inline-flex align-items-center justify-content-center rounded-circle overflow-hidden shadow-sm me-2" style="width: 32px; height: 32px; min-width: 32px;">
              <img src="{{ asset('assets/images/milevska-liga-logo.jpg') }}" alt="Profil" style="width: 100%; height: 100%; object-fit: cover;">
          </div>
          <div class="nav-profile-text">
              <p class="mb-1 text-black">{{ auth()->check() ? auth()->user()->name : 'Host / Šipkař' }}</p>
          </div>
      </a>
  ```
- **Action 3 (Comprehensive Red Theme Overrides in `<style>`)**:
  In lines 22-112, add:
  ```css
  :root {
      --bs-primary: #C91A17;
      --bs-primary-rgb: 201, 26, 23;
      --brand-red: #C91A17;
      --brand-red-hover: #A81512;
      --brand-red-light: #FEF2F2;
      --brand-red-border: #FECACA;
      --brand-gradient: linear-gradient(to right, #EF4444, #C91A17);
  }

  /* 1. Global Red Brand Overrides */
  .text-primary {
      color: #C91A17 !important;
  }
  .bg-gradient-primary {
      background: linear-gradient(to right, #EF4444, #C91A17) !important;
  }
  .badge-gradient-primary {
      background: linear-gradient(to right, #EF4444, #C91A17) !important;
      color: #ffffff !important;
  }
  .bg-primary {
      background-color: #C91A17 !important;
  }
  .border-primary {
      border-color: #C91A17 !important;
  }

  /* 2. Buttons */
  .btn-gradient-primary {
      background: linear-gradient(to right, #EF4444, #C91A17) !important;
      border: 0 !important;
      color: #ffffff !important;
  }
  .btn-gradient-primary:hover, .btn-gradient-primary:focus, .btn-gradient-primary:active {
      background: linear-gradient(to right, #DC2626, #A81512) !important;
      color: #ffffff !important;
  }
  .btn-outline-primary {
      color: #C91A17 !important;
      border-color: #C91A17 !important;
  }
  .btn-outline-primary:hover, .btn-outline-primary:focus, .btn-outline-primary:active {
      background: linear-gradient(to right, #EF4444, #C91A17) !important;
      border-color: #C91A17 !important;
      color: #ffffff !important;
  }
  .btn-primary {
      background-color: #C91A17 !important;
      border-color: #C91A17 !important;
  }
  .btn-primary:hover, .btn-primary:focus, .btn-primary:active {
      background-color: #A81512 !important;
      border-color: #A81512 !important;
  }

  /* 3. Sidebar Active State & Navbar Brand */
  .navbar .navbar-brand-wrapper .navbar-brand {
      font-weight: 700;
      letter-spacing: 0.5px;
      color: #C91A17 !important;
  }
  .sidebar .nav .nav-item.active > .nav-link .menu-title {
      color: #C91A17 !important;
      font-family: "ubuntu-medium", sans-serif;
  }
  .sidebar .nav .nav-item.active > .nav-link i {
      color: #C91A17 !important;
  }
  .sidebar .nav.sub-menu .nav-item .nav-link.active {
      color: #C91A17 !important;
  }

  /* 4. Interactive Hovers & Scrollbars */
  .sidebar::-webkit-scrollbar-thumb {
      background: rgba(201, 26, 23, 0.25) !important;
  }
  .sidebar::-webkit-scrollbar-thumb:hover {
      background: rgba(201, 26, 23, 0.6) !important;
  }
  .bracket-node:hover {
      box-shadow: 0 4px 15px rgba(201, 26, 23, 0.15) !important;
  }

  /* 5. Form controls & Pagination */
  .form-control:focus, .form-select:focus {
      border-color: #C91A17 !important;
      box-shadow: 0 0 0 0.2rem rgba(201, 26, 23, 0.25) !important;
  }
  .form-check .form-check-label input[type=checkbox]:checked + .input-helper:before,
  .form-check .form-check-label input[type=radio]:checked + .input-helper:before {
      background: linear-gradient(to right, #EF4444, #C91A17) !important;
      border-width: 0 !important;
  }
  .pagination .page-item.active .page-link {
      background-color: #C91A17 !important;
      border-color: #C91A17 !important;
      color: #ffffff !important;
  }
  ```

---

### File 3: Admin Sidebar Component (`resources/views/components/sidebar.blade.php`)
- **Action (User Profile Avatar in Sidebar Header)**:
  Replace lines 3-7 with:
  ```html
  <li class="nav-item nav-profile">
    <a href="{{ url('/') }}" class="nav-link">
      <div class="nav-profile-image d-flex align-items-center justify-content-center rounded-circle shadow-sm overflow-hidden" style="width: 42px; height: 42px; min-width: 42px;">
        <img src="{{ asset('assets/images/milevska-liga-logo.jpg') }}" alt="Milevská liga" style="width: 100%; height: 100%; object-fit: cover;">
      </div>
  ```

---

### File 4: Authentication Views (`resources/views/auth/login.blade.php` & `register.blade.php`)
- **Action 1 (Brand Logo & Text Gradient)**:
  In lines 23-28 of both `login.blade.php` and `register.blade.php`:
  ```html
  <div class="brand-logo text-center mb-4">
      <a href="{{ url('/') }}" class="text-decoration-none d-flex flex-column align-items-center">
          <img src="{{ asset('assets/images/milevska-liga-logo.jpg') }}" alt="Milevská liga" class="mb-2 rounded shadow-sm" style="max-height: 80px; width: auto; object-fit: contain;">
          <span class="fs-2 fw-bold" style="background: linear-gradient(to right, #EF4444, #C91A17); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">MILEVSKÁ LIGA</span>
      </a>
      <p class="text-muted text-small mt-1 mb-0">Darts Tournament Manager</p>
  </div>
  ```
- **Action 2 (Scoped Red Button & Link Overrides)**:
  Add in `<head>` of both auth templates:
  ```html
  <style>
      .btn-gradient-primary {
          background: linear-gradient(to right, #EF4444, #C91A17) !important;
          border: 0 !important;
      }
      .btn-gradient-primary:hover {
          background: linear-gradient(to right, #DC2626, #A81512) !important;
      }
      .text-primary {
          color: #C91A17 !important;
      }
      .form-control:focus {
          border-color: #C91A17 !important;
          box-shadow: 0 0 0 0.2rem rgba(201, 26, 23, 0.25) !important;
      }
  </style>
  ```

---

### File 5: Tournament Bracket & Display Views (`resources/views/tournaments/play.blade.php` & `show.blade.php`)
- **Action 1 (Winner Bracket Headers)**:
  In lines 59-63 of both files:
  ```css
  .header-winners {
      background: #fef2f2;
      color: #b91c1c;
      border: 1px solid #fecaca;
  }
  ```
- **Action 2 (Scheduled Match Card Accent)**:
  In lines 91-93 of both files:
  ```css
  .match-card.scheduled {
      border-left: 4px solid #C91A17;
  }
  ```
- **Action 3 (Podium Box Styling)**:
  In lines 120-126 of both files:
  ```css
  .podium-box {
      background: linear-gradient(135deg, #ffffff 0%, #fff5f5 100%);
      border: 2px solid #C91A17;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 6px 20px rgba(201, 26, 23, 0.15);
  }
  ```
- **Action 4 (Results Block & Seeding Card Backgrounds)**:
  In lines 299 & 363 of both files:
  Change `background: #faf9ff;` and `background: #faf8ff;` to `background: #fef8f8;`.

---

### File 6: Tournament Creation View (`resources/views/tournaments/create.blade.php`)
- **Action 1 (Selected Player Item & Dropzone Hovers)**:
  - Line 17: `.selected-player-item:hover { border-color: #C91A17; background: #fef2f2; }`
  - Lines 50, 53: `.player-table-row:hover { background-color: #fef2f2 !important; }`, `.is-selected { background-color: #fee2e2 !important; }`
  - Lines 93-94: `.group-dropzone.drag-over { background-color: #fee2e2 !important; border-color: #C91A17 !important; }`

---

### File 7: Tournament Group Views (`resources/views/tournaments/groups/create.blade.php` & `show.blade.php`)
- **In `groups/create.blade.php`**:
  - Replace lines 17, 52, 71, 105: replace `#b66dff` with `#C91A17`.
  - Replace line 53: replace `rgba(182, 109, 255, 0.2)` with `rgba(201, 26, 23, 0.2)`.
- **In `groups/show.blade.php`**:
  - Line 101: `box-shadow: inset 0 0 0 2px #C91A17 !important;`
  - Line 215-216: `border-color: #C91A17; box-shadow: 0 0 0 0.2rem rgba(201, 26, 23, 0.25);`

---

### File 8: Master Stylesheet Root & Gradient Update (`public/assets/css/style.css`)
- **Action**:
  - Line 8385: Change `--bs-primary: #b66dff;` to `--bs-primary: #c91a17;`
  - Line 8393: Change `--bs-primary-rgb: 182, 109, 255;` to `--bs-primary-rgb: 201, 26, 23;`
  - Lines 21213, 21848, 22296, 22596, 22605, 23354, 23424, 23452, 24746, 25476:
    Change `linear-gradient(to right, #da8cff, #9a55ff)` to `linear-gradient(to right, #ef4444, #c91a17)`.

---

## 5. Verification Method

To verify the changes independently:

1. **Verify Asset File Existence & Dimensions**:
   ```powershell
   Test-Path public/assets/images/milevska-liga-logo.jpg
   Add-Type -AssemblyName System.Drawing
   $img = [System.Drawing.Image]::FromFile('public/assets/images/milevska-liga-logo.jpg')
   Write-Output "Logo exists, dimensions: $($img.Width)x$($img.Height)"
   $img.Dispose()
   ```
   *Expected*: Returns True, dimensions `844x706`.

2. **Verify That Existing Test Assets Remain Intact**:
   ```powershell
   php artisan test --filter ChallengerM1BrandingStressTest
   ```
   *Expected*: Passes all 5 assertions in `ChallengerM1BrandingStressTest`, including `test_graphic_logo_assets_exist_and_uncorrupted` and `test_navigation_headers_branding`.

3. **Verify Full Application Test Suite**:
   ```powershell
   php artisan test
   ```
   *Expected*: All 127 tests pass with 0 failures.

4. **Verify HTTP Content & Red Branding on Admin Dashboard**:
   ```powershell
   php -r "require 'vendor/autoload.php'; \$app = require_once 'bootstrap/app.php'; \$kernel = \$app->make(Illuminate\Contracts\Http\Kernel::class); \$user = App\Models\User::first(); \$response = \$kernel->handle(Illuminate\Http\Request::create('/admin', 'GET')); echo 'Status: ' . \$response->getStatusCode() . PHP_EOL; echo 'Has Logo Image: ' . (strpos(\$response->getContent(), 'milevska-liga-logo.jpg') !== false ? 'YES' : 'NO') . PHP_EOL; echo 'Has Red Primary: ' . (strpos(\$response->getContent(), '#C91A17') !== false || strpos(\$response->getContent(), '#c91a17') !== false ? 'YES' : 'NO') . PHP_EOL; echo 'Has MILEVSKA LIGA: ' . (strpos(\$response->getContent(), 'MILEVSKÁ LIGA') !== false ? 'YES' : 'NO') . PHP_EOL; echo 'Has Zpet na verejny web: ' . (strpos(\$response->getContent(), 'Zpět na veřejný web') !== false ? 'YES' : 'NO') . PHP_EOL;"
   ```
   *Expected*: Status 200, Has Logo Image: YES, Has Red Primary: YES, Has MILEVSKA LIGA: YES, Has Zpet na verejny web: YES.

5. **Verify View Cache Cleanliness**:
   ```powershell
   php artisan view:clear
   php artisan config:clear
   ```
   *Expected*: Cleared compiled views and configuration caches successfully.
