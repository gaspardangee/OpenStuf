<?php
// Stores, reports and removes the platform key (id:secret) in an httpOnly cookie.
declare(strict_types=1);
require __DIR__ . '/_common.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    respond(['present' => stored_key() !== null]);
}

require_same_origin();

if ($method === 'POST') {
    $data = read_json_body();
    $key = $data['api_key'] ?? $data['apiKey'] ?? null;
    if (!is_string($key) || trim($key) === '') fail('Enter an API key');
    $key = trim($key);
    if (!valid_key($key)) fail('API key must be id:secret');
    setcookie(KEY_COOKIE, json_encode(['apiKey' => $key]), cookie_options(60 * 60 * 24 * 30));
    respond(['ok' => true]);
}

if ($method === 'DELETE') {
    setcookie(KEY_COOKIE, '', cookie_options(0));
    respond(['ok' => true]);
}

fail('Method not allowed', 405);
