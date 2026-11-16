<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Tournament;
use Illuminate\Http\Request;

class PublicTournamentController extends Controller
{
    /**
     * Zobrazí aktuálně běžící turnaj na domovské stránce (Striktně Read-Only, Vercel design).
     */
    public function index()
    {
        $tournament = $this->getActiveOrLatestTournament();

        return $this->renderPublicTournament($tournament, route('public.tournament.live-check-home'));
    }

    /**
     * Zobrazí konkrétní turnaj ve striktně read-only režimu pro diváky a hráče.
     */
    public function show(Tournament $tournament)
    {
        $this->loadTournamentRelations($tournament);

        return $this->renderPublicTournament($tournament, route('public.tournament.live-check', $tournament));
    }

    /**
     * Rychlá kontrola změn pro domovskou stránku (vrací JSON s diffem / novým HTML).
     */
    public function liveCheckHome(Request $request)
    {
        $tournament = $this->getActiveOrLatestTournament();
        $currentVersion = $tournament ? $tournament->getLiveFingerprint() : 'none';
        $clientVersion = $request->query('version');

        if ($clientVersion !== null && $clientVersion === $currentVersion) {
            return response()->json([
                'changed' => false,
                'version' => $currentVersion,
            ]);
        }

        $data = $this->getTournamentViewData($tournament);
        $html = view('public.partials.tournament-content', $data)->render();

        return response()->json([
            'changed' => true,
            'version' => $currentVersion,
            'tournament_id' => $tournament?->id,
            'html' => $html,
        ]);
    }

    /**
     * Rychlá kontrola změn pro konkrétní turnaj.
     */
    public function liveCheck(Request $request, Tournament $tournament)
    {
        $currentVersion = $tournament->getLiveFingerprint();
        $clientVersion = $request->query('version');

        if ($clientVersion !== null && $clientVersion === $currentVersion) {
            return response()->json([
                'changed' => false,
                'version' => $currentVersion,
            ]);
        }

        $this->loadTournamentRelations($tournament);
        $data = $this->getTournamentViewData($tournament);
        $html = view('public.partials.tournament-content', $data)->render();

        return response()->json([
            'changed' => true,
            'version' => $currentVersion,
            'tournament_id' => $tournament->id,
            'html' => $html,
        ]);
    }

    /**
     * Společné načtení zápasů pro vyřazovacího pavouka a vykreslení šablony.
     */
    protected function renderPublicTournament(?Tournament $tournament, string $liveEndpoint)
    {
        $data = $this->getTournamentViewData($tournament);
        $data['liveVersion'] = $tournament ? $tournament->getLiveFingerprint() : 'none';
        $data['liveEndpoint'] = $liveEndpoint;

        return view('public.tournament', $data);
    }

    /**
     * Připraví kompletní data pro šablonu turnaje.
     */
    protected function getTournamentViewData(?Tournament $tournament): array
    {
        if (!$tournament) {
            return ['tournament' => null];
        }

        $bracketMatches = $tournament->matches->whereNull('tournament_group_id');
        $winnersMatches = $bracketMatches->filter(fn($m) => $m->bracket_type === 'winners' || is_null($m->bracket_type))
            ->sortBy(fn($m) => sprintf('%05d-%05d', $m->round, $m->match_number))
            ->groupBy('round');

        $losersMatches = $bracketMatches->where('bracket_type', 'losers')
            ->sortBy(fn($m) => sprintf('%05d-%05d', $m->round, $m->match_number))
            ->groupBy('round');

        $grandFinalMatches = $bracketMatches->where('bracket_type', 'grand_final')->sortBy('match_number');
        $thirdPlaceMatch = $bracketMatches->first(fn($m) => $m->is_third_place || $m->bracket_type === 'third_place');
        $loserDropMapping = $tournament->getLoserDropMapping();

        return compact(
            'tournament',
            'winnersMatches',
            'losersMatches',
            'grandFinalMatches',
            'thirdPlaceMatch',
            'loserDropMapping'
        );
    }

    /**
     * Načte aktivní nebo nejnovější turnaj s relacemi.
     */
    protected function getActiveOrLatestTournament(): ?Tournament
    {
        $tournament = Tournament::where('status', 'ongoing')
            ->orderByDesc('id')
            ->first();

        if (!$tournament) {
            $tournament = Tournament::orderByDesc('date')
                ->orderByDesc('id')
                ->first();
        }

        if ($tournament) {
            $this->loadTournamentRelations($tournament);
        }

        return $tournament;
    }

    /**
     * Eager-load vztahů turnaje pro zobrazení veřejné stránky.
     */
    protected function loadTournamentRelations(Tournament $tournament): void
    {
        $tournament->loadMissing([
            'winner',
            'secondPlace',
            'thirdPlace',
            'players',
            'groups.players',
            'groups.matches.player1',
            'groups.matches.player2',
            'groups.matches.winner',
            'matches.player1',
            'matches.player2',
            'matches.winner',
            'matches.loser',
        ]);
    }

    /**
     * Veřejný archiv všech odehraných i běžících turnajů.
     */
    public function list()
    {
        $tournaments = Tournament::with(['winner', 'players'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(12);

        return view('public.list', compact('tournaments'));
    }
}
