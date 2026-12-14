<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/layout.php';

$data = loadContent();
$name = (string) ($data['name'] ?? 'Pelmeeni Pataljon');
$layout = loadLayout();
$allLives = is_array($data['lives'] ?? null) ? array_reverse($data['lives']) : [];

$lives = [];

foreach ($allLives as $live) {
    $id = youtubeId((string) ($live['url'] ?? ''));

    if ($id !== '') {
        $live['_video_id'] = $id;
        $lives[] = $live;
    }
}

$perPage = 9;
$total = count($lives);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = $page === false || $page === null ? 1 : max(1, min($page, $totalPages));
$videosOnPage = array_slice($lives, ($page - 1) * $perPage, $perPage);
?>
<!doctype html>
<html lang="et">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#10131c">
<title>Lived — <?= e($name) ?></title>
<link rel="stylesheet" href="assets/site.css">
<?php if ($layout === 'gaming'): ?>
<link rel="stylesheet" href="theme/layouts/gaming.css">
<?php endif; ?>
</head>

<body>
<?php
$basePath = '';
require __DIR__ . '/includes/header.php';
?>

<main class="container page-main">
<h1>Pelmeeni Pataljoni lived</h1>
<p class="intro">Otseülekanded ja varasemad mänguõhtud — lehel kuvatakse kuni 9 videot korraga.</p>

<?php if ($total === 0): ?>
<p class="empty">Videoid pole veel lisatud. Uued ülekanded ilmuvad siia.</p>
<?php else: ?>
<div class="video-grid">
<?php foreach ($videosOnPage as $live): ?>
<article class="video">
<iframe
class="player"
src="https://www.youtube.com/embed/<?= e((string) $live['_video_id']) ?>"
title="<?= e((string) ($live['title'] ?? 'YouTube’i video')) ?>"
loading="lazy"
allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
referrerpolicy="strict-origin-when-cross-origin"
allowfullscreen>
</iframe>

<h2><?= e((string) ($live['title'] ?? 'YouTube’i video')) ?></h2>

<?php if (!empty($live['date'])): ?>
<p class="meta"><?= e((string) $live['date']) ?></p>
<?php endif; ?>

<span class="tag"><?= e((string) ($live['status'] ?? 'Salvestus')) ?></span>
</article>
<?php endforeach; ?>
</div>

<?php if ($totalPages > 1): ?>
<nav class="pagination" aria-label="Videote leheküljed">
<?php if ($page > 1): ?>
<a href="?page=<?= $page - 1 ?>" aria-label="Eelmine leht">‹</a>
<?php else: ?>
<span class="disabled" aria-hidden="true">‹</span>
<?php endif; ?>

<?php for ($i = 1; $i <= $totalPages; $i++): ?>
<?php if ($i === $page): ?>
<span class="current" aria-current="page"><?= $i ?></span>
<?php else: ?>
<a href="?page=<?= $i ?>"><?= $i ?></a>
<?php endif; ?>
<?php endfor; ?>

<?php if ($page < $totalPages): ?>
<a href="?page=<?= $page + 1 ?>" aria-label="Järgmine leht">›</a>
<?php else: ?>
<span class="disabled" aria-hidden="true">›</span>
<?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
</main>
<footer class="site-footer">
<div class="container">
<p>&copy; <?= date('Y') ?> <?= e($name) ?>. Kõik õigused kaitstud.</p>
</div>
</footer>
</body>
</html>
