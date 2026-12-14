<?php
declare(strict_types=1);

/**
 * Lubatud kujundusmallid ja nende kuvatavad nimed.
 */
function availableLayouts(): array
{
    return [
        'classic' => 'Klassikaline',
        'gaming' => 'Mänguriportaal',
    ];
}

/**
 * Mallivalik on värviteemast eraldi.
 */
function layoutConfigPath(): string
{
    return __DIR__ . '/../theme/layout.json';
}

/**
 * Loeb salvestatud mallivaliku.
 *
 * Kui faili veel ei ole, kasutatakse klassikalist kujundust.
 * Loetamatu või vigase faili korral tagastatakse null.
 */
function readLayoutConfig(): ?string
{
    $path = layoutConfigPath();

    if (!file_exists($path)) {
        return 'classic';
    }

    if (!is_file($path) || !is_readable($path)) {
        return null;
    }

    $raw = @file_get_contents($path);

    if ($raw === false) {
        return null;
    }

    $data = json_decode($raw);

    if (
        json_last_error() !== JSON_ERROR_NONE
        || !is_object($data)
        || !isset($data->layout)
        || !is_string($data->layout)
        || !array_key_exists($data->layout, availableLayouts())
    ) {
        return null;
    }

    return $data->layout;
}

/**
 * Avalikul lehel kasutatakse vigase seadistuse korral
 * turvalise vaikevalikuna klassikalist kujundust.
 */
function loadLayout(): string
{
    return readLayoutConfig() ?? 'classic';
}

/**
 * Salvestab ühe lubatud mallivaliku.
 *
 * Olemasolevat vigast või loetamatut faili ei kirjutata üle.
 * Kirjutamine toimub ajutise faili ja seejärel rename() abil.
 */
function saveLayout(string $layout): bool
{
    if (!array_key_exists($layout, availableLayouts())) {
        return false;
    }

    $path = layoutConfigPath();
    $directory = dirname($path);

    if (!is_dir($directory) || !is_writable($directory)) {
        return false;
    }

    if (file_exists($path) && readLayoutConfig() === null) {
        return false;
    }

    $json = json_encode(
        ['layout' => $layout],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if ($json === false) {
        return false;
    }

    $temporaryPath = @tempnam($directory, '.layout-');

    if ($temporaryPath === false) {
        return false;
    }

    $contents = $json . PHP_EOL;
    $written = @file_put_contents($temporaryPath, $contents, LOCK_EX);

    if ($written === false || $written !== strlen($contents)) {
        @unlink($temporaryPath);
        return false;
    }

    if (is_file($path)) {
        $permissions = @fileperms($path);

        if ($permissions !== false) {
            @chmod($temporaryPath, $permissions & 0777);
        }
    } else {
        @chmod($temporaryPath, 0644);
    }

    if (!@rename($temporaryPath, $path)) {
        @unlink($temporaryPath);
        return false;
    }

    return true;
}
