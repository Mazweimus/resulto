<?php

$master = 'C:/Users/matty/.gemini/antigravity/brain/5c7198fa-4a95-46e3-8c06-710e8d39ecaf/.user_uploaded/media_1794778281276_cbc494bf.jpg';
$masterImg = imagecreatefromjpeg($master);
$sqImg = imagecreatefrompng('public/assets/images/logo-milevska-liga-square.png');

$mW = imagesx($masterImg);
$mH = imagesy($masterImg);

$sqW = imagesx($sqImg);
$sqH = imagesy($sqImg);

echo "Master dimensions: {$mW}x{$mH}\n";
echo "Square dimensions: {$sqW}x{$sqH}\n";

// In master image, sample points of known red color:
// Let's find prominent red pixels in master:
$redPixels = [];
for ($y = 0; $y < $mH; $y += 20) {
    for ($x = 0; $x < $mW; $x += 20) {
        $rgb = imagecolorat($masterImg, $x, $y);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
        if ($r > 160 && $g < 50 && $b < 50) {
            $redPixels[] = ['x' => $x, 'y' => $y, 'r' => $r, 'g' => $g, 'b' => $b];
        }
    }
}

echo "Found " . count($redPixels) . " red sample grid points in master image.\n";
if (!empty($redPixels)) {
    $p = $redPixels[0];
    echo sprintf("Sample master red pixel at (%d, %d): RGB(%d, %d, %d)\n", $p['x'], $p['y'], $p['r'], $p['g'], $p['b']);
}

// In square image, artwork was centered with padding:
// offset x = (1000 - 844)/2 = 78, offset y = (1000 - 706)/2 = 147
// Check if master pixel mapped to square image matches
if (!empty($redPixels)) {
    $offsetX = (int)(($sqW - $mW) / 2);
    $offsetY = (int)(($sqH - $mH) / 2);
    $matches = 0;
    foreach ($redPixels as $rp) {
        $sqX = $rp['x'] + $offsetX;
        $sqY = $rp['y'] + $offsetY;
        $rgb = imagecolorat($sqImg, $sqX, $sqY);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
        if (abs($r - $rp['r']) < 5 && abs($g - $rp['g']) < 5 && abs($b - $rp['b']) < 5) {
            $matches++;
        }
    }
    echo "Matching red pixels in square image with master offset: $matches / " . count($redPixels) . "\n";
    if ($matches > count($redPixels) * 0.9) {
        echo "CONFIRMED: logo-milevska-liga-square.png is directly derived from master image by centering on 1000x1000 canvas.\n";
    } else {
        echo "WARNING: Pixel match ratio lower than expected.\n";
    }
}
