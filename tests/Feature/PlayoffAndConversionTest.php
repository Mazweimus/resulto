<?php

namespace Tests\Feature;

use App\Models\GameMatch;
use App\Models\Player;
use App\Models\Tournament;
use App\Models\TournamentGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayoffAndConversionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Helper to create a tournament with groups and completed matches.
     */
    protected function createCompletedGroupTournament(string $tournamentType = 'groups_single_elimination'): Tournament
    {
        $players = collect();
        for ($i = 1; $i <= 4; $i++) {
            $players->push(Player::create(['name' => "Skupinový Hráč {$i}", 'gender' => 'male']));
        }

        $tournament = Tournament::create([
            'name' => 'Skupinový turnaj s playoff',
            'date' => now()->toDateString(),
            'status' => 'ongoing',
            'game_mode' => '501',
            'checkout_mode' => 'double_out',
            'format' => 'groups',
            'tournament_type' => $tournamentType,
            'playoff_type' => ($tournamentType === 'groups_double_elimination') ? 'double_elimination' : 'single_elimination',
            'best_of_legs' => 3,
            'counts_for_ranking' => true,
            'season_year' => 2026,
        ]);

        // Skupina A (hráči 0 a 1)
        $groupA = TournamentGroup::create([
            'tournament_id' => $tournament->id,
            'name' => 'Skupina A',
            'order' => 1,
        ]);
        $groupA->players()->attach([$players[0]->id, $players[1]->id]);
        $matchA = GameMatch::create([
            'tournament_id' => $tournament->id,
            'tournament_group_id' => $groupA->id,
            'bracket_type' => 'group',
            'round' => 1,
            'match_number' => 1,
            'player1_id' => $players[0]->id,
            'player2_id' => $players[1]->id,
            'player1_legs' => 2,
            'player2_legs' => 1,
            'winner_id' => $players[0]->id,
            'loser_id' => $players[1]->id,
            'status' => 'completed',
        ]);

        // Skupina B (hráči 2 a 3)
        $groupB = TournamentGroup::create([
            'tournament_id' => $tournament->id,
            'name' => 'Skupina B',
            'order' => 2,
        ]);
        $groupB->players()->attach([$players[2]->id, $players[3]->id]);
        $matchB = GameMatch::create([
            'tournament_id' => $tournament->id,
            'tournament_group_id' => $groupB->id,
            'bracket_type' => 'group',
            'round' => 1,
            'match_number' => 1,
            'player1_id' => $players[2]->id,
            'player2_id' => $players[3]->id,
            'player1_legs' => 2,
            'player2_legs' => 0,
            'winner_id' => $players[2]->id,
            'loser_id' => $players[3]->id,
            'status' => 'completed',
        ]);

        $groupA->recalculateStandings();
        $groupB->recalculateStandings();

        return $tournament;
    }

    /**
     * Test 1: Generování jednostranného playoff pavouka z dokončených skupin.
     */
    public function test_generate_single_elimination_playoff_from_completed_groups(): void
    {
        $tournament = $this->createCompletedGroupTournament('groups_single_elimination');

        $response = $this->postJson(route('tournaments.groups.generatePlayoff', $tournament->id), [
            'bracket_size' => 4,
            'bracket_type' => 'single',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'playoff_generated' => true,
                'bracket_size' => 4,
                'bracket_type' => 'single',
            ]);

        $tournament->refresh();
        $this->assertTrue($tournament->playoff_generated);
        $this->assertEquals(4, $tournament->playoff_bracket_size);
        $this->assertEquals('groups_single_elimination', $tournament->tournament_type);
        $this->assertFalse($tournament->is_seeding_finalized);

        // Zkontrolujeme vytvořené zápasy: pro velikost 4 jsou 2 zápasy v 1. kole (semifinále), 1 finále a 1 o 3. místo
        $playoffMatches = $tournament->matches()->whereNull('tournament_group_id')->get();
        $this->assertCount(4, $playoffMatches);

        $r1Matches = $playoffMatches->where('bracket_type', 'winners')->where('round', 1);
        $this->assertCount(2, $r1Matches);

        $finalMatch = $playoffMatches->where('bracket_type', 'winners')->where('round', 2);
        $this->assertCount(1, $finalMatch);

        $thirdPlaceMatch = $playoffMatches->where('bracket_type', 'third_place');
        $this->assertCount(1, $thirdPlaceMatch);
    }

    /**
     * Test 2: Nasazení postupujících hráčů a uzavření nasazení do playoff.
     */
    public function test_assign_slots_and_finalize_seeding_for_playoff(): void
    {
        $tournament = $this->createCompletedGroupTournament('groups_single_elimination');

        // Vygenerujeme pavouka
        $this->postJson(route('tournaments.groups.generatePlayoff', $tournament->id), [
            'bracket_size' => 4,
            'bracket_type' => 'single',
        ]);

        $tournament->refresh();
        $r1Matches = $tournament->matches()
            ->where('bracket_type', 'winners')
            ->where('round', 1)
            ->whereNull('tournament_group_id')
            ->orderBy('match_number')
            ->get();

        $players = Player::all();

        // Nasadíme 3 hráče (splňuje minPlayers = 3 pro velikost 4)
        $m1 = $r1Matches[0];
        $m2 = $r1Matches[1];

        // M1 Slot 1: Hráč 0 (1. ze Skupiny A)
        $this->postJson(route('tournaments.assignSlot', $tournament->id), [
            'match_id' => $m1->id,
            'slot' => 1,
            'player_id' => $players[0]->id,
        ])->assertOk();

        // M1 Slot 2: Hráč 3 (2. ze Skupiny B)
        $this->postJson(route('tournaments.assignSlot', $tournament->id), [
            'match_id' => $m1->id,
            'slot' => 2,
            'player_id' => $players[3]->id,
        ])->assertOk();

        // M2 Slot 1: Hráč 2 (1. ze Skupiny B), Slot 2 zůstává volný (BYE)
        $this->postJson(route('tournaments.assignSlot', $tournament->id), [
            'match_id' => $m2->id,
            'slot' => 1,
            'player_id' => $players[2]->id,
        ])->assertOk();

        // Uzavřeme nasazení
        $finalizeResp = $this->postJson(route('tournaments.finalizeSeeding', $tournament->id));
        $finalizeResp->assertOk();

        $tournament->refresh();
        $this->assertTrue($tournament->is_seeding_finalized);

        // M2 měl pouze Hráče 2, takže se automaticky vyhodnotil jako BYE a posunul vítěze do finále
        $m2->refresh();
        $this->assertTrue($m2->is_bye);
        $this->assertEquals('completed', $m2->status);
        $this->assertEquals($players[2]->id, $m2->winner_id);

        // Finále má na slotu 2 automaticky Hráče 2
        $finalMatch = $tournament->matches()
            ->where('bracket_type', 'winners')
            ->where('round', 2)
            ->whereNull('tournament_group_id')
            ->first();
        $this->assertEquals($players[2]->id, $finalMatch->player2_id);
    }

    /**
     * Test 3: Přepnutí turnaje z Single Elimination na Double Elimination za běhu s plným zachováním výsledků.
     */
    public function test_switch_single_to_double_elimination_preserves_matches_and_moves_losers(): void
    {
        // 1. Založíme samostatný FREE Oneway turnaj o velikosti 8
        $players = collect();
        for ($i = 1; $i <= 6; $i++) {
            $players->push(Player::create(['name' => "FREE Hráč {$i}", 'gender' => 'male']));
        }

        $tournament = Tournament::create([
            'name' => 'FREE Single Turnaj',
            'date' => now()->toDateString(),
            'status' => 'in_progress',
            'game_mode' => '501',
            'checkout_mode' => 'double_out',
            'format' => 'free_oneway_elimination',
            'bracket_size' => 8,
            'is_seeding_finalized' => false,
            'best_of_legs' => 3,
            'counts_for_ranking' => true,
            'season_year' => 2026,
        ]);

        $tournamentService = app(\App\Services\TournamentService::class);
        $tournamentService->generateFreeOnewayBracket($tournament, 8);

        $r1Matches = $tournament->matches()
            ->where('bracket_type', 'winners')
            ->where('round', 1)
            ->orderBy('match_number')
            ->get();

        // Nasadíme 6 hráčů do 8členného pavouka
        // Zápas 1: Hráč 0 vs Hráč 1
        $tournamentService->assignSlot($tournament, $r1Matches[0]->id, 1, $players[0]->id);
        $tournamentService->assignSlot($tournament, $r1Matches[0]->id, 2, $players[1]->id);

        // Zápas 2: Hráč 2 vs Hráč 3
        $tournamentService->assignSlot($tournament, $r1Matches[1]->id, 1, $players[2]->id);
        $tournamentService->assignSlot($tournament, $r1Matches[1]->id, 2, $players[3]->id);

        // Zápas 3: Hráč 4 vs BYE
        $tournamentService->assignSlot($tournament, $r1Matches[2]->id, 1, $players[4]->id);

        // Zápas 4: Hráč 5 vs BYE
        $tournamentService->assignSlot($tournament, $r1Matches[3]->id, 1, $players[5]->id);

        // Uzavřeme nasazení
        $tournamentService->finalizeFreeSeeding($tournament);

        // Nyní odehrajeme Zápas 1: Hráč 0 vyhrává nad Hráčem 1 poměrem 2:1
        $match1 = $r1Matches[0]->fresh();
        $this->putJson(route('matches.update', $match1->id), [
            'player1_legs' => 2,
            'player2_legs' => 1,
            'status' => 'completed',
        ])->assertOk();

        $match1->refresh();
        $this->assertEquals('completed', $match1->status);
        $this->assertEquals($players[0]->id, $match1->winner_id);
        $this->assertEquals($players[1]->id, $match1->loser_id);

        // 2. Administrátor se nyní rozhodne PŘEPNOUT turnaj na Double Elimination!
        $convertResponse = $this->postJson(route('tournaments.convertToDouble', $tournament->id));
        $convertResponse->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        $tournament->refresh();

        // Ověříme změnu formátu
        $this->assertEquals('free_double_elimination', $tournament->format);
        $this->assertTrue($tournament->isDoubleElimination());

        // Ověříme, že Zápas 1 v Pavouku A (Winners) zůstal 100% netknutý
        $match1After = GameMatch::find($match1->id);
        $this->assertEquals('completed', $match1After->status);
        $this->assertEquals(2, $match1After->player1_legs);
        $this->assertEquals(1, $match1After->player2_legs);
        $this->assertEquals($players[0]->id, $match1After->winner_id);
        $this->assertEquals($players[1]->id, $match1After->loser_id);

        // Ověříme, že zápas o 3. místo byl zrušen (v DE neexistuje)
        $this->assertNull(GameMatch::where('tournament_id', $tournament->id)->where('bracket_type', 'third_place')->first());

        // Ověříme existenci Losers bracketu (B) a Grand Finále
        $lbMatches = $tournament->matches()->where('bracket_type', 'losers')->get();
        $this->assertNotEmpty($lbMatches);

        $gfMatches = $tournament->matches()->where('bracket_type', 'grand_final')->get();
        $this->assertCount(2, $gfMatches); // GF1 a GF2 reset

        // DŮLEŽITÉ: Poražený Hráč 1 z 1. kola Pavouka A byl automaticky přenesen do odpovídajícího zápasu Pavouka B!
        // WB Match 1 propadá do LB Round 1, Match 1, Slot 1
        $lbR1Match1 = $lbMatches->where('round', 1)->where('match_number', 1)->first();
        $this->assertNotNull($lbR1Match1);
        $this->assertEquals($players[1]->id, $lbR1Match1->player1_id);
    }

    /**
     * Test 4: Přepnutí skupinového turnaje s playoff na Double Elimination za běhu.
     */
    public function test_switch_group_single_playoff_to_double_elimination(): void
    {
        $tournament = $this->createCompletedGroupTournament('groups_single_elimination');

        // Vygenerujeme Single Elimination pavouka (velikost 4)
        $this->postJson(route('tournaments.groups.generatePlayoff', $tournament->id), [
            'bracket_size' => 4,
            'bracket_type' => 'single',
        ])->assertOk();

        $tournament->refresh();
        $this->assertEquals('groups_single_elimination', $tournament->tournament_type);

        // Přepneme za běhu na Double Elimination
        $this->postJson(route('tournaments.convertToDouble', $tournament->id))
            ->assertOk();

        $tournament->refresh();
        $this->assertEquals('groups_double_elimination', $tournament->tournament_type);
        $this->assertEquals('double_elimination', $tournament->playoff_type);
        $this->assertTrue($tournament->isDoubleElimination());

        // Ověříme existenci Losers bracket zápasů pro velikost 4
        $lbMatches = $tournament->matches()->where('bracket_type', 'losers')->whereNull('tournament_group_id')->get();
        $this->assertNotEmpty($lbMatches);

        // Skupinové zápasy zůstávají nedotčeny
        $this->assertEquals(2, $tournament->groupMatches()->count());
    }

    /**
     * Test 5: Zamezení neplatné konverze (např. turnaj, který už Double Elimination je).
     */
    public function test_cannot_convert_tournament_already_double_elimination(): void
    {
        $tournament = Tournament::create([
            'name' => 'Již Double Turnaj',
            'date' => now()->toDateString(),
            'status' => 'in_progress',
            'game_mode' => '501',
            'checkout_mode' => 'double_out',
            'format' => 'free_double_elimination',
            'bracket_size' => 8,
            'is_seeding_finalized' => false,
            'best_of_legs' => 3,
            'counts_for_ranking' => true,
            'season_year' => 2026,
        ]);

        $response = $this->postJson(route('tournaments.convertToDouble', $tournament->id));
        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Test 6: Zobrazení výběru hráčů ze skupin v pavouku (FREE seeding select).
     */
    public function test_playoff_view_renders_group_players_in_seeding_select(): void
    {
        $tournament = $this->createCompletedGroupTournament('groups_single_elimination');

        // Vygenerujeme Single Elimination pavouka (velikost 4)
        $this->postJson(route('tournaments.groups.generatePlayoff', $tournament->id), [
            'bracket_size' => 4,
            'bracket_type' => 'single',
        ])->assertOk();

        // Načteme stránku nasazování pavouka
        $response = $this->get(route('tournaments.play', $tournament->id));
        $response->assertStatus(200);

        // Ověříme přítomnost selectů a hráčů ze skupin
        $response->assertSee('seeding-slot-select');
        $response->assertSee('Hráči z turnaje / skupin');
        $response->assertSee('Skupinový Hráč 1');
        $response->assertSee('Skupina A – 1. místo');

        // Ověříme přiřazení hráče do slotu 1
        $r1Match = $tournament->matches()->where('bracket_type', 'winners')->where('round', 1)->whereNull('tournament_group_id')->first();
        $player = Player::where('name', 'Skupinový Hráč 1')->first();

        $assignResp = $this->postJson(route('tournaments.assignSlot', $tournament->id), [
            'match_id' => $r1Match->id,
            'slot' => 1,
            'player_id' => $player->id,
        ]);

        $assignResp->assertOk();
        $assignResp->assertJson([
            'success' => true,
            'match' => [
                'id' => $r1Match->id,
                'slot' => 1,
                'player1' => [
                    'id' => $player->id,
                    'name' => $player->name,
                ],
            ],
        ]);
    }

    /**
     * Test 7: Zobrazení akčních tlačítek a vizuálního stavu výhry/prohry ve skupinách.
     */
    public function test_group_show_view_renders_save_and_playoff_action_buttons_and_win_loss_styling(): void
    {
        $tournament = $this->createCompletedGroupTournament('groups_single_elimination');

        $response = $this->get(route('tournaments.groups.show', $tournament->id));
        $response->assertStatus(200);

        // Ověříme přítomnost tlačítek pro uložení a přechod do pavouka
        $response->assertSee('id="btn-save-all-changes"', false);
        $response->assertSee('Uložit změny');
        $response->assertSee('Přejít na pavouk');
        $response->assertSee('id="btn-save-match"', false);

        // Ověříme vizuální odlišení výhry (zelená barva a ikona trofeje)
        $response->assertSee('mdi-trophy text-success');
    }

    /**
     * Test 8: Automatické označení zápasu ve skupině jako dokončený při uložení výsledku.
     */
    public function test_group_match_auto_completes_to_completed_on_score_save(): void
    {
        $player1 = Player::create(['name' => 'Auto Hráč 1', 'gender' => 'male']);
        $player2 = Player::create(['name' => 'Auto Hráč 2', 'gender' => 'male']);

        $tournament = Tournament::create([
            'name' => 'Test Auto Complete Skupiny',
            'format' => 'groups',
            'status' => 'ongoing',
        ]);

        $group = TournamentGroup::create([
            'tournament_id' => $tournament->id,
            'name' => 'Skupina X',
            'order' => 1,
        ]);
        $group->players()->attach([$player1->id, $player2->id]);

        $match = GameMatch::create([
            'tournament_id' => $tournament->id,
            'tournament_group_id' => $group->id,
            'bracket_type' => 'group',
            'round' => 1,
            'round_name' => 'Kolo 1',
            'match_number' => 1,
            'player1_id' => $player1->id,
            'player2_id' => $player2->id,
            'player1_legs' => 0,
            'player2_legs' => 0,
            'status' => 'pending',
        ]);

        // Uživatel zadá výsledek v modálním okně a klikne na Uložit (odesílá se např. výchozí status 'pending' nebo bez něj)
        $response = $this->putJson(route('matches.update', $match->id), [
            'player1_legs' => 2,
            'player2_legs' => 1,
            'status' => 'pending',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'match' => [
                'status' => 'completed',
                'winner_id' => $player1->id,
                'loser_id' => $player2->id,
                'player1_legs' => 2,
                'player2_legs' => 1,
            ],
        ]);

        $this->assertNotNull($response->json('standings'));

        $match->refresh();
        $this->assertEquals('completed', $match->status);
        $this->assertEquals($player1->id, $match->winner_id);
        $this->assertEquals($player2->id, $match->loser_id);
    }

    /**
     * Test 9: Vyhodnocení 3. a 4. místa v playoff a plynulé body bez mezer.
     */
    public function test_playoff_third_and_fourth_place_standings_and_points_distribution(): void
    {
        $p1 = Player::create(['name' => 'Playoff P1', 'gender' => 'male']);
        $p2 = Player::create(['name' => 'Playoff P2', 'gender' => 'male']);
        $p3 = Player::create(['name' => 'Playoff P3', 'gender' => 'male']);
        $p4 = Player::create(['name' => 'Playoff P4', 'gender' => 'male']);

        $tournament = Tournament::create([
            'name' => 'Playoff 3rd Place Test',
            'format' => 'free_oneway_elimination',
            'bracket_size' => 4,
            'is_seeding_finalized' => false,
            'status' => 'in_progress',
        ]);

        (new \App\Services\TournamentService())->generateFreeOnewayBracket($tournament, 4);

        $sfMatches = $tournament->matches()->where('bracket_type', 'winners')->where('round', 1)->orderBy('match_number')->get();
        $sfMatches[0]->update(['player1_id' => $p1->id, 'player2_id' => $p3->id]);
        $sfMatches[1]->update(['player1_id' => $p2->id, 'player2_id' => $p4->id]);

        $this->postJson(route('tournaments.finalizeSeeding', $tournament->id))->assertOk();
        $tournament->refresh();

        // 1. Odehrajeme SF1: P1 porazí P3 (2:0)
        $this->putJson(route('matches.update', $sfMatches[0]->id), [
            'player1_legs' => 2,
            'player2_legs' => 0,
            'status' => 'completed',
        ])->assertOk();

        // 2. Odehrajeme SF2: P2 porazí P4 (2:1)
        $this->putJson(route('matches.update', $sfMatches[1]->id), [
            'player1_legs' => 2,
            'player2_legs' => 1,
            'status' => 'completed',
        ])->assertOk();

        // Zkontrolujeme stav před odehráním zápasu o 3. místo:
        // P3 i P4 jsou na sdíleném 3.–4. místě se 7 body
        $tournament->refresh();
        $service = new \App\Services\TournamentService();
        $interimStandings = $service->calculateStandings($tournament);

        $p3Standing = collect($interimStandings)->firstWhere('player.id', $p3->id);
        $p4Standing = collect($interimStandings)->firstWhere('player.id', $p4->id);
        $this->assertEquals('3.–4.', $p3Standing['rank']);
        $this->assertEquals('3.–4.', $p4Standing['rank']);
        $this->assertEquals(7, $p3Standing['points']);
        $this->assertEquals(7, $p4Standing['points']);

        // 3. Odehrajeme zápas o 3. místo: P3 porazí P4 (2:1)
        $tpMatch = $tournament->thirdPlaceMatch()->first();
        $this->assertNotNull($tpMatch);
        $this->assertEquals($p3->id, $tpMatch->player1_id);
        $this->assertEquals($p4->id, $tpMatch->player2_id);

        $this->putJson(route('matches.update', $tpMatch->id), [
            'player1_legs' => 2,
            'player2_legs' => 1,
            'status' => 'completed',
        ])->assertOk();

        // Nyní musí mít P3 samostatné 3. místo a 8 bodů, P4 samostatné 4. místo a 7 bodů
        $afterTpStandings = $service->calculateStandings($tournament->fresh());
        $p3Ranked = collect($afterTpStandings)->firstWhere('player.id', $p3->id);
        $p4Ranked = collect($afterTpStandings)->firstWhere('player.id', $p4->id);

        $this->assertEquals('3.', $p3Ranked['rank']);
        $this->assertEquals(3, $p3Ranked['rank_num']);
        $this->assertEquals(8, $p3Ranked['points']);

        $this->assertEquals('4.', $p4Ranked['rank']);
        $this->assertEquals(4, $p4Ranked['rank_num']);
        $this->assertEquals(7, $p4Ranked['points']);

        // 4. Odehrajeme Finále: P1 porazí P2 (2:0)
        $finalMatch = $tournament->matches()->where('bracket_type', 'winners')->where('round', 2)->first();
        $this->putJson(route('matches.update', $finalMatch->id), [
            'player1_legs' => 2,
            'player2_legs' => 0,
            'status' => 'completed',
        ])->assertOk();

        $tournament->refresh();
        $this->assertEquals('finished', $tournament->status);
        $this->assertEquals($p1->id, $tournament->winner_id);
        $this->assertEquals($p2->id, $tournament->second_place_id);
        $this->assertEquals($p3->id, $tournament->third_place_id);

        // Konečná tabulka pořadí: 1st (10), 2nd (9), 3rd (8), 4th (7)
        $finalStandings = $service->calculateStandings($tournament);
        $this->assertEquals('1.', $finalStandings[0]['rank']);
        $this->assertEquals($p1->name, $finalStandings[0]['player_name']);
        $this->assertEquals(10, $finalStandings[0]['points']);

        $this->assertEquals('2.', $finalStandings[1]['rank']);
        $this->assertEquals($p2->name, $finalStandings[1]['player_name']);
        $this->assertEquals(9, $finalStandings[1]['points']);

        $this->assertEquals('3.', $finalStandings[2]['rank']);
        $this->assertEquals($p3->name, $finalStandings[2]['player_name']);
        $this->assertEquals(8, $finalStandings[2]['points']);

        $this->assertEquals('4.', $finalStandings[3]['rank']);
        $this->assertEquals($p4->name, $finalStandings[3]['player_name']);
        $this->assertEquals(7, $finalStandings[3]['points']);
    }

    /**
     * Test 10: Třístavová barevná indikace (výhra = zelená, prohra = červená, remíza = žlutá/oranžová)
     * v křížové tabulce (matici), pravém panelu zápasů a popoveru.
     */
    public function test_three_state_color_indication_for_win_loss_draw_in_group_matches(): void
    {
        $p1 = Player::create(['name' => 'Tricolor P1', 'gender' => 'male']);
        $p2 = Player::create(['name' => 'Tricolor P2', 'gender' => 'male']);
        $p3 = Player::create(['name' => 'Tricolor P3', 'gender' => 'male']);

        $tournament = Tournament::create([
            'name' => 'Turnaj Barevna Indikace',
            'format' => 'groups',
            'status' => 'ongoing',
        ]);

        $group = TournamentGroup::create([
            'tournament_id' => $tournament->id,
            'name' => 'Skupina Barvy',
            'order' => 1,
        ]);
        $group->players()->attach([$p1->id, $p2->id, $p3->id]);

        // 1. Zápas P1 vs P2: Výhra P1 (2:0) -> P1 výhra, P2 prohra
        GameMatch::create([
            'tournament_id' => $tournament->id,
            'tournament_group_id' => $group->id,
            'bracket_type' => 'group',
            'round' => 1,
            'round_name' => 'Kolo 1',
            'match_number' => 1,
            'player1_id' => $p1->id,
            'player2_id' => $p2->id,
            'player1_legs' => 2,
            'player2_legs' => 0,
            'winner_id' => $p1->id,
            'loser_id' => $p2->id,
            'status' => 'completed',
        ]);

        // 2. Zápas P2 vs P3: Remíza (1:1) -> oba žlutá/oranžová
        GameMatch::create([
            'tournament_id' => $tournament->id,
            'tournament_group_id' => $group->id,
            'bracket_type' => 'group',
            'round' => 2,
            'round_name' => 'Kolo 2',
            'match_number' => 2,
            'player1_id' => $p2->id,
            'player2_id' => $p3->id,
            'player1_legs' => 1,
            'player2_legs' => 1,
            'status' => 'completed',
        ]);

        $response = $this->get(route('tournaments.groups.show', $tournament->id));
        $response->assertStatus(200);

        // A. Křížová tabulka:
        // Ověříme přítomnost buněk cell-win, cell-loss a cell-draw
        $response->assertSee('cell-win');
        $response->assertSee('cell-loss');
        $response->assertSee('cell-draw');

        // B. Pravý panel se zápasy:
        // Výhra (zelená barva + trofej)
        $response->assertSee('bg-success bg-opacity-10 border border-success');
        $response->assertSee('mdi-trophy text-success');
        $response->assertSee('bg-success text-white fw-bold shadow-sm');

        // Prohra (červená barva + křížek)
        $response->assertSee('bg-danger bg-opacity-10 border border-danger');
        $response->assertSee('mdi-close-circle-outline text-danger');
        $response->assertSee('bg-danger text-white fw-bold shadow-sm');

        // Remíza (žlutá / oranžová barva + rovná se ikona)
        $response->assertSee('bg-warning bg-opacity-15 border border-warning');
        $response->assertSee('mdi-equal text-warning-emphasis');
        $response->assertSee('bg-warning text-dark fw-bold shadow-sm');

        // C. Popover prvky:
        $response->assertSee('id="popover-p1-box"', false);
        $response->assertSee('id="popover-p2-box"', false);
        $response->assertSee('id="popover-p1-counter-control"', false);
        $response->assertSee('id="popover-p2-counter-control"', false);
        $response->assertSee('id="popover-score-colon"', false);
    }

    /**
     * Test 11: Dynamický náhled postupujících v modálu a zobrazení tabulek skupin při nasazování do pavouka.
     */
    public function test_dynamic_advancing_preview_in_modal_and_group_reference_tables_on_seeding_screen(): void
    {
        $tournament = $this->createCompletedGroupTournament('groups_single_elimination');

        // 1. Zobrazení skupin - ověříme prvky dynamického náhledu postupujících v modálu
        $groupsResponse = $this->get(route('tournaments.groups.show', $tournament->id));
        $groupsResponse->assertOk();
        $groupsResponse->assertSee('id="modal-generate-playoff"', false);
        $groupsResponse->assertSee('id="advancing-per-group-badge"', false);
        $groupsResponse->assertSee('group-advancing-player-row');
        $groupsResponse->assertSee('data-rank="1"', false);
        $groupsResponse->assertSee('data-rank="2"', false);
        $groupsResponse->assertSee('playoff-size-card');

        // 2. Vygenerujeme playoff pavouka pro 8 hráčů
        $generateResp = $this->postJson(route('tournaments.groups.generatePlayoff', $tournament->id), [
            'bracket_size' => 8,
            'bracket_type' => 'single',
        ]);
        $generateResp->assertOk();
        $generateResp->assertJson(['success' => true]);

        // 3. Přejdeme na obrazovku nasazování pavouka (/tournaments/{id}/play)
        $playResponse = $this->get(route('tournaments.play', $tournament->id));
        $playResponse->assertOk();

        // Ověříme přítomnost referenčních tabulek skupin na stránce nasazování
        $playResponse->assertSee('id="group-standings-reference-card"', false);
        $playResponse->assertSee('id="collapse-group-reference-tables"', false);
        $playResponse->assertSee('Konečné tabulky skupin (přehled pro nasazování do pavouka)');
        $playResponse->assertSee('Skupina A');
        $playResponse->assertSee('Skupina B');
        $playResponse->assertSee('seeding-slot-select');
    }

    /**
     * Test 12: Ověření přenosu reálného pořadí a bodů ze základních skupin do playoff modálu i do dropdownu nasazování.
     */
    public function test_playoff_modal_and_seeding_dropdown_display_real_group_standings_and_points(): void
    {
        // Vytvoříme 6 hráčů dle reálného scénáře
        $gerwyn = Player::create(['name' => 'Gerwyn Price', 'gender' => 'male']);
        $fallon = Player::create(['name' => 'Fallon Sherrock', 'gender' => 'female']);
        $lukeH = Player::create(['name' => 'Luke Humphries', 'gender' => 'male']);

        $smith = Player::create(['name' => 'Michael Smith', 'gender' => 'male']);
        $beau = Player::create(['name' => 'Beau Greaves', 'gender' => 'female']);
        $littler = Player::create(['name' => 'Luke Littler', 'gender' => 'male']);

        $tournament = Tournament::create([
            'name' => 'Šipkový pohár skupina + playoff',
            'date' => now()->toDateString(),
            'status' => 'ongoing',
            'game_mode' => '501',
            'checkout_mode' => 'double_out',
            'format' => 'groups',
            'tournament_type' => 'groups_single_elimination',
            'playoff_type' => 'single_elimination',
            'best_of_legs' => 3,
            'counts_for_ranking' => true,
            'season_year' => 2026,
        ]);

        // Skupina A
        $groupA = TournamentGroup::create([
            'tournament_id' => $tournament->id,
            'name' => 'Skupina A',
            'order' => 1,
        ]);
        $groupA->players()->attach([$gerwyn->id, $fallon->id, $lukeH->id]);

        // Gerwyn 2:0 Fallon
        GameMatch::create([
            'tournament_id' => $tournament->id,
            'tournament_group_id' => $groupA->id,
            'bracket_type' => 'group',
            'round' => 1,
            'match_number' => 1,
            'player1_id' => $gerwyn->id,
            'player2_id' => $fallon->id,
            'player1_legs' => 2,
            'player2_legs' => 0,
            'winner_id' => $gerwyn->id,
            'loser_id' => $fallon->id,
            'status' => 'completed',
        ]);
        // Gerwyn 2:0 Luke H.
        GameMatch::create([
            'tournament_id' => $tournament->id,
            'tournament_group_id' => $groupA->id,
            'bracket_type' => 'group',
            'round' => 2,
            'match_number' => 2,
            'player1_id' => $gerwyn->id,
            'player2_id' => $lukeH->id,
            'player1_legs' => 2,
            'player2_legs' => 0,
            'winner_id' => $gerwyn->id,
            'loser_id' => $lukeH->id,
            'status' => 'completed',
        ]);
        // Fallon 2:1 Luke H.
        $matchFallonLuke = GameMatch::create([
            'tournament_id' => $tournament->id,
            'tournament_group_id' => $groupA->id,
            'bracket_type' => 'group',
            'round' => 3,
            'match_number' => 3,
            'player1_id' => $fallon->id,
            'player2_id' => $lukeH->id,
            'player1_legs' => 2,
            'player2_legs' => 1,
            'winner_id' => $fallon->id,
            'loser_id' => $lukeH->id,
            'status' => 'completed',
        ]);

        // Skupina B
        $groupB = TournamentGroup::create([
            'tournament_id' => $tournament->id,
            'name' => 'Skupina B',
            'order' => 2,
        ]);
        $groupB->players()->attach([$smith->id, $beau->id, $littler->id]);

        // Michael Smith 2:0 Beau
        GameMatch::create([
            'tournament_id' => $tournament->id,
            'tournament_group_id' => $groupB->id,
            'bracket_type' => 'group',
            'round' => 1,
            'match_number' => 4,
            'player1_id' => $smith->id,
            'player2_id' => $beau->id,
            'player1_legs' => 2,
            'player2_legs' => 0,
            'winner_id' => $smith->id,
            'loser_id' => $beau->id,
            'status' => 'completed',
        ]);
        // Michael Smith 2:1 Luke Littler
        GameMatch::create([
            'tournament_id' => $tournament->id,
            'tournament_group_id' => $groupB->id,
            'bracket_type' => 'group',
            'round' => 2,
            'match_number' => 5,
            'player1_id' => $smith->id,
            'player2_id' => $littler->id,
            'player1_legs' => 2,
            'player2_legs' => 1,
            'winner_id' => $smith->id,
            'loser_id' => $littler->id,
            'status' => 'completed',
        ]);
        // Beau 2:0 Luke Littler
        GameMatch::create([
            'tournament_id' => $tournament->id,
            'tournament_group_id' => $groupB->id,
            'bracket_type' => 'group',
            'round' => 3,
            'match_number' => 6,
            'player1_id' => $beau->id,
            'player2_id' => $littler->id,
            'player1_legs' => 2,
            'player2_legs' => 0,
            'winner_id' => $beau->id,
            'loser_id' => $littler->id,
            'status' => 'completed',
        ]);

        // 1. Ověření endpointu playoffSetup
        $setupResp = $this->getJson(route('tournaments.groups.playoffSetup', $tournament->id));
        $setupResp->assertOk();
        $setupResp->assertJson(['success' => true]);

        $groupStandings = $setupResp->json('group_standings');
        $this->assertCount(2, $groupStandings);

        // Skupina A pořadí: Gerwyn (4b, rank 1), Fallon (2b, rank 2), Luke H (0b, rank 3)
        $grpAPlayers = $groupStandings[0]['players'];
        $this->assertEquals($gerwyn->id, $grpAPlayers[0]['id']);
        $this->assertEquals(1, $grpAPlayers[0]['rank']);
        $this->assertEquals(4, $grpAPlayers[0]['points']);

        $this->assertEquals($fallon->id, $grpAPlayers[1]['id']);
        $this->assertEquals(2, $grpAPlayers[1]['rank']);
        $this->assertEquals(2, $grpAPlayers[1]['points']);

        $this->assertEquals($lukeH->id, $grpAPlayers[2]['id']);
        $this->assertEquals(3, $grpAPlayers[2]['rank']);
        $this->assertEquals(0, $grpAPlayers[2]['points']);

        // Skupina B pořadí: Smith (4b, rank 1), Beau (2b, rank 2), Littler (0b, rank 3)
        $grpBPlayers = $groupStandings[1]['players'];
        $this->assertEquals($smith->id, $grpBPlayers[0]['id']);
        $this->assertEquals(1, $grpBPlayers[0]['rank']);
        $this->assertEquals(4, $grpBPlayers[0]['points']);

        $this->assertEquals($beau->id, $grpBPlayers[1]['id']);
        $this->assertEquals(2, $grpBPlayers[1]['rank']);
        $this->assertEquals(2, $grpBPlayers[1]['points']);

        $this->assertEquals($littler->id, $grpBPlayers[2]['id']);
        $this->assertEquals(3, $grpBPlayers[2]['rank']);
        $this->assertEquals(0, $grpBPlayers[2]['points']);

        // 2. Ověření zobrazení v Blade šabloně skupin (groups.show)
        $showResp = $this->get(route('tournaments.groups.show', $tournament->id));
        $showResp->assertOk();
        $showResp->assertSee('4 b.');
        $showResp->assertSee('2 b.');
        $showResp->assertSee('Gerwyn Price');
        $showResp->assertSee('Michael Smith');

        // 3. Ověření vrácení group_results při ukládání zápasu přes AJAX
        $updateMatchResp = $this->putJson("/matches/{$matchFallonLuke->id}", [
            'player1_legs' => 2,
            'player2_legs' => 1,
            'status' => 'completed',
        ]);
        $updateMatchResp->assertOk();
        $updateMatchResp->assertJsonPath('success', true);
        $this->assertNotEmpty($updateMatchResp->json('group_results'));

        // 4. Vygenerování playoff pavouka
        $genResp = $this->postJson(route('tournaments.groups.generatePlayoff', $tournament->id), [
            'bracket_size' => 8,
            'bracket_type' => 'single',
        ]);
        $genResp->assertOk();
        $genResp->assertJson(['success' => true]);

        // 5. Ověření obrazovky nasazování do pavouka (tournaments.play)
        $playResp = $this->get(route('tournaments.play', $tournament->id));
        $playResp->assertOk();

        // Ověření správných popisků v dropdownu: "Jméno Hráče (Skupina X – X. místo, X b.)"
        $playResp->assertSee('Gerwyn Price (Skupina A – 1. místo, 4 b.)');
        $playResp->assertSee('Fallon Sherrock (Skupina A – 2. místo, 2 b.)');
        $playResp->assertSee('Luke Humphries (Skupina A – 3. místo, 0 b.)');
        $playResp->assertSee('Michael Smith (Skupina B – 1. místo, 4 b.)');
        $playResp->assertSee('Beau Greaves (Skupina B – 2. místo, 2 b.)');
        $playResp->assertSee('Luke Littler (Skupina B – 3. místo, 0 b.)');
    }
}
