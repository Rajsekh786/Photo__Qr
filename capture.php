<?php
// ============================================================
// capture.php — Save a Webcam Snapshot to /photos
// Admin-only. Accepts base64-encoded JPEG from JS canvas.
// ============================================================
require_once 'config.php';
require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['image'])) {
    json_response(['success' => false, 'message' => 'No image data received.'], 400);
}

// Parse base64 data URI  (data:image/jpeg;base64,<data>)
$imageData = $data['image'];
if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $matches)) {
    $ext       = strtolower($matches[1]);
    $imageData = substr($imageData, strpos($imageData, ',') + 1);
} else {
    json_response(['success' => false, 'message' => 'Invalid image format.'], 400);
}

// Only allow jpeg/png from canvas
if (!in_array($ext, ['jpeg', 'jpg', 'png'], true)) {
    json_response(['success' => false, 'message' => 'Unsupported image type.'], 400);
}
$ext = ($ext === 'jpeg') ? 'jpg' : $ext;

// Decode binary
$binary = base64_decode($imageData, true);
if ($binary === false) {
    json_response(['success' => false, 'message' => 'Failed to decode image data.'], 400);
}

// Size guard (10MB)
if (strlen($binary) > MAX_FILE_SIZE) {
    json_response(['success' => false, 'message' => 'Captured image exceeds 10 MB limit.'], 400);
}

// Build unique filename  live_YYYYMMDD_HHMMSS_rand.jpg
$ts       = date('Ymd_His');
$rand     = rand(100, 999);
$filename = "live_{$ts}_{$rand}.{$ext}";
$dest     = PHOTOS_DIR . $filename;

if (file_put_contents($dest, $binary) === false) {
    json_response(['success' => false, 'message' => 'Failed to save image.'], 500);
}

json_response([
    'success'  => true,
    'filename' => $filename,
    'url'      => PHOTOS_URL . rawurlencode($filename),
    'message'  => 'Photo captured and saved to gallery.',
]);
