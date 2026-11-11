@extends('layouts.app')

@section('title', 'Založit turnaj se základními skupinami')

@push('styles')
<style>
    /* Styly pro vybraného hráče v pravém sidebaru */
    .selected-player-item {
        background: #ffffff;
        border: 1px solid #e7eaf3;
        border-radius: 8px;
        padding: 8px 12px;
        margin-bottom: 8px;
        transition: all 0.2s ease-in-out;
    }
    .selected-player-item:hover {
        border-color: #b66dff;
        background: #fafbff;
    }

    /* Řádky tabulky hráčů */
    .player-table-row {
        cursor: pointer;
        transition: background-color 0.15s ease-in-out;
    }
    .player-table-row:hover {
        background-color: #f7f4fd !important;
    }
    .player-table-row.is-selected {
        background-color: #f0eaff !important;
    }

    /* Sticky pravý sidebar */
    .sticky-sidebar {
        position: -webkit-sticky;
        position: sticky;
        top: 85px;
        z-index: 10;
    }

    /* Styly pro interaktivní karty skupin a Drag & Drop */
    .group-drop-zone {
        min-height: 140px;
        border: 2px dashed #e2e8f0;
        border-radius: 8px;
        padding: 10px;
        background-color: #fafbfc;
        transition: all 0.2s ease-in-out;
    }
    .group-drop-zone.drag-over {
        background-color: #f3e8ff !important;
        border-color: #b66dff !important;
        box-shadow: 0 0 10px rgba(182, 109, 255, 0.2);
    }
    .player-draggable {
        cursor: grab;
        user-select: none;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 8px 12px;
        margin-bottom: 8px;
        transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .player-draggable:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.06);
        border-color: #b66dff;
    }
    .player-draggable:active,
    .player-draggable.dragging {
        cursor: grabbing;
        opacity: 0.45;
        transform: scale(0.98);
        border-color: #7922ff;
    }
    .group-card {
        border-radius: 10px;
        border: 1px solid #e7eaf3;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        transition: all 0.2s ease;
    }
    .group-card.has-error {
        border-color: #dc3545 !important;
        background-color: #fff8f8;
    }
    .drag-handle {
        color: #94a3b8;
        cursor: grab;
        font-size: 1.1rem;
    }
    .step-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 700;
    }
    .step-pill.active {
        background: #b66dff;
        color: #ffffff;
    }
    .step-pill.completed {
        background: #1bcfb4;
        color: #ffffff;
    }
    .step-pill.pending {
        background: #e2e8f0;
        color: #64748b;
    }
</style>
@endpush

@php
    $oldPlayerIds = [];
    if (old('players')) {
        $oldPlayerIds = (array) old('players');
    } elseif (old('player_ids')) {
        $oldPlayerIds = (array) old('player_ids');
    } elseif (old('groups')) {
        foreach ((array) old('groups') as $oldGroup) {
            if (!empty($oldGroup['player_ids'])) {
                foreach ((array) $oldGroup['player_ids'] as $pId) {
                    $oldPlayerIds[] = (int) $pId;
                }
            }
        }
    }
    $oldPlayerIds = array_values(array_unique(array_map('intval', $oldPlayerIds)));
    $oldGroups = old('groups', []);
@endphp

@section('content')
<div class="page-header">
    <h3 class="page-title">
        <span class="page-title-icon bg-gradient-primary text-white me-2">
            <i class="mdi mdi-view-grid-plus"></i>
        </span> Rozdělení hráčů do základních skupin
    </h3>
    <nav aria-label="breadcrumb">
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('tournaments.index') }}">Turnaje</a></li>
            <li class="breadcrumb-item active" aria-current="page">Skupinový turnaj</li>
        </ul>
    </nav>
</div>

