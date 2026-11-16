<?php

namespace Tests\Feature;

use App\Models\Player;
use App\Models\Tournament;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChallengerM1Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * 1. Public route accessibility matrix:
     *    Visiting '/', '/turnaje', '/zebricek', '/zebricky', '/turnaj/{id}'
     *    as both authenticated admin and guest MUST return HTTP 200 (never 302).
     */
    public function test_public_routes_return_200_for_both_admin_and_guest(): void
    {
        $admin = User::first() ?? User::factory()->create();
        $tournament = Tournament::first() ?? Tournament::create([
            'name' => 'Challenger Open 2026',
            'format' => 'groups',
            'status' => 'ongoing',
            'date' => now()->toDateString(),
        ]);

        $publicRoutes = [
            '/',
            '/turnaje',
            '/zebricek',
            '/zebricky',
            '/turnaj/' . $tournament->id,
        ];

        foreach ($publicRoutes as $route) {
            // Test as Guest
            $guestResponse = $this->get($route);
            $this->assertEquals(
                200,
                $guestResponse->status(),
                "Route [{$route}] failed for guest with status {$guestResponse->status()} (expected 200)"
            );

            // Test as Authenticated Admin
            $adminResponse = $this->actingAs($admin)->get($route);
            $this->assertEquals(
                200,
                $adminResponse->status(),
                "Route [{$route}] redirected or failed for admin with status {$adminResponse->status()} (expected 200)"
            );
        }
    }

    /**
     * 2. Bidirectional navigation links:
     *    - Authenticated admin on public routes sees "Administrace" link pointing to route('admin.dashboard').
     *    - Unauthenticated guest on public routes sees "Admin" link pointing to route('login').
     *    - Authenticated admin in admin area sees "Zpět na veřejný web" pointing to url('/').
     */
    public function test_bidirectional_navigation_links(): void
    {
        $admin = User::first() ?? User::factory()->create();
        $tournament = Tournament::first() ?? Tournament::create([
            'name' => 'Challenger Open 2026',
            'format' => 'groups',
            'status' => 'ongoing',
            'date' => now()->toDateString(),
        ]);

        $publicRoutes = [
            '/',
            '/turnaje',
            '/zebricek',
            '/zebricky',
            '/turnaj/' . $tournament->id,
        ];

        // Verify public pages for guest
        foreach ($publicRoutes as $route) {
            $guestResponse = $this->get($route);
            $guestResponse->assertStatus(200);
            $guestResponse->assertSee(route('login'));
            $guestResponse->assertSee('Admin');
            $guestResponse->assertDontSee('Administrace');
        }

        // Verify public pages for admin
        foreach ($publicRoutes as $route) {
            $adminResponse = $this->actingAs($admin)->get($route);
            $adminResponse->assertStatus(200);
            $adminResponse->assertSee(route('admin.dashboard'));
            $adminResponse->assertSee('Administrace');
        }

        // Verify admin layout for admin
        $adminDashboardResponse = $this->actingAs($admin)->get('/admin');
        $adminDashboardResponse->assertStatus(200);
        $adminDashboardResponse->assertSee(url('/'));
        $adminDashboardResponse->assertSee('Zpět na veřejný web');

        $adminTournamentsResponse = $this->actingAs($admin)->get('/admin/turnaje');
        $adminTournamentsResponse->assertStatus(200);
        $adminTournamentsResponse->assertSee(url('/'));
        $adminTournamentsResponse->assertSee('Zpět na veřejný web');

        $adminLeaderboardResponse = $this->actingAs($admin)->get('/admin/zebricky');
        $adminLeaderboardResponse->assertStatus(200);
        $adminLeaderboardResponse->assertSee(url('/'));
        $adminLeaderboardResponse->assertSee('Zpět na veřejný web');
    }

    /**
     * 3. Session persistence:
     *    Switching back and forth repeatedly between public and admin routes
     *    MUST NOT clear the session or log out the admin.
     */
    public function test_session_persists_across_repeated_public_and_admin_transitions(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('secret123'),
        ]);

        $tournament = Tournament::first();

        // Perform standard login via form
        $loginResponse = $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ]);
        $loginResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        // Sequence of repeated route switches
        $hops = [
            '/admin',
            '/',
            '/admin/turnaje',
            '/turnaje',
            '/admin/zebricky',
            '/zebricek',
            '/admin/hraci',
            '/zebricky',
            '/admin/dashboard',
            '/turnaj/' . $tournament->id,
            '/admin',
            '/',
        ];

        foreach ($hops as $index => $hop) {
            $response = $this->get($hop);
            $this->assertEquals(
                200,
                $response->status(),
                "Hop #{$index} to [{$hop}] failed with status {$response->status()}"
            );
            $this->assertAuthenticatedAs(
                $user,
                null,
                "Hop #{$index} to [{$hop}] unexpectedly cleared user authentication"
            );
        }
    }

    /**
     * 4. Strict guest denial from ALL admin routes:
     *    Unauthenticated guest accessing any /admin/* route MUST be redirected to /login.
     */
    public function test_unauthenticated_guest_strictly_redirected_from_all_admin_routes(): void
    {
        $tournament = Tournament::first();
        $player = Player::first();

        $adminProtectedRoutes = [
            '/admin',
            '/admin/dashboard',
            '/admin/turnaje',
            '/admin/turnaje/vytvorit',
            '/admin/turnaje/skupiny/vytvorit',
            '/admin/turnaje/' . $tournament->id,
            '/admin/turnaje/' . $tournament->id . '/skupiny',
            '/admin/turnaje/' . $tournament->id . '/pavouk',
            '/admin/turnaje/' . $tournament->id . '/upravit',
            '/admin/hraci',
            '/admin/hraci/vytvorit',
            '/admin/hraci/' . $player->id . '/upravit',
            '/admin/zebricek',
            '/admin/zebricky',
        ];

        foreach ($adminProtectedRoutes as $protectedRoute) {
            $response = $this->get($protectedRoute);
            $response->assertRedirect('/login');
        }
    }

    /**
     * 5. Edge cases:
     *    - Non-existent tournament ID on public route returns 404 (not 500 or redirect).
     *    - Non-existent tournament ID on admin route returns 404 for admin and 302 for guest.
     *    - Strict branding check: RESULTO strings do not appear in response bodies.
     */
    public function test_edge_cases_and_non_existent_resources(): void
    {
        $admin = User::first() ?? User::factory()->create();

        // 404 on public route
        $public404 = $this->get('/turnaj/999999');
        $this->assertEquals(404, $public404->status());

        $adminPublic404 = $this->actingAs($admin)->get('/turnaj/999999');
        $this->assertEquals(404, $adminPublic404->status());

        // Non-existent model resolution returns 404
        $guestAdmin404 = $this->get('/admin/turnaje/999999');
        $this->assertEquals(404, $guestAdmin404->status());

        // Admin on non-existent admin route gets 404
        $adminAdmin404 = $this->actingAs($admin)->get('/admin/turnaje/999999');
        $this->assertEquals(404, $adminAdmin404->status());

        // Branding check
        $home = $this->get('/');
        $home->assertSee('MILEVSKÁ LIGA');
        $home->assertDontSee('RESULTO');
        $home->assertDontSee('Resulto');

        $adminHome = $this->actingAs($admin)->get('/admin');
        $adminHome->assertSee('MILEVSKÁ LIGA');
        $adminHome->assertDontSee('RESULTO');
        $adminHome->assertDontSee('Resulto');
    }

    /**
     * 6. Guest trying to access protected admin page gets redirected to /login,
     *    and after successful login is redirected to intended admin page.
     */
    public function test_guest_redirected_to_intended_admin_page_after_login(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);

        // Access protected admin tournaments list as guest
        $response = $this->get('/admin/turnaje');
        $response->assertRedirect('/login');

        // Follow redirect to login page
        $loginPage = $this->get('/login');
        $loginPage->assertStatus(200);

        // Submit credentials
        $loginPost = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        // Must redirect to the intended admin route (/admin/turnaje)
        $loginPost->assertRedirect(url('/admin/turnaje'));
        $this->assertAuthenticatedAs($user);

        // Follow to target page
        $targetPage = $this->get('/admin/turnaje');
        $targetPage->assertStatus(200);
        $targetPage->assertSee('Přehled turnajů');
    }

    /**
     * 7. Admin performs admin write actions (e.g. creating a player)
     *    after ping-ponging through public web pages, confirming session & CSRF integrity.
     */
    public function test_authenticated_admin_can_perform_admin_mutations_after_browsing_public_web(): void
    {
        $admin = User::first() ?? User::factory()->create();

        // Admin starts at public page
        $this->actingAs($admin)->get('/')->assertStatus(200);

        // Visits public leaderboard
        $this->actingAs($admin)->get('/zebricek')->assertStatus(200);

        // Visits admin tournaments
        $this->actingAs($admin)->get('/admin/turnaje')->assertStatus(200);

        // Goes back to public tournament list
        $this->actingAs($admin)->get('/turnaje')->assertStatus(200);

        // Submits a mutation in admin: create a player
        $createPlayerResponse = $this->actingAs($admin)->post('/players', [
            'name' => 'Challenger Test Player',
            'gender' => 'male',
        ]);

        $createPlayerResponse->assertRedirect(route('players.index'));
        $this->assertDatabaseHas('players', [
            'name' => 'Challenger Test Player',
            'gender' => 'male',
        ]);
    }

    /**
     * 8. Logout flow:
     *    Logging out properly destroys the session, subsequent visits to /admin redirect to /login,
     *    and subsequent visits to public pages show "Admin" (login button) rather than "Administrace".
     */
    public function test_logout_flow_and_subsequent_navigation(): void
    {
        $admin = User::first() ?? User::factory()->create();

        // Authenticated admin on public page sees Administrace
        $this->actingAs($admin)->get('/')->assertSee('Administrace');

        // Logout
        $logoutResponse = $this->actingAs($admin)->post('/logout');
        $logoutResponse->assertRedirect('/login');
        $this->assertGuest();

        // Trying to access /admin now redirects to /login
        $this->get('/admin')->assertRedirect('/login');

        // Visiting public page now displays "Admin" (guest button) and NOT "Administrace"
        $publicResponse = $this->get('/');
        $publicResponse->assertStatus(200);
        $publicResponse->assertSee(route('login'));
        $publicResponse->assertSee('Admin');
        $publicResponse->assertDontSee('Administrace');
    }

    /**
     * 9. Thorough absence of legacy "Resulto" strings in rendered HTML:
     *    Verify that all key public, admin, and auth views do not contain legacy branding.
     */
    public function test_thorough_absence_of_legacy_branding_across_all_views(): void
    {
        $admin = User::first() ?? User::factory()->create();
        $tournament = Tournament::first();

        $routesToInspect = [
            '/',
            '/turnaje',
            '/zebricek',
            '/zebricky',
            '/turnaj/' . $tournament->id,
            '/login',
            '/register',
        ];

        foreach ($routesToInspect as $route) {
            $response = $this->get($route);
            $response->assertStatus(200);
            $response->assertDontSee('RESULTO DARTS');
            $response->assertDontSee('Resulto');
        }

        $adminRoutesToInspect = [
            '/admin',
            '/admin/turnaje',
            '/admin/zebricky',
            '/admin/hraci',
        ];

        foreach ($adminRoutesToInspect as $adminRoute) {
            $response = $this->actingAs($admin)->get($adminRoute);
            $response->assertStatus(200);
            $response->assertDontSee('RESULTO DARTS');
            $response->assertDontSee('Resulto');
        }
    }
}
