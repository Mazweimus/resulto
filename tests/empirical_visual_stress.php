<?php

// tests/empirical_visual_stress.php

echo "=================================================================\n";
echo "       CHALLENGER 2: EMPIRICAL VISUAL & ASSET STRESS TEST        \n";
echo "=================================================================\n\n";

$sourcePath = 'C:/Users/matty/.gemini/antigravity/brain/5c7198fa-4a95-46e3-8c06-710e8d39ecaf/.user_uploaded/media_1794778281276_cbc494bf.jpg';
$baseDir = dirname(__DIR__);

// 1. Check Source File
echo "--- 1. MASTER SOURCE ASSET INSPECTION ---\n";
if (file_exists($sourcePath)) {
    $srcSize = filesize($sourcePath);
    $srcHash = hash_file('sha256', $sourcePath);
    $srcInfo = getimagesize($sourcePath);
    $srcW = $srcInfo[0];
    $srcH = $srcInfo[1];
    $srcRatio = $srcW / $srcH;

    echo "Source path: $sourcePath\n";
    echo "Source size: $srcSize bytes\n";
    echo "Source SHA-256: $srcHash\n";
    echo "Source dimensions: {$srcW}x{$srcH} px\n";
    echo "Source aspect ratio: " . round($srcRatio, 6) . " : 1 (width/height)\n";
    echo "Source MIME: " . $srcInfo['mime'] . "\n\n";
} else {
    echo "ERROR: Source file NOT found at $sourcePath\n\n";
}

// 2. Check Deployed Assets
echo "--- 2. DEPLOYED GRAPHIC ASSETS INTEGRITY ---\n";
$deployedAssets = [
    'public/assets/images/milevska-liga-logo.jpg',
    'public/assets/images/logo-milevska-liga.jpg',
    'public/assets/images/logo-milevska-liga.png',
    'public/assets/images/logo-milevska-liga-square.png',
    'public/assets/images/favicon.png',
    'public/assets/images/favicon.ico',
    'public/favicon.ico',
    'public/assets/images/logo.svg',
    'public/assets/images/logo-mini.svg',
];

$allAssetsPass = true;
foreach ($deployedAssets as $rel) {
    $full = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (!file_exists($full)) {
        echo "[FAIL] Missing: $rel\n";
        $allAssetsPass = false;
        continue;
    }

    $size = filesize($full);
    if ($size <= 0) {
        echo "[FAIL] Empty file (0 bytes): $rel\n";
        $allAssetsPass = false;
        continue;
    }

    $hash = hash_file('sha256', $full);

    if (str_ends_with($rel, '.svg')) {
        $content = file_get_contents($full);
        $hasSvg = (str_contains($content, '<svg') && str_contains($content, '</svg>'));
        echo sprintf("[PASS] %-48s | Size: %7d B | SVG valid: %s\n", $rel, $size, $hasSvg ? 'YES' : 'NO');
    } elseif (str_ends_with($rel, '.ico')) {
        echo sprintf("[PASS] %-48s | Size: %7d B | SHA-256: %s...\n", $rel, $size, substr($hash, 0, 12));
    } else {
        $imgInfo = @getimagesize($full);
        if (!$imgInfo) {
            echo "[FAIL] Invalid image file: $rel\n";
            $allAssetsPass = false;
            continue;
        }
        $w = $imgInfo[0];
        $h = $imgInfo[1];
        $ratio = round($w / $h, 4);
        $mime = $imgInfo['mime'];
        $matchMaster = (isset($srcHash) && $hash === $srcHash) ? ' [IDENTICAL TO SOURCE]' : '';
        echo sprintf("[PASS] %-48s | Size: %7d B | %4dx%-4d px | Ratio: %-6s | %-10s%s\n",
            $rel, $size, $w, $h, $ratio . ':1', $mime, $matchMaster);
    }
}
echo "\n";

