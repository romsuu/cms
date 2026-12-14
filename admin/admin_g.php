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

if (empty($_SESSION['logged_in'])) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

const GALLERY_MAX_BYTES = 5 * 1024 * 1024;

$error = '';
$notice = '';

$data = loadContent();
$gallery = is_array($data['gallery'] ?? null)
    ? array_values($data['gallery'])
    : [];

/**
 * Kontrollib, kas aadress on korrektne HTTPS-URL.
 */
function validGalleryUrl(string $url): bool
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }

    $parts = parse_url($url);

    return is_array($parts)
        && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
        && !empty($parts['host']);
}

/**
 * Loob üles laaditud pildile absoluutse HTTPS-aadressi.
 */
function galleryFileUrl(string $filename): ?string
{
    if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off') {
        return null;
    }

    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');

    if (
        $host === ''
        || !preg_match('/^[a-zA-Z0-9.-]+(?::[0-9]{1,5})?$/', $host)
    ) {
        return null;
    }

    $scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
    $adminPath = str_replace('\\', '/', dirname($scriptName));
    $basePath = rtrim(str_replace('\\', '/', dirname($adminPath)), '/');

    if ($basePath === '.' || $basePath === '/') {
        $basePath = '';
    }

    return 'https://'
        . $host
        . $basePath
        . '/uploads/gallery/'
        . rawurlencode($filename);
}

/**
 * Tagastab failinime ainult siis, kui URL vastab praeguse
 * serveri üleslaadimiskoodiga loodud pildiaadressile.
 */
