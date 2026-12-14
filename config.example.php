<?php
declare(strict_types=1);

/*
 * Näidiskonfiguratsioon.
 *
 * Serveris kopeeri see fail nimega config.php ja asenda
 * ADMIN_PASSWORD_HASH oma parooli räsiga.
 */

define('DATA_FILE', __DIR__ . '/storage/content.json');

define(
    'ADMIN_PASSWORD_HASH',
    'SIIA_PASSWORD_HASH_FUNKTSIOONIGA_LOODUD_RASI'
);