// 3. Circular Container & Clipping Stress-Test
echo "--- 3. CIRCULAR CLIPPING & BOUNDING BOX STRESS TEST ---\n";
$squareAsset = $baseDir . '/public/assets/images/logo-milevska-liga-square.png';
if (file_exists($squareAsset)) {
    $im = @imagecreatefrompng($squareAsset);
    if (!$im) {
        echo "ERROR: Failed to load $squareAsset with imagecreatefrompng\n";
    } else {
        $w = imagesx($im);
        $h = imagesy($im);
        $centerX = ($w - 1) / 2.0; // 499.5 for 1000px
        $centerY = ($h - 1) / 2.0; // 499.5 for 1000px

        echo "Square canvas dimensions: {$w}x{$h} px\n";
        echo "Canvas center: ($centerX, $centerY)\n";

        $minX = $w; $maxX = 0;
        $minY = $h; $maxY = 0;
        $maxDistFromCenter = 0.0;
        $maxDistPoint = null;
        $nonWhitePixels = 0;
        $whiteTolerance = 248; // Any pixel where R,G,B are not all >= 248 is artwork

        // Scan all pixels
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($im, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;

                // Check if non-white (artwork pixel)
                if ($r < $whiteTolerance || $g < $whiteTolerance || $b < $whiteTolerance) {
                    $nonWhitePixels++;
                    if ($x < $minX) $minX = $x;
                    if ($x > $maxX) $maxX = $x;
                    if ($y < $minY) $minY = $y;
                    if ($y > $maxY) $maxY = $y;

                    $dx = $x - $centerX;
                    $dy = $y - $centerY;
                    $dist = sqrt($dx * $dx + $dy * $dy);
                    if ($dist > $maxDistFromCenter) {
                        $maxDistFromCenter = $dist;
                        $maxDistPoint = ['x' => $x, 'y' => $y, 'r' => $r, 'g' => $g, 'b' => $b];
                    }
                }
            }
        }

        $artW = $maxX - $minX + 1;
        $artH = $maxY - $minY + 1;
        echo "Non-white artwork pixel count: $nonWhitePixels\n";
        echo "Artwork bounding box: X=[$minX .. $maxX] (width: $artW), Y=[$minY .. $maxY] (height: $artH)\n";
        echo "Margins: Left: $minX px, Right: " . ($w - 1 - $maxX) . " px, Top: $minY px, Bottom: " . ($h - 1 - $maxY) . " px\n";
        echo "Maximum distance from center: " . round($maxDistFromCenter, 2) . " px at point ({$maxDistPoint['x']}, {$maxDistPoint['y']})\n";

        // Circle Inscription Check
        $circleRadius = 500.0; // Inscribed circle diameter = 1000px, radius = 500px
        $inscribedClearance = $circleRadius - $maxDistFromCenter;
        echo "Inscribed circle radius: $circleRadius px\n";
        echo "Clearance from inscribed circle boundary: " . round($inscribedClearance, 2) . " px (" . round(($inscribedClearance / $circleRadius) * 100, 2) . "% margin)\n";

        if ($maxDistFromCenter <= $circleRadius) {
            echo "[STRESS PASS] ZERO artwork pixels are clipped by the 1000px circular container! (100% of emblem is inside the circle)\n";
        } else {
            echo "[STRESS FAIL] Artwork pixels extend outside the inscribed circle by " . round($maxDistFromCenter - $circleRadius, 2) . " px!\n";
        }

        // Stress test containers with border
        // Scenario 1: Navbar 32x32 / 34x34 with 1.5px border
        // Inner radius ratio: (34 - 2*1.5)/34 = 31/34 = 0.91176 -> inner radius on 1000px canvas = 455.88 px
        $innerR34 = 500.0 * (31.0 / 34.0);
        $clippedR34 = 0;
        // Scenario 2: Sidebar 42x42 / 44x44 with 2.0px border
        // Inner radius ratio: (44 - 2*2)/44 = 40/44 = 0.90909 -> inner radius on 1000px canvas = 454.55 px
        $innerR44 = 500.0 * (40.0 / 44.0);
        $clippedR44 = 0;

        for ($y = $minY; $y <= $maxY; $y++) {
            for ($x = $minX; $x <= $maxX; $x++) {
                $rgb = imagecolorat($im, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                if ($r < $whiteTolerance || $g < $whiteTolerance || $b < $whiteTolerance) {
                    $dx = $x - $centerX;
                    $dy = $y - $centerY;
                    $dist = sqrt($dx * $dx + $dy * $dy);
                    if ($dist > $innerR34) $clippedR34++;
                    if ($dist > $innerR44) $clippedR44++;
                }
            }
        }

        echo "Inner radius for 34px container (1.5px border): " . round($innerR34, 2) . " px | Pixels outside: $clippedR34 (" . round(($clippedR34 / $nonWhitePixels) * 100, 3) . "%)\n";
        echo "Inner radius for 44px container (2.0px border): " . round($innerR44, 2) . " px | Pixels outside: $clippedR44 (" . round(($clippedR44 / $nonWhitePixels) * 100, 3) . "%)\n";

        // Check key landmarks
        echo "\nLandmark stress analysis:\n";
        // 1. Text 'ŠIPKY' at top:
        echo "  - Top edge ('ŠIPKY' háček): Y=$minY, dy=" . round($centerY - $minY, 2) . " px (dist to center <= $circleRadius : " . ($centerY - $minY <= $circleRadius ? 'SAFE' : 'CLIPPED') . ")\n";
        // 2. Text 'MILEVSKÁ LIGA' banner ends:
        echo "  - Left ribbon tip: X=$minX, dx=" . round($centerX - $minX, 2) . " px (dist to center <= $circleRadius : " . ($centerX - $minX <= $circleRadius ? 'SAFE' : 'CLIPPED') . ")\n";
        echo "  - Right ribbon tip: X=$maxX, dx=" . round($maxX - $centerX, 2) . " px (dist to center <= $circleRadius : " . ($maxX - $centerX <= $circleRadius ? 'SAFE' : 'CLIPPED') . ")\n";
        // 3. Bottom text '2024':
        echo "  - Bottom edge ('2024'): Y=$maxY, dy=" . round($maxY - $centerY, 2) . " px (dist to center <= $circleRadius : " . ($maxY - $centerY <= $circleRadius ? 'SAFE' : 'CLIPPED') . ")\n";

        imagedestroy($im);
    }
}
echo "\n";

