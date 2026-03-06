<?php
require_once 'config.php';
require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
}

if (empty($_FILES['photos'])) {
    json_response(['success' => false, 'message' => 'No files received.'], 400);
}

$uploaded = [];
$errors   = [];

// Normalize the $_FILES array for multiple uploads
$files = [];
foreach ($_FILES['photos'] as $key => $values) {
    foreach ($values as $index => $value) {
        $files[$index][$key] = $value;
    }
}

foreach ($files as $file) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Upload error for file: ' . htmlspecialchars($file['name']);
        continue;
    }

    // Validate
    $validation_errors = validate_image($file);
    if (!empty($validation_errors)) {
        $errors[] = htmlspecialchars($file['name']) . ': ' . implode(' ', $validation_errors);
        continue;
    }

    // Sanitize and handle duplicates
    $safe_name = sanitize_filename($file['name']);
    $dest      = PHOTOS_DIR . $safe_name;

    if (file_exists($dest)) {
        $ext       = pathinfo($safe_name, PATHINFO_EXTENSION);
        $base      = pathinfo($safe_name, PATHINFO_FILENAME);
        $safe_name = $base . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
        $dest      = PHOTOS_DIR . $safe_name;
    }

    if (move_uploaded_file($file['tmp_name'], $dest)) {
        $uploaded[] = $safe_name;
    } else {
        $errors[] = 'Failed to save: ' . htmlspecialchars($file['name']);
    }
}

$total = count($uploaded);
if ($total > 0) {
    json_response([
        'success'  => true,
        'uploaded' => $uploaded,
        'errors'   => $errors,
        'message'  => "Successfully uploaded {$total} photo" . ($total !== 1 ? 's' : '') . ($errors ? ' with ' . count($errors) . ' error(s).' : '.'),
    ]);
} else {
    json_response([
        'success' => false,
        'errors'  => $errors,
        'message' => 'No photos were uploaded. ' . implode(' ', $errors),
    ], 400);
}
