<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

function all_people(): array
{
    return db()->query('SELECT id, name FROM people ORDER BY id')->fetchAll();
}

function person_exists(?int $id): bool
{
    if ($id === null) {
        return false;
    }
    $stmt = db()->prepare('SELECT 1 FROM people WHERE id = ?');
    $stmt->execute([$id]);
    return (bool) $stmt->fetchColumn();
}

/** The remembered person, if they still exist. */
function current_person_id(): ?int
{
    $id = cookie_person_id();
    return person_exists($id) ? $id : null;
}

/**
 * Read the "you are" cards from a submitted form: an existing person's id,
 * or "new" plus a name. Returns null if nothing valid was chosen.
 */
function person_from_form(): ?int
{
    $choice = (string) ($_POST['person'] ?? '');
    if ($choice !== 'new') {
        $id = (int) $choice;
        return person_exists($id) ? $id : null;
    }
    $name = mb_strtolower(trim((string) ($_POST['new_name'] ?? '')));
    if ($name === '') {
        return null;
    }
    $name = mb_substr($name, 0, MAX_NAME_LENGTH);
    db()->prepare('INSERT OR IGNORE INTO people (name) VALUES (?)')->execute([$name]);
    $stmt = db()->prepare('SELECT id FROM people WHERE name = ?');
    $stmt->execute([$name]);
    return (int) $stmt->fetchColumn();
}

function post_exists(int $id): bool
{
    $stmt = db()->prepare('SELECT 1 FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    return (bool) $stmt->fetchColumn();
}

/**
 * Tap once to upvote, again to take it back. One vote per device; the name is
 * attached when this device has posted before.
 */
function toggle_vote(int $postId, string $device, ?int $personId): void
{
    if ($personId !== null) {
        // Votes from before device tracking belong to whoever cast them by name.
        db()->prepare("UPDATE OR IGNORE votes SET device_hash = ? WHERE post_id = ? AND device_hash = 'legacy-' || ?")
            ->execute([$device, $postId, $personId]);
    }
    $delete = db()->prepare('DELETE FROM votes WHERE post_id = ? AND device_hash = ?');
    $delete->execute([$postId, $device]);
    if ($delete->rowCount() === 0) {
        db()->prepare('INSERT INTO votes (post_id, device_hash, person_id) VALUES (?, ?, ?)')
            ->execute([$postId, $device, $personId]);
    }
}

/** Delete a post if this device made it. Returns false if it didn't. */
function delete_own_post(int $postId, ?string $device): bool
{
    $stmt = db()->prepare('SELECT photo FROM posts WHERE id = ? AND owner_hash = ?');
    $stmt->execute([$postId, $device]);
    $post = $stmt->fetch();
    if ($post === false) {
        return false;
    }
    db()->prepare('DELETE FROM posts WHERE id = ?')->execute([$postId]); // votes go with it (ON DELETE CASCADE)
    $file = UPLOAD_DIR . '/' . basename((string) $post['photo']);
    if ($post['photo'] !== null && is_file($file)) {
        unlink($file);
    }
    return true;
}

/**
 * Votes push a post up, age pulls it down. Age is in days so a good post
 * stays near the top for a few days in a small group.
 */
function rank_score(int $votes, string $createdAt): float
{
    $days = max(0, time() - strtotime($createdAt . ' UTC')) / 86400;
    return ($votes + 1) / (($days + 1) ** 1.5);
}

/**
 * Returns [quote of the week or null, ranked posts].
 * Quote of the week: most-upvoted post from the last 7 days (newest wins ties).
 */
function feed(?int $me): array
{
    $device = device_hash();
    $stmt = db()->prepare(
        "SELECT p.id, p.body, p.photo, p.created_at,
                a.name AS author, s.name AS said_by,
                p.owner_hash IS NOT NULL AND p.owner_hash = :owner     AS owner,
                COUNT(v.device_hash)                                    AS votes,
                GROUP_CONCAT(vp.name, char(31))                         AS voters,
                MAX(v.device_hash IN (:device, 'legacy-' || :me))       AS mine
         FROM posts p
         JOIN people a       ON a.id = p.author_id
         LEFT JOIN people s  ON s.id = p.said_by_id
         LEFT JOIN votes v   ON v.post_id = p.id
         LEFT JOIN people vp ON vp.id = v.person_id
         GROUP BY p.id
         ORDER BY p.id DESC
         LIMIT 200"
    );
    $stmt->execute(['owner' => $device, 'device' => $device, 'me' => $me]);
    $posts = $stmt->fetchAll();
    foreach ($posts as &$p) {
        $p['voters'] = $p['voters'] === null ? [] : explode("\x1F", $p['voters']);
    }
    unset($p);

    $weekAgo = time() - 7 * 86400;
    $featured = null;
    foreach ($posts as $i => $p) {
        $isRecent = strtotime($p['created_at'] . ' UTC') >= $weekAgo;
        if ($isRecent && $p['votes'] > 0 && ($featured === null || $p['votes'] > $posts[$featured]['votes'])) {
            $featured = $i;
        }
    }

    $top = null;
    if ($featured !== null) {
        $top = $posts[$featured];
        unset($posts[$featured]);
    }

    usort($posts, fn($a, $b) => rank_score((int) $b['votes'], $b['created_at']) <=> rank_score((int) $a['votes'], $a['created_at']));
    return [$top, $posts];
}
