<?php

namespace App\Http\Controllers;

use App\Http\Requests\DrawGroupsRequest;
use App\Http\Requests\StoreGroupTournamentRequest;
use App\Models\Player;
use App\Models\Tournament;
use App\Services\PlayoffService;
use App\Services\TournamentGroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TournamentGroupController extends Controller
{
    public function __construct(
        protected TournamentGroupService $groupService,
        protected PlayoffService $playoffService
    ) {}

    /**
     * Show the wizard for creating a tournament with groups.
     */
    public function create(): View
    {
        $players = Player::orderBy('name')->get()->map(function ($player) {
            return [
                'id' => $player->id,
                'name' => $player->name,
                'gender' => $player->gender,
                'gender_label' => $player->gender_label,
                'matches_count' => $player->matches_count,
                'wins_count' => $player->wins_count,
            ];
        });

        return view('tournaments.groups.create', compact('players'));
    }

    /**
     * Randomly draw players into groups (AJAX / API endpoint).
     */
    public function draw(DrawGroupsRequest $request): JsonResponse
    {
        try {
            $playerIds = $request->input('player_ids', []);
            $groupsCount = (int) $request->input('groups_count', 2);

            $groups = $this->groupService->generateGroups($playerIds, $groupsCount, true);

            return response()->json([
                'success' => true,
                'message' => "Hráči byli úspěšně rozlosováni do {$groupsCount} skupin.",
                'groups_count' => $groupsCount,
                'total_players' => count($playerIds),
                'groups' => $groups,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Store tournament and its confirmed group configuration.
     */
    public function store(StoreGroupTournamentRequest $request): JsonResponse|RedirectResponse
    {
        try {
            $validated = $request->validated();

            $tournamentDate = $validated['date'] ?? now()->toDateString();
            $seasonYear = $request->filled('season_year')
                ? (int) $request->input('season_year')
                : (!empty($tournamentDate) ? (int) date('Y', strtotime($tournamentDate)) : (int) date('Y'));
            $countsForRanking = $request->has('counts_for_ranking')
                ? $request->boolean('counts_for_ranking')
                : true;

            $tournamentType = $validated['tournament_type'] ?? 'groups_only';
            $playoffType = match ($tournamentType) {
                'groups_single_elimination' => 'single_elimination',
                'groups_double_elimination' => 'double_elimination',
                default => ($validated['playoff_type'] ?? 'none'),
            };

            $tournament = Tournament::create([
                'name' => $validated['name'],
                'date' => $tournamentDate,
                'status' => 'ongoing',
                'game_mode' => $validated['game_mode'] ?? '501',
                'checkout_mode' => $validated['checkout_mode'] ?? 'double_out',
                'format' => 'groups',
                'tournament_type' => $tournamentType,
                'playoff_type' => $playoffType,
                'best_of_legs' => $validated['best_of_legs'] ?? 3,
                'counts_for_ranking' => $countsForRanking,
                'season_year' => $seasonYear,
            ]);

            // Save groups and generate round-robin matches
            $this->groupService->saveTournamentWithGroups($tournament, $validated['groups'], true);

            $message = "Turnaj \"{$tournament->name}\" byl úspěšně vytvořen a zápasy v základních skupinách byly rozlosovány!";

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'redirect_url' => route('tournaments.groups.show', $tournament->id),
                    'tournament_id' => $tournament->id,
                ]);
            }

            return redirect()->route('tournaments.groups.show', $tournament->id)
                ->with('success', $message);
        } catch (\InvalidArgumentException $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Display the tournament groups and their matches/tables.
     */
    public function show(Tournament $tournament): View
    {
        $tournament->load([
            'groups.players',
            'groups.matches.player1',
            'groups.matches.player2',
            'groups.matches.winner',
            'players',
        ]);

        $matchesGenerated = false;
        foreach ($tournament->groups as $group) {
            if ($group->matches->isEmpty() && $group->players->count() >= 2) {
                $group->generateRoundRobinMatches($tournament->best_of_legs ?? 3);
                $matchesGenerated = true;
            }
            // Vždy přepočítáme pořadí skupiny a tie-breakery pro aktuální zobrazení
            $group->recalculateStandings();
        }

        // Znovu načteme skupiny i relace, aby pivot data i pořadí byly zaručeně čerstvé
        $tournament->load([
            'groups.players',
            'groups.matches.player1',
            'groups.matches.player2',
            'groups.matches.winner',
        ]);

        $totalMatches = $tournament->groupMatches()->count();
        $completedMatches = $tournament->groupMatches()->where('status', 'completed')->count();
        $isAllCompleted = ($totalMatches > 0 && $completedMatches === $totalMatches);

        // Pokud jsou všechny zápasy odehrány a turnaj nebyl ručně odemčen, uzamkne se do režimu výsledků
        if ($isAllCompleted && $tournament->status !== 'ongoing') {
            if ($tournament->status !== 'finished' && $tournament->status !== 'in_progress') {
                $tournament->update(['status' => 'finished']);
            }
        }

        $isLocked = ($tournament->status === 'finished');

        // Playoff data (only for tournaments with playoff support)
        $hasPlayoff = in_array($tournament->tournament_type, ['groups_single_elimination', 'groups_double_elimination']);
        $playoffGenerated = (bool) $tournament->playoff_generated;
        $playoffSeedingStatus = null;

        if ($playoffGenerated && !$tournament->is_seeding_finalized) {
            $playoffSeedingStatus = $this->playoffService->getPlayoffSeedingStatus($tournament);
        }

        // Playoff bracket matches for display (after seeding is finalized)
        $playoffWinnersMatches = null;
        $playoffLosersMatches = null;
        $playoffGrandFinalMatches = null;
        $playoffThirdPlaceMatch = null;

        if ($playoffGenerated && $tournament->is_seeding_finalized) {
            $tournament->load([
                'matches.player1',
                'matches.player2',
                'matches.winner',
                'matches.loser',
            ]);
            $playoffWinnersMatches = $tournament->winnersMatches->groupBy('round');
            $playoffLosersMatches = $tournament->losersMatches->groupBy('round');
            $playoffGrandFinalMatches = $tournament->grandFinalMatches;
            $playoffThirdPlaceMatch = $tournament->thirdPlaceMatch;
        }

        return view('tournaments.groups.show', compact(
            'tournament',
            'isLocked',
            'isAllCompleted',
            'hasPlayoff',
            'playoffGenerated',
            'playoffSeedingStatus',
            'playoffWinnersMatches',
            'playoffLosersMatches',
            'playoffGrandFinalMatches',
            'playoffThirdPlaceMatch'
        ));
    }

    /**
     * Unlock tournament to allow editing matches/scores.
     */
    public function unlock(Tournament $tournament): JsonResponse
    {
        $tournament->update(['status' => 'ongoing']);

        return response()->json([
            'success' => true,
            'message' => 'Turnaj byl úspěšně odemčen pro úpravy.',
            'status' => 'ongoing',
            'status_label' => $tournament->status_label,
            'status_badge_class' => $tournament->status_badge_class,
        ]);
    }

    /**
     * Re-lock tournament into finished/results mode.
     */
    public function lock(Tournament $tournament): JsonResponse
    {
        $totalMatches = $tournament->groupMatches()->count();
        $completedMatches = $tournament->groupMatches()->where('status', 'completed')->count();
        $isAllCompleted = ($totalMatches > 0 && $completedMatches === $totalMatches);

        if ($isAllCompleted) {
            $tournament->update(['status' => 'finished']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Turnaj byl uzamčen do režimu výsledků.',
            'status' => $tournament->status,
            'status_label' => $tournament->status_label,
            'status_badge_class' => $tournament->status_badge_class,
            'is_all_completed' => $isAllCompleted,
        ]);
    }

    /**
     * Return playoff setup data (group standings, bracket size options).
     */
    public function playoffSetup(Tournament $tournament): JsonResponse
    {
        try {
            $data = $this->playoffService->getPlayoffSetupData($tournament);
            return response()->json(['success' => true] + $data);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Generate playoff bracket from completed group stage.
     */
    public function generatePlayoff(Request $request, Tournament $tournament): JsonResponse
    {
        $validated = $request->validate([
            'bracket_size' => ['required', 'integer', 'in:4,8,16,32'],
            'bracket_type' => ['required', 'string', 'in:single,double'],
            'advancing_per_group' => ['nullable', 'integer', 'min:1', 'max:8'],
            'seeding_method' => ['nullable', 'string', 'in:fair,random,manual,auto'],
            'auto_seed' => ['nullable', 'boolean'],
            'finalize_seeding' => ['nullable', 'boolean'],
        ], [
            'bracket_size.required' => 'Zvolte velikost pavouka.',
            'bracket_size.in' => 'Velikost pavouka musí být 4, 8, 16 nebo 32.',
            'bracket_type.required' => 'Zvolte typ pavouka.',
            'bracket_type.in' => 'Typ pavouka musí být "single" nebo "double".',
        ]);

        try {
            $seedingMethod = $request->input('seeding_method');
            if ($seedingMethod !== null) {
                $autoSeed = in_array($seedingMethod, ['fair', 'random', 'auto']);
            } else {
                $autoSeed = $request->boolean('auto_seed', false);
                $seedingMethod = $autoSeed ? 'fair' : 'manual';
            }

            $finalizeSeeding = $autoSeed && $request->boolean('finalize_seeding', false);
            $advancingPerGroup = $request->filled('advancing_per_group') ? (int) $request->input('advancing_per_group') : null;

            $this->playoffService->generatePlayoff(
                $tournament,
                (int) $validated['bracket_size'],
                $validated['bracket_type'],
                $autoSeed,
                $advancingPerGroup,
                $finalizeSeeding,
                $seedingMethod
            );

            $tournament->refresh();

            // Get seeding status for the newly generated bracket
            $seedingStatus = $this->playoffService->getPlayoffSeedingStatus($tournament);
            $setupData = $this->playoffService->getPlayoffSetupData($tournament);

            $msg = $autoSeed
                ? 'Playoff pavouk byl úspěšně vygenerován s automatickým spravedlivým nasazením postupujících!'
                : 'Playoff pavouk byl úspěšně vygenerován! Nyní nasaďte postupující hráče do slotů.';

            return response()->json([
                'success' => true,
                'message' => $msg,
                'playoff_generated' => true,
                'bracket_type' => $validated['bracket_type'],
                'bracket_size' => (int) $validated['bracket_size'],
                'seeding_status' => $seedingStatus,
                'group_standings' => $setupData['group_standings'],
                'redirect_url' => route('tournaments.play', $tournament->id),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Automatické spravedlivé nasazení ze skupin do pavouka na vyžádání.
     */
    public function autoSeedPlayoff(Request $request, Tournament $tournament): JsonResponse
    {
        try {
            $advancingPerGroup = $request->filled('advancing_per_group') ? (int) $request->input('advancing_per_group') : null;
            $method = $request->input('seeding_method', 'fair');
            $status = $this->playoffService->autoSeedPlayoff($tournament, null, $advancingPerGroup, $method);

            $msg = ($method === 'random')
                ? 'Hráči byli do pavouka náhodně rozlosováni.'
                : 'Hráči byli automaticky spravedlivě nasazeni do pavouka s křížením skupin.';

            return response()->json([
                'success' => true,
                'message' => $msg,
                'bracket_size' => $status['bracket_size'] ?? null,
                'seeds_count' => $status['assigned_count'] ?? 0,
                'seeding_status' => $status,
                'redirect_url' => route('tournaments.play', $tournament->id),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Assign a player to a playoff bracket slot.
     */
    public function assignPlayoffSlot(Request $request, Tournament $tournament): JsonResponse
    {
        $validated = $request->validate([
            'match_id' => ['required', 'integer'],
            'slot' => ['required', 'in:1,2'],
            'player_id' => ['nullable', 'integer'],
        ]);

        try {
            $status = $this->playoffService->assignPlayoffSlot(
                $tournament,
                (int) $validated['match_id'],
                (int) $validated['slot'],
                $validated['player_id'] ? (int) $validated['player_id'] : null
            );

            return response()->json([
                'success' => true,
                'message' => 'Slot byl úspěšně aktualizován.',
                'seeding_status' => $status,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Finalize playoff seeding (evaluate BYEs, lock slots, start bracket play).
     */
    public function finalizePlayoffSeeding(Request $request, Tournament $tournament): JsonResponse
    {
        try {
            $result = $this->playoffService->finalizePlayoffSeeding($tournament);

            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'redirect_url' => route('tournaments.play', $tournament->id),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}

