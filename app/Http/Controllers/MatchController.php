<?php

namespace App\Http\Controllers;

use App\Actions\RecalculateGroupStandingsAction;
use App\Models\GameMatch;
use Illuminate\Http\Request;

class MatchController extends Controller
{
    /**
     * Update match score (legs only) and advance winner/loser in the tournament.
     */
    public function update(Request $request, GameMatch $match)
    {
        $validated = $request->validate([
            'player1_legs' => ['nullable', 'integer', 'min:0'],
            'player2_legs' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'string', 'in:pending,in_progress,completed,scheduled'],
            'player1_id' => ['nullable', 'integer', 'exists:players,id'],
            'player2_id' => ['nullable', 'integer', 'exists:players,id'],
            'swap_players' => ['nullable', 'boolean'],
            'match_number' => ['nullable', 'integer', 'min:1'],
            'target' => ['nullable', 'string', 'max:50'],
            'scheduled_time' => ['nullable', 'string', 'max:50'],
        ], [
            'player1_legs.integer' => 'Vyhrané legy musí být celé číslo.',
            'player2_legs.integer' => 'Vyhrané legy musí být celé číslo.',
            'player1_id.exists' => 'Vybraný hráč 1 neexistuje.',
            'player2_id.exists' => 'Vybraný hráč 2 neexistuje.',
        ]);

        $oldWinnerId = $match->winner_id;
        $oldLoserId = $match->loser_id;
        $oldStatus = $match->status;

        // 1. Zpracování prohození hráčů (Swap Player 1 <-> Player 2)
        if ($request->boolean('swap_players')) {
            $p1 = $match->player1_id;
            $p2 = $match->player2_id;
            $match->player1_id = $p2;
            $match->player2_id = $p1;

            $p1L = $match->player1_legs;
            $match->player1_legs = $match->player2_legs;
            $match->player2_legs = $p1L;
        }

        // 2. Zpracování ruční změny hráčů / soupeřů
        if ($request->filled('player1_id')) {
            $match->player1_id = (int) $validated['player1_id'];
        }
        if ($request->filled('player2_id')) {
            $match->player2_id = (int) $validated['player2_id'];
        }

