<?php

declare(strict_types=1);

/*
 * Avalehe ehitaja abifunktsioonid.
 *
 * See fail eeldab, et includes/functions.php on juba laaditud.
 */

const HOMEPAGE_MAX_BLOCKS = 50;
const HOMEPAGE_MAX_IMAGE_BYTES = 5 * 1024 * 1024;

/**
 * Tagastab teksti ainult siis, kui sisend on string.
 */
function homepageText($value, int $maxLength = 5000): string
{
    if (!is_string($value)) {
        return '';
    }

    $value = trim($value);

    if (strlen($value) > $maxLength) {
        return '';
    }

    return $value;
}

/**
 * Lubatud lingid:
 * - kohalik suhteline failitee;
 * - lehesisene ankur;
 * - HTTPS-aadress.
 */
function homepageSafeLink(string $value): string
{
    $value = trim($value);

    if ($value === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $value)) {
        return '';
    }

    if (preg_match('/^#[A-Za-z][A-Za-z0-9_-]*$/D', $value)) {
        return $value;
    }

    if (
        preg_match(
            '~^(?!/)(?!.*(?:^|/)\.\.(?:/|$))[A-Za-z0-9._/-]+(?:\?[A-Za-z0-9._%=&~-]*)?(?:#[A-Za-z0-9_-]+)?$~D',
                   $value
        )
    ) {
        return $value;
    }

    if (!filter_var($value, FILTER_VALIDATE_URL)) {
        return '';
    }

    $parts = parse_url($value);

    if (
        !is_array($parts)
        || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
        || empty($parts['host'])
        || isset($parts['user'])
        || isset($parts['pass'])
    ) {
        return '';
    }

    return $value;
}

/**
 * Avalehe pildid tulevad ainult üleslaadimiste kaustast.
 */
function homepageSafeImage(string $value): string
{
    $value = trim($value);

    return preg_match(
        '~^uploads/homepage/[a-f0-9]{32}\.(?:jpg|png|webp)$~D',
                      $value
    ) === 1
    ? $value
    : '';
}

/**
 * Kontrollib ja normaliseerib ühe ploki.
 */
function homepageCleanBlock(array $input): ?array
{
    $type = homepageText($input['type'] ?? '', 30);

    $allowedTypes = [
        'heading',
        'text',
        'image',
        'button',
        'events',
        'grid',
    ];

    if (!in_array($type, $allowedTypes, true)) {
        return null;
    }

    $block = [
        'type' => $type,
        'visible' => !empty($input['visible']),
        'title' => homepageText($input['title'] ?? '', 300),
        'content' => homepageText($input['content'] ?? '', 10000),
        'url' => homepageText($input['url'] ?? '', 2000),
        'image' => homepageSafeImage(
            homepageText($input['image'] ?? '', 300)
        ),
        'alt' => homepageText($input['alt'] ?? '', 300),
    ];

    if ($type === 'button') {
        $block['url'] = homepageSafeLink($block['url']);
    } else {
        $block['url'] = '';
    }

    if ($type !== 'image') {
        $block['image'] = '';
        $block['alt'] = '';
    }

    if ($type === 'grid') {
        $columns = filter_var(
            $input['columns'] ?? 3,
            FILTER_VALIDATE_INT
        );

        $rows = filter_var(
            $input['rows'] ?? 1,
            FILTER_VALIDATE_INT
        );

        $block['columns'] = is_int($columns)
        ? max(1, min(4, $columns))
        : 3;

        $block['rows'] = is_int($rows)
        ? max(1, min(4, $rows))
        : 1;

        $inputItems = $input['items'] ?? [];

        if (!is_array($inputItems)) {
            $inputItems = [];
        }

        $block['items'] = [];

        /*
         * Säilitame kõik 16 võimalikku lahtrit ka siis, kui
         * kasutaja valib ajutiselt väiksema ruudustiku.
         */
        for ($i = 0; $i < 16; $i++) {
            $item = $inputItems[$i] ?? [];

            if (!is_array($item)) {
                $item = [];
            }

            $block['items'][] = [
                'title' => homepageText(
                    $item['title'] ?? '',
                    300
                ),
                'content' => homepageText(
                    $item['content'] ?? '',
                    3000
                ),
                'image' => homepageSafeImage(
                    homepageText($item['image'] ?? '', 300)
                ),
                'alt' => homepageText(
                    $item['alt'] ?? '',
                    300
                ),
                'button_text' => homepageText(
                    $item['button_text'] ?? '',
                    200
                ),
                'url' => homepageSafeLink(
                    homepageText($item['url'] ?? '', 2000)
                ),
            ];
        }
    }

    return $block;
}

