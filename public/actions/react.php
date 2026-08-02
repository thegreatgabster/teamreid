<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/db.php';
require_once dirname(__DIR__, 2) . '/src/helpers.php';

require_post_with_csrf();

$slug  = (string) ($_POST['slug'] ?? '');
$emoji = (string) ($_POST['emoji'] ?? '');

// Whitelist only — the emoji is stored and re-rendered, so we never take
// whatever the client felt like sending.
if (!in_array($emoji, ALLOWED_EMOJI, true)) {
    http_response_code(400);
    exit('Unknown reaction');
}

$stmt = db()->prepare('SELECT id FROM characters WHERE slug = ?');
$stmt->execute([$slug]);
$characterId = $stmt->fetchColumn();

if ($characterId === false) {
    http_response_code(404);
    exit('No such character');
}

$insert = db()->prepare('INSERT INTO reactions (character_id, emoji) VALUES (?, ?)');
$insert->execute([$characterId, $emoji]);

redirect_to(character_url($slug));
