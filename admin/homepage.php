<?php

declare(strict_types=1);

require __DIR__ . '/../config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/homepage_builder.php';

$isHttps = !empty($_SERVER['HTTPS'])
&& $_SERVER['HTTPS'] !== 'off';

session_set_cookie_params([
    'httponly' => true,
    'secure' => $isHttps,
    'samesite' => 'Strict',
]);

session_start();

if (empty($_SESSION['logged_in'])) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/**
 * Kontrollib, kas serveris olev sisufail on loetav JSON-objekt.
 *
 * loadContent() kasutab vigase faili korral vaikesisu. Enne salvestamist
 * ei tohi sellist vaikesisu olemasoleva faili asemele kirjutada.
 */
function homepageContentFileIsValid(): bool
{
    if (!is_file(DATA_FILE) || !is_readable(DATA_FILE)) {
        return false;
    }

    $raw = @file_get_contents(DATA_FILE);

    if ($raw === false) {
        return false;
    }

    $decoded = json_decode($raw);

    return json_last_error() === JSON_ERROR_NONE
    && is_object($decoded);
}

/**
 * Salvestab JSON-i esmalt samas kaustas ajutisse faili ja asendab
 * seejärel vana faili. Tagastab false, kui mõni samm ebaõnnestub.
 *
 * See kaitseb vana faili pooliku kirjutamise eest, kuid ei lahenda
 * eri adminipäringute samaaegse salvestamise konflikte.
 */
function homepageSaveContentSafely(array $data): bool
{
    $json = json_encode(
        $data,
        JSON_PRETTY_PRINT
        | JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
    );

    if ($json === false) {
        return false;
    }

    $directory = dirname(DATA_FILE);

    if (!is_dir($directory) || !is_writable($directory)) {
        return false;
    }

    $temporary = @tempnam($directory, '.homepage-');

    if ($temporary === false) {
        return false;
    }

    /*
     * tempnam() võib kirjutusõiguse puudumisel kasutada süsteemi
     * ajutist kausta. Sellisel juhul ei pruugi asendamine olla atomaarne.
     */
    $temporaryDirectory = realpath(dirname($temporary));
    $targetDirectory = realpath($directory);

    if (
        $temporaryDirectory === false
        || $targetDirectory === false
        || $temporaryDirectory !== $targetDirectory
    ) {
        @unlink($temporary);
        return false;
    }

    $contents = $json . PHP_EOL;
    $written = @file_put_contents($temporary, $contents, LOCK_EX);

    if ($written === false || $written !== strlen($contents)) {
        @unlink($temporary);
        return false;
    }

    /*
     * Säilitame võimaluse korral olemasoleva faili õigused.
     */
    $permissions = @fileperms(DATA_FILE);

    if ($permissions !== false) {
        @chmod($temporary, $permissions & 0777);
    }

    if (!@rename($temporary, DATA_FILE)) {
        @unlink($temporary);
        return false;
    }

    return true;
}

/**
 * Loeb ühe tavalise pildiploki üleslaadimisandmed.
 */
function homepageBlockUpload(array $files, $key): ?array
{
    if (
        !isset($files['block_images'])
        || !is_array($files['block_images'])
    ) {
        return null;
    }

    $group = $files['block_images'];

    if (
        !isset($group['error'])
        || !is_array($group['error'])
        || !array_key_exists($key, $group['error'])
    ) {
        return null;
    }

    return [
        'error' => $group['error'][$key],
        'tmp_name' => $group['tmp_name'][$key] ?? '',
        'size' => $group['size'][$key] ?? 0,
    ];
}

/**
 * Loeb ühe ruudustiku lahtri üleslaadimisandmed.
 */
function homepageGridUpload(array $files, $key, int $index): ?array
{
    if (
        !isset($files['grid_images'])
        || !is_array($files['grid_images'])
    ) {
        return null;
    }

    $group = $files['grid_images'];

    if (
        !isset($group['error'][$key])
        || !is_array($group['error'][$key])
        || !array_key_exists($index, $group['error'][$key])
    ) {
        return null;
    }

    return [
        'error' => $group['error'][$key][$index],
        'tmp_name' => $group['tmp_name'][$key][$index] ?? '',
        'size' => $group['size'][$key][$index] ?? 0,
    ];
}

$error = '';
$notice = '';

