<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/db.php';
require_once dirname(__DIR__) . '/src/layout.php';

$slug = (string) ($_GET['slug'] ?? '');

$stmt = db()->prepare('SELECT * FROM characters WHERE slug = ?');
$stmt->execute([$slug]);
$character = $stmt->fetch();

if (!$character) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$quotes = db()->prepare(
    'SELECT body, submitted_by, created_at FROM quotes
     WHERE character_id = ? ORDER BY created_at DESC, id DESC'
);
$quotes->execute([$character['id']]);
$quotes = $quotes->fetchAll();

$reactions = db()->prepare(
    'SELECT emoji, COUNT(*) AS n FROM reactions WHERE character_id = ? GROUP BY emoji'
);
$reactions->execute([$character['id']]);
$counts = array_column($reactions->fetchAll(), 'n', 'emoji');

$token = csrf_token();

render_header($character['name'], $character['tagline']);
?>

<article class="profile">
  <?php if ($character['photo']): ?>
    <img class="portrait large" src="/assets/img/<?= e($character['photo']) ?>" alt="<?= e($character['name']) ?>">
  <?php else: ?>
    <div class="portrait large placeholder" aria-hidden="true"><?= e(mb_substr($character['name'], 0, 1)) ?></div>
  <?php endif; ?>

  <h1><?= e($character['name']) ?></h1>
  <?php if ($character['bio']): ?><p class="bio"><?= e($character['bio']) ?></p><?php endif; ?>

  <form class="reactions" method="post" action="/actions/react.php">
    <input type="hidden" name="csrf" value="<?= e($token) ?>">
    <input type="hidden" name="slug" value="<?= e($character['slug']) ?>">
    <?php foreach (ALLOWED_EMOJI as $emoji): ?>
      <button type="submit" name="emoji" value="<?= e($emoji) ?>" class="react">
        <span class="emoji"><?= e($emoji) ?></span>
        <span class="n"><?= (int) ($counts[$emoji] ?? 0) ?></span>
      </button>
    <?php endforeach; ?>
  </form>
</article>

<section class="quotes">
  <h2>Things they have said</h2>

  <?php if ($quotes): ?>
    <ul>
    <?php foreach ($quotes as $q): ?>
      <li>
        <blockquote><?= e($q['body']) ?></blockquote>
        <?php if ($q['submitted_by']): ?>
          <cite>submitted by <?= e($q['submitted_by']) ?></cite>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p class="empty">Nothing yet. Be the first to snitch.</p>
  <?php endif; ?>

  <form class="add-quote" method="post" action="/actions/add_quote.php">
    <input type="hidden" name="csrf" value="<?= e($token) ?>">
    <input type="hidden" name="slug" value="<?= e($character['slug']) ?>">
    <label>
      What did they say?
      <textarea name="body" rows="3" maxlength="<?= MAX_QUOTE_LENGTH ?>" required></textarea>
    </label>
    <label>
      Your name (optional)
      <input type="text" name="submitted_by" maxlength="<?= MAX_AUTHOR_LENGTH ?>">
    </label>
    <button type="submit">Add it</button>
  </form>
</section>

<p class="back"><a href="/">← everyone else</a></p>

<?php render_footer(); ?>