        if ($match->player1_id && $match->player2_id && $match->player1_id === $match->player2_id) {
            if ($request->wantsJson() || $request->ajax() || $request->isJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hráč nemůže hrát sám se sebou.',
                ], 422);
            }
            return back()->with('error', 'Hráč nemůže hrát sám se sebou.');
        }

        // 3. Zpracování terče, času a pořadí zápasu
        if ($request->has('target')) {
            $match->target = $request->input('target') ?: null;
        }
        if ($request->has('scheduled_time')) {
            $match->scheduled_time = $request->input('scheduled_time') ?: null;
        }
        if ($request->filled('match_number')) {
            $match->match_number = (int) $validated['match_number'];
        }

        $isGroupMatch = !empty($match->tournament_group_id) || $match->bracket_type === 'group';

        // 4. Určení nového stavu a skóre
        $p1Legs = $request->has('player1_legs') ? (int) $validated['player1_legs'] : (int) $match->player1_legs;
        $p2Legs = $request->has('player2_legs') ? (int) $validated['player2_legs'] : (int) $match->player2_legs;

        if ($request->filled('status')) {
            $newStatus = $validated['status'];
            if ($newStatus === 'scheduled') {
                $newStatus = 'pending';
            }
            // Ve vyřazovacím pavouku: pokud byl odeslán výsledek s vítězem (např. 2:0, 2:1),
            // zápas automaticky přechází na 'completed' (i pokud zápas byl ve stavu 'in_progress' či formulář poslal starý stav)
            if (!$isGroupMatch && ($request->has('player1_legs') || $request->has('player2_legs')) && ($p1Legs > 0 || $p2Legs > 0) && $p1Legs !== $p2Legs) {
                $newStatus = 'completed';
            }
            // Ve skupině: pokud byl zadán výsledek (legy > 0) a stav nebyl explicitně 'in_progress',
            // zápas se automaticky označí jako 'completed' (i pokud byl zaslán stav 'pending')
            if ($isGroupMatch && ($p1Legs > 0 || $p2Legs > 0) && $newStatus === 'pending') {
                $newStatus = 'completed';
            }
            // Pokud byl stav explicitně nastaven na 'pending' a nebyly poslány legy, vynulujeme legy
            if ($newStatus === 'pending' && !$request->has('player1_legs') && !$request->has('player2_legs')) {
                $p1Legs = 0;
                $p2Legs = 0;
            }
        } else {
            if ($request->has('player1_legs') || $request->has('player2_legs')) {
                $newStatus = ($p1Legs > 0 || $p2Legs > 0) ? 'completed' : 'pending';
            } else {
                $newStatus = $match->status ?: 'pending';
            }
        }

        // Vyřazovací zápas nesmí skončit remízou ani bez vítěze, pokud je dokončen
        if (!$isGroupMatch && $newStatus === 'completed') {
            if ($p1Legs === 0 && $p2Legs === 0) {
                if ($request->wantsJson() || $request->ajax() || $request->isJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Pro dokončení vyřazovacího zápasu musíte zadat výsledek (jeden z hráčů musí zvítězit).',
                    ], 422);
                }
                return back()->with('error', 'Pro dokončení vyřazovacího zápasu musíte zadat výsledek (jeden z hráčů musí zvítězit).');
            }
            if ($p1Legs === $p2Legs) {
                if ($request->wantsJson() || $request->ajax() || $request->isJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Vyřazovací zápas nemůže skončit remízou. Jeden z hráčů musí zvítězit.',
                    ], 422);
                }
                return back()->with('error', 'Vyřazovací zápas nemůže skončit remízou. Jeden z hráčů musí zvítězit.');
            }
        }

        $winnerId = null;
        $loserId = null;

        if ($newStatus === 'completed') {
            if ($p1Legs > $p2Legs) {
                $winnerId = $match->player1_id;
                $loserId = $match->player2_id;
            } elseif ($p2Legs > $p1Legs) {
                $winnerId = $match->player2_id;
                $loserId = $match->player1_id;
            } else {
                // Remíza ve skupině
                $winnerId = null;
                $loserId = null;
            }
        } else {
            // Stav 'in_progress' ani 'pending' nesmí mít nastaveného vítěze ani poraženého
            $winnerId = null;
            $loserId = null;
        }

        $match->player1_legs = $p1Legs;
        $match->player2_legs = $p2Legs;
        $match->winner_id = $winnerId;
        $match->loser_id = $loserId;
        $match->status = $newStatus;
        $match->save();

        // Kaskádovité pročištění navazujících zápasů, pokud dříve dokončený zápas změnil výsledek/stav
        if ($oldStatus === 'completed') {
            if ($newStatus !== 'completed' || $oldWinnerId !== $winnerId || $oldLoserId !== $loserId) {
                $match->cascadeClearDownstream($oldWinnerId, $oldLoserId);
            }
        }

        // Pokud je zápas dokončen a má vítěze, posuneme účastníky dál
        if ($newStatus === 'completed' && $winnerId) {
            $match->advanceParticipants();
        }

        $match->refresh();
        $match->load(['player1', 'player2', 'winner', 'loser']);

        $standings = null;
        if ($match->tournament_group_id) {
            // Přepočet tabulky skupiny probíhá výhradně ve chvíli, kdy je zápas nastaven na 'completed' (nebo resetován/změněn z completed)
            if ($newStatus === 'completed' || $oldStatus === 'completed') {
                $standings = (new RecalculateGroupStandingsAction())->execute($match->tournamentGroup);
            }
        }

        $match->tournament->recalculateStatus();
        $match->tournament->refresh();

        $isAllCompleted = false;
        $groupResults = [];
        if ($match->tournament_group_id) {
            $totalMatches = $match->tournament->groupMatches()->count();
            $completedMatches = $match->tournament->groupMatches()->where('status', 'completed')->count();
            $isAllCompleted = ($totalMatches > 0 && $completedMatches === $totalMatches);

            $match->tournament->loadMissing('groups.players');
            foreach ($match->tournament->groups->sortBy('name') as $grp) {
                $groupResults[] = [
                    'group_id' => $grp->id,
                    'group_name' => $grp->name,
                    'standings' => $grp->getStandings()->sortBy('rank')->values()->toArray(),
                ];
            }
        }

        if ($request->wantsJson() || $request->ajax() || $request->isJson()) {
            return response()->json([
                'success' => true,
                'message' => "Zápas byl úspěšně uložen.",
                'match' => [
                    'id' => $match->id,
                    'tournament_group_id' => $match->tournament_group_id,
                    'round' => $match->round,
                    'round_name' => $match->round_name,
                    'match_number' => $match->match_number,
                    'player1_id' => $match->player1_id,
                    'player1_name' => $match->player1?->name ?? 'Hráč 1',
                    'player2_id' => $match->player2_id,
                    'player2_name' => $match->player2?->name ?? 'Hráč 2',
                    'player1_legs' => (int) $match->player1_legs,
                    'player2_legs' => (int) $match->player2_legs,
                    'winner_id' => $match->winner_id,
                    'loser_id' => $match->loser_id,
                    'status' => $match->status,
                    'status_label' => $match->status_label,
                    'status_badge_class' => $match->status_badge_class,
                    'target' => $match->target,
                    'scheduled_time' => $match->scheduled_time,
                ],
                'standings' => $standings,
                'is_all_completed' => $isAllCompleted,
                'tournament_status' => $match->tournament->status,
                'tournament_status_label' => $match->tournament->status_label,
                'tournament_status_badge_class' => $match->tournament->status_badge_class,
                'group_results' => $groupResults,
            ]);
        }

        $winnerName = $match->winner ? $match->winner->name : 'Nerozhodně';
        return back()->with('success', "Výsledek zápasu {$match->round_name} byl zapsán! Skóre: {$p1Legs}:{$p2Legs} (Vítěz: {$winnerName})");
    }
}
