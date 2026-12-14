<?php
$basePath = $basePath ?? '';
$data = $data ?? loadContent();
$name = (string) ($data['name'] ?? 'Pelmeeni Pataljon');
$discord = (string) ($data['discord'] ?? '#');
$theme = loadTheme();

$cssValues = [
  '--bg' => $theme['background'],
'--surface' => $theme['surface'],
'--surface-light' => $theme['surface_light'],
'--text' => $theme['text'],
'--muted' => $theme['muted'],
'--accent' => $theme['accent'],
'--accent-dark' => $theme['accent_dark'],
'--border' => $theme['border']
];

$cssVariables = '';

foreach ($cssValues as $property => $value) {
  $cssVariables .= $property . ':' . $value . ';';
}

$logo = $theme['logo'];

if (
  str_starts_with($logo, 'theme/assets/logo/')
  && !str_contains($logo, '..')
) {
  $logo = $basePath . $logo;
}
?>

<style>
:root { <?= $cssVariables ?> }
@import url("<?= e($basePath) ?>theme/assets/colors.css");
@import url("<?= e($basePath) ?>theme/assets/header.css");
@import url("<?= e($basePath) ?>theme/assets/site.override.css");
</style>

<header class="site-header">
<div class="container nav">
<a class="brand" href="<?= e($basePath) ?>index.php">
<?php if ($logo !== ''): ?>
<img
class="brand-logo"
src="<?= e($logo) ?>"
alt="<?= e($name) ?>"
>
<?php else: ?>
<span class="brand-mark">P</span>
<?php endif; ?>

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
