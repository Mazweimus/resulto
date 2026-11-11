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
     * Generate an empty FREE Elimination playoff bracket for a groups tournament.
     * Uses the existing FREE Oneway or FREE Double bracket logic, then marks tournament
     * as having a playoff generated and sets format fields accordingly.
     *
     * @param  Tournament $tournament       The groups tournament.
     * @param  int        $bracketSize      Number of playoff slots (4, 8, 16, 32).
     * @param  string     $bracketType      'single' or 'double'
     * @return void
     * @throws \InvalidArgumentException
     */
    public function generatePlayoff(Tournament $tournament, int $bracketSize, string $bracketType): void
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

        DB::transaction(function () use ($tournament, $bracketSize, $bracketType) {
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
        });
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
        $minPlayers = (int) ($size / 2) + 1;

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
        $hasEnoughPlayers = $assignedCount >= $minPlayers;
        $hasNoEmptyMatches = $emptyMatchesCount === 0;
        $canFinalize = $hasEnoughPlayers && $hasNoEmptyMatches;

        $errors = [];
        if (!$hasEnoughPlayers) {
            $errors[] = "V {$size}členném pavouku musí být nasazeno alespoň {$minPlayers} hráčů (aktuálně {$assignedCount}).";
        }
        if (!$hasNoEmptyMatches) {
            $errors[] = "Žádný zápas 1. kola nesmí mít oba sloty prázdné (aktuálně {$emptyMatchesCount} zcela prázdných zápasů).";
        }

        return [
            'bracket_size' => $size,
            'min_players' => $minPlayers,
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

                if ($match->next_match_id) {
                    $next = GameMatch::find($match->next_match_id);
                    if ($next) {
                        if ($match->next_match_slot === 1) $next->player1_id = $p1;
                        else $next->player2_id = $p1;
                        $next->save();
                    }
                }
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

                if ($match->next_match_id) {
                    $next = GameMatch::find($match->next_match_id);
                    if ($next) {
                        if ($match->next_match_slot === 1) $next->player1_id = $p2;
                        else $next->player2_id = $p2;
                        $next->save();
                    }
                }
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

        // Cascade BYE resolution through downstream matches
        $tournament->matches()->get()->each(function (GameMatch $match) {
            $match->checkAndAdvanceBye();
        });

        return [
            'success' => true,
            'message' => 'Nasazení do pavouka bylo uzavřeno. Playoff je připraven ke hře!',
        ];
    }
}
