<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/feed.php';
require_once dirname(__DIR__) . '/src/layout.php';

const ERRORS = [
    'who'   => 'pick who you are',
    'empty' => 'add a quote or a photo',
    'photo' => "that photo didn't work. use a jpeg, png, gif or webp under 10 mb",
];

$people = all_people();
$error  = ERRORS[$_GET['error'] ?? ''] ?? null;

render_header('new post');
?>
<form class="compose" method="post" action="/actions/post.php" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <header class="bar">
    <a href="/">Cancel</a>
    <h1>New post</h1>
    <button class="primary">Post</button>
  </header>

  <?php if ($error !== null): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>

  <div class="segmented" role="radiogroup" aria-label="post type">
    <label><input type="radio" name="kind" value="quote" checked>Quote</label>
    <label><input type="radio" name="kind" value="photo">Photo</label>
  </div>

  <div class="field quote-only">
    <label class="label" for="body">What was said</label>
    <textarea id="body" name="body" maxlength="<?= MAX_BODY_LENGTH ?>" placeholder="Type the quote…"></textarea>
  </div>

  <div class="field photo-only">
    <label class="label" for="photo">Photo</label>
    <input id="photo" type="file" name="photo" accept="<?= e(implode(',', array_keys(PHOTO_TYPES))) ?>">
  </div>

  <fieldset class="field quote-only">
    <legend class="label">Who said it</legend>
    <div class="chips">
      <?php foreach ($people as $p): ?>
      <label class="chip"><input type="radio" name="said_by" value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></label>
      <?php endforeach; ?>
    </div>
  </fieldset>

  <fieldset class="field">
    <legend class="label">You are</legend>
    <?php render_person_cards($people, current_person_id()); ?>
  </fieldset>
</form>
<?php render_footer(); ?>
