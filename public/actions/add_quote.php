<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/db.php';
require_once dirname(__DIR__, 2) . '/src/helpers.php';

require_post_with_csrf();

$slug = (string) ($_POST['slug'] ?? '');
$body = trim((string) ($_POST['body'] ?? ''));
$by   = trim((string) ($_POST['submitted_by'] ?? ''));

$stmt = db()->prepare('SELECT id FROM characters WHERE slug = ?');
$stmt->execute([$slug]);
$characterId = $stmt->fetchColumn();

if ($characterId === false) {
    http_response_code(404);
    exit('No such character');
}

// Silently ignore empties; cap length so nobody pastes a novel into the DB.
if ($body !== '') {
    $insert = db()->prepare(
        'INSERT INTO quotes (character_id, body, submitted_by) VALUES (?, ?, ?)'
    );
    $insert->execute([
        $characterId,
        mb_substr($body, 0, MAX_QUOTE_LENGTH),
        $by === '' ? null : mb_substr($by, 0, MAX_AUTHOR_LENGTH),
    ]);
}

redirect_to(character_url($slug));
