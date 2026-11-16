<!DOCTYPE html>
<html lang="cs" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Šipkový turnaj') — Milevská liga</title>
    <link rel="shortcut icon" href="{{ asset('assets/images/favicon.png') }}" />
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}" />

    <!-- Google Fonts: Inter & Geist / JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 for grid & layout utilities -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/vendors/mdi/css/materialdesignicons.min.css') }}">

    <!-- Vercel Design System Styles (Geist aesthetics) -->
    <style>
        :root {
            --font-sans: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --font-mono: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            
            --bg-page: #FFFFFF;
            --bg-subtle: #FAFAFA;
            --bg-card: #FFFFFF;
            --border-color: #EAEAEA;
            --border-hover: var(--brand-red);

            --brand-red: #C91A17;
            --brand-red-hover: #A81512;
            --brand-red-light: #FEF2F2;
            --brand-red-border: #FECACA;
            
            --text-primary: #000000;
            --text-secondary: #666666;
            --text-muted: #888888;
            
            --accent-black: #000000;
            --accent-white: #FFFFFF;
            --radius-sm: 6px;
            --radius-md: 8px;
            --radius-lg: 12px;
        }

        body {
            font-family: var(--font-sans);
            background-color: var(--bg-page);
            color: var(--text-primary);
            letter-spacing: -0.015em;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .font-monospace, .font-mono {
            font-family: var(--font-mono) !important;
            letter-spacing: -0.03em;
        }

        /* Top Navbar */
        .vercel-navbar {
            background-color: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border-color);
            border-top: 3px solid var(--brand-red);
            position: sticky;
            top: 0;
            z-index: 1000;
            padding: 12px 0;
        }

        .vercel-nav-link {
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-secondary);
            text-decoration: none;
            padding: 6px 12px;
            border-radius: var(--radius-sm);
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .vercel-nav-link:hover {
            color: var(--brand-red);
            background-color: var(--brand-red-light);
        }

        .vercel-nav-link.active {
            color: var(--brand-red);
            background-color: var(--brand-red-light);
            font-weight: 600;
        }

        /* Cards and Panels */
        .vercel-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 24px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .vercel-card-hover:hover {
            border-color: var(--brand-red-border);
        }

        .vercel-card-header {
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 16px;
            margin-bottom: 20px;
        }

        /* Buttons */
        .vercel-btn-black {
            background-color: var(--brand-red);
            color: #FFFFFF !important;
            border: 1px solid var(--brand-red);
            border-radius: var(--radius-sm);
            font-size: 0.875rem;
            font-weight: 500;
            padding: 8px 16px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s ease;
        }

        .vercel-btn-black:hover {
            background-color: var(--brand-red-hover);
            border-color: var(--brand-red-hover);
            color: #FFFFFF;
        }

        .vercel-btn-outline {
            background-color: #FFFFFF;
            color: var(--text-primary) !important;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            font-size: 0.875rem;
            font-weight: 500;
            padding: 8px 16px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s ease;
        }

        .vercel-btn-outline:hover {
            border-color: var(--brand-red);
            background-color: var(--brand-red-light);
            color: var(--brand-red) !important;
        }

        /* Minimal Badges */
        .vercel-badge {
            font-size: 0.75rem;
            font-weight: 500;
            padding: 3px 8px;
            border-radius: 9999px;
            border: 1px solid var(--border-color);
            background-color: var(--bg-subtle);
            color: var(--text-secondary);
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .vercel-badge-live {
            background-color: #F0FDF4;
            border-color: #BBF7D0;
            color: #166534;
        }

        .vercel-badge-finish {
            background-color: #FAFAFA;
            border-color: #E5E7EB;
            color: #1F2937;
        }

        .vercel-badge-female {
            background-color: #FFF1F2;
            border-color: #FECDD3;
            color: #BE123C;
        }

        .live-dot {
            width: 7px;
            height: 7px;
            background-color: #22C55E;
            border-radius: 50%;
            display: inline-block;
            animation: vercel-pulse 1.8s infinite ease-in-out;
        }

        @keyframes vercel-pulse {
            0% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.35; transform: scale(0.85); }
            100% { opacity: 1; transform: scale(1); }
        }

        /* Segmented Tabs (Vercel Style) */
        .vercel-tabs {
            display: inline-flex;
            background-color: #F4F4F5;
            padding: 3px;
            border-radius: var(--radius-sm);
            gap: 2px;
            border: 1px solid var(--border-color);
        }

        .vercel-tab-item {
            font-size: 0.8125rem;
            font-weight: 500;
            padding: 6px 14px;
            border-radius: 4px;
            border: none;
            background: transparent;
            color: var(--text-secondary);
            cursor: pointer;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .vercel-tab-item:hover {
            color: var(--text-primary);
        }

        .vercel-tab-item.active {
            background-color: #FFFFFF;
            color: var(--brand-red);
            font-weight: 600;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
        }

        /* Pagination */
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

        /* Clean Table */
        .vercel-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .vercel-table th {
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 600;
            color: var(--text-secondary);
            border-bottom: 1px solid var(--border-color);
            padding: 10px 14px;
            background-color: var(--bg-subtle);
            letter-spacing: 0.05em;
        }

        .vercel-table td {
            font-size: 0.875rem;
            padding: 12px 14px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-primary);
            vertical-align: middle;
        }

        .vercel-table tr:last-child td {
            border-bottom: none;
        }

        .vercel-table tbody tr:hover td {
            background-color: #FAFAFA;
        }

        /* Main Content Container */
        .vercel-container {
            max-width: 1160px;
            margin: 0 auto;
            padding: 32px 20px;
            flex-grow: 1;
            width: 100%;
        }

        /* Footer */
        .vercel-footer {
            border-top: 1px solid var(--border-color);
            padding: 24px 0;
            font-size: 0.8125rem;
            color: var(--text-muted);
            background-color: var(--bg-subtle);
            margin-top: auto;
        }
    </style>
    @stack('styles')
