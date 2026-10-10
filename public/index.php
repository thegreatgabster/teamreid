<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/feed.php';
require_once dirname(__DIR__) . '/src/layout.php';

[$featured, $posts] = feed(current_person_id());

render_header("team reid's feed");
?>
<header class="top">
  <div>
    <p class="eyebrow"><?= e(date('l')) ?></p>
    <h1>team reid's feed</h1>
  </div>
  <a class="fab" href="/post.php" aria-label="new post"><?= ICON_PLUS ?></a>
</header>

<?php if ($featured !== null) render_post($featured, true); ?>
<?php foreach ($posts as $p) render_post($p); ?>

<?php if ($featured === null && !$posts): ?>
  <p class="empty">nothing yet. tap + to post the first one.</p>
<?php endif; ?>

<?php render_footer(); ?>
