<?php

namespace Tests\Feature;

use App\Models\GameMatch;
use App\Models\Player;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicLiveSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_tournament_pages_contain_live_sync_attributes(): void
    {
        $tournament = Tournament::create([
            'name' => 'Milevská liga Open 2026',
            'date' => now(),
            'season_year' => 2026,
            'format' => 'single_elimination',
            'best_of_legs' => 3,
            'status' => 'ongoing',
        ]);

        $responseHome = $this->get('/');
        $responseHome->assertStatus(200);
        $responseHome->assertSee('id="public-live-content"', false);
        $responseHome->assertSee('data-live-endpoint=', false);
        $responseHome->assertSee('data-version=', false);

        $responseShow = $this->get("/turnaj/{$tournament->id}");
        $responseShow->assertStatus(200);
        $responseShow->assertSee('id="public-live-content"', false);
        $responseShow->assertSee(route('public.tournament.live-check', $tournament), false);
    }

    public function test_live_check_returns_false_when_version_is_current(): void
    {
        $tournament = Tournament::create([
            'name' => 'Milevská liga Live Test',
            'date' => now(),
            'season_year' => 2026,
            'format' => 'single_elimination',
            'best_of_legs' => 3,
            'status' => 'ongoing',
        ]);
        $tournament->refresh();

        $currentVersion = $tournament->getLiveFingerprint();

        $response = $this->getJson("/turnaj/{$tournament->id}/live-check?version={$currentVersion}");
        $response->assertStatus(200)
            ->assertJson([
                'changed' => false,
                'version' => $currentVersion,
            ]);

        $responseHome = $this->getJson("/live-check?version={$currentVersion}");
        $responseHome->assertStatus(200)
            ->assertJson([
                'changed' => false,
                'version' => $currentVersion,
            ]);
    }

    public function test_live_check_returns_true_with_html_when_version_is_outdated_or_changed(): void
    {
        $tournament = Tournament::create([
            'name' => 'Milevská liga Live Sync Test',
            'date' => now(),
            'season_year' => 2026,
            'format' => 'single_elimination',
            'best_of_legs' => 3,
            'status' => 'ongoing',
        ]);

        $p1 = Player::create(['name' => 'Karel Šipkař']);
        $p2 = Player::create(['name' => 'Petr Terč']);

        $match = GameMatch::create([
            'tournament_id' => $tournament->id,
            'bracket_type' => 'winners',
            'round' => 1,
            'round_name' => 'Kolo 1',
            'match_number' => 1,
            'player1_id' => $p1->id,
            'player2_id' => $p2->id,
            'player1_legs' => 0,
            'player2_legs' => 0,
            'status' => 'pending',
        ]);

        $tournament->refresh();
        $initialVersion = $tournament->getLiveFingerprint();

        // 1. Initially passing wrong/outdated version
        $response = $this->getJson("/turnaj/{$tournament->id}/live-check?version=outdated_version_123");
        $response->assertStatus(200)
            ->assertJson([
                'changed' => true,
                'version' => $initialVersion,
                'tournament_id' => $tournament->id,
            ]);
        $response->assertJsonStructure(['changed', 'version', 'tournament_id', 'html']);
        $this->assertStringContainsString('Karel Šipkař', $response->json('html'));
        $this->assertStringContainsString('Petr Terč', $response->json('html'));

        // 2. Admin enters match score in admin
        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin_test@milevskaliga.cz',
            'password' => bcrypt('password123'),
        ]);

        $matchResponse = $this->actingAs($admin)->post("/matches/{$match->id}", [
            'player1_legs' => 2,
            'player2_legs' => 1,
            'winner_id' => $p1->id,
            'loser_id' => $p2->id,
            'status' => 'completed',
        ]);

        $newVersion = $tournament->fresh()->getLiveFingerprint();
        $this->assertNotEquals($initialVersion, $newVersion);

        // 3. Client polling with initialVersion now receives changed: true with the updated score
        $liveUpdateResponse = $this->getJson("/turnaj/{$tournament->id}/live-check?version={$initialVersion}");
        $liveUpdateResponse->assertStatus(200)
            ->assertJson([
                'changed' => true,
                'version' => $newVersion,
            ]);
        
        $html = $liveUpdateResponse->json('html');
        $this->assertStringContainsString('Karel Šipkař', $html);
        $this->assertStringContainsString('Petr Terč', $html);
        $this->assertStringContainsString('match-card', $html);

        // 4. Polling again with the newVersion returns changed: false immediately
        $liveSubsequent = $this->getJson("/turnaj/{$tournament->id}/live-check?version={$newVersion}");
        $liveSubsequent->assertStatus(200)
            ->assertJson([
                'changed' => false,
                'version' => $newVersion,
            ]);
    }

    public function test_live_check_home_handles_empty_database_gracefully(): void
    {
        $response = $this->getJson('/live-check?version=none');
        $response->assertStatus(200)
            ->assertJson([
                'changed' => false,
                'version' => 'none',
            ]);

        $responseNew = $this->getJson('/live-check?version=');
        $responseNew->assertStatus(200)
            ->assertJson([
                'changed' => true,
                'version' => 'none',
            ]);
        $this->assertStringContainsString('Žádný turnaj k zobrazení', $responseNew->json('html'));
    }

    public function test_status_change_to_in_progress_updates_fingerprint_and_live_html(): void
    {
        $tournament = Tournament::create([
            'name' => 'Milevská liga Match Status Live Test',
            'date' => now(),
            'season_year' => 2026,
            'format' => 'single_elimination',
            'best_of_legs' => 3,
            'status' => 'ongoing',
        ]);

        $p1 = Player::create(['name' => 'Honza Rychlý']);
        $p2 = Player::create(['name' => 'Mirek Přesný']);

        $match = GameMatch::create([
            'tournament_id' => $tournament->id,
            'bracket_type' => 'winners',
            'round' => 1,
            'round_name' => 'Kolo 1',
            'match_number' => 1,
            'player1_id' => $p1->id,
            'player2_id' => $p2->id,
            'player1_legs' => 0,
            'player2_legs' => 0,
            'status' => 'pending',
        ]);

        $tournament->refresh();
        $v1 = $tournament->getLiveFingerprint();

        $admin = User::create([
            'name' => 'Admin Status',
            'email' => 'admin_status@milevskaliga.cz',
            'password' => bcrypt('password123'),
        ]);

        // Change status to in_progress via match update endpoint
        $statusResp = $this->actingAs($admin)->putJson(route('matches.update', $match->id), [
            'status' => 'in_progress',
        ]);
        $statusResp->assertJson(['success' => true]);

        $tournament->refresh();
        $v2 = $tournament->getLiveFingerprint();
        $this->assertNotEquals($v1, $v2);

        $liveResp = $this->getJson("/turnaj/{$tournament->id}/live-check?version={$v1}");
        $liveResp->assertStatus(200)
            ->assertJson([
                'changed' => true,
                'version' => $v2,
            ]);
        $this->assertStringContainsString('Právě se hraje', $liveResp->json('html'));
    }

    public function test_finishing_tournament_shows_podium_via_live_sync(): void
    {
        $p1 = Player::create(['name' => 'Mistr Šipek']);
        $p2 = Player::create(['name' => 'Vicemistr']);

        $tournament = Tournament::create([
            'name' => 'Milevská liga Finále Test',
            'date' => now(),
            'season_year' => 2026,
            'format' => 'single_elimination',
            'best_of_legs' => 3,
            'status' => 'ongoing',
        ]);

        $match = GameMatch::create([
            'tournament_id' => $tournament->id,
            'bracket_type' => 'winners',
            'round' => 1,
            'round_name' => 'Finále',
            'match_number' => 1,
            'player1_id' => $p1->id,
            'player2_id' => $p2->id,
            'player1_legs' => 0,
            'player2_legs' => 0,
            'status' => 'pending',
        ]);

        $tournament->refresh();
        $v1 = $tournament->getLiveFingerprint();

        // Complete match and finalize tournament
        $match->update([
            'status' => 'completed',
            'player1_legs' => 2,
            'player2_legs' => 0,
            'winner_id' => $p1->id,
            'loser_id' => $p2->id,
        ]);
        $tournament->update([
            'status' => 'finished',
            'winner_id' => $p1->id,
            'second_place_id' => $p2->id,
        ]);

        $v2 = $tournament->fresh()->getLiveFingerprint();
        $this->assertNotEquals($v1, $v2);

        $liveResp = $this->getJson("/turnaj/{$tournament->id}/live-check?version={$v1}");
        $liveResp->assertStatus(200)
            ->assertJson(['changed' => true, 'version' => $v2]);

        $html = $liveResp->json('html');
        $this->assertStringContainsString('Konečné výsledky', $html);
        $this->assertStringContainsString('Mistr Šipek', $html);
        $this->assertStringContainsString('Vicemistr', $html);
        $this->assertStringContainsString('VÍTĚZ TURNAJE', $html);
    }
}
