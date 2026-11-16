<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChallengerM2VisualStressTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::first() ?? User::factory()->create([
            'email' => 'admin@example.com',
            'name' => 'Admin User',
        ]);
    }

    /**
     * 1. Test all deployed graphic assets exist, have non-empty size, valid MIME, and dimensions.
     */
    public function test_all_deployed_graphic_assets_exist_and_meet_specifications(): void
    {
        $sourcePath = 'C:/Users/matty/.gemini/antigravity/brain/5c7198fa-4a95-46e3-8c06-710e8d39ecaf/.user_uploaded/media_1794778281276_cbc494bf.jpg';
        $hasMasterSource = file_exists($sourcePath);

        $assets = [
            'assets/images/milevska-liga-logo.jpg' => [
                'min_size' => 50000,
                'width' => 844,
                'height' => 706,
                'aspect_ratio' => 1.1955,
                'mime' => 'image/jpeg',
                'must_match_source' => true,
            ],
            'assets/images/logo-milevska-liga.jpg' => [
                'min_size' => 50000,
                'width' => 844,
                'height' => 706,
                'aspect_ratio' => 1.1955,
                'mime' => 'image/jpeg',
                'must_match_source' => true,
            ],
            'assets/images/logo-milevska-liga.png' => [
                'min_size' => 100000,
                'width' => 844,
                'height' => 706,
                'aspect_ratio' => 1.1955,
                'mime' => 'image/png',
                'must_match_source' => false,
            ],
            'assets/images/logo-milevska-liga-square.png' => [
                'min_size' => 100000,
                'width' => 1000,
                'height' => 1000,
                'aspect_ratio' => 1.0,
                'mime' => 'image/png',
                'must_match_source' => false,
            ],
            'assets/images/favicon.png' => [
                'min_size' => 1000,
                'width' => 64,
                'height' => 64,
                'aspect_ratio' => 1.0,
                'mime' => 'image/png',
                'must_match_source' => false,
            ],
            'assets/images/favicon.ico' => [
                'min_size' => 1000,
                'width' => null,
                'height' => null,
                'aspect_ratio' => null,
                'mime' => null,
                'must_match_source' => false,
            ],
            'favicon.ico' => [
                'min_size' => 1000,
                'width' => null,
                'height' => null,
                'aspect_ratio' => null,
                'mime' => null,
                'must_match_source' => false,
            ],
            'assets/images/logo.svg' => [
                'min_size' => 1000,
                'width' => null,
                'height' => null,
                'aspect_ratio' => null,
                'mime' => null,
                'must_match_source' => false,
            ],
            'assets/images/logo-mini.svg' => [
                'min_size' => 500,
                'width' => null,
                'height' => null,
                'aspect_ratio' => null,
                'mime' => null,
                'must_match_source' => false,
            ],
        ];

        $sourceHash = $hasMasterSource ? hash_file('sha256', $sourcePath) : null;

        foreach ($assets as $rel => $criteria) {
            $path = public_path($rel);
            $this->assertFileExists($path, "Asset [{$rel}] is missing in public directory.");
            $size = filesize($path);
            $this->assertGreaterThan($criteria['min_size'], $size, "Asset [{$rel}] size ({$size} B) is smaller than required minimum ({$criteria['min_size']} B).");

            if ($criteria['mime'] !== null) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $detectedMime = finfo_file($finfo, $path);
                finfo_close($finfo);
                $this->assertSame($criteria['mime'], $detectedMime, "Asset [{$rel}] MIME type mismatch.");
            }

            if ($criteria['width'] !== null && $criteria['height'] !== null) {
                $imgInfo = getimagesize($path);
                $this->assertIsArray($imgInfo, "Asset [{$rel}] cannot be parsed by getimagesize.");
                $this->assertSame($criteria['width'], $imgInfo[0], "Asset [{$rel}] width mismatch.");
                $this->assertSame($criteria['height'], $imgInfo[1], "Asset [{$rel}] height mismatch.");

                $ratio = round($imgInfo[0] / $imgInfo[1], 4);
                $this->assertEqualsWithDelta($criteria['aspect_ratio'], $ratio, 0.001, "Asset [{$rel}] aspect ratio deviation exceeds threshold.");
            }

            if ($criteria['must_match_source'] && $sourceHash !== null) {
                $this->assertSame($sourceHash, hash_file('sha256', $path), "Asset [{$rel}] does not match source byte-for-byte.");
            }
        }
    }

    /**
     * 2. Empirical stress-test of circular container clipping on square emblem.
     *    Scans all pixels of logo-milevska-liga-square.png:
     *    - Verifies all artwork pixels fit strictly within inscribed circle (radius = 500px).
     *    - Verifies dart flights, text MILEVSKÁ LIGA, ŠIPKY, 2024, and dartboard boundaries are unclipped.
     */
    public function test_circular_container_clipping_and_bounding_geometry(): void
    {
        $squarePath = public_path('assets/images/logo-milevska-liga-square.png');
        $this->assertFileExists($squarePath);

        $im = imagecreatefrompng($squarePath);
        $this->assertNotFalse($im, 'Unable to load square emblem image via GD.');

        $w = imagesx($im);
        $h = imagesy($im);
        $this->assertSame(1000, $w, 'Square emblem width must be 1000px');
        $this->assertSame(1000, $h, 'Square emblem height must be 1000px');

        $centerX = ($w - 1) / 2.0; // 499.5
        $centerY = ($h - 1) / 2.0; // 499.5
        $circleRadius = 500.0;

        $minX = $w; $maxX = 0;
        $minY = $h; $maxY = 0;
        $maxDist = 0.0;
        $whiteTolerance = 248;
        $artworkPixels = 0;

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($im, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;

                if ($r < $whiteTolerance || $g < $whiteTolerance || $b < $whiteTolerance) {
                    $artworkPixels++;
                    if ($x < $minX) $minX = $x;
                    if ($x > $maxX) $maxX = $x;
                    if ($y < $minY) $minY = $y;
                    if ($y > $maxY) $maxY = $y;

                    $dx = $x - $centerX;
                    $dy = $y - $centerY;
                    $dist = sqrt($dx * $dx + $dy * $dy);
                    if ($dist > $maxDist) {
                        $maxDist = $dist;
                    }
                }
            }
        }

        imagedestroy($im);

        $this->assertGreaterThan(200000, $artworkPixels, 'Expected significant artwork pixel payload.');

        // Verify bounding box matches 844x706 centered on 1000x1000 canvas
        $this->assertSame(78, $minX, 'Left padding must be 78px');
        $this->assertSame(921, $maxX, 'Right edge must be at X=921px (width = 844px)');
        $this->assertSame(147, $minY, 'Top padding must be 147px');
        $this->assertSame(852, $maxY, 'Bottom edge must be at Y=852px (height = 706px)');

        // Maximum distance from center must be strictly <= 500px (inscribed circle radius)
        $this->assertLessThanOrEqual($circleRadius, $maxDist, "Artwork exceeds circular container radius by " . ($maxDist - $circleRadius) . " px.");

        // Clearance breathing room
        $clearance = $circleRadius - $maxDist;
        $this->assertGreaterThan(40.0, $clearance, "Clearance breathing room between artwork and circular container must be at least 40px.");
    }

    /**
     * 3. Anti-distortion verification in Blade rendered templates:
     *    Checks that master landscape logo is styled with height, width: auto, and object-fit: contain,
     *    and circular avatars use square emblem with object-fit: cover.
     */
    public function test_anti_distortion_rules_in_rendered_views(): void
    {
        // 1. Public view (/)
        $publicRes = $this->get('/');
        $publicRes->assertStatus(200);
        $publicContent = $publicRes->getContent();

        // Navbar logo tag
        $this->assertMatchesRegularExpression(
            '/<img[^>]+assets\/images\/milevska-liga-logo\.jpg[^>]+style="[^"]*height:\s*36px[^"]*width:\s*auto[^"]*object-fit:\s*contain[^"]*"[^>]*>/i',
            $publicContent,
            'Public navbar logo must preserve aspect ratio with height: 36px, width: auto, object-fit: contain.'
        );

        // 2. Admin dashboard view (/dashboard)
        $adminRes = $this->actingAs($this->admin)->get('/dashboard');
        $adminRes->assertStatus(200);
        $adminContent = $adminRes->getContent();

        // Admin brand logo
        $this->assertMatchesRegularExpression(
            '/<img[^>]+assets\/images\/milevska-liga-logo\.jpg[^>]+style="[^"]*height:\s*38px[^"]*width:\s*auto[^"]*object-fit:\s*contain[^"]*"[^>]*>/i',
            $adminContent,
            'Admin navbar brand logo must preserve aspect ratio with height: 38px, width: auto, object-fit: contain.'
        );

        // Admin brand logo mini
        $this->assertMatchesRegularExpression(
            '/<img[^>]+assets\/images\/milevska-liga-logo\.jpg[^>]+style="[^"]*height:\s*32px[^"]*width:\s*auto[^"]*object-fit:\s*contain[^"]*"[^>]*>/i',
            $adminContent,
            'Admin navbar mini logo must preserve aspect ratio with height: 32px, width: auto, object-fit: contain.'
        );

        // Admin top profile dropdown avatar (32x32 container)
        $this->assertMatchesRegularExpression(
            '/<div[^>]+class="[^"]*nav-profile-img[^"]*rounded-circle[^"]*"[^>]+style="[^"]*width:\s*32px;\s*height:\s*32px;[^"]*"[^>]*>\s*<img[^>]+assets\/images\/logo-milevska-liga-square\.png[^>]+style="[^"]*width:\s*100%;\s*height:\s*100%;\s*object-fit:\s*cover;[^"]*"[^>]*>/i',
            $adminContent,
            'Admin top profile avatar must use square emblem inside 32x32 circular container.'
        );

        // Admin sidebar avatar (42x42 container)
        $this->assertMatchesRegularExpression(
            '/<div[^>]+class="[^"]*nav-profile-image[^"]*rounded-circle[^"]*"[^>]+style="[^"]*width:\s*42px;\s*height:\s*42px;[^"]*"[^>]*>\s*<img[^>]+assets\/images\/logo-milevska-liga-square\.png[^>]+style="[^"]*width:\s*100%;\s*height:\s*100%;\s*object-fit:\s*cover;[^"]*"[^>]*>/i',
            $adminContent,
            'Admin sidebar avatar must use square emblem inside 42x42 circular container.'
        );

        // 3. Auth login & register views (as guest)
        auth()->logout();
        foreach (['/login', '/register'] as $authRoute) {
            $authRes = $this->get($authRoute);
            $authRes->assertStatus(200);
            $authContent = $authRes->getContent();

            $this->assertMatchesRegularExpression(
                '/<img[^>]+assets\/images\/milevska-liga-logo\.jpg[^>]+style="[^"]*max-height:\s*80px[^"]*width:\s*auto[^"]*object-fit:\s*contain[^"]*"[^>]*>/i',
                $authContent,
                "Auth view [{$authRoute}] must preserve logo aspect ratio with max-height: 80px, width: auto, object-fit: contain."
            );
        }
    }
}