if (isset($_GET['saved']) && $_GET['saved'] === '1') {
    $notice = 'Avaleht on salvestatud.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';

    /*
     * post_max_size ületamisel võib PHP jätta nii $_POST kui ka
     * $_FILES tühjaks. Näitame selle puhul selget veateadet.
     */
    if (
        empty($_POST)
        && empty($_FILES)
        && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
    ) {
        $error = 'Päring ei jõudnud serverisse. '
        . 'Võimalik, et piltide kogumaht ületab '
        . 'serveri post_max_size piirangu.';
    } elseif (
        !is_string($token)
        || !hash_equals((string) $_SESSION['csrf'], $token)
    ) {
        $error = 'Päring aegus. Laadi leht uuesti ja proovi uuesti.';
    } elseif (!isset($_POST['save_homepage'])) {
        $error = 'Tundmatu või puudulik päring.';
    } elseif (($_POST['form_complete'] ?? '') !== '1') {
        $error = 'Vorm jõudis serverisse puudulikult. '
        . 'Vähenda plokkide arvu või kontrolli serveri '
        . 'PHP sisendväljade piiranguid.';
    } elseif (!homepageContentFileIsValid()) {
        $error = 'Saidi sisufail puudub, pole loetav või sisaldab '
        . 'vigast JSON-i. Salvestamine peatati, et vältida '
        . 'olemasoleva sisu ülekirjutamist.';
    } else {
        $postedBlocks = $_POST['blocks'] ?? [];

        if (!is_array($postedBlocks)) {
            $error = 'Plokkide andmed on vigased.';
            $postedBlocks = [];
        }

        if (count($postedBlocks) > HOMEPAGE_MAX_BLOCKS) {
            $error = 'Maksimaalselt on lubatud 50 plokki.';
        }

        $newBlocks = [];
        $newUploads = [];

        if ($error === '') {
            foreach ($postedBlocks as $key => $posted) {
                if (!is_array($posted)) {
                    $error = 'Ühe ploki andmed on vigased.';
                    break;
                }

                $block = homepageCleanBlock($posted);

                if ($block === null) {
                    $error = 'Leiti tundmatu plokitüüp.';
                    break;
                }

                if ($block['type'] === 'image') {
                    $file = homepageBlockUpload($_FILES, $key);

                    /*
                     * Olemasolevate ja uute pildiplokkide failiväli
                     * peab vormiga alati kaasa tulema ka siis, kui
                     * faili ei valitud.
                     */
                    if ($file === null) {
                        $error = 'Pildiploki üleslaadimisväli puudub. '
                        . 'Päring võis jõuda serverisse puudulikult.';
                        break;
                    }

                    if (
                        (int) $file['error'] !== UPLOAD_ERR_NO_FILE
                    ) {
                        $result = homepageUploadImage($file);

                        if ($result['error'] !== '') {
                            $error = $result['error'];
                            break;
                        }

                        $block['image'] = $result['path'];
                        $newUploads[] = $result['path'];
                    }
                }

                if (
                    $block['type'] === 'button'
                    && homepageText($posted['url'] ?? '', 2000) !== ''
                    && $block['url'] === ''
                ) {
                    $error = 'Nupu link peab olema kohalik failitee, '
                    . 'ankur või korrektne HTTPS-aadress.';
                    break;
                }

                if ($block['type'] === 'grid') {
                    $postedItems = $posted['items'] ?? [];

                    if (!is_array($postedItems)) {
                        $error = 'Ruudustiku lahtrite andmed on vigased.';
                        break;
                    }

                    for ($i = 0; $i < 16; $i++) {
                        $postedItem = $postedItems[$i] ?? null;

                        /*
                         * Kõik 16 lahtrit peavad vormis olemas olema,
                         * ka siis, kui osa neist on visuaalselt peidetud.
                         */
                        if (!is_array($postedItem)) {
                            $error = 'Ruudustiku lahtri ' . ($i + 1)
                            . ' andmed puuduvad. Päring võis jõuda '
                            . 'serverisse puudulikult.';
                            break;
                        }

                        $rawUrl = homepageText(
                            $postedItem['url'] ?? '',
                            2000
                        );

                        $rawImage = homepageText(
                            $postedItem['image'] ?? '',
                            300
                        );

                        if (
                            $rawUrl !== ''
                            && $block['items'][$i]['url'] === ''
                        ) {
                            $error = 'Ruudustiku lahtri ' . ($i + 1)
                            . ' link peab olema kohalik failitee, '
                            . 'ankur või korrektne HTTPS-aadress.';
                            break;
                        }

                        if (
                            $rawImage !== ''
                            && $block['items'][$i]['image'] === ''
                        ) {
                            $error = 'Ruudustiku lahtri ' . ($i + 1)
                            . ' olemasolev pilditee on vigane.';
                            break;
                        }

                        $file = homepageGridUpload($_FILES, $key, $i);

                        /*
                         * Igal lahtril on failiväli. Kui PHP on välju
                         * piiranud või päring on puudulik, ei salvesta.
                         */
                        if ($file === null) {
                            $error = 'Ruudustiku lahtri ' . ($i + 1)
                            . ' üleslaadimisväli puudub. '
                            . 'Päring võis jõuda serverisse puudulikult; '
                            . 'kontrolli PHP üleslaadimispiiranguid.';
                            break;
                        }

                        $hasNewFile =
                        (int) $file['error'] !== UPLOAD_ERR_NO_FILE;

                        $removeImage =
                        ($postedItem['remove_image'] ?? '') === '1';

                        if ($hasNewFile && $removeImage) {
                            $error = 'Ruudustiku lahtris ' . ($i + 1)
                            . ' vali kas pildi eemaldamine või '
                            . 'uue pildi üleslaadimine, mitte mõlemad.';
                            break;
                        }

                        if ($hasNewFile) {
                            $result = homepageUploadImage($file);

                            if ($result['error'] !== '') {
                                $error = 'Ruudustiku lahter ' . ($i + 1)
                                . ': ' . $result['error'];
                                break;
                            }

                            $block['items'][$i]['image'] = $result['path'];
                            $newUploads[] = $result['path'];
                        } elseif ($removeImage) {
                            /*
                             * Eemaldame ainult viite JSON-ist.
                             * Vana faili serverist ei kustutata.
                             */
                            $block['items'][$i]['image'] = '';
                        }
                    }

                    if ($error !== '') {
                        break;
                    }
                }

                $newBlocks[] = $block;
            }
        }

        if ($error !== '') {
            homepageDeleteNewUploads($newUploads);
        } else {
            /*
             * Kontrollime faili uuesti vahetult enne lugemist.
             * Teiste administraatorite samaaegsed salvestused vajaksid
             * eraldi ühist lukustuslahendust kõigis salvestusvormides.
             */
            if (!homepageContentFileIsValid()) {
                $error = 'Saidi sisufail ei ole enam loetav või '
                . 'sisaldab vigast JSON-i. Salvestamine peatati.';
            } else {
                $dataToSave = loadContent();

                $dataToSave['homepage_enabled'] = isset(
                    $_POST['homepage_enabled']
                );

                $dataToSave['homepage_blocks'] = $newBlocks;

                if (homepageSaveContentSafely($dataToSave)) {
                    header('Location: homepage.php?saved=1');
                    exit;
                }

                $error = 'Salvestamine ebaõnnestus. '
                . 'Kontrolli storage-kausta õigusi ja vaba ruumi.';
            }

            homepageDeleteNewUploads($newUploads);
        }
    }
}

