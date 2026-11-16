<?php

namespace App\Services;

use App\Models\GameMatch;
use App\Models\Player;
use App\Models\Tournament;
use App\Models\TournamentGroup;
use Illuminate\Support\Facades\DB;

class PlayoffService
{
    public function __construct(
        protected TournamentService $tournamentService
    ) {}

    /**
     * Generate an empty or auto-seeded FREE Elimination playoff bracket for a groups tournament.
     * Uses the existing FREE Oneway or FREE Double bracket logic, then marks tournament
     * as having a playoff generated and sets format fields accordingly.
     *
     * @param  Tournament $tournament       The groups tournament.
     * @param  int        $bracketSize      Number of playoff slots (4, 8, 16, 32).
     * @param  string     $bracketType      'single' or 'double'
     * @param  bool       $autoSeed         Whether to automatically seed advancing players fairly with cross-group pairings.
     * @param  int|null   $advancingPerGroup Number of advancing players per group (null = auto from bracket size).
     * @param  bool       $finalizeSeeding  Whether to immediately finalize seeding and evaluate BYEs.
     * @return void
     * @throws \InvalidArgumentException
     */
    public function generatePlayoff(
        Tournament $tournament, 
        int $bracketSize, 
        string $bracketType, 
        bool $autoSeed = false, 
        ?int $advancingPerGroup = null,
        bool $finalizeSeeding = false,
        string $seedingMethod = 'fair'
    ): void
    {
        if ($tournament->format !== 'groups') {
            throw new \InvalidArgumentException('Playoff lze vygenerovat pouze pro skupinové turnaje.');
        }

        if (!in_array($bracketType, ['single', 'double'])) {
            throw new \InvalidArgumentException('Typ pavouka musí být "single" nebo "double".');
        }

        if (!in_array($bracketSize, [4, 8, 16, 32])) {
            throw new \InvalidArgumentException('Velikost pavouka musí být 4, 8, 16 nebo 32.');
        }

        if ($tournament->playoff_generated) {
            throw new \InvalidArgumentException('Playoff pro tento turnaj byl již vygenerován. Nelze vygenerovat znovu.');
        }

        // Check all group matches are completed before generating playoff
        $totalGroupMatches = $tournament->groupMatches()->count();
        $completedGroupMatches = $tournament->groupMatches()->where('status', 'completed')->count();
        if ($totalGroupMatches === 0 || $completedGroupMatches < $totalGroupMatches) {
            throw new \InvalidArgumentException('Všechny zápasy skupinové fáze musí být odehrány před vygenerováním pavouka.');
        }

        DB::transaction(function () use ($tournament, $bracketSize, $bracketType, $autoSeed, $advancingPerGroup, $finalizeSeeding, $seedingMethod) {
            // Recalculate standings for each group so seeds and stats are fresh in DB
            foreach ($tournament->groups as $group) {
                $group->recalculateStandings();
            }

            // Store playoff metadata before generating bracket
            // bracket_size is for the playoff (FREE elimination uses it)
            $tournament->update([
                'playoff_bracket_size' => $bracketSize,
                'playoff_generated' => true,
                'is_seeding_finalized' => false, // playoff seeding not yet finalized
                'status' => 'in_progress', // group phase finished, now entering playoff
            ]);

            // Reload tournament to have updated values
            $tournament->refresh();

            // Generate bracket skeleton using existing TournamentService methods.
            // These methods update bracket_size on the tournament, so we temporarily
            // use bracket_size for playoff.
            $tournament->bracket_size = $bracketSize;

            if ($bracketType === 'double') {
                $this->tournamentService->generateFreeDoubleBracket($tournament, $bracketSize);
                $tournament->update([
                    'tournament_type' => 'groups_double_elimination',
                    'playoff_type' => 'double_elimination',
                ]);
            } else {
                $this->tournamentService->generateFreeOnewayBracket($tournament, $bracketSize);
                $tournament->update([
                    'tournament_type' => 'groups_single_elimination',
                    'playoff_type' => 'single_elimination',
                ]);
            }

            // The generateFree* methods set is_seeding_finalized = false and status = 'in_progress'
            // which is exactly what we want. Also they set bracket_size.
            // Restore playoff_generated flag in case the generate methods didn't modify it
            $tournament->update([
                'playoff_generated' => true,
                'playoff_bracket_size' => $bracketSize,
            ]);

            // Automatické nasazení postupujících (spravedlivé nebo náhodné)
            if ($autoSeed) {
                $this->autoSeedPlayoff($tournament, $bracketSize, $advancingPerGroup, $seedingMethod);
                if ($finalizeSeeding) {
                    $this->finalizePlayoffSeeding($tournament);
                }
            }
        });
    }

