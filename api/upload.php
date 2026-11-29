<?php
// Stores one media input and returns its public URL: POST multipart "file".
declare(strict_types=1);
require __DIR__ . '/_common.php';

const MAX_BYTES = 100 * 1024 * 1024;
const ALLOWED = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    'image/gif' => 'gif',
    'video/mp4' => 'mp4',
    'audio/wav' => 'wav',
    'audio/x-wav' => 'wav',
    'audio/wave' => 'wav',
];

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fail('Method not allowed', 405);
require_same_origin();
// Only people who hold a platform key can upload, so the folder is not an open drop box.
require_key();

$file = $_FILES['file'] ?? null;
if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    $code = is_array($file) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) fail('File too large for this server', 413);
    fail('No file received');
}
if ($file['size'] > MAX_BYTES) fail('File too large', 413);

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
if (!isset(ALLOWED[$mime])) fail('Unsupported file type', 415);

$device = device_id();
$dir = dirname(__DIR__) . '/uploads/' . $device;
if (!is_dir($dir) && !mkdir($dir, 0755, true)) fail('Could not store the file', 500);

$name = bin2hex(random_bytes(12)) . '.' . ALLOWED[$mime];
if (!move_uploaded_file($file['tmp_name'], "$dir/$name")) fail('Could not store the file', 500);
@chmod("$dir/$name", 0644);

$scheme = is_https() ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
respond(['url' => "$scheme://$host/uploads/$device/$name"]);
