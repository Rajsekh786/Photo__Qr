<?php
$file = 'c:\\xampp\\htdocs\\QR Photo Hub\\photos\\DSC_0188.nef';
$data = file_get_contents($file, false, null, 0, 1000000);
if ($data === false) { echo "Failed to read file."; exit; }

echo "Size: " . filesize($file) . "\n";

// Search for Exif JPEG start
$start = strpos($data, "\xFF\xD8\xFF\xE1");
if ($start === false) $start = strpos($data, "\xFF\xD8\xFF\xDB");
if ($start === false) { echo "JPEG start not found.\n"; exit; }

echo "JPEG start found at $start\n";

$dataFromStart = substr($data, $start);
$end = strpos($dataFromStart, "\xFF\xD9");
if ($end === false) { echo "JPEG end not found.\n"; exit; }

echo "JPEG end found at " . ($start + $end + 2) . "\n";

$thumbnail = substr($dataFromStart, 0, $end + 2);
file_put_contents('c:\\xampp\\htdocs\\QR Photo Hub\\photos\\test_thumb.jpg', $thumbnail);
echo "Saved test_thumb.jpg (" . strlen($thumbnail) . " bytes)\n";