    /**
     * Automatické nasazení postupujících ze skupin do pavouka (Seeding):
     * 1. Načte postupující hráče podle finálního pořadí ve skupinách (1., 2., 3. místo...).
     * 2. Metoda 'fair': Kříží skupiny: 1. ze skupiny A hraje proti 2. ze skupiny B (nikdy hráči ze stejné skupiny v 1. kole).
     *    Při neúplném obsazení bracketu získávají volné losy (BYE) prioritně nejlépe umístění hráči (1. místa ze skupin).
     * 3. Metoda 'random': Náhodně rozlosuje postupující do pozic v pavouku.
     *
     * @param Tournament $tournament
     * @param int|null $bracketSize
     * @param int|null $advancingPerGroup
     * @param string $method 'fair'|'random'
     * @return array
     */
    public function autoSeedPlayoff(
        Tournament $tournament, 
        ?int $bracketSize = null, 
        ?int $advancingPerGroup = null,
        string $method = 'fair'
    ): array
    {
        if (!$tournament->playoff_generated) {
            throw new \InvalidArgumentException('Tento turnaj nemá vygenerovaný playoff pavouk.');
        }

        if ($tournament->is_seeding_finalized) {
            throw new \InvalidArgumentException('Nasazení v tomto turnaji již bylo uzavřeno a nelze jej měnit.');
        }

        // 1. Získáme Round 1 zápasy winners pavouka
        $r1Matches = $tournament->matches()
            ->where('bracket_type', 'winners')
            ->where('round', 1)
            ->whereNull('tournament_group_id')
            ->orderBy('match_number')
            ->get();

        $K = $r1Matches->count();
        if ($K === 0) {
            return $this->getPlayoffSeedingStatus($tournament);
        }

        $bracketSize = $bracketSize ?: ($K * 2);

        // 2. Skupiny seřazené abecedně
        $groups = $tournament->groups->sortBy('name')->values();
        $groupCount = $groups->count();
        if ($groupCount === 0) {
            return $this->getPlayoffSeedingStatus($tournament);
        }

        // 3. Počet postupujících na skupinu
        if (!$advancingPerGroup || $advancingPerGroup <= 0) {
            $advancingPerGroup = max(1, (int) floor($bracketSize / $groupCount));
        }

        // 4. Standings pro každou skupinu
        $advancingByGroup = [];
        foreach ($groups as $gIdx => $group) {
            $group->recalculateStandings();
            $standings = $group->getStandings()->sortBy('rank')->values();
            $advancingByGroup[$gIdx] = $standings->take($advancingPerGroup)->values()->all();
        }

        $totalAdvancing = 0;
        foreach ($advancingByGroup as $gIdx => $players) {
            $totalAdvancing += count($players);
        }

        $totalSlots = $K * 2;
        $totalByes = max(0, $totalSlots - $totalAdvancing);

        $matchAssignments = [];
        for ($m = 0; $m < $K; $m++) {
            $matchAssignments[$m] = ['p1' => null, 'p2' => null, 'g1' => null, 'g2' => null];
        }

        $seedOrder = $this->getBalancedMatchOrder($K);

        if ($method === 'random') {
            // Náhodné rozlosování: shromáždíme všechny postupující hráče a náhodně je promícháme
            $allPlayers = [];
            foreach ($advancingByGroup as $gIdx => $players) {
                foreach ($players as $p) {
                    $allPlayers[] = [
                        'player_id' => $p['player_id'],
                        'group_idx' => $gIdx,
                    ];
                }
            }
            shuffle($allPlayers);

            // Nejdříve zaplníme Slot 1 u všech zápasů
            $pIdx = 0;
            for ($m = 0; $m < $K && $pIdx < count($allPlayers); $m++) {
                $matchAssignments[$m]['p1'] = $allPlayers[$pIdx]['player_id'];
                $matchAssignments[$m]['g1'] = $allPlayers[$pIdx]['group_idx'];
                $pIdx++;
            }
            // Poté zaplníme Slot 2 u zápasů, dokud máme hráče
            for ($m = 0; $m < $K && $pIdx < count($allPlayers); $m++) {
                $matchAssignments[$m]['p2'] = $allPlayers[$pIdx]['player_id'];
                $matchAssignments[$m]['g2'] = $allPlayers[$pIdx]['group_idx'];
                $pIdx++;
            }
        } elseif ($groupCount === 2) {
            $advA = $advancingByGroup[0] ?? [];
            $advB = $advancingByGroup[1] ?? [];
            $halfK = (int) ceil($K / 2);

            if (isset($advA[0])) {
                $matchAssignments[0]['p1'] = $advA[0]['player_id'];
                $matchAssignments[0]['g1'] = 0;
            }
            if (isset($advB[0])) {
                $matchAssignments[$halfK]['p1'] = $advB[0]['player_id'];
                $matchAssignments[$halfK]['g1'] = 1;
            }

            $byesRemaining = $totalByes;
            if ($byesRemaining > 0 && isset($advA[0])) {
                $matchAssignments[0]['p2'] = null;
                $byesRemaining--;
            }
            if ($byesRemaining > 0 && isset($advB[0])) {
                $matchAssignments[$halfK]['p2'] = null;
                $byesRemaining--;
            }

            if ($K == 2) {
                if (isset($advB[1]) && is_null($matchAssignments[0]['p2']) && $totalByes == 0) {
                    $matchAssignments[0]['p2'] = $advB[1]['player_id'];
                    $matchAssignments[0]['g2'] = 1;
                }
                if (isset($advA[1]) && is_null($matchAssignments[1]['p2']) && $totalByes == 0) {
                    $matchAssignments[1]['p2'] = $advA[1]['player_id'];
                    $matchAssignments[1]['g2'] = 0;
                }
            } elseif ($K == 4) {
                if ($totalByes >= 2) {
                    if (isset($advA[2]) && isset($advB[1])) {
                        $matchAssignments[1]['p1'] = $advA[2]['player_id'];
                        $matchAssignments[1]['g1'] = 0;
                        $matchAssignments[1]['p2'] = $advB[1]['player_id'];
                        $matchAssignments[1]['g2'] = 1;
                    } elseif (isset($advB[1])) {
                        $matchAssignments[1]['p1'] = $advB[1]['player_id'];
                        $matchAssignments[1]['g1'] = 1;
                    }

                    if (isset($advA[1]) && isset($advB[2])) {
                        $matchAssignments[3]['p1'] = $advA[1]['player_id'];
                        $matchAssignments[3]['g1'] = 0;
                        $matchAssignments[3]['p2'] = $advB[2]['player_id'];
                        $matchAssignments[3]['g2'] = 1;
                    } elseif (isset($advA[1])) {
                        $matchAssignments[3]['p1'] = $advA[1]['player_id'];
                        $matchAssignments[3]['g1'] = 0;
                    }
                } else {
                    if (isset($advB[3])) { $matchAssignments[0]['p2'] = $advB[3]['player_id']; $matchAssignments[0]['g2'] = 1; }
                    if (isset($advA[2])) { $matchAssignments[1]['p1'] = $advA[2]['player_id']; $matchAssignments[1]['g1'] = 0; }
                    if (isset($advB[1])) { $matchAssignments[1]['p2'] = $advB[1]['player_id']; $matchAssignments[1]['g2'] = 1; }
                    if (isset($advA[3])) { $matchAssignments[2]['p2'] = $advA[3]['player_id']; $matchAssignments[2]['g2'] = 0; }
                    if (isset($advB[2])) { $matchAssignments[3]['p1'] = $advB[2]['player_id']; $matchAssignments[3]['g1'] = 1; }
                    if (isset($advA[1])) { $matchAssignments[3]['p2'] = $advA[1]['player_id']; $matchAssignments[3]['g2'] = 0; }
                }
            } else {
                $this->assignGeneralGroups($matchAssignments, $advancingByGroup, $groupCount, $K, $totalByes, $seedOrder);
            }
        } elseif ($groupCount === 4 && $K == 4) {
            $advA = $advancingByGroup[0] ?? [];
            $advB = $advancingByGroup[1] ?? [];
            $advC = $advancingByGroup[2] ?? [];
            $advD = $advancingByGroup[3] ?? [];

            if (isset($advA[0])) { $matchAssignments[0]['p1'] = $advA[0]['player_id']; $matchAssignments[0]['g1'] = 0; }
            if (isset($advC[0])) { $matchAssignments[1]['p1'] = $advC[0]['player_id']; $matchAssignments[1]['g1'] = 2; }
            if (isset($advB[0])) { $matchAssignments[2]['p1'] = $advB[0]['player_id']; $matchAssignments[2]['g1'] = 1; }
            if (isset($advD[0])) { $matchAssignments[3]['p1'] = $advD[0]['player_id']; $matchAssignments[3]['g1'] = 3; }

            if ($totalByes >= 4) {
                $matchAssignments[0]['p2'] = null;
                $matchAssignments[1]['p2'] = null;
                $matchAssignments[2]['p2'] = null;
                $matchAssignments[3]['p2'] = null;
            } else {
                if (isset($advB[1])) { $matchAssignments[0]['p2'] = $advB[1]['player_id']; $matchAssignments[0]['g2'] = 1; }
                if (isset($advD[1])) { $matchAssignments[1]['p2'] = $advD[1]['player_id']; $matchAssignments[1]['g2'] = 3; }
                if (isset($advA[1])) { $matchAssignments[2]['p2'] = $advA[1]['player_id']; $matchAssignments[2]['g2'] = 0; }
                if (isset($advC[1])) { $matchAssignments[3]['p2'] = $advC[1]['player_id']; $matchAssignments[3]['g2'] = 2; }
            }
        } else {
            $this->assignGeneralGroups($matchAssignments, $advancingByGroup, $groupCount, $K, $totalByes, $seedOrder);
        }

        $assignedIds = [];
        foreach ($r1Matches as $mIdx => $match) {
            $p1 = $matchAssignments[$mIdx]['p1'] ?? null;
            $p2 = $matchAssignments[$mIdx]['p2'] ?? null;

            $match->player1_id = $p1;
            $match->player2_id = $p2;
            $match->save();

            if ($p1) $assignedIds[] = $p1;
            if ($p2) $assignedIds[] = $p2;
        }

        if (!empty($assignedIds)) {
            $tournament->players()->syncWithoutDetaching($assignedIds);
        }

        return $this->getPlayoffSeedingStatus($tournament);
    }

