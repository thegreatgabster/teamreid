<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/layout.php';

http_response_code(404);
render_header('not found');
?>
<p class="empty">nothing here. <a href="/">back to the feed</a></p>
<?php render_footer(); ?>
