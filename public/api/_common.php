<?php
// Shared helpers for the OpenStuf PHP backend. Not an endpoint.
declare(strict_types=1);

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === '_common.php') {
    http_response_code(404);
    exit;
}

const HF_API_BASE_URL = 'https://platform.higgsfield.ai';
const KEY_COOKIE = 'api_key';
const DEVICE_COOKIE = 'ohf_device';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

function respond($data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function fail(string $message, int $status = 400): void
{
    respond(['error' => $message], $status);
}

/** Rejects requests whose Origin is another site, so the stored key cannot be
    spent from someone else's page. */
function require_same_origin(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin === '') return;
    $host = parse_url($origin, PHP_URL_HOST);
    $self = explode(':', $_SERVER['HTTP_HOST'] ?? '')[0];
    if (!$host || strcasecmp($host, $self) !== 0) fail('Forbidden origin', 403);
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input') ?: '';
    $data = json_decode($raw, true);
    if (!is_array($data)) fail('Invalid JSON body');
    return $data;
}

function cookie_options(int $maxAge): array
{
    return [
        'expires' => $maxAge > 0 ? time() + $maxAge : time() - 3600,
        'path' => '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function valid_key(string $key): bool
{
    $colon = strpos($key, ':');
    return $colon !== false && $colon > 0 && $colon < strlen($key) - 1
        && strlen($key) <= 512 && !preg_match('/[\s\r\n]/', $key);
}

function stored_key(): ?string
{
    $raw = $_COOKIE[KEY_COOKIE] ?? '';
    if ($raw === '') return null;
    $data = json_decode($raw, true);
    $key = is_array($data) ? ($data['apiKey'] ?? null) : null;
    return is_string($key) && valid_key(trim($key)) ? trim($key) : null;
}

function require_key(): string
{
    $key = stored_key();
    if ($key === null) fail('Missing platform key', 401);
    return $key;
}

function platform_handle(string $method, string $path, string $key, ?array $body = null)
{
    $ch = curl_init(HF_API_BASE_URL . $path);
    $headers = ['Authorization: Key ' . $key, 'Accept: application/json'];
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_CONNECTTIMEOUT => 15,
    ];
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    $opts[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opts);
    return $ch;
}

/** Turns a finished curl handle into [status, decoded body, error message|null]. */
function platform_result($ch, ?string $text = null): array
{
    if ($text === null) $text = curl_multi_getcontent($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    if ($status === 0) return [502, null, $err !== '' ? $err : 'Could not reach the platform'];
    $data = $text === '' || $text === false ? null : json_decode((string) $text, true);
    if ($data === null && $text) $data = $text;
    if ($status < 200 || $status >= 300) {
        $detail = is_array($data) ? ($data['detail'] ?? null) : null;
        if (is_array($detail)) $detail = json_encode($detail, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $msg = is_string($detail) && $detail !== '' ? $detail : "Platform request failed ($status)";
        return [$status, $data, $msg];
    }
    return [$status, $data, null];
}

function str_field($data, string $key): ?string
{
    return is_array($data) && isset($data[$key]) && is_string($data[$key]) ? $data[$key] : null;
}

function device_id(): string
{
    $id = $_COOKIE[DEVICE_COOKIE] ?? '';
    if (is_string($id) && preg_match('/^[A-Za-z0-9_-]{16,64}$/', $id)) return $id;
    $id = bin2hex(random_bytes(16));
    setcookie(DEVICE_COOKIE, $id, cookie_options(60 * 60 * 24 * 400));
    return $id;
}
