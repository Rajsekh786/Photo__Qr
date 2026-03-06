<?php
require_once 'config.php';

// 1. Create a dummy test file
$dummy = PHOTOS_DIR . 'dummy_test.nef';
file_put_contents($dummy, 'hello dummy nef');

if (!file_exists($dummy)) {
    die("Failed to create dummy file.");
}

// 2. Call delete.php via cURL (simulating the Javascript fetch)
$url = 'http://localhost/QR%20Photo%20Hub/delete.php';
$data = json_encode(['photo' => 'dummy_test.nef']);

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
// IMPORTANT: We need the session cookie so require_login doesn't fail
// Let's bypass require_login in delete.php temporarily to test the core logic?
// No, let's just create a valid session cookie for the curl request!
session_start();
$_SESSION['logged_in'] = true;
$_SESSION['last_activity'] = time();
$cookie = 'PHPSESSID=' . session_id();

curl_setopt($ch, CURLOPT_COOKIE, $cookie);

$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: $httpcode\n";
echo "Response: $response\n";
echo "File exists after delete? " . (file_exists($dummy) ? "Yes (FAIL)" : "No (SUCCESS)") . "\n";
