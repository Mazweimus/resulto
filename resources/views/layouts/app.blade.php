<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Darts Tournament Manager') - Milevská liga</title>

    <!-- plugins:css -->
    <link rel="stylesheet" href="{{ asset('assets/vendors/mdi/css/materialdesignicons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/ti-icons/css/themify-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/css/vendor.bundle.base.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/font-awesome/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/bootstrap-datepicker/bootstrap-datepicker.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/select2/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/select2-bootstrap-theme/select2-bootstrap.min.css') }}">

    <!-- Layout styles -->
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="shortcut icon" href="{{ asset('assets/images/favicon.png') }}" />
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}" />

    <style>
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

        .darts-badge {
            font-size: 0.8rem;
            padding: 4px 8px;
            border-radius: 4px;
        }
        .bracket-node {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
            border: 1px solid #ebedf2;
            padding: 12px;
            margin-bottom: 16px;
            transition: transform 0.2s;
        }
        .bracket-node:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(201, 26, 23, 0.15) !important;
        }
        .table td, .table th {
            vertical-align: middle;
        }
        .form-select, .select2-container--bootstrap {
            border-radius: 4px;
        }

        /* 4. Form controls & Pagination */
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

        /* 6. Dropdown menu & stavové položky zápasů (Milevská liga - červený hover a active) */
        .dropdown-item.active,
        .dropdown-item:active {
            background-color: #C91A17 !important;
            color: #ffffff !important;
        }

        .match-status-dropdown .dropdown-menu {
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
            border-radius: 8px;
            padding: 4px;
        }

        .match-status-dropdown .dropdown-item {
            border-radius: 5px;
            padding: 6px 12px;
            font-size: 0.8rem;
            font-weight: 500;
            color: #1e293b;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .match-status-dropdown .dropdown-item:hover,
        .match-status-dropdown .dropdown-item:focus {
            background-color: #C91A17 !important;
            color: #ffffff !important;
        }

        .match-status-dropdown .dropdown-item.active,
        .match-status-dropdown .dropdown-item:active {
            background-color: #C91A17 !important;
            color: #ffffff !important;
            font-weight: 700;
        }

        .match-status-dropdown .dropdown-item:hover *,
        .match-status-dropdown .dropdown-item:focus *,
        .match-status-dropdown .dropdown-item.active *,
        .match-status-dropdown .dropdown-item:active * {
            color: #ffffff !important;
        }

        .match-status-dropdown .dropdown-item .badge {
            transition: box-shadow 0.15s ease;
        }

        .match-status-dropdown .dropdown-item:hover .badge,
        .match-status-dropdown .dropdown-item:focus .badge,
        .match-status-dropdown .dropdown-item.active .badge,
        .match-status-dropdown .dropdown-item:active .badge {
            box-shadow: 0 0 0 1.5px #ffffff !important;
        }

        /* 5. Fixace sidebaru - nezávislý posun obsahu */
        .container-scroller {
            overflow: visible !important;
        }
        .page-body-wrapper {
            min-height: calc(100vh - 70px);
        }
        @media (min-width: 992px) {
            .sidebar {
                position: sticky !important;
                top: 70px !important;
                height: calc(100vh - 70px) !important;
                overflow-y: auto !important;
                z-index: 999;
                flex-shrink: 0;
                transition: width 0.25s ease, margin 0.25s ease;
            }
            .sidebar::-webkit-scrollbar {
                width: 5px;
            }
            .sidebar::-webkit-scrollbar-track {
                background: transparent;
            }
            .sidebar::-webkit-scrollbar-thumb {
                background: rgba(201, 26, 23, 0.25) !important;
                border-radius: 4px;
            }
            .sidebar::-webkit-scrollbar-thumb:hover {
                background: rgba(201, 26, 23, 0.6) !important;
            }
            .main-panel {
                flex-grow: 1;
                min-width: 0;
                width: calc(100% - 260px);
                min-height: calc(100vh - 70px);
            }
            body.sidebar-icon-only .main-panel {
                width: calc(100% - 70px);
            }
        }
        @media (max-width: 991px) {
            /* Mobilní offcanvas - zachování původního chování */
            .sidebar-offcanvas {
                position: fixed;
                max-height: calc(100vh - 70px);
                top: 70px;
                bottom: 0;
                overflow-y: auto;
                right: -260px;
                transition: right 0.25s ease-out;
                z-index: 1040;
            }
            .sidebar-offcanvas.active {
                right: 0 !important;
            }
            .main-panel {
                width: 100% !important;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    <div class="container-scroller">
        <!-- Top Navbar -->
        <nav class="navbar default-layout-navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
            <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-start">
                <a class="navbar-brand brand-logo d-flex align-items-center text-decoration-none" href="{{ url('/') }}">
                    <img src="{{ asset('assets/images/milevska-liga-logo.jpg') }}" alt="Milevská liga" class="rounded me-2" style="height: 38px; width: auto; object-fit: contain;">
                    <span class="fs-4 fw-bold" style="background: linear-gradient(to right, #EF4444, #C91A17); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">MILEVSKÁ LIGA</span>
                </a>
                <a class="navbar-brand brand-logo-mini" href="{{ url('/') }}">
                    <img src="{{ asset('assets/images/milevska-liga-logo.jpg') }}" alt="ML" class="rounded" style="height: 32px; width: auto; object-fit: contain;">
                </a>
            </div>
            <div class="navbar-menu-wrapper d-flex align-items-stretch">
                <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-toggle="minimize">
                    <span class="mdi mdi-menu"></span>
                </button>
                <div class="search-field d-none d-md-block">
                    <div class="d-flex align-items-center h-100">
                        <span class="badge badge-gradient-primary py-2 px-3">
                            <i class="mdi mdi-bullseye me-1"></i> Darts Tournament Manager
                        </span>
                    </div>
                </div>
                <ul class="navbar-nav navbar-nav-right">
                    <li class="nav-item d-flex align-items-center me-2">
                        <a href="{{ url('/') }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1" title="Zpět na veřejný web">
                            <i class="mdi mdi-earth fs-5"></i>
                            <span class="d-none d-sm-inline">Zpět na veřejný web</span>
                        </a>
                    </li>
                    <li class="nav-item nav-profile dropdown">
                        <a class="nav-link dropdown-toggle" id="profileDropdown" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="nav-profile-img d-inline-flex align-items-center justify-content-center bg-white rounded-circle shadow-sm overflow-hidden me-2" style="width: 32px; height: 32px; min-width: 32px; border: 1.5px solid #C91A17;">
                                <img src="{{ asset('assets/images/logo-milevska-liga-square.png') }}" alt="Profil" style="width: 100%; height: 100%; object-fit: cover;">
                            </div>
                            <div class="nav-profile-text">
                                <p class="mb-1 text-black">{{ auth()->check() ? auth()->user()->name : 'Host / Šipkař' }}</p>
                            </div>
                        </a>
                        <div class="dropdown-menu navbar-dropdown" aria-labelledby="profileDropdown">
                            <a class="dropdown-item" href="{{ url('/') }}">
                                <i class="mdi mdi-earth me-2 text-success"></i> Zpět na veřejný web
                            </a>
                            <div class="dropdown-divider"></div>
                            @auth
                                <span class="dropdown-item text-muted disabled">
                                    <i class="mdi mdi-account-circle me-2 text-info"></i> {{ auth()->user()->email }}
                                </span>
                                <div class="dropdown-divider"></div>
                                <form method="POST" action="{{ route('logout') }}" id="nav-logout-form">
                                    @csrf
                                    <button type="submit" class="dropdown-item">
                                        <i class="mdi mdi-logout me-2 text-primary"></i> Odhlásit se
                                    </button>
                                </form>
                            @else
                                <a class="dropdown-item" href="{{ route('login') }}">
                                    <i class="mdi mdi-login me-2 text-success"></i> Přihlásit se
                                </a>
                                <a class="dropdown-item" href="{{ route('register') }}">
                                    <i class="mdi mdi-account-plus me-2 text-primary"></i> Registrovat se
                                </a>
                            @endauth
                        </div>
                    </li>
                    <li class="nav-item d-none d-lg-block full-screen-link">
                        <a class="nav-link" title="Celá obrazovka">
                            <i class="mdi mdi-fullscreen" id="fullscreen-button"></i>
                        </a>
                    </li>
                    <li class="nav-item nav-logout d-none d-lg-block">
                        @auth
                            <a class="nav-link" href="javascript:void(0)" onclick="document.getElementById('nav-logout-form').submit();" title="Odhlásit se">
                                <i class="mdi mdi-power"></i>
                            </a>
                        @else
                            <a class="nav-link" href="{{ route('login') }}" title="Přihlásit se">
                                <i class="mdi mdi-login"></i>
                            </a>
                        @endauth
                    </li>
                </ul>
                <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas">
                    <span class="mdi mdi-menu"></span>
                </button>
            </div>
        </nav>

        <!-- Body Wrapper -->
        <div class="container-fluid page-body-wrapper">
            <!-- Sidebar Component -->
            <x-sidebar />

            <!-- Main Panel -->
            <div class="main-panel">
                <div class="content-wrapper">
                    {{-- Flash notifications --}}
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="mdi mdi-check-circle me-2"></i> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="mdi mdi-alert-circle me-2"></i> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @if(isset($errors) && $errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong><i class="mdi mdi-alert-octagon me-2"></i> Pozor na chyby ve formuláři:</strong>
                            <ul class="mb-0 mt-2">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @yield('content')
                </div>

                <!-- Footer -->
                <footer class="footer">
                    <div class="d-sm-flex justify-content-center justify-content-sm-between">
                        <span class="text-muted text-center text-sm-left d-block d-sm-inline-block">Milevská liga &copy; {{ date('Y') }} — Systém pro správu šipkařských turnajů (501 / 301 Double Out)</span>
                        <span class="float-none float-sm-right d-block mt-1 mt-sm-0 text-center">Šipky s vášní <i class="mdi mdi-bullseye-arrow text-danger"></i></span>
                    </div>
                </footer>
            </div>
        </div>
    </div>

    <!-- plugins:js -->
    <script src="{{ asset('assets/vendors/js/vendor.bundle.base.js') }}"></script>
    <script src="{{ asset('assets/vendors/chart.js/chart.umd.js') }}"></script>
    <script src="{{ asset('assets/vendors/bootstrap-datepicker/bootstrap-datepicker.min.js') }}"></script>
    <script src="{{ asset('assets/vendors/select2/select2.min.js') }}"></script>

    <!-- inject:js -->
    <script src="{{ asset('assets/js/off-canvas.js') }}"></script>
    <script src="{{ asset('assets/js/misc.js') }}"></script>
    <script src="{{ asset('assets/js/settings.js') }}"></script>
    <script src="{{ asset('assets/js/todolist.js') }}"></script>
    <script src="{{ asset('assets/js/jquery.cookie.js') }}"></script>

    @stack('scripts')
</body>
</html>