$data = loadContent();
$blocks = homepageBlocks($data);
$enabled = !empty($data['homepage_enabled']);

$labels = [
    'heading' => 'Pealkiri',
'text' => 'Tekst',
'image' => 'Pilt',
'button' => 'Nupp',
'events' => 'Üritused',
'grid' => 'Ruudustik',
];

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

<title>
Avalehe ehitaja —
<?= e((string) ($data['name'] ?? 'Pelmeeni Pataljon')) ?>
</title>

<link rel="stylesheet" href="../assets/site.css">
<link rel="stylesheet" href="../assets/admin.css">
<link rel="stylesheet" href="../assets/homepage-builder.css">
</head>
<body>

<?php
$basePath = '../';
require __DIR__ . '/../includes/header.php';
?>

<main class="container admin-main">

<h1>Avalehe ehitaja</h1>

<p class="hint">
Lisa ja muuda plokke. Muudatused ilmuvad avalehele pärast
salvestamist.
</p>

<?php require __DIR__ . '/../includes/admin_menu.php'; ?>

<?php if ($error !== ''): ?>
<p class="message error" role="alert">
<?= e($error) ?>
</p>

<p class="hint">
Salvestamine ei õnnestunud. Kuvatakse viimati salvestatud
andmed; salvestamata muudatused tuleb uuesti sisestada.
</p>
<?php endif; ?>

<?php if ($notice !== ''): ?>
<p class="message" role="status">
<?= e($notice) ?>
</p>
<?php endif; ?>

