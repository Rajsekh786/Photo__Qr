<?php
// ============================================================
// folder-import.php — Copy selected laptop images to /photos
// Admin-only. Supports images in subfolders discovered by
// folder-scan.php's recursive scan.
// ============================================================
require_once 'config.php';
require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$data   = json_decode(file_get_contents('php://input'), true);
$files  = $data['files']  ?? [];
$folder = $data['folder'] ?? '';

if (empty($files) || !is_array($files)) {
    json_response(['success' => false, 'message' => 'No files selected.'], 400);
}

// Normalise and validate the root scan folder
$sep        = DIRECTORY_SEPARATOR;
$rootFolder = rtrim(str_replace(['/', '\\'], $sep, $folder), $sep) . $sep;
if (!is_dir($rootFolder)) {
    json_response(['success' => false, 'message' => 'Source folder is no longer valid.'], 400);
}
$rootReal = realpath($rootFolder);
if (!$rootReal) {
    json_response(['success' => false, 'message' => 'Could not resolve source folder.'], 400);
}

$imported = [];
$errors   = [];

foreach ($files as $file) {
    // Client sends {name, subPath} where subPath is the full OS path string
    // We NEVER trust the raw path from client directly.
    // We resolve it and ensure it stays inside the root folder.
    $rawSubPath = $file['subPath'] ?? '';
    $name       = basename($file['name'] ?? '');

    if (empty($name)) {
        $errors[] = "Invalid file entry.";
        continue;
    }

    // Build candidate path
    if (!empty($rawSubPath)) {
        // Normalise separators
        $candidate = str_replace(['/', '\\'], $sep, $rawSubPath);
    } else {
        // Fallback: file is in root folder
        $candidate = $rootFolder . $name;
    }

    // Resolve to real path and verify it's inside rootReal
    $realCandidate = realpath($candidate);
    if (!$realCandidate) {
        // Try building from root
        $realCandidate = realpath($rootFolder . $name);
    }

    if (!$realCandidate || !is_file($realCandidate)) {
        $errors[] = "File not found: " . htmlspecialchars($name);
        continue;
    }

    // Security: must be inside root folder
    if (strpos($realCandidate, $rootReal) !== 0) {
        $errors[] = "Access denied: " . htmlspecialchars($name);
        continue;
    }

    // Extension whitelist
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
        $errors[] = htmlspecialchars($name) . ": Invalid file type.";
        continue;
    }

    // Size limit
    $size = @filesize($realCandidate);
    if ($size && $size > MAX_FILE_SIZE) {
        $errors[] = htmlspecialchars($name) . ": File exceeds 10 MB limit.";
        continue;
    }

    // Skip MIME and GD checks for raw files like NEF
    if ($ext !== 'nef') {
        // MIME check
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = finfo_file($finfo, $realCandidate);
            finfo_close($finfo);
            if (!in_array($mime, ALLOWED_MIMES, true)) {
                $errors[] = htmlspecialchars($name) . ": Invalid MIME type.";
                continue;
            }
        }

        // GD sanity check
        if (function_exists('getimagesize') && @getimagesize($realCandidate) === false) {
            $errors[] = htmlspecialchars($name) . ": Not a valid image.";
            continue;
        }
    }

    // Sanitise filename and handle duplicates
    $safeName = sanitize_filename($name);
    $dest     = PHOTOS_DIR . $safeName;
    if (file_exists($dest)) {
        $base     = pathinfo($safeName, PATHINFO_FILENAME);
        $ext2     = pathinfo($safeName, PATHINFO_EXTENSION);
        $safeName = $base . '_' . time() . '_' . rand(100, 999) . '.' . $ext2;
        $dest     = PHOTOS_DIR . $safeName;
    }

    // Copy (originals stay on laptop)
    if (@copy($realCandidate, $dest)) {
        $imported[] = $safeName;
    } else {
        $errors[] = "Failed to copy: " . htmlspecialchars($name);
    }
}

$total = count($imported);
json_response([
    'success'  => $total > 0,
    'imported' => $imported,
    'errors'   => $errors,
    'message'  => $total > 0
        ? "Imported {$total} photo" . ($total !== 1 ? 's' : '') . " to gallery." . (count($errors) ? ' (' . count($errors) . ' skipped).' : '')
        : 'No photos were imported. ' . implode(' ', array_slice($errors, 0, 3)),
]);
