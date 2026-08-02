<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function render_header(string $title, ?string $subtitle = null): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · team reid</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header class="site-header">
  <a class="wordmark" href="/">team<span>reid</span></a>
  <?php if ($subtitle !== null): ?><p class="subtitle"><?= e($subtitle) ?></p><?php endif; ?>
</header>
<main>
<?php
}

function render_footer(): void
{
    ?>
</main>
<footer class="site-footer">
  <p>served from a mac mini in someone's house</p>
</footer>
</body>
</html>
<?php
}
