<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/feed.php';

require_post_with_csrf();

$authorId = person_from_form() ?? redirect_to('/post.php?error=who');
$isPhoto  = ($_POST['kind'] ?? '') === 'photo';

$photo = null;
if ($isPhoto) {
    try {
        $photo = save_photo($_FILES['photo'] ?? null);
    } catch (RuntimeException $ex) {
        error_log('teamreid upload rejected: ' . $ex->getMessage());
        redirect_to('/post.php?error=photo');
    }
}

// A quote works on its own or as a photo's caption.
$text   = trim((string) ($_POST['body'] ?? ''));
$body   = $text === '' ? null : mb_substr($text, 0, MAX_BODY_LENGTH);
$said   = (int) ($_POST['said_by'] ?? 0);
$saidBy = $body !== null && person_exists($said) ? $said : null;

if ($body === null && $photo === null) {
    redirect_to('/post.php?error=empty');
}

db()->prepare('INSERT INTO posts (author_id, said_by_id, body, photo, owner_hash) VALUES (?, ?, ?, ?, ?)')
    ->execute([$authorId, $saidBy, $body, $photo, device_hash(create: true)]);

remember_person($authorId);
redirect_to('/');
