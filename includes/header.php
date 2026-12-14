<?php
$basePath = $basePath ?? '';
$data = $data ?? [];
$name = (string) ($data['name'] ?? 'Pelmeeni Pataljon');
$discord = (string) ($data['discord'] ?? '#');
?>
<header class="site-header">
  <div class="container nav">
    <a class="brand" href="<?= e($basePath) ?>index.php">
      <span class="brand-mark">P</span>
      <span><?= e($name) ?></span>
    </a>

    <nav aria-label="Põhinavigatsioon">
      <a href="<?= e($basePath) ?>index.php#meist">Meist</a>
      <a href="<?= e($basePath) ?>index.php#uritused">Üritused</a>
      <a href="<?= e($basePath) ?>lived.php">Lived</a>
      <a href="<?= e($basePath) ?>galerii.php">Galerii</a>
      <a class="button" href="<?= e($discord) ?>">Liitu Discordiga</a>
    </nav>
  </div>
</header>
