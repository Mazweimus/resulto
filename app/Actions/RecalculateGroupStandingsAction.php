<?php

namespace App\Actions;

use App\Models\TournamentGroup;
use Illuminate\Support\Collection;

class RecalculateGroupStandingsAction
{
    /**
     * Recalculate group table statistics and sort players by darts tie-breakers.
     *
     * @param TournamentGroup $group
     * @return Collection<int, array>
     */
    public function execute(TournamentGroup $group): Collection
    {
        // 1. Do finální tabulky se započítávají výhradně zápasy ve stavu 'completed'
        $completedMatches = $group->matches()
            ->where('status', 'completed')
            ->get();

        $players = $group->players()->get();

        // 2. Propočet statistik pro každého hráče
        $playerStats = [];

        foreach ($players as $player) {
            $played = 0;
            $won = 0;
            $drawn = 0;
            $lost = 0;
            $legsWon = 0;
            $legsLost = 0;
            $points = 0;

            foreach ($completedMatches as $m) {
                if ($m->player1_id === $player->id) {
                    $played++;
                    $p1Legs = (int) $m->player1_legs;
                    $p2Legs = (int) $m->player2_legs;
                    $legsWon += $p1Legs;
                    $legsLost += $p2Legs;

                    if ($p1Legs > $p2Legs) {
                        $won++;
                        $points += 2; // Výhra = 2 body
                    } elseif ($p1Legs === $p2Legs) {
                        $drawn++;
                        $points += 1; // Remíza = 1 bod
                    } else {
                        $lost++;
                    }
                } elseif ($m->player2_id === $player->id) {
                    $played++;
                    $p1Legs = (int) $m->player1_legs;
                    $p2Legs = (int) $m->player2_legs;
                    $legsWon += $p2Legs;
                    $legsLost += $p1Legs;

                    if ($p2Legs > $p1Legs) {
                        $won++;
                        $points += 2; // Výhra = 2 body
                    } elseif ($p2Legs === $p1Legs) {
                        $drawn++;
                        $points += 1; // Remíza = 1 bod
                    } else {
                        $lost++;
                    }
                }
            }

            $legDiff = $legsWon - $legsLost;

            // Uložíme hodnoty do pivotní tabulky
            $group->players()->updateExistingPivot($player->id, [
                'matches_played' => $played,
                'matches_won' => $won,
                'matches_drawn' => $drawn,
                'matches_lost' => $lost,
                'legs_won' => $legsWon,
                'legs_lost' => $legsLost,
                'points' => $points,
            ]);

            $playerStats[$player->id] = [
                'player_id' => $player->id,
                'name' => $player->name,
                'gender' => $player->gender,
                'gender_label' => $player->gender_label,
                'matches_played' => $played,
                'matches_won' => $won,
                'matches_drawn' => $drawn,
                'matches_lost' => $lost,
                'legs_won' => $legsWon,
                'legs_lost' => $legsLost,
                'legs_diff' => $legDiff,
                'points' => $points,
            ];
        }

        // 3. Řazení tabulky podle šipkových pravidel (Tie-breakers):
        //    1. Celkový počet bodů (Body sestupně)
        //    2. Při rovnosti bodů: Vzájemný zápas mezi dotčenými hráči (vítěz vzájemného zápasu je výše)
        //    3. Pokud vzájemný zápas nerozhodne (remíza nebo rovnost tří a více hráčů): rozdíl legů (+/-), poté vyšší počet vyhraných legů
        //    4. Abecední pořadí podle jména / los
        $groupsByPoints = collect(array_values($playerStats))->groupBy('points')->sortKeysDesc();

        $sortedStats = collect();
        foreach ($groupsByPoints as $points => $tiedPlayers) {
            $sortedStats = $sortedStats->concat($this->sortTiedPlayers($tiedPlayers, $completedMatches));
        }
        $sortedStats = $sortedStats->values();

        // 4. Přiřazení pozice (1..N) a uložení pořadí do seedu v pivotu
        $rankedStandings = $sortedStats->map(function ($item, $index) use ($group) {
            $rank = $index + 1;
            $item['rank'] = $rank;

            $group->players()->updateExistingPivot($item['player_id'], [
                'seed' => $rank,
            ]);

            return $item;
        });

        return $rankedStandings;
    }

