<?php

$master = 'C:/Users/matty/.gemini/antigravity/brain/5c7198fa-4a95-46e3-8c06-710e8d39ecaf/.user_uploaded/media_1794778281276_cbc494bf.jpg';
$files = [
    'master' => $master,
    'public/assets/images/milevska-liga-logo.jpg' => 'public/assets/images/milevska-liga-logo.jpg',
    'public/assets/images/logo-milevska-liga.jpg' => 'public/assets/images/logo-milevska-liga.jpg',
    'public/assets/images/logo-milevska-liga.png' => 'public/assets/images/logo-milevska-liga.png',
    'public/assets/images/logo-milevska-liga-square.png' => 'public/assets/images/logo-milevska-liga-square.png',
    'public/assets/images/favicon.png' => 'public/assets/images/favicon.png',
    'public/assets/images/favicon.ico' => 'public/assets/images/favicon.ico',
    'public/favicon.ico' => 'public/favicon.ico',
    'public/assets/images/logo.svg' => 'public/assets/images/logo.svg',
    'public/assets/images/logo-mini.svg' => 'public/assets/images/logo-mini.svg'
];

echo "=== IMAGE INTEGRITY AUDIT ===" . PHP_EOL;

foreach ($files as $label => $path) {
    if (!file_exists($path)) {
        echo "[MISSING] $label ($path)" . PHP_EOL;
        continue;
    }
    $size = filesize($path);
    $sha = hash_file('sha256', $path);
    $imgInfo = @getimagesize($path);
    $dim = $imgInfo ? ($imgInfo[0] . 'x' . $imgInfo[1] . ' [' . $imgInfo['mime'] . ']') : 'vector/ico';
    echo sprintf("%-45s | %8d bytes | sha256: %s... | %s\n", $label, $size, substr($sha, 0, 16), $dim);
}

// Compare master with milevska-liga-logo.jpg:
if (file_exists($master) && file_exists('public/assets/images/milevska-liga-logo.jpg')) {
    $masterSha = hash_file('sha256', $master);
    $logoJpgSha = hash_file('sha256', 'public/assets/images/milevska-liga-logo.jpg');
    $altLogoJpgSha = hash_file('sha256', 'public/assets/images/logo-milevska-liga.jpg');
    echo PHP_EOL . "Master SHA256:       $masterSha" . PHP_EOL;
    echo "Logo JPG SHA256:     $logoJpgSha" . PHP_EOL;
    echo "Alt Logo JPG SHA256: $altLogoJpgSha" . PHP_EOL;
    if ($masterSha === $logoJpgSha) {
        echo "MATCH: milevska-liga-logo.jpg is bitwise identical to the master uploaded image!" . PHP_EOL;
    } else {
        echo "MISMATCH: bitwise differs." . PHP_EOL;
    }
}

// Inspect GD rendering of master vs logo-milevska-liga-square.png and favicon.png
if (file_exists('public/assets/images/logo-milevska-liga-square.png')) {
    $sqImg = @imagecreatefrompng('public/assets/images/logo-milevska-liga-square.png');
    if ($sqImg) {
        $w = imagesx($sqImg);
        $h = imagesy($sqImg);
        // sample center pixel:
        $rgb = imagecolorat($sqImg, (int)($w / 2), (int)($h / 2));
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
        echo "logo-milevska-liga-square.png GD read OK: {$w}x{$h}, center pixel RGB: ($r, $g, $b)" . PHP_EOL;
    } else {
        echo "logo-milevska-liga-square.png FAILED TO LOAD WITH GD!" . PHP_EOL;
    }
}

if (file_exists('public/assets/images/favicon.png')) {
    $favImg = @imagecreatefrompng('public/assets/images/favicon.png');
    if ($favImg) {
        $w = imagesx($favImg);
        $h = imagesy($favImg);
        echo "favicon.png GD read OK: {$w}x{$h}" . PHP_EOL;
    } else {
        echo "favicon.png FAILED TO LOAD WITH GD!" . PHP_EOL;
    }
}
