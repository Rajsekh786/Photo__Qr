<?php
// ============================================================
// config.php — Central Configuration & Security Helpers
// ============================================================

// --- Admin Credentials ---
define('ADMIN_USERNAME', 'photographer');
define('ADMIN_PASSWORD', 'photo2024');   // Change in production!

// --- File Upload Settings ---
define('MAX_FILE_SIZE',   100 * 1024 * 1024); // 100 MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'nef']);
define('ALLOWED_MIMES',      ['image/jpeg', 'image/jpg', 'image/png']);

// --- Paths ---
define('PHOTOS_DIR', __DIR__ . '/photos/');
define('PHOTOS_URL', 'photos/');

// --- Site Info ---
define('SITE_NAME',       'QR Photo Hub');
define('PHOTOGRAPHER',    'Your Photographer');

// --- Session Timeout (seconds) ---
define('SESSION_TIMEOUT', 3600); // 1 hour

// ============================================================
// Start / Resume Session
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================================
// Helper: Check Login
// ============================================================
function is_logged_in(): bool {
    if (empty($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        return false;
    }
    // Session timeout check
    if (!empty($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        return false;
    }
    $_SESSION['last_activity'] = time();
    return true;
}

// ============================================================
// Helper: Require Login (redirect if not authenticated)
// ============================================================
function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

// ============================================================
// Helper: Sanitize Filename
// ============================================================
function sanitize_filename(string $name): string {
    $name = basename($name);
    $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $base = pathinfo($name, PATHINFO_FILENAME);
    // Keep only alphanumeric, underscores, dashes
    $base = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $base);
    $base = trim($base, '_');
    if (empty($base)) {
        $base = 'photo_' . uniqid();
    }
    return $base . '.' . $ext;
}

// ============================================================
// Helper: Validate Uploaded Image
// ============================================================
function validate_image(array $file): array {
    $errors = [];

    // Size check
    if ($file['size'] > MAX_FILE_SIZE) {
        $errors[] = 'File is too large (max ' . (MAX_FILE_SIZE / 1024 / 1024) . ' MB).';
        return $errors;
    }

    // Extension check
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
        $errors[] = 'Invalid file type. Only ' . strtoupper(implode(', ', ALLOWED_EXTENSIONS)) . ' allowed.';
        return $errors;
    }

    // Skip MIME and GD checks for raw files like NEF
    if ($ext === 'nef') {
        return $errors;
    }

    // MIME check via finfo
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, ALLOWED_MIMES, true)) {
            $errors[] = 'Invalid MIME type detected.';
            return $errors;
        }
    }

    // GD sanity check
    if (function_exists('getimagesize')) {
        $info = @getimagesize($file['tmp_name']);
        if ($info === false) {
            $errors[] = 'File does not appear to be a valid image.';
        }
    }

    return $errors;
}

// ============================================================
// Helper: JSON Response (terminates output)
// ============================================================
function json_response(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// ============================================================
// Ensure photos directory exists
// ============================================================
if (!is_dir(PHOTOS_DIR)) {
    mkdir(PHOTOS_DIR, 0755, true);
}
