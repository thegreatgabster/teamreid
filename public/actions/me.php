<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/feed.php';

require_post_with_csrf();

$me = person_from_form() ?? redirect_to('/me.php?vote=' . (int) ($_POST['vote'] ?? 0));
remember_person($me);

// Finish the upvote that sent them here. Add only: they just picked themselves.
$postId = (int) ($_POST['vote'] ?? 0);
if (post_exists($postId)) {
    db()->prepare('INSERT OR IGNORE INTO votes (post_id, person_id) VALUES (?, ?)')->execute([$postId, $me]);
    redirect_to('/#post-' . $postId);
}
redirect_to('/');
