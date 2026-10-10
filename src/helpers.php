<?php
declare(strict_types=1);

const MAX_BODY_LENGTH = 500;
const MAX_NAME_LENGTH = 30;
const MAX_PHOTO_BYTES = 10 * 1024 * 1024;
const PHOTO_TYPES     = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
const UPLOAD_DIR      = __DIR__ . '/../public/uploads';
const ME_COOKIE       = 'me';
const DEVICE_COOKIE   = 'device';

/** Escape anything before it touches HTML. Use this on every echoed value. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
        ]);
    }
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Reject anything that isn't a POST carrying our token. Exits on failure. */
function require_post_with_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Method not allowed');
    }
    start_session();
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(403);
        exit('Bad or missing CSRF token');
    }
}

/**
 * Post/redirect/get: send the browser back so a refresh doesn't resubmit.
 * Only ever called with paths we build ourselves, never with user input.
 */
function redirect_to(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

/** Who this browser picked last time. A remembered choice, not a login. */
function cookie_person_id(): ?int
{
    $id = filter_var($_COOKIE[ME_COOKIE] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

function remember_person(int $id): void
{
    set_long_cookie(ME_COOKIE, (string) $id);
}

/**
 * This browser's secret, as a sha256 hash. The secret lives only in the
 * browser's cookie; the database only ever sees the hash. Pass $create to
 * issue a secret if the browser doesn't have one yet.
 */
function device_hash(bool $create = false): ?string
{
    $secret = $_COOKIE[DEVICE_COOKIE] ?? '';
    if (!is_string($secret) || !preg_match('/^[0-9a-f]{64}$/', $secret)) {
        if (!$create) {
            return null;
        }
        $secret = bin2hex(random_bytes(32));
        set_long_cookie(DEVICE_COOKIE, $secret);
        $_COOKIE[DEVICE_COOKIE] = $secret;
    }
    return hash('sha256', $secret);
}

function set_long_cookie(string $name, string $value): void
{
    setcookie($name, $value, [
        'expires'  => time() + 5 * 365 * 86400,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/** "just now", "5m", "3h", "yesterday", "4d". Timestamps are stored in UTC. */
function time_ago(string $utc): string
{
    $s = time() - strtotime($utc . ' UTC');
    return match (true) {
        $s < 60     => 'just now',
        $s < 3600   => intdiv($s, 60) . 'm',
        $s < 86400  => intdiv($s, 3600) . 'h',
        $s < 172800 => 'yesterday',
        default     => intdiv($s, 86400) . 'd',
    };
}

/**
 * Validate and store an uploaded photo. Returns its new filename, or null if
 * none was sent. The type is read from the file's bytes, never its name, and
 * the stored name is random with an extension we choose.
 */
function save_photo(?array $file): ?string
{
    if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > MAX_PHOTO_BYTES) {
        throw new RuntimeException('upload failed or too large');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext  = PHOTO_TYPES[$mime] ?? throw new RuntimeException("unsupported type $mime");
    if (getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('not a readable image');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        throw new RuntimeException('could not save upload');
    }
    return $name;
}
