<?php

declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/homepage_builder.php';
require __DIR__ . '/includes/layout.php';

$data = loadContent();

$discord = (string) ($data['discord'] ?? '#');
$email = (string) ($data['email'] ?? '');
$name = (string) ($data['name'] ?? 'Pelmeeni Pataljon');

$events = is_array($data['events'] ?? null)
? $data['events']
: [];

$builderEnabled = !empty($data['homepage_enabled']);
$blocks = homepageBlocks($data);
$layout = loadLayout();

?>
<!doctype html>
<html lang="et">
<head>
<meta charset="utf-8">

<meta
name="viewport"
content="width=device-width, initial-scale=1"
>

<meta name="theme-color" content="#10131c">

<meta
name="description"
content="<?= e((string) ($data['intro'] ?? '')) ?>"
>

<title><?= e($name) ?></title>

<link rel="stylesheet" href="assets/site.css">
<link rel="stylesheet" href="assets/homepage-builder.css">
<?php if ($layout === 'gaming'): ?>
<link rel="stylesheet" href="theme/layouts/gaming.css">
<?php endif; ?>
</head>
<body>

<?php
$basePath = '';
require __DIR__ . '/includes/header.php';
?>

<main>
<?php if ($builderEnabled): ?>
<div class="container homepage-blocks">

<?php $headingShown = false; ?>

<?php foreach ($blocks as $block): ?>
<?php if (empty($block['visible'])): ?>
<?php continue; ?>
<?php endif; ?>

<?php if ($block['type'] === 'heading'): ?>
<section class="homepage-block homepage-block-heading">
<?php if (!$headingShown): ?>
<h1><?= e($block['title']) ?></h1>
<?php $headingShown = true; ?>
<?php else: ?>
<h2><?= e($block['title']) ?></h2>
<?php endif; ?>
</section>

<?php elseif ($block['type'] === 'text'): ?>
<section class="homepage-block homepage-block-text">
<?php if ($block['title'] !== ''): ?>
<h2><?= e($block['title']) ?></h2>
<?php endif; ?>

<?php if ($block['content'] !== ''): ?>
<p><?= e($block['content']) ?></p>
<?php endif; ?>
</section>

<?php elseif ($block['type'] === 'image'): ?>
<?php if ($block['image'] !== ''): ?>
<figure class="homepage-block homepage-block-image">
<img
src="<?= e($block['image']) ?>"
alt="<?= e($block['alt']) ?>"
loading="lazy"
>
</figure>
<?php endif; ?>

<?php elseif ($block['type'] === 'button'): ?>
<?php if (
    $block['title'] !== ''
    && $block['url'] !== ''
): ?>
<div class="homepage-block homepage-block-button">
<a
class="button"
href="<?= e($block['url']) ?>"
>
<?= e($block['title']) ?>
</a>
</div>
<?php endif; ?>

<?php elseif ($block['type'] === 'events'): ?>
<section
class="homepage-block homepage-block-events"
id="uritused"
>
<h2>
<?= e(
    $block['title'] !== ''
    ? $block['title']
    : 'Üritused'
) ?>
</h2>

<?php if (!$events): ?>
<p>Praegu pole üritusi lisatud.</p>
<?php else: ?>
<?php foreach ($events as $event): ?>
<?php if (!is_array($event)) continue; ?>

<article class="event">
<div>
<h3>
<?= e(
    (string) ($event['title'] ?? '')
) ?>
</h3>

<p>
<?= e(
    (string) ($event['details'] ?? '')
) ?>
</p>
</div>

<span class="tag">
<?= e(
    (string) ($event['label'] ?? 'Info')
) ?>
</span>
</article>
<?php endforeach; ?>
<?php endif; ?>
</section>

<?php elseif ($block['type'] === 'grid'): ?>
<?php
$visibleItems = array_slice(
    $block['items'],
    0,
    $block['columns'] * $block['rows']
);
?>

<section class="homepage-block homepage-block-grid">
<?php if ($block['title'] !== ''): ?>
<h2><?= e($block['title']) ?></h2>
<?php endif; ?>

