<?php
// Polls every request in flight in parallel: POST {requestIds: [...]}.
declare(strict_types=1);
require __DIR__ . '/_common.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fail('Method not allowed', 405);
require_same_origin();
$key = require_key();

$data = read_json_body();
$ids = $data['requestIds'] ?? null;
if (!is_array($ids) || count($ids) === 0 || count($ids) > 60) fail('Invalid request ids');
foreach ($ids as $id) {
    if (!is_string($id) || $id === '' || strlen($id) > 128) fail('Invalid request id');
}

$multi = curl_multi_init();
$handles = [];
foreach ($ids as $id) {
    $ch = platform_handle('GET', '/requests/' . rawurlencode($id) . '/status', $key);
    curl_multi_add_handle($multi, $ch);
    $handles[$id] = $ch;
}
do {
    $code = curl_multi_exec($multi, $running);
    if ($running) curl_multi_select($multi, 1.0);
} while ($running && $code === CURLM_OK);

$results = [];
foreach ($handles as $id => $ch) {
    [$status, $payload, $error] = platform_result($ch);
    curl_multi_remove_handle($multi, $ch);
    if ($error !== null) {
        $results[] = ['requestId' => $id, 'error' => $error];
        continue;
    }
    $out = [
        'status' => str_field($payload, 'status') ?? 'unknown',
        'requestId' => str_field($payload, 'request_id') ?? '',
    ];
    $images = [];
    if (is_array($payload) && isset($payload['images']) && is_array($payload['images'])) {
        foreach ($payload['images'] as $img) {
            if (is_array($img) && isset($img['url']) && is_string($img['url'])) $images[] = ['url' => $img['url']];
        }
    }
    if ($images) $out['images'] = $images;
    if (is_array($payload) && isset($payload['video']['url']) && is_string($payload['video']['url'])) {
        $out['video'] = ['url' => $payload['video']['url']];
    }
    if (is_array($payload) && array_key_exists('error', $payload)) $out['error'] = $payload['error'];
    $results[] = ['requestId' => $id, 'status' => $out];
}
curl_multi_close($multi);
respond($results);
