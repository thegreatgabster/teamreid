<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/db.php';
require_once dirname(__DIR__) . '/src/layout.php';

$characters = db()->query(
    'SELECT c.slug, c.name, c.tagline, c.photo,
            (SELECT COUNT(*) FROM quotes    q WHERE q.character_id = c.id) AS quote_count,
            (SELECT COUNT(*) FROM reactions r WHERE r.character_id = c.id) AS reaction_count
     FROM characters c
     ORDER BY c.name'
)->fetchAll();

render_header('the crew', 'pick your fighter');
?>

<ul class="grid">
<?php foreach ($characters as $c): ?>
  <li class="card">
    <a href="<?= e(character_url($c['slug'])) ?>">
      <?php if ($c['photo']): ?>
        <img class="portrait" src="/assets/img/<?= e($c['photo']) ?>" alt="<?= e($c['name']) ?>">
      <?php else: ?>
        <div class="portrait placeholder" aria-hidden="true"><?= e(mb_substr($c['name'], 0, 1)) ?></div>
      <?php endif; ?>
      <h2><?= e($c['name']) ?></h2>
      <?php if ($c['tagline']): ?><p class="tagline"><?= e($c['tagline']) ?></p><?php endif; ?>
      <p class="counts">
        <?= (int) $c['quote_count'] ?> quotes · <?= (int) $c['reaction_count'] ?> reactions
      </p>
    </a>
  </li>
<?php endforeach; ?>
</ul>

<?php if (!$characters): ?>
  <p class="empty">No characters yet. Add some rows to <code>characters</code>.</p>
<?php endif; ?>

<?php render_footer(); ?>