/**
 * Loeb salvestatud plokid ja eirab vigaseid kirjeid.
 */
function homepageBlocks(array $data): array
{
    $input = $data['homepage_blocks'] ?? [];

    if (!is_array($input)) {
        return [];
    }

    $blocks = [];

    foreach (array_slice($input, 0, HOMEPAGE_MAX_BLOCKS) as $item) {
        if (!is_array($item)) {
            continue;
        }

        $block = homepageCleanBlock($item);

        if ($block !== null) {
            $blocks[] = $block;
        }
    }

    return $blocks;
}

/**
 * Kontrollib pildi ja salvestab selle serverisse.
 *
 * Tagastab:
 * ['path' => 'uploads/homepage/...', 'error' => '']
 * või:
 * ['path' => '', 'error' => '...']
 */
function homepageUploadImage(array $file): array
{
    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($errorCode !== UPLOAD_ERR_OK) {
        if (
            $errorCode === UPLOAD_ERR_INI_SIZE
            || $errorCode === UPLOAD_ERR_FORM_SIZE
        ) {
            return [
                'path' => '',
                'error' => 'Pilt ületab serveri üleslaadimispiirangu.',
            ];
        }

        return [
            'path' => '',
            'error' => 'Pildi üleslaadimine ebaõnnestus. Veakood: '
            . $errorCode,
        ];
    }

    $tmp = $file['tmp_name'] ?? '';
    $size = (int) ($file['size'] ?? 0);

    if (
        !is_string($tmp)
        || !is_uploaded_file($tmp)
        || $size <= 0
        || $size > HOMEPAGE_MAX_IMAGE_BYTES
    ) {
        return [
            'path' => '',
            'error' => 'Pilt peab olema korrektne üleslaaditud fail suurusega kuni 5 MB.',
        ];
    }

    $imageInfo = @getimagesize($tmp);
    $mime = is_array($imageInfo)
    ? (string) ($imageInfo['mime'] ?? '')
    : '';

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        return [
            'path' => '',
            'error' => 'Lubatud on ainult JPG-, PNG- ja WebP-pildid.',
        ];
    }

    $dir = __DIR__ . '/../uploads/homepage';

    if (!is_dir($dir) || !is_writable($dir)) {
        return [
            'path' => '',
            'error' => 'Kaust uploads/homepage puudub või ei ole kirjutatav.',
        ];
    }

    try {
        $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    } catch (Throwable $exception) {
        return [
            'path' => '',
            'error' => 'Pildifailile ei õnnestunud turvalist nime luua.',
        ];
    }

    $destination = $dir . '/' . $filename;

    if (!move_uploaded_file($tmp, $destination)) {
        return [
            'path' => '',
            'error' => 'Pildi salvestamine ebaõnnestus.',
        ];
    }

    return [
        'path' => 'uploads/homepage/' . $filename,
        'error' => '',
    ];
}

/**
 * Eemaldab ainult selles päringus äsja loodud pildid.
 */
function homepageDeleteNewUploads(array $paths): void
{
    foreach ($paths as $path) {
        if (!is_string($path)) {
            continue;
        }

        $safe = homepageSafeImage($path);

        if ($safe === '') {
            continue;
        }

        $absolute = __DIR__ . '/../' . $safe;

        if (is_file($absolute) && !is_link($absolute)) {
            @unlink($absolute);
        }
    }
}
