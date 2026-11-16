@php
    $readOnly = $readOnly ?? false;
    $isGrandFinal = $isGrandFinal ?? false;
    $isThirdPlace = $isThirdPlace ?? (bool) ($match->is_third_place ?? ($match->bracket_type === 'third_place'));
    $tournament = $tournament ?? $match->tournament;
    $isFreeFormat = $tournament && (
        in_array($tournament->format, ['free_oneway_elimination', 'free_double_elimination'])
        || ($tournament->format === 'groups' && $tournament->playoff_generated)
    );
    $isFreeFormatSeeding = ($isFreeFormat && !$tournament->is_seeding_finalized);
    $isRound1Seeding = ($isFreeFormatSeeding && $match->bracket_type === 'winners' && $match->round === 1 && is_null($match->tournament_group_id));
    $isBye = (bool) $match->is_bye;
    $isReady = $match->player1_id && $match->player2_id && !$isBye;
    $isResetLocked = $match->is_reset_match && !$isReady;
    $assignedPlayerIds = $assignedPlayerIds ?? ($seedingStatus['assigned_player_ids'] ?? []);

    $loserDropMapping = $loserDropMapping ?? ($tournament ? $tournament->getLoserDropMapping() : ['wb_to_drop' => [], 'lb_slot_to_drop' => []]);
    $loserDropNumber = $loserDropMapping['wb_to_drop'][$match->id] ?? null;
    $slot1DropNumber = $loserDropMapping['lb_slot_to_drop']["{$match->id}_1"] ?? null;
    $slot2DropNumber = $loserDropMapping['lb_slot_to_drop']["{$match->id}_2"] ?? null;
@endphp

