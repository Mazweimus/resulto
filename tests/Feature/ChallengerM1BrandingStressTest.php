<?php

namespace Tests\Feature;

use App\Models\GameMatch;
use App\Models\Player;
use App\Models\Tournament;
use App\Models\TournamentGroup;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChallengerM1BrandingStressTest extends TestCase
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
            'name' => 'Admin User',
        ]);

        $this->tournament = Tournament::first() ?? Tournament::create([
            'name' => 'Test Tournament 2026',
            'format' => 'groups',
            'status' => 'ongoing',
            'date' => now()->toDateString(),
            'best_of_legs' => 5,
            'counts_for_ranking' => true,
            'season_year' => 2026,
        ]);
    }

    /**
     * 1. Test config('app.name') and .env files.
     */
    public function test_config_and_env_app_name(): void
    {
        $this->assertSame('Milevská liga', config('app.name'), "config('app.name') must be 'Milevská liga'");

        $envContent = file_get_contents(base_path('.env'));
        $this->assertMatchesRegularExpression('/^APP_NAME="Milevská liga"/m', $envContent, ".env must contain APP_NAME=\"Milevská liga\"");

        $envExampleContent = file_get_contents(base_path('.env.example'));
        $this->assertMatchesRegularExpression('/^APP_NAME="Milevská liga"/m', $envExampleContent, ".env.example must contain APP_NAME=\"Milevská liga\"");
    }

    /**
     * 2. Test navigation headers display "MILEVSKÁ LIGA" across public, admin, and auth views.
     */
    public function test_navigation_headers_branding(): void
    {
        // Public navbar
        $publicRoutes = ['/', '/turnaje', '/zebricek', '/zebricky', '/turnaj/' . $this->tournament->id];
        foreach ($publicRoutes as $route) {
            $resp = $this->get($route);
            $resp->assertStatus(200);
            $resp->assertSee('MILEVSKÁ LIGA');
        }

        // Login & Register pages
        $loginResp = $this->get('/login');
        $loginResp->assertStatus(200);
        $loginResp->assertSee('MILEVSKÁ LIGA');

        $registerResp = $this->get('/register');
        $registerResp->assertStatus(200);
        $registerResp->assertSee('MILEVSKÁ LIGA');

        // Admin navbar
        $adminRoutes = [
            '/admin',
            '/admin/turnaje',
            '/admin/zebricky',
            '/admin/hraci',
            '/admin/turnaje/' . $this->tournament->id,
        ];
        foreach ($adminRoutes as $route) {
            $resp = $this->actingAs($this->admin)->get($route);
            $resp->assertStatus(200);
            $resp->assertSee('MILEVSKÁ LIGA');
        }
    }

    /**
     * 3. Test that <title> tags contain "Milevská liga" across all rendered Blade templates.
     */
    public function test_title_tags_contain_milevska_liga(): void
    {
        $testCases = [
            // Public routes
            ['url' => '/', 'auth' => false, 'expectedTitleSnippet' => 'Milevská liga'],
            ['url' => '/turnaje', 'auth' => false, 'expectedTitleSnippet' => 'Veřejný přehled turnajů — Milevská liga'],
            ['url' => '/zebricek', 'auth' => false, 'expectedTitleSnippet' => 'Dlouhodobý žebříček hráčů — Milevská liga'],
            ['url' => '/turnaj/' . $this->tournament->id, 'auth' => false, 'expectedTitleSnippet' => 'Milevská liga'],

            // Auth routes
            ['url' => '/login', 'auth' => false, 'expectedTitleSnippet' => 'Přihlášení - Milevská liga'],
            ['url' => '/register', 'auth' => false, 'expectedTitleSnippet' => 'Registrace - Milevská liga'],

            // Admin routes
            ['url' => '/admin', 'auth' => true, 'expectedTitleSnippet' => 'Milevská liga'],
            ['url' => '/admin/turnaje', 'auth' => true, 'expectedTitleSnippet' => 'Milevská liga'],
            ['url' => '/admin/zebricky', 'auth' => true, 'expectedTitleSnippet' => 'Milevská liga'],
            ['url' => '/admin/hraci', 'auth' => true, 'expectedTitleSnippet' => 'Milevská liga'],
            ['url' => '/admin/turnaje/' . $this->tournament->id, 'auth' => true, 'expectedTitleSnippet' => 'Milevská liga'],
        ];

        foreach ($testCases as $case) {
            $response = $case['auth']
                ? $this->actingAs($this->admin)->get($case['url'])
                : $this->get($case['url']);

            $response->assertStatus(200);
            $content = $response->getContent();

            // Extract <title>...</title>
            preg_match('/<title[^>]*>(.*?)<\/title>/is', $content, $matches);
            $this->assertNotEmpty($matches, "Page [{$case['url']}] must contain a <title> tag.");

            $title = trim($matches[1]);
            $this->assertStringContainsString(
                $case['expectedTitleSnippet'],
                $title,
                "Page [{$case['url']}] <title> '{$title}' does not contain expected snippet '{$case['expectedTitleSnippet']}'"
            );
        }
    }

    /**
     * 4. Exhaustive negative leakage test in rendered HTML:
     *    Neither 'Resulto', 'RESULTO', nor 'RESULTO DARTS' must appear anywhere in rendered HTML.
     */
    public function test_exhaustive_negative_leakage_in_rendered_html(): void
    {
        $urlsToTest = [
            ['url' => '/', 'auth' => false],
            ['url' => '/turnaje', 'auth' => false],
            ['url' => '/zebricek', 'auth' => false],
            ['url' => '/zebricky', 'auth' => false],
            ['url' => '/turnaj/' . $this->tournament->id, 'auth' => false],
            ['url' => '/login', 'auth' => false],
            ['url' => '/register', 'auth' => false],
            ['url' => '/admin', 'auth' => true],
            ['url' => '/admin/turnaje', 'auth' => true],
            ['url' => '/admin/turnaje/vytvorit', 'auth' => true],
            ['url' => '/admin/turnaje/' . $this->tournament->id, 'auth' => true],
            ['url' => '/admin/hraci', 'auth' => true],
            ['url' => '/admin/hraci/vytvorit', 'auth' => true],
            ['url' => '/admin/zebricky', 'auth' => true],
            ['url' => '/admin/zebricek', 'auth' => true],
        ];

        foreach ($urlsToTest as $case) {
            $response = $case['auth']
                ? $this->actingAs($this->admin)->get($case['url'])
                : $this->get($case['url']);

            $response->assertStatus(200);
            $content = $response->getContent();

            // Case-insensitive check for 'resulto'
            $this->assertDoesNotMatchRegularExpression(
                '/resulto/i',
                $content,
                "Legacy brand 'Resulto' leaked in rendered HTML for URL [{$case['url']}]."
            );
        }
    }

    /**
     * 5. Graphics integrity check:
     *    All logo and icon assets in public/assets/images/ must exist and be valid/uncorrupted.
     */
    public function test_graphic_logo_assets_exist_and_uncorrupted(): void
    {
        $baseImages = base_path('public/assets/images');

        // Favicon PNG
        $faviconPng = $baseImages . '/favicon.png';
        $this->assertFileExists($faviconPng);
        $this->assertGreaterThan(0, filesize($faviconPng));
        $imgInfo = getimagesize($faviconPng);
        $this->assertIsArray($imgInfo, "favicon.png must be a valid image");
        $this->assertSame('image/png', $imgInfo['mime']);

        // Favicon ICO
        $faviconIco = $baseImages . '/favicon.ico';
        $this->assertFileExists($faviconIco);
        $this->assertGreaterThan(0, filesize($faviconIco));

        // SVG Logos
        $logoSvg = $baseImages . '/logo.svg';
        $this->assertFileExists($logoSvg);
        $logoContent = file_get_contents($logoSvg);
        $this->assertStringContainsString('<svg', $logoContent);
        $this->assertStringContainsString('</svg>', $logoContent);

        $logoMiniSvg = $baseImages . '/logo-mini.svg';
        $this->assertFileExists($logoMiniSvg);
        $logoMiniContent = file_get_contents($logoMiniSvg);
        $this->assertStringContainsString('<svg', $logoMiniContent);
        $this->assertStringContainsString('</svg>', $logoMiniContent);
    }
}