<form
method="post"
enctype="multipart/form-data"
id="homepage-form"
>
<input
type="hidden"
name="csrf"
value="<?= e((string) $_SESSION['csrf']) ?>"
>

<section class="panel">
<h2>Avalehe kuvamine</h2>

<label class="builder-check">
<input
type="checkbox"
name="homepage_enabled"
value="1"
<?= $enabled ? 'checked' : '' ?>
>

<span>Kasuta plokkidest koostatud avalehte</span>
</label>

<p class="hint">
Kui see valik on välja lülitatud, kuvatakse vana
avaleht. Päis ja jalus jäävad mõlemal juhul alles.
</p>

<p class="hint">
Kui plokkidega avaleht on sisse lülitatud, määra
vähemalt üks nähtav plokk. Ürituste kuvamiseks lisa
eraldi ürituste plokk.
</p>
</section>

<section class="panel">
<h2>Lisa plokk</h2>

<div class="builder-add-buttons">
<button
type="button"
class="secondary"
data-add-block="heading"
>
+ Pealkiri
</button>

<button
type="button"
class="secondary"
data-add-block="text"
>
+ Tekst
</button>

<button
type="button"
class="secondary"
data-add-block="image"
>
+ Pilt
</button>

<button
type="button"
class="secondary"
data-add-block="button"
>
+ Nupp
</button>

<button
type="button"
class="secondary"
data-add-block="events"
>
+ Üritused
</button>

<button
type="button"
class="secondary"
data-add-block="grid"
>
+ Ruudustik
</button>
</div>

<p class="hint">
Plokkide lisamiseks, järjestamiseks ja kustutamiseks
peab JavaScript olema brauseris lubatud.
</p>
</section>

<section class="panel">
<h2>Avalehe plokid</h2>

<p class="hint">
Järjesta plokke nooltega. Pildi eemaldamine plokist
ei kustuta faili automaatselt serverist.
</p>

<p class="hint">
Lahtripildid: JPG, PNG või WebP, kuni 5 MB faili kohta.
Serveri piirangud võivad olla väiksemad.
</p>

<div id="builder-blocks">
<?php foreach ($blocks as $i => $block): ?>
<?php
$key = 'existing_' . $i;
$type = $block['type'];
?>

<article class="builder-block" data-block>
<div class="builder-block-header">
<h3>
<?= e($labels[$type] ?? 'Plokk') ?>
</h3>

<div class="builder-controls">
<button
type="button"
class="secondary"
data-move-up
aria-label="Liiguta plokk üles"
>↑</button>

<button
type="button"
class="secondary"
data-move-down
aria-label="Liiguta plokk alla"
>↓</button>

<button
type="button"
class="delete-button"
data-remove-block
>
Kustuta
</button>
</div>
</div>

<input
type="hidden"
name="blocks[<?= e($key) ?>][type]"
value="<?= e($type) ?>"
>

<label class="builder-check">
<input
type="checkbox"
name="blocks[<?= e($key) ?>][visible]"
value="1"
<?= !empty($block['visible']) ? 'checked' : '' ?>
>

<span>Nähtav avalehel</span>
</label>

<?php if (
    in_array(
        $type,
        ['heading', 'text', 'button', 'events', 'grid'],
        true
    )
): ?>
<label>
<?= $type === 'button' ? 'Nupu tekst' : 'Pealkiri' ?>

<input
type="text"
name="blocks[<?= e($key) ?>][title]"
value="<?= e($block['title']) ?>"
maxlength="300"
>
</label>
<?php endif; ?>

<?php if ($type === 'text'): ?>
<label>
Tekst

<textarea
name="blocks[<?= e($key) ?>][content]"
rows="5"
maxlength="10000"
><?= e($block['content']) ?></textarea>
</label>
<?php endif; ?>

<?php if ($type === 'button'): ?>
<label>
Nupu link

<input
type="text"
name="blocks[<?= e($key) ?>][url]"
value="<?= e($block['url']) ?>"
placeholder="lived.php või https://..."
maxlength="2000"
>
</label>
<?php endif; ?>

<?php if ($type === 'image'): ?>
<input
type="hidden"
name="blocks[<?= e($key) ?>][image]"
value="<?= e($block['image']) ?>"
>

<?php if ($block['image'] !== ''): ?>
<img
class="builder-image-preview"
src="../<?= e($block['image']) ?>"
alt=""
>
<?php endif; ?>

<label>
Vali uus pilt

<input
type="file"
name="block_images[<?= e($key) ?>]"
accept="image/jpeg,image/png,image/webp"
>
</label>

