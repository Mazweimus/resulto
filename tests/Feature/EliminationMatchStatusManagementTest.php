<?php

namespace Tests\Feature;

use App\Models\GameMatch;
use App\Models\Player;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EliminationMatchStatusManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Tournament $tournament;
    private Player $p1;
    private Player $p2;
    private Player $p3;
    private Player $p4;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'email' => 'admin@milevskaliga.cz',
        ]);

        $this->p1 = Player::create(['name' => 'Adam První', 'gender' => 'male']);
        $this->p2 = Player::create(['name' => 'Bohumil Druhý', 'gender' => 'male']);
        $this->p3 = Player::create(['name' => 'Cyril Třetí', 'gender' => 'male']);
        $this->p4 = Player::create(['name' => 'David Čtvrtý', 'gender' => 'male']);

        // Create a 4-player Double Elimination tournament
        $this->actingAs($this->admin)->post(route('tournaments.store'), [
            'name' => 'Testovací Turnaj Eliminace',
            'season_year' => 2026,
            'date' => now()->toDateString(),
            'format' => 'double_elimination',
            'game_mode' => '501',
            'checkout_mode' => 'double_out',
            'best_of_legs' => 3,
            'player_ids' => [$this->p1->id, $this->p2->id, $this->p3->id, $this->p4->id],
        ]);

        $this->tournament = Tournament::where('name', 'Testovací Turnaj Eliminace')->firstOrFail();
    }

    public function test_elimination_admin_view_renders_status_dropdown_and_modal_radios(): void
    {
        $match = $this->tournament->matches()
            ->where('bracket_type', 'winners')
            ->where('round', 1)
            ->whereNotNull('player1_id')
            ->whereNotNull('player2_id')
            ->firstOrFail();

        $response = $this->actingAs($this->admin)->get(route('tournaments.play', $this->tournament->id));

        $response->assertStatus(200);
        // Assert status dropdown button exists
        $response->assertSee('matchStatusDropdown' . $match->id, false);
        $response->assertSee('set-bracket-match-status', false);
        $response->assertSee('data-status="pending"', false);
        $response->assertSee('data-status="in_progress"', false);
        $response->assertSee('data-status="completed"', false);

        // Assert modal radio buttons exist
        $response->assertSee('modal-status-pending-' . $match->id, false);
        $response->assertSee('modal-status-in-progress-' . $match->id, false);
        $response->assertSee('modal-status-completed-' . $match->id, false);
    }

    public function test_admin_can_toggle_elimination_match_to_in_progress_and_back_to_pending(): void
    {
        $match = $this->tournament->matches()
            ->where('bracket_type', 'winners')
            ->where('round', 1)
            ->whereNotNull('player1_id')
            ->whereNotNull('player2_id')
            ->firstOrFail();

        // 1. Switch to in_progress
        $response = $this->actingAs($this->admin)->putJson(route('matches.update', $match->id), [
            'status' => 'in_progress',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'match' => [
                'id' => $match->id,
                'status' => 'in_progress',
                'status_label' => 'Právě se hraje',
                'winner_id' => null,
                'loser_id' => null,
            ],
        ]);

        $match->refresh();
        $this->assertEquals('in_progress', $match->status);
        $this->assertNull($match->winner_id);
        $this->assertNull($match->loser_id);

        // 2. View renders live match indicator
        $viewResponse = $this->actingAs($this->admin)->get(route('tournaments.play', $this->tournament->id));
        $viewResponse->assertSee('Právě se hraje');
        $viewResponse->assertSee('Hraje se &bull; Zadat skóre', false);

        // 3. Switch back to pending
        $respPending = $this->actingAs($this->admin)->putJson(route('matches.update', $match->id), [
            'status' => 'pending',
        ]);

        $respPending->assertStatus(200);
        $match->refresh();
        $this->assertEquals('pending', $match->status);
        $this->assertEquals(0, $match->player1_legs);
        $this->assertEquals(0, $match->player2_legs);
    }

    public function test_admin_can_complete_match_and_reopen_it_clearing_downstream(): void
    {
        $match = $this->tournament->matches()
            ->where('bracket_type', 'winners')
            ->where('round', 1)
            ->whereNotNull('player1_id')
            ->whereNotNull('player2_id')
            ->firstOrFail();

        $nextMatch = GameMatch::find($match->next_match_id);
        $this->assertNotNull($nextMatch);

        // 1. Complete match with 2:1 win for player 1
        $response = $this->actingAs($this->admin)->put(route('matches.update', $match->id), [
            'status' => 'completed',
            'player1_legs' => 2,
            'player2_legs' => 1,
        ]);

        $response->assertSessionHas('success');
        $match->refresh();
        $this->assertEquals('completed', $match->status);
        $this->assertEquals($match->player1_id, $match->winner_id);
        $this->assertEquals($match->player2_id, $match->loser_id);

        // Check winner advanced to next match
        $nextMatch->refresh();
        $slotField = ($match->next_match_slot === 1) ? 'player1_id' : 'player2_id';
        $this->assertEquals($match->player1_id, $nextMatch->$slotField);

        // 2. Re-open match back to in_progress (e.g. mistake correction)
        $respReopen = $this->actingAs($this->admin)->putJson(route('matches.update', $match->id), [
            'status' => 'in_progress',
        ]);

        $respReopen->assertStatus(200);
        $match->refresh();
        $this->assertEquals('in_progress', $match->status);
        $this->assertNull($match->winner_id);
        $this->assertNull($match->loser_id);

        // Assert downstream match was cleared!
        $nextMatch->refresh();
        $this->assertNull($nextMatch->$slotField);
    }

    public function test_elimination_match_cannot_be_completed_with_tie_or_zero_zero(): void
    {
        $match = $this->tournament->matches()
            ->where('bracket_type', 'winners')
            ->where('round', 1)
            ->whereNotNull('player1_id')
            ->whereNotNull('player2_id')
            ->firstOrFail();

        // 1. Try to complete with 0:0
        $respZero = $this->actingAs($this->admin)->putJson(route('matches.update', $match->id), [
            'status' => 'completed',
            'player1_legs' => 0,
            'player2_legs' => 0,
        ]);

        $respZero->assertStatus(422);
        $respZero->assertJson([
            'success' => false,
            'message' => 'Pro dokončení vyřazovacího zápasu musíte zadat výsledek (jeden z hráčů musí zvítězit).',
        ]);

        // 2. Try to complete with 1:1 tie
        $respTie = $this->actingAs($this->admin)->putJson(route('matches.update', $match->id), [
            'status' => 'completed',
            'player1_legs' => 1,
            'player2_legs' => 1,
        ]);

        $respTie->assertStatus(422);
        $respTie->assertJson([
            'success' => false,
            'message' => 'Vyřazovací zápas nemůže skončit remízou. Jeden z hráčů musí zvítězit.',
        ]);
    }

    public function test_entering_score_for_in_progress_match_automatically_transitions_to_completed(): void
    {
        $match = $this->tournament->matches()
            ->where('bracket_type', 'winners')
            ->where('round', 1)
            ->whereNotNull('player1_id')
            ->whereNotNull('player2_id')
            ->firstOrFail();

        // 1. Nastavíme zápas na "Právě se hraje" (in_progress)
        $this->actingAs($this->admin)->putJson(route('matches.update', $match->id), [
            'status' => 'in_progress',
        ])->assertStatus(200);

        $match->refresh();
        $this->assertEquals('in_progress', $match->status);

        // 2. Admin zadá výsledek 2:0 v administraci (i kdyby formulář posílal starý status in_progress)
        $response = $this->actingAs($this->admin)->putJson(route('matches.update', $match->id), [
            'player1_legs' => 2,
            'player2_legs' => 0,
            'status' => 'in_progress',
        ]);

        $response->assertStatus(200);
        $match->refresh();

        // Status musí automaticky přejít na 'completed', vítěz a poražený musí být nastaveni
        $this->assertEquals('completed', $match->status);
        $this->assertEquals($match->player1_id, $match->winner_id);
        $this->assertEquals($match->player2_id, $match->loser_id);

        // Vítěz musel postoupit do navazujícího zápasu
        $nextMatch = GameMatch::find($match->next_match_id);
        $this->assertNotNull($nextMatch);
        $slotField = ($match->next_match_slot === 1) ? 'player1_id' : 'player2_id';
        $this->assertEquals($match->player1_id, $nextMatch->$slotField);
    }
}
