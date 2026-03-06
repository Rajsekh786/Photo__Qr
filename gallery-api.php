<?php
// ============================================================
// gallery-api.php — JSON Photo List for Live Polling
// Public endpoint used by gallery.php client-side polling.
// ============================================================
require_once 'config.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');

$photos = [];
if (is_dir(PHOTOS_DIR)) {
    $files = scandir(PHOTOS_DIR);
    foreach ($files as $file) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (in_array($ext, ALLOWED_EXTENSIONS, true)) {
            $photos[] = [
                'name' => $file,
                'url'  => PHOTOS_URL . rawurlencode($file),
                'time' => filemtime(PHOTOS_DIR . $file),
            ];
        }
    }
    // sort newest first
    usort($photos, fn($a, $b) => $b['time'] - $a['time']);
}

echo json_encode([
    'count'  => count($photos),
    'photos' => $photos,
    'ts'     => time(),
]);
