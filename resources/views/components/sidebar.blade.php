<nav class="sidebar sidebar-offcanvas" id="sidebar">
  <ul class="nav">
    <li class="nav-item nav-profile">
      <a href="{{ url('/') }}" class="nav-link">
        <div class="nav-profile-image d-flex align-items-center justify-content-center bg-white rounded-circle shadow-sm overflow-hidden" style="width: 42px; height: 42px; min-width: 42px; border: 2px solid #C91A17;">
          <img src="{{ asset('assets/images/logo-milevska-liga-square.png') }}" alt="Milevská liga" style="width: 100%; height: 100%; object-fit: cover;">
        </div>
        <div class="nav-profile-text d-flex flex-column ms-3">
          <span class="font-weight-bold mb-1">{{ auth()->check() ? auth()->user()->name : 'Host / Návštěvník' }}</span>
          <span class="text-secondary text-small">{{ auth()->check() ? auth()->user()->email : 'Veřejná sekce' }}</span>
        </div>
        <i class="mdi mdi-bullseye-arrow text-success nav-profile-badge"></i>
      </a>
    </li>

    {{-- 1. Veřejná zóna (Live & Archiv) --}}
    <li class="nav-item {{ request()->is('/', 'turnaj*') ? 'active' : '' }}">
      <a class="nav-link" href="{{ url('/') }}">
        <span class="menu-title">Zpět na veřejný web</span>
        <i class="mdi mdi-earth menu-icon text-success"></i>
      </a>
    </li>

    <li class="nav-item {{ request()->is('turnaje') ? 'active' : '' }}">
      <a class="nav-link" href="{{ route('public.tournaments.list') }}">
        <span class="menu-title">Archiv turnajů</span>
        <i class="mdi mdi-format-list-bulleted-type menu-icon text-info"></i>
      </a>
    </li>

    {{-- 2. Žebříček (Dlouhodobý & Ženy) --}}
    <li class="nav-item {{ request()->is('leaderboard*', 'zebricek*', 'zebricky*') ? 'active' : '' }}">
      <a class="nav-link" href="{{ route('leaderboard') }}">
        <span class="menu-title">Žebříček</span>
        <i class="mdi mdi-podium-gold menu-icon text-warning"></i>
      </a>
    </li>

    {{-- Oddělovač sekce administrace --}}
    <li class="nav-item pt-2 pb-1 px-3">
      <span class="text-uppercase text-muted fw-bold" style="font-size: 0.68rem; letter-spacing: 0.5px;">
        <i class="mdi mdi-shield-account me-1"></i> {{ auth()->check() ? 'Administrace' : 'Správa & Přístup' }}
      </span>
    </li>

    {{-- 3. Dashboard administrace --}}
    <li class="nav-item {{ request()->is('dashboard', 'admin', 'admin/dashboard', 'main') ? 'active' : '' }}">
      <a class="nav-link" href="{{ route('dashboard') }}">
        <span class="menu-title">Dashboard</span>
        <i class="mdi mdi-home menu-icon"></i>
      </a>
    </li>

    {{-- 4. Turnaje (Admin) --}}
    <li class="nav-item {{ request()->is('tournaments*', 'events*', 'cEvent*', 'admin/turnaje*') ? 'active' : '' }}">
      <a class="nav-link" data-bs-toggle="collapse" href="#tournaments-menu" aria-expanded="{{ request()->is('tournaments*', 'events*', 'cEvent*', 'admin/turnaje*') ? 'true' : 'false' }}" aria-controls="tournaments-menu">
        <span class="menu-title">Turnaje</span>
        <i class="menu-arrow"></i>
        <i class="mdi mdi-trophy-variant-outline menu-icon"></i>
      </a>
      <div class="collapse {{ request()->is('tournaments*', 'events*', 'cEvent*', 'admin/turnaje*') ? 'show' : '' }}" id="tournaments-menu">
        <ul class="nav flex-column sub-menu">
          <li class="nav-item">
            <a class="nav-link {{ request()->is('tournaments', 'admin/turnaje') ? 'active' : '' }}" href="{{ route('tournaments.index') }}">
              <i class="mdi mdi-format-list-bulleted me-1"></i> Přehled turnajů
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link {{ request()->is('tournaments/create', 'events/create', 'cEvent', 'admin/turnaje/vytvorit') ? 'active' : '' }}" href="{{ route('tournaments.create') }}">
              <i class="mdi mdi-plus-circle-outline me-1"></i> Vytvořit turnaj
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link {{ request()->is('tournaments/groups/create', 'admin/turnaje/skupiny/vytvorit') ? 'active' : '' }}" href="{{ route('tournaments.groups.create') }}">
              <i class="mdi mdi-view-grid-plus me-1"></i> Turnaj se skupinami
            </a>
          </li>
        </ul>
      </div>
    </li>

    {{-- 5. Správa hráčů (Admin) --}}
    <li class="nav-item {{ request()->is('players*', 'admin/hraci*') ? 'active' : '' }}">
      <a class="nav-link" data-bs-toggle="collapse" href="#players-menu" aria-expanded="{{ request()->is('players*', 'admin/hraci*') ? 'true' : 'false' }}" aria-controls="players-menu">
        <span class="menu-title">Správa hráčů</span>
        <i class="menu-arrow"></i>
        <i class="mdi mdi-account-group menu-icon"></i>
      </a>
      <div class="collapse {{ request()->is('players*', 'admin/hraci*') ? 'show' : '' }}" id="players-menu">
        <ul class="nav flex-column sub-menu">
          <li class="nav-item">
            <a class="nav-link {{ request()->is('players', 'admin/hraci') ? 'active' : '' }}" href="{{ route('players.index') }}">
              <i class="mdi mdi-account-multiple me-1"></i> Seznam hráčů
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link {{ request()->is('players/create', 'admin/hraci/vytvorit') ? 'active' : '' }}" href="{{ route('players.create') }}">
              <i class="mdi mdi-account-plus me-1"></i> Přidat hráče
            </a>
          </li>
        </ul>
      </div>
    </li>

    {{-- 6. Přihlášení / Odhlášení --}}
    <li class="nav-item {{ request()->is('login', 'register') ? 'active' : '' }}">
      <a class="nav-link" data-bs-toggle="collapse" href="#auth-menu" aria-expanded="{{ request()->is('login', 'register') ? 'true' : 'false' }}" aria-controls="auth-menu">
        <span class="menu-title">{{ auth()->check() ? 'Účet správce' : 'Přihlášení' }}</span>
        <i class="menu-arrow"></i>
        <i class="mdi mdi-lock menu-icon"></i>
      </a>
      <div class="collapse {{ request()->is('login', 'register') ? 'show' : '' }}" id="auth-menu">
        <ul class="nav flex-column sub-menu">
          @auth
            <li class="nav-item">
              <form method="POST" action="{{ route('logout') }}" id="sidebar-logout-form">
                @csrf
                <a class="nav-link" href="javascript:void(0)" onclick="document.getElementById('sidebar-logout-form').submit();">
                  <i class="mdi mdi-logout me-2 text-danger"></i> Odhlásit ({{ auth()->user()->name }})
                </a>
              </form>
            </li>
          @else
            <li class="nav-item">
              <a class="nav-link {{ request()->is('login') ? 'active' : '' }}" href="{{ route('login') }}">
                <i class="mdi mdi-login me-2"></i> Přihlášení
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link {{ request()->is('register') ? 'active' : '' }}" href="{{ route('register') }}">
                <i class="mdi mdi-account-plus me-2"></i> Registrace
              </a>
            </li>
          @endauth
        </ul>
      </div>
    </li>
  </ul>
</nav>
