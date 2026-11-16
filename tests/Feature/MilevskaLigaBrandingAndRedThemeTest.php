<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MilevskaLigaBrandingAndRedThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_milevska_liga_graphic_assets_exist_and_are_valid(): void
    {
        $assets = [
            'assets/images/milevska-liga-logo.jpg' => ['min_size' => 50000, 'mime' => 'image/jpeg'],
            'assets/images/logo-milevska-liga.jpg' => ['min_size' => 50000, 'mime' => 'image/jpeg'],
            'assets/images/logo-milevska-liga.png' => ['min_size' => 100000, 'mime' => 'image/png'],
            'assets/images/logo-milevska-liga-square.png' => ['min_size' => 100000, 'mime' => 'image/png'],
            'assets/images/favicon.png' => ['min_size' => 1000, 'mime' => 'image/png'],
            'assets/images/favicon.ico' => ['min_size' => 1000, 'mime' => null],
            'favicon.ico' => ['min_size' => 1000, 'mime' => null],
            'assets/images/logo.svg' => ['min_size' => 1000, 'mime' => null],
            'assets/images/logo-mini.svg' => ['min_size' => 500, 'mime' => null],
        ];

        foreach ($assets as $relPath => $criteria) {
            $fullPath = public_path($relPath);
            $this->assertFileExists($fullPath, "Asset file missing: {$relPath}");
            $size = filesize($fullPath);
            $this->assertGreaterThan($criteria['min_size'], $size, "Asset file too small: {$relPath}");

            if ($criteria['mime'] !== null) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $detectedMime = finfo_file($finfo, $fullPath);
                finfo_close($finfo);
                $this->assertSame($criteria['mime'], $detectedMime, "Unexpected mime for {$relPath}");
            }
        }

        // Test image dimensions for square emblem
        $squarePath = public_path('assets/images/logo-milevska-liga-square.png');
        $imgSize = getimagesize($squarePath);
        $this->assertNotFalse($imgSize, 'Could not read image size for square emblem');
        $this->assertSame(1000, $imgSize[0], 'Square emblem width must be 1000px');
        $this->assertSame(1000, $imgSize[1], 'Square emblem height must be 1000px');
    }

    public function test_public_views_render_logo_and_brand_red_styles(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Logo image in navbar
        $this->assertStringContainsString('assets/images/milevska-liga-logo.jpg', $content);
        $this->assertStringContainsString('MILEVSKÁ LIGA', $content);

        // 2. Favicon links
        $this->assertStringContainsString('assets/images/favicon.png', $content);

        // 3. Brand Red CSS Variables and Rules
        $this->assertStringContainsString('--brand-red: #C91A17;', $content);
        $this->assertStringContainsString('--brand-red-hover: #A81512;', $content);
        $this->assertStringContainsString('--brand-red-light: #FEF2F2;', $content);
        $this->assertStringContainsString('border-top: 3px solid var(--brand-red);', $content);
    }

    public function test_admin_views_render_logo_and_red_theme(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Logo and square avatar
        $this->assertStringContainsString('assets/images/milevska-liga-logo.jpg', $content);
        $this->assertStringContainsString('assets/images/logo-milevska-liga-square.png', $content);
        $this->assertStringContainsString('MILEVSKÁ LIGA', $content);

        // 2. Red Primary Variables & Gradient Overrides
        $this->assertStringContainsString('--bs-primary: #C91A17;', $content);
        $this->assertStringContainsString('--bs-primary-rgb: 201, 26, 23;', $content);
        $this->assertStringContainsString('linear-gradient(to right, #EF4444, #C91A17)', $content);

        // 3. Bidirectional link preserved
        $this->assertStringContainsString('Zpět na veřejný web', $content);
    }

    public function test_auth_views_render_logo_and_red_branding(): void
    {
        $loginRes = $this->get('/login');
        $loginRes->assertStatus(200);
        $loginContent = $loginRes->getContent();

        $this->assertStringContainsString('assets/images/milevska-liga-logo.jpg', $loginContent);
        $this->assertStringContainsString('linear-gradient(to right, #EF4444, #C91A17)', $loginContent);
        $this->assertStringContainsString('MILEVSKÁ LIGA', $loginContent);

        $registerRes = $this->get('/register');
        $registerRes->assertStatus(200);
        $registerContent = $registerRes->getContent();

        $this->assertStringContainsString('assets/images/milevska-liga-logo.jpg', $registerContent);
        $this->assertStringContainsString('linear-gradient(to right, #EF4444, #C91A17)', $registerContent);
        $this->assertStringContainsString('MILEVSKÁ LIGA', $registerContent);
    }
}
