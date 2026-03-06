<?php
require_once 'config.php';
require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$data = json_decode(file_get_contents('php://input'), true);
$photo = isset($data['photo']) ? basename(trim($data['photo'])) : '';

if (empty($photo)) {
    json_response(['success' => false, 'message' => 'No photo name provided.'], 400);
}

// Validate extension
$ext = strtolower(pathinfo($photo, PATHINFO_EXTENSION));
if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
    json_response(['success' => false, 'message' => 'Invalid file type.'], 400);
}

$path = PHOTOS_DIR . $photo;

if (!file_exists($path)) {
    json_response(['success' => false, 'message' => 'Photo not found.'], 404);
}

if (unlink($path)) {
    json_response(['success' => true, 'message' => 'Photo deleted successfully.']);
} else {
    json_response(['success' => false, 'message' => 'Failed to delete photo.'], 500);
}
