@if(!$tournament)
    <div class="vercel-card text-center py-5 my-4">
        <div class="py-4">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#888888" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="mb-3">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <h4 class="fw-bold mb-2">Žádný turnaj k zobrazení</h4>
            <p class="text-secondary mb-4" style="max-width: 440px; margin: 0 auto; font-size: 0.875rem;">
                V systému momentálně neběží žádný aktivní turnaj a v databázi se nenachází žádné předchozí turnaje.
            </p>
            <a href="{{ route('public.leaderboard') }}" class="vercel-btn-black">
                <i class="mdi mdi-podium-gold me-1"></i> Zobrazit žebříček hráčů
            </a>
        </div>
    </div>
@else
    {{-- HLAVIČKA TURNAJE (VERCEL HERO) --}}
    <div class="vercel-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                    <span class="vercel-badge vercel-badge-live">
                        <span class="live-dot"></span>
                        <span>LIVE VÝSLEDKY (READ-ONLY)</span>
                    </span>

                    @if($tournament->hasPlayoffsStarted())
                        <span class="vercel-badge" style="background-color: var(--brand-red, #c91a17); color: #FFFFFF; border-color: var(--brand-red, #c91a17);">
                            Playoff fáze
                        </span>
                    @elseif($tournament->groups->isNotEmpty())
                        <span class="vercel-badge">
                            Skupinová fáze
                        </span>
                    @endif

                    <span class="vercel-badge">
                        {{ $tournament->status_label }}
                    </span>
                </div>

                <h1 class="fw-bold tracking-tight mb-2" style="font-size: 1.75rem; letter-spacing: -0.03em;">
                    {{ $tournament->name }}
                </h1>

                <div class="d-flex flex-wrap align-items-center gap-3 text-secondary" style="font-size: 0.8125rem;">
                    <span><i class="mdi mdi-calendar-blank-outline me-1"></i>{{ $tournament->date->format('d.m.Y') }}</span>
                    <span>&bull;</span>
                    <span>Ročník {{ $tournament->season_year }}</span>
                    <span>&bull;</span>
                    <span class="font-mono">Best of {{ $tournament->best_of_legs }} legs</span>
                    <span>&bull;</span>
                    <span>{{ $tournament->players->count() }} hráčů</span>
                    @if($tournament->counts_for_ranking)
                        <span>&bull;</span>
                        <span class="text-success"><i class="mdi mdi-check-circle-outline me-1"></i>Započítává se do žebříčku</span>
                    @endif
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('public.tournaments.list') }}" class="vercel-btn-outline" style="font-size: 0.8125rem;">
                    <i class="mdi mdi-format-list-bulleted me-1"></i> Archiv
                </a>
                <a href="{{ route('public.leaderboard') }}" class="vercel-btn-outline" style="font-size: 0.8125rem;">
                    <i class="mdi mdi-podium-gold me-1"></i> Žebříček
                </a>
            </div>
        </div>
    </div>

    {{-- KONEČNÉ PÓDIUM (POKUD JE TURNAJ DOKONČEN) --}}
    @if(in_array($tournament->status, ['finished', 'completed']) && ($tournament->winner || $tournament->secondPlace))
        <div class="vercel-card mb-4" style="background-color: #FAFAFA;">
            <div class="text-center mb-3">
                <span class="text-uppercase text-secondary fw-bold font-mono" style="font-size: 0.72rem; letter-spacing: 0.08em;">
                    Konečné výsledky &bull; Medailové pódium
                </span>
            </div>
            <div class="row g-3 justify-content-center align-items-end">
                {{-- 2. Místo --}}
                @if($tournament->secondPlace)
                    <div class="col-sm-4 order-2 order-sm-1">
                        <div class="vercel-card text-center p-3 h-100" style="background: #FFFFFF;">
                            <span class="font-mono text-secondary fw-bold d-block mb-1" style="font-size: 0.75rem;">2. MÍSTO</span>
                            <div class="fs-4 mb-1">🥈</div>
                            <h5 class="fw-bold mb-0 text-truncate">{{ $tournament->secondPlace->name }}</h5>
                            <small class="text-secondary">Finalista</small>
                        </div>
                    </div>
                @endif

                {{-- 1. Místo --}}
                @if($tournament->winner)
                    <div class="col-sm-4 order-1 order-sm-2">
                        <div class="vercel-card text-center p-4" style="background: var(--brand-red, #c91a17); color: #FFFFFF; border-color: #a81512; transform: translateY(-4px); box-shadow: 0 8px 24px rgba(201, 26, 23, 0.25);">
                            <span class="font-mono fw-bold d-block mb-1 text-warning" style="font-size: 0.75rem;">VÍTĚZ TURNAJE</span>
                            <div class="fs-2 mb-1">🏆</div>
                            <h4 class="fw-bold mb-1 text-truncate text-white">{{ $tournament->winner->name }}</h4>
                            <span class="vercel-badge vercel-badge-live" style="background-color: #14532D; color: #BBF7D0; border-color: #166534;">
                                1. Místo &bull; Šampion
                            </span>
                        </div>
                    </div>
                @endif

                {{-- 3. Místo --}}
                @if($tournament->thirdPlace)
                    <div class="col-sm-4 order-3">
                        <div class="vercel-card text-center p-3 h-100" style="background: #FFFFFF;">
                            <span class="font-mono text-secondary fw-bold d-block mb-1" style="font-size: 0.75rem;">3. MÍSTO</span>
                            <div class="fs-4 mb-1">🥉</div>
                            <h5 class="fw-bold mb-0 text-truncate">{{ $tournament->thirdPlace->name }}</h5>
                            <small class="text-secondary">3. místo</small>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- OBLAST 3, BOD 4: SKRYTÍ TABULKY SKUPIN PO NASAZENÍ DO PAVOUKA --}}
    @if($tournament->hasPlayoffsStarted() || $tournament->format !== 'groups')
        {{-- ========================================================= --}}
        {{-- POUZE VYŘAZOVACÍ PAVOUK (SKUPINY JSOU NYNÍ SKRYTÉ)       --}}
        {{-- ========================================================= --}}
        <div class="vercel-card p-0 mb-4" style="overflow: hidden;">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-white">
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-bold" style="font-size: 0.95rem;">
                        Vyřazovací pavouk (Playoff)
                    </span>
                    <span class="vercel-badge font-mono" style="font-size: 0.7rem;">
                        {{ $tournament->format_label }}
                    </span>
                </div>
                <span class="text-secondary font-mono" style="font-size: 0.75rem;">
                    Režim pro diváky
                </span>
            </div>

            <div class="p-4" style="background-color: #FAFAFA;">
                @php
                    $bracketMatches = $tournament->matches->whereNull('tournament_group_id');
                    $winnersMatches = $winnersMatches ?? $bracketMatches->filter(fn($m) => $m->bracket_type === 'winners' || is_null($m->bracket_type))
                        ->sortBy(fn($m) => sprintf('%05d-%05d', $m->round, $m->match_number))
                        ->groupBy('round');

                    $losersMatches = $losersMatches ?? $bracketMatches->where('bracket_type', 'losers')
                        ->sortBy(fn($m) => sprintf('%05d-%05d', $m->round, $m->match_number))
                        ->groupBy('round');

                    $grandFinalMatches = $grandFinalMatches ?? $bracketMatches->where('bracket_type', 'grand_final')->sortBy('match_number');
                    $thirdPlaceMatch = $thirdPlaceMatch ?? $bracketMatches->first(fn($m) => $m->is_third_place || $m->bracket_type === 'third_place');
                    $loserDropMapping = $loserDropMapping ?? $tournament->getLoserDropMapping();
                @endphp

                @if($bracketMatches->isEmpty())
                    <div class="text-center py-5 text-secondary">
                        <p class="mb-0">Vyřazovací pavouk zatím nebyl vygenerován.</p>
                    </div>
                @elseif($tournament->isDoubleElimination())
                    {{-- Navigační záložky pro Double Elimination --}}
                    <ul class="nav nav-tabs public-bracket-tabs mb-4 justify-content-center" id="publicBracketTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-bold" id="public-all-tab" data-bs-toggle="tab" data-bs-target="#public-tab-all" type="button" role="tab">
                                <i class="mdi mdi-view-dashboard-outline me-1"></i> Kompletní zobrazení (A, B a Finále)
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold" style="color: var(--brand-red, #c91a17);" id="public-winners-tab" data-bs-toggle="tab" data-bs-target="#public-tab-winners" type="button" role="tab">
                                <i class="mdi mdi-crown-outline me-1"></i> Pavouk A (Winners)
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold text-warning" id="public-losers-tab" data-bs-toggle="tab" data-bs-target="#public-tab-losers" type="button" role="tab">
                                <i class="mdi mdi-shield-refresh-outline me-1"></i> Pavouk B (Losers)
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold text-success" id="public-grandfinal-tab" data-bs-toggle="tab" data-bs-target="#public-tab-grandfinal" type="button" role="tab">
                                <i class="mdi mdi-trophy-outline me-1"></i> Grand Finále
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="publicBracketTabContent">
                        {{-- ZÁLOŽKA 1: VŠECHNO NA JEDNÉ STRÁNCE --}}
                        <div class="tab-pane fade show active" id="public-tab-all" role="tabpanel">
                            
                            {{-- PAVOUK A (WINNERS) --}}
                            <div class="mb-5 pb-4 border-bottom">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h4 class="fw-bold mb-0" style="color: var(--brand-red, #c91a17); font-size: 1.15rem;">
                                        <i class="mdi mdi-crown me-1" style="color: var(--brand-red, #c91a17);"></i> Pavouk A (Winners Bracket)
                                    </h4>
                                    <span class="badge" style="background-color: var(--brand-red, #c91a17); color: #FFFFFF;">
                                        Poražený propadá do Pavouka B
                                    </span>
                                </div>

                                <div class="bracket-scroll-wrapper" data-scroll-key="winners-all">
                                    <div class="bracket-container">
                                        @foreach($winnersMatches as $roundNum => $roundMatches)
                                            <div class="bracket-round">
                                                <div class="bracket-round-header header-winners">
                                                    {{ $roundMatches->first()->round_name ?? "Kolo {$roundNum} (A)" }}
                                                </div>
                                                <div class="bracket-round-matches">
                                                    @foreach($roundMatches as $match)
                                                        @include('tournaments.partials.match-card', ['match' => $match, 'readOnly' => true])
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            {{-- PAVOUK B (LOSERS) --}}
                            <div class="mb-5 pb-4 border-bottom">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h4 class="text-warning fw-bold mb-0" style="font-size: 1.15rem;">
                                        <i class="mdi mdi-shield-refresh text-warning me-1"></i> Pavouk B (Losers Bracket)
                                    </h4>
                                    <span class="badge bg-warning text-dark">
                                        Poražený definitivně vypadává &bull; Vítěz postoupí do Grand Finále
                                    </span>
                                </div>

                                <div class="bracket-scroll-wrapper" data-scroll-key="losers-all">
                                    <div class="bracket-container">
                                        @foreach($losersMatches as $roundNum => $roundMatches)
                                            <div class="bracket-round">
                                                <div class="bracket-round-header header-losers">
                                                    {{ $roundMatches->first()->round_name ?? "Kolo {$roundNum} (B)" }}
                                                </div>
                                                <div class="bracket-round-matches">
                                                    @foreach($roundMatches as $match)
                                                        @include('tournaments.partials.match-card', ['match' => $match, 'readOnly' => true])
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            {{-- GRAND FINÁLE SEKCE --}}
                            @if($grandFinalMatches && $grandFinalMatches->isNotEmpty())
                                <div class="text-center pt-2">
                                    <h4 class="text-success fw-bold mb-2" style="font-size: 1.15rem;">
                                        <i class="mdi mdi-trophy-variant text-warning me-1"></i> Grand Finále & Rozhodující zápas
                                    </h4>
                                    <p class="text-secondary font-mono mb-4" style="font-size: 0.8125rem;">
                                        Vítěz Pavouka A se utká s vítězem Pavouka B. Pokud zvítězí hráč z B, hraje se rozhodující Finále 2 (Reset).
                                    </p>

                                    <div class="d-flex justify-content-center flex-wrap gap-4">
                                        @foreach($grandFinalMatches as $gf)
                                            @include('tournaments.partials.match-card', ['match' => $gf, 'isGrandFinal' => true, 'readOnly' => true])
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                        </div>

                        {{-- ZÁLOŽKA 2: POUZE PAVOUK A --}}
                        <div class="tab-pane fade" id="public-tab-winners" role="tabpanel">
                            <div class="bracket-scroll-wrapper" data-scroll-key="winners-only">
                                <div class="bracket-container">
                                    @foreach($winnersMatches as $roundNum => $roundMatches)
                                        <div class="bracket-round">
                                            <div class="bracket-round-header header-winners">
                                                {{ $roundMatches->first()->round_name ?? "Kolo {$roundNum} (A)" }}
                                            </div>
                                            <div class="bracket-round-matches">
                                                @foreach($roundMatches as $match)
                                                    @include('tournaments.partials.match-card', ['match' => $match, 'readOnly' => true])
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- ZÁLOŽKA 3: POUZE PAVOUK B --}}
                        <div class="tab-pane fade" id="public-tab-losers" role="tabpanel">
                            <div class="bracket-scroll-wrapper" data-scroll-key="losers-only">
                                <div class="bracket-container">
                                    @foreach($losersMatches as $roundNum => $roundMatches)
                                        <div class="bracket-round">
                                            <div class="bracket-round-header header-losers">
                                                {{ $roundMatches->first()->round_name ?? "Kolo {$roundNum} (B)" }}
                                            </div>
                                            <div class="bracket-round-matches">
                                                @foreach($roundMatches as $match)
                                                    @include('tournaments.partials.match-card', ['match' => $match, 'readOnly' => true])
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- ZÁLOŽKA 4: POUZE GRAND FINÁLE --}}
                        <div class="tab-pane fade" id="public-tab-grandfinal" role="tabpanel">
                            @if($grandFinalMatches && $grandFinalMatches->isNotEmpty())
                                <div class="text-center py-4">
                                    <h4 class="text-success fw-bold mb-2">Grand Finále Turnaje</h4>
                                    <p class="text-secondary font-mono mb-4" style="font-size: 0.8125rem;">
                                        Vítěz Pavouka A vs. Vítěz Pavouka B
                                    </p>
                                    <div class="d-flex justify-content-center flex-wrap gap-4">
                                        @foreach($grandFinalMatches as $gf)
                                            @include('tournaments.partials.match-card', ['match' => $gf, 'isGrandFinal' => true, 'readOnly' => true])
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <div class="text-center py-5 text-secondary">
                                    <p class="mb-0">Grand Finále zatím nebylo připraveno.</p>
                                </div>
                            @endif
                        </div>
                    </div>

                @else
                    {{-- SINGLE ELIMINATION / KNOCKOUT --}}
                    <div class="bracket-scroll-wrapper" data-scroll-key="single-elim">
                        <div class="bracket-container">
                            @foreach($winnersMatches as $roundNum => $roundMatches)
                                <div class="bracket-round">
                                    <div class="bracket-round-header header-winners">
                                        {{ $roundMatches->first()->round_name ?? "Kolo {$roundNum}" }}
                                    </div>
                                    <div class="bracket-round-matches">
                                        @foreach($roundMatches as $match)
                                            @include('tournaments.partials.match-card', ['match' => $match, 'readOnly' => true])
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- ZÁPAS O 3. MÍSTO (POKUD EXISTUJE) --}}
                    @if($thirdPlaceMatch)
                        <div class="mt-4 pt-4 border-top text-center">
                            <div class="d-inline-block p-3 border rounded shadow-sm bg-white" style="min-width: 320px;">
                                <h5 class="text-warning fw-bold mb-1" style="font-size: 1rem;">
                                    <i class="mdi mdi-medal text-warning me-1"></i> Zápas o 3. a 4. místo
                                </h5>
                                <p class="text-secondary font-mono mb-3" style="font-size: 0.75rem;">Poražení ze semifinále se utkají o konečné 3. a 4. místo v turnaji.</p>
                                <div class="d-flex justify-content-center">
                                    @include('tournaments.partials.match-card', ['match' => $thirdPlaceMatch, 'isThirdPlace' => true, 'readOnly' => true])
                                </div>
                            </div>
                        </div>
                    @endif
                @endif
            </div>
        </div>

    @else
        {{-- ========================================================= --}}
        {{-- ZÁKLADNÍ SKUPINY (ZOBRAZENY, DOKUD NEZAČNE PLAYOFF)      --}}
        {{-- ========================================================= --}}
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-bold tracking-tight mb-0" style="font-size: 1.15rem;">
                    Základní skupiny
                </h4>
                <span class="vercel-badge font-mono">
                    1 vyhraný leg = 1 bod
                </span>
            </div>

            @foreach($tournament->groups as $group)
                @php
                    $groupPlayers = $group->players;
                    $matches = $group->matches;
                    $standings = $group->getStandings();
                @endphp

                <div class="vercel-card p-0 mb-4" style="overflow: hidden;">
                    <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-white">
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-bold" style="font-size: 0.95rem;">{{ $group->name }}</span>
                            <span class="vercel-badge font-mono" style="font-size: 0.7rem;">{{ $groupPlayers->count() }} hráčů</span>
                        </div>
                        <span class="text-secondary font-mono" style="font-size: 0.75rem;">
                            Skupinová fáze
                        </span>
                    </div>

                    <div class="row g-0">
                        {{-- Křížová tabulka zápasů --}}
                        <div class="col-lg-6 border-end" style="border-color: var(--border-color) !important;">
                            <div class="p-3 border-bottom bg-subtle">
                                <span class="text-uppercase fw-bold text-secondary font-mono" style="font-size: 0.72rem; letter-spacing: 0.05em;">
                                    Křížová tabulka zápasů
                                </span>
                            </div>
                            <div class="table-responsive">
                                <table class="table vercel-table mb-0 align-middle text-center" style="font-size: 0.8125rem;">
                                    <thead>
                                        <tr>
                                            <th class="text-start" style="width: 140px;">Hráč</th>
                                            @foreach($groupPlayers as $cIdx => $cP)
                                                <th class="font-mono" title="{{ $cP->name }}">{{ $cIdx + 1 }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($groupPlayers as $rIdx => $rP)
                                            <tr>
                                                <td class="text-start fw-medium text-truncate" style="max-width: 140px;" title="{{ $rP->name }}">
                                                    <span class="font-mono text-secondary me-1">{{ $rIdx + 1 }}.</span>
                                                    {{ $rP->name }}
                                                </td>
                                                @foreach($groupPlayers as $cIdx => $cP)
                                                    @if($rP->id === $cP->id)
                                                        <td class="bg-subtle text-muted font-mono" style="background-color: #FAFAFA;">&times;</td>
                                                    @else
                                                        @php
                                                             $m = $matches->first(fn($match) => 
                                                                ($match->player1_id === $rP->id && $match->player2_id === $cP->id) ||
                                                                ($match->player1_id === $cP->id && $match->player2_id === $rP->id)
                                                            );
                                                            $isP1 = $m && $m->player1_id === $rP->id;
                                                            $rL = $m ? ($isP1 ? $m->player1_legs : $m->player2_legs) : 0;
                                                            $cL = $m ? ($isP1 ? $m->player2_legs : $m->player1_legs) : 0;
                                                            $hasPlayed = $m && ($m->status === 'completed' || $rL > 0 || $cL > 0);
                                                        @endphp
                                                        <td class="font-mono">
                                                            @if($hasPlayed)
                                                                <span class="{{ $rL > $cL ? 'fw-bold text-dark' : ($rL < $cL ? 'text-secondary' : 'text-dark') }}">
                                                                    {{ $rL }} : {{ $cL }}
                                                                </span>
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

                        {{-- Tabulka pořadí --}}
                        <div class="col-lg-6">
                            <div class="p-3 border-bottom bg-subtle">
                                <span class="text-uppercase fw-bold text-secondary font-mono" style="font-size: 0.72rem; letter-spacing: 0.05em;">
                                    Pořadí ve skupině
                                </span>
                            </div>
                            <div class="table-responsive">
                                <table class="table vercel-table mb-0 align-middle">
                                    <thead>
                                        <tr>
                                            <th style="width: 40px;" class="text-center font-mono">#</th>
                                            <th>Hráč</th>
                                            <th class="text-center font-mono">Z</th>
                                            <th class="text-center font-mono">V</th>
                                            <th class="text-center font-mono">R</th>
                                            <th class="text-center font-mono">P</th>
                                            <th class="text-center font-mono">Legy</th>
                                            <th class="text-center font-mono">+/-</th>
                                            <th class="text-center font-mono fw-bold">Body</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($standings as $st)
                                            @php
                                                $rank = $st['rank'] ?? ($loop->index + 1);
                                                $diff = $st['legs_diff'] ?? 0;
                                            @endphp
                                            <tr class="{{ $rank <= 2 ? 'bg-light' : '' }}">
                                                <td class="text-center font-mono fw-bold">
                                                    {{ $rank }}.
                                                </td>
                                                <td>
                                                    <span class="fw-medium text-dark">{{ $st['name'] }}</span>
                                                </td>
                                                <td class="text-center font-mono">{{ $st['matches_played'] ?? 0 }}</td>
                                                <td class="text-center font-mono text-success">{{ $st['matches_won'] ?? 0 }}</td>
                                                <td class="text-center font-mono text-secondary">{{ $st['matches_drawn'] ?? 0 }}</td>
                                                <td class="text-center font-mono text-danger">{{ $st['matches_lost'] ?? 0 }}</td>
                                                <td class="text-center font-mono">{{ $st['legs_won'] ?? 0 }}:{{ $st['legs_lost'] ?? 0 }}</td>
                                                <td class="text-center font-mono {{ $diff > 0 ? 'text-success' : ($diff < 0 ? 'text-danger' : 'text-secondary') }}">
                                                    {{ $diff > 0 ? ('+' . $diff) : $diff }}
                                                </td>
                                                <td class="text-center font-mono fw-bold text-dark">
                                                    {{ $st['points'] ?? 0 }}
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="9" class="text-center py-3 text-secondary">
                                                    Žádní hráči ve skupině
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endif