    /**
     * Obecné spravedlivé nasazení pro libovolný počet skupin a velikost pavouka.
     */
    protected function assignGeneralGroups(array &$matchAssignments, array $advancingByGroup, int $groupCount, int $K, int $totalByes, array $seedOrder): void
    {
        $firstPlaces = [];
        foreach ($advancingByGroup as $gIdx => $players) {
            if (isset($players[0])) {
                $firstPlaces[] = [
                    'group_idx' => $gIdx,
                    'player_id' => $players[0]['player_id'],
                    'points' => $players[0]['points'] ?? 0,
                    'legs_diff' => $players[0]['legs_diff'] ?? 0,
                ];
            }
        }
        usort($firstPlaces, function ($a, $b) {
            if ($a['points'] !== $b['points']) return $b['points'] <=> $a['points'];
            return $b['legs_diff'] <=> $a['legs_diff'];
        });

        $byesLeft = $totalByes;
        foreach ($firstPlaces as $idx => $fp) {
            if ($idx >= $K) break;
            $mIdx = $seedOrder[$idx % count($seedOrder)];
            $matchAssignments[$mIdx]['p1'] = $fp['player_id'];
            $matchAssignments[$mIdx]['g1'] = $fp['group_idx'];

            if ($byesLeft > 0) {
                $matchAssignments[$mIdx]['p2'] = null;
                $byesLeft--;
            }
        }

        $remainingPlayers = [];
        foreach ($advancingByGroup as $gIdx => $players) {
            for ($r = 1; $r < count($players); $r++) {
                $remainingPlayers[] = [
                    'group_idx' => $gIdx,
                    'player_id' => $players[$r]['player_id'],
                    'rank' => $r + 1,
                    'points' => $players[$r]['points'] ?? 0,
                    'legs_diff' => $players[$r]['legs_diff'] ?? 0,
                ];
            }
        }

        usort($remainingPlayers, function ($a, $b) {
            if ($a['rank'] !== $b['rank']) return $a['rank'] <=> $b['rank'];
            if ($a['points'] !== $b['points']) return $b['points'] <=> $a['points'];
            return $b['legs_diff'] <=> $a['legs_diff'];
        });

        foreach ($matchAssignments as $mIdx => &$m) {
            if ($m['p1'] && is_null($m['p2']) && $byesLeft == 0) {
                $foundIdx = null;
                foreach ($remainingPlayers as $pIdx => $p) {
                    if ($p['group_idx'] !== $m['g1']) {
                        $foundIdx = $pIdx;
                        break;
                    }
                }
                if ($foundIdx !== null) {
                    $m['p2'] = $remainingPlayers[$foundIdx]['player_id'];
                    $m['g2'] = $remainingPlayers[$foundIdx]['group_idx'];
                    array_splice($remainingPlayers, $foundIdx, 1);
                }
            }
        }
        unset($m);

        foreach ($matchAssignments as $mIdx => &$m) {
            if (is_null($m['p1']) && !empty($remainingPlayers)) {
                $p = array_shift($remainingPlayers);
                $m['p1'] = $p['player_id'];
                $m['g1'] = $p['group_idx'];

                if ($byesLeft > 0) {
                    $m['p2'] = null;
                    $byesLeft--;
                } elseif (!empty($remainingPlayers)) {
                    $foundIdx = null;
                    foreach ($remainingPlayers as $pIdx => $rp) {
                        if ($rp['group_idx'] !== $m['g1']) {
                            $foundIdx = $pIdx;
                            break;
                        }
                    }
                    if ($foundIdx !== null) {
                        $m['p2'] = $remainingPlayers[$foundIdx]['player_id'];
                        $m['g2'] = $remainingPlayers[$foundIdx]['group_idx'];
                        array_splice($remainingPlayers, $foundIdx, 1);
                    } else {
                        $rp = array_shift($remainingPlayers);
                        $m['p2'] = $rp['player_id'];
                        $m['g2'] = $rp['group_idx'];
                    }
                }
            }
        }
        unset($m);
    }