<div
class="homepage-grid"
style="--grid-columns: <?= (int) $block['columns'] ?>;"
>
<?php foreach ($visibleItems as $item): ?>
<article class="homepage-grid-card">
<?php if ($item['image'] !== ''): ?>
<img
src="<?= e($item['image']) ?>"
alt="<?= e($item['alt']) ?>"
loading="lazy"
>
<?php endif; ?>

<?php if ($item['title'] !== ''): ?>
<h3><?= e($item['title']) ?></h3>
<?php endif; ?>

<?php if ($item['content'] !== ''): ?>
<p><?= e($item['content']) ?></p>
<?php endif; ?>

<?php if (
    $item['button_text'] !== ''
    && $item['url'] !== ''
): ?>
<a
class="button"
href="<?= e($item['url']) ?>"
>
<?= e($item['button_text']) ?>
</a>
<?php endif; ?>
</article>
<?php endforeach; ?>
</div>
</section>
<?php endif; ?>
<?php endforeach; ?>
</div>

<?php else: ?>

<section class="hero">
<div class="container">
<span class="eyebrow">
Mängi koos. Leia oma tiim.
</span>

<h1>
<?= e(
    (string) (
        $data['tagline']
        ?? 'Hea tiim. Head mängud. Pelmeenid laual.'
    )
) ?>
</h1>

<p><?= e((string) ($data['intro'] ?? '')) ?></p>

<div class="actions">
<a class="button" href="<?= e($discord) ?>">
Liitu meiega
</a>

<a class="button secondary" href="lived.php">
Vaata meie live’e
</a>
</div>
</div>
</section>

<section id="meist">
<div class="container">
<div class="section-head">
<h2>Mängimine on parem koos</h2>

<p>
Leia mängukaaslasi, liitu kogukonna üritustega
ja hoia head mänguõhkkonda.
</p>
</div>

<div class="grid">
<article class="card">
<div class="icon" aria-hidden="true">✦</div>

<h3>Leia mängukaaslasi</h3>

<p>
Leia seltskond oma lemmikmängudesse ja lepi
mänguaeg kokku.
</p>
</article>

<article class="card">
<div class="icon" aria-hidden="true">◈</div>

<h3>Osale üritustel</h3>

<p>
Mänguõhtud, turniirid ja kogukonna loosimised.
</p>
</article>

<article class="card">
<div class="icon" aria-hidden="true">▶</div>

<h3>Vaata meie live’e</h3>

<p>
Vaata Pelmeeni Pataljoni otseülekandeid ja
varasemaid salvestusi.
</p>
</article>
</div>
</div>
</section>

<section id="uritused">
<div class="container">
<div class="section-head">
<h2>Üritused</h2>

<p>
Uued mänguõhtud ja kogukonna sündmused saad
lisada admin-paneelist.
</p>
</div>

<?php if (!$events): ?>
<p>Praegu pole üritusi lisatud.</p>
<?php else: ?>
<?php foreach ($events as $event): ?>
<?php if (!is_array($event)) continue; ?>

<article class="event">
<div>
<h3>
<?= e((string) ($event['title'] ?? '')) ?>
</h3>

<p>
<?= e((string) ($event['details'] ?? '')) ?>
</p>
</div>

<span class="tag">
<?= e((string) ($event['label'] ?? 'Info')) ?>
</span>
</article>
<?php endforeach; ?>
<?php endif; ?>
</div>
</section>

<section>
<div class="container">
<div class="community">
<h2>Hea kogukond algab meist</h2>

<p>
Ole teiste suhtes viisakas, väldi spämmimist ning
järgi mängude ja platvormide reegleid.
</p>

<a class="button" href="<?= e($discord) ?>">
Tule Discordi
</a>
</div>
</div>
</section>

<?php endif; ?>
</main>

<footer>
<div class="container">
© <?= date('Y') ?> <?= e($name) ?>

<?php if ($email !== ''): ?>
· <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
<?php endif; ?>
</div>
</footer>

</body>
</html>
