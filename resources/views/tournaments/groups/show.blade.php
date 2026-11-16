@extends('layouts.app')

@section('title', 'Základní skupiny: ' . $tournament->name)

@push('styles')
<style>
    /* 0. Výrazné barevné kódování skupin (Skupina A, B, C...) */
    .group-nav-btn {
        border-radius: 8px 8px 0 0 !important;
        border: 2px solid transparent !important;
        border-bottom: 3px solid transparent !important;
        transition: all 0.2s ease-in-out;
        padding: 9px 18px !important;
        background-color: #f8f9fa;
        color: #495057;
        margin-right: 4px;
        position: relative;
    }
    .group-nav-btn:hover {
        background-color: var(--group-bg, #f0f7ff);
        color: var(--group-color, #0d6efd);
    }
    .group-nav-btn.active {
        border-top: 4px solid var(--group-color, #0d6efd) !important;
        border-left: 1px solid #dee2e6 !important;
        border-right: 1px solid #dee2e6 !important;
        border-bottom: 3px solid #ffffff !important;
        background-color: #ffffff !important;
        color: var(--group-color, #0d6efd) !important;
        box-shadow: 0 -3px 10px rgba(0,0,0,0.06);
    }
    .group-nav-btn.active .group-tab-dot {
        box-shadow: 0 0 0 3px var(--group-color-glow, rgba(13, 110, 253, 0.25));
    }
    .group-banner-accent {
        border-left: 5px solid var(--group-color) !important;
        background-color: var(--group-bg);
    }

    /* 1. Dvojité barevné rozlišení: Terče (Board target accents) */
    .target-color-1 { --target-accent: #0d6efd; --target-bg: #e7f1ff; --target-text: #084298; } /* Modrá */
    .target-color-2 { --target-accent: #6f42c1; --target-bg: #f1e6ff; --target-text: #432874; } /* Fialová */
    .target-color-3 { --target-accent: #0dcaf0; --target-bg: #e0f7fa; --target-text: #055160; } /* Tyrkysová */
    .target-color-4 { --target-accent: #d63384; --target-bg: #fce4ec; --target-text: #880e4f; } /* Růžová */
    .target-color-5 { --target-accent: #fd7e14; --target-bg: #fff3e0; --target-text: #e65100; } /* Oranžová */
    .target-color-6 { --target-accent: #20c997; --target-bg: #e8f5e9; --target-text: #1b5e20; } /* Zelená */
    .target-color-7 { --target-accent: #6610f2; --target-bg: #ede7f6; --target-text: #311b92; } /* Indigo */
    .target-color-8 { --target-accent: #ffc107; --target-bg: #fff8e1; --target-text: #856404; } /* Žlutá */

    .target-badge {
        display: inline-flex;
        align-items: center;
        gap: 2px;
        background-color: var(--target-bg, #f1f3f5);
        color: var(--target-text, #495057);
        border: 1px solid var(--target-accent, #ced4da);
        font-weight: 700;
        font-size: 0.65rem;
        padding: 1px 4px;
        border-radius: 4px;
        line-height: 1.1;
    }

    /* 2. Dvojité barevné rozlišení: Křížová tabulka (Matrix Grid) */
    .matrix-table {
        border-collapse: separate;
        border-spacing: 0;
    }
    .matrix-table th, .matrix-table td {
        vertical-align: middle !important;
        border-color: #e5e9f2;
    }
    .matrix-header-cell {
        background-color: #f8f9fa;
        font-weight: 700;
        white-space: nowrap;
    }
    .matrix-player-col {
        min-width: 140px;
        max-width: 170px;
    }
    .diagonal-cell {
        background: repeating-linear-gradient(
            45deg,
            #f1f3f6,
            #f1f3f6 8px,
            #e9ecf1 8px,
            #e9ecf1 16px
        ) !important;
        cursor: not-allowed;
        user-select: none;
    }
    .matrix-cell {
        cursor: pointer;
        position: relative;
        transition: background-color 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        padding: 5px 6px !important;
        min-width: 95px;
    }
    .matrix-cell:hover:not(.diagonal-cell) {
        box-shadow: inset 0 0 0 2px #C91A17 !important;
        z-index: 2;
    }
    .matrix-cell.has-target {
        border-top: 3.5px solid var(--target-accent) !important;
    }

    /* 3. Dvojité barevné rozlišení: Stavy zápasů v buňce */
    .matrix-cell.status-completed {
        background-color: rgba(25, 135, 84, 0.08) !important;
    }
    .matrix-cell.status-in-progress {
        background-color: var(--active-bg, rgba(255, 193, 7, 0.18)) !important;
        box-shadow: inset 0 0 0 1.5px var(--active-border, rgba(255, 193, 7, 0.8)) !important;
    }
    .matrix-cell.status-pending {
        background-color: #ffffff;
    }

    /* 5. Dynamická paleta pro souběžně hrané zápasy (Concurrent In-Progress Matches) */
    .in-progress-palette-1 {
        --active-bg: rgba(245, 158, 11, 0.18);
        --active-border: #f59e0b;
        --active-dot: #d97706;
        --active-card-border: #f59e0b;
        --active-card-bg: rgba(245, 158, 11, 0.06);
    }
    .in-progress-palette-2 {
        --active-bg: rgba(14, 165, 233, 0.18);
        --active-border: #0ea5e9;
        --active-dot: #0284c7;
        --active-card-border: #0ea5e9;
        --active-card-bg: rgba(14, 165, 233, 0.06);
    }
    .in-progress-palette-3 {
        --active-bg: rgba(168, 85, 247, 0.18);
        --active-border: #a855f7;
        --active-dot: #7e22ce;
        --active-card-border: #a855f7;
        --active-card-bg: rgba(168, 85, 247, 0.06);
    }
    .in-progress-palette-4 {
        --active-bg: rgba(16, 185, 129, 0.18);
        --active-border: #10b981;
        --active-dot: #059669;
        --active-card-border: #10b981;
        --active-card-bg: rgba(16, 185, 129, 0.06);
    }
    .in-progress-palette-5 {
        --active-bg: rgba(244, 63, 94, 0.18);
        --active-border: #f43f5e;
        --active-dot: #e11d48;
        --active-card-border: #f43f5e;
        --active-card-bg: rgba(244, 63, 94, 0.06);
    }
    .in-progress-palette-6 {
        --active-bg: rgba(99, 102, 241, 0.18);
        --active-border: #6366f1;
        --active-dot: #4338ca;
        --active-card-border: #6366f1;
        --active-card-bg: rgba(99, 102, 241, 0.06);
    }

    .matrix-cell.status-in-progress .pulsing-dot,
    .match-card.status-in-progress .pulsing-dot {
        background-color: var(--active-dot, #ff9800) !important;
    }
    .match-card.status-in-progress {
        border-color: var(--active-card-border, #ffc107) !important;
        background-color: var(--active-card-bg, rgba(255, 193, 7, 0.05)) !important;
    }

    /* 6. Zrcadlový hover efekt v křížové tabulce (Mirror Hover Highlight) */
    .matrix-cell.mirror-hover-highlight {
        outline: 2.5px solid #4f46e5 !important;
        outline-offset: -2.5px;
        z-index: 10 !important;
        position: relative;
        box-shadow: 0 0 12px rgba(79, 70, 229, 0.45) !important;
    }
    .match-card.mirror-hover-highlight {
        outline: 2.5px solid #4f46e5 !important;
        outline-offset: -2px;
        box-shadow: 0 4px 14px rgba(79, 70, 229, 0.25) !important;
        transform: translateY(-1px);
    }

    /* Zobrazení čísel skóre legů v popoveru */
    .popover-leg-counter {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 48px;
        height: 38px;
        font-size: 1.5rem;
        font-weight: 800;
        color: #0f172a !important;
        background-color: #ffffff;
        user-select: none;
        line-height: 1;
    }

    .matrix-score-input {
        width: 34px !important;
        height: 30px !important;
        padding: 0 !important;
        text-align: center;
        font-weight: 700;
        font-size: 0.95rem;
        border-radius: 6px;
        border: 1px solid #ced4da;
        transition: all 0.15s ease-in-out;
    }
    .matrix-score-input:focus {
        border-color: #C91A17;
        box-shadow: 0 0 0 0.2rem rgba(201, 26, 23, 0.25);
        background-color: #ffffff;
    }
    .matrix-score-input::-webkit-outer-spin-button,
    .matrix-score-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .matrix-score-input[type=number] {
        -moz-appearance: textfield;
    }
    .cell-win {
        background-color: rgba(25, 135, 84, 0.16) !important;
        border-color: rgba(25, 135, 84, 0.35) !important;
    }
    .cell-win .row-score {
        color: #198754 !important;
        background-color: rgba(25, 135, 84, 0.15) !important;
        border-color: rgba(25, 135, 84, 0.4) !important;
        font-weight: 800 !important;
    }
    .cell-win .col-score {
        color: #dc3545 !important;
        background-color: rgba(220, 53, 69, 0.08) !important;
        border-color: rgba(220, 53, 69, 0.3) !important;
        font-weight: 600 !important;
    }
    .cell-loss {
        background-color: rgba(220, 53, 69, 0.14) !important;
        border-color: rgba(220, 53, 69, 0.35) !important;
    }
    .cell-loss .row-score {
        color: #dc3545 !important;
        background-color: rgba(220, 53, 69, 0.15) !important;
        border-color: rgba(220, 53, 69, 0.4) !important;
        font-weight: 800 !important;
    }
    .cell-loss .col-score {
        color: #198754 !important;
        background-color: rgba(25, 135, 84, 0.08) !important;
        border-color: rgba(25, 135, 84, 0.3) !important;
        font-weight: 600 !important;
    }
    .cell-draw {
        background-color: rgba(255, 193, 7, 0.20) !important;
        border-color: rgba(255, 193, 7, 0.4) !important;
    }
    .cell-draw .row-score,
    .cell-draw .col-score {
        color: #b45309 !important;
        background-color: rgba(255, 193, 7, 0.15) !important;
        border-color: rgba(255, 193, 7, 0.4) !important;
        font-weight: 800 !important;
    }
    .cell-win .cell-score-colon {
        color: #198754 !important;
    }
    .cell-loss .cell-score-colon {
        color: #dc3545 !important;
    }
    .cell-draw .cell-score-colon {
        color: #b45309 !important;
    }
    .save-indicator-badge {
        transition: opacity 0.3s ease-in-out;
    }

    /* Medaile v tabulce */
    .medal-badge-gold {
        background: linear-gradient(135deg, #ffd700 0%, #ffb700 100%);
        color: #000;
        box-shadow: 0 2px 4px rgba(255, 183, 0, 0.3);
    }
    .medal-badge-silver {
        background: linear-gradient(135deg, #e0e0e0 0%, #b0b0b0 100%);
        color: #212529;
        box-shadow: 0 2px 4px rgba(176, 176, 176, 0.3);
    }
    .medal-badge-bronze {
        background: linear-gradient(135deg, #e69d67 0%, #cd7f32 100%);
        color: #fff;
        box-shadow: 0 2px 4px rgba(205, 127, 50, 0.3);
    }

    /* Pulzující indikátor pro stav "Právě se hraje" */
    .pulsing-dot {
        display: inline-block;
        width: 7px;
        height: 7px;
        background-color: #ff9800;
        border-radius: 50%;
        animation: pulse-dot 1.2s infinite ease-in-out;
        vertical-align: middle;
    }
    @keyframes pulse-dot {
        0% { transform: scale(0.85); opacity: 0.6; }
        50% { transform: scale(1.35); opacity: 1; }
        100% { transform: scale(0.85); opacity: 0.6; }
    }

    .match-status-dropdown .dropdown-toggle::after {
        margin-left: 0.4em;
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
        background-color: var(--brand-red, #C91A17) !important;
        color: #ffffff !important;
    }
    .match-status-dropdown .dropdown-item.active,
    .match-status-dropdown .dropdown-item:active {
        background-color: var(--brand-red, #C91A17) !important;
        color: #ffffff !important;
        font-weight: 700;
    }
    .match-status-dropdown .dropdown-item:hover *,
    .match-status-dropdown .dropdown-item:focus *,
    .match-status-dropdown .dropdown-item.active *,
    .match-status-dropdown .dropdown-item:active * {
        color: #ffffff !important;
    }
    .match-status-dropdown .dropdown-item:hover .badge,
    .match-status-dropdown .dropdown-item:focus .badge,
    .match-status-dropdown .dropdown-item.active .badge,
    .match-status-dropdown .dropdown-item:active .badge {
        box-shadow: 0 0 0 1.5px #ffffff !important;
    }
    .match-card {
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
        cursor: pointer;
    }
    .match-card:hover {
        box-shadow: 0 4px 10px rgba(0,0,0,0.08) !important;
    }
    .match-card.has-target {
        border-left: 4.5px solid var(--target-accent) !important;
    }

    /* 4. Nemodální plovoucí okno (Floating Popover) */
    .match-floating-popover {
        position: absolute;
        z-index: 1060;
        width: 385px;
        max-width: 96vw;
        background: #ffffff;
        border: 1px solid #ced4da;
        border-radius: 12px;
        box-shadow: 0 12px 36px rgba(0, 0, 0, 0.22);
        font-size: 0.85rem;
        animation: popoverFadeIn 0.15s cubic-bezier(0.16, 1, 0.3, 1);
    }
    @keyframes popoverFadeIn {
        from { opacity: 0; transform: translateY(-6px) scale(0.97); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .popover-arrow {
        position: absolute;
        width: 12px;
        height: 12px;
        background: #ffffff;
        transform: rotate(45deg);
        border: 1px solid #ced4da;
        z-index: -1;
    }
    .popover-arrow-top {
        top: -6px;
        border-bottom: none;
        border-right: none;
    }
    .popover-arrow-bottom {
        bottom: -6px;
        border-top: none;
        border-left: none;
    }

    /* 5. Režim uzamčení (Read-only pro křížovou tabulku a zápasy) */
    .matrix-cell.is-locked {
        cursor: default !important;
    }
    .matrix-cell.is-locked .matrix-score-input {
        pointer-events: none !important;
        background-color: transparent !important;
        border: none !important;
    }
    .match-card.is-locked {
        cursor: default !important;
    }
    .match-card.is-locked .match-status-dropdown {
        pointer-events: none !important;
    }
    .match-card.is-locked .match-status-btn::after {
        display: none !important;
    }
</style>
@endpush

@section('content')
<div class="page-header">
    <h3 class="page-title">
        <span class="page-title-icon bg-gradient-primary text-white me-2">
            <i class="mdi mdi-view-grid"></i>
        </span> Skupinový turnaj: {{ $tournament->name }}
    </h3>
    <nav aria-label="breadcrumb">
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('tournaments.index') }}">Turnaje</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $tournament->name }}</li>
        </ul>
    </nav>
</div>

{{-- HLAVIČKA TURNAJE --}}
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="pb-3 border-bottom mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <h2 class="card-title fs-3 mb-0 text-primary">{{ $tournament->name }}</h2>
                            <label class="badge {{ $tournament->status_badge_class }} py-2 px-3 fs-6" id="tournament-status-badge">
                                {{ $tournament->status_label }}
                            </label>
                        </div>
                        <div class="text-muted d-flex flex-wrap gap-3 mt-2 align-items-center">
                            <span><i class="mdi mdi-calendar text-primary me-1"></i> {{ $tournament->date->format('d.m.Y') }}</span>
                            <span><i class="mdi mdi-calendar-text text-primary me-1"></i> Ročník {{ $tournament->season_year }}</span>
                            @if($tournament->counts_for_ranking)
                                <span class="badge bg-success text-white py-1 px-2"><i class="mdi mdi-trophy-award me-1"></i> Započítává se do žebříčku</span>
                            @else
                                <span class="badge bg-secondary text-white py-1 px-2"><i class="mdi mdi-trophy-off me-1"></i> Nezapočítává se (Exhibice)</span>
                            @endif
                            <span><i class="mdi mdi-view-grid-outline text-info me-1"></i> {{ $tournament->groups->count() }} skupiny</span>
                            <span><i class="mdi mdi-numeric text-warning me-1"></i> Best of {{ $tournament->best_of_legs }} legs</span>
                            <span><i class="mdi mdi-account-group text-success me-1"></i> {{ $tournament->players->count() }} hráčů</span>
                        </div>
                    </div>

                    {{-- AKČNÍ TLAČÍTKA PRO EDITACI A PŘECHOD DO PAVOUKA --}}
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <button type="button" class="btn btn-outline-primary fw-bold px-3 py-2 shadow-sm" id="btn-save-all-changes" title="Uložit aktuální stav skóre a výsledků">
                            <i class="mdi mdi-content-save-outline me-1"></i> Uložit změny
                        </button>
                        @if(!$tournament->playoff_generated)
                            <button type="button" class="btn btn-gradient-primary fw-bold px-3 py-2 shadow-sm" id="btn-goto-playoff" title="Přejít na vygenerování a nasazení navazujícího pavouka">
                                <i class="mdi mdi-sitemap me-1"></i> Přejít na pavouk
                            </button>
                        @else
                            <a href="{{ route('tournaments.play', $tournament->id) }}" class="btn btn-gradient-primary fw-bold px-3 py-2 shadow-sm">
                                <i class="mdi mdi-tournament me-1"></i> Přejít na pavouk
                            </a>
                        @endif
                        <span id="global-save-status" class="ms-1" style="font-size: 0.85rem;"></span>
                    </div>
                </div>

                @php
                    $groupPalettes = [
                        ['border' => '#0d6efd', 'bg' => '#f0f7ff', 'badge' => '#0d6efd', 'text' => '#084298', 'glow' => 'rgba(13, 110, 253, 0.25)'],
                        ['border' => '#6f42c1', 'bg' => '#f8f4ff', 'badge' => '#6f42c1', 'text' => '#432874', 'glow' => 'rgba(111, 66, 193, 0.25)'],
                        ['border' => '#198754', 'bg' => '#f0fdf4', 'badge' => '#198754', 'text' => '#0f5132', 'glow' => 'rgba(25, 135, 84, 0.25)'],
                        ['border' => '#fd7e14', 'bg' => '#fff8f0', 'badge' => '#fd7e14', 'text' => '#9a4706', 'glow' => 'rgba(253, 126, 20, 0.25)'],
                        ['border' => '#087990', 'bg' => '#f0fcff', 'badge' => '#087990', 'text' => '#055160', 'glow' => 'rgba(8, 121, 144, 0.25)'],
                        ['border' => '#d63384', 'bg' => '#fff0f6', 'badge' => '#d63384', 'text' => '#880e4f', 'glow' => 'rgba(214, 51, 132, 0.25)'],
                        ['border' => '#b28900', 'bg' => '#fffdf0', 'badge' => '#b28900', 'text' => '#856404', 'glow' => 'rgba(178, 137, 0, 0.25)'],
                        ['border' => '#6610f2', 'bg' => '#f5f0ff', 'badge' => '#6610f2', 'text' => '#311b92', 'glow' => 'rgba(102, 16, 242, 0.25)'],
                    ];
                @endphp

                {{-- NAVIGAČNÍ ZÁLOŽKY PRO JEDNOTLIVÉ SKUPINY S VÝRAZNÝM BAREVNÝM KÓDOVÁNÍM --}}
                <ul class="nav nav-tabs card-header-tabs border-0" id="groupTabs" role="tablist">
                    @foreach($tournament->groups as $index => $group)
                        @php
                            $gp = $groupPalettes[$index % count($groupPalettes)];
                        @endphp
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold group-nav-btn {{ $index === 0 ? 'active' : '' }}" 
                                    id="tab-group-{{ $group->id }}-btn" 
                                    data-bs-toggle="tab" 
                                    data-bs-target="#tab-group-{{ $group->id }}" 
                                    type="button" 
                                    role="tab" 
                                    aria-controls="tab-group-{{ $group->id }}" 
                                    aria-selected="{{ $index === 0 ? 'true' : 'false' }}"
                                    style="--group-color: {{ $gp['border'] }}; --group-bg: {{ $gp['bg'] }}; --group-color-glow: {{ $gp['glow'] }};">
                                <span class="d-inline-block rounded-circle me-1 group-tab-dot" style="width: 11px; height: 11px; background-color: {{ $gp['border'] }};"></span>
                                <span class="group-tab-name">{{ $group->name }}</span>
                                <span class="badge rounded-pill ms-1 {{ $index === 0 ? 'text-white' : 'bg-light text-dark border' }}" 
                                      style="{{ $index === 0 ? 'background-color: ' . $gp['border'] . ';' : '' }}">
                                    {{ $group->players->count() }}
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>

{{-- 2.5 NAVAZUJÍCÍ PLAYOFF BANNER (POKUD JE PLAYOFF JIŽ VYGENEROVÁN) --}}
@if($tournament->playoff_generated)
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0 border-start border-5 border-primary" style="background: linear-gradient(135deg, #ffffff 0%, #fff5f5 100%);">
                <div class="card-body p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge bg-primary text-white py-1 px-2 fw-bold">
                                <i class="mdi mdi-sitemap me-1"></i>Playoff aktivní
                            </span>
                            <h4 class="card-title text-primary mb-0 fs-4 fw-bold">
                                {{ $tournament->format_label }}
                            </h4>
                        </div>
                        <p class="text-muted mb-0">
                            @if(!$tournament->is_seeding_finalized)
                                Playoff pavouk byl vygenerován (velikost: {{ $tournament->playoff_bracket_size ?? 8 }} pozic). Dokončete nasazení postupujících hráčů do jednotlivých pozic v pavouku.
                            @else
                                Vyřazovací fáze turnaje (Playoff) probíhá. Výsledky skupin jsou uloženy a můžete zadávat výsledky zápasů v pavouku.
                            @endif
                        </p>
                    </div>
                    <div>
                        <a href="{{ route('tournaments.play', $tournament->id) }}" class="btn btn-gradient-primary btn-lg fw-bold px-4 shadow-sm">
                            <i class="mdi mdi-tournament me-1"></i>
                            @if(!$tournament->is_seeding_finalized)
                                Přejít k nasazení do pavouka
                            @else
                                Otevřít vyřazovacího pavouka
                            @endif
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- 3. AUTOMATICKÉ VYHLÁŠENÍ VÝSLEDKŮ (REŽIM VÝSLEDKY / UZAMČENO) --}}
<div id="tournament-results-section" class="row mb-4 {{ ($isLocked ?? false) ? '' : 'd-none' }}">
    <div class="col-12">
        <div class="card shadow-sm border-0 border-top border-4 border-success">
            <div class="card-body">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 pb-3 border-bottom">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <h3 class="card-title fs-4 fw-bold text-success mb-0">
                                <i class="mdi mdi-trophy-variant text-warning me-2"></i> Konečné vyhlášení výsledků
                            </h3>
                            <span class="badge bg-success text-white py-1 px-2 fw-bold">
                                <i class="mdi mdi-lock me-1"></i>Výsledky uzavřeny
                            </span>
                        </div>
                        <p class="text-muted mb-0 small">
                            Všechny zápasy základních skupin byly úspěšně odehrány. Rozpis a tabulky jsou uzamčeny v režimu pro čtení.
                        </p>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        @if(!$tournament->playoff_generated)
                            <button type="button" class="btn btn-gradient-primary fw-bold px-3 py-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#modal-generate-playoff">
                                <i class="mdi mdi-sitemap me-1"></i> Vygenerovat navazující Playoff
                            </button>
                        @else
                            <a href="{{ route('tournaments.play', $tournament->id) }}" class="btn btn-gradient-primary fw-bold px-3 py-2 shadow-sm">
                                <i class="mdi mdi-tournament me-1"></i> Otevřít Playoff pavouka
                            </a>
                        @endif
                        {{-- 4. Tlačítko pro odemčení a dodatečné úpravy --}}
                        <button type="button" class="btn btn-warning fw-bold text-dark px-3 py-2 shadow-sm" id="btn-unlock-tournament" title="Odemknout turnaj a umožnit dodatečné úpravy zápasů">
                            <i class="mdi mdi-lock-open-variant me-1"></i> Upravit skupiny / Znovu otevřít zápasy
                        </button>
                    </div>
                </div>

                {{-- PÓDIUM / VÝSLEDKY JEDNOTLIVÝCH SKUPIN S BAREVNÝM KÓDOVÁNÍM --}}
                <div class="row g-3" id="results-podium-container">
                    @foreach($tournament->groups as $grpIndex => $grp)
                        @php
                            $grpStandings = $grp->getStandings();
                            $grpPalette = $groupPalettes[$grpIndex % count($groupPalettes)];
                        @endphp
                        <div class="col-md-6 col-lg-{{ count($tournament->groups) == 1 ? '12' : (count($tournament->groups) == 2 ? '6' : '4') }}" id="podium-group-{{ $grp->id }}">
                            <div class="card border shadow-sm h-100" style="border-top: 4px solid {{ $grpPalette['border'] }} !important; border-color: rgba(0,0,0,0.08);">
                                <div class="card-header bg-white py-2 px-3 fw-bold d-flex justify-content-between align-items-center border-bottom">
                                    <span class="fw-bold fs-6" style="color: {{ $grpPalette['border'] }};">
                                        <i class="mdi mdi-view-grid-outline me-1"></i> {{ $grp->name }}
                                    </span>
                                    <span class="badge py-1 px-2 fw-bold" style="background-color: {{ $grpPalette['bg'] }}; color: {{ $grpPalette['text'] }}; border: 1px solid {{ $grpPalette['border'] }};">
                                        Konečné pořadí
                                    </span>
                                </div>
                                <div class="card-body p-3">
                                    @if($grpStandings->isEmpty())
                                        <div class="text-muted small text-center py-3">Zatím žádné odehrané zápasy.</div>
                                    @else
                                        <div class="d-flex flex-column gap-2 group-podium-list" id="podium-list-{{ $grp->id }}">
                                            @foreach($grpStandings as $item)
                                                <div class="d-flex align-items-center justify-content-between p-2 rounded {{ $item['rank'] == 1 ? 'bg-white border border-warning shadow-sm' : ($item['rank'] == 2 ? 'bg-white border border-secondary-subtle' : ($item['rank'] == 3 ? 'bg-white border border-light' : 'bg-light')) }}">
                                                    <div class="d-flex align-items-center gap-2" style="min-width: 0;">
                                                        @if($item['rank'] == 1)
                                                            <span class="badge medal-badge-gold fw-bold px-2 py-1"><i class="mdi mdi-trophy me-1"></i>1.</span>
                                                        @elseif($item['rank'] == 2)
                                                            <span class="badge medal-badge-silver fw-bold px-2 py-1"><i class="mdi mdi-medal me-1"></i>2.</span>
                                                        @elseif($item['rank'] == 3)
                                                            <span class="badge medal-badge-bronze fw-bold px-2 py-1"><i class="mdi mdi-medal-outline me-1"></i>3.</span>
                                                        @else
                                                            <span class="badge bg-secondary-subtle text-muted fw-bold px-2 py-1">{{ $item['rank'] }}.</span>
                                                        @endif
                                                        <span class="fw-bold text-dark text-truncate" style="font-size: 0.9rem;">
                                                            {{ $item['name'] }}
                                                        </span>
                                                        @if($item['rank'] <= 2 && ($tournament->tournament_type ?? 'groups_only') !== 'groups_only')
                                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-0 px-1" style="font-size: 0.68rem;">Postup</span>
                                                        @endif
                                                    </div>
                                                    <div class="text-end flex-shrink-0 ms-2">
                                                        <span class="badge bg-primary text-white fw-bold px-2 py-1">{{ $item['points'] }} b.</span>
                                                        <small class="text-muted d-block" style="font-size: 0.72rem;">Legy {{ $item['legs_won'] }}:{{ $item['legs_lost'] }} ({{ $item['legs_diff'] > 0 ? '+' . $item['legs_diff'] : $item['legs_diff'] }})</small>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="alert alert-light border py-2 px-3 mt-3 mb-0 d-flex align-items-center justify-content-between text-muted" style="font-size: 0.8rem;">
                    <span><i class="mdi mdi-lock text-success me-1"></i> Křížové tabulky a karty zápasů jsou uzamčeny v režimu pouze pro čtení.</span>
                    <span class="fw-bold text-primary">Milevská liga Group Stage</span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- MODAL PRO VYGENEROVÁNÍ PLAYOFF PAVOUKA ZE SKUPIN --}}
<div class="modal fade" id="modal-generate-playoff" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg border-primary">
            <form id="form-generate-playoff" action="{{ route('tournaments.groups.generatePlayoff', $tournament->id) }}" method="POST">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold">
                        <i class="mdi mdi-sitemap me-2"></i> Vygenerovat vyřazovacího pavouka (Playoff)
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Zavřít"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-muted mb-4">
                        Základní skupiny jsou dokončeny. Vyberte formát a velikost pavouka. Hráče budete moci v dalším kroku flexibilně nasadit (FREE Elimination) do jednotlivých slotů.
                    </p>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-dark fs-6 mb-2">1. Formát vyřazovacího pavouka:</label>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="card h-100 border p-3 shadow-sm" for="playoff-type-single" style="cursor: pointer;">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <input class="form-check-input" type="radio" name="bracket_type" id="playoff-type-single" value="single" {{ ($tournament->tournament_type ?? '') !== 'groups_double_elimination' ? 'checked' : '' }}>
                                        <span class="fw-bold fs-6 text-dark">Jednostranný pavouk (Single)</span>
                                    </div>
                                    <small class="text-muted">Klasické KO vyřazování s přímým postupem vítězů + zápas o 3. a 4. místo.</small>
                                </label>
                            </div>
                            <div class="col-md-6">
                                <label class="card h-100 border p-3 shadow-sm" for="playoff-type-double" style="cursor: pointer;">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <input class="form-check-input" type="radio" name="bracket_type" id="playoff-type-double" value="double" {{ ($tournament->tournament_type ?? '') === 'groups_double_elimination' ? 'checked' : '' }}>
                                        <span class="fw-bold fs-6 text-dark">Oboustranný pavouk (Double)</span>
                                    </div>
                                    <small class="text-muted">Pavouk vítězů (A), opravný pavouk poražených (B) a Grand Finále (Reset).</small>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-dark fs-6 mb-2">2. Velikost pavouka (počet pozic):</label>
                        @php
                            $groupCount = $tournament->groups->count();
                            $suggestedSize = ($groupCount <= 2) ? 4 : (($groupCount <= 4) ? 8 : 16);
                        @endphp
                        <div class="row g-2">
                            @foreach([4, 8, 16, 32] as $sz)
                                <div class="col-3">
                                    <label class="card border p-2 text-center shadow-sm h-100 playoff-size-card" for="playoff-size-{{ $sz }}" style="cursor: pointer;">
                                        <input class="form-check-input" type="radio" name="bracket_size" id="playoff-size-{{ $sz }}" value="{{ $sz }}" {{ $sz === $suggestedSize ? 'checked' : '' }}>
                                        <div class="fw-bold fs-5 text-primary">{{ $sz }}</div>
                                        <small class="text-muted d-block" style="font-size: 0.72rem;">{{ $sz / 2 }} zápasů v 1. kole</small>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="row g-3 mb-4 align-items-stretch">
                        {{-- 3. Postupující z každé skupiny --}}
                        <div class="col-12 col-md-6" style="overflow: hidden;">
                            <div class="card border rounded p-3 bg-white shadow-sm h-100 d-flex flex-column justify-content-between" style="overflow: hidden;">
                                <div>
                                    <label class="form-label fw-bold text-dark fs-6 mb-2 d-flex align-items-center gap-1" for="playoff-advancing-select">
                                        <i class="mdi mdi-account-arrow-right text-primary"></i>
                                        <span>3. Postupující z každé skupiny:</span>
                                    </label>
                                    <select class="form-select border-primary shadow-sm py-2" name="advancing_per_group" id="playoff-advancing-select" style="max-width: 100%;">
                                        <option value="">Automaticky (podle velikosti pavouka)</option>
                                        <option value="1">1 nejlepší hráč (vítěz skupiny)</option>
                                        <option value="2">2 nejlepší hráči (1. a 2. místo)</option>
                                        <option value="3">3 nejlepší hráči (1.–3. místo)</option>
                                        <option value="4">4 nejlepší hráči (1.–4. místo)</option>
                                        <option value="8">8 nejlepších hráčů</option>
                                    </select>
                                    <small class="text-muted d-block mt-2" style="font-size: 0.78rem;">
                                        Zvolte, kolik nejlepších hráčů z každé skupiny postoupí do vyřazovacího pavouka.
                                    </small>
                                </div>
                                <div class="mt-3 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                                    <i class="mdi mdi-information-outline text-info me-1"></i>
                                    <span>Zbývající neobsazené sloty v pavouku obdrží volný los (BYE).</span>
                                </div>
                            </div>
                        </div>

                        {{-- 4. Způsob nasazení do pavouka (Možnost A: výběr ze 3 metod) --}}
                        <div class="col-12 col-md-6" style="overflow: hidden;">
                            <div class="card border rounded p-3 bg-white shadow-sm h-100 d-flex flex-column justify-content-between" style="overflow: hidden;">
                                <div>
                                    <label class="form-label fw-bold text-dark fs-6 mb-2 d-flex align-items-center gap-1">
                                        <i class="mdi mdi-shuffle-variant text-primary"></i>
                                        <span>4. Způsob nasazení do pavouka:</span>
                                    </label>
                                    <div class="d-flex flex-column gap-2 mb-2">
                                        {{-- a) Automatické spravedlivé nasazení --}}
                                        <label class="card border p-2 mb-0 playoff-seeding-card bg-primary-subtle border-primary shadow-sm" for="seeding-method-fair" style="cursor: pointer; transition: all 0.15s ease-in-out;">
                                            <div class="d-flex align-items-start gap-2">
                                                <input class="form-check-input m-0 flex-shrink-0 mt-1" type="radio" name="seeding_method" id="seeding-method-fair" value="fair" checked style="float: none; width: 1.15em; height: 1.15em;">
                                                <div class="flex-grow-1">
                                                    <strong class="d-block text-dark" style="font-size: 0.82rem;">Automatické spravedlivé nasazení</strong>
                                                    <small class="text-muted d-block" style="font-size: 0.72rem; line-height: 1.25;">Křížení skupin (1A vs 2B). Vítězové skupin získávají přednostně BYE.</small>
                                                </div>
                                            </div>
                                        </label>

                                        {{-- b) Náhodné nasazení --}}
                                        <label class="card border p-2 mb-0 playoff-seeding-card shadow-sm" for="seeding-method-random" style="cursor: pointer; transition: all 0.15s ease-in-out;">
                                            <div class="d-flex align-items-start gap-2">
                                                <input class="form-check-input m-0 flex-shrink-0 mt-1" type="radio" name="seeding_method" id="seeding-method-random" value="random" style="float: none; width: 1.15em; height: 1.15em;">
                                                <div class="flex-grow-1">
                                                    <strong class="d-block text-dark" style="font-size: 0.82rem;">Náhodné nasazení (Random draw)</strong>
                                                    <small class="text-muted d-block" style="font-size: 0.72rem; line-height: 1.25;">Postupující hráči budou do pozic pavouka rozlosováni náhodně.</small>
                                                </div>
                                            </div>
                                        </label>

                                        {{-- c) Ruční nasazení --}}
                                        <label class="card border p-2 mb-0 playoff-seeding-card shadow-sm" for="seeding-method-manual" style="cursor: pointer; transition: all 0.15s ease-in-out;">
                                            <div class="d-flex align-items-start gap-2">
                                                <input class="form-check-input m-0 flex-shrink-0 mt-1" type="radio" name="seeding_method" id="seeding-method-manual" value="manual" style="float: none; width: 1.15em; height: 1.15em;">
                                                <div class="flex-grow-1">
                                                    <strong class="d-block text-dark" style="font-size: 0.82rem;">Ruční nasazení (Manual / Free)</strong>
                                                    <small class="text-muted d-block" style="font-size: 0.72rem; line-height: 1.25;">Prázdné sloty pro ruční přiřazení hráčů přímo v pavouku.</small>
                                                </div>
                                            </div>
                                        </label>
                                    </div>
                                </div>

                                {{-- Checkbox pro BYE (aktivní při automatickém / náhodném nasazení) --}}
                                <div class="pt-2 border-top" id="finalize-seeding-container">
                                    <div class="d-flex align-items-center gap-2">
                                        <input class="form-check-input m-0 flex-shrink-0" type="checkbox" name="finalize_seeding" id="playoff-finalize-seeding" value="1" checked style="float: none; width: 1.2em; height: 1.2em;">
                                        <label class="form-check-label small fw-medium text-dark m-0" for="playoff-finalize-seeding" style="cursor: pointer; font-size: 0.78rem;">
                                            Okamžitě potvrdit a posunout volné losy (BYE) do 2. kola
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="border rounded p-3 bg-light">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                            <h6 class="fw-bold text-dark mb-0">
                                <i class="mdi mdi-account-multiple-check text-success me-1"></i> Postupující hráči ze základních skupin:
                            </h6>
                            <span class="badge bg-primary text-white" id="advancing-per-group-badge"></span>
                        </div>
                        <div class="row g-2">
                            @foreach($tournament->groups->sortBy('name') as $grp)
                                @php
                                    $allStandings = $grp->getStandings()->sortBy('rank');
                                @endphp
                                <div class="col-md-{{ $tournament->groups->count() > 2 ? '4' : '6' }} group-advancing-col" data-group-id="{{ $grp->id }}">
                                    <div class="bg-white border rounded p-2 h-100">
                                        <div class="d-flex justify-content-between align-items-center mb-1 pb-1 border-bottom">
                                            <strong class="text-primary small">{{ $grp->name }}:</strong>
                                            <span class="badge bg-light text-muted border group-advancing-count-badge"></span>
                                        </div>
                                        <div class="group-advancing-players-list">
                                            @forelse($allStandings as $tp)
                                                <div class="group-advancing-player-row d-flex justify-content-between align-items-center small py-1 border-bottom" data-rank="{{ $tp['rank'] }}" data-player-id="{{ $tp['player_id'] }}">
                                                    <div class="d-flex align-items-center gap-1 text-truncate">
                                                        <span class="badge bg-primary text-white fw-bold badge-rank-indicator" style="font-size: 0.72rem; min-width: 22px;">{{ $tp['rank'] }}.</span>
                                                        <span class="text-truncate fw-medium" title="{{ $tp['name'] }}">{{ $tp['name'] }}</span>
                                                    </div>
                                                    <span class="badge bg-light text-primary border flex-shrink-0 ms-1">{{ $tp['points'] ?? 0 }} b.</span>
                                                </div>
                                            @empty
                                                <div class="text-muted small py-2 text-center">V této skupině zatím nejsou žádní hráči.</div>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 d-flex justify-content-end align-items-center gap-2 px-4 pb-4 w-100">
                    <button type="button" class="btn btn-secondary px-4 m-0" data-bs-dismiss="modal">Zrušit</button>
                    <button type="submit" class="btn btn-primary btn-gradient-primary fw-bold px-4 d-flex align-items-center gap-2 shadow-sm m-0" id="btn-generate">
                        <i class="mdi mdi-play-circle-outline"></i>
                        <span>Generovat pavouka...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- BANNER PRO ODEMČENÝ REŽIM DODATEČNÝCH ÚPRAV --}}
<div id="tournament-unlocked-banner" class="alert alert-warning border-warning shadow-sm py-2 px-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2 {{ (!($isLocked ?? false) && ($isAllCompleted ?? false)) ? '' : 'd-none' }}">
    <div class="d-flex align-items-center gap-2">
        <i class="mdi mdi-alert-circle text-warning fs-4"></i>
        <div>
            <strong>Režim dodatečných úprav aktivní:</strong> Turnaj byl odemčen. Můžete v křížové tabulce i kartách zápasů korigovat výsledky a stavy.
        </div>
    </div>
    <button type="button" class="btn btn-sm btn-outline-dark fw-bold" id="btn-relock-tournament">
        <i class="mdi mdi-trophy me-1"></i> Zpět na vyhlášení výsledků
    </button>
</div>

{{-- OBSAH ZÁLOŽEK SKUPIN --}}
<div class="tab-content" id="groupTabsContent">
    @foreach($tournament->groups as $index => $group)
        @php
            $groupPlayers = $group->players;
            $matches = $group->matches;
            $standings = $group->getStandings();
            $gp = $groupPalettes[$index % count($groupPalettes)];
        @endphp
        <div class="tab-pane fade {{ $index === 0 ? 'show active' : '' }}" id="tab-group-{{ $group->id }}" role="tabpanel" aria-labelledby="tab-group-{{ $group->id }}-btn">
            
            {{-- BAREVNÝ BANNER SKUPINY --}}
            <div class="alert shadow-sm border py-2 px-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background-color: {{ $gp['bg'] }}; border-color: {{ $gp['border'] }} !important; border-left: 6px solid {{ $gp['border'] }} !important;">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge fw-bold" style="background-color: {{ $gp['border'] }}; color: #ffffff;">{{ $group->name }}</span>
                    <span class="fw-bold" style="color: {{ $gp['text'] }}; font-size: 0.95rem;">Základní skupina {{ $group->name }} &bull; {{ $groupPlayers->count() }} hráčů</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-white text-dark border px-2 py-1 shadow-sm" style="font-size: 0.78rem;">
                        <i class="mdi mdi-trophy-outline text-warning me-1"></i> 1 vyhraný leg = 1 bod
                    </span>
                </div>
            </div>

            {{-- 1. KŘÍŽOVÁ TABULKA (MATRIX GRID) --}}
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow-sm border-0" style="border-top: 4px solid {{ $gp['border'] }} !important;">
                        <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <h5 class="card-title fw-bold mb-0" style="color: {{ $gp['border'] }};">
                                    <i class="mdi mdi-grid me-2" style="color: {{ $gp['border'] }};"></i> Křížová tabulka zápasů: {{ $group->name }}
                                </h5>
                                <small class="text-muted">
                                    Kliknutím na buňku otevřete <strong>plovoucí okénko detailu zápasu</strong> (úprava soupeřů, prohození, terč, čas). Zapsané výsledky se okamžitě ukládají a zrcadlí.
                                </small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-light text-muted border px-2 py-1">
                                    <i class="mdi mdi-information-outline me-1"></i> Remízy povoleny (1 bod)
                                </span>
                                <div id="group-status-badge-{{ $group->id }}" class="save-indicator-badge d-none">
                                    <span class="badge bg-success text-white py-1 px-2">
                                        <i class="mdi mdi-check me-1"></i> Uloženo &amp; Přepočítáno
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- DVOJITÉ BAREVNÉ KÓDOVÁNÍ: LEGENDA STAVŮ A TERČŮ --}}
                        <div class="d-flex flex-wrap align-items-center gap-3 py-2 px-3 bg-light border-bottom text-muted" style="font-size: 0.78rem;">
                            <span class="fw-bold text-dark"><i class="mdi mdi-palette-outline me-1"></i> Legenda:</span>
                            <span class="d-flex align-items-center gap-1">
                                <span class="badge bg-secondary p-1 rounded-circle" style="width: 7px; height: 7px;"></span> Čekající
                            </span>
                            <span class="d-flex align-items-center gap-1">
                                <span class="pulsing-dot me-1"></span><span class="badge bg-warning text-dark px-1 py-0">Právě se hraje</span>
                            </span>
                            <span class="d-flex align-items-center gap-1">
                                <i class="mdi mdi-check-circle text-success"></i> Odehráno
                            </span>
                            <span class="text-muted">|</span>
                            <span class="d-flex align-items-center gap-1">
                                <span class="badge target-badge target-color-1">T1</span> Terč 1
                            </span>
                            <span class="d-flex align-items-center gap-1">
                                <span class="badge target-badge target-color-2">T2</span> Terč 2
                            </span>
                            <span class="d-flex align-items-center gap-1">
                                <span class="badge target-badge target-color-3">T3</span> Terč 3
                            </span>
                            <span class="d-flex align-items-center gap-1">
                                <span class="badge target-badge target-color-4">T4</span> Terč 4
                            </span>
                            <span class="text-muted ms-auto">
                                <i class="mdi mdi-cursor-default-click-outline text-primary me-1"></i> Kliknutím na buňku otevřete detail zápasu
                            </span>
                        </div>

                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle text-center mb-0 matrix-table" id="matrix-table-{{ $group->id }}">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="matrix-header-cell text-start p-3" style="width: 180px; min-width: 160px;">
                                                <div class="d-flex align-items-center gap-2 text-muted fw-bold">
                                                    <i class="mdi mdi-account text-primary"></i> Hráč / Soupeř
                                                </div>
                                            </th>
                                            @foreach($groupPlayers as $colIdx => $colPlayer)
                                                <th class="matrix-header-cell matrix-player-col p-2 text-center" title="{{ $colPlayer->name }}">
                                                    <div class="d-flex flex-column align-items-center justify-content-center">
                                                        <span class="badge bg-primary text-white rounded-circle mb-1" style="width: 22px; height: 22px; line-height: 22px; padding: 0; font-size: 0.72rem;">
                                                            {{ $colIdx + 1 }}
                                                        </span>
                                                        <span class="text-truncate fw-bold text-dark d-block" style="max-width: 130px;">
                                                            {{ $colPlayer->name }}
                                                        </span>
                                                    </div>
                                                </th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($groupPlayers as $rowIdx => $rowPlayer)
                                            <tr>
                                                {{-- První sloupec: Jméno hráče pro řádek --}}
                                                <td class="matrix-header-cell text-start p-2 fw-bold">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <span class="badge bg-secondary text-white rounded-circle" style="width: 22px; height: 22px; line-height: 22px; padding: 0; font-size: 0.72rem;">
                                                            {{ $rowIdx + 1 }}
                                                        </span>
                                                        <div class="text-truncate" style="max-width: 145px;" title="{{ $rowPlayer->name }}">
                                                            <div class="text-dark fw-bold text-truncate">{{ $rowPlayer->name }}</div>
                                                            <small class="text-muted fw-normal" style="font-size: 0.75rem;">{{ $rowPlayer->gender_label }}</small>
                                                        </div>
                                                    </div>
                                                </td>

                                                {{-- Buňky křížové tabulky --}}
                                                @foreach($groupPlayers as $colIdx => $colPlayer)
                                                    @if($rowPlayer->id === $colPlayer->id)
                                                        {{-- Diagonála (i = j): Hráč nemůže hrát sám se sebou --}}
                                                        <td class="diagonal-cell text-center align-middle p-2" title="{{ $rowPlayer->name }} nemůže hrát sám se sebou">
                                                            <span class="text-muted fw-bold fs-5 opacity-75">✕</span>
                                                        </td>
                                                    @else
                                                        @php
                                                            $match = $matches->first(function ($m) use ($rowPlayer, $colPlayer) {
                                                                return ($m->player1_id === $rowPlayer->id && $m->player2_id === $colPlayer->id)
                                                                    || ($m->player1_id === $colPlayer->id && $m->player2_id === $rowPlayer->id);
                                                            });
                                                            $isPlayer1 = $match && ($match->player1_id === $rowPlayer->id);
                                                            $rowLegs = $match ? ($isPlayer1 ? $match->player1_legs : $match->player2_legs) : 0;
                                                            $colLegs = $match ? ($isPlayer1 ? $match->player2_legs : $match->player1_legs) : 0;
                                                            $hasScore = $match && ($match->status === 'completed' || $rowLegs > 0 || $colLegs > 0);
                                                            $cellKey = "{$group->id}_{$rowPlayer->id}_{$colPlayer->id}";
                                                            $mirrorKey = "{$group->id}_{$colPlayer->id}_{$rowPlayer->id}";

                                                            $cellClass = '';
                                                            if ($hasScore) {
                                                                if ($rowLegs > $colLegs) $cellClass = 'cell-win';
                                                                elseif ($rowLegs < $colLegs) $cellClass = 'cell-loss';
                                                                else $cellClass = 'cell-draw';
                                                            }

                                                            $targetColorClass = $match && $match->target ? \App\Models\GameMatch::getTargetColorClass($match->target) : '';
                                                            $targetShort = $match && $match->target ? \App\Models\GameMatch::getTargetShortLabel($match->target) : '';
                                                            $statusClass = $match ? 'status-' . str_replace('_', '-', $match->status) : 'status-pending';
                                                        @endphp
                                                        <td class="matrix-cell text-center align-middle {{ $cellClass }} {{ $statusClass }} {{ $targetColorClass ? 'has-target ' . $targetColorClass : '' }}"
                                                            id="cell_{{ $cellKey }}"
                                                            data-cell-id="{{ $cellKey }}"
                                                            data-mirror-id="{{ $mirrorKey }}"
                                                            data-group-id="{{ $group->id }}"
                                                            data-match-id="{{ $match ? $match->id : '' }}"
                                                            data-is-player1="{{ $isPlayer1 ? '1' : '0' }}"
                                                            data-row-id="{{ $rowPlayer->id }}"
                                                            data-col-id="{{ $colPlayer->id }}"
                                                            data-row-name="{{ $rowPlayer->name }}"
                                                            data-col-name="{{ $colPlayer->name }}"
                                                            data-match-number="{{ $match ? $match->match_number : '' }}"
                                                            data-round-name="{{ $match ? $match->round_name : '' }}"
                                                            data-status="{{ $match ? $match->status : 'pending' }}"
                                                            data-target="{{ $match ? ($match->target ?? '') : '' }}"
                                                            data-time="{{ $match ? ($match->scheduled_time ?? '') : '' }}"
                                                            data-p1-id="{{ $match ? $match->player1_id : '' }}"
                                                            data-p2-id="{{ $match ? $match->player2_id : '' }}"
                                                            data-p1-name="{{ $match ? ($match->player1->name ?? 'Hráč 1') : '' }}"
                                                            data-p2-name="{{ $match ? ($match->player2->name ?? 'Hráč 2') : '' }}"
                                                            data-p1-legs="{{ $match ? $match->player1_legs : 0 }}"
                                                            data-p2-legs="{{ $match ? $match->player2_legs : 0 }}"
                                                            title="Kliknutím upravíte zápas #{{ $match ? $match->match_number : '' }}">

                                                            @if($match)
                                                                {{-- Horní stavový řádek buňky s terčem a časem --}}
                                                                <div class="d-flex align-items-center justify-content-between px-1 mb-1 cell-meta-header" style="font-size: 0.68rem; pointer-events: none;">
                                                                    <div class="d-flex align-items-center gap-1">
                                                                        <span class="text-muted fw-bold cell-match-num" style="font-size: 0.65rem;">#{{ $match->match_number }}</span>
                                                                        <span class="cell-target-container">
                                                                            @if($match->target)
                                                                                <span class="badge target-badge {{ $targetColorClass }}" title="{{ $match->target }}">
                                                                                    {{ $targetShort }}
                                                                                </span>
                                                                            @endif
                                                                        </span>
                                                                    </div>
                                                                    <div class="d-flex align-items-center gap-1">
                                                                        <span class="cell-time-badge text-muted" style="font-size: 0.65rem;">
                                                                            {{ $match->scheduled_time ?? '' }}
                                                                        </span>
                                                                        <span class="cell-status-icon">
                                                                            @if($match->status === 'completed')
                                                                                <i class="mdi mdi-check-circle text-success" title="Odehráno" style="font-size: 0.85rem;"></i>
                                                                            @elseif($match->status === 'in_progress')
                                                                                <span class="pulsing-dot" title="Právě se hraje"></span>
                                                                            @endif
                                                                        </span>
                                                                    </div>
                                                                </div>

                                                                {{-- Vstupy pro skóre zápasu --}}
                                                                <div class="d-flex align-items-center justify-content-center gap-1 cell-score-container">
                                                                    <input type="number" 
                                                                           min="0" 
                                                                           max="99" 
                                                                           class="form-control matrix-score-input row-score" 
                                                                           value="{{ $hasScore ? $rowLegs : '' }}" 
                                                                           placeholder="0"
                                                                           title="{{ $rowPlayer->name }}">
                                                                    <span class="cell-score-colon text-muted fw-bold px-1" style="pointer-events: none;">:</span>
                                                                    <input type="number" 
                                                                           min="0" 
                                                                           max="99" 
                                                                           class="form-control matrix-score-input col-score" 
                                                                           value="{{ $hasScore ? $colLegs : '' }}" 
                                                                           placeholder="0"
                                                                           title="{{ $colPlayer->name }}">
                                                                </div>
                                                            @else
                                                                <span class="text-muted">—</span>
                                                            @endif
                                                        </td>
                                                    @endif
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. ŘÁDEK POD KŘÍŽOVOU TABULKOU: TABULKA POŘADÍ + SEZNAM ZÁPASŮ --}}
            <div class="row g-4">
                {{-- TABULKA POŘADÍ VE SKUPINĚ S MEDAILEMI --}}
                <div class="col-lg-7">
                    <div class="card shadow-sm border-0 h-100" style="border-top: 4px solid {{ $gp['border'] }} !important;">
                        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                            <h5 class="card-title fw-bold mb-0" style="color: {{ $gp['border'] }};">
                                <i class="mdi mdi-format-list-numbered text-warning me-2"></i> Tabulka: {{ $group->name }}
                            </h5>
                            <span class="badge fw-bold" style="background-color: {{ $gp['border'] }}; color: #ffffff;">
                                <i class="mdi mdi-trophy-outline me-1"></i> 1 vyhraný leg = 1 bod
                            </span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" id="standings-table-{{ $group->id }}">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 65px;" class="text-center">#</th>
                                            <th>Hráč</th>
                                            <th class="text-center" title="Odehrané zápasy">Z</th>
                                            <th class="text-center text-success" title="Výhry">V</th>
                                            <th class="text-center text-warning" title="Remízy">R</th>
                                            <th class="text-center text-danger" title="Prohry">P</th>
                                            <th class="text-center" title="Skóre legů">Legy</th>
                                            <th class="text-center" title="Rozdíl legů">+/-</th>
                                            <th class="text-center fw-bold" title="Body">Body</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($standings as $pRank => $item)
                                            @php
                                                $rank = $item['rank'] ?? ($loop->index + 1);
                                                $legDiff = $item['legs_diff'] ?? 0;
                                            @endphp
                                            <tr class="{{ $rank <= 2 ? 'table-success bg-opacity-10' : '' }}" id="standing-row-{{ $group->id }}-{{ $item['player_id'] }}">
                                                <td class="text-center fw-bold align-middle">
                                                    @if($rank === 1)
                                                        <span class="badge medal-badge-gold fw-bold px-2 py-1"><i class="mdi mdi-trophy me-1"></i>1.</span>
                                                    @elseif($rank === 2)
                                                        <span class="badge medal-badge-silver fw-bold px-2 py-1"><i class="mdi mdi-medal me-1"></i>2.</span>
                                                    @elseif($rank === 3)
                                                        <span class="badge medal-badge-bronze fw-bold px-2 py-1"><i class="mdi mdi-medal-outline me-1"></i>3.</span>
                                                    @else
                                                        <span class="fw-bold text-muted">{{ $rank }}.</span>
                                                    @endif
                                                </td>
                                                <td class="align-middle">
                                                    <div class="d-flex align-items-center">
                                                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-2 fw-bold" style="width: 28px; height: 28px; font-size: 0.75rem;">
                                                            {{ mb_substr($item['name'], 0, 1) }}
                                                        </div>
                                                        <div>
                                                            <div class="fw-bold text-dark">{{ $item['name'] }}</div>
                                                            <small class="text-muted" style="font-size: 0.72rem;">{{ $item['gender_label'] ?? '' }}</small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="text-center align-middle standing-played">{{ $item['matches_played'] }}</td>
                                                <td class="text-center text-success fw-bold align-middle standing-won">{{ $item['matches_won'] }}</td>
                                                <td class="text-center text-warning fw-bold align-middle standing-drawn">{{ $item['matches_drawn'] }}</td>
                                                <td class="text-center text-danger align-middle standing-lost">{{ $item['matches_lost'] }}</td>
                                                <td class="text-center align-middle standing-legs">{{ $item['legs_won'] }} : {{ $item['legs_lost'] }}</td>
                                                <td class="text-center align-middle standing-diff {{ $legDiff > 0 ? 'text-success fw-bold' : ($legDiff < 0 ? 'text-danger' : 'text-muted') }}">
                                                    {{ $legDiff > 0 ? '+' . $legDiff : $legDiff }}
                                                </td>
                                                <td class="text-center align-middle">
                                                    <span class="badge bg-gradient-primary text-white fs-6 px-3 py-1 standing-points">
                                                        {{ $item['points'] }} b.
                                                    </span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="9" class="text-center py-4 text-muted">V této skupině zatím nejsou žádní hráči.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SEZNAM ZÁPASŮ VE SKUPINĚ S TERČI A DROPDOWNEM STAVU --}}
                <div class="col-lg-5">
                    <div class="card shadow-sm border-0 h-100" style="border-top: 4px solid {{ $gp['border'] }} !important;">
                        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                            <h5 class="card-title fw-bold mb-0" style="color: {{ $gp['border'] }};">
                                <i class="mdi mdi-bullseye-arrow text-danger me-2"></i> Zápasy: {{ $group->name }}
                            </h5>
                            <span class="badge bg-light text-dark border">{{ $matches->count() }} zápasů</span>
                        </div>
                        <div class="card-body p-3" style="max-height: 520px; overflow-y: auto;">
                            @forelse($matches as $match)
                                @php
                                    $cardTargetColor = $match->target ? \App\Models\GameMatch::getTargetColorClass($match->target) : '';
                                    $cardTargetShort = $match->target ? \App\Models\GameMatch::getTargetShortLabel($match->target) : '';
                                @endphp
                                <div class="card border rounded p-2 mb-2 match-card {{ $match->status === 'completed' ? 'border-success status-completed' : ($match->status === 'in_progress' ? 'border-warning status-in-progress' : 'border-light status-pending') }} {{ $cardTargetColor ? 'has-target ' . $cardTargetColor : '' }} shadow-sm" 
                                     id="match-card-{{ $match->id }}"
                                     data-match-id="{{ $match->id }}"
                                     data-group-id="{{ $group->id }}"
                                     title="Kliknutím otevřete detail zápasu v plovoucím okně">
                                    <div class="d-flex justify-content-between align-items-center mb-1 pb-1 border-bottom text-muted" style="font-size: 0.75rem;">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-bold text-dark match-card-num">#{{ $match->match_number }} &bull; {{ $match->round_name }}</span>
                                            <span class="match-card-target-container">
                                                @if($match->target)
                                                    <span class="badge target-badge {{ $cardTargetColor }} match-card-target-badge" title="{{ $match->target }}">
                                                        {{ $match->target }}
                                                    </span>
                                                @endif
                                            </span>
                                            <span class="match-card-time text-muted" style="font-size: 0.7rem;">
                                                @if($match->scheduled_time)
                                                    <i class="mdi mdi-clock-outline me-1"></i>{{ $match->scheduled_time }}
                                                @endif
                                            </span>
                                        </div>

                                        {{-- DROPDOWN SE STAVY ZÁPASU --}}
                                        <div class="dropdown match-status-dropdown" data-match-id="{{ $match->id }}" data-group-id="{{ $group->id }}">
                                            <button class="btn btn-sm dropdown-toggle py-0 px-2 fw-bold match-status-btn {{ $match->status_badge_class }}" 
                                                    type="button" 
                                                    id="matchStatusDropdown{{ $match->id }}" 
                                                    data-bs-toggle="dropdown" 
                                                    aria-expanded="false" 
                                                    style="font-size: 0.72rem; border-radius: 12px;">
                                                @if($match->status === 'in_progress')
                                                    <span class="pulsing-dot me-1"></span>
                                                @endif
                                                <span class="status-label-text">{{ $match->status_label }}</span>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm py-1" aria-labelledby="matchStatusDropdown{{ $match->id }}" style="font-size: 0.8rem; min-width: 140px;">
                                                <li>
                                                    <a class="dropdown-item d-flex align-items-center gap-2 set-status-item {{ in_array($match->status, ['pending', 'scheduled']) ? 'active' : '' }}" 
                                                       href="#" data-status="pending">
                                                        <span class="badge bg-secondary rounded-circle p-1" style="width: 7px; height: 7px;"></span>
                                                        Připravuje se
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item d-flex align-items-center gap-2 set-status-item {{ $match->status === 'in_progress' ? 'active' : '' }}" 
                                                       href="#" data-status="in_progress">
                                                        <span class="badge bg-warning rounded-circle p-1" style="width: 7px; height: 7px;"></span>
                                                        Právě se hraje
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item d-flex align-items-center gap-2 set-status-item {{ $match->status === 'completed' ? 'active' : '' }}" 
                                                       href="#" data-status="completed">
                                                        <span class="badge bg-success rounded-circle p-1" style="width: 7px; height: 7px;"></span>
                                                        Odehráno
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>

                                    @php
                                        $isCompleted = ($match->status === 'completed');
                                        $isP1Win = $isCompleted && ($match->winner_id === $match->player1_id || ($match->player1_legs > $match->player2_legs));
                                        $isP2Win = $isCompleted && ($match->winner_id === $match->player2_id || ($match->player2_legs > $match->player1_legs));
                                        $isP1Loss = $isCompleted && ($match->loser_id === $match->player1_id || $isP2Win);
                                        $isP2Loss = $isCompleted && ($match->loser_id === $match->player2_id || $isP1Win);
                                        $isDraw = $isCompleted && !$match->winner_id && ($match->player1_legs === $match->player2_legs);

                                        $p1RowClass = $isP1Win ? 'bg-success bg-opacity-10 border border-success border-opacity-25' : ($isP1Loss ? 'bg-danger bg-opacity-10 border border-danger border-opacity-25' : ($isDraw ? 'bg-warning bg-opacity-15 border border-warning border-opacity-50' : ''));
                                        $p2RowClass = $isP2Win ? 'bg-success bg-opacity-10 border border-success border-opacity-25' : ($isP2Loss ? 'bg-danger bg-opacity-10 border border-danger border-opacity-25' : ($isDraw ? 'bg-warning bg-opacity-15 border border-warning border-opacity-50' : ''));

                                        $p1NameClass = $isP1Win ? 'fw-bold text-success' : ($isP1Loss ? 'fw-bold text-danger' : ($isDraw ? 'fw-bold text-warning-emphasis' : 'text-dark'));
                                        $p2NameClass = $isP2Win ? 'fw-bold text-success' : ($isP2Loss ? 'fw-bold text-danger' : ($isDraw ? 'fw-bold text-warning-emphasis' : 'text-dark'));

                                        $p1ScoreBadge = $isP1Win ? 'bg-success text-white fw-bold shadow-sm' : ($isP1Loss ? 'bg-danger text-white fw-bold shadow-sm' : ($isDraw ? 'bg-warning text-dark fw-bold shadow-sm' : 'bg-light text-dark border'));
                                        $p2ScoreBadge = $isP2Win ? 'bg-success text-white fw-bold shadow-sm' : ($isP2Loss ? 'bg-danger text-white fw-bold shadow-sm' : ($isDraw ? 'bg-warning text-dark fw-bold shadow-sm' : 'bg-light text-dark border'));
                                    @endphp

                                    <div class="d-flex justify-content-between align-items-center py-1 px-2 rounded mb-1 {{ $p1RowClass }}">
                                        <div class="d-flex align-items-center text-truncate {{ $p1NameClass }} match-player1-name">
                                            @if($isP1Win)
                                                <i class="mdi mdi-trophy text-success me-1 flex-shrink-0" style="font-size: 0.85rem;"></i>
                                            @elseif($isP1Loss)
                                                <i class="mdi mdi-close-circle-outline text-danger me-1 flex-shrink-0" style="font-size: 0.85rem;"></i>
                                            @elseif($isDraw)
                                                <i class="mdi mdi-equal text-warning-emphasis me-1 flex-shrink-0" style="font-size: 0.85rem;"></i>
                                            @endif
                                            <span class="text-truncate" style="max-width: 140px;" title="{{ $match->player1->name ?? 'Hráč 1' }}">{{ $match->player1->name ?? 'Hráč 1' }}</span>
                                        </div>
                                        <span class="badge {{ $p1ScoreBadge }} px-2 py-1 fs-6 match-player1-score">
                                            {{ $match->player1_legs }}
                                        </span>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center py-1 px-2 rounded {{ $p2RowClass }}">
                                        <div class="d-flex align-items-center text-truncate {{ $p2NameClass }} match-player2-name">
                                            @if($isP2Win)
                                                <i class="mdi mdi-trophy text-success me-1 flex-shrink-0" style="font-size: 0.85rem;"></i>
                                            @elseif($isP2Loss)
                                                <i class="mdi mdi-close-circle-outline text-danger me-1 flex-shrink-0" style="font-size: 0.85rem;"></i>
                                            @elseif($isDraw)
                                                <i class="mdi mdi-equal text-warning-emphasis me-1 flex-shrink-0" style="font-size: 0.85rem;"></i>
                                            @endif
                                            <span class="text-truncate" style="max-width: 140px;" title="{{ $match->player2->name ?? 'Hráč 2' }}">{{ $match->player2->name ?? 'Hráč 2' }}</span>
                                        </div>
                                        <span class="badge {{ $p2ScoreBadge }} px-2 py-1 fs-6 match-player2-score">
                                            {{ $match->player2_legs }}
                                        </span>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-4 text-muted">Žádné zápasy pro tuto skupinu.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

        </div>
    @endforeach
</div>

{{-- NEMODÁLNÍ PLOVOUCÍ KONTEXTOVÉ OKNO (FLOATING POPOVER) --}}
<div id="match-floating-popover" class="match-floating-popover shadow-lg d-none">
    <div class="popover-arrow popover-arrow-top"></div>
    <div class="popover-header d-flex justify-content-between align-items-center p-2 px-3 bg-light border-bottom rounded-top-3">
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary fs-7" id="popover-match-num">#1</span>
            <span class="fw-bold text-dark text-truncate" id="popover-round-name" style="max-width: 170px;">Detail zápasu</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span id="popover-autosave-indicator" style="font-size: 0.72rem; min-height: 18px;"></span>
            <button type="button" class="btn-close btn-close-sm" id="btn-close-popover" aria-label="Zavřít" style="font-size: 0.75rem;"></button>
        </div>
    </div>
    <div class="popover-body p-3">
        <form id="popover-match-form">
            <input type="hidden" id="popover-match-id">
            <input type="hidden" id="popover-group-id">

            {{-- 1. HRÁČI (STATICKÝ READ-ONLY PŘEHLED - BEZ OŘEZÁVÁNÍ JMEN) --}}
            <div class="p-2 mb-2 bg-light rounded border" id="popover-opponents-box">
                <div class="text-muted fw-bold mb-1" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px;">
                    Soupeři v zápase:
                </div>
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2 p-1 rounded" style="flex: 1 1 0%; min-width: 0;" id="popover-p1-box">
                        <span class="badge bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 24px; height: 24px; font-size: 0.75rem;" id="popover-p1-avatar">1</span>
                        <span class="fw-bold text-dark fs-6" style="line-height: 1.25; word-break: normal; overflow-wrap: break-word;" id="popover-p1-name">Hráč 1</span>
                    </div>
                    <span class="badge bg-secondary-subtle text-muted px-2 py-1 fw-bold flex-shrink-0" style="font-size: 0.72rem;" id="popover-vs-badge">vs</span>
                    <div class="d-flex align-items-center justify-content-end gap-2 text-end p-1 rounded" style="flex: 1 1 0%; min-width: 0;" id="popover-p2-box">
                        <span class="fw-bold text-dark fs-6 text-end" style="line-height: 1.25; word-break: normal; overflow-wrap: break-word;" id="popover-p2-name">Hráč 2</span>
                        <span class="badge bg-secondary text-white rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 24px; height: 24px; font-size: 0.75rem;" id="popover-p2-avatar">2</span>
                    </div>
                </div>
            </div>

            {{-- 2. SKÓRE ZÁPASU (KONTRASTNÍ ČÍSELNÍK S +/- TLAČÍTKY) --}}
            <div class="mb-2">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label fw-bold text-dark mb-0" style="font-size: 0.8rem;">Skóre legů:</label>
                    <small class="text-muted">Best of {{ $tournament->best_of_legs }}</small>
                </div>
                <div class="d-flex align-items-center justify-content-center gap-3 py-2 bg-light rounded border" id="popover-score-container">
                    <!-- Player 1 Legs Counter -->
                    <div class="d-flex flex-column align-items-center" style="flex: 1 1 0%; min-width: 0;">
                        <small class="text-muted fw-bold mb-1 text-center" style="font-size: 0.75rem; line-height: 1.2; word-break: normal; overflow-wrap: break-word;" id="popover-p1-legs-label">Hráč 1</small>
                        <div class="d-flex align-items-center border rounded-3 bg-white shadow-sm overflow-hidden" id="popover-p1-counter-control">
                            <button type="button" class="btn btn-sm btn-outline-secondary px-2 border-0" id="btn-p1-dec" title="Odečíst leg">
                                <i class="mdi mdi-minus"></i>
                            </button>
                            <span id="popover-p1-legs-display" class="popover-leg-counter">0</span>
                            <input type="hidden" id="popover-p1-legs" value="0">
                            <button type="button" class="btn btn-sm btn-outline-primary px-2 border-0" id="btn-p1-inc" title="Přidat leg">
                                <i class="mdi mdi-plus"></i>
                            </button>
                        </div>
                    </div>

                    <span class="fw-bold text-muted fs-4 flex-shrink-0" style="margin-top: 14px;" id="popover-score-colon">:</span>

                    <!-- Player 2 Legs Counter -->
                    <div class="d-flex flex-column align-items-center" style="flex: 1 1 0%; min-width: 0;">
                        <small class="text-muted fw-bold mb-1 text-center" style="font-size: 0.75rem; line-height: 1.2; word-break: normal; overflow-wrap: break-word;" id="popover-p2-legs-label">Hráč 2</small>
                        <div class="d-flex align-items-center border rounded-3 bg-white shadow-sm overflow-hidden" id="popover-p2-counter-control">
                            <button type="button" class="btn btn-sm btn-outline-secondary px-2 border-0" id="btn-p2-dec" title="Odečíst leg">
                                <i class="mdi mdi-minus"></i>
                            </button>
                            <span id="popover-p2-legs-display" class="popover-leg-counter">0</span>
                            <input type="hidden" id="popover-p2-legs" value="0">
                            <button type="button" class="btn btn-sm btn-outline-primary px-2 border-0" id="btn-p2-inc" title="Přidat leg">
                                <i class="mdi mdi-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. STAV ZÁPASU --}}
            <div class="mb-2">
                <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.8rem;">Stav zápasu:</label>
                <div class="btn-group w-100" role="group">
                    <input type="radio" class="btn-check" name="popover_status" id="popover-status-pending" value="pending" checked>
                    <label class="btn btn-outline-secondary btn-sm py-1" for="popover-status-pending" style="font-size: 0.75rem;">Připravuje se</label>

                    <input type="radio" class="btn-check" name="popover_status" id="popover-status-in-progress" value="in_progress">
                    <label class="btn btn-outline-warning text-dark btn-sm py-1" for="popover-status-in-progress" style="font-size: 0.75rem;">
                        <span class="pulsing-dot me-1"></span> Hraje se
                    </label>

                    <input type="radio" class="btn-check" name="popover_status" id="popover-status-completed" value="completed">
                    <label class="btn btn-outline-success btn-sm py-1" for="popover-status-completed" style="font-size: 0.75rem;">
                        <i class="mdi mdi-check-circle me-1"></i> Odehráno
                    </label>
                </div>
            </div>

            {{-- 4. TERČ / STŮL --}}
            <div class="mb-3">
                <label for="popover-target" class="form-label fw-bold text-dark mb-1" style="font-size: 0.78rem;">
                    <i class="mdi mdi-bullseye-arrow text-primary me-1"></i> Terč / Stůl:
                </label>
                <select class="form-select form-select-sm fw-bold" id="popover-target">
                    <option value="">— Bez přiřazení terče —</option>
                    <option value="Terč 1">Terč 1 (Modrá)</option>
                    <option value="Terč 2">Terč 2 (Fialová)</option>
                    <option value="Terč 3">Terč 3 (Tyrkysová)</option>
                    <option value="Terč 4">Terč 4 (Růžová)</option>
                    <option value="Terč 5">Terč 5 (Oranžová)</option>
                    <option value="Terč 6">Terč 6 (Zelená)</option>
                    <option value="Terč 7">Terč 7 (Indigo)</option>
                    <option value="Terč 8">Terč 8 (Žlutá)</option>
                </select>
            </div>

            {{-- TLAČÍTKA AKCÍ --}}
            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                <button type="button" class="btn btn-outline-danger btn-sm py-1 px-2" id="btn-popover-reset" title="Resetovat zápas na 0:0">
                    <i class="mdi mdi-refresh me-1"></i> Reset
                </button>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-primary btn-sm py-1 px-3 fw-bold shadow-sm" id="btn-save-match" title="Uložit zadané skóre a stav zápasu">
                        <i class="mdi mdi-content-save me-1"></i> Uložit
                    </button>
                    <button type="button" class="btn btn-light btn-sm py-1 px-2 text-muted fw-bold" id="btn-popover-close">
                        Zavřít
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const csrfToken = '{{ csrf_token() }}';
        const bestOfLegs = {{ (int) ($tournament->best_of_legs ?? 3) }};

        // Cache hráčů pro jednotlivé skupiny
        const groupPlayersMap = {
            @foreach($tournament->groups as $grp)
                {{ $grp->id }}: @json($grp->players->map(fn($p) => ['id' => $p->id, 'name' => $p->name])),
            @endforeach
        };

        // Cache pro debounced ukládání
        const saveDebounceTimers = {};

        // Reference na prvky Nemodálního plovoucího okna (Popover)
        const popoverEl = document.getElementById('match-floating-popover');
        const popoverForm = document.getElementById('popover-match-form');
        const popoverMatchId = document.getElementById('popover-match-id');
        const popoverGroupId = document.getElementById('popover-group-id');
        const popoverMatchNumBadge = document.getElementById('popover-match-num');
        const popoverRoundName = document.getElementById('popover-round-name');
        const popoverAutosaveIndicator = document.getElementById('popover-autosave-indicator');
        const popoverP1Avatar = document.getElementById('popover-p1-avatar');
        const popoverP2Avatar = document.getElementById('popover-p2-avatar');
        const popoverP1Name = document.getElementById('popover-p1-name');
        const popoverP2Name = document.getElementById('popover-p2-name');
        const popoverP1LegsLabel = document.getElementById('popover-p1-legs-label');
        const popoverP2LegsLabel = document.getElementById('popover-p2-legs-label');
        const popoverP1LegsDisplay = document.getElementById('popover-p1-legs-display');
        const popoverP2LegsDisplay = document.getElementById('popover-p2-legs-display');
        const popoverP1Legs = document.getElementById('popover-p1-legs');
        const popoverP2Legs = document.getElementById('popover-p2-legs');
        const btnP1Dec = document.getElementById('btn-p1-dec');
        const btnP1Inc = document.getElementById('btn-p1-inc');
        const btnP2Dec = document.getElementById('btn-p2-dec');
        const btnP2Inc = document.getElementById('btn-p2-inc');
        const popoverTargetSelect = document.getElementById('popover-target');
        const btnPopoverReset = document.getElementById('btn-popover-reset');
        const btnSaveMatch = document.getElementById('btn-save-match');
        const btnPopoverClose = document.getElementById('btn-popover-close');
        const btnClosePopover = document.getElementById('btn-close-popover');

        const popoverP1Box = document.getElementById('popover-p1-box');
        const popoverP2Box = document.getElementById('popover-p2-box');
        const popoverP1CounterCtrl = document.getElementById('popover-p1-counter-control');
        const popoverP2CounterCtrl = document.getElementById('popover-p2-counter-control');
        const popoverScoreColon = document.getElementById('popover-score-colon');

        const btnSaveAllChanges = document.getElementById('btn-save-all-changes');
        const btnGotoPlayoff = document.getElementById('btn-goto-playoff');
        const globalSaveStatus = document.getElementById('global-save-status');

        let currentActiveCell = null;
        let isTournamentLocked = {{ ($isLocked ?? false) ? 'true' : 'false' }};

        const resultsSection = document.getElementById('tournament-results-section');
        const unlockedBanner = document.getElementById('tournament-unlocked-banner');
        const btnUnlock = document.getElementById('btn-unlock-tournament');
        const btnRelock = document.getElementById('btn-relock-tournament');
        const tournamentStatusBadge = document.getElementById('tournament-status-badge');

        function setLockState(locked) {
            isTournamentLocked = locked;

            if (locked) {
                if (resultsSection) resultsSection.classList.remove('d-none');
                if (unlockedBanner) unlockedBanner.classList.add('d-none');
                if (tournamentStatusBadge) {
                    tournamentStatusBadge.className = 'badge badge-gradient-success py-2 px-3 fs-6';
                    tournamentStatusBadge.textContent = 'Ukončen (Výsledky)';
                }
                document.querySelectorAll('.matrix-cell').forEach(c => c.classList.add('is-locked'));
                document.querySelectorAll('.match-card').forEach(c => c.classList.add('is-locked'));
                document.querySelectorAll('.matrix-score-input').forEach(i => i.disabled = true);
                hidePopover();
            } else {
                if (resultsSection) resultsSection.classList.add('d-none');
                if (unlockedBanner) unlockedBanner.classList.remove('d-none');
                if (tournamentStatusBadge) {
                    tournamentStatusBadge.className = 'badge badge-gradient-warning py-2 px-3 fs-6';
                    tournamentStatusBadge.textContent = 'Probíhá (Úpravy)';
                }
                document.querySelectorAll('.matrix-cell').forEach(c => c.classList.remove('is-locked'));
                document.querySelectorAll('.match-card').forEach(c => c.classList.remove('is-locked'));
                document.querySelectorAll('.matrix-score-input').forEach(i => i.disabled = false);
            }
        }

        // Pomocná funkce pro mapování třídy barvy terče (1-8)
        function getTargetColorClass(target) {
            if (!target) return '';
            const match = target.match(/(?:ter[čc]|board|target)\s*(\d+)/i);
            if (match) {
                const num = ((parseInt(match[1], 10) - 1) % 8) + 1;
                return `target-color-${num}`;
            }
            if (!isNaN(parseInt(target, 10))) {
                const num = ((parseInt(target, 10) - 1) % 8) + 1;
                return `target-color-${num}`;
            }
            return 'target-color-1';
        }

        function getTargetShortLabel(target) {
            if (!target) return '';
            const match = target.match(/(?:ter[čc]|board|target)\s*(\d+)/i);
            if (match) return 'T' + match[1];
            return target.substring(0, 4);
        }

        // Třístavová barevná indikace výsledku v popoveru (Výhra: zelená, Prohra: červená, Remíza: žlutá/oranžová)
        function updatePopoverResultColors() {
            const p1 = parseInt(popoverP1Legs.value, 10) || 0;
            const p2 = parseInt(popoverP2Legs.value, 10) || 0;
            const status = popoverForm.querySelector('input[name="popover_status"]:checked')?.value || 'pending';
            const hasResult = (status === 'completed') || (p1 > 0 || p2 > 0);

            // Reset na neutrální výchozí stav
            if (popoverP1Box) popoverP1Box.className = 'd-flex align-items-center gap-2 p-1 rounded';
            if (popoverP2Box) popoverP2Box.className = 'd-flex align-items-center justify-content-end gap-2 text-end p-1 rounded';
            if (popoverP1Name) popoverP1Name.className = 'fw-bold text-dark fs-6';
            if (popoverP2Name) popoverP2Name.className = 'fw-bold text-dark fs-6 text-end';
            if (popoverP1Avatar) popoverP1Avatar.className = 'badge bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0';
            if (popoverP2Avatar) popoverP2Avatar.className = 'badge bg-secondary text-white rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0';
            if (popoverP1CounterCtrl) popoverP1CounterCtrl.className = 'd-flex align-items-center border rounded-3 bg-white shadow-sm overflow-hidden';
            if (popoverP2CounterCtrl) popoverP2CounterCtrl.className = 'd-flex align-items-center border rounded-3 bg-white shadow-sm overflow-hidden';
            if (popoverP1LegsDisplay) popoverP1LegsDisplay.className = 'popover-leg-counter';
            if (popoverP2LegsDisplay) popoverP2LegsDisplay.className = 'popover-leg-counter';
            if (popoverScoreColon) popoverScoreColon.className = 'fw-bold text-muted fs-4 flex-shrink-0';

            if (!hasResult) return;

            if (p1 > p2) {
                // Výhra Hráč 1 (zelená), Prohra Hráč 2 (červená)
                if (popoverP1Box) popoverP1Box.classList.add('bg-success', 'bg-opacity-10', 'border', 'border-success', 'border-opacity-25');
                if (popoverP1Name) { popoverP1Name.classList.remove('text-dark'); popoverP1Name.classList.add('text-success'); }
                if (popoverP1Avatar) { popoverP1Avatar.classList.remove('bg-primary'); popoverP1Avatar.classList.add('bg-success'); }
                if (popoverP1CounterCtrl) { popoverP1CounterCtrl.classList.remove('border'); popoverP1CounterCtrl.classList.add('border', 'border-success'); }
                if (popoverP1LegsDisplay) popoverP1LegsDisplay.classList.add('text-success', 'fw-bold');

                if (popoverP2Box) popoverP2Box.classList.add('bg-danger', 'bg-opacity-10', 'border', 'border-danger', 'border-opacity-25');
                if (popoverP2Name) { popoverP2Name.classList.remove('text-dark'); popoverP2Name.classList.add('text-danger'); }
                if (popoverP2Avatar) { popoverP2Avatar.classList.remove('bg-secondary'); popoverP2Avatar.classList.add('bg-danger'); }
                if (popoverP2CounterCtrl) { popoverP2CounterCtrl.classList.remove('border'); popoverP2CounterCtrl.classList.add('border', 'border-danger'); }
                if (popoverP2LegsDisplay) popoverP2LegsDisplay.classList.add('text-danger', 'fw-bold');
            } else if (p2 > p1) {
                // Výhra Hráč 2 (zelená), Prohra Hráč 1 (červená)
                if (popoverP2Box) popoverP2Box.classList.add('bg-success', 'bg-opacity-10', 'border', 'border-success', 'border-opacity-25');
                if (popoverP2Name) { popoverP2Name.classList.remove('text-dark'); popoverP2Name.classList.add('text-success'); }
                if (popoverP2Avatar) { popoverP2Avatar.classList.remove('bg-secondary'); popoverP2Avatar.classList.add('bg-success'); }
                if (popoverP2CounterCtrl) { popoverP2CounterCtrl.classList.remove('border'); popoverP2CounterCtrl.classList.add('border', 'border-success'); }
                if (popoverP2LegsDisplay) popoverP2LegsDisplay.classList.add('text-success', 'fw-bold');

                if (popoverP1Box) popoverP1Box.classList.add('bg-danger', 'bg-opacity-10', 'border', 'border-danger', 'border-opacity-25');
                if (popoverP1Name) { popoverP1Name.classList.remove('text-dark'); popoverP1Name.classList.add('text-danger'); }
                if (popoverP1Avatar) { popoverP1Avatar.classList.remove('bg-primary'); popoverP1Avatar.classList.add('bg-danger'); }
                if (popoverP1CounterCtrl) { popoverP1CounterCtrl.classList.remove('border'); popoverP1CounterCtrl.classList.add('border', 'border-danger'); }
                if (popoverP1LegsDisplay) popoverP1LegsDisplay.classList.add('text-danger', 'fw-bold');
            } else {
                // Remíza (žlutá / oranžová)
                if (popoverP1Box) popoverP1Box.classList.add('bg-warning', 'bg-opacity-15', 'border', 'border-warning', 'border-opacity-50');
                if (popoverP1Name) { popoverP1Name.classList.remove('text-dark'); popoverP1Name.classList.add('text-warning-emphasis'); }
                if (popoverP1Avatar) { popoverP1Avatar.classList.remove('bg-primary'); popoverP1Avatar.classList.add('bg-warning', 'text-dark'); }
                if (popoverP1CounterCtrl) { popoverP1CounterCtrl.classList.remove('border'); popoverP1CounterCtrl.classList.add('border', 'border-warning'); }
                if (popoverP1LegsDisplay) popoverP1LegsDisplay.classList.add('text-warning-emphasis', 'fw-bold');

                if (popoverP2Box) popoverP2Box.classList.add('bg-warning', 'bg-opacity-15', 'border', 'border-warning', 'border-opacity-50');
                if (popoverP2Name) { popoverP2Name.classList.remove('text-dark'); popoverP2Name.classList.add('text-warning-emphasis'); }
                if (popoverP2Avatar) { popoverP2Avatar.classList.remove('bg-secondary'); popoverP2Avatar.classList.add('bg-warning', 'text-dark'); }
                if (popoverP2CounterCtrl) { popoverP2CounterCtrl.classList.remove('border'); popoverP2CounterCtrl.classList.add('border', 'border-warning'); }
                if (popoverP2LegsDisplay) popoverP2LegsDisplay.classList.add('text-warning-emphasis', 'fw-bold');

                if (popoverScoreColon) { popoverScoreColon.classList.remove('text-muted'); popoverScoreColon.classList.add('text-warning-emphasis'); }
            }
        }

        // 1. OBSLUHA PLOVOUCÍHO OKNA (POPOVER)
        function openMatchPopover(cellEl) {
            if (isTournamentLocked) return;
            const matchId = cellEl.getAttribute('data-match-id');
            if (!matchId) return;

            currentActiveCell = cellEl;
            const groupId = cellEl.getAttribute('data-group-id');
            const p1Name = cellEl.getAttribute('data-p1-name') || 'Hráč 1';
            const p2Name = cellEl.getAttribute('data-p2-name') || 'Hráč 2';
            const p1Legs = parseInt(cellEl.getAttribute('data-p1-legs'), 10) || 0;
            const p2Legs = parseInt(cellEl.getAttribute('data-p2-legs'), 10) || 0;
            const status = cellEl.getAttribute('data-status') || 'pending';
            const target = cellEl.getAttribute('data-target') || '';
            const time = cellEl.getAttribute('data-time') || '';
            const matchNumber = cellEl.getAttribute('data-match-number') || '';
            const roundName = cellEl.getAttribute('data-round-name') || '';

            // 1. Nastavíme statický read-only přehled soupeřů
            if (popoverP1Name) popoverP1Name.textContent = p1Name;
            if (popoverP2Name) popoverP2Name.textContent = p2Name;
            if (popoverP1Avatar) popoverP1Avatar.textContent = p1Name.charAt(0).toUpperCase();
            if (popoverP2Avatar) popoverP2Avatar.textContent = p2Name.charAt(0).toUpperCase();

            // 2. Popisky u číselníků legů
            if (popoverP1LegsLabel) popoverP1LegsLabel.textContent = p1Name;
            if (popoverP2LegsLabel) popoverP2LegsLabel.textContent = p2Name;

            popoverMatchId.value = matchId;
            popoverGroupId.value = groupId;
            if (popoverMatchNumBadge) popoverMatchNumBadge.textContent = '#' + matchNumber;
            if (popoverRoundName) popoverRoundName.textContent = roundName;

            // 3. Jasně čitelná čísla legů
            if (popoverP1Legs) popoverP1Legs.value = p1Legs;
            if (popoverP2Legs) popoverP2Legs.value = p2Legs;
            if (popoverP1LegsDisplay) popoverP1LegsDisplay.textContent = p1Legs;
            if (popoverP2LegsDisplay) popoverP2LegsDisplay.textContent = p2Legs;

            // 4. Vybereme stav
            const statusRadio = popoverForm.querySelector(`input[name="popover_status"][value="${status}"]`);
            if (statusRadio) statusRadio.checked = true;

            // 5. Terč
            if (popoverTargetSelect) popoverTargetSelect.value = target;

            if (popoverAutosaveIndicator) popoverAutosaveIndicator.innerHTML = '';

            // 6. Aktualizace 3-stavových barev v popoveru
            updatePopoverResultColors();

            // Zobrazíme okno
            popoverEl.classList.remove('d-none');

            // Napozicujeme okno u buňky
            positionPopover(cellEl);
        }

        function positionPopover(targetEl) {
            const rect = targetEl.getBoundingClientRect();
            const popoverWidth = popoverEl.offsetWidth || 385;
            const popoverHeight = popoverEl.offsetHeight || 330;

            let left = rect.left + window.scrollX + (rect.width / 2) - (popoverWidth / 2);
            if (left < 10) left = 10;
            if (left + popoverWidth > window.innerWidth - 10) {
                left = window.innerWidth - popoverWidth - 10;
            }

            let top = rect.bottom + window.scrollY + 8;
            const arrowEl = popoverEl.querySelector('.popover-arrow');

            if (rect.bottom + popoverHeight + 20 > window.innerHeight && rect.top > popoverHeight + 20) {
                top = rect.top + window.scrollY - popoverHeight - 8;
                if (arrowEl) {
                    arrowEl.className = 'popover-arrow popover-arrow-bottom';
                    arrowEl.style.left = `${Math.min(Math.max(20, rect.left + window.scrollX + (rect.width / 2) - left - 6), popoverWidth - 26)}px`;
                }
            } else {
                if (arrowEl) {
                    arrowEl.className = 'popover-arrow popover-arrow-top';
                    arrowEl.style.left = `${Math.min(Math.max(20, rect.left + window.scrollX + (rect.width / 2) - left - 6), popoverWidth - 26)}px`;
                }
            }

            popoverEl.style.top = `${top}px`;
            popoverEl.style.left = `${left}px`;
        }

        function hidePopover() {
            popoverEl.classList.add('d-none');
            currentActiveCell = null;
        }

        // Tlačítka zavření
        if (btnClosePopover) btnClosePopover.addEventListener('click', hidePopover);
        if (btnPopoverClose) btnPopoverClose.addEventListener('click', hidePopover);

        // Click-outside pro zavření popoveru
        document.addEventListener('click', function (e) {
            if (!popoverEl.classList.contains('d-none')) {
                if (!popoverEl.contains(e.target) && !e.target.closest('.matrix-cell') && !e.target.closest('.match-card')) {
                    hidePopover();
                }
            }
        });

        // Klávesa Escape
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') hidePopover();
        });

        // 2. OKAMŽITÉ AUTOMATICKÉ UKLÁDÁNÍ (AUTOSAVE)
        let autosaveTimer = null;
        function scheduleAutosave(delayMs = 0, isReset = false) {
            clearTimeout(autosaveTimer);
            if (delayMs > 0) {
                autosaveTimer = setTimeout(() => {
                    performAutosave(isReset);
                }, delayMs);
            } else {
                performAutosave(isReset);
            }
        }

        async function performAutosave(isReset = false) {
            const matchId = popoverMatchId.value;
            const groupId = popoverGroupId.value;
            if (!matchId) return;

            const p1Legs = parseInt(popoverP1Legs.value, 10) || 0;
            const p2Legs = parseInt(popoverP2Legs.value, 10) || 0;
            let status = isReset ? 'pending' : (popoverForm.querySelector('input[name="popover_status"]:checked')?.value || 'pending');

            // Pokud byl zadán výsledek a není to reset, automaticky zajistíme status completed (i ze stavu in_progress či pending)
            if (!isReset && (p1Legs > 0 || p2Legs > 0)) {
                status = 'completed';
                const completedRadio = popoverForm.querySelector('input[name="popover_status"][value="completed"]');
                if (completedRadio) completedRadio.checked = true;
            }

            const target = popoverTargetSelect ? popoverTargetSelect.value.trim() : '';

            if (popoverAutosaveIndicator) {
                popoverAutosaveIndicator.innerHTML = '<span class="text-primary fw-bold"><span class="spinner-border spinner-border-sm me-1" style="width: 10px; height: 10px;" role="status"></span>Ukládám...</span>';
            }

            try {
                const response = await fetch('/matches/' + matchId, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        player1_legs: p1Legs,
                        player2_legs: p2Legs,
                        status: status,
                        target: target
                    })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    const match = data.match;

                    // 1. Aktualizace buněk v křížové tabulce
                    updateMatrixCellsAfterSave(match);

                    // 2. Aktualizace karty zápasu
                    updateMatchCardFull(match);

                    // 3. Aktualizace barev v popoveru
                    updatePopoverResultColors();

                    // 4. Aktualizace tabulky pořadí
                    if (data.standings) {
                        updateStandingsTable(groupId, data.standings);
                    }

                    // 4. Přepočet barev pro souběžně hrané zápasy
                    refreshConcurrentInProgressColors();

                    // 5. Badge "Uloženo & Přepočítáno"
                    showGroupSaveBadge(groupId);

                    // 6. Kontrola dokončení zápasů ve skupinách (aktualizace pódia, modálu pro playoff a zobrazení výsledků)
                    if (data.group_results) {
                        updatePlayoffModalStandings(data.group_results);
                        if (data.is_all_completed) {
                            updatePodiumResults(data.group_results);
                            if (resultsSection) {
                                resultsSection.classList.remove('d-none');
                            }
                        }
                    }

                    if (popoverAutosaveIndicator) {
                        popoverAutosaveIndicator.innerHTML = '<span class="text-success fw-bold"><i class="mdi mdi-check-circle me-1"></i>Uloženo</span>';
                        setTimeout(() => {
                            if (popoverAutosaveIndicator && popoverAutosaveIndicator.innerHTML.includes('Uloženo')) {
                                popoverAutosaveIndicator.innerHTML = '';
                            }
                        }, 2500);
                    }
                } else {
                    if (popoverAutosaveIndicator) {
                        popoverAutosaveIndicator.innerHTML = '<span class="text-danger fw-bold"><i class="mdi mdi-alert-circle me-1"></i>Chyba</span>';
                    }
                    alert(data.message || 'Chyba při ukládání zápasu.');
                }
            } catch (err) {
                console.error('Chyba při ukládání zápasu:', err);
                if (popoverAutosaveIndicator) {
                    popoverAutosaveIndicator.innerHTML = '<span class="text-danger fw-bold"><i class="mdi mdi-alert-circle me-1"></i>Chyba sítě</span>';
                }
            }
        }

        // Tlačítka +/- pro legy
        function updateLegScore(isP1, delta) {
            if (isP1) {
                const current = parseInt(popoverP1Legs.value, 10) || 0;
                const nextVal = Math.max(0, Math.min(99, current + delta));
                popoverP1Legs.value = nextVal;
                if (popoverP1LegsDisplay) popoverP1LegsDisplay.textContent = nextVal;
            } else {
                const current = parseInt(popoverP2Legs.value, 10) || 0;
                const nextVal = Math.max(0, Math.min(99, current + delta));
                popoverP2Legs.value = nextVal;
                if (popoverP2LegsDisplay) popoverP2LegsDisplay.textContent = nextVal;
            }

            const p1 = parseInt(popoverP1Legs.value, 10) || 0;
            const p2 = parseInt(popoverP2Legs.value, 10) || 0;
            if (p1 > 0 || p2 > 0) {
                const completedRadio = popoverForm.querySelector('input[name="popover_status"][value="completed"]');
                if (completedRadio) completedRadio.checked = true;
            }

            updatePopoverResultColors();
            scheduleAutosave(180);
        }

        if (btnP1Inc) btnP1Inc.addEventListener('click', () => updateLegScore(true, 1));
        if (btnP1Dec) btnP1Dec.addEventListener('click', () => updateLegScore(true, -1));
        if (btnP2Inc) btnP2Inc.addEventListener('click', () => updateLegScore(false, 1));
        if (btnP2Dec) btnP2Dec.addEventListener('click', () => updateLegScore(false, -1));

        if (popoverP1Legs) {
            popoverP1Legs.addEventListener('input', function () {
                const p1 = parseInt(popoverP1Legs.value, 10) || 0;
                const p2 = parseInt(popoverP2Legs.value, 10) || 0;
                if (p1 > 0 || p2 > 0) {
                    const completedRadio = popoverForm.querySelector('input[name="popover_status"][value="completed"]');
                    if (completedRadio) completedRadio.checked = true;
                }
                updatePopoverResultColors();
                scheduleAutosave(300);
            });
        }
        if (popoverP2Legs) {
            popoverP2Legs.addEventListener('input', function () {
                const p1 = parseInt(popoverP1Legs.value, 10) || 0;
                const p2 = parseInt(popoverP2Legs.value, 10) || 0;
                if (p1 > 0 || p2 > 0) {
                    const completedRadio = popoverForm.querySelector('input[name="popover_status"][value="completed"]');
                    if (completedRadio) completedRadio.checked = true;
                }
                updatePopoverResultColors();
                scheduleAutosave(300);
            });
        }

        // Změna stavu přes rádio button
        popoverForm.querySelectorAll('input[name="popover_status"]').forEach(radio => {
            radio.addEventListener('change', function () {
                updatePopoverResultColors();
                scheduleAutosave(0);
            });
        });

        // Změna terče
        if (popoverTargetSelect) {
            popoverTargetSelect.addEventListener('change', () => scheduleAutosave(0));
        }

        // Tlačítko Reset v popoveru
        if (btnPopoverReset) {
            btnPopoverReset.addEventListener('click', async function () {
                if (!confirm('Opravdu chcete resetovat výsledek zápasu na 0:0?')) return;
                popoverP1Legs.value = 0;
                popoverP2Legs.value = 0;
                if (popoverP1LegsDisplay) popoverP1LegsDisplay.textContent = '0';
                if (popoverP2LegsDisplay) popoverP2LegsDisplay.textContent = '0';
                const pendingRadio = popoverForm.querySelector('input[name="popover_status"][value="pending"]');
                if (pendingRadio) pendingRadio.checked = true;

                updatePopoverResultColors();
                scheduleAutosave(0, true);
            });
        }

        // Tlačítko Uložit v popoveru - automaticky označí zápas jako Odehráno (completed) při zadaném skóre
        if (btnSaveMatch) {
            btnSaveMatch.addEventListener('click', function () {
                const p1 = parseInt(popoverP1Legs.value, 10) || 0;
                const p2 = parseInt(popoverP2Legs.value, 10) || 0;
                if (p1 > 0 || p2 > 0) {
                    const completedRadio = popoverForm.querySelector('input[name="popover_status"][value="completed"]');
                    if (completedRadio) completedRadio.checked = true;
                }
                updatePopoverResultColors();
                scheduleAutosave(0);
            });
        }

        popoverForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const p1 = parseInt(popoverP1Legs.value, 10) || 0;
            const p2 = parseInt(popoverP2Legs.value, 10) || 0;
            if (p1 > 0 || p2 > 0) {
                const completedRadio = popoverForm.querySelector('input[name="popover_status"][value="completed"]');
                if (completedRadio) completedRadio.checked = true;
            }
            updatePopoverResultColors();
            scheduleAutosave(0);
        });

        // 3. DYNAMICKÁ PALETA PRO SOUBĚŽNĚ HRANÉ ZÁPASY (CONCURRENT IN-PROGRESS)
        function refreshConcurrentInProgressColors() {
            const paletteClasses = [
                'in-progress-palette-1', 'in-progress-palette-2',
                'in-progress-palette-3', 'in-progress-palette-4',
                'in-progress-palette-5', 'in-progress-palette-6'
            ];

            // Odstraníme staré paletové třídy ze všech buněk i karet
            document.querySelectorAll('.matrix-cell, .match-card').forEach(el => {
                el.classList.remove(...paletteClasses);
            });

            // Pro každou skupinu spočítáme zápasy ve stavu in_progress
            const groupPanes = document.querySelectorAll('.tab-pane');
            groupPanes.forEach(pane => {
                const activeMatchIds = [];
                const cards = pane.querySelectorAll('.match-card[data-match-id]');

                cards.forEach(card => {
                    const matchId = card.getAttribute('data-match-id');
                    const cell = pane.querySelector(`.matrix-cell[data-match-id="${matchId}"]`);
                    const status = cell ? cell.getAttribute('data-status') : '';
                    if (status === 'in_progress') {
                        activeMatchIds.push(matchId);
                    }
                });

                if (activeMatchIds.length === 0) {
                    return;
                }

                if (activeMatchIds.length === 1) {
                    // Pouze 1 běžící zápas: použije výchozí barvu (palette-1)
                    const mId = activeMatchIds[0];
                    const cells = pane.querySelectorAll(`.matrix-cell[data-match-id="${mId}"]`);
                    const card = pane.querySelector(`#match-card-${mId}`);
                    cells.forEach(c => c.classList.add('in-progress-palette-1'));
                    if (card) card.classList.add('in-progress-palette-1');
                } else {
                    // Více než 1 běžící zápas souběžně: každému unikátní barva z palety
                    activeMatchIds.forEach((mId, idx) => {
                        const paletteNum = (idx % 6) + 1;
                        const paletteClass = `in-progress-palette-${paletteNum}`;

                        const cells = pane.querySelectorAll(`.matrix-cell[data-match-id="${mId}"]`);
                        const card = pane.querySelector(`#match-card-${mId}`);
                        cells.forEach(c => c.classList.add(paletteClass));
                        if (card) card.classList.add(paletteClass);
                    });
                }
            });
        }

        // 4. ZRCADLOVÝ HOVER EFEKT V KŘÍŽOVÉ TABULCE (MIRROR HOVER HIGHLIGHT)
        function setupMirrorHover() {
            const cells = document.querySelectorAll('.matrix-cell');
            cells.forEach(cell => {
                cell.addEventListener('mouseenter', function () {
                    const matchId = this.getAttribute('data-match-id');
                    if (!matchId) return;

                    document.querySelectorAll(`.matrix-cell[data-match-id="${matchId}"]`).forEach(c => {
                        c.classList.add('mirror-hover-highlight');
                    });

                    const card = document.getElementById('match-card-' + matchId);
                    if (card) {
                        card.classList.add('mirror-hover-highlight');
                    }
                });

                cell.addEventListener('mouseleave', function () {
                    const matchId = this.getAttribute('data-match-id');
                    if (!matchId) return;

                    document.querySelectorAll(`.matrix-cell[data-match-id="${matchId}"]`).forEach(c => {
                        c.classList.remove('mirror-hover-highlight');
                    });

                    const card = document.getElementById('match-card-' + matchId);
                    if (card) {
                        card.classList.remove('mirror-hover-highlight');
                    }
                });
            });

            // Hover i na kartách zápasů
            document.querySelectorAll('.match-card').forEach(card => {
                card.addEventListener('mouseenter', function () {
                    const matchId = this.getAttribute('data-match-id');
                    if (!matchId) return;

                    this.classList.add('mirror-hover-highlight');
                    document.querySelectorAll(`.matrix-cell[data-match-id="${matchId}"]`).forEach(c => {
                        c.classList.add('mirror-hover-highlight');
                    });
                });

                card.addEventListener('mouseleave', function () {
                    const matchId = this.getAttribute('data-match-id');
                    if (!matchId) return;

                    this.classList.remove('mirror-hover-highlight');
                    document.querySelectorAll(`.matrix-cell[data-match-id="${matchId}"]`).forEach(c => {
                        c.classList.remove('mirror-hover-highlight');
                    });
                });
            });
        }

        // Aktualizace buněk v křížové tabulce po uložení
        function updateMatrixCellsAfterSave(match) {
            document.querySelectorAll(`.matrix-cell[data-match-id="${match.id}"]`).forEach(cell => {
                const isPlayer1 = cell.getAttribute('data-is-player1') === '1';
                const rowLegs = isPlayer1 ? match.player1_legs : match.player2_legs;
                const colLegs = isPlayer1 ? match.player2_legs : match.player1_legs;

                // Aktualizace datových atributů
                cell.setAttribute('data-p1-id', match.player1_id);
                cell.setAttribute('data-p2-id', match.player2_id);
                cell.setAttribute('data-p1-legs', match.player1_legs);
                cell.setAttribute('data-p2-legs', match.player2_legs);
                cell.setAttribute('data-status', match.status);
                cell.setAttribute('data-target', match.target || '');
                cell.setAttribute('data-time', match.scheduled_time || '');
                cell.setAttribute('data-match-number', match.match_number);

                // Aktualizace inputů skóre
                const rowInput = cell.querySelector('.row-score');
                const colInput = cell.querySelector('.col-score');
                const hasScore = match.status === 'completed' || rowLegs > 0 || colLegs > 0;

                if (rowInput) rowInput.value = hasScore ? rowLegs : '';
                if (colInput) colInput.value = hasScore ? colLegs : '';

                // Aktualizace zvýraznění výhry/prohry/remízy
                updateCellHighlight(cell, hasScore ? rowLegs : '', hasScore ? colLegs : '');

                // Aktualizace stavových tříd
                cell.classList.remove('status-pending', 'status-in-progress', 'status-completed');
                cell.classList.add('status-' + match.status.replace('_', '-'));

                // Aktualizace terče a barvy
                const targetColorClass = getTargetColorClass(match.target);
                cell.classList.remove('has-target', 'target-color-1', 'target-color-2', 'target-color-3', 'target-color-4', 'target-color-5', 'target-color-6', 'target-color-7', 'target-color-8');
                if (match.target) {
                    cell.classList.add('has-target', targetColorClass);
                }

                // Aktualizace záhlaví buňky (číslo, terč, čas, stav)
                const numSpan = cell.querySelector('.cell-match-num');
                if (numSpan) numSpan.textContent = '#' + match.match_number;

                const targetContainer = cell.querySelector('.cell-target-container');
                if (targetContainer) {
                    if (match.target) {
                        targetContainer.innerHTML = `<span class="badge target-badge ${targetColorClass}" title="${escapeHtml(match.target)}">${escapeHtml(getTargetShortLabel(match.target))}</span>`;
                    } else {
                        targetContainer.innerHTML = '';
                    }
                }

                const timeBadge = cell.querySelector('.cell-time-badge');
                if (timeBadge) {
                    timeBadge.textContent = match.scheduled_time || '';
                }

                const statusIconContainer = cell.querySelector('.cell-status-icon');
                if (statusIconContainer) {
                    if (match.status === 'completed') {
                        statusIconContainer.innerHTML = '<i class="mdi mdi-check-circle text-success" title="Odehráno" style="font-size: 0.85rem;"></i>';
                    } else if (match.status === 'in_progress') {
                        statusIconContainer.innerHTML = '<span class="pulsing-dot" title="Právě se hraje"></span>';
                    } else {
                        statusIconContainer.innerHTML = '';
                    }
                }
            });
        }

        // 5. KLIKNUTÍ NA BUŇKY TABULKY A KARTY ZÁPASŮ
        const matrixCells = document.querySelectorAll('.matrix-cell');

        matrixCells.forEach(cell => {
            cell.addEventListener('click', function (e) {
                if (isTournamentLocked) return;
                // Pokud uživatel kliknul přímo do číselného inputu, necháme ho psát bez vynucení popoveru
                if (e.target.classList.contains('matrix-score-input')) {
                    return;
                }
                openMatchPopover(this);
            });

            // Přímé psaní do inputů v tabulce s debouncem
            const rowInput = cell.querySelector('.row-score');
            const colInput = cell.querySelector('.col-score');
            if (!rowInput || !colInput) return;

            const mirrorId = cell.getAttribute('data-mirror-id');
            const matchId = cell.getAttribute('data-match-id');
            const isPlayer1 = cell.getAttribute('data-is-player1') === '1';
            const groupId = cell.getAttribute('data-group-id');

            function handleInputScore() {
                if (isTournamentLocked) return;
                const mirrorCell = document.getElementById('cell_' + mirrorId);
                const rowVal = rowInput.value.trim();
                const colVal = colInput.value.trim();

                if (mirrorCell) {
                    const mirrorRowInput = mirrorCell.querySelector('.row-score');
                    const mirrorColInput = mirrorCell.querySelector('.col-score');
                    if (mirrorRowInput && mirrorRowInput.value !== colVal) mirrorRowInput.value = colVal;
                    if (mirrorColInput && mirrorColInput.value !== rowVal) mirrorColInput.value = rowVal;
                    updateCellHighlight(mirrorCell, colVal, rowVal);
                }

                updateCellHighlight(cell, rowVal, colVal);

                clearTimeout(saveDebounceTimers[matchId]);
                saveDebounceTimers[matchId] = setTimeout(() => {
                    executeQuickScoreSave(cell, mirrorCell, matchId, isPlayer1, rowVal, colVal, groupId);
                }, 500);
            }

            rowInput.addEventListener('input', handleInputScore);
            colInput.addEventListener('input', handleInputScore);
        });

        // Kliknutí na kartu zápasu v pravém sloupci otevře stejný popover
        document.querySelectorAll('.match-card').forEach(card => {
            card.addEventListener('click', function (e) {
                if (isTournamentLocked) return;
                if (e.target.closest('.dropdown') || e.target.closest('.btn')) {
                    return;
                }
                const matchId = this.getAttribute('data-match-id');
                const cell = document.querySelector(`.matrix-cell[data-match-id="${matchId}"]`);
                if (cell) {
                    openMatchPopover(cell);
                }
            });
        });

        // 6. OBSLUHA DROPDOWNU STAVŮ V KARTĚ ZÁPASU
        document.querySelectorAll('.set-status-item').forEach(item => {
            item.addEventListener('click', async function (e) {
                e.preventDefault();
                if (isTournamentLocked) return;

                const dropdownContainer = this.closest('.match-status-dropdown');
                if (!dropdownContainer) return;

                const matchId = dropdownContainer.getAttribute('data-match-id');
                const groupId = dropdownContainer.getAttribute('data-group-id');
                const newStatus = this.getAttribute('data-status');

                dropdownContainer.querySelectorAll('.set-status-item').forEach(el => el.classList.remove('active'));
                this.classList.add('active');

                const statusBtn = dropdownContainer.querySelector('.match-status-btn');
                const oldBtnHtml = statusBtn ? statusBtn.innerHTML : '';
                if (statusBtn) {
                    statusBtn.innerHTML = '<span class="spinner-border spinner-border-sm" style="width: 10px; height: 10px;" role="status"></span>';
                }

                try {
                    const response = await fetch('/matches/' + matchId, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({ status: newStatus })
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        updateMatrixCellsAfterSave(data.match);
                        updateMatchCardFull(data.match);
                        showGroupSaveBadge(groupId);

                        if (data.standings) {
                            updateStandingsTable(groupId, data.standings);
                        }

                        refreshConcurrentInProgressColors();

                        if (data.group_results) {
                            updatePlayoffModalStandings(data.group_results);
                            if (data.is_all_completed) {
                                updatePodiumResults(data.group_results);
                                if (resultsSection) {
                                    resultsSection.classList.remove('d-none');
                                }
                            }
                        }
                    } else {
                        if (statusBtn) statusBtn.innerHTML = oldBtnHtml;
                        alert(data.message || 'Chyba při změně stavu zápasu.');
                    }
                } catch (err) {
                    console.error('Chyba změny stavu zápasu:', err);
                    if (statusBtn) statusBtn.innerHTML = oldBtnHtml;
                }
            });
        });

        // Pomocná funkce pro barevné zvýraznění buňky (3-stavová logika: výhra zelená, prohra červená, remíza žlutá/oranžová)
        function updateCellHighlight(cellEl, rowVal, colVal) {
            cellEl.classList.remove('cell-win', 'cell-loss', 'cell-draw');
            const rowInput = cellEl.querySelector('.row-score');
            const colInput = cellEl.querySelector('.col-score');

            if (rowInput) {
                rowInput.classList.remove('text-success', 'text-danger', 'text-muted', 'text-dark', 'fw-bold');
            }
            if (colInput) {
                colInput.classList.remove('text-success', 'text-danger', 'text-muted', 'text-dark', 'fw-bold');
            }

            if (rowVal === '' || colVal === '' || rowVal === null || colVal === null) return;

            const r = parseInt(rowVal, 10);
            const c = parseInt(colVal, 10);

            if (!isNaN(r) && !isNaN(c)) {
                if (r > c) {
                    cellEl.classList.add('cell-win');
                } else if (r < c) {
                    cellEl.classList.add('cell-loss');
                } else {
                    cellEl.classList.add('cell-draw');
                }
            }
        }

        // Rychlé uložení skóre z inputu buňky
        async function executeQuickScoreSave(cellEl, mirrorCellEl, matchId, isPlayer1, rowVal, colVal, groupId) {
            if (!matchId) return;

            let p1Legs = 0;
            let p2Legs = 0;
            let status = 'pending';

            if (rowVal !== '' || colVal !== '') {
                const r = parseInt(rowVal, 10) || 0;
                const c = parseInt(colVal, 10) || 0;

                if (isPlayer1) {
                    p1Legs = r;
                    p2Legs = c;
                } else {
                    p1Legs = c;
                    p2Legs = r;
                }
                status = 'completed';
            }

            try {
                const response = await fetch('/matches/' + matchId, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        player1_legs: p1Legs,
                        player2_legs: p2Legs,
                        status: status
                    })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    updateMatrixCellsAfterSave(data.match);
                    updateMatchCardFull(data.match);
                    showGroupSaveBadge(groupId);

                    if (data.standings) {
                        updateStandingsTable(groupId, data.standings);
                    }

                    refreshConcurrentInProgressColors();

                    if (data.group_results) {
                        updatePlayoffModalStandings(data.group_results);
                        if (data.is_all_completed) {
                            updatePodiumResults(data.group_results);
                            if (resultsSection) {
                                resultsSection.classList.remove('d-none');
                            }
                        }
                    }
                }
            } catch (err) {
                console.error('Chyba při ukládání skóre:', err);
            }
        }

        // Kompletní aktualizace zápasové karty na pravé straně (3-stavová logika: výhra zelená, prohra červená, remíza žlutá/oranžová)
        function updateMatchCardFull(match) {
            const card = document.getElementById('match-card-' + match.id);
            if (!card) return;

            // Číslo zápasu
            const numEl = card.querySelector('.match-card-num');
            if (numEl) numEl.textContent = `#${match.match_number} • ${match.round_name}`;

            // Hráči a skóre
            const p1Row = card.querySelector('.match-player1-name')?.closest('.d-flex.justify-content-between');
            const p2Row = card.querySelector('.match-player2-name')?.closest('.d-flex.justify-content-between');
            const p1NameEl = card.querySelector('.match-player1-name');
            const p2NameEl = card.querySelector('.match-player2-name');

            const p1Score = card.querySelector('.match-player1-score');
            const p2Score = card.querySelector('.match-player2-score');
            if (p1Score) p1Score.textContent = match.player1_legs;
            if (p2Score) p2Score.textContent = match.player2_legs;

            const isCompleted = (match.status === 'completed');
            const p1Legs = parseInt(match.player1_legs, 10) || 0;
            const p2Legs = parseInt(match.player2_legs, 10) || 0;
            const isP1Win = isCompleted && (match.winner_id ? match.winner_id === match.player1_id : p1Legs > p2Legs);
            const isP2Win = isCompleted && (match.winner_id ? match.winner_id === match.player2_id : p2Legs > p1Legs);
            const isP1Loss = isCompleted && (match.loser_id ? match.loser_id === match.player1_id : isP2Win);
            const isP2Loss = isCompleted && (match.loser_id ? match.loser_id === match.player2_id : isP1Win);
            const isDraw = isCompleted && !isP1Win && !isP2Win && (p1Legs === p2Legs);

            const p1RowClass = isP1Win ? 'bg-success bg-opacity-10 border border-success border-opacity-25' : (isP1Loss ? 'bg-danger bg-opacity-10 border border-danger border-opacity-25' : (isDraw ? 'bg-warning bg-opacity-15 border border-warning border-opacity-50' : ''));
            const p2RowClass = isP2Win ? 'bg-success bg-opacity-10 border border-success border-opacity-25' : (isP2Loss ? 'bg-danger bg-opacity-10 border border-danger border-opacity-25' : (isDraw ? 'bg-warning bg-opacity-15 border border-warning border-opacity-50' : ''));

            if (p1Row) {
                p1Row.className = `d-flex justify-content-between align-items-center py-1 px-2 rounded mb-1 ${p1RowClass}`;
            }
            if (p2Row) {
                p2Row.className = `d-flex justify-content-between align-items-center py-1 px-2 rounded ${p2RowClass}`;
            }

            let p1Icon = '';
            let p2Icon = '';
            if (isP1Win) p1Icon = '<i class="mdi mdi-trophy text-success me-1 flex-shrink-0" style="font-size: 0.85rem;"></i>';
            else if (isP1Loss) p1Icon = '<i class="mdi mdi-close-circle-outline text-danger me-1 flex-shrink-0" style="font-size: 0.85rem;"></i>';
            else if (isDraw) p1Icon = '<i class="mdi mdi-equal text-warning-emphasis me-1 flex-shrink-0" style="font-size: 0.85rem;"></i>';

            if (isP2Win) p2Icon = '<i class="mdi mdi-trophy text-success me-1 flex-shrink-0" style="font-size: 0.85rem;"></i>';
            else if (isP2Loss) p2Icon = '<i class="mdi mdi-close-circle-outline text-danger me-1 flex-shrink-0" style="font-size: 0.85rem;"></i>';
            else if (isDraw) p2Icon = '<i class="mdi mdi-equal text-warning-emphasis me-1 flex-shrink-0" style="font-size: 0.85rem;"></i>';

            const p1NameClass = isP1Win ? 'fw-bold text-success' : (isP1Loss ? 'fw-bold text-danger' : (isDraw ? 'fw-bold text-warning-emphasis' : 'text-dark'));
            const p2NameClass = isP2Win ? 'fw-bold text-success' : (isP2Loss ? 'fw-bold text-danger' : (isDraw ? 'fw-bold text-warning-emphasis' : 'text-dark'));

            const p1PlayerName = match.player1_name || p1NameEl?.querySelector('span')?.textContent || 'Hráč 1';
            const p2PlayerName = match.player2_name || p2NameEl?.querySelector('span')?.textContent || 'Hráč 2';

            if (p1NameEl) {
                p1NameEl.className = `d-flex align-items-center text-truncate ${p1NameClass} match-player1-name`;
                p1NameEl.innerHTML = p1Icon + `<span class="text-truncate" style="max-width: 140px;" title="${escapeHtml(p1PlayerName)}">${escapeHtml(p1PlayerName)}</span>`;
            }
            if (p2NameEl) {
                p2NameEl.className = `d-flex align-items-center text-truncate ${p2NameClass} match-player2-name`;
                p2NameEl.innerHTML = p2Icon + `<span class="text-truncate" style="max-width: 140px;" title="${escapeHtml(p2PlayerName)}">${escapeHtml(p2PlayerName)}</span>`;
            }

            const p1ScoreBadge = isP1Win ? 'bg-success text-white fw-bold shadow-sm' : (isP1Loss ? 'bg-danger text-white fw-bold shadow-sm' : (isDraw ? 'bg-warning text-dark fw-bold shadow-sm' : 'bg-light text-dark border'));
            const p2ScoreBadge = isP2Win ? 'bg-success text-white fw-bold shadow-sm' : (isP2Loss ? 'bg-danger text-white fw-bold shadow-sm' : (isDraw ? 'bg-warning text-dark fw-bold shadow-sm' : 'bg-light text-dark border'));

            if (p1Score) {
                p1Score.className = `badge ${p1ScoreBadge} px-2 py-1 fs-6 match-player1-score`;
            }
            if (p2Score) {
                p2Score.className = `badge ${p2ScoreBadge} px-2 py-1 fs-6 match-player2-score`;
            }

            // Terč
            const targetColorClass = getTargetColorClass(match.target);
            card.classList.remove('has-target', 'target-color-1', 'target-color-2', 'target-color-3', 'target-color-4', 'target-color-5', 'target-color-6', 'target-color-7', 'target-color-8');
            const targetContainer = card.querySelector('.match-card-target-container');

            if (match.target) {
                card.classList.add('has-target', targetColorClass);
                if (targetContainer) {
                    targetContainer.innerHTML = `<span class="badge target-badge ${targetColorClass} match-card-target-badge" title="${escapeHtml(match.target)}">${escapeHtml(match.target)}</span>`;
                }
            } else if (targetContainer) {
                targetContainer.innerHTML = '';
            }

            // Čas
            const timeEl = card.querySelector('.match-card-time');
            if (timeEl) {
                timeEl.innerHTML = match.scheduled_time ? `<i class="mdi mdi-clock-outline me-1"></i>${escapeHtml(match.scheduled_time)}` : '';
            }

            // Stav a badge
            const statusBtn = card.querySelector('.match-status-btn');
            card.classList.remove('border-light', 'border-warning', 'border-success', 'status-pending', 'status-in-progress', 'status-completed');

            if (match.status === 'completed') {
                card.classList.add('border-success', 'status-completed');
                if (statusBtn) {
                    statusBtn.className = 'btn btn-sm dropdown-toggle py-0 px-2 fw-bold match-status-btn bg-success text-white';
                    statusBtn.innerHTML = `<span class="status-label-text">${match.status_label || 'Odehráno'}</span>`;
                }
            } else if (match.status === 'in_progress') {
                card.classList.add('border-warning', 'status-in-progress');
                if (statusBtn) {
                    statusBtn.className = 'btn btn-sm dropdown-toggle py-0 px-2 fw-bold match-status-btn bg-warning text-dark';
                    statusBtn.innerHTML = `<span class="pulsing-dot me-1"></span><span class="status-label-text">${match.status_label || 'Právě se hraje'}</span>`;
                }
            } else {
                card.classList.add('border-light', 'status-pending');
                if (statusBtn) {
                    statusBtn.className = 'btn btn-sm dropdown-toggle py-0 px-2 fw-bold match-status-btn bg-secondary text-white';
                    statusBtn.innerHTML = `<span class="status-label-text">${match.status_label || 'Připravuje se'}</span>`;
                }
            }
        }

        // Dočasný badge "Uloženo & Přepočítáno"
        function showGroupSaveBadge(groupId) {
            const badge = document.getElementById('group-status-badge-' + groupId);
            if (!badge) return;
            badge.classList.remove('d-none');
            setTimeout(() => {
                badge.classList.add('d-none');
            }, 2500);
        }

        // 7. AKTUALIZACE TABULKY POŘADÍ A MEDAILÍ
        function updateStandingsTable(groupId, standings) {
            if (!standings) return;
            const list = Array.isArray(standings) ? standings : Object.values(standings);
            const tbody = document.querySelector(`#standings-table-${groupId} tbody`);
            if (!tbody) return;

            tbody.innerHTML = '';

            if (list.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">V této skupině zatím nejsou žádní hráči.</td></tr>';
                return;
            }

            list.forEach(item => {
                const legDiff = item.legs_diff;
                const diffText = legDiff > 0 ? `+${legDiff}` : `${legDiff}`;
                const diffClass = legDiff > 0 ? 'text-success fw-bold' : (legDiff < 0 ? 'text-danger' : 'text-muted');

                let badgeHtml = '';
                let rowClass = '';

                if (item.rank === 1) {
                    badgeHtml = '<span class="badge medal-badge-gold fw-bold px-2 py-1"><i class="mdi mdi-trophy me-1"></i>1.</span>';
                    rowClass = 'table-success bg-opacity-10';
                } else if (item.rank === 2) {
                    badgeHtml = '<span class="badge medal-badge-silver fw-bold px-2 py-1"><i class="mdi mdi-medal me-1"></i>2.</span>';
                    rowClass = 'table-success bg-opacity-10';
                } else if (item.rank === 3) {
                    badgeHtml = '<span class="badge medal-badge-bronze fw-bold px-2 py-1"><i class="mdi mdi-medal-outline me-1"></i>3.</span>';
                } else {
                    badgeHtml = `<span class="fw-bold text-muted">${item.rank}.</span>`;
                }

                const tr = document.createElement('tr');
                tr.className = rowClass;
                tr.id = `standing-row-${groupId}-${item.player_id}`;
                tr.innerHTML = `
                    <td class="text-center align-middle">${badgeHtml}</td>
                    <td class="align-middle">
                        <div class="d-flex align-items-center">
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-2 fw-bold" style="width: 28px; height: 28px; font-size: 0.75rem;">
                                ${escapeHtml(item.name).charAt(0)}
                            </div>
                            <div>
                                <div class="fw-bold text-dark">${escapeHtml(item.name)}</div>
                                <small class="text-muted" style="font-size: 0.72rem;">${escapeHtml(item.gender_label || '')}</small>
                            </div>
                        </div>
                    </td>
                    <td class="text-center align-middle standing-played">${item.matches_played}</td>
                    <td class="text-center text-success fw-bold align-middle standing-won">${item.matches_won}</td>
                    <td class="text-center text-warning fw-bold align-middle standing-drawn">${item.matches_drawn || 0}</td>
                    <td class="text-center text-danger align-middle standing-lost">${item.matches_lost}</td>
                    <td class="text-center align-middle standing-legs">${item.legs_won} : ${item.legs_lost}</td>
                    <td class="text-center align-middle standing-diff ${diffClass}">${diffText}</td>
                    <td class="text-center align-middle">
                        <span class="badge bg-gradient-primary text-white fs-6 px-3 py-1 standing-points">
                            ${item.points} b.
                        </span>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // 8. TLAČÍTKA PRO ODEMČENÍ A ZNOVU UZAMČENÍ
        if (btnUnlock) {
            btnUnlock.addEventListener('click', async function () {
                try {
                    const resp = await fetch('{{ route('tournaments.groups.unlock', $tournament->id) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const resData = await resp.json();
                    if (resp.ok && resData.success) {
                        setLockState(false);
                    }
                } catch (err) {
                    console.error('Chyba při odemykání turnaje:', err);
                    setLockState(false);
                }
            });
        }

        if (btnRelock) {
            btnRelock.addEventListener('click', async function () {
                try {
                    const resp = await fetch('{{ route('tournaments.groups.lock', $tournament->id) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const resData = await resp.json();
                    if (resp.ok && resData.success) {
                        setLockState(true);
                    }
                } catch (err) {
                    console.error('Chyba při zamykání turnaje:', err);
                    setLockState(true);
                }
            });
        }

        // 9. DYNAMICKÁ AKTUALIZACE PÓDIA / VÝSLEDKŮ
        function updatePodiumResults(groupResults) {
            if (!groupResults || !Array.isArray(groupResults)) return;

            groupResults.forEach(g => {
                const listEl = document.getElementById('podium-list-' + g.group_id);
                if (!listEl) return;

                const standings = g.standings;
                if (!standings || standings.length === 0) return;

                let html = '';
                standings.forEach(item => {
                    let badge = `<span class="badge bg-secondary-subtle text-muted fw-bold px-2 py-1">${item.rank}.</span>`;
                    let cardBg = 'bg-light';
                    if (item.rank === 1) {
                        badge = '<span class="badge medal-badge-gold fw-bold px-2 py-1"><i class="mdi mdi-trophy me-1"></i>1.</span>';
                        cardBg = 'bg-white border border-warning shadow-sm';
                    } else if (item.rank === 2) {
                        badge = '<span class="badge medal-badge-silver fw-bold px-2 py-1"><i class="mdi mdi-medal me-1"></i>2.</span>';
                        cardBg = 'bg-white border border-secondary-subtle';
                    } else if (item.rank === 3) {
                        badge = '<span class="badge medal-badge-bronze fw-bold px-2 py-1"><i class="mdi mdi-medal-outline me-1"></i>3.</span>';
                        cardBg = 'bg-white border border-light';
                    }

                    const diffText = item.legs_diff > 0 ? `+${item.legs_diff}` : `${item.legs_diff}`;
                    html += `
                        <div class="d-flex align-items-center justify-content-between p-2 rounded ${cardBg}">
                            <div class="d-flex align-items-center gap-2" style="min-width: 0;">
                                ${badge}
                                <span class="fw-bold text-dark text-truncate" style="font-size: 0.9rem;">
                                    ${escapeHtml(item.name)}
                                </span>
                            </div>
                            <div class="text-end flex-shrink-0 ms-2">
                                <span class="badge bg-primary text-white fw-bold px-2 py-1">${item.points} b.</span>
                                <small class="text-muted d-block" style="font-size: 0.72rem;">Legy ${item.legs_won}:${item.legs_lost} (${diffText})</small>
                            </div>
                        </div>
                    `;
                });
                listEl.innerHTML = html;
            });
        }

        // 9b. DYNAMICKÁ AKTUALIZACE MODÁLU PRO GENEROVÁNÍ PLAYOFF
        function updatePlayoffModalStandings(groupResultsOrStandings) {
            if (!groupResultsOrStandings || !Array.isArray(groupResultsOrStandings)) return;

            groupResultsOrStandings.forEach(g => {
                const groupId = g.group_id;
                const col = document.querySelector(`.group-advancing-col[data-group-id="${groupId}"]`);
                if (!col) return;

                const listEl = col.querySelector('.group-advancing-players-list');
                if (!listEl) return;

                const standings = g.players || g.standings || [];
                if (standings.length === 0) return;

                // Seřadíme podle rank vzestupně (1. místo, 2. místo...)
                const sorted = [...standings].sort((a, b) => (parseInt(a.rank, 10) || 0) - (parseInt(b.rank, 10) || 0));

                let html = '';
                sorted.forEach(tp => {
                    const rank = tp.rank;
                    const name = tp.name;
                    const points = (tp.points !== undefined && tp.points !== null) ? tp.points : 0;
                    const playerId = tp.id || tp.player_id;
                    html += `
                        <div class="group-advancing-player-row d-flex justify-content-between align-items-center small py-1 border-bottom" data-rank="${rank}" data-player-id="${playerId}">
                            <div class="d-flex align-items-center gap-1 text-truncate">
                                <span class="badge bg-primary text-white fw-bold badge-rank-indicator" style="font-size: 0.72rem; min-width: 22px;">${rank}.</span>
                                <span class="text-truncate fw-medium" title="${escapeHtml(name)}">${escapeHtml(name)}</span>
                            </div>
                            <span class="badge bg-light text-primary border flex-shrink-0 ms-1">${points} b.</span>
                        </div>
                    `;
                });
                listEl.innerHTML = html;
            });

            // Okamžitě přepočítáme zobrazené postupující podle aktuálně zvolené velikosti pavouka
            updateAdvancingPlayersPreview();
        }

        // Načtení čerstvých dat pro playoff modál přímo z backend endpointu
        async function fetchAndRefreshPlayoffModal() {
            try {
                const res = await fetch('{{ route('tournaments.groups.playoffSetup', $tournament->id) }}', {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data.success && data.group_standings) {
                        updatePlayoffModalStandings(data.group_standings);
                    }
                }
            } catch (err) {
                console.error('Chyba při načítání dat pro playoff:', err);
            }
        }

        // 10. DYNAMICKÝ NÁHLED POSTUPUJÍCÍCH HRÁČŮ PODLE ZVOLENÉ VELIKOSTI PAVOUKA
        function updateAdvancingPlayersPreview() {
            const groupCount = {{ $tournament->groups->count() }} || 1;
            const selectedSizeRadio = document.querySelector('input[name="bracket_size"]:checked');
            const bracketSize = selectedSizeRadio ? parseInt(selectedSizeRadio.value, 10) : 4;
            const advSelect = document.getElementById('playoff-advancing-select');
            const customAdv = advSelect && advSelect.value ? parseInt(advSelect.value, 10) : null;

            // Výpočet: Počet postupujících na skupinu = vybraná volba nebo (Velikost pavouka / Počet skupin)
            const advancingPerGroup = customAdv || Math.max(1, Math.floor(bracketSize / groupCount));
            const totalAdvancing = advancingPerGroup * groupCount;
            const byesCount = Math.max(0, bracketSize - totalAdvancing);

            const badge = document.getElementById('advancing-per-group-badge');
            if (badge) {
                let badgeHtml = `Top ${advancingPerGroup} z každé skupiny (${totalAdvancing} postupujících do ${bracketSize} míst)`;
                if (byesCount > 0) {
                    badgeHtml += ` <span class="badge bg-warning text-dark ms-1">${byesCount}× BYE</span>`;
                }
                badge.innerHTML = badgeHtml;
            }

            document.querySelectorAll('.group-advancing-col').forEach(col => {
                const rows = col.querySelectorAll('.group-advancing-player-row');
                let visibleCount = 0;
                rows.forEach(row => {
                    const rank = parseInt(row.getAttribute('data-rank'), 10) || 999;
                    const isAdvancing = rank <= advancingPerGroup;
                    if (isAdvancing) {
                        row.classList.remove('d-none');
                        row.classList.add('bg-success', 'bg-opacity-10');
                        const rankBadge = row.querySelector('.badge-rank-indicator');
                        if (rankBadge) {
                            rankBadge.className = 'badge bg-success text-white fw-bold badge-rank-indicator';
                        }
                        visibleCount++;
                    } else {
                        row.classList.add('d-none');
                        row.classList.remove('bg-success', 'bg-opacity-10');
                        const rankBadge = row.querySelector('.badge-rank-indicator');
                        if (rankBadge) {
                            rankBadge.className = 'badge bg-primary text-white fw-bold badge-rank-indicator';
                        }
                    }
                });

                const countBadge = col.querySelector('.group-advancing-count-badge');
                if (countBadge) {
                    countBadge.textContent = `${visibleCount} postupujících`;
                }
            });

            // Vizuální aktivace karty velikosti
            document.querySelectorAll('.playoff-size-card').forEach(card => {
                const radio = card.querySelector('input[name="bracket_size"]');
                if (radio && radio.checked) {
                    card.classList.add('border-primary', 'bg-primary-subtle');
                } else {
                    card.classList.remove('border-primary', 'bg-primary-subtle');
                }
            });
        }

        document.querySelectorAll('input[name="bracket_size"]').forEach(radio => {
            radio.addEventListener('change', updateAdvancingPlayersPreview);
        });

        const advSelectEl = document.getElementById('playoff-advancing-select');
        if (advSelectEl) {
            advSelectEl.addEventListener('change', updateAdvancingPlayersPreview);
        }

        // Vizuální aktivace a reakce na volbu způsobu nasazení do pavouka
        function updateSeedingMethodCards() {
            const selectedRadio = document.querySelector('input[name="seeding_method"]:checked');
            const selectedMethod = selectedRadio ? selectedRadio.value : 'fair';

            document.querySelectorAll('.playoff-seeding-card').forEach(card => {
                const radio = card.querySelector('input[name="seeding_method"]');
                if (radio && radio.checked) {
                    card.classList.add('bg-primary-subtle', 'border-primary');
                } else {
                    card.classList.remove('bg-primary-subtle', 'border-primary');
                }
            });

            const finalizeContainer = document.getElementById('finalize-seeding-container');
            const finalizeCheckbox = document.getElementById('playoff-finalize-seeding');
            if (finalizeContainer && finalizeCheckbox) {
                if (selectedMethod === 'manual') {
                    finalizeContainer.classList.add('d-none');
                    finalizeCheckbox.checked = false;
                    finalizeCheckbox.disabled = true;
                } else {
                    finalizeContainer.classList.remove('d-none');
                    finalizeCheckbox.disabled = false;
                    finalizeCheckbox.checked = true;
                }
            }
        }

        document.querySelectorAll('input[name="seeding_method"]').forEach(radio => {
            radio.addEventListener('change', updateSeedingMethodCards);
        });

        const modalGeneratePlayoffEl = document.getElementById('modal-generate-playoff');
        if (modalGeneratePlayoffEl) {
            modalGeneratePlayoffEl.addEventListener('show.bs.modal', function () {
                fetchAndRefreshPlayoffModal();
            });
            modalGeneratePlayoffEl.addEventListener('shown.bs.modal', function () {
                updateAdvancingPlayersPreview();
                updateSeedingMethodCards();
            });
        }

        // Spustit jednou při načtení
        updateAdvancingPlayersPreview();
        updateSeedingMethodCards();

        // 11. AJAX ODESLÁNÍ FORMULÁŘE PRO VYGENEROVÁNÍ PLAYOFF
        const formGeneratePlayoff = document.getElementById('form-generate-playoff');
        if (formGeneratePlayoff) {
            formGeneratePlayoff.addEventListener('submit', async function (e) {
                e.preventDefault();
                const btnSubmit = document.getElementById('btn-generate') || document.getElementById('btn-submit-generate-playoff');
                if (btnSubmit) {
                    btnSubmit.disabled = true;
                    btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> <span>Generuji pavouka...</span>';
                }

                try {
                    const formData = new FormData(this);
                    const resp = await fetch(this.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });

                    const resData = await resp.json();
                    if (resp.ok && resData.success) {
                        window.location.href = resData.redirect_url;
                    } else {
                        alert(resData.message || 'Chyba při generování playoff.');
                        if (btnSubmit) {
                            btnSubmit.disabled = false;
                            btnSubmit.innerHTML = '<i class="mdi mdi-play-circle-outline"></i> <span>Generovat pavouka...</span>';
                        }
                    }
                } catch (err) {
                    console.error('Chyba při odesílání playoff:', err);
                    alert('Chyba komunikace se serverem.');
                    if (btnSubmit) {
                        btnSubmit.disabled = false;
                        btnSubmit.innerHTML = '<i class="mdi mdi-play-circle-outline"></i> <span>Generovat pavouka...</span>';
                    }
                }
            });
        }

        // 11. TLAČÍTKO "ULOŽIT ZMĚNY" V HLAVIČCE
        if (btnSaveAllChanges) {
            btnSaveAllChanges.addEventListener('click', async function () {
                // Dokončíme jakékoliv čekající debounced ukládání
                const pendingTimerKeys = Object.keys(saveDebounceTimers);
                pendingTimerKeys.forEach(id => clearTimeout(saveDebounceTimers[id]));

                if (popoverEl && !popoverEl.classList.contains('d-none')) {
                    await performAutosave();
                }

                if (globalSaveStatus) {
                    globalSaveStatus.innerHTML = '<span class="badge bg-success py-2 px-3 shadow-sm"><i class="mdi mdi-check-circle me-1"></i>Změny uloženy</span>';
                    setTimeout(() => {
                        globalSaveStatus.innerHTML = '';
                    }, 3500);
                }
            });
        }

        // 12. TLAČÍTKO "PŘEJÍT NA PAVOUK"
        if (btnGotoPlayoff) {
            btnGotoPlayoff.addEventListener('click', function (e) {
                e.preventDefault();

                // Zjistíme, zda jsou odehrány všechny zápasy ve skupinách
                const allCards = document.querySelectorAll('.match-card[data-match-id]');
                let incompleteCount = 0;
                allCards.forEach(card => {
                    if (!card.classList.contains('status-completed')) {
                        incompleteCount++;
                    }
                });

                if (incompleteCount > 0) {
                    const proceed = confirm(`Ve skupinové fázi zbývá ještě ${incompleteCount} neodehraných zápasů.\n\nPro vygenerování a správný postup hráčů do pavouka je doporučeno mít odehrány všechny zápasy.\n\nChcete přesto otevřít okno pro vygenerování pavouka?`);
                    if (!proceed) return;
                }

                fetchAndRefreshPlayoffModal();

                const modalEl = document.getElementById('modal-generate-playoff');
                if (modalEl && window.bootstrap) {
                    const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                    modal.show();
                }
            });
        }

        // Inicializace stavu při načtení stránky
        if (isTournamentLocked) {
            setLockState(true);
        }

        // Inicializace při načtení stránky
        refreshConcurrentInProgressColors();
        setupMirrorHover();
    });
</script>
@endpush