    /**
     * Vrátí vyvážené pořadí zápasů pro rovnoměrné rozdělení nasazených hráčů do větví pavouka.
     */
    public function getBalancedMatchOrder(int $K): array
    {
        if ($K <= 1) return [0];
        if ($K === 2) return [0, 1];
        if ($K === 4) return [0, 2, 1, 3];
        if ($K === 8) return [0, 4, 2, 6, 1, 5, 3, 7];
        if ($K === 16) return [0, 8, 4, 12, 2, 10, 6, 14, 1, 9, 5, 13, 3, 11, 7, 15];

        $order = [0];
        while (count($order) < $K) {
            $next = [];
            $curLen = count($order);
            foreach ($order as $v) {
                $next[] = $v;
                $next[] = $v + $curLen;
            }
            $order = $next;
        }
        return array_slice($order, 0, $K);
    }

    /**
     * Get the playoff bracket size options and the suggested advancing players
     * based on current group standings.
     *
     * @param  Tournament $tournament
     * @return array{
     *     total_groups: int,
     *     advancing_count_suggestions: int[],
     *     group_standings: array
     * }
     */
    public function getPlayoffSetupData(Tournament $tournament): array
    {
        $tournament->loadMissing(['groups.players', 'groups.matches.player1', 'groups.matches.player2', 'groups.matches.winner']);

        $totalGroups = $tournament->groups->count();

        // Get standings from each group (recalculated and strictly sorted by tie-breakers/rank)
        $groupStandings = [];
        $sortedGroups = $tournament->groups->sortBy('name');
        foreach ($sortedGroups as $group) {
            $group->recalculateStandings();
            $standings = $group->getStandings()->sortBy('rank');

            $groupStandings[] = [
                'group_id' => $group->id,
                'group_name' => $group->name,
                'players' => $standings->map(function ($item) {
                    return [
                        'id' => (int) $item['player_id'],
                        'name' => $item['name'],
                        'rank' => (int) $item['rank'],
                        'points' => (int) ($item['points'] ?? 0),
                        'matches_played' => (int) ($item['matches_played'] ?? 0),
                        'wins' => (int) ($item['matches_won'] ?? 0),
                        'draws' => (int) ($item['matches_drawn'] ?? 0),
                        'losses' => (int) ($item['matches_lost'] ?? 0),
                        'legs_won' => (int) ($item['legs_won'] ?? 0),
                        'legs_lost' => (int) ($item['legs_lost'] ?? 0),
                        'legs_diff' => (int) ($item['legs_diff'] ?? 0),
                    ];
                })->values()->all(),
            ];
        }

        // Suggest bracket sizes based on group count
        $validBracketSizes = [];
        foreach ([4, 8, 16, 32] as $size) {
            $validBracketSizes[] = $size;
        }

        return [
            'total_groups' => $totalGroups,
            'bracket_size_options' => $validBracketSizes,
            'group_standings' => $groupStandings,
        ];
    }

