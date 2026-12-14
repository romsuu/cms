<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';

$data = loadContent();
$discord = (string) ($data['discord'] ?? '#');
$email = (string) ($data['email'] ?? '');
$name = (string) ($data['name'] ?? 'Pelmeeni Pataljon');
$events = is_array($data['events'] ?? null) ? $data['events'] : [];
?>
<!doctype html>
<html lang="et">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#10131c">
<meta name="description" content="<?= e((string) ($data['intro'] ?? '')) ?>">
<title><?= e($name) ?></title>
<link rel="stylesheet" href="assets/site.css">
</head>

<body>
<!-- AVALEHE-TEST-123 -->
<?php
$basePath = '';
require __DIR__ . '/includes/header.php';
?>

<main>
<section class="hero">
<div class="container">
<span class="eyebrow">Mängi koos. Leia oma tiim.</span>
<h1><?= e((string) ($data['tagline'] ?? 'Hea tiim. Head mängud. Pelmeenid laual.')) ?></h1>
<p><?= e((string) ($data['intro'] ?? '')) ?></p>

<div class="actions">
<a class="button" href="<?= e($discord) ?>">Liitu meiega</a>
<a class="button secondary" href="lived.php">Vaata meie live’e</a>
</div>
</div>
</section>

<section id="meist">
<div class="container">
<div class="section-head">
<h2>Mängimine on parem koos</h2>
<p>Leia mängukaaslasi, liitu kogukonna üritustega ja hoia head mänguõhkkonda.</p>
</div>

<div class="grid">
<article class="card">
<div class="icon" aria-hidden="true">✦</div>
<h3>Leia mängukaaslasi</h3>
<p>Leia seltskond oma lemmikmängudesse ja lepi mänguaeg kokku.</p>
</article>

<article class="card">
<div class="icon" aria-hidden="true">◈</div>
<h3>Osale üritustel</h3>
<p>Mänguõhtud, turniirid ja kogukonna loosimised.</p>
</article>

<article class="card">
<div class="icon" aria-hidden="true">▶</div>
<h3>Vaata meie live’e</h3>
<p>Vaata Pelmeeni Pataljoni otseülekandeid ja varasemaid salvestusi.</p>
</article>
</div>
</div>
</section>

<section id="uritused">
<div class="container">
<div class="section-head">
<h2>Üritused</h2>
<p>Uued mänguõhtud ja kogukonna sündmused saad lisada admin-paneelist.</p>
</div>

<?php if (!$events): ?>
<p>Praegu pole üritusi lisatud.</p>
<?php else: ?>
<?php foreach ($events as $event): ?>
<article class="event">
<div>
<h3><?= e((string) ($event['title'] ?? '')) ?></h3>
<p><?= e((string) ($event['details'] ?? '')) ?></p>
</div>
<span class="tag"><?= e((string) ($event['label'] ?? 'Info')) ?></span>
</article>
<?php endforeach; ?>
<?php endif; ?>
</div>
</section>

<section>
<div class="container">
<div class="community">
<h2>Hea kogukond algab meist</h2>
<p>Ole teiste suhtes viisakas, väldi spämmimist ning järgi mängude ja platvormide reegleid.</p>
<a class="button" href="<?= e($discord) ?>">Tule Discordi</a>
</div>
</div>
</section>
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
