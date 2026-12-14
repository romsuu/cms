<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';
require __DIR__ . '/../includes/functions.php';

$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

session_set_cookie_params([
  'httponly' => true,
  'secure' => $isHttps,
  'samesite' => 'Strict'
]);

session_start();

if (empty($_SESSION['csrf'])) {
  $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $token = (string) ($_POST['csrf'] ?? '');

  if (!hash_equals($_SESSION['csrf'], $token)) {
    $error = 'Päring aegus. Laadi leht uuesti ja proovi uuesti.';
  } elseif (isset($_POST['login'])) {
    $password = (string) ($_POST['password'] ?? '');

    if (password_verify($password, ADMIN_PASSWORD_HASH)) {
      session_regenerate_id(true);
      $_SESSION['logged_in'] = true;
      $_SESSION['csrf'] = bin2hex(random_bytes(32));

      header('Location: index.php');
      exit;
    }

    $error = 'Vale parool.';
  } elseif (!empty($_SESSION['logged_in']) && isset($_POST['logout'])) {
    $_SESSION = [];
    session_destroy();

    header('Location: index.php');
    exit;
  } elseif (
    !empty($_SESSION['logged_in'])
    && (
      isset($_POST['save'])
      || isset($_POST['add_event'])
      || isset($_POST['add_live'])
    )
  ) {
    $data = loadContent();

    $data['name'] = trim((string) ($_POST['name'] ?? ''));
    $data['tagline'] = trim((string) ($_POST['tagline'] ?? ''));
    $data['intro'] = trim((string) ($_POST['intro'] ?? ''));

    $discord = trim((string) ($_POST['discord'] ?? ''));
    $discordParts = parse_url($discord);
    $data['discord'] = (
      $discordParts
      && strtolower((string) ($discordParts['scheme'] ?? '')) === 'https'
      && !empty($discordParts['host'])
    ) ? $discord : '#';

    $email = trim((string) ($_POST['email'] ?? ''));
    $data['email'] = filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';

    $events = [];
    $eventTitles = $_POST['event_title'] ?? [];
    $eventDetails = $_POST['event_details'] ?? [];
    $eventLabels = $_POST['event_label'] ?? [];

    foreach ($eventTitles as $i => $title) {
      $title = trim((string) $title);

      if ($title !== '') {
        $events[] = [
          'title' => $title,
          'details' => trim((string) ($eventDetails[$i] ?? '')),
          'label' => trim((string) ($eventLabels[$i] ?? 'Info')) ?: 'Info'
        ];
      }
    }

    if (isset($_POST['add_event'])) {
      $events[] = [
        'title' => 'Uus üritus',
        'details' => '',
        'label' => 'Tulemas'
      ];
    }

    $data['events'] = array_values($events);

    $lives = [];
    $liveTitles = $_POST['live_title'] ?? [];
    $liveUrls = $_POST['live_url'] ?? [];
    $liveDates = $_POST['live_date'] ?? [];
    $liveStatuses = $_POST['live_status'] ?? [];

    foreach ($liveTitles as $i => $title) {
      $title = trim((string) $title);

      if ($title !== '') {
        $status = (string) ($liveStatuses[$i] ?? 'Salvestus');

        $lives[] = [
          'title' => $title,
          'url' => trim((string) ($liveUrls[$i] ?? '')),
          'date' => trim((string) ($liveDates[$i] ?? '')),
          'status' => in_array(
            $status,
            ['Praegu live’is', 'Salvestus'],
            true
          ) ? $status : 'Salvestus'
        ];
      }
    }

    if (isset($_POST['add_live'])) {
      $lives[] = [
        'title' => 'Uus video',
        'url' => '',
        'date' => '',
        'status' => 'Salvestus'
      ];
    }

    $data['lives'] = array_values($lives);

    if (saveContent($data)) {
      $notice = 'Muudatused salvestatud.';
    } else {
      $error = 'Salvestamine ebaõnnestus. Kontrolli storage-kausta failiõigusi.';
    }
  }
}

$data = loadContent();
$loggedIn = !empty($_SESSION['logged_in']);
$events = is_array($data['events'] ?? null) ? $data['events'] : [];
$lives = is_array($data['lives'] ?? null) ? $data['lives'] : [];
?>
<!doctype html>
<html lang="et">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#10131c">
<title>Admin — <?= e((string) ($data['name'] ?? 'Pelmeeni Pataljon')) ?></title>
<link rel="stylesheet" href="../assets/site.css">

