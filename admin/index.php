<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/layout.php';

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

/*
 * Valmis teemad asuvad eraldi failis.
 * Kui fail puudub või selle sisu pole massiiv,
 * jääb ülejäänud adminipaneel kasutatavaks.
 */
$themePresets = [];
$presetsFile = __DIR__ . '/../theme/presets.php';

if (is_file($presetsFile) && is_readable($presetsFile)) {
  $loadedPresets = require $presetsFile;

  if (is_array($loadedPresets)) {
    $themePresets = $loadedPresets;
  }
}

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

  } elseif (!empty($_SESSION['logged_in']) && isset($_POST['activate_layout'])) {
    $layoutInput = $_POST['layout'] ?? null;
    $layouts = availableLayouts();

    if (!is_string($layoutInput) || !array_key_exists($layoutInput, $layouts)) {
      $error = 'Valitud kujundusmalli ei leitud.';

    } elseif (readLayoutConfig() === null) {
      $error = 'Kujundusmalli seadistus on vigane või loetamatu. Faili ei kirjutatud üle.';

    } elseif ($layoutInput === 'gaming' && (
      !is_file(__DIR__ . '/../theme/layouts/gaming.css')
      || !is_readable(__DIR__ . '/../theme/layouts/gaming.css')
    )) {
      $error = 'Mänguriportaali kujundusfail puudub või pole loetav: theme/layouts/gaming.css.';

    } elseif (saveLayout($layoutInput)) {
      $notice = 'Kujundusmall „' . $layouts[$layoutInput] . '” on aktiveeritud.';

    } else {
      $error = 'Kujundusmalli salvestamine ebaõnnestus. Kontrolli theme-kausta õigusi.';
    }

  } elseif (!empty($_SESSION['logged_in']) && isset($_POST['activate_theme'])) {
    $presetKey = (string) ($_POST['theme_preset'] ?? '');
    $preset = $themePresets[$presetKey] ?? null;

    if (
      !is_array($preset)
      || !isset($preset['colors'])
      || !is_array($preset['colors'])
    ) {
      $error = 'Valitud valmis teemat ei leitud.';

    } elseif (!function_exists('activateThemePreset')) {
      $error = 'Teema aktiveerimise funktsioon puudub. Kontrolli includes/functions.php faili.';

    } elseif (activateThemePreset($preset['colors'])) {
      $presetName = is_string($preset['name'] ?? null)
      ? $preset['name']
      : $presetKey;

      $notice = 'Teema „' . $presetName . '” on aktiveeritud.';

    } else {
      $error = 'Teema aktiveerimine ebaõnnestus. Kontrolli theme/config.json faili, logo väärtust ja kausta õigusi.';
    }

  } elseif (!empty($_SESSION['logged_in']) && isset($_POST['save_theme'])) {
    $themeInput = [
      'background' => (string) ($_POST['theme_background'] ?? ''),
      'surface' => (string) ($_POST['theme_surface'] ?? ''),
      'surface_light' => (string) ($_POST['theme_surface_light'] ?? ''),
      'text' => (string) ($_POST['theme_text'] ?? ''),
      'muted' => (string) ($_POST['theme_muted'] ?? ''),
      'accent' => (string) ($_POST['theme_accent'] ?? ''),
      'accent_dark' => (string) ($_POST['theme_accent_dark'] ?? ''),
      'border' => (string) ($_POST['theme_border'] ?? ''),
      'logo' => (string) ($_POST['theme_logo'] ?? '')
    ];

    if (saveTheme($themeInput)) {
      $notice = 'Välimuse seaded salvestatud.';
    } else {
      $error = 'Välimuse salvestamine ebaõnnestus. Kontrolli theme/config.json faili ja theme-kausta õigusi.';
    }

  } elseif (
    !empty($_SESSION['logged_in'])
    && (
      isset($_POST['save_info'])
      || isset($_POST['save_events'])
      || isset($_POST['add_event'])
      || isset($_POST['save_lives'])
      || isset($_POST['add_live'])
    )
  ) {
    $data = loadContent();
    $noticeText = '';

    if (isset($_POST['save_info'])) {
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
      $data['email'] = filter_var($email, FILTER_VALIDATE_EMAIL)
      ? $email
      : '';

      $noticeText = 'Lehe info salvestatud.';

    } elseif (isset($_POST['save_events']) || isset($_POST['add_event'])) {
      $events = [];
      $eventTitles = $_POST['event_title'] ?? [];
      $eventDetails = $_POST['event_details'] ?? [];
      $eventLabels = $_POST['event_label'] ?? [];

      if (is_array($eventTitles)) {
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
      }

      if (isset($_POST['add_event'])) {
        $events[] = [
          'title' => 'Uus üritus',
          'details' => '',
          'label' => 'Tulemas'
        ];
      }

      $data['events'] = array_values($events);
      $noticeText = 'Üritused salvestatud.';

    } elseif (isset($_POST['save_lives']) || isset($_POST['add_live'])) {
      $lives = [];
      $liveTitles = $_POST['live_title'] ?? [];
      $liveUrls = $_POST['live_url'] ?? [];
      $liveDates = $_POST['live_date'] ?? [];
      $liveStatuses = $_POST['live_status'] ?? [];

      if (is_array($liveTitles)) {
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
      $noticeText = 'Videod salvestatud.';
    }

    if (saveContent($data)) {
      $notice = $noticeText;
    } else {
      $error = 'Salvestamine ebaõnnestus. Kontrolli storage-kausta failiõigusi.';
    }
  }
}

