<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

const ICON_UP    = '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 12V2M2.5 6.5 7 2l4.5 4.5"/></svg>';
const ICON_PLUS  = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M10 3v14M3 10h14"/></svg>';
const ICON_CROWN = '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M2 12h12M2.5 12l-1-7 4 3L8 3l2.5 5 4-3-1 7"/></svg>';

function render_header(string $title): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#F5F5F7">
<title><?= e($title) ?></title>
<link rel="stylesheet" href="/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../public/assets/css/style.css') ?>">
</head>
<body>
<main>
<?php
}

function render_footer(): void
{
    ?>
</main>
</body>
</html>
<?php
}

function render_post(array $p, bool $featured = false): void
{
    $name = $p['said_by'] ?? $p['author'];
    $sub  = ($p['said_by'] !== null ? 'posted by ' . $p['author'] . ' · ' : '') . time_ago($p['created_at']);
    ?>
<article class="post<?= $featured ? ' featured' : '' ?>" id="post-<?= (int) $p['id'] ?>">
  <?php if ($featured): ?><p class="badge"><?= ICON_CROWN ?> <?= $p['photo'] !== null ? 'Photo' : 'Quote' ?> of the week</p><?php endif; ?>
  <?php if ($p['photo'] !== null): ?><img class="photo" src="/uploads/<?= e($p['photo']) ?>" alt="photo from <?= e($p['author']) ?>" loading="lazy"><?php endif; ?>
  <?php if ($p['body'] !== null): ?><p class="quote">“<?= e($p['body']) ?>”</p><?php endif; ?>
  <div class="meta">
    <div class="who">
      <span class="name"><?= e($name) ?></span>
      <span class="sub"><?= e($sub) ?></span>
    </div>
    <?php if ($p['owner']): ?>
    <form method="post" action="/actions/delete.php" onsubmit="return confirm('Delete this post?')">
      <?= csrf_field() ?>
      <input type="hidden" name="post_id" value="<?= (int) $p['id'] ?>">
      <button class="delete">Delete</button>
    </form>
    <?php endif; ?>
    <form method="post" action="/actions/vote.php">
      <?= csrf_field() ?>
      <input type="hidden" name="post_id" value="<?= (int) $p['id'] ?>">
      <button class="vote<?= $p['mine'] ? ' on' : '' ?>" aria-pressed="<?= $p['mine'] ? 'true' : 'false' ?>" aria-label="upvote (<?= (int) $p['votes'] ?>)"><?= ICON_UP ?><?= (int) $p['votes'] ?></button>
    </form>
  </div>
  <?php if ($p['voters']): ?><p class="voters">upvoted by <?= e(implode(', ', $p['voters'])) ?><?= $p['votes'] > count($p['voters']) ? ' + ' . ($p['votes'] - count($p['voters'])) . ' more' : '' ?></p><?php endif; ?>
</article>
<?php
}

/** The "you are" cards, shared by the post screen and the pick-yourself screen. */
function render_person_cards(array $people, ?int $me): void
{
    ?>
<div class="cards">
  <?php foreach ($people as $p): ?>
  <label class="card"><input type="radio" name="person" value="<?= (int) $p['id'] ?>" required<?= $p['id'] === $me ? ' checked' : '' ?>><?= e($p['name']) ?></label>
  <?php endforeach; ?>
  <label class="card add"><input type="radio" name="person" value="new" required><?= ICON_PLUS ?> Add yourself</label>
  <input class="new-name" name="new_name" maxlength="<?= MAX_NAME_LENGTH ?>" placeholder="your name" aria-label="your name" autocomplete="off">
</div>
<?php
}
