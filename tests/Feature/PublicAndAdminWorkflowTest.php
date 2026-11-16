<?php

namespace Tests\Feature;

use App\Models\GameMatch;
use App\Models\Player;
use App\Models\Tournament;
use App\Models\TournamentGroup;
use App\Models\TournamentStanding;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicAndAdminWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * 1. Test, že veřejná domovská stránka (/) zobrazuje aktuální běžící turnaj v read-only režimu.
     */
    public function test_public_homepage_displays_live_tournament_in_strictly_read_only_mode(): void
    {
        // Vytvoříme běžící turnaj se skupinami
        $tournament = Tournament::create([
            'name' => 'Czech Open Live 2026',
            'format' => 'groups',
            'status' => 'ongoing',
            'date' => now()->toDateString(),
            'best_of_legs' => 5,
            'counts_for_ranking' => true,
            'season_year' => 2026,
        ]);

        $groupA = TournamentGroup::create([
            'tournament_id' => $tournament->id,
            'name' => 'Skupina A',
            'order_index' => 1,
            'is_locked' => false,
        ]);

        $player1 = Player::create(['name' => 'Live Hrac 1', 'gender' => 'male', 'nickname' => 'L1']);
        $player2 = Player::create(['name' => 'Live Hrac 2', 'gender' => 'female', 'nickname' => 'L2']);

        $groupA->players()->attach([$player1->id, $player2->id]);

        $match = GameMatch::create([
            'tournament_id' => $tournament->id,
            'tournament_group_id' => $groupA->id,
            'round' => 1,
            'match_number' => 1,
            'player1_id' => $player1->id,
            'player2_id' => $player2->id,
            'status' => 'completed',
            'player1_legs' => 3,
            'player2_legs' => 1,
            'winner_id' => $player1->id,
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Czech Open Live 2026');
        $response->assertSee('LIVE VÝSLEDKY (READ-ONLY)');
        $response->assertSee('Live Hrac 1');
        $response->assertSee('Live Hrac 2');
        $response->assertSee('3 : 1');

        // Striktně Read-Only: Žádné modály pro generování pavouka, editační formuláře ani mazací tlačítka
        $response->assertDontSee('data-bs-target="#generatePlayoffModal"', false);
        $response->assertDontSee('data-bs-target="#editMatchModal', false);
        $response->assertDontSee('name="player1_score"', false);
        $response->assertDontSee('Odemknout skupiny', false);
        $response->assertDontSee('Uzamknout a generovat', false);
    }

    /**
     * 2. Test, že konkrétní turnaj /turnaj/{id} se zobrazí veřejnosti read-only.
     */
    public function test_public_tournament_page_by_id_loads_in_strictly_read_only_mode(): void
    {
        $tournament = Tournament::where('status', 'ongoing')->first() ?? Tournament::first();

        $response = $this->get('/turnaj/' . $tournament->id);

        $response->assertStatus(200);
        $response->assertSee($tournament->name);
        $response->assertSee('LIVE VÝSLEDKY (READ-ONLY)');
        $response->assertDontSee('data-bs-target="#generatePlayoffModal"', false);
    }

    /**
     * 3. Test, že veřejný archiv turnajů (/turnaje) funguje bez nutnosti přihlášení.
     */
    public function test_public_tournaments_list_page_loads(): void
    {
        $response = $this->get('/turnaje');

        $response->assertStatus(200);
        $response->assertSee('Veřejný přehled turnajů');
        $response->assertSee('Zobrazit výsledky');
    }

    /**
     * 4. Test veřejného žebříčku (/zebricek) se záložkami celkového pořadí a žen.
     */
    public function test_public_leaderboard_page_loads_with_both_tabs_and_gender_badges(): void
    {
        $malePlayer = Player::create(['name' => 'Mužský Šampion', 'gender' => 'male', 'nickname' => 'M1']);
        $femalePlayer = Player::create(['name' => 'Ženská Šampionka', 'gender' => 'female', 'nickname' => 'F1']);

        $tournament = Tournament::first();

        TournamentStanding::create([
            'tournament_id' => $tournament->id,
            'player_id' => $malePlayer->id,
            'rank_from' => 1,
            'rank_to' => 1,
            'rank_label' => '1.',
            'points' => 25,
        ]);

        TournamentStanding::create([
            'tournament_id' => $tournament->id,
            'player_id' => $femalePlayer->id,
            'rank_from' => 2,
            'rank_to' => 2,
            'rank_label' => '2.',
            'points' => 18,
        ]);

        $response = $this->get('/zebricek');

        $response->assertStatus(200);
        $response->assertSee('Dlouhodobý žebříček hráčů');
        $response->assertSee('Celkový žebříček');
        $response->assertSee('Žebříček žen');
        $response->assertSee('pills-overall', false);
        $response->assertSee('pills-women', false);
        $response->assertSee('Mužský Šampion');
        $response->assertSee('Ženská Šampionka');
        $response->assertSee('Žena');
    }

    /**
     * 5. Test, že administrátorské routy pod /admin vyžadují přihlášení (přesměrování na /login).
     */
    public function test_admin_routes_require_authentication_for_guests(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/turnaje')->assertRedirect('/login');
        $this->get('/admin/zebricky')->assertRedirect('/login');
        $this->get('/admin/hraci')->assertRedirect('/login');
    }

    /**
     * 6. Test, že přihlášený administrátor má přístup k administrátorským routám.
     */
    public function test_authenticated_admin_can_access_admin_routes(): void
    {
        $admin = User::first() ?? User::factory()->create();

        $this->actingAs($admin)->get('/admin')->assertStatus(200)->assertSee('Darts Dashboard');
        $this->actingAs($admin)->get('/admin/turnaje')->assertStatus(200)->assertSee('Přehled turnajů');
        $this->actingAs($admin)->get('/admin/zebricky')->assertStatus(200)->assertSee('Dlouhodobý žebříček hráčů');
        $this->actingAs($admin)->get('/admin/hraci')->assertStatus(200)->assertSee('Správa hráčů');
    }

    /**
     * 7. Test scopes a metod modelu Player pro pohlaví (OBLAST 4).
     */
    public function test_player_model_gender_scopes_and_methods(): void
    {
        $female = Player::create(['name' => 'Darts Queen', 'gender' => 'female']);
        $male = Player::create(['name' => 'Darts King', 'gender' => 'male']);

        $this->assertTrue($female->isFemale());
        $this->assertFalse($female->isMale());
        $this->assertTrue($male->isMale());
        $this->assertFalse($male->isFemale());

        $this->assertTrue(Player::female()->where('id', $female->id)->exists());
        $this->assertFalse(Player::female()->where('id', $male->id)->exists());
        $this->assertTrue(Player::male()->where('id', $male->id)->exists());
        $this->assertFalse(Player::male()->where('id', $female->id)->exists());
    }

    /**
     * 8. Test, že přihlášený administrátor má volný přístup na veřejné stránky bez přesměrování do /admin.
     */
    public function test_authenticated_admin_can_access_all_public_routes_without_redirect(): void
    {
        $admin = User::first() ?? User::factory()->create();

        $this->actingAs($admin)->get('/')->assertStatus(200)->assertSee('Administrace');
        $this->actingAs($admin)->get('/zebricek')->assertStatus(200)->assertSee('Dlouhodobý žebříček hráčů');
        $this->actingAs($admin)->get('/turnaje')->assertStatus(200)->assertSee('Veřejný přehled turnajů');

        $tournament = Tournament::first();
        if ($tournament) {
            $this->actingAs($admin)->get('/turnaj/' . $tournament->id)->assertStatus(200);
        }
    }

    /**
     * 9. Test, že veřejný layout je čistý Vercel design bez postranního panelu (sidebaru) administrace.
     */
    public function test_public_layout_is_clean_vercel_without_admin_sidebar(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertDontSee('sidebar-offcanvas', false);
        $response->assertDontSee('id="sidebar"', false);
        $response->assertSee('MILEVSKÁ LIGA');
        $response->assertSee('LIVE ARÉNA');
    }

    /**
     * 10. Test OBLAST 3, bod 4: Tabulky skupin jsou po nasazení do pavouka na veřejné stránce skryté.
     */
    public function test_public_tournament_hides_groups_once_playoffs_started(): void
    {
        $tournament = Tournament::create([
            'name' => 'Turnaj s Playoff Fází',
            'format' => 'groups',
            'status' => 'ongoing',
            'date' => now()->toDateString(),
            'best_of_legs' => 5,
            'counts_for_ranking' => true,
            'season_year' => 2026,
        ]);

        $groupA = TournamentGroup::create([
            'tournament_id' => $tournament->id,
            'name' => 'Skupina A',
            'order_index' => 1,
            'is_locked' => true,
        ]);

        $p1 = Player::create(['name' => 'Hráč Playoff 1', 'gender' => 'male']);
        $p2 = Player::create(['name' => 'Hráč Playoff 2', 'gender' => 'male']);
        $groupA->players()->attach([$p1->id, $p2->id]);

        // Vytvoříme playoff zápas (bez tournament_group_id)
        GameMatch::create([
            'tournament_id' => $tournament->id,
            'tournament_group_id' => null,
            'round' => 1,
            'match_number' => 1,
            'player1_id' => $p1->id,
            'player2_id' => $p2->id,
            'status' => 'scheduled',
            'round_name' => 'Finále',
        ]);

        $response = $this->get('/turnaj/' . $tournament->id);

        $response->assertStatus(200);
        $response->assertSee('Vyřazovací pavouk (Playoff)');
        $response->assertDontSee('Křížová tabulka zápasů');
        $response->assertDontSee('Pořadí ve skupině');
    }

    /**
     * 11. Test, že nepřihlášený návštěvník (guest) má stále plný read-only přístup na všechny veřejné routy.
     */
    public function test_guest_can_access_all_public_routes_in_read_only_mode(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/turnaje')->assertStatus(200);
        $this->get('/zebricek')->assertStatus(200);

        $tournament = Tournament::first();
        if ($tournament) {
            $this->get('/turnaj/' . $tournament->id)->assertStatus(200);
        }
    }

    /**
     * 12. Test, že na veřejných stránkách je pro přihlášeného admina zobrazen odkaz do administrace ("Administrace") a pro hosta "Admin" (přihlášení).
     */
    public function test_public_navigation_conditional_admin_button(): void
    {
        // Nepřihlášený host vidí "Admin" odkazující na login
        $guestResponse = $this->get('/');
        $guestResponse->assertStatus(200);
        $guestResponse->assertSee(route('login'));
        $guestResponse->assertSee('Admin');
        $guestResponse->assertDontSee('Administrace');

        // Přihlášený admin vidí "Administrace" odkazující na admin dashboard
        $admin = User::first() ?? User::factory()->create();
        $adminResponse = $this->actingAs($admin)->get('/');
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee(route('admin.dashboard'));
        $adminResponse->assertSee('Administrace');
    }

    /**
     * 13. Test, že v administraci je zobrazen odkaz „Zpět na veřejný web“ směřující na url('/').
     */
    public function test_admin_navigation_contains_link_back_to_public_web(): void
    {
        $admin = User::first() ?? User::factory()->create();

        $response = $this->actingAs($admin)->get('/admin');
        $response->assertStatus(200);
        $response->assertSee(url('/'));
        $response->assertSee('Zpět na veřejný web');
    }

    /**
     * 14. Test, že veřejný i administrátorský layout zobrazují branding MILEVSKÁ LIGA namísto RESULTO.
     */
    public function test_layouts_display_milevska_liga_branding(): void
    {
        // Veřejný layout
        $publicResponse = $this->get('/');
        $publicResponse->assertStatus(200);
        $publicResponse->assertSee('MILEVSKÁ LIGA');
        $publicResponse->assertDontSee('RESULTO DARTS');

        // Administrace layout
        $admin = User::first() ?? User::factory()->create();
        $adminResponse = $this->actingAs($admin)->get('/admin');
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('MILEVSKÁ LIGA');
    }
}
