<?php
require_once 'config.php';
$photo = 'DSC_0188.nef';
$ext = strtolower(pathinfo($photo, PATHINFO_EXTENSION));
var_dump(in_array($ext, ALLOWED_EXTENSIONS, true));

$path = PHOTOS_DIR . $photo;
if (file_exists($path)) {
    echo 'File exists. Trying to unlink... ';
    if (@unlink($path)) {
        echo 'Success.';
    } else {
        $error = error_get_last();
        echo 'Failed: ' . ($error ? $error['message'] : 'Unknown error');
    }
} else {
    echo "File does not exist: $path";
}
