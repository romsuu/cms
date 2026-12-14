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
        'lives' => []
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

function youtubeId(string $url): string
{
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
