<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/layout.php';

http_response_code(404);
render_header('not found', '404');
?>
<p class="empty">Nobody here by that name.</p>
<p class="back"><a href="/">← everyone else</a></p>
<?php render_footer(); ?>