</head>
<body>
    <!-- Vercel Top Navigation Bar -->
    <header class="vercel-navbar">
        <div class="container-fluid" style="max-width: 1160px; padding: 0 20px;">
            <div class="d-flex justify-content-between align-items-center">
                <!-- Brand / Logo -->
                <div class="d-flex align-items-center gap-3">
                    <a href="{{ url('/') }}" class="d-flex align-items-center gap-2 text-decoration-none text-dark">
                        <img src="{{ asset('assets/images/milevska-liga-logo.jpg') }}" alt="Milevská liga" class="rounded" style="height: 36px; width: auto; object-fit: contain;">
                        <span class="fw-bold tracking-tight" style="font-size: 0.95rem; letter-spacing: -0.03em;">MILEVSKÁ LIGA</span>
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

                    @auth
                        <a href="{{ route('admin.dashboard') }}" class="vercel-btn-black" style="padding: 6px 12px; font-size: 0.8125rem;">
                            <i class="mdi mdi-shield-account-outline"></i>
                            <span>Administrace</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="vercel-btn-outline" style="padding: 6px 12px; font-size: 0.8125rem;">
                            <i class="mdi mdi-lock-outline"></i>
                            <span>Admin</span>
                        </a>
                    @endauth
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

    <!-- Main Content Area -->
    <main class="vercel-container">
        @yield('content')
    </main>

    <!-- Minimalist Vercel Footer -->
    <footer class="vercel-footer">
        <div class="container-fluid" style="max-width: 1160px; padding: 0 20px;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <strong>Milevská liga</strong> &bull; Veřejné zobrazení live výsledků a žebříčku
                </div>
                <div class="text-secondary font-mono" style="font-size: 0.75rem;">
                    Status: Online &bull; {{ date('Y') }}
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