<style>
.admin-main { max-width: 800px; padding: 32px 0 60px; }
.panel {
  padding: 24px;
  margin: 18px 0;
  border: 1px solid #30394b;
  border-radius: 16px;
  background: #191e2b;
}
label { display: block; margin: 15px 0 6px; font-weight: 700; }
input, textarea, select {
  width: 100%;
  padding: 11px 12px;
  border: 1px solid #3a455b;
  border-radius: 9px;
  background: #10131c;
  color: #f5f7fb;
  font: inherit;
}
textarea { min-height: 90px; resize: vertical; }
button {
  display: inline-block;
  margin: 14px 8px 0 0;
  padding: 11px 16px;
  border: 0;
  border-radius: 9px;
  background: #91f2c3;
  color: #102019;
  font: inherit;
  font-weight: 800;
  cursor: pointer;
}
button.secondary { background: #30394b; color: #fff; }
.message { padding: 12px; border-radius: 9px; background: #20372f; }
.error { background: #482b32; }
.item { padding: 16px 0; border-top: 1px solid #30394b; }
.hint { color: #aab3c5; }
</style>
</head>

<body>
<?php
$basePath = '../';
require __DIR__ . '/../includes/header.php';
?>

<main class="container admin-main">
<h1>Admin-paneel</h1>
<p class="hint">Muuda avaliku lehe infot, üritusi ja YouTube’i videoid.</p>

<?php if ($error !== ''): ?>
<p class="message error"><?= e($error) ?></p>
<?php endif; ?>

<?php if ($notice !== ''): ?>
<p class="message"><?= e($notice) ?></p>
<?php endif; ?>

<?php if (!$loggedIn): ?>
<section class="panel">
<h2>Admini sisselogimine</h2>

<form method="post">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

<label for="password">Parool</label>
<input
id="password"
name="password"
type="password"
required
autocomplete="current-password"
>

<button name="login" value="1">Logi sisse</button>
</form>
</section>
<?php else: ?>

<?php require __DIR__ . '/../includes/admin_menu.php'; ?>

<form method="post">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

<section class="panel">
<h2>Lehe info</h2>

<label for="name">Kogukonna nimi</label>
<input
id="name"
name="name"
value="<?= e((string) ($data['name'] ?? '')) ?>"
>

<label for="tagline">Avalehe pealkiri</label>
<input
id="tagline"
name="tagline"
value="<?= e((string) ($data['tagline'] ?? '')) ?>"
>

<label for="intro">Tutvustus</label>
<textarea id="intro" name="intro"><?= e((string) ($data['intro'] ?? '')) ?></textarea>

<label for="discord">Discordi kutselink</label>
<input
id="discord"
name="discord"
type="url"
value="<?= e((string) ($data['discord'] ?? '')) ?>"
>

<label for="email">Kontaktmeil</label>
<input
id="email"
name="email"
type="email"
value="<?= e((string) ($data['email'] ?? '')) ?>"
>
</section>

<section class="panel">
<h2>Üritused</h2>
<p class="hint">
Tühjenda ürituse pealkiri ja salvesta selle kustutamiseks.
</p>

<?php foreach ($events as $i => $event): ?>
<div class="item">
<h3>Üritus <?= $i + 1 ?></h3>

<label>Pealkiri</label>
<input
name="event_title[]"
value="<?= e((string) ($event['title'] ?? '')) ?>"
>

<label>Kirjeldus või aeg</label>
<input
name="event_details[]"
value="<?= e((string) ($event['details'] ?? '')) ?>"
>

<label>Silt</label>
<input
name="event_label[]"
value="<?= e((string) ($event['label'] ?? 'Info')) ?>"
>
</div>
<?php endforeach; ?>

<button class="secondary" name="add_event" value="1">
Lisa üritus
</button>
</section>

<section class="panel">
<h2>YouTube’i lived ja salvestused</h2>
<p class="hint">
Lisa YouTube’i video-, live- või lühilink.
Tühjenda pealkiri ja salvesta video kustutamiseks.
</p>

<?php foreach ($lives as $i => $live): ?>
<div class="item">
<h3>Video <?= $i + 1 ?></h3>

<label>Pealkiri</label>
<input
name="live_title[]"
value="<?= e((string) ($live['title'] ?? '')) ?>"
>

<label>YouTube’i link</label>
<input
name="live_url[]"
type="url"
value="<?= e((string) ($live['url'] ?? '')) ?>"
>

<label>Kuupäev</label>
<input
name="live_date[]"
value="<?= e((string) ($live['date'] ?? '')) ?>"
placeholder="Näiteks 14.12.2026"
>

<label>Staatus</label>
<select name="live_status[]">
<option
value="Salvestus"
<?= ($live['status'] ?? '') === 'Salvestus' ? 'selected' : '' ?>
>
Salvestus
</option>

<option
value="Praegu live’is"
<?= ($live['status'] ?? '') === 'Praegu live’is' ? 'selected' : '' ?>
>
Praegu live’is
</option>
</select>
</div>
<?php endforeach; ?>

<button class="secondary" name="add_live" value="1">
Lisa YouTube’i video
</button>
</section>

<button name="save" value="1">Salvesta muudatused</button>
</form>

<form method="post">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<button class="secondary" name="logout" value="1">Logi välja</button>
</form>
<?php endif; ?>
</main>
</body>
</html>
