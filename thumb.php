<?php
// ============================================================
// thumb.php — Dynamically extract and serve JPEG from RAW/NEF
// ============================================================
require_once 'config.php';

if (empty($_GET['file'])) {
    http_response_code(400);
    exit('No file specified');
}

$filename = basename($_GET['file']);
$filepath = PHOTOS_DIR . $filename;

if (!file_exists($filepath)) {
    http_response_code(404);
    exit('File not found');
}

$ext = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));

// If it's a regular image, just redirect to the actual file to save CPU
// (Or we could resize it, but for now we just care about NEF)
if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
    header('Location: ' . PHOTOS_URL . rawurlencode($filename));
    exit;
}

// Ensure it's a known raw type (like NEF)
if ($ext !== 'nef') {
    http_response_code(415);
    exit('Unsupported file type');
}

// Security headers
header('Content-Type: image/jpeg');
header('Cache-Control: public, max-age=86400'); // Cache for 1 day

// Attempt to extract the embedded JPEG from the NEF file
// Read the first 1MB of the file (embedded JPEGs are usually near the beginning)
$data = @file_get_contents($filepath, false, null, 0, 1024 * 1024);
if ($data === false) {
    // Return empty image
    exit;
}

// Look for JPEG Start of Image (SOI) markers
// Exif JPEG starts generally have FF D8 FF E1 or FF D8 FF DB
$start = strpos($data, "\xFF\xD8\xFF\xE1");
if ($start === false) $start = strpos($data, "\xFF\xD8\xFF\xDB");
if ($start === false) $start = strpos($data, "\xFF\xD8\xFF\xE0");

if ($start === false) {
    // No embedded JPEG found
    exit;
}

// Find the End of Image (EOI) marker FF D9
$dataFromStart = substr($data, $start);
$end = strpos($dataFromStart, "\xFF\xD9");

if ($end === false) {
    // EOI not found within the 1MB chunk; just output what we have, it might render partially
    echo substr($data, $start);
    exit;
}

// Output the extracted JPEG thumbnail exactly
echo substr($dataFromStart, 0, $end + 2);
exit;
