<?php
// ============================================================
// folder-scan.php — Recursively Scan Laptop Folder for Images
// Admin-only. Searches top folder + subdirectories (up to 3 deep).
// ============================================================
require_once 'config.php';
require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$data = json_decode(file_get_contents('php://input'), true);
$raw  = trim($data['path'] ?? '');

if (empty($raw)) {
    json_response(['success' => false, 'message' => 'No folder path provided.'], 400);
}

// Normalize separators for the current OS
$sep        = DIRECTORY_SEPARATOR;
$folderPath = rtrim(str_replace(['/', '\\'], $sep, $raw), $sep) . $sep;

if (!is_dir($folderPath)) {
    json_response(['success' => false, 'message' => "Folder not found: \"$raw\". Check the path and try again."], 404);
}

if (!is_readable($folderPath)) {
    json_response(['success' => false, 'message' => 'Cannot read folder — permission denied.'], 403);
}

// ============================================================
// Recursive image finder (up to $maxDepth levels)
// ============================================================
function find_images_recursive(string $dir, int $maxDepth = 3, int $currentDepth = 0): array {
    $images = [];
    if ($currentDepth > $maxDepth) return $images;

    $sep = DIRECTORY_SEPARATOR;

    try {
        $entries = @scandir($dir);
    } catch (Throwable $e) {
        return $images;
    }

    if (!$entries) return $images;

    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') continue;

        $fullPath = rtrim($dir, $sep) . $sep . $entry;

        if (is_dir($fullPath) && is_readable($fullPath)) {
            // Recurse into subdirectory
            $sub = find_images_recursive($fullPath, $maxDepth, $currentDepth + 1);
            $images = array_merge($images, $sub);
            continue;
        }

        if (!is_file($fullPath)) continue;

        $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_EXTENSIONS, true)) continue;

        $size = @filesize($fullPath);
        $time = @filemtime($fullPath);

        // Build relative display path from root scan folder
        $images[] = [
            'name'       => $entry,
            'fullPath'   => $fullPath,   // server-side only
            'relPath'    => str_replace(DIRECTORY_SEPARATOR, '/', $fullPath), // for display
            'size'       => $size ?: 0,
            'time'       => $time ?: 0,
            'preview'    => null,
            'hasPreview' => false,
        ];
    }

    return $images;
}

$images = find_images_recursive($folderPath, 3, 0);

// Sort newest first
usort($images, fn($a, $b) => $b['time'] - $a['time']);

// Limit to 500 images for performance
$total     = count($images);
$truncated = false;
if ($total > 500) {
    $images    = array_slice($images, 0, 500);
    $truncated = true;
}

// Generate thumbnails for first 100 (GD-dependent, skip if unavailable)
$gdAvailable = function_exists('imagecreatefromjpeg') && function_exists('imagejpeg') && function_exists('imagecreatefromstring');
$thumbCount  = 0;

foreach ($images as &$img) {
    if ($thumbCount >= 100 || !$gdAvailable) break;
    
    $ext2 = strtolower(pathinfo($img['name'], PATHINFO_EXTENSION));
    if ($ext2 !== 'nef' && $img['size'] > 8 * 1024 * 1024) continue; // Skip files >8MB for preview unless NEF

    $src  = null;

    if (in_array($ext2, ['jpg', 'jpeg'])) {
        $src = @imagecreatefromjpeg($img['fullPath']);
    } elseif ($ext2 === 'png') {
        $src = @imagecreatefrompng($img['fullPath']);
    } elseif ($ext2 === 'nef') {
        $data = @file_get_contents($img['fullPath'], false, null, 0, 1024 * 1024 * 2); // Read first 2MB
        if ($data !== false) {
            $start = strpos($data, "\xFF\xD8\xFF\xE1");
            if ($start === false) $start = strpos($data, "\xFF\xD8\xFF\xDB");
            if ($start === false) $start = strpos($data, "\xFF\xD8\xFF\xE0");
            if ($start !== false) {
                $dataFromStart = substr($data, $start);
                $end = strpos($dataFromStart, "\xFF\xD9");
                if ($end !== false) {
                    $jpegData = substr($dataFromStart, 0, $end + 2);
                    $src = @imagecreatefromstring($jpegData);
                } else {
                    $src = @imagecreatefromstring($dataFromStart);
                }
            }
        }
    }

    if ($src) {
        $origW = imagesx($src);
        $origH = imagesy($src);
        $tw    = 120;
        $th    = max(1, (int)($origH * $tw / $origW));

        $thumb = imagecreatetruecolor($tw, $th);
        imagecopyresampled($thumb, $src, 0, 0, 0, 0, $tw, $th, $origW, $origH);
        imagedestroy($src);

        ob_start();
        imagejpeg($thumb, null, 72);
        $bin = ob_get_clean();
        imagedestroy($thumb);

        $img['preview']    = 'data:image/jpeg;base64,' . base64_encode($bin);
        $img['hasPreview'] = true;
        $thumbCount++;
    }
}
unset($img);

// Strip server-side fullPath before sending to client
foreach ($images as &$img) {
    unset($img['fullPath']);
}
unset($img);

$count = count($images);

json_response([
    'success'   => true,
    'path'      => $folderPath,
    'count'     => $count,
    'total'     => $total,
    'truncated' => $truncated,
    'images'    => $images,
    'message'   => $total === 0
        ? "No JPG/PNG/NEF images found in this folder or any subfolders."
        : "Found {$total} image" . ($total !== 1 ? 's' : '') . ($truncated ? " (showing first 500)" : ""),
]);