    /**
     * Sort players who share the exact same number of points.
     *
     * @param Collection<int, array> $tiedPlayers
     * @param Collection $completedMatches
     * @return Collection<int, array>
     */
    protected function sortTiedPlayers(Collection $tiedPlayers, Collection $completedMatches): Collection
    {
        if ($tiedPlayers->count() <= 1) {
            return $tiedPlayers;
        }

        // Pokud mají rovnost bodů právě 2 hráči: rozhoduje přímo vzájemný zápas
        if ($tiedPlayers->count() === 2) {
            $a = $tiedPlayers->first();
            $b = $tiedPlayers->last();

            $h2hMatch = $completedMatches->first(function ($m) use ($a, $b) {
                return ($m->player1_id === $a['player_id'] && $m->player2_id === $b['player_id'])
                    || ($m->player1_id === $b['player_id'] && $m->player2_id === $a['player_id']);
            });

            if ($h2hMatch) {
                $aLegs = $h2hMatch->player1_id === $a['player_id'] ? (int) $h2hMatch->player1_legs : (int) $h2hMatch->player2_legs;
                $bLegs = $h2hMatch->player1_id === $b['player_id'] ? (int) $h2hMatch->player1_legs : (int) $h2hMatch->player2_legs;

                if ($aLegs > $bLegs) {
                    return collect([$a, $b]);
                } elseif ($bLegs > $aLegs) {
                    return collect([$b, $a]);
                }
            }

            // Pokud byl vzájemný zápas remíza nebo se ještě neodehrál: rozhoduje rozdíl legů (+/-), vyšší počet vyhraných legů a jméno
            return $tiedPlayers->sort(function ($a, $b) {
                if ($a['legs_diff'] !== $b['legs_diff']) {
                    return $b['legs_diff'] <=> $a['legs_diff'];
                }
                if ($a['legs_won'] !== $b['legs_won']) {
                    return $b['legs_won'] <=> $a['legs_won'];
                }
                return strcasecmp($a['name'], $b['name']);
            })->values();
        }

        // Rovnost 3 a více hráčů: zkusíme vzájemné zápasy v minitabulce mezi dotčenými hráči
        $tiedIds = $tiedPlayers->pluck('player_id')->all();
        $subMatches = $completedMatches->filter(function ($m) use ($tiedIds) {
            return in_array($m->player1_id, $tiedIds) && in_array($m->player2_id, $tiedIds);
        });

        $miniPoints = [];
        foreach ($tiedIds as $id) {
            $miniPoints[$id] = 0;
        }

        foreach ($subMatches as $m) {
            $p1L = (int) $m->player1_legs;
            $p2L = (int) $m->player2_legs;
            if ($p1L > $p2L) {
                $miniPoints[$m->player1_id] += 2;
            } elseif ($p2L > $p1L) {
                $miniPoints[$m->player2_id] += 2;
            } elseif ($p1L === $p2L) {
                $miniPoints[$m->player1_id] += 1;
                $miniPoints[$m->player2_id] += 1;
            }
        }

        $uniqueMiniPoints = array_unique(array_values($miniPoints));

        // Pokud minitabulka vzájemných zápasů dokáže hráče rozdělit
        if (count($uniqueMiniPoints) > 1) {
            $groupedByMini = $tiedPlayers->groupBy(function ($item) use ($miniPoints) {
                return $miniPoints[$item['player_id']];
            })->sortKeysDesc();

            $result = collect();
            foreach ($groupedByMini as $subGroup) {
                $result = $result->concat($this->sortTiedPlayers($subGroup, $completedMatches));
            }
            return $result;
        }

        // Pokud vzájemné zápasy nerozhodly (např. kruhová remíza A>B>C>A nebo shodný počet bodů v minitabulce):
        // Rozhoduje celkový rozdíl legů (+/-), poté vyšší počet vyhraných legů a jméno
        return $tiedPlayers->sort(function ($a, $b) {
            if ($a['legs_diff'] !== $b['legs_diff']) {
                return $b['legs_diff'] <=> $a['legs_diff'];
            }
            if ($a['legs_won'] !== $b['legs_won']) {
                return $b['legs_won'] <=> $a['legs_won'];
            }
            return strcasecmp($a['name'], $b['name']);
        })->values();
    }
}
