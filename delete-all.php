<?php
require_once 'config.php';
require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$deleted = 0;
$errors  = [];

if (is_dir(PHOTOS_DIR)) {
    $files = scandir(PHOTOS_DIR);
    foreach ($files as $file) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (in_array($ext, ALLOWED_EXTENSIONS, true)) {
            $path = PHOTOS_DIR . $file;
            if (is_file($path)) {
                if (unlink($path)) {
                    $deleted++;
                } else {
                    $errors[] = $file;
                }
            }
        }
    }
}

json_response([
    'success' => true,
    'deleted' => $deleted,
    'errors'  => $errors,
    'message' => "Deleted {$deleted} photo" . ($deleted !== 1 ? 's' : '') . ($errors ? ' with ' . count($errors) . ' error(s).' : '.'),
]);