<label>
Pildi kirjeldus

<input
type="text"
name="blocks[<?= e($key) ?>][alt]"
value="<?= e($block['alt']) ?>"
maxlength="300"
placeholder="Kirjelda pilti lühidalt"
>
</label>

<p class="hint">
JPG, PNG või WebP; kuni 5 MB.
</p>
<?php endif; ?>

<?php if ($type === 'events'): ?>
<p class="hint">
Kuvab üritused, mida haldad admini põhilehel.
</p>
<?php endif; ?>

<?php if ($type === 'grid'): ?>
<div class="builder-grid-settings">
<label>
Veerge

<select
name="blocks[<?= e($key) ?>][columns]"
data-grid-columns
>
<?php for ($n = 1; $n <= 4; $n++): ?>
<option
value="<?= $n ?>"
<?= $block['columns'] === $n ? 'selected' : '' ?>
>
<?= $n ?>
</option>
<?php endfor; ?>
</select>
</label>

<label>
Ridu

<select
name="blocks[<?= e($key) ?>][rows]"
data-grid-rows
>
<?php for ($n = 1; $n <= 4; $n++): ?>
<option
value="<?= $n ?>"
<?= $block['rows'] === $n ? 'selected' : '' ?>
>
<?= $n ?>
</option>
<?php endfor; ?>
</select>
</label>
</div>

<p class="hint">
Lahtrid väljaspool valitud suurust on
peidetud, kuid nende sisu säilib.
</p>

<p class="hint">
Vali igale lahtrile soovi korral pilt.
Olemasoleva pildi saad asendada või eemaldada.
</p>

<div class="builder-grid-items">
<?php for ($j = 0; $j < 16; $j++): ?>
<?php
$item = $block['items'][$j];
$itemPrefix = 'blocks[' . $key
. '][items][' . $j . ']';
?>

<details
class="builder-grid-item"
data-grid-item
data-grid-index="<?= $j ?>"
<?= $j >= ($block['columns'] * $block['rows']) ? 'hidden' : '' ?>
>
<summary>
Lahter <?= $j + 1 ?>
</summary>

<label>
Pealkiri

<input
type="text"
name="<?= e($itemPrefix) ?>[title]"
value="<?= e($item['title']) ?>"
maxlength="300"
>
</label>

<label>
Tekst

<textarea
name="<?= e($itemPrefix) ?>[content]"
rows="3"
maxlength="3000"
><?= e($item['content']) ?></textarea>
</label>

<input
type="hidden"
name="<?= e($itemPrefix) ?>[image]"
value="<?= e($item['image']) ?>"
>

<?php if ($item['image'] !== ''): ?>
<img
class="builder-image-preview"
src="../<?= e($item['image']) ?>"
alt=""
>

<label class="builder-check">
<input
type="checkbox"
name="<?= e($itemPrefix) ?>[remove_image]"
value="1"
>
<span>Eemalda lahtrist praegune pilt</span>
</label>
<?php endif; ?>

<label>
<?= $item['image'] !== '' ? 'Vali asenduspilt' : 'Vali pilt' ?>

<input
type="file"
name="grid_images[<?= e($key) ?>][<?= $j ?>]"
accept="image/jpeg,image/png,image/webp"
>
</label>

<label>
Pildi kirjeldus

<input
type="text"
name="<?= e($itemPrefix) ?>[alt]"
value="<?= e($item['alt']) ?>"
maxlength="300"
>
</label>

<label>
Nupu tekst

<input
type="text"
name="<?= e($itemPrefix) ?>[button_text]"
value="<?= e($item['button_text']) ?>"
maxlength="200"
>
</label>

<label>
Nupu link

<input
type="text"
name="<?= e($itemPrefix) ?>[url]"
value="<?= e($item['url']) ?>"
maxlength="2000"
placeholder="lived.php või https://..."
>
</label>
</details>
<?php endfor; ?>
</div>
<?php endif; ?>
</article>
<?php endforeach; ?>
</div>

<p
id="builder-empty"
class="hint"
<?= $blocks ? 'hidden' : '' ?>
>
Plokke pole veel lisatud.
</p>
</section>

<!-- Peab jääma pärast kõiki plokkide sisendvälju. -->
<input type="hidden" name="form_complete" value="1">

<button type="submit" name="save_homepage" value="1">
Salvesta avaleht
</button>
</form>
</main>

<script src="../assets/homepage-builder.js?v=2" defer></script>

</body>
</html>
