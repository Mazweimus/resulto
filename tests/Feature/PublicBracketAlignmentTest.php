<?php

namespace Tests\Feature;

use App\Models\GameMatch;
use App\Models\Player;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicBracketAlignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_tournament_renders_properly_aligned_double_elimination_bracket(): void
    {
        $admin = User::factory()->create();

        // Vytvoříme turnaj typu Double Elimination
        $tournament = Tournament::create([
            'name' => 'Mistrovství Milevsko',
            'date' => now()->toDateString(),
            'status' => 'ongoing',
            'format' => 'double_elimination',
            'game_mode' => '501',
            'checkout_mode' => 'double_out',
            'counts_for_ranking' => true,
            'season_year' => 2026,
            'best_of_legs' => 3,
        ]);

        $p1 = Player::create(['name' => 'Karel Novak', 'gender' => 'male']);
        $p2 = Player::create(['name' => 'Petr Svoboda', 'gender' => 'male']);
        $p3 = Player::create(['name' => 'Jan Dvorak', 'gender' => 'male']);
        $p4 = Player::create(['name' => 'Tomas Cerny', 'gender' => 'male']);

        $tournament->players()->attach([$p1->id, $p2->id, $p3->id, $p4->id]);
        $tournament->generateDoubleEliminationMatches([$p1->id, $p2->id, $p3->id, $p4->id]);

        // Veřejné zobrazení pro hosta (nepřihlášený divák)
        $response = $this->get('/turnaj/' . $tournament->id);

        $response->assertStatus(200);
        $response->assertSee('Vyřazovací pavouk (Playoff)');
        
        // Ověření oddělených sekcí a záložek
        $response->assertSee('Pavouk A (Winners Bracket)');
        $response->assertSee('Pavouk B (Losers Bracket)');
        $response->assertSee('Grand Finále');
        $response->assertSee('Kompletní zobrazení (A, B a Finále)');

        // Ověření CSS tříd pro zarovnání pavouka (tree layout)
        $response->assertSee('bracket-scroll-wrapper');
        $response->assertSee('bracket-container');
        $response->assertSee('bracket-round');
        $response->assertSee('bracket-round-matches');
        $response->assertSee('header-winners');
        $response->assertSee('header-losers');

        // Ověření, že divák NEMÁ editační tlačítka administrátora
        $response->assertDontSee('data-bs-target="#scoreModal', false);
        $response->assertDontSee('Zapsat výsledek');
    }

    public function test_public_homepage_renders_aligned_bracket_when_tournament_active(): void
    {
        $tournament = Tournament::create([
            'name' => 'Aktivní Turnaj Darts',
            'date' => now()->toDateString(),
            'status' => 'ongoing',
            'format' => 'free_double_elimination',
            'bracket_size' => 8,
            'counts_for_ranking' => true,
            'season_year' => 2026,
            'best_of_legs' => 3,
        ]);

        (new \App\Services\TournamentService())->generateFreeDoubleBracket($tournament, 8);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Aktivní Turnaj Darts');
        $response->assertSee('bracket-container');
        $response->assertSee('Pavouk A (Winners Bracket)');
        $response->assertSee('Pavouk B (Losers Bracket)');
    }

    public function test_drop_to_losers_bracket_numbering_displayed_in_winners_and_losers_bracket(): void
    {
        $admin = User::factory()->create();

        $tournament = Tournament::create([
            'name' => 'Double Elimination Turnaj Propad',
            'date' => now()->toDateString(),
            'status' => 'ongoing',
            'format' => 'double_elimination',
            'game_mode' => '501',
            'checkout_mode' => 'double_out',
            'counts_for_ranking' => true,
            'season_year' => 2026,
            'best_of_legs' => 3,
        ]);

        $players = [];
        for ($i = 1; $i <= 8; $i++) {
            $players[] = Player::create(['name' => "Hráč {$i}", 'gender' => 'male'])->id;
        }

        $tournament->players()->attach($players);
        $tournament->generateDoubleEliminationMatches($players);

        // 1. Veřejné zobrazení
        $publicResponse = $this->get('/turnaj/' . $tournament->id);
        $publicResponse->assertStatus(200);

        // Ověření, že v Pavouku A je ukázáno číslo pozice propadu do B (např. B: [1], B: [2])
        $publicResponse->assertSee('B: [1]');
        $publicResponse->assertSee('B: [2]');
        $publicResponse->assertSee('B: [3]');
        $publicResponse->assertSee('B: [4]');

        // Ověření, že v Pavouku B je pozice propadu označena stejnou číslicí
        $publicResponse->assertSee('[1]');
        $publicResponse->assertSee('[2]');
        $publicResponse->assertSee('Poražený z A [1]');
        $publicResponse->assertSee('Poražený z A [2]');

        // 2. Administrační zobrazení
        $adminResponse = $this->actingAs($admin)->get('/admin/turnaje/' . $tournament->id . '/pavouk');
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('B: [1]');
        $adminResponse->assertSee('Poražený z A [1]');
    }
}
