<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/feed.php';

require_post_with_csrf();

if (!delete_own_post((int) ($_POST['post_id'] ?? 0), device_hash())) {
    http_response_code(403);
    exit('You can only delete posts made from this device');
}
redirect_to('/');
