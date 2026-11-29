<?php
// Submits one generation: POST {path, body} -> POST platform /{path}.
declare(strict_types=1);
require __DIR__ . '/_common.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fail('Method not allowed', 405);
require_same_origin();
$key = require_key();

$data = read_json_body();
$path = $data['path'] ?? null;
$body = $data['body'] ?? null;
if (!is_string($path) || !preg_match('#^[a-z0-9][a-z0-9._/-]*$#i', $path) || strpos($path, '..') !== false) {
    fail('Invalid model');
}
if (!is_array($body)) fail('Invalid body');

$ch = platform_handle('POST', '/' . $path, $key, $body);
$text = curl_exec($ch);
[$status, $payload, $error] = platform_result($ch, $text === false ? '' : (string) $text);
if ($error !== null) fail($error, $status >= 400 && $status < 600 ? $status : 502);

$requestId = str_field($payload, 'request_id');
if ($requestId === null) fail('Platform response missing request_id', 502);

respond([
    'status' => str_field($payload, 'status') ?? 'queued',
    'requestId' => $requestId,
    'statusUrl' => str_field($payload, 'status_url') ?? '',
    'cancelUrl' => str_field($payload, 'cancel_url') ?? '',
]);