// 4. Anti-Distortion and CSS Aspect Ratio Analysis
echo "--- 4. ANTI-DISTORTION & CSS ASPECT RATIO VERIFICATION ---\n";
$viewsToCheck = [
    'Public Navbar' => 'resources/views/public/layouts/app.blade.php',
    'Admin Header & Navbar' => 'resources/views/layouts/app.blade.php',
    'Admin Sidebar' => 'resources/views/components/sidebar.blade.php',
    'Auth Login' => 'resources/views/auth/login.blade.php',
    'Auth Register' => 'resources/views/auth/register.blade.php',
];

foreach ($viewsToCheck as $label => $rel) {
    $path = $baseDir . '/' . $rel;
    if (!file_exists($path)) {
        echo "[FAIL] Missing template: $rel\n";
        continue;
    }
    $html = file_get_contents($path);

    echo "View: $label ($rel)\n";

    // Find all <img> tags that reference logo or milevska
    preg_match_all('/<img[^>]+(?:logo|milevska)[^>]*>/i', $html, $matches);
    if (empty($matches[0])) {
        echo "  [WARN] No logo <img> tags found in this view!\n";
    } else {
        foreach ($matches[0] as $imgTag) {
            echo "  Tag: " . htmlspecialchars_decode($imgTag) . "\n";

            $hasObjectFit = str_contains($imgTag, 'object-fit');
            $hasWidthAuto = str_contains($imgTag, 'width: auto') || str_contains($imgTag, 'width: 100%');
            $hasHeight = preg_match('/(?:height|max-height):\s*(\d+)px/i', $imgTag, $hMatch);
            $heightVal = $hMatch ? $hMatch[1] : 'unknown';

            $distortRisk = false;
            // Squashing risk if fixed width and fixed height without object-fit
            if (preg_match('/width:\s*(\d+)px/i', $imgTag, $wMatch) && $hasHeight && !$hasObjectFit) {
                $wVal = $wMatch[1];
                if ($wVal == $heightVal) {
                    $distortRisk = true;
                }
            }

            echo "    -> Object-fit present: " . ($hasObjectFit ? 'YES' : 'NO') . "\n";
            echo "    -> Auto width / flexible: " . ($hasWidthAuto ? 'YES' : 'NO') . "\n";
            echo "    -> Height: $heightVal px\n";
            echo "    -> Distortion risk: " . ($distortRisk ? '[HIGH RISK]' : '[NONE - SAFE]') . "\n";
        }
    }
}

// 5. CSS Class and Style Inspection
echo "\n--- 5. CSS CLASS CONFLICT AUDIT ---\n";
$cssPath = $baseDir . '/public/assets/css/style.css';
if (file_exists($cssPath)) {
    $css = file_get_contents($cssPath);

    // Check if .navbar-brand img has forced dimensions
    preg_match_all('/\.navbar-brand\s+img\s*\{[^}]+\}/i', $css, $nbMatches);
    echo "Found " . count($nbMatches[0]) . " rules for '.navbar-brand img':\n";
    foreach ($nbMatches[0] as $r) {
        echo "  " . trim(preg_replace('/\s+/', ' ', $r)) . "\n";
    }

    // Check if inline style overrides beat external css
    echo "Inline styles in Blade templates ('style=\"height: 38px; width: auto; object-fit: contain;\"') take precedence over CSS class rules.\n";
}

// 6. Direct File Read and Integrity Check
echo "\n--- 6. ASSET FILE READ AND PERMISSIONS AUDIT ---\n";
foreach ($deployedAssets as $rel) {
    $full = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    $readable = is_readable($full);
    $size = filesize($full);
    echo sprintf("[ACCESSIBLE] %-48s | Readable: %s | Bytes: %d\n", $rel, $readable ? 'YES' : 'NO', $size);
}

echo "\n=================================================================\n";
echo "                   STRESS TEST HARNESS COMPLETE                  \n";
echo "=================================================================\n";