$data = loadContent();
$theme = loadTheme();

$layouts = availableLayouts();
$layoutConfig = readLayoutConfig();
$activeLayout = $layoutConfig ?? 'classic';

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
<link rel="stylesheet" href="../assets/admin.css">
</head>

<body>
<?php
$basePath = '../';
require __DIR__ . '/../includes/header.php';
?>

<main class="container admin-main">
<h1>Admin-paneel</h1>
<p class="hint">
Muuda avaliku lehe infot, välimust, üritusi ja YouTube’i videoid.
</p>

<?php if ($error !== ''): ?>
<p class="message error" role="alert"><?= e($error) ?></p>
<?php endif; ?>

<?php if ($notice !== ''): ?>
<p class="message" role="status"><?= e($notice) ?></p>
<?php endif; ?>

<?php if (!$loggedIn): ?>
<section class="panel">
<h2>Admini sisselogimine</h2>

<form method="post">
<input
type="hidden"
name="csrf"
value="<?= e($_SESSION['csrf']) ?>"
>

<label for="password">Parool</label>
<input
id="password"
name="password"
type="password"
required
autocomplete="current-password"
>

<button type="submit" name="login" value="1">
Logi sisse
</button>
</form>
</section>
<?php else: ?>
<?php require __DIR__ . '/../includes/admin_menu.php'; ?>

<div class="admin-layout">
<nav class="admin-sidebar" aria-label="Admini sektsioonid">
<strong>Liigu sektsiooni</strong>
<a href="#appearance">Välimus ja logo</a>
<a href="#site-info">Lehe info</a>
<a href="#events">Üritused</a>
<a href="#lives">YouTube’i lived ja salvestused</a>
</nav>

<div class="admin-content">
<section class="panel" id="appearance">
<h2>Välimus ja logo</h2>

<h3>Kujundusmall</h3>
<p class="hint">
Kujundusmall muudab avaliku saidi üldist välimust.
See on värviteemast sõltumatu ega muuda saidi sisu või logo.
</p>