function localGalleryFilename(string $url): ?string
{
    $path = parse_url($url, PHP_URL_PATH);

    if (!is_string($path)) {
        return null;
    }

    $filename = basename($path);

    if (!preg_match('/^[a-f0-9]{32}\.(?:jpg|png|webp)$/D', $filename)) {
        return null;
    }

    $expectedUrl = galleryFileUrl($filename);

    if ($expectedUrl === null || !hash_equals($expectedUrl, $url)) {
        return null;
    }

    return $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf'] ?? '');

    if (!hash_equals($_SESSION['csrf'], $token)) {
        $error = 'Päring aegus. Laadi leht uuesti ja proovi uuesti.';

    } elseif (isset($_POST['upload_image'])) {
        /*
         * Ühe kohaliku pildifaili üleslaadimine.
         */
        $file = $_FILES['gallery_file'] ?? null;

        if (!is_array($file)) {
            $error = 'Vali kõigepealt pilt.';

        } elseif (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

            if (
                $uploadError === UPLOAD_ERR_INI_SIZE
                || $uploadError === UPLOAD_ERR_FORM_SIZE
            ) {
                $error = 'Pilt on serveri lubatud piirist suurem.';
            } elseif ($uploadError === UPLOAD_ERR_NO_FILE) {
                $error = 'Vali kõigepealt pilt.';
            } else {
                $error = 'Pildi üleslaadimine ebaõnnestus. Veakood: '
                    . $uploadError;
            }

        } elseif (
            !isset($file['tmp_name'], $file['size'])
            || !is_string($file['tmp_name'])
            || !is_uploaded_file($file['tmp_name'])
        ) {
            $error = 'Üles laaditud faili ei õnnestunud kontrollida.';

        } elseif (
            (int) $file['size'] <= 0
            || (int) $file['size'] > GALLERY_MAX_BYTES
        ) {
            $error = 'Pildi suurus peab olema kuni 5 MB.';

        } else {
            $imageInfo = @getimagesize($file['tmp_name']);

            $mime = is_array($imageInfo)
                ? (string) ($imageInfo['mime'] ?? '')
                : '';

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowedTypes[$mime])) {
                $error = 'Lubatud on ainult korrektsed JPG-, PNG- ja WebP-pildid.';

            } else {
                $uploadDir = __DIR__ . '/../uploads/gallery';

                if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
                    $error = 'Kaust uploads/gallery puudub või pole kirjutatav.';

                } else {
                    $filename = bin2hex(random_bytes(16))
                        . '.'
                        . $allowedTypes[$mime];

                    $destination = $uploadDir . '/' . $filename;
                    $url = galleryFileUrl($filename);

                    if ($url === null) {
                        $error = 'Ava admin-paneel HTTPS-aadressiga ja proovi uuesti.';

                    } elseif (!move_uploaded_file($file['tmp_name'], $destination)) {
                        $error = 'Pildi salvestamine kausta ebaõnnestus.';

                    } else {
                        $originalName = is_string($file['name'] ?? null)
                            ? $file['name']
                            : '';

                        $title = pathinfo($originalName, PATHINFO_FILENAME);
                        $title = trim(str_replace(['_', '-'], ' ', $title));

                        if ($title === '') {
                            $title = 'Galerii pilt';
                        }

                        $data['gallery'] = $gallery;
                        $data['gallery'][] = [
                            'title' => $title,
                            'url' => $url,
                            'description' => ''
                        ];

                        if (saveContent($data)) {
                            header('Location: admin_g.php?uploaded=1');
                            exit;
                        }

                        // Kui JSON-i salvestamine ei õnnestu, eemalda uus fail.
                        @unlink($destination);

                        $error = 'Pilt laaditi üles, kuid galerii salvestamine ebaõnnestus.';
                    }
                }
            }
        }

    } elseif (isset($_POST['delete_gallery'])) {
        /*
         * Eemaldab galeriikirje ning võimaluse korral ka
         * serverisse üles laaditud pildifaili.
         */
        $index = filter_var(
            $_POST['delete_gallery'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0]]
        );

        if ($index === false || !array_key_exists($index, $gallery)) {
            $error = 'Valitud pilti ei leitud. Laadi leht uuesti ja proovi uuesti.';

        } else {
            $url = (string) ($gallery[$index]['url'] ?? '');
            $filename = localGalleryFilename($url);

            unset($gallery[$index]);

            $gallery = array_values($gallery);
            $data['gallery'] = $gallery;

            // Sama faili kasutava teise kirje korral jätame faili alles.
            $stillUsed = false;

            if ($filename !== null) {
                foreach ($gallery as $image) {
                    $otherUrl = (string) ($image['url'] ?? '');

                    if (localGalleryFilename($otherUrl) === $filename) {
                        $stillUsed = true;
                        break;
                    }
                }
            }

            // Esmalt salvestame JSON-i. Ebaõnnestumisel jääb fail alles.
            if (!saveContent($data)) {
                $error = 'Pildi eemaldamine ebaõnnestus. '
                    . 'Kontrolli storage-kausta failiõigusi.';

                $data = loadContent();

                $gallery = is_array($data['gallery'] ?? null)
                    ? array_values($data['gallery'])
                    : [];

            } else {
                $fileError = false;

                if ($filename !== null && !$stillUsed) {
                    $directory = realpath(__DIR__ . '/../uploads/gallery');

                    if ($directory === false) {
                        $fileError = true;

                    } else {
                        $path = $directory . DIRECTORY_SEPARATOR . $filename;

                        // Sümbolviitasid ei kustutata.
                        if (is_link($path)) {
                            $fileError = true;

                        } elseif (file_exists($path)) {
                            if (!is_file($path) || !@unlink($path)) {
                                $fileError = true;
                            }
                        }

                        // Kui faili juba pole, jääb galeriikirje eemaldatuks.
                    }
                }

                if ($fileError) {
                    $error = 'Kirje eemaldati galeriist, kuid pildifaili '
                        . 'ei õnnestunud serverist kustutada.';

                } else {
                    header('Location: admin_g.php?deleted=1');
                    exit;
                }
            }
        }

    } elseif (isset($_POST['save_gallery']) || isset($_POST['add_gallery'])) {
        /*
         * Olemasolevate piltide muutmine ja välise pildilingi lisamine.
         */
        $titles = $_POST['gallery_title'] ?? [];
        $urls = $_POST['gallery_url'] ?? [];
        $descriptions = $_POST['gallery_description'] ?? [];

        if (
            !is_array($titles)
            || !is_array($urls)
            || !is_array($descriptions)
        ) {
            $error = 'Vigased vormiandmed.';

        } else {
            $updated = [];

            foreach ($titles as $i => $title) {
                if (!is_string($title)) {
                    $error = 'Vigane pealkiri.';
                    break;
                }

                $title = trim($title);

                $url = trim(
                    is_string($urls[$i] ?? null)
                        ? $urls[$i]
                        : ''
                );

                $description = trim(
                    is_string($descriptions[$i] ?? null)
                        ? $descriptions[$i]
                        : ''
                );

                // Tühja pealkirjaga kirje eemaldatakse galeriist.
                if ($title === '') {
                    continue;
                }

                if (!validGalleryUrl($url)) {
                    $error = 'Igal pildil peab olema korrektne HTTPS-pildiaadress.';
                    break;
                }

                $updated[] = [
                    'title' => $title,
                    'url' => $url,
                    'description' => $description
                ];
            }

            if ($error === '') {
                if (isset($_POST['add_gallery'])) {
                    $updated[] = [
                        'title' => '',
                        'url' => '',
                        'description' => ''
                    ];
                }

                $data['gallery'] = $updated;

                if (saveContent($data)) {
                    $gallery = $updated;

                    $notice = isset($_POST['add_gallery'])
                        ? 'Lisa uue pildi andmed ja salvesta.'
                        : 'Galerii salvestatud.';
                } else {
                    $error = 'Salvestamine ebaõnnestus. '
                        . 'Kontrolli storage-kausta failiõigusi.';
                }
            }
        }
    }
}

