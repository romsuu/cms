<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

session_set_cookie_params([
  'httponly' => true,
  'secure' => $isHttps,
  'samesite' => 'Strict'
]);

session_start();

function e(string $value): string {
  return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function loadData(): array {
  if (!is_file(DATA_FILE)) {
    return [];
  }

  $data = json_decode((string) file_get_contents(DATA_FILE), true);
  return is_array($data) ? $data : [];
}

function saveData(array $data): bool {
  $json = json_encode(
    $data,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
  );

  return $json !== false
  && file_put_contents(DATA_FILE, $json . PHP_EOL, LOCK_EX) !== false;
}

function youtubeId(string $url): string {
  $parts = parse_url(trim($url));

  if (!$parts || empty($parts['host'])) {
    return '';
  }

  $host = strtolower($parts['host']);
  $path = trim($parts['path'] ?? '', '/');
  $id = '';

  if ($host === 'youtu.be') {
    $id = explode('/', $path)[0] ?? '';
  } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
    if ($path === 'watch') {
      parse_str($parts['query'] ?? '', $query);
      $id = $query['v'] ?? '';
    } elseif (preg_match('~^(live|embed)/([^/]+)~', $path, $match)) {
      $id = $match[2];
    }
  }

  return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : '';
}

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

      header('Location: admin.php');
      exit;
    }

    $error = 'Vale parool.';
  } elseif (!empty($_SESSION['logged_in']) && isset($_POST['logout'])) {
    $_SESSION = [];
    session_destroy();

    header('Location: admin.php');
    exit;
  } elseif (
    !empty($_SESSION['logged_in'])
    && (
      isset($_POST['save'])
      || isset($_POST['add_event'])
      || isset($_POST['add_live'])
    )
  ) {
    $data = loadData();

    $data['name'] = trim((string) ($_POST['name'] ?? ''));
    $data['tagline'] = trim((string) ($_POST['tagline'] ?? ''));
    $data['intro'] = trim((string) ($_POST['intro'] ?? ''));
    $data['discord'] = trim((string) ($_POST['discord'] ?? ''));
    $data['email'] = trim((string) ($_POST['email'] ?? ''));

    // Üritused: tühja pealkirjaga read jäetakse salvestamata.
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

    // YouTube’i videod: salvestame ainult kehtiva YouTube’i video ID-ga read.
    $lives = [];
    $liveTitles = $_POST['live_title'] ?? [];
    $liveUrls = $_POST['live_url'] ?? [];
    $liveDates = $_POST['live_date'] ?? [];
    $liveStatuses = $_POST['live_status'] ?? [];

    foreach ($liveTitles as $i => $title) {
      $title = trim((string) $title);
      $url = trim((string) ($liveUrls[$i] ?? ''));
      $videoId = youtubeId($url);

      if ($title !== '' && $videoId !== '') {
        $status = (string) ($liveStatuses[$i] ?? 'Salvestus');

        $lives[] = [
          'title' => $title,
          'url' => $url,
          'date' => trim((string) ($liveDates[$i] ?? '')),
          'status' => in_array($status, ['Praegu live’is', 'Salvestus'], true)
          ? $status
          : 'Salvestus'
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

    if (saveData($data)) {
      $notice = 'Muudatused salvestatud.';
    } else {
      $error = 'Salvestamine ebaõnnestus. Kontrolli failiõigusi.';
    }
  }
}

$data = loadData();
$loggedIn = !empty($_SESSION['logged_in']);
$events = is_array($data['events'] ?? null) ? $data['events'] : [];
$lives = is_array($data['lives'] ?? null) ? $data['lives'] : [];
?>
<!doctype html>
<html lang="et">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin — <?= e((string) ($data['name'] ?? 'Pelmeeni Pataljon')) ?></title>

<style>
* { box-sizing: border-box; }

body {
  margin: 0;
  padding: 30px 16px;
  background: #10131c;
  color: #f5f7fb;
  font: 16px/1.5 system-ui, sans-serif;
}

main { max-width: 800px; margin: auto; }

.panel {
  padding: 24px;
  margin: 18px 0;
  border: 1px solid #30394b;
  border-radius: 16px;
  background: #191e2b;
}

h1, h2 { line-height: 1.2; }

label {
  display: block;
  margin: 15px 0 6px;
  font-weight: 700;
}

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

button, .link {
  display: inline-block;
  margin-top: 14px;
  padding: 11px 16px;
  border: 0;
  border-radius: 9px;
  background: #91f2c3;
  color: #102019;
  font: inherit;
  font-weight: 800;
  text-decoration: none;
  cursor: pointer;
}

.secondary { background: #30394b; color: #fff; }

.message {
  padding: 12px;
  border-radius: 9px;
  background: #20372f;
}

.error { background: #482b32; }
.event-box { padding: 16px 0; border-top: 1px solid #30394b; }
.small { color: #aab3c5; }

.top {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  align-items: center;
}
</style>
</head>

<body>
<main>
<div class="top">
<div>
<h1>Admin-paneel</h1>
<p class="small">Muuda avaliku lehe infot, üritusi ja YouTube’i videoid.</p>
</div>
<a class="link secondary" href="index.php">Vaata lehte</a>
</div>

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
<form method="post">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

<section class="panel">
<h2>Lehe info</h2>

<label for="name">Kogukonna nimi</label>
<input id="name" name="name" value="<?= e((string) ($data['name'] ?? '')) ?>">

<label for="tagline">Avalehe suur pealkiri</label>
<input id="tagline" name="tagline" value="<?= e((string) ($data['tagline'] ?? '')) ?>">

<label for="intro">Tutvustus</label>
<textarea id="intro" name="intro"><?= e((string) ($data['intro'] ?? '')) ?></textarea>

<label for="discord">Discordi kutselink</label>
<input id="discord" name="discord" type="url" value="<?= e((string) ($data['discord'] ?? '')) ?>">

<label for="email">Kontaktmeil</label>
<input id="email" name="email" type="email" value="<?= e((string) ($data['email'] ?? '')) ?>">
</section>

<section class="panel">
<h2>Üritused</h2>
<p class="small">Tühjenda ürituse pealkiri ja salvesta, kui tahad selle kustutada.</p>

<?php foreach ($events as $i => $event): ?>
<div class="event-box">
<h3>Üritus <?= $i + 1 ?></h3>

<label>Pealkiri</label>
<input name="event_title[]" value="<?= e((string) ($event['title'] ?? '')) ?>">

<label>Kirjeldus või aeg</label>
<input name="event_details[]" value="<?= e((string) ($event['details'] ?? '')) ?>">

<label>Silt</label>
<input name="event_label[]" value="<?= e((string) ($event['label'] ?? 'Info')) ?>">
</div>
<?php endforeach; ?>

<button class="secondary" name="add_event" value="1">Lisa üritus</button>
</section>

<section class="panel">
<h2>YouTube’i lived ja salvestused</h2>
<p class="small">
Lisa YouTube’i video-, live- või lühilink. Tühja pealkirja või vigase lingiga rida kustutatakse salvestamisel.
</p>

<?php foreach ($lives as $i => $live): ?>
<div class="event-box">
<h3>Video <?= $i + 1 ?></h3>

<label>Pealkiri</label>
<input name="live_title[]" value="<?= e((string) ($live['title'] ?? '')) ?>">

<label>YouTube’i link</label>
<input name="live_url[]" type="url" value="<?= e((string) ($live['url'] ?? '')) ?>">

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
>Salvestus</option>
<option
value="Praegu live’is"
<?= ($live['status'] ?? '') === 'Praegu live’is' ? 'selected' : '' ?>
>Praegu live’is</option>
</select>
</div>
<?php endforeach; ?>

<button class="secondary" name="add_live" value="1">Lisa YouTube’i video</button>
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
