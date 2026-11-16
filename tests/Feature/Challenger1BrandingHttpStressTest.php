<?php

namespace Tests\Feature;

use App\Models\Player;
use App\Models\Tournament;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Challenger1BrandingHttpStressTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Tournament $tournament;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::first() ?? User::factory()->create([
            'email' => 'admin@example.com',
            'name' => 'Admin Test',
        ]);

        $this->tournament = Tournament::first() ?? Tournament::create([
            'name' => 'Milevská liga Open 2026',
            'format' => 'groups',
            'status' => 'ongoing',
            'date' => now()->toDateString(),
            'best_of_legs' => 5,
            'counts_for_ranking' => true,
            'season_year' => 2026,
        ]);
    }

    /**
     * 1. Public Pages HTTP Status and Rendered HTML for Guests and Admins.
     */
    public function test_public_pages_http_status_and_rendered_html(): void
    {
        $publicRoutes = [
            '/' => 'Turnaj',
            '/turnaje' => 'Archiv turnajů',
            '/zebricek' => 'Žebříček',
            '/zebricky' => 'Žebříček',
            '/turnaj/' . $this->tournament->id => 'Milevská liga',
        ];

        // 1A. As Guest
        foreach ($publicRoutes as $url => $label) {
            Auth::logout();
            $this->flushSession();

            $guestRes = $this->get($url);
            $guestRes->assertStatus(200);
            $guestContent = $guestRes->getContent();

            // Must contain Milevská liga branding
            $this->assertStringContainsString('MILEVSKÁ LIGA', $guestContent, "Page {$url} missing MILEVSKÁ LIGA");
            $this->assertStringContainsString('assets/images/milevska-liga-logo.jpg', $guestContent);
            $this->assertStringContainsString('assets/images/favicon.png', $guestContent);

            // Must use brand red
            $this->assertStringContainsString('--brand-red: #C91A17;', $guestContent);
            $this->assertStringContainsString('border-top: 3px solid var(--brand-red);', $guestContent);

            // Must contain Admin login link for guest
            $this->assertStringContainsString('Admin', $guestContent);
            $this->assertStringContainsString(route('login'), $guestContent);
        }

        // 1B. As Authenticated Admin
        foreach ($publicRoutes as $url => $label) {
            $adminRes = $this->actingAs($this->admin)->get($url);
            $adminRes->assertStatus(200);
            $adminContent = $adminRes->getContent();

            // Must contain Administrace link for logged-in admin
            $this->assertStringContainsString('Administrace', $adminContent);
            $this->assertStringContainsString(route('admin.dashboard'), $adminContent);
        }
    }

    /**
     * 2. Admin Pages HTTP Status, Auth Protection, and Rendered HTML.
     */
    public function test_admin_pages_http_status_and_rendered_html(): void
    {
        $adminRoutes = [
            '/admin',
            '/admin/dashboard',
            '/admin/turnaje',
            '/admin/turnaje/vytvorit',
            '/admin/turnaje/' . $this->tournament->id,
            '/admin/hraci',
            '/admin/hraci/vytvorit',
            '/admin/zebricek',
            '/admin/zebricky',
        ];

        foreach ($adminRoutes as $url) {
            // Unauthenticated guest must be redirected to /login
            Auth::logout();
            $this->flushSession();

            $guestRes = $this->get($url);
            $guestRes->assertStatus(302);
            $guestRes->assertRedirect(route('login'));

            // Authenticated admin must receive 200 OK
            $adminRes = $this->actingAs($this->admin)->get($url);
            $adminRes->assertStatus(200);
            $content = $adminRes->getContent();

            // Must contain Milevská liga branding
            $this->assertStringContainsString('MILEVSKÁ LIGA', $content);

            // Must contain red tokens
            $this->assertStringContainsString('--bs-primary: #C91A17;', $content);
            $this->assertStringContainsString('--bs-primary-rgb: 201, 26, 23;', $content);
            $this->assertStringContainsString('linear-gradient(to right, #EF4444, #C91A17)', $content);

            // Must contain logo images
            $this->assertStringContainsString('assets/images/milevska-liga-logo.jpg', $content);
            $this->assertStringContainsString('assets/images/logo-milevska-liga-square.png', $content);

            // Must contain bidirectional link back to public web
            $this->assertStringContainsString('Zpět na veřejný web', $content);
        }

        // Backwards compatibility routes
        $backwardsCompat = [
            '/dashboard',
            '/tournaments/create',
        ];

        foreach ($backwardsCompat as $url) {
            $resp = $this->actingAs($this->admin)->get($url);
            $resp->assertStatus(200);
            $resp->assertSee('MILEVSKÁ LIGA');
            $resp->assertSee('Zpět na veřejný web');
        }
    }

    /**
     * 3. Auth Pages HTTP Status and Rendered HTML.
     */
    public function test_auth_pages_http_status_and_rendered_html(): void
    {
        Auth::logout();
        $this->flushSession();

        // Login page
        $loginRes = $this->get('/login');
        $loginRes->assertStatus(200);
        $loginContent = $loginRes->getContent();
        $this->assertStringContainsString('MILEVSKÁ LIGA', $loginContent);
        $this->assertStringContainsString('assets/images/milevska-liga-logo.jpg', $loginContent);
        $this->assertStringContainsString('linear-gradient(to right, #EF4444, #C91A17)', $loginContent);

        // Register page
        $regRes = $this->get('/register');
        $regRes->assertStatus(200);
        $regContent = $regRes->getContent();
        $this->assertStringContainsString('MILEVSKÁ LIGA', $regContent);
        $this->assertStringContainsString('assets/images/milevska-liga-logo.jpg', $regContent);
        $this->assertStringContainsString('linear-gradient(to right, #EF4444, #C91A17)', $regContent);

        // Logged-in admin visiting /login or /register should be redirected to public '/'
        $authLoginRes = $this->actingAs($this->admin)->get('/login');
        $authLoginRes->assertStatus(302);
        $authLoginRes->assertRedirect('/');

        $authRegRes = $this->actingAs($this->admin)->get('/register');
        $authRegRes->assertStatus(302);
        $authRegRes->assertRedirect('/');
    }

    /**
     * 4. Graphic Assets Accessibility and File Integrity.
     */
    public function test_graphic_assets_exist_and_accessible(): void
    {
        $assets = [
            'assets/images/milevska-liga-logo.jpg' => [
                'expected_mime' => 'image/jpeg',
                'min_bytes' => 50000,
                'width' => 844,
                'height' => 706,
            ],
            'assets/images/logo-milevska-liga-square.png' => [
                'expected_mime' => 'image/png',
                'min_bytes' => 100000,
                'width' => 1000,
                'height' => 1000,
            ],
            'assets/images/favicon.png' => [
                'expected_mime' => 'image/png',
                'min_bytes' => 1000,
                'width' => 64,
                'height' => 64,
            ],
            'public/favicon.ico' => [
                'expected_mime' => null,
                'min_bytes' => 50000,
                'width' => null,
                'height' => null,
                'is_root' => true,
            ],
            'assets/images/favicon.ico' => [
                'expected_mime' => null,
                'min_bytes' => 50000,
                'width' => null,
                'height' => null,
            ],
        ];

        foreach ($assets as $path => $meta) {
            $fullPath = empty($meta['is_root']) ? public_path($path) : base_path($path);
            $this->assertFileExists($fullPath, "Asset file missing: {$fullPath}");
            $filesize = filesize($fullPath);
            $this->assertGreaterThan($meta['min_bytes'], $filesize, "Asset file too small: {$fullPath}");

            if ($meta['expected_mime'] !== null) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $fullPath);
                finfo_close($finfo);
                $this->assertSame($meta['expected_mime'], $mime, "MIME mismatch for {$fullPath}");
            }

            if ($meta['width'] !== null && $meta['height'] !== null) {
                $dim = getimagesize($fullPath);
                $this->assertSame($meta['width'], $dim[0], "Width mismatch for {$fullPath}");
                $this->assertSame($meta['height'], $dim[1], "Height mismatch for {$fullPath}");
            }
        }
    }

    /**
     * 5. Live Web Server HTTP Status Check (if port 8000 is running).
     */
    public function test_live_web_server_asset_http_responses(): void
    {
        try {
            $health = Http::timeout(2)->get('http://127.0.0.1:8000/');
            if (!$health->successful()) {
                $this->markTestSkipped('Live web server on port 8000 is not reachable.');
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Live web server on port 8000 is not reachable: ' . $e->getMessage());
        }

        $endpoints = [
            'http://127.0.0.1:8000/assets/images/milevska-liga-logo.jpg' => 200,
            'http://127.0.0.1:8000/assets/images/logo-milevska-liga-square.png' => 200,
            'http://127.0.0.1:8000/assets/images/favicon.png' => 200,
            'http://127.0.0.1:8000/favicon.ico' => 200,
            'http://127.0.0.1:8000/assets/images/favicon.ico' => 200,
            'http://127.0.0.1:8000/' => 200,
            'http://127.0.0.1:8000/turnaje' => 200,
            'http://127.0.0.1:8000/zebricek' => 200,
            'http://127.0.0.1:8000/login' => 200,
            'http://127.0.0.1:8000/register' => 200,
        ];

        foreach ($endpoints as $url => $expectedCode) {
            $res = Http::timeout(3)->get($url);
            $this->assertSame($expectedCode, $res->status(), "Live HTTP status code for {$url} failed.");
        }
    }

    /**
     * 6. Adversarial Stress-Test: Empirical check for legacy purple #da8cff in rendered views.
     */
    public function test_adversarial_check_for_purple_gradient_in_women_leaderboard(): void
    {
        // 1. Create finished tournament
        $finishedTournament = Tournament::create([
            'name' => 'Milevská liga Podzim 2026',
            'format' => 'groups',
            'status' => 'finished',
            'date' => now()->toDateString(),
            'best_of_legs' => 5,
            'counts_for_ranking' => true,
            'season_year' => 2026,
        ]);

        // 2. Create a female player with tournament points
        $femalePlayer = Player::create([
            'name' => 'Lucie Šipková',
            'gender' => 'female',
        ]);

        DB::table('tournament_standings')->insert([
            'tournament_id' => $finishedTournament->id,
            'player_id' => $femalePlayer->id,
            'rank_from' => 1,
            'rank_to' => 1,
            'points' => 120,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/zebricek');
        $response->assertStatus(200);
        $content = $response->getContent();

        // The female player is rendered
        $this->assertStringContainsString('Lucie Šipková', $content);

        // Check if legacy purple gradient #da8cff leaked into rendered HTML
        $hasPurpleLeak = (strpos($content, '#da8cff') !== false);

        // This is an empirical stress test assertion
        // If #da8cff is present, we document it.
        $this->assertFalse(
            $hasPurpleLeak,
            "Legacy purple gradient (#da8cff) leaked in /admin/zebricek women leaderboard table!"
        );
    }
}