if (
    $error === ''
    && isset($_GET['uploaded'])
    && $_GET['uploaded'] === '1'
) {
    $notice = 'Pilt on üles laaditud ja galeriisse lisatud.';
}

if (
    $error === ''
    && isset($_GET['deleted'])
    && $_GET['deleted'] === '1'
) {
    $notice = 'Pilt eemaldati galeriist.';
}
?>
<!doctype html>
<html lang="et">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#10131c">

    <title>
        Galerii haldamine — <?= e((string) ($data['name'] ?? 'Pelmeeni Pataljon')) ?>
    </title>

    <link rel="stylesheet" href="../assets/site.css">

    <style>
        .admin-main {
            max-width: 800px;
            padding: 32px 0 60px;
        }

        .panel {
            padding: 24px;
            margin: 18px 0;
            border: 1px solid #30394b;
            border-radius: 16px;
            background: #191e2b;
        }

        label {
            display: block;
            margin: 15px 0 6px;
            font-weight: 700;
        }

        input,
        textarea {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #3a455b;
            border-radius: 9px;
            background: #10131c;
            color: #f5f7fb;
            font: inherit;
        }

        textarea {
            min-height: 90px;
            resize: vertical;
        }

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

        button.secondary {
            background: #30394b;
            color: #fff;
        }

        button.delete-button {
            background: #8f3848;
            color: #fff;
        }

        button.delete-button:hover {
            background: #ad4658;
        }

        .message {
            padding: 12px;
            border-radius: 9px;
            background: #20372f;
        }

        .error {
            background: #482b32;
        }

        .item {
            padding: 16px 0;
            border-top: 1px solid #30394b;
        }

        .hint {
            color: #aab3c5;
        }

        .drop-zone {
            padding: 28px;
            border: 2px dashed #526178;
            border-radius: 12px;
            background: #10131c;
            text-align: center;
        }

        .drop-zone.drag-over {
            border-color: #91f2c3;
            background: #152b25;
        }

        .drop-zone input {
            max-width: 100%;
            margin-top: 8px;
        }

        .file-status {
            margin-bottom: 0;
            color: #aab3c5;
            overflow-wrap: anywhere;
        }
    </style>
</head>

<body>
<?php
$basePath = '../';
require __DIR__ . '/../includes/header.php';
?>