<?php if ($layoutConfig === null): ?>
<p class="message error" role="alert">
Kujundusmalli seadistus on vigane või loetamatu.
Kasutusel on klassikaline vaikekujundus.
Kontrolli faili <code>theme/layout.json</code>.
Vigast faili ei kirjutata automaatselt üle.
</p>
<?php else: ?>
<p>
Aktiivne kujundusmall:
<strong><?= e($layouts[$activeLayout]) ?></strong>
</p>

<form method="post">
<input
type="hidden"
name="csrf"
value="<?= e($_SESSION['csrf']) ?>"
>

<label for="layout">Vali kujundusmall</label>
<select id="layout" name="layout" required>
<?php foreach ($layouts as $layoutKey => $layoutName): ?>
<option
value="<?= e($layoutKey) ?>"
<?= $layoutKey === $activeLayout ? 'selected' : '' ?>
>
<?= e($layoutName) ?>
</option>
<?php endforeach; ?>
</select>

<button type="submit" name="activate_layout" value="1">
Aktiveeri kujundusmall
</button>
</form>
<?php endif; ?>

<h3>Valmis teemad</h3>
<p class="hint">
Vali valmis värviteema ja aktiveeri see kogu saidil.
Olemasolev logo ja lehe sisu jäävad muutmata.
Mõned fikseeritud CSS-värvid ei pruugi teemaga muutuda.
</p>

<?php if ($themePresets !== []): ?>
<form method="post">
<input
type="hidden"
name="csrf"
value="<?= e($_SESSION['csrf']) ?>"
>

<label for="theme_preset">Valmis teema</label>
<select id="theme_preset" name="theme_preset" required>
<?php foreach ($themePresets as $presetKey => $preset): ?>
<?php
$presetName = is_array($preset) && is_string($preset['name'] ?? null)
? $preset['name']
: (string) $presetKey;
?>
<option value="<?= e((string) $presetKey) ?>">
<?= e($presetName) ?>
</option>
<?php endforeach; ?>
</select>

<button type="submit" name="activate_theme" value="1">
Aktiveeri teema
</button>
</form>
<?php else: ?>
<p class="message error">
Valmis teemasid ei leitud. Kontrolli faili
<code>theme/presets.php</code>.
</p>
<?php endif; ?>

<h3>Käsitsi värvid ja logo</h3>
<p class="hint">
Vali värvid ja sisesta logo HTTPS-link või kohalik failitee.
Kohaliku logo saab panna kausta
<code>theme/assets/logo/</code>.
</p>

<form method="post">
<input
type="hidden"
name="csrf"
value="<?= e($_SESSION['csrf']) ?>"
>

<label for="theme_background">Taustavärv</label>
<input
id="theme_background"
name="theme_background"
type="color"
value="<?= e($theme['background']) ?>"
>

<label for="theme_surface">Pind ja kaardid</label>
<input
id="theme_surface"
name="theme_surface"
type="color"
value="<?= e($theme['surface']) ?>"
>

<label for="theme_surface_light">Heledam pind</label>
<input
id="theme_surface_light"
name="theme_surface_light"
type="color"
value="<?= e($theme['surface_light']) ?>"
>

<label for="theme_text">Tekst</label>
<input
id="theme_text"
name="theme_text"
type="color"
value="<?= e($theme['text']) ?>"
>

<label for="theme_muted">Teisene tekst</label>
<input
id="theme_muted"
name="theme_muted"
type="color"
value="<?= e($theme['muted']) ?>"
>

<label for="theme_accent">Aktsentvärv</label>
<input
id="theme_accent"
name="theme_accent"
type="color"
value="<?= e($theme['accent']) ?>"
>

<label for="theme_accent_dark">Tume aktsent</label>
<input
id="theme_accent_dark"
name="theme_accent_dark"
type="color"
value="<?= e($theme['accent_dark']) ?>"
>

<label for="theme_border">Äärise värv</label>
<input
id="theme_border"
name="theme_border"
type="text"
value="<?= e($theme['border']) ?>"
placeholder="#30394b või rgba(255, 255, 255, .09)"
>

