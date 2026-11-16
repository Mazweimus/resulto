<?php

namespace Tests\Feature;

use App\Models\Player;
use App\Models\Tournament;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginRedirectAndDropdownHoverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_redirects_to_admin_dashboard_by_default(): void
    {
        $user = User::factory()->create([
            'email' => 'admin_test@milevskaliga.cz',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'admin_test@milevskaliga.cz',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_dropdown_hover_and_active_styles_contain_brand_red(): void
    {
        $admin = User::first() ?? User::factory()->create();
        $tournament = Tournament::first() ?? Tournament::create([
            'name' => 'Turnaj Test Red Hover',
            'format' => 'double_elimination',
            'status' => 'ongoing',
            'date' => now()->toDateString(),
            'best_of_legs' => 3,
        ]);

        $p1 = Player::create(['name' => 'Hrac 1', 'gender' => 'male']);
        $p2 = Player::create(['name' => 'Hrac 2', 'gender' => 'male']);
        $tournament->players()->attach([$p1->id, $p2->id]);
        $tournament->generateDoubleEliminationMatches([$p1->id, $p2->id]);

        // Check Play view
        $response = $this->actingAs($admin)->get(route('tournaments.play', $tournament->id));
        $response->assertStatus(200);
        $response->assertSee('.match-status-dropdown .dropdown-item:hover', false);
        $response->assertSee('#C91A17', false);

        // Check Show view
        $showResponse = $this->actingAs($admin)->get(route('tournaments.show', $tournament->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('.match-status-dropdown .dropdown-item:hover', false);

        // Check CSS file
        $cssContent = file_get_contents(public_path('assets/css/style.css'));
        $this->assertStringContainsString('--bs-dropdown-link-active-bg: #C91A17;', $cssContent);
        $this->assertStringContainsString('.match-status-dropdown .dropdown-item:hover', $cssContent);
    }
}