<main class="container admin-main">
    <h1>Galerii haldamine</h1>

    <p class="hint">
        Laadi pilte üles või lisa olemasolev pildilink.
    </p>

    <?php require __DIR__ . '/../includes/admin_menu.php'; ?>

    <?php if ($error !== ''): ?>
        <p class="message error" role="alert">
            <?= e($error) ?>
        </p>
    <?php endif; ?>

    <?php if ($notice !== ''): ?>
        <p class="message" role="status">
            <?= e($notice) ?>
        </p>
    <?php endif; ?>

    <section class="panel">
        <h2>Laadi pilt üles</h2>

        <p class="hint">
            JPG, PNG või WebP; maksimaalselt 5 MB. Korraga üks pilt.
        </p>

        <form method="post" enctype="multipart/form-data">
            <input
                type="hidden"
                name="csrf"
                value="<?= e($_SESSION['csrf']) ?>"
            >

            <div class="drop-zone" id="drop-zone">
                <label for="gallery-file">
                    Lohista pilt siia või vali fail
                </label>

                <input
                    id="gallery-file"
                    name="gallery_file"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    required
                >

                <p
                    class="file-status"
                    id="file-status"
                    aria-live="polite"
                >
                    Ühtegi faili pole valitud.
                </p>
            </div>

            <button type="submit" name="upload_image" value="1">
                Laadi pilt üles
            </button>
        </form>
    </section>

    <form method="post">
        <input
            type="hidden"
            name="csrf"
            value="<?= e($_SESSION['csrf']) ?>"
        >

        <section class="panel">
            <h2>Galerii pildid</h2>

            <p class="hint">
                Muuda piltide andmeid ja salvesta. Kustutamisel eemaldatakse
                galeriikirje ning võimaluse korral ka serverisse üles laaditud
                fail. Salvesta muud muudatused enne kustutamist.
            </p>

            <?php if (!$gallery): ?>
                <p class="hint">Galeriis pole veel pilte.</p>
            <?php endif; ?>

            <?php foreach ($gallery as $i => $image): ?>
                <div class="item">
                    <h3>Pilt <?= $i + 1 ?></h3>

                    <label for="gallery-title-<?= $i ?>">
                        Pealkiri
                    </label>

                    <input
                        id="gallery-title-<?= $i ?>"
                        name="gallery_title[]"
                        value="<?= e((string) ($image['title'] ?? '')) ?>"
                    >

                    <label for="gallery-url-<?= $i ?>">
                        Pildi HTTPS-aadress
                    </label>

                    <input
                        id="gallery-url-<?= $i ?>"
                        name="gallery_url[]"
                        type="url"
                        value="<?= e((string) ($image['url'] ?? '')) ?>"
                        placeholder="https://example.com/pilt.jpg"
                    >

                    <label for="gallery-description-<?= $i ?>">
                        Kirjeldus
                    </label>

                    <textarea
                        id="gallery-description-<?= $i ?>"
                        name="gallery_description[]"
                    ><?= e((string) ($image['description'] ?? '')) ?></textarea>

                    <button
                        class="delete-button"
                        type="submit"
                        name="delete_gallery"
                        value="<?= $i ?>"
                        formnovalidate
                        onclick="return confirm('Kas eemaldada see pilt galeriist ja võimaluse korral ka serverist?')"
                    >
                        Kustuta pilt
                    </button>
                </div>
            <?php endforeach; ?>

            <button
                class="secondary"
                name="add_gallery"
                value="1"
            >
                Lisa väline pildilink
            </button>
        </section>

        <button name="save_gallery" value="1">
            Salvesta galerii
        </button>
    </form>
</main>

<script>
    const dropZone = document.getElementById('drop-zone');
    const fileInput = document.getElementById('gallery-file');
    const fileStatus = document.getElementById('file-status');

    function updateFileStatus() {
        const file = fileInput.files[0];

        fileStatus.textContent = file
            ? `Valitud fail: ${file.name}`
            : 'Ühtegi faili pole valitud.';
    }

    fileInput.addEventListener('change', updateFileStatus);

    ['dragenter', 'dragover'].forEach((eventName) => {
        dropZone.addEventListener(eventName, (event) => {
            event.preventDefault();
            dropZone.classList.add('drag-over');
        });
    });

    ['dragleave', 'drop'].forEach((eventName) => {
        dropZone.addEventListener(eventName, (event) => {
            event.preventDefault();
            dropZone.classList.remove('drag-over');
        });
    });

    dropZone.addEventListener('drop', (event) => {
        const files = event.dataTransfer.files;

        if (files.length !== 1) {
            fileStatus.textContent = 'Lohista korraga täpselt üks fail.';
            return;
        }

        try {
            const transfer = new DataTransfer();

            transfer.items.add(files[0]);
            fileInput.files = transfer.files;

            updateFileStatus();
        } catch (error) {
            fileStatus.textContent =
                'Lohistamine ei õnnestunud. Vali fail nupuga.';
        }
    });
</script>
</body>
</html>