<label for="theme_logo">Logo HTTPS-link või kohalik failitee</label>
<input
id="theme_logo"
name="theme_logo"
type="text"
value="<?= e($theme['logo']) ?>"
placeholder="theme/assets/logo/logo.png"
>

<button type="submit" name="save_theme" value="1">
Salvesta välimus
</button>
</form>
</section>

<form method="post">
<input
type="hidden"
name="csrf"
value="<?= e($_SESSION['csrf']) ?>"
>

<section class="panel" id="site-info">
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
<textarea
id="intro"
name="intro"
><?= e((string) ($data['intro'] ?? '')) ?></textarea>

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

<button type="submit" name="save_info" value="1">
Salvesta lehe info
</button>
</section>
</form>

<form method="post">
<input
type="hidden"
name="csrf"
value="<?= e($_SESSION['csrf']) ?>"
>

<section class="panel" id="events">
<h2>Üritused</h2>
<p class="hint">
Tühjenda ürituse pealkiri ja salvesta selle kustutamiseks.
</p>

<?php foreach ($events as $i => $event): ?>
<div class="item">
<h3>Üritus <?= $i + 1 ?></h3>

<label for="event_title_<?= $i ?>">Pealkiri</label>
<input
id="event_title_<?= $i ?>"
name="event_title[]"
value="<?= e((string) ($event['title'] ?? '')) ?>"
>

<label for="event_details_<?= $i ?>">Kirjeldus või aeg</label>
<input
id="event_details_<?= $i ?>"
name="event_details[]"
value="<?= e((string) ($event['details'] ?? '')) ?>"
>

<label for="event_label_<?= $i ?>">Silt</label>
<input
id="event_label_<?= $i ?>"
name="event_label[]"
value="<?= e((string) ($event['label'] ?? 'Info')) ?>"
>
</div>
<?php endforeach; ?>

<button
class="secondary"
type="submit"
name="add_event"
value="1"
>
Lisa üritus
</button>

<button type="submit" name="save_events" value="1">
Salvesta üritused
</button>
</section>
</form>

<form method="post">
<input
type="hidden"
name="csrf"
value="<?= e($_SESSION['csrf']) ?>"
>

<section class="panel" id="lives">
<h2>YouTube’i lived ja salvestused</h2>
<p class="hint">
Lisa YouTube’i video-, live- või lühilink.
Tühjenda pealkiri ja salvesta video kustutamiseks.
</p>

<?php foreach ($lives as $i => $live): ?>
<div class="item">
<h3>Video <?= $i + 1 ?></h3>

<label for="live_title_<?= $i ?>">Pealkiri</label>
<input
id="live_title_<?= $i ?>"
name="live_title[]"
value="<?= e((string) ($live['title'] ?? '')) ?>"
>

<label for="live_url_<?= $i ?>">YouTube’i link</label>
<input
id="live_url_<?= $i ?>"
name="live_url[]"
type="url"
value="<?= e((string) ($live['url'] ?? '')) ?>"
>

<label for="live_date_<?= $i ?>">Kuupäev</label>
<input
id="live_date_<?= $i ?>"
name="live_date[]"
value="<?= e((string) ($live['date'] ?? '')) ?>"
placeholder="Näiteks 14.12.2026"
>

<label for="live_status_<?= $i ?>">Staatus</label>
<select id="live_status_<?= $i ?>" name="live_status[]">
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

<button
class="secondary"
type="submit"
name="add_live"
value="1"
>
Lisa YouTube’i video
</button>

<button type="submit" name="save_lives" value="1">
Salvesta videod
</button>
</section>
</form>

<form method="post">
<input
type="hidden"
name="csrf"
value="<?= e($_SESSION['csrf']) ?>"
>

<button
class="secondary"
type="submit"
name="logout"
value="1"
>
Logi välja
</button>
</form>
</div>
</div>
<?php endif; ?>
</main>
</body>
</html>
