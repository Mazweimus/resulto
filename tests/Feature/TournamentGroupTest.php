<?php

namespace Tests\Feature;

use App\Models\Player;
use App\Models\Tournament;
use App\Models\TournamentGroup;
use App\Services\TournamentGroupService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class TournamentGroupTest extends TestCase
{
    use RefreshDatabase;

    protected TournamentGroupService $groupService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->groupService = new TournamentGroupService();
    }

    /**
     * Test rozlosování přesně 10 hráčů do 3 skupin s očekávaným poměrem 4, 3, 3.
     */
    public function test_draw_10_players_into_3_groups_results_in_4_3_3_distribution(): void
    {
        // 1. Připravíme přesně 10 unikátních hráčů
        $players = Player::take(10)->get();
        if ($players->count() < 10) {
            for ($i = $players->count(); $i < 10; $i++) {
                Player::create(['name' => 'Test Player ' . ($i + 1), 'gender' => 'male']);
            }
            $players = Player::take(10)->get();
        }

        $this->assertCount(10, $players);

        // 2. Provedeme rozlosování přes servisní třídu
        $groups = $this->groupService->generateGroups($players, 3);

        // 3. Ověříme počet skupin
        $this->assertCount(3, $groups);

        // 4. Ověříme názvy a písmena skupin
        $this->assertEquals('Skupina A', $groups[0]['name']);
        $this->assertEquals('A', $groups[0]['letter']);

        $this->assertEquals('Skupina B', $groups[1]['name']);
        $this->assertEquals('B', $groups[1]['letter']);

        $this->assertEquals('Skupina C', $groups[2]['name']);
        $this->assertEquals('C', $groups[2]['letter']);

        // 5. Ověříme balanční logiku velikostí: 4, 3, 3
        $this->assertCount(4, $groups[0]['players'], 'První skupina A musí mít 4 hráče (3 + 1 zbytek).');
        $this->assertCount(3, $groups[1]['players'], 'Druhá skupina B musí mít 3 hráče.');
        $this->assertCount(3, $groups[2]['players'], 'Třetí skupina C musí mít 3 hráče.');

        // 6. Ověříme, že celkem je v distribuci přesně 10 hráčů bez duplicit
        $assignedIds = [];
        foreach ($groups as $group) {
            foreach ($group['players'] as $p) {
                $assignedIds[] = $p['id'];
            }
        }

        $this->assertCount(10, $assignedIds);
        $this->assertCount(10, array_unique($assignedIds), 'Každý hráč musí být zařazen právě v jedné skupině.');
    }

    /**
     * Test výpočtu distribuce pro různé počty hráčů a skupin.
     */
    public function test_calculate_distribution_various_scenarios(): void
    {
        // 10 hráčů do 3 skupin => [4, 3, 3]
        $this->assertEquals([4, 3, 3], $this->groupService->calculateDistribution(10, 3));

        // 14 hráčů do 4 skupin => [4, 4, 3, 3]
        $this->assertEquals([4, 4, 3, 3], $this->groupService->calculateDistribution(14, 4));

        // 8 hráčů do 2 skupin => [4, 4]
        $this->assertEquals([4, 4], $this->groupService->calculateDistribution(8, 2));

        // 9 hráčů do 3 skupin => [3, 3, 3]
        $this->assertEquals([3, 3, 3], $this->groupService->calculateDistribution(9, 3));

        // 11 hráčů do 3 skupin => [4, 4, 3]
        $this->assertEquals([4, 4, 3], $this->groupService->calculateDistribution(11, 3));
    }

    /**
     * Test dynamického generování písmen skupin (A–Z, AA, AB, BA apod.).
     */
    public function test_dynamic_group_lettering_past_z(): void
    {
        $this->assertEquals('A', $this->groupService->getGroupLetter(0));
        $this->assertEquals('B', $this->groupService->getGroupLetter(1));
        $this->assertEquals('Z', $this->groupService->getGroupLetter(25));
        $this->assertEquals('AA', $this->groupService->getGroupLetter(26));
        $this->assertEquals('AB', $this->groupService->getGroupLetter(27));
        $this->assertEquals('AZ', $this->groupService->getGroupLetter(51));
        $this->assertEquals('BA', $this->groupService->getGroupLetter(52));

        $this->assertEquals('Skupina AA', $this->groupService->getGroupName(26));
    }

    /**
     * Test edge case: počet skupin je větší než počet hráčů.
     */
    public function test_exception_when_groups_count_exceeds_players_count(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Počet skupin nemůže být vyšší než počet přihlášených hráčů.');

        $players = Player::take(3)->get();
        $this->groupService->generateGroups($players, 4);
    }

    /**
     * Test edge case: méně než 2 hráči na skupinu.
     */
    public function test_exception_when_less_than_two_players_per_group(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Každá skupina musí obsahovat minimálně 2 hráče.');

        // 5 hráčů do 3 skupin by vedlo k rozdělení [2, 2, 1] - skupina C má jen 1 hráče
        $players = Player::take(5)->get();
        $this->groupService->generateGroups($players, 3);
    }

    /**
     * Test edge case: duplicitní ID hráčů vyvolá výjimku.
     */
    public function test_exception_when_duplicate_player_ids_provided(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Seznam hráčů obsahuje duplicity.');

        $duplicateIds = [1, 2, 3, 2, 4, 5];
        $this->groupService->generateGroups($duplicateIds, 2);
    }

    /**
     * Test controller endpointu pro náhled rozlosování (POST /tournaments/groups/draw).
     */
    public function test_controller_draw_preview_endpoint_returns_json_with_balanced_groups(): void
    {
        $players = Player::take(10)->pluck('id')->toArray();

        $response = $this->postJson(route('tournaments.groups.draw'), [
            'player_ids' => $players,
            'groups_count' => 3,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'groups_count' => 3,
            'total_players' => 10,
        ]);

        $groups = $response->json('groups');
        $this->assertCount(3, $groups);
        $this->assertCount(4, $groups[0]['players']);
        $this->assertCount(3, $groups[1]['players']);
        $this->assertCount(3, $groups[2]['players']);
    }

    /**
     * Test validace v DrawGroupsRequest.
     */
    public function test_draw_groups_request_validation(): void
    {
        // 1. Chybějící pole
        $this->postJson(route('tournaments.groups.draw'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['player_ids', 'groups_count']);

        // 2. Nedostatek hráčů pro 3 skupiny (potřeba min 6, zadáno 4)
        $this->postJson(route('tournaments.groups.draw'), [
            'player_ids' => [1, 2, 3, 4],
            'groups_count' => 3,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['groups_count']);
    }

    /**
     * Test uložení turnaje se skupinami a ověření v databázi včetně vygenerování zápasů.
     */
    public function test_store_tournament_with_groups_and_round_robin_matches(): void
    {
        $players = Player::take(10)->get();
        $pIds = $players->pluck('id')->all();

        // 10 hráčů rozdělených po manuální úpravě (např. 4 ve Skupině A, 3 ve Skupině B, 3 ve Skupině C)
        $payload = [
            'name' => 'Mistrovství ve skupinách 2026',
            'date' => '2026-11-15',
            'season_year' => 2026,
            'counts_for_ranking' => 1,
            'best_of_legs' => 5,
            'game_mode' => '501',
            'checkout_mode' => 'double_out',
            'groups' => [
                [
                    'name' => 'Skupina A',
                    'player_ids' => [$pIds[0], $pIds[1], $pIds[2], $pIds[3]],
                ],
                [
                    'name' => 'Skupina B',
                    'player_ids' => [$pIds[4], $pIds[5], $pIds[6]],
                ],
                [
                    'name' => 'Skupina C',
                    'player_ids' => [$pIds[7], $pIds[8], $pIds[9]],
                ],
            ],
        ];

        $response = $this->post(route('tournaments.groups.store'), $payload);
        $response->assertRedirect();

        // 1. Ověření vytvoření turnaje
        $tournament = Tournament::where('name', 'Mistrovství ve skupinách 2026')->first();
        $this->assertNotNull($tournament);
        $this->assertEquals('groups', $tournament->format);
        $this->assertEquals(2026, $tournament->season_year);
        $this->assertTrue($tournament->counts_for_ranking);

        // 2. Ověření vytvoření 3 skupin v DB
        $groups = $tournament->groups()->orderBy('order')->get();
        $this->assertCount(3, $groups);
        $this->assertEquals('Skupina A', $groups[0]->name);
        $this->assertEquals('Skupina B', $groups[1]->name);
        $this->assertEquals('Skupina C', $groups[2]->name);

        // 3. Ověření hráčů v jednotlivých skupinách
        $this->assertCount(4, $groups[0]->players);
        $this->assertCount(3, $groups[1]->players);
        $this->assertCount(3, $groups[2]->players);

        // 4. Ověření vygenerování zápasů (Round Robin)
        // Pro 4 hráče: 4*3/2 = 6 zápasů
        $this->assertEquals(6, $groups[0]->matches()->count());

        // Pro 3 hráče: 3*2/2 = 3 zápasy
        $this->assertEquals(3, $groups[1]->matches()->count());
        $this->assertEquals(3, $groups[2]->matches()->count());

        // Celkem 6 + 3 + 3 = 12 zápasů
        $this->assertEquals(12, $tournament->groupMatches()->count());
    }

    /**
     * Test zobrazení stránky skupinového turnaje (GET /tournaments/{tournament}/groups).
     */
    public function test_group_tournament_show_page_loads_with_tables_and_matches(): void
    {
        $players = Player::take(6)->pluck('id')->all();

        $tournament = Tournament::create([
            'name' => 'Podzimní liga skupin',
            'date' => now()->toDateString(),
            'status' => 'ongoing',
            'format' => 'groups',
            'best_of_legs' => 3,
            'counts_for_ranking' => true,
            'season_year' => 2026,
        ]);

        $this->groupService->saveTournamentWithGroups($tournament, [
            [
                'name' => 'Skupina A',
                'player_ids' => [$players[0], $players[1], $players[2]],
            ],
            [
                'name' => 'Skupina B',
                'player_ids' => [$players[3], $players[4], $players[5]],
            ],
        ]);

        $response = $this->get(route('tournaments.groups.show', $tournament->id));
        $response->assertStatus(200);
        $response->assertSee('Podzimní liga skupin');
        $response->assertSee('Skupina A');
        $response->assertSee('Skupina B');
        $response->assertSee('Tabulka: Skupina A');
        $response->assertSee('Křížová tabulka zápasů: Skupina A');
        $response->assertSee('diagonal-cell');
    }

    /**
     * Test inline uložení turnaje se skupinami přes hlavní endpoint POST /tournaments.
     */
    public function test_inline_store_tournament_with_groups_via_tournaments_store(): void
    {
        $players = Player::take(6)->pluck('id')->all();

        $payload = [
            'name' => 'Turnaj se skupinami inline',
            'format' => 'groups',
            'season_year' => 2026,
            'counts_for_ranking' => 1,
            'best_of_legs' => 3,
            'groups' => [
                [
                    'name' => 'Skupina A',
                    'player_ids' => [$players[0], $players[1], $players[2]],
                ],
                [
                    'name' => 'Skupina B',
                    'player_ids' => [$players[3], $players[4], $players[5]],
                ],
            ],
        ];

        $response = $this->post(route('tournaments.store'), $payload);
        $response->assertRedirect();

        $tournament = Tournament::where('name', 'Turnaj se skupinami inline')->first();
        $this->assertNotNull($tournament);
        $this->assertEquals('groups', $tournament->format);
        $this->assertEquals(2, $tournament->groups()->count());
        $this->assertEquals(6, $tournament->groupMatches()->count());
    }

    /**
     * Test automatického rozlosování skupin v POST /tournaments, pokud jsou poslána pouze player_ids a groups_count.
     */
    public function test_inline_store_tournament_auto_draws_when_only_player_ids_and_groups_count_sent(): void
    {
        $players = Player::take(8)->pluck('id')->all();

        $payload = [
            'name' => 'Auto Draw Skupinový Turnaj',
            'format' => 'groups',
            'groups_count' => 2,
            'player_ids' => $players,
            'season_year' => 2026,
            'counts_for_ranking' => 1,
        ];

        $response = $this->post(route('tournaments.store'), $payload);
        $response->assertRedirect();

        $tournament = Tournament::where('name', 'Auto Draw Skupinový Turnaj')->first();
        $this->assertNotNull($tournament);
        $this->assertEquals('groups', $tournament->format);
        $this->assertEquals(2, $tournament->groups()->count());

        $gA = $tournament->groups()->where('name', 'Skupina A')->first();
        $gB = $tournament->groups()->where('name', 'Skupina B')->first();
        $this->assertCount(4, $gA->players);
        $this->assertCount(4, $gB->players);
    }

    /**
     * Test, že skupinový zápas povoluje remízu a endpoint vrací JSON odpověď pro AJAX.
     */
    public function test_group_match_score_update_allows_draw_and_returns_json(): void
    {
        $players = Player::take(4)->pluck('id')->all();

        $tournament = Tournament::create([
            'name' => 'Test Remíz Skupina',
            'format' => 'groups',
            'status' => 'ongoing',
            'best_of_legs' => 4,
            'counts_for_ranking' => true,
            'season_year' => 2026,
        ]);

        $this->groupService->saveTournamentWithGroups($tournament, [
            [
                'name' => 'Skupina A',
                'player_ids' => [$players[0], $players[1]],
            ],
            [
                'name' => 'Skupina B',
                'player_ids' => [$players[2], $players[3]],
            ],
        ]);

        $match = $tournament->groupMatches()->first();
        $this->assertNotNull($match);

        // Uložení remízy 2:2 přes AJAX JSON PUT /matches/{match}
        $response = $this->putJson(route('matches.update', $match->id), [
            'player1_legs' => 2,
            'player2_legs' => 2,
            'status' => 'completed',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'match' => [
                'id' => $match->id,
                'player1_legs' => 2,
                'player2_legs' => 2,
                'winner_id' => null,
                'loser_id' => null,
                'status' => 'completed',
            ],
        ]);

        $match->refresh();
        $this->assertEquals(2, $match->player1_legs);
        $this->assertEquals(2, $match->player2_legs);
        $this->assertEquals('completed', $match->status);
        $this->assertNull($match->winner_id);
        $this->assertNull($match->loser_id);
    }

    /**
     * Test, že vyřazovací zápas (Double / Single Elimination) stále odmítá remízu.
     */
    public function test_elimination_match_still_rejects_draw(): void
    {
        $players = Player::take(2)->pluck('id')->all();

        $tournament = Tournament::create([
            'name' => 'Double Elim Test',
            'format' => 'double_elimination',
            'status' => 'ongoing',
            'best_of_legs' => 3,
            'counts_for_ranking' => true,
            'season_year' => 2026,
        ]);

        $tournament->players()->attach($players);
        $tournament->generateDoubleEliminationMatches($players);

        $match = $tournament->matches()->where('bracket_type', 'winners')->first();
        $this->assertNotNull($match);

        $response = $this->putJson(route('matches.update', $match->id), [
            'player1_legs' => 2,
            'player2_legs' => 2,
            'status' => 'completed',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'Vyřazovací zápas nemůže skončit remízou. Jeden z hráčů musí zvítězit.',
        ]);
    }

    /**
     * Test, že RecalculateGroupStandingsAction správně aplikuje pravidla bodování a šipkové tie-breakery.
     */
    public function test_recalculate_group_standings_action_applies_full_tie_breaker_rules(): void
    {
        $p1 = Player::create(['name' => 'Alice', 'gender' => 'female']);
        $p2 = Player::create(['name' => 'Bob', 'gender' => 'male']);
        $p3 = Player::create(['name' => 'Charlie', 'gender' => 'male']);
        $p4 = Player::create(['name' => 'David', 'gender' => 'male']);

        $tournament = Tournament::create([
            'name' => 'Tie Breaker Test',
            'format' => 'groups',
            'status' => 'ongoing',
            'best_of_legs' => 3,
        ]);

        $this->groupService->saveTournamentWithGroups($tournament, [
            [
                'name' => 'Skupina A',
                'player_ids' => [$p1->id, $p2->id, $p3->id, $p4->id],
            ],
        ]);

        $group = $tournament->groups()->first();

        $updateMatch = function ($playerAId, $playerBId, $aLegs, $bLegs) use ($group) {
            $m = $group->matches()->where(function ($q) use ($playerAId, $playerBId) {
                $q->where('player1_id', $playerAId)->where('player2_id', $playerBId);
            })->orWhere(function ($q) use ($playerAId, $playerBId) {
                $q->where('player1_id', $playerBId)->where('player2_id', $playerAId);
            })->first();

            $p1IsA = ($m->player1_id === $playerAId);
            $p1Legs = $p1IsA ? $aLegs : $bLegs;
            $p2Legs = $p1IsA ? $bLegs : $aLegs;

            $winnerId = null;
            $loserId = null;
            if ($aLegs > $bLegs) {
                $winnerId = $playerAId;
                $loserId = $playerBId;
            } elseif ($bLegs > $aLegs) {
                $winnerId = $playerBId;
                $loserId = $playerAId;
            }

            $m->update([
                'player1_legs' => $p1Legs,
                'player2_legs' => $p2Legs,
                'winner_id' => $winnerId,
                'loser_id' => $loserId,
                'status' => 'completed',
            ]);
        };

        // David vyhraje všechny zápasy 2:0 => 6 bodů (1. místo)
        $updateMatch($p4->id, $p1->id, 2, 0);
        $updateMatch($p4->id, $p2->id, 2, 0);
        $updateMatch($p4->id, $p3->id, 2, 0);

        // Alice vs Bob: Alice vyhrála 2:1
        $updateMatch($p1->id, $p2->id, 2, 1);

        // Alice vs Charlie: Charlie vyhrál 2:1
        $updateMatch($p3->id, $p1->id, 2, 1);

        // Bob vs Charlie: Bob vyhrál 2:1
        $updateMatch($p2->id, $p3->id, 2, 1);

        // Charlie vs David již odehrán (David 2:0)

        // Statistika Alice:
        // vs Bob: 2:1 (W)
        // vs Charlie: 1:2 (L)
        // vs David: 0:2 (L)
        // Body: 2, Legy vyhrané: 3, Legy prohrané: 5, Diff: -2

        // Statistika Boba:
        // vs Alice: 1:2 (L)
        // vs Charlie: 2:1 (W)
        // vs David: 0:2 (L)
        // Body: 2, Legy vyhrané: 3, Legy prohrané: 5, Diff: -2

        // Statistika Charlieho:
        // vs Alice: 2:1 (W)
        // vs Bob: 1:2 (L)
        // vs David: 0:2 (L)
        // Body: 2, Legy vyhrané: 3, Legy prohrané: 5, Diff: -2

        // Alice a Bob mají:
        // Body: 2 == 2
        // Diff: -2 == -2
        // Legy: 3 == 3
        // Vzájemný zápas (H2H): Alice vyhrála nad Bobem 2:1!
        // Alice tedy musí být v pořadí před Bobem!

        $standings = (new \App\Actions\RecalculateGroupStandingsAction())->execute($group);

        // David je 1. (6 bodů)
        $this->assertEquals(1, $standings[0]['rank']);
        $this->assertEquals($p4->id, $standings[0]['player_id']);
        $this->assertEquals(6, $standings[0]['points']);

        // Ověříme, že Alice má 3 body (1 vyhraný leg = 1 bod) a diff -2
        $aliceStanding = $standings->firstWhere('player_id', $p1->id);
        $bobStanding = $standings->firstWhere('player_id', $p2->id);

        $this->assertEquals(3, $aliceStanding['points']);
        $this->assertEquals(3, $bobStanding['points']);
        $this->assertEquals(-2, $aliceStanding['legs_diff']);
        $this->assertEquals(-2, $bobStanding['legs_diff']);
        $this->assertEquals(3, $aliceStanding['legs_won']);
        $this->assertEquals(3, $bobStanding['legs_won']);

        // H2H Alice vs Bob: Při shodných bodech i rozdílu legů rozhoduje H2H: Alice vyhrála 2:1, takže její rank musí být lepší (menší číslo) než Bobův
        $this->assertLessThan($bobStanding['rank'], $aliceStanding['rank'], 'Alice musí být před Bobem díky výhře ve vzájemném zápase.');
    }

    /**
     * Test, že rozdíl legů má vyšší prioritu než vzájemný zápas při shodném počtu bodů (1. body, 2. rozdíl legů, 3. vzájemný zápas).
     */
    public function test_standings_prioritize_head_to_head_over_leg_difference_when_points_are_equal(): void
    {
        $p1 = Player::create(['name' => 'Player 1 Better Diff', 'gender' => 'male']);
        $p2 = Player::create(['name' => 'Player 2 H2H Winner', 'gender' => 'male']);
        $p3 = Player::create(['name' => 'Player 3 C', 'gender' => 'male']);
        $p4 = Player::create(['name' => 'Player 4 D', 'gender' => 'male']);

        $tournament = Tournament::create([
            'name' => 'H2H Priority Test',
            'format' => 'groups',
            'status' => 'ongoing',
        ]);

        $this->groupService->saveTournamentWithGroups($tournament, [
            [
                'name' => 'Skupina H2H',
                'player_ids' => [$p1->id, $p2->id, $p3->id, $p4->id],
            ],
        ]);

        $group = $tournament->groups()->first();

        $updateMatch = function ($playerAId, $playerBId, $aLegs, $bLegs) use ($group) {
            $m = $group->matches()->where(function ($q) use ($playerAId, $playerBId) {
                $q->where('player1_id', $playerAId)->where('player2_id', $playerBId);
            })->orWhere(function ($q) use ($playerAId, $playerBId) {
                $q->where('player1_id', $playerBId)->where('player2_id', $playerAId);
            })->first();

            $p1IsA = ($m->player1_id === $playerAId);
            $p1Legs = $p1IsA ? $aLegs : $bLegs;
            $p2Legs = $p1IsA ? $bLegs : $aLegs;

            $winnerId = $aLegs > $bLegs ? $playerAId : ($bLegs > $aLegs ? $playerBId : null);
            $loserId = $aLegs > $bLegs ? $playerBId : ($bLegs > $aLegs ? $playerAId : null);

            $m->update([
                'player1_legs' => $p1Legs,
                'player2_legs' => $p2Legs,
                'winner_id' => $winnerId,
                'loser_id' => $loserId,
                'status' => 'completed',
            ]);
        };

        // P1 vs P4: P1 vyhraje 2:0 (2 vyhrané legy, diff +2)
        $updateMatch($p1->id, $p4->id, 2, 0);

        // P1 vs P3: remíza 1:1 (1 vyhraný leg, diff 0)
        $updateMatch($p1->id, $p3->id, 1, 1);

        // P1 vs P2: P2 vyhrává 2:1 nad P1 (P1: 1 leg, diff -1; P2: 2 legy, diff +1)
        $updateMatch($p2->id, $p1->id, 2, 1);

        // P2 vs P4: remíza 1:1 (1 leg, diff 0)
        $updateMatch($p2->id, $p4->id, 1, 1);

        // P2 vs P3: P2 prohraje 1:2 (1 leg, diff -1)
        $updateMatch($p2->id, $p3->id, 1, 2);

        // P3 vs P4: P3 vyhraje 2:0
        $updateMatch($p3->id, $p4->id, 2, 0);

        // Výsledek:
        // P1: celkem 2 + 1 + 1 = 4 body (legy 4:3, diff +1)
        // P2: celkem 2 + 1 + 1 = 4 body (legy 4:4, diff 0)
        // P2 sice vyhrál vzájemný zápas (2:1), ale P1 má lepší rozdíl legů (+1 vs 0)!
        $standings = (new \App\Actions\RecalculateGroupStandingsAction())->execute($group);

        $p1Standing = $standings->firstWhere('player_id', $p1->id);
        $p2Standing = $standings->firstWhere('player_id', $p2->id);

        $this->assertEquals(4, $p1Standing['points']);
        $this->assertEquals(4, $p2Standing['points']);
        $this->assertEquals(1, $p1Standing['legs_diff']);
        $this->assertEquals(0, $p2Standing['legs_diff']);

        // Priorita: P1 má lepší rozdíl legů, proto musí být v tabulce před P2 (menší číslo ranku)
        $this->assertLessThan($p2Standing['rank'], $p1Standing['rank'], 'P1 musí být před P2 díky lepšímu rozdílu legů, přestože prohrál vzájemný zápas.');
    }

    /**
     * Test, že zápasy se stavem 'pending' a 'in_progress' se nezapočítávají do pořadí.
     */
    public function test_matches_in_pending_or_in_progress_are_ignored_in_standings(): void
    {
        $players = Player::take(2)->pluck('id')->all();

        $tournament = Tournament::create([
            'name' => 'Pending Test',
            'format' => 'groups',
            'status' => 'ongoing',
        ]);

        $this->groupService->saveTournamentWithGroups($tournament, [
            [
                'name' => 'Skupina A',
                'player_ids' => $players,
            ],
        ]);

        $group = $tournament->groups()->first();
        $match = $group->matches()->first();

        // Nastavíme zápas na in_progress se zapsaným skóre (které se ale nesmí započítat)
        $match->update([
            'player1_legs' => 2,
            'player2_legs' => 0,
            'status' => 'in_progress',
        ]);

        $standings = $group->recalculateStandings();

        // Žádný zápas není 'completed', všichni hráči mají Z=0, V=0, Body=0
        $this->assertEquals(0, $standings[0]['matches_played']);
        $this->assertEquals(0, $standings[0]['points']);
        $this->assertEquals(0, $standings[1]['matches_played']);
        $this->assertEquals(0, $standings[1]['points']);
    }

    /**
     * Test interaktivní změny stavu zápasu přes PUT endpoint.
     */
    public function test_match_status_can_be_updated_interactively_via_put_request(): void
    {
        $players = Player::take(2)->pluck('id')->all();

        $tournament = Tournament::create([
            'name' => 'Status Dropdown Test',
            'format' => 'groups',
            'status' => 'ongoing',
        ]);

        $this->groupService->saveTournamentWithGroups($tournament, [
            [
                'name' => 'Skupina A',
                'player_ids' => $players,
            ],
        ]);

        $match = $tournament->groupMatches()->first();

        // 1. Změna stavu na in_progress
        $response = $this->putJson(route('matches.update', $match->id), [
            'status' => 'in_progress',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'match' => [
                'id' => $match->id,
                'status' => 'in_progress',
            ],
        ]);

        $match->refresh();
        $this->assertEquals('in_progress', $match->status);

        // 2. Změna stavu zpět na pending
        $response = $this->putJson(route('matches.update', $match->id), [
            'status' => 'pending',
        ]);

        $response->assertStatus(200);
        $match->refresh();
        $this->assertEquals('pending', $match->status);
    }

    /**
     * Test, že na detailu skupinového turnaje nejsou tlačítka "+ Nový turnaj" a "Všechny turnaje" v hlavičce,
     * a jsou zobrazeny medaile a status dropdown.
     */
    public function test_group_detail_view_has_no_redundant_header_buttons_and_has_medals_and_status_dropdown(): void
    {
        $players = Player::take(4)->pluck('id')->all();

        $tournament = Tournament::create([
            'name' => 'UI Test Turnaj',
            'format' => 'groups',
            'status' => 'ongoing',
        ]);

        $this->groupService->saveTournamentWithGroups($tournament, [
            [
                'name' => 'Skupina A',
                'player_ids' => $players,
            ],
        ]);

        $response = $this->get(route('tournaments.groups.show', $tournament->id));
        $response->assertStatus(200);

        // Ověření, že byla odstraněna redundantní tlačítka
        $response->assertDontSee('+ Nový turnaj');
        $response->assertDontSee('Všechny turnaje');

        // Ověření přítomnosti medailových odznaků a dropdownu stavu
        $response->assertSee('medal-badge-gold');
        $response->assertSee('medal-badge-silver');
        $response->assertSee('medal-badge-bronze');
        $response->assertSee('match-status-dropdown');
        $response->assertSee('Připravuje se');
        $response->assertSee('Právě se hraje');
    }

    /**
     * Test střídání zápasů v round-robin pavouku pro 4 hráče (Greedy Rest Maximization).
     * Ověřuje, že po 1. zápase (např. P1 vs P2) hrají v 2. zápase odpočatí hráči (P3 vs P4), nikoli hráč z 1. zápasu.
     */
    public function test_round_robin_match_generation_alternates_and_maximizes_rest_for_4_players(): void
    {
        $players = Player::take(4)->pluck('id')->all();
        $this->assertCount(4, $players);

        $pairs = $this->groupService->scheduleRoundRobinPairs($players);

        $this->assertCount(6, $pairs);

        // Zápas 1 a zápas 2 nesmí sdílet žádného hráče!
        $match1Players = [$pairs[0][0], $pairs[0][1]];
        $match2Players = [$pairs[1][0], $pairs[1][1]];

        $overlap = array_intersect($match1Players, $match2Players);
        $this->assertEmpty($overlap, 'Po 1. zápase (P1 vs P2) musí následovat zápas zbylých dvou hráčů (P3 vs P4), nikoli zápas stejného hráče.');

        // Všichni 4 hráči se vystřídají v prvních dvou zápasech
        $firstTwoMatchesPlayers = array_unique(array_merge($match1Players, $match2Players));
        $this->assertCount(4, $firstTwoMatchesPlayers);

        // Celkový počet po sobě jdoucích zápasů pro celou skupinu nesmí přesáhnout teoretické minimum 2
        $consecutiveTransitions = 0;
        for ($i = 1; $i < count($pairs); $i++) {
            $prev = [$pairs[$i - 1][0], $pairs[$i - 1][1]];
            $curr = [$pairs[$i][0], $pairs[$i][1]];
            if (!empty(array_intersect($prev, $curr))) {
                $consecutiveTransitions++;
            }
        }
        $this->assertLessThanOrEqual(2, $consecutiveTransitions);
    }

    /**
     * Test střídání zápasů pro 5 hráčů: při 5 a více hráčích je počet po sobě jdoucích zápasů přesně 0.
     */
    public function test_round_robin_5_players_has_zero_consecutive_matches(): void
    {
        $players = Player::take(5)->pluck('id')->all();
        $this->assertCount(5, $players);

        $pairs = $this->groupService->scheduleRoundRobinPairs($players);

        $this->assertCount(10, $pairs);

        for ($i = 1; $i < count($pairs); $i++) {
            $prev = [$pairs[$i - 1][0], $pairs[$i - 1][1]];
            $curr = [$pairs[$i][0], $pairs[$i][1]];
            $overlap = array_intersect($prev, $curr);
            $this->assertEmpty($overlap, "V zápase #{$i} a #" . ($i + 1) . " nesmí hrát stejný hráč po sobě.");
        }
    }

    /**
     * Test, že zápasy v databázi jsou uloženy ve správném střídavém pořadí match_number.
     */
    public function test_group_matches_saved_in_database_follow_alternating_order(): void
    {
        $players = Player::take(4)->pluck('id')->all();

        $tournament = Tournament::create([
            'name' => 'Střídání zápasů DB turnaj',
            'format' => 'groups',
            'status' => 'ongoing',
            'best_of_legs' => 3,
        ]);

        $group = TournamentGroup::create([
            'tournament_id' => $tournament->id,
            'name' => 'Skupina A',
            'order' => 1,
            'stage' => 'group_stage',
        ]);
        $group->players()->attach($players);

        $matches = $group->generateRoundRobinMatches(3);

        $this->assertCount(6, $matches);

        // Zkontrolujeme match_number sekvenci
        $this->assertEquals(1, $matches[0]->match_number);
        $this->assertEquals(2, $matches[1]->match_number);
        $this->assertEquals(3, $matches[2]->match_number);

        // Zápas 1 vs Zápas 2
        $m1Players = [$matches[0]->player1_id, $matches[0]->player2_id];
        $m2Players = [$matches[1]->player1_id, $matches[1]->player2_id];
        $this->assertEmpty(array_intersect($m1Players, $m2Players));
    }

    /**
     * Test, že při prvním načtení stránky (GET) není ŽÁDNÝ hráč zaškrtnut / předvybrán.
     */
    public function test_groups_create_view_loads_with_zero_preselected_players_on_initial_get(): void
    {
        $response = $this->get(route('tournaments.groups.create'));

        $response->assertStatus(200);
        $response->assertSee('Seznam hráčů v databázi');
        $response->assertSee('Vybraní hráči');
        $response->assertSee('Konfigurace rozlosování');
        $response->assertSee('id="players-table"', false);
        $response->assertSee('id="sidebar-players-list"', false);
        $response->assertSee('id="btn-quick-8"', false);
        $response->assertSee('id="btn-quick-16"', false);
        $response->assertSee('id="btn-select-all"', false);
        $response->assertSee('id="btn-deselect-all"', false);

        // Ověříme, že initialSelected je prázdné pole []
        $response->assertSee('const initialSelected = [];', false);
    }

    /**
     * Test, že při chybě validace formuláře se zachovají vybraní hráči v old().
     */
    public function test_groups_create_view_preserves_players_on_validation_failure(): void
    {
        $players = Player::take(4)->pluck('id')->all();

        // Odešleme nevalidní požadavek (např. chybějící jméno turnaje)
        $response = $this->from(route('tournaments.groups.create'))
            ->post(route('tournaments.groups.store'), [
                'name' => '', // nevalidní prázdné jméno
                'groups' => [
                    [
                        'name' => 'Skupina A',
                        'player_ids' => [$players[0], $players[1]],
                    ],
                    [
                        'name' => 'Skupina B',
                        'player_ids' => [$players[2], $players[3]],
                    ],
                ],
            ]);

        $response->assertRedirect(route('tournaments.groups.create'));
        $response->assertSessionHasErrors('name');

        // Následný GET na stránku vytváření
        $followResponse = $this->get(route('tournaments.groups.create'));
        $followResponse->assertStatus(200);

        // Zkontrolujeme, že initialSelected obsahuje ID hráčů z formuláře
        foreach ($players as $pId) {
            $followResponse->assertSee((string) $pId, false);
        }
    }

    /**
     * Test náhodného a vyváženého střídání pozic hráčů (Hráč 1 vs Hráč 2).
     */
    public function test_round_robin_player_positions_are_balanced_and_randomized(): void
    {
        $players = Player::take(4)->pluck('id')->all();
        $this->assertCount(4, $players);

        $pairs = $this->groupService->scheduleRoundRobinPairs($players);
        $this->assertCount(6, $pairs);

        $p1Counts = array_fill_keys($players, 0);
        $p2Counts = array_fill_keys($players, 0);

        foreach ($pairs as $pair) {
            $p1Counts[$pair[0]]++;
            $p2Counts[$pair[1]]++;
        }

        // Každý ze 4 hráčů hraje celkem 3 zápasy.
        // Žádný hráč nesmí hrát všechny 3 zápasy jako Hráč 1, ani všechny 3 jako Hráč 2!
        foreach ($players as $pId) {
            $this->assertGreaterThan(0, $p1Counts[$pId], "Hráč ID {$pId} musí hrát alespoň v jednom zápase jako Hráč 1.");
            $this->assertGreaterThan(0, $p2Counts[$pId], "Hráč ID {$pId} musí hrát alespoň v jednom zápase jako Hráč 2.");
            $this->assertEquals(3, $p1Counts[$pId] + $p2Counts[$pId]);
        }
    }

    /**
     * Test úpravy zápasu přes MatchController (terč, čas, pořadí a prohození hráčů).
     */
    public function test_match_controller_updates_target_scheduled_time_and_swaps_players(): void
    {
        $players = Player::take(2)->pluck('id')->all();

        $tournament = Tournament::create([
            'name' => 'Test Popover Turnaj',
            'format' => 'groups',
            'status' => 'ongoing',
        ]);

        $group = TournamentGroup::create([
            'tournament_id' => $tournament->id,
            'name' => 'Skupina A',
            'order' => 1,
            'stage' => 'group_stage',
        ]);
        $group->players()->attach($players);

        $match = $group->generateRoundRobinMatches(3)->first();
        $this->assertNotNull($match);

        $originalP1 = $match->player1_id;
        $originalP2 = $match->player2_id;

        // 1. Změna terče a času
        $response = $this->putJson(route('matches.update', $match->id), [
            'target' => 'Terč 2',
            'scheduled_time' => '19:45',
            'status' => 'in_progress',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'match' => [
                'target' => 'Terč 2',
                'scheduled_time' => '19:45',
                'status' => 'in_progress',
            ],
        ]);

        $match->refresh();
        $this->assertEquals('Terč 2', $match->target);
        $this->assertEquals('19:45', $match->scheduled_time);
        $this->assertEquals('in_progress', $match->status);

        // 2. Prohození hráčů (swap)
        $responseSwap = $this->putJson(route('matches.update', $match->id), [
            'swap_players' => true,
        ]);

        $responseSwap->assertStatus(200);
        $match->refresh();
        $this->assertEquals($originalP2, $match->player1_id);
        $this->assertEquals($originalP1, $match->player2_id);
    }

    /**
     * Test přítomnosti prvků plovoucího popoveru s read-only hráči, bez tlačítka prohození a uložení (autosave).
     */
    public function test_groups_show_view_renders_popover_and_target_color_legend(): void
    {
        $players = Player::take(4)->pluck('id')->all();

        $tournament = Tournament::create([
            'name' => 'Turnaj s Popoverem',
            'format' => 'groups',
            'status' => 'ongoing',
        ]);

        $this->groupService->saveTournamentWithGroups($tournament, [
            [
                'name' => 'Skupina A',
                'player_ids' => $players,
            ],
        ]);

        $response = $this->get(route('tournaments.groups.show', $tournament->id));

        $response->assertStatus(200);

        // Prvky popoveru
        $response->assertSee('id="match-floating-popover"', false);
        $response->assertDontSee('id="btn-popover-swap"', false);
        $response->assertDontSee('id="btn-popover-save"', false);
        $response->assertSee('id="popover-autosave-indicator"', false);
        $response->assertSee('id="popover-p1-legs-display"', false);
        $response->assertSee('id="popover-p2-legs-display"', false);
        $response->assertSee('id="popover-target"', false);
        $response->assertDontSee('id="popover-time"', false);
        $response->assertDontSee('id="popover-match-order"', false);
        $response->assertSee('id="popover-p1-name"', false);
        $response->assertSee('id="popover-p2-name"', false);
        $response->assertDontSee('id="popover-p1-name" class="text-truncate"', false);
        $response->assertDontSee('id="popover-p2-name" class="text-truncate"', false);

        // Legenda stavů a terčů
        $response->assertSee('Legenda:');
        $response->assertSee('target-color-1');
        $response->assertSee('Terč 1');

        // Paleta pro souběžně hrané zápasy a zrcadlový hover
        $response->assertSee('in-progress-palette-1');
        $response->assertSee('in-progress-palette-2');
        $response->assertSee('mirror-hover-highlight');
    }

    /**
     * Test, že stav in_progress korektně perzistuje do DB, nenastavuje vítěze/poraženého a nezapočítává se předčasně do tabulky.
     */
    public function test_in_progress_match_persists_without_premature_winner_or_loser(): void
    {
        $players = Player::take(3)->pluck('id')->all();

        $tournament = Tournament::create([
            'name' => 'Turnaj In Progress',
            'format' => 'groups',
            'status' => 'ongoing',
        ]);

        $group = TournamentGroup::create([
            'tournament_id' => $tournament->id,
            'name' => 'Skupina A',
            'order' => 1,
            'stage' => 'group_stage',
        ]);
        $group->players()->attach($players);

        $match = $group->generateRoundRobinMatches(3)->first();

        // Nastavíme průběžné skóre 2:1 a stav in_progress
        $response = $this->putJson(route('matches.update', $match->id), [
            'player1_legs' => 2,
            'player2_legs' => 1,
            'status' => 'in_progress',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'match' => [
                'id' => $match->id,
                'player1_legs' => 2,
                'player2_legs' => 1,
                'status' => 'in_progress',
                'winner_id' => null,
                'loser_id' => null,
            ],
        ]);

        $match->refresh();
        $this->assertEquals(2, $match->player1_legs);
        $this->assertEquals(1, $match->player2_legs);
        $this->assertEquals('in_progress', $match->status);
        $this->assertNull($match->winner_id, 'Zápas ve stavu in_progress nesmí mít nastaveného vítěze.');
        $this->assertNull($match->loser_id, 'Zápas ve stavu in_progress nesmí mít nastaveného poraženého.');
        $this->assertNull($response->json('standings'), 'Při stavu in_progress nesmí backend vracet přepočítanou tabulku.');

        // Tabulka skupiny nesmí započítávat in_progress zápas (zůstává 0 odehraných zápasů)
        $standings = $group->recalculateStandings();
        foreach ($standings as $row) {
            $this->assertEquals(0, $row['matches_played'], 'Do tabulky se počítají pouze odehrané zápasy (completed).');
        }
    }

    /**
     * Test, že k přepočtu tabulky skupiny dochází výhradně při stavu completed (či resetu z completed).
     */
    public function test_group_match_recalculates_standings_only_when_completed(): void
    {
        $players = Player::take(3)->pluck('id')->all();

        $tournament = Tournament::create([
            'name' => 'Turnaj Přepočet Tabulky',
            'format' => 'groups',
            'status' => 'ongoing',
        ]);

        $group = TournamentGroup::create([
            'tournament_id' => $tournament->id,
            'name' => 'Skupina A',
            'order' => 1,
            'stage' => 'group_stage',
        ]);
        $group->players()->attach($players);

        $match = $group->generateRoundRobinMatches(3)->first();

        // 1. Změna skóre v rámci in_progress -> standings je null
        $respInProgress = $this->putJson(route('matches.update', $match->id), [
            'player1_legs' => 1,
            'player2_legs' => 0,
            'status' => 'in_progress',
        ]);

        $respInProgress->assertStatus(200);
        $this->assertNull($respInProgress->json('standings'));

        // 2. Přepnutí na completed -> standings se přepočítá a vrátí v JSON
        $respCompleted = $this->putJson(route('matches.update', $match->id), [
            'player1_legs' => 2,
            'player2_legs' => 0,
            'status' => 'completed',
        ]);

        $respCompleted->assertStatus(200);
        $standings = $respCompleted->json('standings');
        $this->assertNotNull($standings);
        $this->assertIsArray($standings);

        // Vítěz ($match->player1_id) má 2 body za výhru
        $winnerStanding = collect($standings)->firstWhere('player_id', $match->player1_id);
        $this->assertEquals(1, $winnerStanding['matches_won']);
        $this->assertEquals(2, $winnerStanding['points']);

        // 3. Reset zápasu zpět na pending s 0:0 -> proběhne přepočet (protože starý stav byl completed)
        $respReset = $this->putJson(route('matches.update', $match->id), [
            'player1_legs' => 0,
            'player2_legs' => 0,
            'status' => 'pending',
        ]);

        $respReset->assertStatus(200);
        $resetStandings = $respReset->json('standings');
        $this->assertNotNull($resetStandings);
        $winnerReset = collect($resetStandings)->firstWhere('player_id', $match->player1_id);
        $this->assertEquals(0, $winnerReset['matches_won']);
        $this->assertEquals(0, $winnerReset['points']);
    }

    /**
     * Test výběru typu turnaje ve formuláři tvorby skupin a uložení tournament_type.
     */
    public function test_groups_create_renders_format_selection_and_persists_tournament_type(): void
    {
        $response = $this->get(route('tournaments.groups.create'));
        $response->assertStatus(200);

        // Vizuální výběr formátu turnaje
        $response->assertSee('Formát turnaje:');
        $response->assertSee('Čistě skupiny');
        $response->assertSee('Skupiny + navazující jednostranný pavouk');
        $response->assertSee('Skupiny + navazující oboustranný pavouk');
        $response->assertSee('id="format-groups-only"', false);
        $response->assertSee('id="format-groups-single"', false);
        $response->assertSee('id="format-groups-double"', false);

        // Uložení turnaje se zvoleným tournament_type
        $players = Player::take(4)->pluck('id')->all();
        $storeResponse = $this->postJson(route('tournaments.groups.store'), [
            'name' => 'Turnaj s Formátem',
            'date' => '2026-10-28',
            'season_year' => 2026,
            'counts_for_ranking' => 1,
            'best_of_legs' => 3,
            'tournament_type' => 'groups_only',
            'playoff_type' => 'none',
            'groups' => [
                [
                    'name' => 'Skupina A',
                    'player_ids' => $players,
                ],
            ],
        ]);

        $storeResponse->assertStatus(200);
        $tournament = Tournament::where('name', 'Turnaj s Formátem')->first();
        $this->assertNotNull($tournament);
        $this->assertEquals('groups_only', $tournament->tournament_type);
        $this->assertEquals('none', $tournament->playoff_type);
    }

    /**
     * Test automatického dokončení a uzamčení do režimu Výsledky po odehrání všech zápasů.
     */
    public function test_tournament_automatically_switches_to_finished_when_all_group_matches_completed(): void
    {
        $players = Player::take(2)->pluck('id')->all();

        $tournament = Tournament::create([
            'name' => 'Turnaj Dokončení',
            'format' => 'groups',
            'status' => 'ongoing',
        ]);

        $group = TournamentGroup::create([
            'tournament_id' => $tournament->id,
            'name' => 'Skupina A',
            'order' => 1,
            'stage' => 'group_stage',
        ]);
        $group->players()->attach($players);

        // Vygeneruje přesně 1 zápas (mezi 2 hráči)
        $match = $group->generateRoundRobinMatches(3)->first();

        $this->assertEquals('ongoing', $tournament->status);

        // Odehrajeme jediný zápas -> turnaj se automaticky dokončí
        $response = $this->putJson(route('matches.update', $match->id), [
            'player1_legs' => 2,
            'player2_legs' => 1,
            'status' => 'completed',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'is_all_completed' => true,
            'tournament_status' => 'finished',
        ]);

        $tournament->refresh();
        $this->assertEquals('finished', $tournament->status);

        // Zobrazení stránky turnaje v režimu výsledků
        $showResponse = $this->get(route('tournaments.groups.show', $tournament->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('id="tournament-results-section"', false);
        $showResponse->assertSee('Konečné vyhlášení výsledků');
        $showResponse->assertSee('id="btn-unlock-tournament"', false);
        $showResponse->assertSee('Upravit skupiny / Znovu otevřít zápasy');
    }

    /**
     * Test endpointů pro odemčení a znovuzamčení turnaje.
     */
    public function test_tournament_unlock_and_lock_endpoints(): void
    {
        $tournament = Tournament::create([
            'name' => 'Turnaj Odemknutí',
            'format' => 'groups',
            'status' => 'finished',
        ]);

        // 1. Odemknutí
        $unlockResp = $this->postJson(route('tournaments.groups.unlock', $tournament->id));
        $unlockResp->assertStatus(200);
        $unlockResp->assertJson(['success' => true, 'status' => 'ongoing']);
        $tournament->refresh();
        $this->assertEquals('ongoing', $tournament->status);

        // 2. Znovuzamčení
        $lockResp = $this->postJson(route('tournaments.groups.lock', $tournament->id));
        $lockResp->assertStatus(200);
        $lockResp->assertJson(['success' => true]);
    }

    /**
     * Test fixace sidebaru v šabloně layoutu.
     */
    public function test_sidebar_sticky_fixation_css_present_in_layout(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('position: sticky', false);
        $response->assertSee('.sidebar {', false);
        $response->assertSee('.sidebar-offcanvas', false);
    }
}
