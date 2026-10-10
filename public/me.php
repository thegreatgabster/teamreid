<?php
declare(strict_types=1);

// Shown when someone upvotes before the site knows who they are.

require_once dirname(__DIR__) . '/src/feed.php';
require_once dirname(__DIR__) . '/src/layout.php';

$voteId = (int) ($_GET['vote'] ?? 0);

render_header('who are you?');
?>
<form class="compose" method="post" action="/actions/me.php">
  <?= csrf_field() ?>
  <input type="hidden" name="vote" value="<?= $voteId ?>">
  <header class="bar">
    <a href="/">Cancel</a>
    <h1>Who are you?</h1>
    <button class="primary">Done</button>
  </header>

  <fieldset class="field">
    <legend class="label">You are</legend>
    <?php render_person_cards(all_people(), null); ?>
  </fieldset>
</form>
<?php render_footer(); ?>
