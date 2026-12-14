<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';

$data = loadContent();
$name = (string) ($data['name'] ?? 'Pelmeeni Pataljon');

$gallery = is_array($data['gallery'] ?? null)
    ? $data['gallery']
    : [];

$images = [];

foreach ($gallery as $image) {
    if (!is_array($image)) {
        continue;
    }

    $title = trim((string) ($image['title'] ?? ''));
    $url = trim((string) ($image['url'] ?? ''));
    $parts = parse_url($url);

    if (
        $title === ''
        || !filter_var($url, FILTER_VALIDATE_URL)
        || !$parts
        || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
        || empty($parts['host'])
    ) {
        continue;
    }

    $images[] = $image;
}
?>
<!doctype html>
<html lang="et">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#10131c">
  <meta name="description" content="Pelmeeni Pataljoni kogukonna pildigalerii.">
  <title>Galerii — <?= e($name) ?></title>
  <link rel="stylesheet" href="assets/site.css">
</head>

<body>
  <?php
  $basePath = '';
  require __DIR__ . '/includes/header.php';
  ?>

  <main class="container page-main">
    <h1>Galerii</h1>
    <p class="intro">Pelmeeni Pataljoni mänguhetked ja kogukonna mälestused.</p>

    <?php if (!$images): ?>
      <p class="empty">Galeriis pole veel pilte.</p>
    <?php else: ?>
      <div class="gallery-grid">
        <?php foreach ($images as $image): ?>
          <?php
          $title = (string) $image['title'];
          $url = (string) $image['url'];
          $description = (string) ($image['description'] ?? '');
          ?>

          <article class="gallery-card">
            <a
              href="<?= e($url) ?>"
              target="_blank"
              rel="noopener noreferrer"
              aria-label="<?= e('Ava suurem pilt: ' . $title) ?>"
            >
              <img
                src="<?= e($url) ?>"
                alt="<?= e($title) ?>"
                loading="lazy"
                decoding="async"
              >
            </a>

            <div class="gallery-card-content">
              <h2><?= e($title) ?></h2>

              <?php if ($description !== ''): ?>
                <p><?= e($description) ?></p>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>

  <footer>
    <div class="container">
      © <?= date('Y') ?> <?= e($name) ?>
    </div>
  </footer>
</body>
</html>