    /**
     * Assign a player to a Round 1 playoff slot.
     * This delegates to TournamentService::assignSlot but relaxes the format check
     * to also allow groups tournaments that have a playoff generated.
     *
     * @param  Tournament   $tournament
     * @param  int          $matchId
     * @param  int          $slot
     * @param  int|null     $playerId
     * @return array
     */
    public function assignPlayoffSlot(Tournament $tournament, int $matchId, int $slot, ?int $playerId): array
    {
        if (!$tournament->playoff_generated) {
            throw new \InvalidArgumentException('Tento turnaj nemá vygenerovaný playoff pavouk.');
        }

        if ($tournament->is_seeding_finalized) {
            throw new \InvalidArgumentException('Nasazení v tomto turnaji již bylo uzavřeno a nelze jej měnit.');
        }

        if (!in_array($slot, [1, 2])) {
            throw new \InvalidArgumentException('Číslo slotu musí být 1 nebo 2.');
        }

        // Find only playoff matches (bracket_type = winners, round = 1, no group_id)
        $match = $tournament->matches()
            ->where('id', $matchId)
            ->where('bracket_type', 'winners')
            ->where('round', 1)
            ->whereNull('tournament_group_id')
            ->firstOrFail();

        if ($playerId) {
            $player = Player::find($playerId);
            if (!$player) {
                throw new \InvalidArgumentException('Hráč nebyl nalezen.');
            }

            // Check that this player is not already assigned to another playoff slot
            $alreadyAssigned = $tournament->matches()
                ->where('bracket_type', 'winners')
                ->where('round', 1)
                ->whereNull('tournament_group_id')
                ->where(function ($q) use ($playerId) {
                    $q->where('player1_id', $playerId)->orWhere('player2_id', $playerId);
                })
                ->where('id', '!=', $matchId)
                ->exists();

            if ($alreadyAssigned) {
                throw new \InvalidArgumentException("Hráč {$player->name} je již v pavouku nasazen.");
            }

            if ($slot === 1) {
                $match->player1_id = $playerId;
            } else {
                $match->player2_id = $playerId;
            }
        } else {
            if ($slot === 1) {
                $match->player1_id = null;
            } else {
                $match->player2_id = null;
            }
        }

        $match->save();

        return $this->getPlayoffSeedingStatus($tournament);
    }