<div class="match-card {{ $match->status }} {{ ($isGrandFinal || $isThirdPlace) ? 'border-2' : '' }} {{ $isThirdPlace ? 'border-warning' : '' }} {{ $isBye ? 'border-info' : '' }} {{ $isRound1Seeding ? 'border-primary' : '' }}" id="match-card-{{ $match->id }}" style="{{ ($isGrandFinal || $isThirdPlace) ? 'min-width: 290px; max-width: 330px;' : ($isRound1Seeding ? 'min-width: 260px;' : '') }}">
    <div class="d-flex justify-content-between align-items-center text-muted text-small mb-2 pb-1 border-bottom">
        <div class="d-flex align-items-center gap-1 text-truncate me-1">
            <span class="fw-bold text-truncate">
                @if($match->is_reset_match)
                    <i class="mdi mdi-refresh text-warning me-1"></i> Finále 2 (Reset)
                @elseif($match->bracket_type === 'grand_final')
                    <i class="mdi mdi-trophy text-success me-1"></i> Grand Finále 1
                @elseif($isThirdPlace)
                    <i class="mdi mdi-medal text-warning me-1"></i> Zápas o 3. a 4. místo
                @elseif($isBye)
                    <i class="mdi mdi-arrow-right-bold text-info me-1"></i> Zápas #{{ $match->match_number }}
                @elseif($isRound1Seeding)
                    <i class="mdi mdi-bullseye-arrow text-primary me-1"></i> Zápas #{{ $match->match_number }} (1. kolo)
                @else
                    Zápas #{{ $match->match_number }}
                @endif
            </span>
            @if($loserDropNumber)
                <span class="badge font-mono flex-shrink-0" style="background-color: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; font-size: 0.68rem; font-weight: 700; padding: 1px 4px;" title="Poražený z tohoto zápasu propadá do Pavouka B na pozici [{{ $loserDropNumber }}]">
                    <i class="mdi mdi-arrow-down-bold me-0.5" style="font-size: 0.72rem;"></i>B: [{{ $loserDropNumber }}]
                </span>
            @endif
        </div>
        @if(!$readOnly && $isReady && !$isRound1Seeding && !$isFreeFormatSeeding)
            <div class="dropdown match-status-dropdown flex-shrink-0" data-match-id="{{ $match->id }}">
                <button class="btn btn-sm dropdown-toggle py-0 px-2 fw-bold match-status-btn {{ $match->status_badge_class }}" 
                        type="button" 
                        id="matchStatusDropdown{{ $match->id }}" 
                        data-bs-toggle="dropdown" 
                        aria-expanded="false" 
                        style="font-size: 0.7rem; border-radius: 12px; cursor: pointer;"
                        title="Změnit stav zápasu (Připravuje se / Hraje se / Dokončeno)">
                    @if($match->status === 'in_progress')
                        <span class="spinner-grow spinner-grow-sm me-1" role="status" aria-hidden="true" style="width: 7px; height: 7px;"></span>
                    @endif
                    <span class="status-label-text">{{ $match->status_label }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm py-1" aria-labelledby="matchStatusDropdown{{ $match->id }}" style="font-size: 0.78rem; min-width: 155px; z-index: 1060;">
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2 set-bracket-match-status {{ in_array($match->status, ['pending', 'scheduled']) ? 'active fw-bold' : '' }}" 
                           href="#" data-match-id="{{ $match->id }}" data-status="pending" data-p1-legs="{{ (int) $match->player1_legs }}" data-p2-legs="{{ (int) $match->player2_legs }}">
                            <span class="badge bg-secondary rounded-circle p-1" style="width: 7px; height: 7px;"></span>
                            Připravuje se
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2 set-bracket-match-status {{ $match->status === 'in_progress' ? 'active fw-bold' : '' }}" 
                           href="#" data-match-id="{{ $match->id }}" data-status="in_progress" data-p1-legs="{{ (int) $match->player1_legs }}" data-p2-legs="{{ (int) $match->player2_legs }}">
                            <span class="badge bg-warning rounded-circle p-1" style="width: 7px; height: 7px;"></span>
                            Právě se hraje
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2 set-bracket-match-status {{ $match->status === 'completed' ? 'active fw-bold' : '' }}" 
                           href="#" data-match-id="{{ $match->id }}" data-status="completed" data-p1-legs="{{ (int) $match->player1_legs }}" data-p2-legs="{{ (int) $match->player2_legs }}">
                            <span class="badge bg-success rounded-circle p-1" style="width: 7px; height: 7px;"></span>
                            Dokončeno
                        </a>
                    </li>
                </ul>
            </div>
        @else
            <span class="badge {{ $match->status_badge_class }} py-1 px-2 flex-shrink-0" style="font-size: 0.7rem;">
                @if($isRound1Seeding)
                    Nasazování
                @elseif($isFreeFormatSeeding && ($match->round > 1 || $match->bracket_type !== 'winners'))
                    Čeká
                @else
                    {{ $match->status_label }}
                @endif
            </span>
        @endif
    </div>

    @if($isRound1Seeding && !$readOnly)
        {{-- INTERAKTIVNÍ NASAZOVÁNÍ SLOTŮ V 1. KOLE FREE FORMÁTŮ --}}
        {{-- Slot 1 --}}
        <div class="seeding-slot-container" id="slot-container-{{ $match->id }}-1" data-match-id="{{ $match->id }}" data-slot="1">
            @if($match->player1)
                <div class="d-flex align-items-center justify-content-between p-1 px-2 border rounded bg-light mb-1">
                    <div class="d-flex align-items-center text-truncate me-1" style="min-width: 0; flex: 1 1 auto;">
                        <span class="badge bg-primary me-2 flex-shrink-0" style="font-size: 0.65rem;">Slot 1</span>
                        <span class="fw-bold text-dark text-truncate text-small" title="{{ $match->player1->name }}">{{ $match->player1->name }}</span>
                    </div>
                    <button type="button" class="btn btn-outline-danger btn-xs p-0 px-1 btn-clear-seeding-slot flex-shrink-0" data-match-id="{{ $match->id }}" data-slot="1" title="Odebrat hráče">
                        <i class="mdi mdi-close"></i>
                    </button>
                </div>
            @else
                <div class="input-group input-group-sm mb-1">
                    <span class="input-group-text bg-light text-muted fw-bold p-1 px-2" style="font-size: 0.7rem;">S1</span>
                    <select class="form-select form-select-sm seeding-slot-select" data-match-id="{{ $match->id }}" data-slot="1" style="font-size: 0.82rem;">
                        <option value="">-- Vyberte hráče --</option>
                        @if(isset($tournamentPlayers) && $tournamentPlayers->isNotEmpty())
                            <optgroup label="Hráči z turnaje / skupin">
                                @foreach($tournamentPlayers as $tp)
                                    @if(!in_array($tp['id'], $assignedPlayerIds))
                                        <option value="{{ $tp['id'] }}">{{ $tp['label'] }}</option>
                                    @endif
                                @endforeach
                            </optgroup>
                        @endif
                        @if(isset($allPlayers) && $allPlayers->isNotEmpty())
                            <optgroup label="Všichni hráči v databázi">
                                @foreach($allPlayers as $p)
                                    @if(!in_array($p->id, $assignedPlayerIds))
                                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                                    @endif
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                </div>
            @endif
        </div>

        <div class="text-center my-1 text-muted fw-bold" style="font-size: 0.65rem;">VS</div>

        {{-- Slot 2 --}}
        <div class="seeding-slot-container" id="slot-container-{{ $match->id }}-2" data-match-id="{{ $match->id }}" data-slot="2">
            @if($match->player2)
                <div class="d-flex align-items-center justify-content-between p-1 px-2 border rounded bg-light mb-1">
                    <div class="d-flex align-items-center text-truncate me-1" style="min-width: 0; flex: 1 1 auto;">
                        <span class="badge bg-primary me-2 flex-shrink-0" style="font-size: 0.65rem;">Slot 2</span>
                        <span class="fw-bold text-dark text-truncate text-small" title="{{ $match->player2->name }}">{{ $match->player2->name }}</span>
                    </div>
                    <button type="button" class="btn btn-outline-danger btn-xs p-0 px-1 btn-clear-seeding-slot flex-shrink-0" data-match-id="{{ $match->id }}" data-slot="2" title="Odebrat hráče">
                        <i class="mdi mdi-close"></i>
                    </button>
                </div>
            @else
                <div class="input-group input-group-sm mb-1">
                    <span class="input-group-text bg-light text-muted fw-bold p-1 px-2" style="font-size: 0.7rem;">S2</span>
                    <select class="form-select form-select-sm seeding-slot-select" data-match-id="{{ $match->id }}" data-slot="2" style="font-size: 0.82rem;">
                        <option value="">-- Vyberte hráče --</option>
                        @if(isset($tournamentPlayers) && $tournamentPlayers->isNotEmpty())
                            <optgroup label="Hráči z turnaje / skupin">
                                @foreach($tournamentPlayers as $tp)
                                    @if(!in_array($tp['id'], $assignedPlayerIds))
                                        <option value="{{ $tp['id'] }}">{{ $tp['label'] }}</option>
                                    @endif
                                @endforeach
                            </optgroup>
                        @endif
                        @if(isset($allPlayers) && $allPlayers->isNotEmpty())
                            <optgroup label="Všichni hráči v databázi">
                                @foreach($allPlayers as $p)
                                    @if(!in_array($p->id, $assignedPlayerIds))
                                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                                    @endif
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                </div>
            @endif
        </div>

        {{-- Stav zápasu pro nasazování --}}
        <div class="d-grid mt-2" id="match-status-badge-{{ $match->id }}">
            @if($match->player1 && $match->player2)
                <span class="badge bg-success text-white py-1 text-center" style="font-size: 0.7rem;">
                    <i class="mdi mdi-check"></i> Připraven zápas
                </span>
            @elseif($match->player1 || $match->player2)
                <span class="badge bg-info text-white py-1 text-center" style="font-size: 0.7rem;">
                    <i class="mdi mdi-arrow-right-circle-outline"></i> 1 hráč (Volný los)
                </span>
            @else
                <span class="badge bg-light text-danger border py-1 text-center" style="font-size: 0.7rem;">
                    <i class="mdi mdi-alert-circle-outline"></i> Prázdný zápas
                </span>
            @endif
        </div>

    @elseif($isFreeFormatSeeding && ($match->round > 1 || $match->bracket_type !== 'winners') && !$readOnly)
        {{-- ČEKÁ NA UZAVŘENÍ NASAZENÍ --}}
        <div class="player-row">
            <span class="text-muted fst-italic text-small d-flex align-items-center">
                @if($slot1DropNumber)
                    <span class="badge font-mono me-1" style="background-color: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; font-size: 0.65rem; font-weight: 700; padding: 1px 4px;">[{{ $slot1DropNumber }}]</span>
                    <span>Poražený z A [{{ $slot1DropNumber }}]</span>
                @elseif($isThirdPlace)
                    <span>Poražený ze Semifinále 1</span>
                @elseif($match->bracket_type === 'losers')
                    <span>Poražený z Pavouka A</span>
                @elseif($match->bracket_type === 'grand_final')
                    <span>Vítěz Pavouka A</span>
                @else
                    <span>Vítěz zápasu #{{ ($match->match_number * 2) - 1 }}</span>
                @endif
            </span>
            <span class="score-badge bg-light text-muted border">-</span>
        </div>
        <div class="player-row">
            <span class="text-muted fst-italic text-small d-flex align-items-center">
                @if($slot2DropNumber)
                    <span class="badge font-mono me-1" style="background-color: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; font-size: 0.65rem; font-weight: 700; padding: 1px 4px;">[{{ $slot2DropNumber }}]</span>
                    <span>Poražený z A [{{ $slot2DropNumber }}]</span>
                @elseif($isThirdPlace)
                    <span>Poražený ze Semifinále 2</span>
                @elseif($match->bracket_type === 'losers')
                    <span>Poražený z Pavouka A</span>
                @elseif($match->bracket_type === 'grand_final')
                    <span>Vítěz Pavouka B</span>
                @else
                    <span>Vítěz zápasu #{{ $match->match_number * 2 }}</span>
                @endif
            </span>
            <span class="score-badge bg-light text-muted border">-</span>
        </div>
        <div class="d-grid mt-2">
            <button type="button" class="btn btn-light btn-sm py-1 text-muted fs-7" disabled>
                Čeká na nasazení 1. kola
            </button>
        </div>

    @else
        {{-- STANDARDNÍ ZOBRAZENÍ ZÁPASU S MOŽNOSTÍ ZÁPISU SKÓRE --}}
        {{-- Hráč 1 --}}
        <div class="player-row {{ ($match->winner_id && $match->winner_id === $match->player1_id) ? 'winner' : (($match->loser_id && $match->loser_id === $match->player1_id) ? 'loser' : '') }}">
            <div class="d-flex align-items-center text-truncate me-2" style="min-width: 0; flex: 1 1 auto;">
                @if($match->player1)
                    @if($slot1DropNumber)
                        <span class="badge font-mono me-1 flex-shrink-0" style="background-color: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; font-size: 0.65rem; font-weight: 700; padding: 1px 4px;" title="Pozice propadu z Pavouka A [{{ $slot1DropNumber }}]">
                            [{{ $slot1DropNumber }}]
                        </span>
                    @endif
                    @if($match->winner_id && $match->winner_id === $match->player1_id)
                        <i class="mdi mdi-trophy text-success me-1 flex-shrink-0" style="font-size: 0.85rem;"></i>
                    @endif
                    <span class="text-truncate fw-bold {{ ($match->winner_id && $match->winner_id === $match->player1_id) ? 'text-success' : (($match->loser_id && $match->loser_id === $match->player1_id) ? 'text-muted' : 'text-dark') }}" style="max-width: 170px;" title="{{ $match->player1->name }}">
                        {{ $match->player1->name }}
                    </span>
                @elseif($isBye || $match->isSlotPermanentBye(1))
                    @if($slot1DropNumber)
                        <span class="badge font-mono me-1 flex-shrink-0" style="background-color: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; font-size: 0.65rem; font-weight: 700; padding: 1px 4px;" title="Pozice propadu z Pavouka A [{{ $slot1DropNumber }}]">
                            [{{ $slot1DropNumber }}]
                        </span>
                    @endif
                    <span class="text-info fst-italic text-small fw-bold">
                        <i class="mdi mdi-arrow-right-circle-outline me-1"></i> Volný los (BYE)
                    </span>
                @else
                    @if($slot1DropNumber)
                        <span class="badge font-mono me-1 flex-shrink-0" style="background-color: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; font-size: 0.65rem; font-weight: 700; padding: 1px 4px;" title="Pozice propadu z Pavouka A [{{ $slot1DropNumber }}]">
                            [{{ $slot1DropNumber }}]
                        </span>
                        <span class="text-muted fst-italic text-small">
                            Poražený z A [{{ $slot1DropNumber }}]
                        </span>
                    @else
                        <span class="text-muted fst-italic text-small">
                            @if($match->is_reset_match)
                                Vítěz z větve B
                            @elseif($isThirdPlace)
                                Poražený ze Semifinále 1
                            @else
                                Čeká na soupeře
                            @endif
                        </span>
                    @endif
                @endif
            </div>
            @if($isBye)
                @if($match->winner_id === $match->player1_id)
                    <span class="score-badge bg-success text-white flex-shrink-0" style="font-size: 0.75rem;">
                        <i class="mdi mdi-check"></i>
                    </span>
                @else
                    <span class="score-badge bg-light text-muted border flex-shrink-0" style="font-size: 0.75rem;">
                        BYE
                    </span>
                @endif
            @else
                <span class="score-badge {{ ($match->winner_id && $match->winner_id === $match->player1_id) ? 'bg-success text-white fw-bold' : (($match->loser_id && $match->loser_id === $match->player1_id) ? 'bg-light text-muted border' : 'bg-light text-dark border') }} flex-shrink-0">
                    {{ $match->player1_legs }}
                </span>
            @endif
        </div>

        {{-- Hráč 2 --}}
        <div class="player-row {{ ($match->winner_id && $match->winner_id === $match->player2_id) ? 'winner' : (($match->loser_id && $match->loser_id === $match->player2_id) ? 'loser' : '') }}">
            <div class="d-flex align-items-center text-truncate me-2" style="min-width: 0; flex: 1 1 auto;">
                @if($match->player2)
                    @if($slot2DropNumber)
                        <span class="badge font-mono me-1 flex-shrink-0" style="background-color: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; font-size: 0.65rem; font-weight: 700; padding: 1px 4px;" title="Pozice propadu z Pavouka A [{{ $slot2DropNumber }}]">
                            [{{ $slot2DropNumber }}]
                        </span>
                    @endif
                    @if($match->winner_id && $match->winner_id === $match->player2_id)
                        <i class="mdi mdi-trophy text-success me-1 flex-shrink-0" style="font-size: 0.85rem;"></i>
                    @endif
                    <span class="text-truncate fw-bold {{ ($match->winner_id && $match->winner_id === $match->player2_id) ? 'text-success' : (($match->loser_id && $match->loser_id === $match->player2_id) ? 'text-muted' : 'text-dark') }}" style="max-width: 170px;" title="{{ $match->player2->name }}">
                        {{ $match->player2->name }}
                    </span>
                @elseif($isBye || $match->isSlotPermanentBye(2))
                    @if($slot2DropNumber)
                        <span class="badge font-mono me-1 flex-shrink-0" style="background-color: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; font-size: 0.65rem; font-weight: 700; padding: 1px 4px;" title="Pozice propadu z Pavouka A [{{ $slot2DropNumber }}]">
                            [{{ $slot2DropNumber }}]
                        </span>
                    @endif
                    <span class="text-info fst-italic text-small fw-bold">
                        <i class="mdi mdi-arrow-right-circle-outline me-1"></i> Volný los (BYE)
                    </span>
                @else
                    @if($slot2DropNumber)
                        <span class="badge font-mono me-1 flex-shrink-0" style="background-color: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; font-size: 0.65rem; font-weight: 700; padding: 1px 4px;" title="Pozice propadu z Pavouka A [{{ $slot2DropNumber }}]">
                            [{{ $slot2DropNumber }}]
                        </span>
                        <span class="text-muted fst-italic text-small">
                            Poražený z A [{{ $slot2DropNumber }}]
                        </span>
                    @else
                        <span class="text-muted fst-italic text-small">
                            @if($match->is_reset_match)
                                Hráč z větve A
                            @elseif($isThirdPlace)
                                Poražený ze Semifinále 2
                            @else
                                Čeká na soupeře
                            @endif
                        </span>
                    @endif
                @endif
            </div>
            @if($isBye)
                @if($match->winner_id === $match->player2_id)
                    <span class="score-badge bg-success text-white flex-shrink-0" style="font-size: 0.75rem;">
                        <i class="mdi mdi-check"></i>
                    </span>
                @else
                    <span class="score-badge bg-light text-muted border flex-shrink-0" style="font-size: 0.75rem;">
                        BYE
                    </span>
                @endif
            @else
                <span class="score-badge {{ ($match->winner_id && $match->winner_id === $match->player2_id) ? 'bg-success text-white fw-bold' : (($match->loser_id && $match->loser_id === $match->player2_id) ? 'bg-light text-muted border' : 'bg-light text-dark border') }} flex-shrink-0">
                    {{ $match->player2_legs }}
                </span>
            @endif
        </div>

        {{-- Tlačítko akce --}}
        <div class="d-grid mt-2">
            @if($isBye)
                <div class="badge bg-light {{ $match->winner_id ? 'text-primary' : 'text-muted' }} border py-2 text-center w-100" style="font-size: 0.75rem;">
                    @if($match->winner_id)
                        <i class="mdi mdi-arrow-right-circle text-primary me-1"></i> Volný los (Postup)
                    @else
                        <i class="mdi mdi-minus-circle-outline text-muted me-1"></i> Volný los (Neobsazeno)
                    @endif
                </div>
            @elseif($readOnly)
                @if($match->status === 'completed')
                    <div class="badge bg-light text-success border py-1 px-2 text-center w-100" style="font-size: 0.75rem;">
                        <i class="mdi mdi-check-circle-outline text-success me-1"></i> Odehráno
                    </div>
                @elseif($match->status === 'in_progress')
                    <div class="badge text-white py-1 px-2 text-center w-100" style="background-color: var(--brand-red, #c91a17); font-size: 0.75rem;">
                        <span class="spinner-grow spinner-grow-sm me-1" role="status" aria-hidden="true" style="width: 8px; height: 8px;"></span> Live zápas
                    </div>
                @elseif($isReady)
                    <div class="badge bg-light text-secondary border py-1 px-2 text-center w-100" style="font-size: 0.75rem;">
                        <i class="mdi mdi-play-circle-outline me-1"></i> Připraveno ke hře
                    </div>
                @elseif($isResetLocked)
                    <span class="text-muted text-center py-1 fst-italic" style="font-size: 0.75rem;">
                        Hraje se pouze v případě výhry hráče z B
                    </span>
                @else
                    <div class="badge bg-light text-muted border py-1 px-2 text-center w-100" style="font-size: 0.75rem;">
                        <i class="mdi mdi-clock-outline me-1"></i> Čeká na dohrání
                    </div>
                @endif
            @elseif($isReady)
                <button type="button" class="btn {{ $match->status === 'completed' ? 'btn-outline-primary' : ($match->status === 'in_progress' ? 'btn-warning text-dark fw-bold' : ($isGrandFinal ? 'btn-gradient-success' : ($isThirdPlace ? 'btn-gradient-warning text-dark' : 'btn-gradient-primary'))) }} btn-sm py-1 fs-7" data-bs-toggle="modal" data-bs-target="#scoreModal{{ $match->id }}">
                    @if($match->status === 'completed')
                        <i class="mdi mdi-pencil me-1"></i> Upravit výsledek
                    @elseif($match->status === 'in_progress')
                        <span class="spinner-grow spinner-grow-sm me-1" role="status" aria-hidden="true" style="width: 7px; height: 7px;"></span> Hraje se &bull; Zadat skóre
                    @else
                        <i class="mdi mdi-pencil me-1"></i> Zapsat výsledek
                    @endif
                </button>
            @elseif($isResetLocked)
                <span class="text-muted text-center py-1 fst-italic" style="font-size: 0.75rem;">
                    Hraje se pouze v případě výhry hráče z B
                </span>
            @else
                <button type="button" class="btn btn-light btn-sm py-1 text-muted fs-7" disabled>
                    Čeká na dohrání
                </button>
            @endif
        </div>
    @endif
</div>

{{-- MODAL PRO ZÁPIS SKÓRE A ZMĚNU STAVU ZÁPASU --}}
@if($isReady && !$readOnly)
<div class="modal fade" id="scoreModal{{ $match->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <form action="{{ route('matches.update', $match->id) }}" method="POST" class="bracket-score-form" data-match-id="{{ $match->id }}">
                @csrf
                @method('PUT')
                <div class="modal-header {{ $match->status === 'in_progress' ? 'bg-warning text-dark' : ($match->status === 'completed' ? 'bg-success text-white' : 'bg-gradient-primary text-white') }} py-2">
                    <h6 class="modal-title mb-0 fw-bold">
                        <i class="mdi mdi-bullseye me-1"></i> {{ $match->round_name }}
                    </h6>
                    <button type="button" class="btn-close {{ $match->status === 'in_progress' ? '' : 'btn-close-white' }}" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 text-center">
                    {{-- VOLBA STAVU ZÁPASU (PŘIPRAVUJE SE / HRAJE SE / DOKONČENO) --}}
                    <div class="mb-3 text-start">
                        <label class="form-label text-small fw-bold text-muted mb-1 d-block text-center">Stav zápasu</label>
                        <div class="btn-group w-100" role="group" aria-label="Stav zápasu">
                            <input type="radio" class="btn-check match-status-radio" name="status" id="modal-status-pending-{{ $match->id }}" value="pending" {{ in_array($match->status, ['pending', 'scheduled']) ? 'checked' : '' }} data-match-id="{{ $match->id }}">
                            <label class="btn btn-outline-secondary btn-sm py-1 px-1" for="modal-status-pending-{{ $match->id }}" style="font-size: 0.72rem;">
                                <i class="mdi mdi-clock-outline me-0.5"></i> Připravuje se
                            </label>

                            <input type="radio" class="btn-check match-status-radio" name="status" id="modal-status-in-progress-{{ $match->id }}" value="in_progress" {{ $match->status === 'in_progress' ? 'checked' : '' }} data-match-id="{{ $match->id }}">
                            <label class="btn btn-outline-warning text-dark btn-sm py-1 px-1" for="modal-status-in-progress-{{ $match->id }}" style="font-size: 0.72rem;">
                                <i class="mdi mdi-play-circle-outline me-0.5"></i> Hraje se
                            </label>

                            <input type="radio" class="btn-check match-status-radio" name="status" id="modal-status-completed-{{ $match->id }}" value="completed" {{ $match->status === 'completed' ? 'checked' : '' }} data-match-id="{{ $match->id }}">
                            <label class="btn btn-outline-success btn-sm py-1 px-1" for="modal-status-completed-{{ $match->id }}" style="font-size: 0.72rem;">
                                <i class="mdi mdi-check-circle-outline me-0.5"></i> Dokončeno
                            </label>
                        </div>
                    </div>

                    <p class="text-muted text-small mb-2">Vyhrané legy obou hráčů</p>

                    <div class="row align-items-center g-2 mb-2">
                        <div class="col-5">
                            <div class="fw-bold text-truncate text-small mb-1" title="{{ $match->player1->name }}">{{ $match->player1->name }}</div>
                            <span class="badge {{ $match->player1->gender === 'female' ? 'bg-info' : 'bg-primary' }} text-white text-small mb-2">{{ $match->player1->gender_label }}</span>
                            <input type="number" name="player1_legs" id="input-p1-legs-{{ $match->id }}" class="form-control form-control-lg text-center fw-bold fs-3 match-legs-input" min="0" max="{{ $tournament->best_of_legs }}" value="{{ $match->player1_legs ?? 0 }}" required autofocus data-match-id="{{ $match->id }}">
                        </div>

                        <div class="col-2 fs-2 fw-bold text-muted">
                            :
                        </div>

                        <div class="col-5">
                            <div class="fw-bold text-truncate text-small mb-1" title="{{ $match->player2->name }}">{{ $match->player2->name }}</div>
                            <span class="badge {{ $match->player2->gender === 'female' ? 'bg-info' : 'bg-primary' }} text-white text-small mb-2">{{ $match->player2->gender_label }}</span>
                            <input type="number" name="player2_legs" id="input-p2-legs-{{ $match->id }}" class="form-control form-control-lg text-center fw-bold fs-3 match-legs-input" min="0" max="{{ $tournament->best_of_legs }}" value="{{ $match->player2_legs ?? 0 }}" required data-match-id="{{ $match->id }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2 justify-content-between">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Zavřít</button>
                    <button type="submit" class="btn btn-gradient-primary btn-sm px-3">
                        <i class="mdi mdi-check me-1"></i> Uložit
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if(!$readOnly)
    @once
        @push('scripts')
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            // 1. Změna stavu zápasu přímo z dropdownu v hlavičce karty zápasu
            document.querySelectorAll('.set-bracket-match-status').forEach(item => {
                item.addEventListener('click', async function (e) {
                    e.preventDefault();
                    const matchId = this.dataset.matchId;
                    const newStatus = this.dataset.status;
                    const p1Input = document.getElementById('input-p1-legs-' + matchId);
                    const p2Input = document.getElementById('input-p2-legs-' + matchId);
                    const p1Legs = parseInt(p1Input ? p1Input.value : (this.dataset.p1Legs || '0'), 10);
                    const p2Legs = parseInt(p2Input ? p2Input.value : (this.dataset.p2Legs || '0'), 10);

                    // Pokud uživatel klikl na Dokončeno, ale není zadané platné vítězné skóre (0:0 nebo remíza)
                    if (newStatus === 'completed' && (p1Legs === p2Legs || (p1Legs === 0 && p2Legs === 0))) {
                        const modalEl = document.getElementById('scoreModal' + matchId);
                        if (modalEl) {
                            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                            const completedRadio = document.getElementById('modal-status-completed-' + matchId);
                            if (completedRadio) completedRadio.checked = true;
                            modal.show();
                            if (p1Input) setTimeout(() => p1Input.focus(), 300);
                            return;
                        }
                    }

                    const dropdownBtn = document.getElementById('matchStatusDropdown' + matchId);
                    const origHtml = dropdownBtn ? dropdownBtn.innerHTML : '';
                    if (dropdownBtn) {
                        dropdownBtn.innerHTML = '<span class="spinner-border spinner-border-sm" style="width: 10px; height: 10px;" role="status"></span>';
                        dropdownBtn.disabled = true;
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
                                status: newStatus
                            })
                        });

                        const data = await response.json();

                        if (response.ok && data.success) {
                            window.location.reload();
                        } else {
                            if (dropdownBtn) {
                                dropdownBtn.innerHTML = origHtml;
                                dropdownBtn.disabled = false;
                            }
                            alert(data.message || 'Chyba při změně stavu zápasu.');
                        }
                    } catch (err) {
                        console.error('Chyba změny stavu zápasu:', err);
                        if (dropdownBtn) {
                            dropdownBtn.innerHTML = origHtml;
                            dropdownBtn.disabled = false;
                        }
                        alert('Došlo k chybě při komunikaci se serverem.');
                    }
                });
            });

            // 2. Automatické přepnutí radio tlačítka na Dokončeno při zadání skóre (např. 2:0, 2:1)
            document.querySelectorAll('.match-legs-input').forEach(input => {
                input.addEventListener('input', function () {
                    const matchId = this.dataset.matchId;
                    const p1Input = document.getElementById('input-p1-legs-' + matchId);
                    const p2Input = document.getElementById('input-p2-legs-' + matchId);
                    if (!p1Input || !p2Input) return;

                    const p1 = parseInt(p1Input.value || '0', 10);
                    const p2 = parseInt(p2Input.value || '0', 10);
                    const completedRadio = document.getElementById('modal-status-completed-' + matchId);

                    // Jakmile uživatel zadá skóre (např. 2:0 nebo 2:1), automaticky přepneme stav z "Právě se hraje" i "Připravuje se" na "Dokončeno"
                    if (p1 > 0 || p2 > 0) {
                        if (completedRadio) {
                            completedRadio.checked = true;
                        }
                    }
                });
            });

            // 3. Validace odeslání modalu s výsledkem a automatické nastavení na Dokončeno
            document.querySelectorAll('.bracket-score-form').forEach(form => {
                form.addEventListener('submit', function (e) {
                    const matchId = this.dataset.matchId;
                    const p1Input = document.getElementById('input-p1-legs-' + matchId);
                    const p2Input = document.getElementById('input-p2-legs-' + matchId);
                    const p1 = parseInt(p1Input ? p1Input.value : '0', 10);
                    const p2 = parseInt(p2Input ? p2Input.value : '0', 10);
                    const completedRadio = document.getElementById('modal-status-completed-' + matchId);

                    // Pokud bylo zadáno skóre (legy > 0), automaticky zajistíme stav Dokončeno (completed)
                    if (p1 > 0 || p2 > 0) {
                        if (completedRadio) {
                            completedRadio.checked = true;
                        }
                    }

                    const statusRadio = form.querySelector('input[name="status"]:checked');
                    const status = statusRadio ? statusRadio.value : 'completed';

                    if (status === 'completed') {
                        if (p1 === 0 && p2 === 0) {
                            e.preventDefault();
                            alert('Pro dokončení vyřazovacího zápasu musíte zadat výsledek (jeden z hráčů musí zvítězit).');
                            if (p1Input) p1Input.focus();
                            return false;
                        }
                        if (p1 === p2) {
                            e.preventDefault();
                            alert('Vyřazovací zápas nemůže skončit remízou. Jeden z hráčů musí zvítězit.');
                            if (p1Input) p1Input.focus();
                            return false;
                        }
                    }
                });
            });
        });
        </script>
        @endpush
    @endonce
@endif
