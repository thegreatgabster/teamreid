<?php
declare(strict_types=1);

const MAX_QUOTE_LENGTH  = 500;
const MAX_AUTHOR_LENGTH = 40;

/** The emoji react.php will accept. Anything else is dropped. */
const ALLOWED_EMOJI = ['🔥', '💀', '😂', '🫡', '🐐'];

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

function character_url(string $slug): string
{
    return '/character.php?slug=' . urlencode($slug);
}

/**
 * Letter shown when a character has no photo yet. Skips a leading article so
 * "The Chef" and "The Ghost" don't both render as a featureless "T".
 */
function initial_for(string $name): string
{
    $name = preg_replace('/^(the|a|an)\s+/i', '', trim($name)) ?: $name;
    return mb_strtoupper(mb_substr($name, 0, 1));
}