{{-- PRŮVODCE KROKY --}}
<div class="row mb-3">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body py-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="step-pill active" id="step-1-pill"><i class="mdi mdi-numeric-1-circle"></i> 1. Výběr a parametry</span>
                        <i class="mdi mdi-chevron-right text-muted"></i>
                        <span class="step-pill pending" id="step-2-pill"><i class="mdi mdi-numeric-2-circle"></i> 2. Náhodný los a Drag & Drop</span>
                        <i class="mdi mdi-chevron-right text-muted"></i>
                        <span class="step-pill pending" id="step-3-pill"><i class="mdi mdi-numeric-3-circle"></i> 3. Uložení turnaje</span>
                    </div>
                    <div>
                        <a href="{{ route('tournaments.create') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="mdi mdi-arrow-left me-1"></i> Běžný KO turnaj
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- HLAVNÍ FORMULÁŘ TURNAJE --}}
<form id="group-tournament-form" action="{{ route('tournaments.groups.store') }}" method="POST">
    @csrf

    {{-- KROK 1: ZÁKLADNÍ ÚDAJE TURNAJE --}}
    <div class="row mb-3">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="card-title text-primary fw-bold mb-0">
                        <i class="mdi mdi-trophy-variant text-warning me-2"></i> Základní parametry turnaje
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label for="tournament-name" class="form-label fw-bold text-dark">
                                Název turnaje <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="mdi mdi-trophy text-primary"></i></span>
                                <input type="text" class="form-control form-control-lg @error('name') is-invalid @enderror" id="tournament-name" name="name" value="{{ old('name', 'Turnaj skupin ' . date('Y')) }}" placeholder="např. Premier League Skupiny 2026" required autofocus>
                            </div>
                            @error('name')
                                <div class="text-danger text-small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-3">
                            <label for="tournament-date" class="form-label fw-bold text-dark">
                                Datum konání <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="mdi mdi-calendar text-primary"></i></span>
                                <input type="date" class="form-control form-control-lg @error('date') is-invalid @enderror" id="tournament-date" name="date" value="{{ old('date', date('Y-m-d')) }}" required>
                            </div>
                            @error('date')
                                <div class="text-danger text-small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-2">
                            <label for="season-year" class="form-label fw-bold text-dark">
                                Ročník turnaje <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="mdi mdi-calendar-text text-primary"></i></span>
                                <input type="number" class="form-control form-control-lg @error('season_year') is-invalid @enderror" id="season-year" name="season_year" value="{{ old('season_year', date('Y')) }}" min="2020" max="2100" required>
                            </div>
                            @error('season_year')
                                <div class="text-danger text-small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-2">
                            <label for="best-of-legs" class="form-label fw-bold text-dark">
                                Počet legů (BO) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="mdi mdi-numeric text-primary"></i></span>
                                <input type="number" class="form-control form-control-lg @error('best_of_legs') is-invalid @enderror" id="best-of-legs" name="best_of_legs" value="{{ old('best_of_legs', 3) }}" min="1" max="21" required>
                            </div>
                            @error('best_of_legs')
                                <div class="text-danger text-small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Formát turnaje jako kompaktní Dropdown -->
                        <div class="col-md-6 mt-2">
                            <label for="tournament-type" class="form-label fw-bold text-dark d-flex align-items-center gap-2">
                                <i class="mdi mdi-format-list-bulleted-type text-primary"></i> Formát turnaje:
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="mdi mdi-sitemap text-primary"></i></span>
                                <select class="form-select form-select-lg fw-semibold @error('tournament_type') is-invalid @enderror" id="tournament-type" name="tournament_type">
                                    <option id="format-groups-only" value="groups_only" {{ old('tournament_type', 'groups_only') === 'groups_only' ? 'selected' : '' }}>
                                        Čistě skupiny
                                    </option>
                                    <option id="format-groups-single" value="groups_single_elimination" {{ old('tournament_type') === 'groups_single_elimination' ? 'selected' : '' }}>
                                        Skupiny + navazující jednostranný pavouk
                                    </option>
                                    <option id="format-groups-double" value="groups_double_elimination" {{ old('tournament_type') === 'groups_double_elimination' ? 'selected' : '' }}>
                                        Skupiny + navazující oboustranný pavouk
                                    </option>
                                </select>
                            </div>
                            <small class="text-muted d-block mt-1" id="tournament-type-desc">
                                Pouze základní skupiny a tabulky. Každý hráč odehraje zápas se všemi soupeři ve své skupině (Round-Robin).
                            </small>
                            @error('tournament_type')
                                <div class="text-danger text-small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Započítávání do žebříčku -->
                        <div class="col-md-6 mt-2 d-flex align-items-center">
                            <div class="form-check form-switch ps-0 d-flex align-items-center gap-2 mt-md-3">
                                <input type="hidden" name="counts_for_ranking" value="0">
                                <input class="form-check-input ms-0 me-2" type="checkbox" name="counts_for_ranking" value="1" id="counts-for-ranking" {{ old('counts_for_ranking', '1') == '1' ? 'checked' : '' }} style="width: 2.4em; height: 1.25em; cursor: pointer;">
                                <div>
                                    <label class="form-check-label fw-bold text-dark mb-0" for="counts-for-ranking" style="cursor: pointer;">
                                        <i class="mdi mdi-trophy-award text-warning me-1"></i> Započítávat výsledky turnaje do žebříčku
                                    </label>
                                    <small class="text-muted d-block" style="font-size: 0.8rem;">Při vypnutí se body nezapočítají do ročníkového žebříčku hráčů.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- KROK 2: VÝBĚR HRÁČŮ A NASTAVENÍ POČTU SKUPIN --}}
    <div class="row mb-4">
        {{-- LEVÁ ČÁST (col-lg-8): TABULKA HRÁČŮ S VYHLEDÁVÁNÍM --}}
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h4 class="card-title text-primary fw-bold mb-1 fs-5">
                            <i class="mdi mdi-account-group text-primary me-2"></i> Seznam hráčů v databázi
                        </h4>
                        <p class="card-description mb-0 text-muted" style="font-size: 0.85rem;">
                            Kliknutím na řádek přidáte nebo odeberete hráče z turnaje.
                        </p>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-outline-primary btn-sm" id="btn-quick-8" title="Vybrat prvních 8 hráčů">Vybrat 8</button>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="btn-quick-16" title="Vybrat prvních 16 hráčů">Vybrat 16</button>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="btn-select-all" title="Vybrat všechny filtrované hráče">
                            <i class="mdi mdi-check-all me-1"></i> Vybrat vše
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-deselect-all" title="Zrušit celý výběr">
                            <i class="mdi mdi-close me-1"></i> Zrušit výběr
                        </button>
                    </div>
                </div>

                <div class="card-body p-3">
                    {{-- Hledací pole pro okamžitou filtraci --}}
                    <div class="input-group mb-3">
                        <span class="input-group-text bg-white"><i class="mdi mdi-magnify text-primary"></i></span>
                        <input type="text" id="player-table-search" class="form-control" placeholder="Rychlé fulltext hledání hráče podle jména..." autocomplete="off">
                        <button type="button" class="btn btn-light border" id="btn-clear-table-search" title="Vymazat filtr">
                            <i class="mdi mdi-close"></i>
                        </button>
                    </div>

                    {{-- Tabulka hráčů --}}
                    <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                        <table class="table table-hover align-middle mb-0" id="players-table">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th>Jméno a příjmení</th>
                                    <th class="text-center" style="width: 140px;">Zápasy / Výhry</th>
                                    <th class="text-center" style="width: 130px;">Stav</th>
                                    <th class="text-end" style="width: 80px;">Výběr</th>
                                </tr>
                            </thead>
                            <tbody id="players-table-body">
                                {{-- Dynamicky generováno JavaScriptem --}}
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center text-muted text-small mt-2 pt-2 border-top">
                        <span id="table-total-count">Celkem v databázi: {{ count($players) }} hráčů</span>
                        <span id="table-visible-count" class="badge bg-light text-muted">Zobrazeno: {{ count($players) }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- PRAVÁ ČÁST (col-lg-4): STICKY SIDEBAR S VYBRANÝMI HRÁČI A KONFIGURACÍ SKUPIN --}}
        <div class="col-lg-4">
            <div class="sticky-sidebar">
                {{-- KARTA 1: VYBRANÍ HRÁČI --}}
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center pb-2 border-bottom mb-3">
                            <div>
                                <h5 class="card-title mb-0 text-dark fw-bold">
                                    <i class="mdi mdi-account-multiple-check text-primary me-1"></i> Vybraní hráči
                                </h5>
                                <div class="text-muted fw-bold mt-1" id="sidebar-count-text" style="font-size: 0.85rem;">Počet hráčů: 0</div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span id="sidebar-count-badge" class="badge bg-secondary">0</span>
                                <button type="button" class="btn btn-outline-danger btn-xs py-1 px-2" id="btn-clear-selection" style="display: none;" title="Zrušit celý výběr">
                                    <i class="mdi mdi-close"></i>
                                </button>
                            </div>
                        </div>

                        {{-- Seznam vybraných hráčů --}}
                        <div id="sidebar-players-list" class="sidebar-list-container" style="max-height: 240px; overflow-y: auto;">
                            {{-- Dynamicky generováno JavaScriptem --}}
                        </div>
                    </div>
                </div>

                {{-- KARTA 2: KONFIGURACE ROZLOSOVÁNÍ --}}
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h5 class="card-title text-primary fw-bold mb-0">
                            <i class="mdi mdi-dice-multiple text-warning me-2"></i> Konfigurace rozlosování
                        </h5>
                    </div>
                    <div class="card-body p-3">
                        <div class="mb-3">
                            <label for="groups-count-input" class="form-label fw-bold text-dark fs-6 mb-1">
                                Počet základních skupin <span class="text-danger">*</span>
                            </label>
                            <div class="input-group input-group-lg">
                                <button type="button" class="btn btn-outline-secondary px-3" id="btn-dec-groups"><i class="mdi mdi-minus"></i></button>
                                <input type="number" id="groups-count-input" class="form-control text-center fw-bold fs-4" value="2" min="1" max="26">
                                <button type="button" class="btn btn-outline-secondary px-3" id="btn-inc-groups"><i class="mdi mdi-plus"></i></button>
                            </div>
                            <small class="text-muted mt-1 d-block">
                                <i class="mdi mdi-information-outline text-primary me-1"></i> Zvolte 1 až 26 skupin (A, B, C...).
                            </small>
                        </div>

                        {{-- DYNAMICKÝ NÁHLED BALANCOVÁNÍ --}}
                        <div class="p-3 bg-light rounded border mb-3">
                            <div class="fw-bold text-dark mb-1 d-flex align-items-center justify-content-between">
                                <span style="font-size: 0.85rem;"><i class="mdi mdi-scale-balance text-primary me-1"></i> Rozložení do skupin:</span>
                                <span class="badge bg-secondary" id="balance-status-badge">Nevybráni hráči</span>
                            </div>
                            <p class="text-muted text-small mb-2" id="balance-explanation" style="font-size: 0.8rem;">
                                Vyberte hráče a zvolte počet skupin pro náhled rovnoměrného rozložení.
                            </p>
                            <div class="d-flex flex-wrap gap-2" id="balance-preview-chips">
                                {{-- Dynamicky generované chipsy --}}
                            </div>
                        </div>

                        {{-- CHYBOVÉ HLÁŠENÍ PRO LOSOVÁNÍ --}}
                        <div class="alert alert-danger py-2 d-none mb-3" id="draw-error-alert" style="font-size: 0.85rem;">
                            <i class="mdi mdi-alert-circle me-1"></i> <span id="draw-error-text"></span>
                        </div>

                        <button type="button" class="btn btn-gradient-primary btn-lg fw-bold py-3 w-100 shadow-sm" id="btn-draw-groups">
                            <i class="mdi mdi-dice-multiple me-1"></i> Rozlosovat do skupin (Náhodný los)
                        </button>
                        <small class="text-muted text-center d-block mt-2" style="font-size: 0.75rem;">
                            Algoritmus Fisher-Yates náhodně a rovnoměrně rozdělí hráče do skupin.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- KROK 3: VIZUÁLNÍ KARTY SKUPIN S DRAG & DROP --}}
    <div class="row d-none" id="groups-result-section">
        <div class="col-12">
            <div class="card shadow-sm border-0 border-top border-primary border-3">
                <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h4 class="card-title text-primary fw-bold mb-1 fs-4">
                            <i class="mdi mdi-view-grid text-warning me-2"></i> Složení skupin a manuální úprava (Drag & Drop)
                        </h4>
                        <p class="card-description mb-0 text-muted">
                            Hráče můžete libovolně přetahovat myší mezi skupinami nebo přesunout tlačítkem před finálním uložením.
                        </p>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-warning text-dark fw-bold" id="btn-reroll-groups">
                            <i class="mdi mdi-refresh me-1"></i> Přelosovat znovu (Re-roll)
                        </button>
                        <button type="submit" class="btn btn-gradient-success btn-lg fw-bold px-4" id="btn-save-tournament">
                            <i class="mdi mdi-check-circle-outline me-1"></i> Uložit turnaj a vytvořit zápasy
                        </button>
                    </div>
                </div>

                <div class="card-body p-4">
                    {{-- UPOZORNĚNÍ POKUD NĚKTERÁ SKUPINA MÁ MÉNĚ NEŽ 2 HRÁČE --}}
                    <div class="alert alert-warning py-2 mb-3 d-none" id="groups-warning-alert">
                        <i class="mdi mdi-alert me-1"></i> <strong>Pozor:</strong> <span id="groups-warning-text"></span>
                    </div>

                    {{-- DYNAMICKÝ GRID KARET SKUPIN --}}
                    <div class="row g-4" id="groups-grid-container">
                        {{-- Karty skupin se vykreslí dynamicky přes JavaScript --}}
                    </div>
                </div>

                <div class="card-footer bg-light py-3 d-flex justify-content-between align-items-center">
                    <span class="text-muted">
                        <i class="mdi mdi-gesture-swipe me-1"></i> Přetáhněte kartu hráče do jiné skupiny pro změnu nasazení.
                    </span>
                    <button type="submit" class="btn btn-gradient-success fw-bold px-4">
                        <i class="mdi mdi-content-save-outline me-1"></i> Uložit turnaj
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Data ze serveru
    const allPlayers = @json($players);
    const initialSelected = @json($oldPlayerIds);
    let selectedPlayerIds = new Set(initialSelected.map(id => parseInt(id, 10)));
    const oldGroupsData = @json($oldGroups);

    let searchQuery = '';

    // 2. Reference na prvky DOM
    const tableBody = document.getElementById('players-table-body');
    const playerTableSearch = document.getElementById('player-table-search');
    const btnClearTableSearch = document.getElementById('btn-clear-table-search');
    const tableTotalCount = document.getElementById('table-total-count');
    const tableVisibleCount = document.getElementById('table-visible-count');

    const sidebarPlayersList = document.getElementById('sidebar-players-list');
    const sidebarCountText = document.getElementById('sidebar-count-text');
    const sidebarCountBadge = document.getElementById('sidebar-count-badge');
    const btnClearSelection = document.getElementById('btn-clear-selection');

    const btnQuick8 = document.getElementById('btn-quick-8');
    const btnQuick16 = document.getElementById('btn-quick-16');
    const btnSelectAll = document.getElementById('btn-select-all');
    const btnDeselectAll = document.getElementById('btn-deselect-all');

    const groupsCountInput = document.getElementById('groups-count-input');
    const btnIncGroups = document.getElementById('btn-inc-groups');
    const btnDecGroups = document.getElementById('btn-dec-groups');
    const balanceExplanation = document.getElementById('balance-explanation');
    const balancePreviewChips = document.getElementById('balance-preview-chips');
    const balanceStatusBadge = document.getElementById('balance-status-badge');
    const btnDrawGroups = document.getElementById('btn-draw-groups');
    const drawErrorAlert = document.getElementById('draw-error-alert');
    const drawErrorText = document.getElementById('draw-error-text');
    const groupsResultSection = document.getElementById('groups-result-section');
    const groupsGridContainer = document.getElementById('groups-grid-container');
    const btnRerollGroups = document.getElementById('btn-reroll-groups');
    const btnSaveTournament = document.getElementById('btn-save-tournament');
    const groupsWarningAlert = document.getElementById('groups-warning-alert');
    const groupsWarningText = document.getElementById('groups-warning-text');
    const tournamentForm = document.getElementById('group-tournament-form');

    // Kroky v hlavičce
    const step1Pill = document.getElementById('step-1-pill');
    const step2Pill = document.getElementById('step-2-pill');
    const step3Pill = document.getElementById('step-3-pill');

    // 3. Stav aplikace
    let currentGroups = []; // Array of { order, letter, name, players: [ { id, name, gender, genderLabel } ] }
    let draggedPlayerId = null;
    let draggedFromGroupIdx = null;

    function escapeHtml(text) {
        if (!text) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    // 4. Pomocná funkce pro písmena skupin (0 => A, 1 => B ... 25 => Z, 26 => AA ...)
    function getGroupLetter(index) {
        let letters = '';
        let i = index + 1;
        while (i > 0) {
            let remainder = (i - 1) % 26;
            letters = String.fromCharCode(65 + remainder) + letters;
            i = Math.floor((i - 1) / 26);
        }
        return letters;
    }

    // 5. Filtrování hráčů pro tabulku
    function getFilteredPlayers() {
        if (!searchQuery.trim()) {
            return allPlayers;
        }
        const q = searchQuery.toLowerCase().trim();
        return allPlayers.filter(p => (p.name || '').toLowerCase().includes(q));
    }

    // 6. Vykreslení tabulky hráčů
    function renderTable() {
        const filtered = getFilteredPlayers();
        tableBody.innerHTML = '';

        tableTotalCount.textContent = `Celkem v databázi: ${allPlayers.length} hráčů`;
        tableVisibleCount.textContent = `Zobrazeno: ${filtered.length}`;

        if (filtered.length === 0) {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td colspan="4" class="text-center py-4 text-muted">
                    <i class="mdi mdi-account-off fs-2 d-block mb-1 text-muted"></i>
                    Žádný hráč neodpovídá výrazu "${escapeHtml(searchQuery)}".
                </td>
            `;
            tableBody.appendChild(tr);
            return;
        }

        filtered.forEach(p => {
            const isSelected = selectedPlayerIds.has(p.id);
            const tr = document.createElement('tr');
            tr.className = `player-table-row ${isSelected ? 'table-primary is-selected' : ''}`;
            tr.setAttribute('data-id', p.id);

            const matchesCount = typeof p.matches_count !== 'undefined' ? p.matches_count : 0;
            const winsCount = typeof p.wins_count !== 'undefined' ? p.wins_count : 0;
            const initial = p.name ? p.name.charAt(0).toUpperCase() : '?';

            tr.innerHTML = `
                <td>
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-2 fw-bold" style="width: 32px; height: 32px; min-width: 32px; font-size: 0.8rem;">
                            ${initial}
                        </div>
                        <div>
                            <span class="player-name fw-bold text-dark">${escapeHtml(p.name)}</span>
                            <small class="text-muted d-block" style="font-size: 0.72rem;">
                                <i class="mdi ${p.gender === 'female' ? 'mdi-gender-female text-danger' : 'mdi-gender-male text-primary'}"></i>
                                ${escapeHtml(p.gender_label || (p.gender === 'female' ? 'Žena' : 'Muž'))}
                            </small>
                        </div>
                    </div>
                </td>
                <td class="text-center">
                    <span class="badge bg-light text-dark border px-2 py-1" style="font-size: 0.8rem;">
                        ${matchesCount} záp. / ${winsCount} výh.
                    </span>
                </td>
                <td class="text-center">
                    ${isSelected
                        ? `<span class="badge bg-success text-white py-1 px-2"><i class="mdi mdi-check"></i> Vybrán</span>`
                        : `<span class="badge bg-light text-primary border py-1 px-2"><i class="mdi mdi-plus"></i> Vybrat</span>`
                    }
                </td>
                <td class="text-end">
                    <div class="form-check m-0 p-0 d-inline-block">
                        <input class="form-check-input player-row-checkbox" type="checkbox" value="${p.id}" ${isSelected ? 'checked' : ''} style="cursor: pointer;">
                    </div>
                </td>
            `;

            // Kliknutí na řádek tabulky
            tr.addEventListener('click', function (e) {
                if (e.target.classList.contains('player-row-checkbox')) {
                    // Checkbox byl kliknut přímo, necháme ho změnit a jen zpropagujeme stav
                    togglePlayerSelection(p.id, e.target.checked);
                } else {
                    togglePlayerSelection(p.id);
                }
            });

            tableBody.appendChild(tr);
        });
    }

    // 7. Vykreslení pravého sidebaru s vybranými hráči
    function renderSidebar() {
        const count = selectedPlayerIds.size;

        sidebarCountText.textContent = `Počet hráčů: ${count}`;
        sidebarCountBadge.textContent = count;

        if (count >= 4) {
            sidebarCountBadge.className = 'badge badge-gradient-success fs-6';
        } else if (count >= 2) {
            sidebarCountBadge.className = 'badge badge-gradient-info fs-6';
        } else {
            sidebarCountBadge.className = 'badge bg-secondary fs-6';
        }

        sidebarPlayersList.innerHTML = '';

        if (count === 0) {
            btnClearSelection.style.display = 'none';
            sidebarPlayersList.innerHTML = `
                <div class="text-center py-4 text-muted" id="sidebar-empty-state">
                    <i class="mdi mdi-account-group-outline fs-2 d-block mb-1 text-muted"></i>
                    <div class="fw-bold" style="font-size: 0.9rem;">Zatím nebyl vybrán žádný hráč</div>
                    <small class="text-muted" style="font-size: 0.78rem;">Klikněte na hráče v tabulce vlevo.</small>
                </div>
            `;
        } else {
            btnClearSelection.style.display = 'inline-block';

            selectedPlayerIds.forEach(id => {
                const player = allPlayers.find(p => p.id === id);
                if (player) {
                    const genderLabel = player.gender === 'female' ? 'Žena' : 'Muž';
                    const genderBadgeClass = player.gender === 'female' ? 'bg-danger text-white' : 'bg-primary text-white';
                    const genderIcon = player.gender === 'female' ? 'mdi-gender-female' : 'mdi-gender-male';
                    const initial = player.name ? player.name.charAt(0).toUpperCase() : '?';

                    const item = document.createElement('div');
                    item.className = 'selected-player-item d-flex justify-content-between align-items-center';
                    item.innerHTML = `
                        <div class="d-flex align-items-center text-truncate me-2">
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-2 fw-bold" style="width: 26px; height: 26px; min-width: 26px; font-size: 0.75rem;">
                                ${initial}
                            </div>
                            <div class="text-truncate">
                                <span class="fw-bold text-dark text-truncate d-block" style="font-size: 0.85rem;" title="${escapeHtml(player.name)}">${escapeHtml(player.name)}</span>
                                <span class="badge ${genderBadgeClass}" style="font-size: 0.65rem; padding: 2px 5px;">
                                    <i class="mdi ${genderIcon} me-1"></i>${genderLabel}
                                </span>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline-danger btn-xs p-1 px-2 btn-remove-player" data-id="${player.id}" title="Odebrat z turnaje">
                            <i class="mdi mdi-close"></i>
                        </button>
                    `;

                    item.querySelector('.btn-remove-player').addEventListener('click', function (e) {
                        e.stopPropagation();
                        togglePlayerSelection(player.id, false);
                    });

                    sidebarPlayersList.appendChild(item);
                }
            });
        }

        updateBalancePreview();
    }

    // 8. Toggling výběru hráče
    function togglePlayerSelection(id, forceState) {
        id = parseInt(id, 10);
        const shouldSelect = typeof forceState === 'boolean' ? forceState : !selectedPlayerIds.has(id);

        if (shouldSelect) {
            selectedPlayerIds.add(id);
        } else {
            selectedPlayerIds.delete(id);
        }

        renderTable();
        renderSidebar();
    }

    // 9. Aktualizace náhledu vyvážení (Balance Preview)
    function updateBalancePreview() {
        const total = selectedPlayerIds.size;
        const groupsCount = parseInt(groupsCountInput.value, 10) || 1;

        balancePreviewChips.innerHTML = '';

        if (total === 0) {
            balanceExplanation.textContent = 'Vyberte hráče a zvolte počet skupin pro náhled rovnoměrného rozložení.';
            balanceStatusBadge.textContent = 'Nevybráni hráči';
            balanceStatusBadge.className = 'badge bg-secondary';
            return;
        }

        if (groupsCount > total) {
            balanceExplanation.innerHTML = `<span class="text-danger fw-bold">Chyba:</span> Počet skupin (${groupsCount}) nemůže být vyšší než počet hráčů (${total}).`;
            balanceStatusBadge.textContent = 'Příliš mnoho skupin';
            balanceStatusBadge.className = 'badge bg-danger';
            return;
        }

        const minNeeded = groupsCount * 2;
        if (total < minNeeded) {
            balanceExplanation.innerHTML = `<span class="text-danger fw-bold">Nedostatek hráčů:</span> Každá skupina musí mít alespoň 2 hráče. Pro ${groupsCount} skupin potřebujete alespoň ${minNeeded} hráčů (chybí ${minNeeded - total}).`;
            balanceStatusBadge.textContent = 'Minimálně 2 na skupinu';
            balanceStatusBadge.className = 'badge bg-warning text-dark';
            return;
        }

        // Výpočet rovnoměrného rozdělení zbytků
        const base = Math.floor(total / groupsCount);
        const remainder = total % groupsCount;
        const counts = [];

        for (let i = 0; i < groupsCount; i++) {
            const size = base + (i < remainder ? 1 : 0);
            counts.push(size);

            const chip = document.createElement('span');
            chip.className = 'badge bg-white text-dark border px-2 py-1 shadow-sm';
            chip.innerHTML = `<strong>Skupina ${getGroupLetter(i)}:</strong> ${size} hráčů`;
            balancePreviewChips.appendChild(chip);
        }

        balanceExplanation.innerHTML = `<strong>${total} hráčů</strong> bude rozděleno do <strong>${groupsCount} skupin</strong> (poměr: ${counts.join(', ')}).`;
        balanceStatusBadge.textContent = 'Optimální rozložení';
        balanceStatusBadge.className = 'badge bg-success';
    }

    // 10. Vyhledávání v reálném čase
    playerTableSearch.addEventListener('input', function () {
        searchQuery = this.value;
        renderTable();
    });

    btnClearTableSearch.addEventListener('click', function () {
        playerTableSearch.value = '';
        searchQuery = '';
        renderTable();
    });

    // 11. Tlačítka pro rychlý výběr
    btnQuick8.addEventListener('click', function () {
        allPlayers.slice(0, 8).forEach(p => selectedPlayerIds.add(p.id));
        renderTable();
        renderSidebar();
    });

    btnQuick16.addEventListener('click', function () {
        allPlayers.slice(0, 16).forEach(p => selectedPlayerIds.add(p.id));
        renderTable();
        renderSidebar();
    });

    btnSelectAll.addEventListener('click', function () {
        getFilteredPlayers().forEach(p => selectedPlayerIds.add(p.id));
        renderTable();
        renderSidebar();
    });

    btnDeselectAll.addEventListener('click', function () {
        selectedPlayerIds.clear();
        renderTable();
        renderSidebar();
    });

    btnClearSelection.addEventListener('click', function () {
        selectedPlayerIds.clear();
        renderTable();
        renderSidebar();
    });

    // 12. Tlačítka + a - pro počet skupin
    btnIncGroups.addEventListener('click', function () {
        let val = parseInt(groupsCountInput.value, 10) || 1;
        if (val < 26) groupsCountInput.value = val + 1;
        updateBalancePreview();
    });

    btnDecGroups.addEventListener('click', function () {
        let val = parseInt(groupsCountInput.value, 10) || 1;
        if (val > 1) groupsCountInput.value = val - 1;
        updateBalancePreview();
    });

    groupsCountInput.addEventListener('input', updateBalancePreview);

    // 13. Algoritmus Fisher-Yates pro náhodné zamíchání pole
    function fisherYatesShuffle(array) {
        const arr = [...array];
        for (let i = arr.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [arr[i], arr[j]] = [arr[j], arr[i]];
        }
        return arr;
    }

    // 14. Rozlosování do skupin
    function executeGroupDraw() {
        drawErrorAlert.classList.add('d-none');

        const players = Array.from(selectedPlayerIds).map(id => {
            const p = allPlayers.find(item => item.id === id);
            return {
                id: p.id,
                name: p.name,
                gender: p.gender,
                genderLabel: p.gender_label || (p.gender === 'female' ? 'Žena' : 'Muž')
            };
        });

        const groupsCount = parseInt(groupsCountInput.value, 10) || 1;

        if (players.length < 2) {
            showDrawError('Vyberte prosím minimálně 2 hráče.');
            return;
        }

        if (groupsCount > players.length) {
            showDrawError(`Počet skupin (${groupsCount}) nemůže být vyšší než počet vybraných hráčů (${players.length}).`);
            return;
        }

        if (players.length < (groupsCount * 2)) {
            showDrawError(`Každá skupina musí obsahovat minimálně 2 hráče. Pro ${groupsCount} skupin je potřeba alespoň ${groupsCount * 2} hráčů.`);
            return;
        }

        // Náhodný los Fisher-Yates
        const shuffled = fisherYatesShuffle(players);
        const base = Math.floor(shuffled.length / groupsCount);
        const remainder = shuffled.length % groupsCount;

        currentGroups = [];
        let offset = 0;

        for (let i = 0; i < groupsCount; i++) {
            const size = base + (i < remainder ? 1 : 0);
            const groupPlayers = shuffled.slice(offset, offset + size);
            offset += size;

            currentGroups.push({
                order: i + 1,
                letter: getGroupLetter(i),
                name: 'Skupina ' + getGroupLetter(i),
                players: groupPlayers
            });
        }

        renderGroupCards();

        // Zobrazení výsledné sekce a posun
        groupsResultSection.classList.remove('d-none');
        step1Pill.className = 'step-pill completed';
        step2Pill.className = 'step-pill active';
        step3Pill.className = 'step-pill active';

        groupsResultSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function showDrawError(msg) {
        drawErrorText.textContent = msg;
        drawErrorAlert.classList.remove('d-none');
    }

    btnDrawGroups.addEventListener('click', executeGroupDraw);
    btnRerollGroups.addEventListener('click', executeGroupDraw);

    // 15. Vykreslení karet skupin s Drag & Drop a Quick Move
    function renderGroupCards() {
        groupsGridContainer.innerHTML = '';

        let hasInvalidGroup = false;
        let invalidGroupNames = [];

        currentGroups.forEach((group, gIdx) => {
            const pCount = group.players.length;
            const isInvalid = pCount < 2;

            if (isInvalid) {
                hasInvalidGroup = true;
                invalidGroupNames.push(group.name);
            }

            const col = document.createElement('div');
            col.className = 'col-md-6 col-xl-4';

            col.innerHTML = `
                <div class="card group-card h-100 ${isInvalid ? 'has-error' : ''}" data-group-index="${gIdx}">
                    <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary fs-6">${group.letter}</span>
                            <h5 class="fw-bold text-dark mb-0">${group.name}</h5>
                        </div>
                        <span class="badge ${isInvalid ? 'bg-danger' : 'bg-success'} group-count-badge">
                            ${pCount} ${pCount === 1 ? 'hráč' : (pCount >= 2 && pCount <= 4 ? 'hráči' : 'hráčů')}
                        </span>
                    </div>

                    <div class="card-body p-2">
                        <div class="group-drop-zone" data-group-index="${gIdx}">
                            ${group.players.map((p, pIdx) => `
                                <div class="player-draggable" draggable="true" data-player-id="${p.id}" data-group-index="${gIdx}">
                                    <div class="d-flex align-items-center text-truncate me-2">
                                        <i class="mdi mdi-drag-vertical drag-handle me-1" title="Chytit a přetáhnout"></i>
                                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-2 fw-bold" style="width: 26px; height: 26px; min-width: 26px; font-size: 0.75rem;">
                                            ${p.name.charAt(0)}
                                        </div>
                                        <span class="fw-bold text-dark text-truncate text-small" title="${escapeHtml(p.name)}">${escapeHtml(p.name)}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                        <div class="dropdown">
                                            <button class="btn btn-outline-secondary btn-xs p-1 px-2 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Přesunout do jiné skupiny">
                                                Přesunout
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                ${currentGroups.map((tg, targetGIdx) => targetGIdx !== gIdx ? `
                                                    <li>
                                                        <a class="dropdown-item btn-quick-move" href="#" data-player-id="${p.id}" data-from-group="${gIdx}" data-to-group="${targetGIdx}">
                                                            <i class="mdi mdi-arrow-right text-primary me-1"></i> Do ${escapeHtml(tg.name)}
                                                        </a>
                                                    </li>
                                                ` : '').join('')}
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            `).join('')}

                            ${pCount === 0 ? `
                                <div class="text-center py-4 text-muted fst-italic">
                                    <i class="mdi mdi-tray-arrow-down fs-3 d-block mb-1"></i>
                                    Sem přetáhněte hráče
                                </div>
                            ` : ''}
                        </div>
                    </div>
                </div>
            `;

            groupsGridContainer.appendChild(col);
        });

        // Kontrola varování
        if (hasInvalidGroup) {
            groupsWarningText.textContent = `Skupiny [${invalidGroupNames.join(', ')}] mají méně než 2 hráče. Každá skupina musí obsahovat minimálně 2 hráče. Přetáhněte hráče do těchto skupin.`;
            groupsWarningAlert.classList.remove('d-none');
            btnSaveTournament.disabled = true;
        } else {
            groupsWarningAlert.classList.add('d-none');
            btnSaveTournament.disabled = false;
        }

        // Aktivace Drag & Drop listenerů
        setupDragAndDrop();

        // Aktivace Quick Move dropdownů
        setupQuickMove();

        // Aktualizace skrytých formulářových polí
        syncFormInputs();
    }

    // 16. Nastavení HTML5 Drag and Drop událostí
    function setupDragAndDrop() {
        const draggables = document.querySelectorAll('.player-draggable');
        const dropZones = document.querySelectorAll('.group-drop-zone');

        draggables.forEach(draggable => {
            draggable.addEventListener('dragstart', function (e) {
                draggedPlayerId = parseInt(this.dataset.playerId, 10);
                draggedFromGroupIdx = parseInt(this.dataset.groupIndex, 10);
                this.classList.add('dragging');
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', draggedPlayerId);
            });

            draggable.addEventListener('dragend', function () {
                this.classList.remove('dragging');
                dropZones.forEach(zone => zone.classList.remove('drag-over'));
            });
        });

        dropZones.forEach(zone => {
            zone.addEventListener('dragover', function (e) {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                this.classList.add('drag-over');
            });

            zone.addEventListener('dragleave', function () {
                this.classList.remove('drag-over');
            });

            zone.addEventListener('drop', function (e) {
                e.preventDefault();
                this.classList.remove('drag-over');

                const targetGroupIdx = parseInt(this.dataset.groupIndex, 10);
                if (isNaN(draggedPlayerId) || isNaN(draggedFromGroupIdx) || targetGroupIdx === draggedFromGroupIdx) {
                    return;
                }

                movePlayerBetweenGroups(draggedPlayerId, draggedFromGroupIdx, targetGroupIdx);
            });
        });
    }

    // 17. Nastavení Quick Move
    function setupQuickMove() {
        document.querySelectorAll('.btn-quick-move').forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                const pId = parseInt(this.dataset.playerId, 10);
                const fromIdx = parseInt(this.dataset.fromGroup, 10);
                const toIdx = parseInt(this.dataset.toGroup, 10);

                movePlayerBetweenGroups(pId, fromIdx, toIdx);
            });
        });
    }

    // 18. Přesun hráče mezi skupinami
    function movePlayerBetweenGroups(playerId, fromGroupIdx, toGroupIdx) {
        const fromGroup = currentGroups[fromGroupIdx];
        const toGroup = currentGroups[toGroupIdx];

        if (!fromGroup || !toGroup) return;

        const playerIdx = fromGroup.players.findIndex(p => p.id === playerId);
        if (playerIdx === -1) return;

        const [player] = fromGroup.players.splice(playerIdx, 1);
        toGroup.players.push(player);

        renderGroupCards();
    }

    // 19. Synchronizace datových struktur do skrytých inputů formuláře
    function syncFormInputs() {
        const existingInputs = tournamentForm.querySelectorAll('.hidden-group-input');
        existingInputs.forEach(el => el.remove());

        currentGroups.forEach((group, gIdx) => {
            const nameInput = document.createElement('input');
            nameInput.type = 'hidden';
            nameInput.className = 'hidden-group-input';
            nameInput.name = `groups[${gIdx}][name]`;
            nameInput.value = group.name;
            tournamentForm.appendChild(nameInput);

            group.players.forEach((player) => {
                const pInput = document.createElement('input');
                pInput.type = 'hidden';
                pInput.className = 'hidden-group-input';
                pInput.name = `groups[${gIdx}][player_ids][]`;
                pInput.value = player.id;
                tournamentForm.appendChild(pInput);
            });
        });

        // Přidáme i obecné vstupy players[] pro kompatibilitu
        selectedPlayerIds.forEach(id => {
            const pInput = document.createElement('input');
            pInput.type = 'hidden';
            pInput.className = 'hidden-group-input';
            pInput.name = 'players[]';
            pInput.value = id;
            tournamentForm.appendChild(pInput);
        });
    }

    // 20. Validace odeslání formuláře
    tournamentForm.addEventListener('submit', function (e) {
        if (currentGroups.length === 0) {
            e.preventDefault();
            alert('Nejprve prosím rozlosujte hráče do skupin.');
            return;
        }

        for (const g of currentGroups) {
            if (g.players.length < 2) {
                e.preventDefault();
                alert(`Skupina "${g.name}" obsahuje méně než 2 hráče. Každá skupina musí obsahovat alespoň 2 hráče.`);
                return;
            }
        }

        syncFormInputs();
    });

    // 21. Přepínání popisu zvoleného formátu turnaje
    const tournamentTypeSelect = document.getElementById('tournament-type');
    const tournamentTypeDesc = document.getElementById('tournament-type-desc');
    const typeDescriptions = {
        'groups_only': 'Pouze základní skupiny a tabulky. Každý hráč odehraje zápas se všemi soupeři ve své skupině (Round-Robin).',
        'groups_single_elimination': 'Základní skupiny, ze kterých nejlepší hráči postoupí do vyřazovacího pavouka (Single Elimination KO).',
        'groups_double_elimination': 'Základní skupiny s postupem do Double Elimination (Pavouk vítězů A, poražených B a Grand Finále).'
    };

    if (tournamentTypeSelect && tournamentTypeDesc) {
        tournamentTypeSelect.addEventListener('change', function () {
            tournamentTypeDesc.textContent = typeDescriptions[this.value] || '';
        });
        tournamentTypeDesc.textContent = typeDescriptions[tournamentTypeSelect.value] || '';
    }

    // 22. Inicializace při načtení stránky
    renderTable();
    renderSidebar();

    // Pokud existují data z old('groups') po chybě validace, obnovíme je
    if (oldGroupsData && Array.isArray(oldGroupsData) && oldGroupsData.length > 0) {
        currentGroups = oldGroupsData.map((g, idx) => {
            const pIds = g.player_ids || [];
            const groupPlayers = pIds.map(pid => {
                const found = allPlayers.find(p => p.id === parseInt(pid, 10));
                return found ? {
                    id: found.id,
                    name: found.name,
                    gender: found.gender,
                    genderLabel: found.gender_label || (found.gender === 'female' ? 'Žena' : 'Muž')
                } : null;
            }).filter(Boolean);

            return {
                order: idx + 1,
                letter: getGroupLetter(idx),
                name: g.name || ('Skupina ' + getGroupLetter(idx)),
                players: groupPlayers
            };
        });

        renderGroupCards();
        groupsResultSection.classList.remove('d-none');
        step1Pill.className = 'step-pill completed';
        step2Pill.className = 'step-pill active';
        step3Pill.className = 'step-pill active';
    }
});
</script>
@endpush
