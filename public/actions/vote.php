<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/feed.php';

require_post_with_csrf();

$postId = (int) ($_POST['post_id'] ?? 0);
if (!post_exists($postId)) {
    http_response_code(404);
    exit('No such post');
}

toggle_vote($postId, device_hash(create: true), current_person_id());
redirect_to('/#post-' . $postId);