    /**
     * Get the current seeding status for playoff bracket slots.
     *
     * @param  Tournament $tournament
     * @return array
     */
    public function getPlayoffSeedingStatus(Tournament $tournament): array
    {
        $size = $tournament->playoff_bracket_size ?: ($tournament->bracket_size ?: 8);

        $r1Matches = $tournament->matches()
            ->where('bracket_type', 'winners')
            ->where('round', 1)
            ->whereNull('tournament_group_id')
            ->orderBy('match_number')
            ->get();

        $assignedPlayerIds = [];
        $emptyMatchesCount = 0;

        foreach ($r1Matches as $m) {
            if ($m->player1_id) $assignedPlayerIds[] = $m->player1_id;
            if ($m->player2_id) $assignedPlayerIds[] = $m->player2_id;
            if (!$m->player1_id && !$m->player2_id) {
                $emptyMatchesCount++;
            }
        }

        $assignedCount = count($assignedPlayerIds);
        // Neomezený pavouk s volnými losy: stačí alespoň 1 hráč v pavouku, neobsazená místa automaticky tvoří BYE
        $canFinalize = $assignedCount >= 1;

        $errors = [];
        if (!$canFinalize) {
            $errors[] = "V pavouku musí být nasazen alespoň jeden hráč.";
        }

        return [
            'bracket_size' => $size,
            'min_players' => 1,
            'assigned_count' => $assignedCount,
            'assigned_player_ids' => $assignedPlayerIds,
            'empty_matches_count' => $emptyMatchesCount,
            'can_finalize' => $canFinalize,
            'errors' => $errors,
        ];
    }

