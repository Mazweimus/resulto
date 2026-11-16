<?php

$checks = [];

// 1. Check for legacy purple occurrences in resources/views
$viewFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../../../resources/views'));
$purpleMatches = [];
$purpleRegex = '/#(da8cff|9a55ff|b66dff|f7f4fd)/i';
foreach ($viewFiles as $file) {
    if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
        $content = file_get_contents($file->getPathname());
        if (preg_match_all($purpleRegex, $content, $m)) {
            $purpleMatches[$file->getPathname()] = $m[0];
        }
    }
}
$checks['residual_purple_in_views'] = [
    'status' => count($purpleMatches) === 0 ? 'PASS' : 'FAIL',
    'matches' => $purpleMatches
];

// 2. Check for pre-populated result artifacts in key dirs
$suspiciousFiles = [];
$dirs = [__DIR__ . '/../../../resources', __DIR__ . '/../../../app', __DIR__ . '/../../../routes', __DIR__ . '/../../../public'];
foreach ($dirs as $dir) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($it as $file) {
        if ($file->isFile()) {
            $name = $file->getFilename();
            if (preg_match('/\.(log|output|attestation)$/i', $name)) {
                $suspiciousFiles[] = $file->getPathname();
            }
        }
    }
}
$checks['pre_populated_artifacts'] = [
    'status' => count($suspiciousFiles) === 0 ? 'PASS' : 'FAIL',
    'found' => $suspiciousFiles
];

// 3. Verify line 317 in leaderboard/index.blade.php
$leaderboardContent = file_get_contents(__DIR__ . '/../../../resources/views/leaderboard/index.blade.php');
$hasLeaderboardFix = str_contains($leaderboardContent, 'badge bg-gradient-primary text-white fw-bold px-3 py-2 fs-6 shadow-sm');
$checks['leaderboard_badge_gradient'] = [
    'status' => $hasLeaderboardFix ? 'PASS' : 'FAIL'
];

// 4. Verify line 497 in tournaments/groups/show.blade.php
$groupsShowContent = file_get_contents(__DIR__ . '/../../../resources/views/tournaments/groups/show.blade.php');
$hasGroupsShowFix = str_contains($groupsShowContent, 'linear-gradient(135deg, #ffffff 0%, #fff5f5 100%)');
$checks['groups_show_gradient'] = [
    'status' => $hasGroupsShowFix ? 'PASS' : 'FAIL'
];

// 5. Master image and deployed assets check
$masterPath = 'C:/Users/matty/.gemini/antigravity/brain/5c7198fa-4a95-46e3-8c06-710e8d39ecaf/.user_uploaded/media_1794778281276_cbc494bf.jpg';
$masterExists = file_exists($masterPath);
$masterHash = $masterExists ? hash_file('sha256', $masterPath) : null;
$deployedLogoPath = __DIR__ . '/../../../public/assets/images/milevska-liga-logo.jpg';
$deployedHash = file_exists($deployedLogoPath) ? hash_file('sha256', $deployedLogoPath) : null;

$checks['graphic_master_hash_match'] = [
    'status' => ($masterHash !== null && $masterHash === $deployedHash) ? 'PASS' : 'FAIL',
    'master_sha256' => $masterHash,
    'deployed_sha256' => $deployedHash
];

// 6. Live HTTP server verification on port 8000
$httpContext = stream_context_create(['http' => ['timeout' => 3, 'ignore_errors' => true]]);
$liveEndpoints = [
    '/' => 'MILEVSKÁ LIGA',
    '/turnaje' => 'MILEVSKÁ LIGA',
    '/zebricek' => 'MILEVSKÁ LIGA',
    '/login' => 'Milevská liga',
    '/register' => 'Milevská liga',
];

$liveResults = [];
foreach ($liveEndpoints as $uri => $expectedString) {
    $url = "http://127.0.0.1:8000" . $uri;
    $content = @file_get_contents($url, false, $httpContext);
    $statusLine = $http_response_header[0] ?? 'NO_RESPONSE';
    $liveResults[$uri] = [
        'status_line' => $statusLine,
        'contains_expected' => ($content !== false && str_contains($content, $expectedString)),
        'contains_purple_hex' => ($content !== false && (str_contains($content, '#da8cff') || str_contains($content, '#9a55ff') || str_contains($content, '#b66dff'))),
    ];
}
$checks['live_http_verification'] = $liveResults;

// 7. Graphic asset HTTP 200 responses
$assetUris = [
    '/assets/images/milevska-liga-logo.jpg',
    '/assets/images/logo-milevska-liga-square.png',
    '/assets/images/favicon.png',
    '/favicon.ico',
];
$assetResults = [];
foreach ($assetUris as $uri) {
    $url = "http://127.0.0.1:8000" . $uri;
    $headers = @get_headers($url);
    $assetResults[$uri] = $headers ? $headers[0] : 'FAILED';
}
$checks['live_asset_http_status'] = $assetResults;

echo json_encode($checks, JSON_PRETTY_PRINT);
