<?php
// ============================================================
// setup-check.php — Installation Verification Tool
// ============================================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Check — QR Photo Hub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="setup-page">

<div class="setup-container">
    <h1 class="setup-title">◈ Setup Check</h1>
    <p class="setup-sub">Verifying your QR Photo Hub installation...</p>

<?php

$checks = [];
$passed = 0;
$total  = 0;

function check(string $label, bool $ok, string $note = ''): array {
    return compact('label', 'ok', 'note');
}

// 1. PHP Version
$phpVersion = PHP_VERSION;
$phpOk = version_compare($phpVersion, '7.4', '>=');
$checks[] = check(
    "PHP Version ({$phpVersion})",
    $phpOk,
    $phpOk ? 'PHP 7.4+ detected.' : 'PHP 7.4 or higher required.'
);

// 2. Apache / Web Server
$server = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
$checks[] = check(
    "Web Server ({$server})",
    stripos($server, 'apache') !== false,
    'Apache is recommended.'
);

// 3. GD Extension
$gdOk = extension_loaded('gd');
$checks[] = check(
    'GD Extension',
    $gdOk,
    $gdOk ? 'Image processing available.' : 'Install the GD PHP extension.'
);

// 4. fileinfo Extension
$finfoOk = extension_loaded('fileinfo');
$checks[] = check(
    'Fileinfo Extension',
    $finfoOk,
    $finfoOk ? 'MIME type detection available.' : 'Install the fileinfo PHP extension.'
);

// 5. photos/ folder exists
$photosDir = __DIR__ . '/photos/';
$photosDirOk = is_dir($photosDir);
$checks[] = check(
    'photos/ Directory',
    $photosDirOk,
    $photosDirOk ? 'Directory exists.' : 'Create a "photos" folder in the project root.'
);

// 6. photos/ folder is writable
$photosWritable = $photosDirOk && is_writable($photosDir);
$checks[] = check(
    'photos/ Writable',
    $photosWritable,
    $photosWritable ? 'Directory is writable.' : 'Run: chmod 755 photos/ (or check Windows permissions).'
);

// 7. Upload limits
$uploadMax = ini_get('upload_max_filesize');
$postMax   = ini_get('post_max_size');
$checks[] = check(
    "Upload Limit ({$uploadMax} / post: {$postMax})",
    true,
    'Recommended: upload_max_filesize=20M, post_max_size=25M'
);

// 8. Session support
$sessionOk = function_exists('session_start');
$checks[] = check(
    'PHP Sessions',
    $sessionOk,
    $sessionOk ? 'Session support available.' : 'Sessions not available.'
);

// 9. config.php exists
$configOk = file_exists(__DIR__ . '/config.php');
$checks[] = check(
    'config.php',
    $configOk,
    $configOk ? 'Configuration file found.' : 'config.php is missing!'
);

// 10. .htaccess exists
$htaccessOk = file_exists(__DIR__ . '/.htaccess');
$checks[] = check(
    '.htaccess',
    $htaccessOk,
    $htaccessOk ? 'Apache config found.' : '.htaccess not found (optional but recommended).'
);

// Tally
foreach ($checks as $c) {
    $total++;
    if ($c['ok']) $passed++;
}

// Render
foreach ($checks as $c):
    $icon  = $c['ok'] ? '✅' : '❌';
    $color = $c['ok'] ? '#5a9367' : '#c85a54';
?>
    <div class="check-card">
        <div class="check-card__status"><?= $icon ?></div>
        <div>
            <div class="check-card__label"><?= htmlspecialchars($c['label']) ?></div>
            <?php if ($c['note']): ?>
            <div class="check-card__note" style="color:<?= $c['ok'] ? '#6a6a6a' : $color ?>"><?= htmlspecialchars($c['note']) ?></div>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

    <div class="overall-status <?= $passed === $total ? 'pass' : 'fail' ?>">
        <?php if ($passed === $total): ?>
            🎉 All <?= $total ?> checks passed! Your installation is ready.
        <?php else: ?>
            ⚠️ <?= $passed ?> / <?= $total ?> checks passed. Please fix the issues above.
        <?php endif; ?>
    </div>

    <div style="margin-top:24px; text-align:center; display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
        <a href="index.php" class="btn btn--primary">Go to Homepage</a>
        <a href="gallery.php" class="btn btn--ghost">View Gallery</a>
        <a href="login.php" class="btn btn--ghost">Admin Login</a>
    </div>

</div>
</body>
</html>