    /**
     * Finalize playoff seeding: evaluate BYEs, lock slots, advance winners to next rounds.
     *
     * @param  Tournament $tournament
     * @return array
     */
    public function finalizePlayoffSeeding(Tournament $tournament): array
    {
        if (!$tournament->playoff_generated) {
            throw new \InvalidArgumentException('Playoff nebyl vygenerován.');
        }

        if ($tournament->is_seeding_finalized) {
            return ['success' => true, 'message' => 'Nasazení do pavouka již bylo dříve uzavřeno.'];
        }

        $status = $this->getPlayoffSeedingStatus($tournament);
        if (!$status['can_finalize']) {
            throw new \InvalidArgumentException(implode(' ', $status['errors']));
        }

        $r1Matches = $tournament->matches()
            ->where('bracket_type', 'winners')
            ->where('round', 1)
            ->whereNull('tournament_group_id')
            ->orderBy('match_number')
            ->get();

        foreach ($r1Matches as $match) {
            $p1 = $match->player1_id;
            $p2 = $match->player2_id;

            if ($p1 && !$p2) {
                // BYE: Player 1 wins automatically
                $match->update([
                    'is_bye' => true,
                    'status' => 'completed',
                    'winner_id' => $p1,
                    'loser_id' => null,
                    'player1_legs' => 0,
                    'player2_legs' => 0,
                ]);

                $match->advanceParticipants();
            } elseif (!$p1 && $p2) {
                // BYE: Player 2 wins automatically
                $match->update([
                    'is_bye' => true,
                    'status' => 'completed',
                    'winner_id' => $p2,
                    'loser_id' => null,
                    'player1_legs' => 0,
                    'player2_legs' => 0,
                ]);

                $match->advanceParticipants();
            } elseif (!$p1 && !$p2) {
                // Zcela prázdný zápas -> volný los bez vítěze
                $match->update([
                    'is_bye' => true,
                    'status' => 'completed',
                    'winner_id' => null,
                    'loser_id' => null,
                    'player1_legs' => 0,
                    'player2_legs' => 0,
                ]);
            } else {
                // Real match
                $match->update([
                    'is_bye' => false,
                    'status' => 'scheduled',
                ]);
            }
        }

        $tournament->update([
            'is_seeding_finalized' => true,
            'status' => 'in_progress',
        ]);

        // Kaskádovité vyhodnocení BYE pro všechny downstream zápasy
        for ($iter = 0; $iter < 5; $iter++) {
            $changed = false;
            $matches = $tournament->matches()->where('status', '!=', 'completed')->get();
            foreach ($matches as $m) {
                $prevStatus = $m->status;
                $m->checkAndAdvanceBye();
                if ($m->refresh()->status !== $prevStatus) {
                    $changed = true;
                }
            }
            if (!$changed) {
                break;
            }
        }

        return [
            'success' => true,
            'message' => 'Nasazení do pavouka bylo uzavřeno. Playoff je připraven ke hře!',
        ];

        return [
            'success' => true,
            'message' => 'Nasazení do pavouka bylo uzavřeno. Playoff je připraven ke hře!',
        ];
    }
}
