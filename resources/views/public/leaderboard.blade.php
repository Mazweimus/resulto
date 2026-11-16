@extends('public.layouts.app')

@section('title', 'Dlouhodobý žebříček hráčů — Milevská liga')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold tracking-tight mb-1" style="font-size: 1.5rem; letter-spacing: -0.03em;">
            Dlouhodobý žebříček hráčů
        </h2>
        <p class="text-secondary mb-0" style="font-size: 0.875rem;">
            Oficiální pořadí šipkařské ligy podle získaných bodů z turnajů
        </p>
    </div>

    {{-- Výběr ročníku --}}
    <div class="d-flex align-items-center gap-2">
        <span class="text-secondary font-mono" style="font-size: 0.8125rem;">Sezóna:</span>
        <div class="dropdown">
            <button class="vercel-btn-outline dropdown-toggle font-mono" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.8125rem; padding: 6px 12px;">
                {{ $isAllTime ? 'Historicky (All-Time)' : ('Ročník ' . $selectedYear) }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border py-1" style="font-size: 0.8125rem;">
                @foreach($availableYears as $year)
                    <li>
                        <a class="dropdown-item {{ (!$isAllTime && $selectedYear === $year) ? 'active' : '' }}" style="{{ (!$isAllTime && $selectedYear === $year) ? 'background-color: var(--brand-red, #c91a17) !important; color: #fff !important;' : '' }}" href="{{ route('public.leaderboard', ['season' => $year, 'tab' => $activeTab]) }}">
                            Ročník {{ $year }}
                        </a>
                    </li>
                @endforeach
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <a class="dropdown-item {{ $isAllTime ? 'active' : '' }}" style="{{ $isAllTime ? 'background-color: var(--brand-red, #c91a17) !important; color: #fff !important;' : '' }}" href="{{ route('public.leaderboard', ['season' => 'all_time', 'tab' => $activeTab]) }}">
                        Historicky (All-Time)
                    </a>
                </li>
            </ul>
        </div>
    </div>
</div>

{{-- PŘEPÍNAČ KATEGORIÍ (TABS: CELKOVÝ ŽEBŘÍČEK VS ŽEBŘÍČEK ŽEN) --}}
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <ul class="nav nav-pills vercel-tabs m-0 p-1" id="leaderboardPills" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="vercel-tab-item {{ $activeTab === 'overall' ? 'active' : '' }}" id="pills-overall-tab" data-bs-toggle="pill" data-bs-target="#pills-overall" type="button" role="tab" aria-controls="pills-overall" aria-selected="{{ $activeTab === 'overall' ? 'true' : 'false' }}">
                <span>Celkový žebříček</span>
                <span class="vercel-badge font-mono ms-1" style="font-size: 0.68rem;">{{ $overallLeaderboard->count() }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="vercel-tab-item {{ $activeTab === 'women' ? 'active' : '' }}" id="pills-women-tab" data-bs-toggle="pill" data-bs-target="#pills-women" type="button" role="tab" aria-controls="pills-women" aria-selected="{{ $activeTab === 'women' ? 'true' : 'false' }}">
                <span>Žebříček žen</span>
                <span class="vercel-badge vercel-badge-female font-mono ms-1" style="font-size: 0.68rem;">{{ $womenLeaderboard->count() }}</span>
            </button>
        </li>
    </ul>

    <div class="text-secondary font-mono" style="font-size: 0.75rem;">
        Započítané turnaje: <strong>{{ $tournamentsCount }}</strong>
    </div>
</div>

<div class="tab-content" id="leaderboardPillsContent">

    {{-- 1. ZÁLOŽKA: CELKOVÝ ŽEBŘÍČEK (MUŽI I ŽENY DOHROMADY) --}}
    <div class="tab-pane fade {{ $activeTab === 'overall' ? 'show active' : '' }}" id="pills-overall" role="tabpanel" aria-labelledby="pills-overall-tab">
        <div class="vercel-card p-0" style="overflow: hidden;">
            <div class="table-responsive">
                <table class="table vercel-table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th style="width: 140px;" class="font-mono">Pořadí v žebříčku</th>
                            <th>Hráč</th>
                            <th class="text-center font-mono" style="width: 100px;">Kategorie</th>
                            <th class="text-center font-mono" style="width: 160px;">Odehrané turnaje</th>
                            <th class="text-end font-mono" style="width: 180px;">Celkový počet bodů</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($overallLeaderboard as $idx => $player)
                            @php
                                $rank = $idx + 1;
                                $isFemale = $player->gender === 'female' || (method_exists($player, 'isFemale') && $player->isFemale());
                            @endphp
                            <tr>
                                <td class="font-mono">
                                    @if($rank === 1)
                                        <span class="fw-bold text-dark">🥇 1.</span>
                                    @elseif($rank === 2)
                                        <span class="fw-bold text-dark">🥈 2.</span>
                                    @elseif($rank === 3)
                                        <span class="fw-bold text-dark">🥉 3.</span>
                                    @else
                                        <span class="text-secondary">{{ $rank }}.</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-semibold text-dark">{{ $player->name }}</span>
                                        @if($isFemale)
                                            <span class="vercel-badge vercel-badge-female" style="font-size: 0.68rem; padding: 1px 6px;">
                                                Žena
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center font-mono">
                                    @if($isFemale)
                                        <span class="text-danger-emphasis">Žena</span>
                                    @else
                                        <span class="text-secondary">Muž</span>
                                    @endif
                                </td>
                                <td class="text-center font-mono">
                                    {{ $player->tournaments_played ?? $player->tournaments_count ?? 0 }}
                                </td>
                                <td class="text-end font-mono fw-bold fs-6" style="color: var(--brand-red, #c91a17);">
                                    {{ $player->total_points }} b.
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-secondary">
                                    V tomto ročníku zatím nebyly odehrány žádné turnaje započítávané do žebříčku.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- 2. ZÁLOŽKA: ŽEBŘÍČEK ŽEN --}}
    <div class="tab-pane fade {{ $activeTab === 'women' ? 'show active' : '' }}" id="pills-women" role="tabpanel" aria-labelledby="pills-women-tab">
        <div class="vercel-card p-0" style="overflow: hidden;">
            <div class="table-responsive">
                <table class="table vercel-table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th style="width: 140px;" class="font-mono">Pořadí v žebříčku</th>
                            <th>Hráčka</th>
                            <th class="text-center font-mono" style="width: 100px;">Kategorie</th>
                            <th class="text-center font-mono" style="width: 160px;">Odehrané turnaje</th>
                            <th class="text-end font-mono" style="width: 180px;">Celkový počet bodů</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($womenLeaderboard as $wIdx => $woman)
                            @php
                                $wRank = $wIdx + 1;
                            @endphp
                            <tr>
                                <td class="font-mono">
                                    @if($wRank === 1)
                                        <span class="fw-bold text-dark">🥇 1.</span>
                                    @elseif($wRank === 2)
                                        <span class="fw-bold text-dark">🥈 2.</span>
                                    @elseif($wRank === 3)
                                        <span class="fw-bold text-dark">🥉 3.</span>
                                    @else
                                        <span class="text-secondary">{{ $wRank }}.</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-semibold text-dark">{{ $woman->name }}</span>
                                        <span class="vercel-badge vercel-badge-female" style="font-size: 0.68rem; padding: 1px 6px;">
                                            Žena
                                        </span>
                                    </div>
                                </td>
                                <td class="text-center font-mono">
                                    <span class="text-danger-emphasis">Žena</span>
                                </td>
                                <td class="text-center font-mono">
                                    {{ $woman->tournaments_played ?? $woman->tournaments_count ?? 0 }}
                                </td>
                                <td class="text-end font-mono fw-bold fs-6" style="color: var(--brand-red, #c91a17);">
                                    {{ $woman->total_points }} b.
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-secondary">
                                    V této kategorii a ročníku zatím nejsou evidovány žádné body hráček.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

@endsection
