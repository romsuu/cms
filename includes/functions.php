<?php
declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function defaultContent(): array
{
    return [
        'name' => 'Pelmeeni Pataljon',
        'tagline' => 'Hea tiim. Head mängud. Pelmeenid laual.',
        'intro' => 'Pelmeeni Pataljon on mängurite kogukond, kuhu tullakse koos mängima, uusi tiimikaaslasi leidma ja mõnusalt aega veetma.',
        'discord' => '#',
        'email' => '',
        'events' => [],
        'lives' => [],
        'gallery' => []
    ];
}

function loadContent(): array
{
    if (!is_file(DATA_FILE)) {
        return defaultContent();
    }

    $raw = file_get_contents(DATA_FILE);
    $data = json_decode($raw === false ? '' : $raw, true);

    if (!is_array($data)) {
        return defaultContent();
    }

    return array_replace(defaultContent(), $data);
}

function saveContent(array $data): bool
{
    $json = json_encode(
        $data,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if ($json === false) {
        return false;
    }

    return file_put_contents(DATA_FILE, $json . PHP_EOL, LOCK_EX) !== false;
}

function defaultTheme(): array
{
    return [
        'background' => '#10131c',
        'surface' => '#191e2b',
        'surface_light' => '#222a3a',
        'text' => '#f5f7fb',
        'muted' => '#aab3c5',
        'accent' => '#91f2c3',
        'accent_dark' => '#152b25',
        'border' => 'rgba(255, 255, 255, .09)',
        'logo' => ''
    ];
}

function themeConfigPath(): string
{
    return __DIR__ . '/../theme/config.json';
}

function loadTheme(): array
{
    $defaults = defaultTheme();
    $path = themeConfigPath();

    if (!is_file($path)) {
        return $defaults;
    }

    $raw = file_get_contents($path);
    $saved = json_decode($raw === false ? '' : $raw, true);

    if (!is_array($saved)) {
        return $defaults;
    }

    $theme = array_merge($defaults, $saved);

    foreach ([
        'background',
        'surface',
        'surface_light',
        'text',
        'muted',
        'accent',
        'accent_dark'
    ] as $key) {
        $theme[$key] = validHexColor((string) $theme[$key])
        ? strtolower((string) $theme[$key])
        : $defaults[$key];
    }

    $border = (string) $theme['border'];

    if (
        !validHexColor($border)
        && !preg_match(
            '/^rgba\(\s*(?:[0-9]{1,3}\s*,\s*){3}(?:0|1|0?\.\d+)\s*\)$/',
                       $border
        )
    ) {
        $theme['border'] = $defaults['border'];
    }

    $theme['logo'] = sanitizeLogoPath((string) $theme['logo']);

    return $theme;
}

function validHexColor(string $value): bool
{
    return preg_match('/^#[0-9a-fA-F]{6}$/', trim($value)) === 1;
}

function sanitizeLogoPath(string $value): string
{
    $value = trim($value);

    if ($value === '') {
        return '';
    }

    if (filter_var($value, FILTER_VALIDATE_URL)) {
        $parts = parse_url($value);

        if (
            is_array($parts)
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && !empty($parts['host'])
        ) {
            return $value;
        }

        return '';
    }

    if (
        str_starts_with($value, 'theme/assets/logo/')
        && !str_contains($value, '..')
        && preg_match('/^theme\/assets\/logo\/[A-Za-z0-9._-]+$/', $value)
    ) {
        return $value;
    }

    return '';
}

/**
 * Loeb olemasoleva teemafaili JSON-objektina.
 *
 * Vigase, puuduva või loetamatu faili korral tagastab null.
 */
function readThemeConfig(): ?array
{
    $path = themeConfigPath();

    if (!is_file($path) || !is_readable($path)) {
        return null;
    }

    $raw = @file_get_contents($path);

    if ($raw === false) {
        return null;
    }

    $object = json_decode($raw);

    if (json_last_error() !== JSON_ERROR_NONE || !is_object($object)) {
        return null;
    }

    $data = json_decode($raw, true);

    return is_array($data) ? $data : null;
}

/**
 * Kirjutab teemaseaded esmalt ajutisse faili ja seejärel
 * asendab olemasoleva konfiguratsiooni.
 */
function writeThemeConfig(array $config): bool
{
    $path = themeConfigPath();
    $directory = dirname($path);

    if (!is_dir($directory) || !is_writable($directory)) {
        return false;
    }

    if (!is_file($path) || !is_readable($path)) {
        return false;
    }

    $json = json_encode(
        (object) $config,
                        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if ($json === false) {
        return false;
    }

    $temporaryPath = @tempnam($directory, '.theme-');

    if ($temporaryPath === false) {
        return false;
    }

    $contents = $json . PHP_EOL;
    $written = @file_put_contents($temporaryPath, $contents, LOCK_EX);

    if ($written === false || $written !== strlen($contents)) {
        @unlink($temporaryPath);
        return false;
    }

    $permissions = @fileperms($path);

    if ($permissions !== false) {
        @chmod($temporaryPath, $permissions & 0777);
    }

    if (!@rename($temporaryPath, $path)) {
        @unlink($temporaryPath);
        return false;
    }

    return true;
}

/**
 * Salvestab käsitsi sisestatud värvid ja logo.
 * Muud olemasolevad JSON-väljad jäävad alles.
 */
function saveTheme(array $theme): bool
{
    $existing = readThemeConfig();

    if ($existing === null) {
        return false;
    }

    $defaults = defaultTheme();
    $clean = [];

    foreach ([
        'background',
        'surface',
        'surface_light',
        'text',
        'muted',
        'accent',
        'accent_dark'
    ] as $key) {
        $value = trim((string) ($theme[$key] ?? ''));

        $clean[$key] = validHexColor($value)
        ? strtolower($value)
        : $defaults[$key];
    }

    $border = trim((string) ($theme['border'] ?? ''));

    if (
        validHexColor($border)
        || preg_match(
            '/^rgba\(\s*(?:[0-9]{1,3}\s*,\s*){3}(?:0|1|0?\.\d+)\s*\)$/',
                      $border
        )
    ) {
        $clean['border'] = $border;
    } else {
        $clean['border'] = $defaults['border'];
    }

    $clean['logo'] = sanitizeLogoPath((string) ($theme['logo'] ?? ''));

    return writeThemeConfig(array_replace($existing, $clean));
}

/**
 * Aktiveerib valmis teema värvid olemasolevat logo muutmata.
 *
 * Kui logo väli puudub, jääb see puuduma. Praegune loadTheme()
 * kasutab sel juhul vaikimisi tühja logo.
 */
function activateThemePreset(array $colors): bool
{
    $existing = readThemeConfig();

    if ($existing === null) {
        return false;
    }

    /*
     * Kui aktiivne logo on olemas, peab see olema tekst ning
     * vastama praeguse süsteemi logo valideerimisreeglitele.
     */
    if (array_key_exists('logo', $existing)) {
        if (!is_string($existing['logo'])) {
            return false;
        }

        if (sanitizeLogoPath($existing['logo']) !== $existing['logo']) {
            return false;
        }
    }

    $clean = [];

    foreach ([
        'background',
        'surface',
        'surface_light',
        'text',
        'muted',
        'accent',
        'accent_dark'
    ] as $key) {
        if (!isset($colors[$key]) || !is_string($colors[$key])) {
            return false;
        }

        $value = trim($colors[$key]);

        if (!validHexColor($value)) {
            return false;
        }

        $clean[$key] = strtolower($value);
    }

    if (!isset($colors['border']) || !is_string($colors['border'])) {
        return false;
    }

    $border = trim($colors['border']);

    if (
        !validHexColor($border)
        && !preg_match(
            '/^rgba\(\s*(?:[0-9]{1,3}\s*,\s*){3}(?:0|1|0?\.\d+)\s*\)$/',
                       $border
        )
    ) {
        return false;
    }

    $clean['border'] = $border;

    return writeThemeConfig(array_replace($existing, $clean));
}

function youtubeId(string $url): string
{
    $parts = parse_url(trim($url));

    if (!$parts || empty($parts['host'])) {
        return '';
    }

    $host = strtolower($parts['host']);
    $path = trim($parts['path'] ?? '/', '/');
    $id = '';

    if ($host === 'youtu.be') {
        $id = explode('/', $path)[0] ?? '';
    } elseif (in_array(
        $host,
        ['youtube.com', 'www.youtube.com', 'm.youtube.com'],
        true
    )) {
        if ($path === 'watch') {
            parse_str($parts['query'] ?? '', $query);
            $id = $query['v'] ?? '';
        } elseif (preg_match('~^(live|embed)/([^/]+)~', $path, $match)) {
            $id = $match[2];
        }
    }

    return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : '';
}
