<?php
/**
 * Общий bootstrap: сессия, конфиг, БД OLIMP_1, авторизация, помощники.
 * Подключается в начале каждой страницы.
 */
declare(strict_types=1);

$ROOT = dirname(__DIR__);

// --- Сессии ---------------------------------------------------------------
$sessDir = $ROOT . '/storage/sessions';
if (!is_dir($sessDir)) {
    mkdir($sessDir, 0770, true);
}
session_save_path($sessDir);
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// --- Конфигурация и ядро ---------------------------------------------------
/** @var array $CONFIG */
$CONFIG = require $ROOT . '/src/config.php';

require $ROOT . '/src/helpers.php';
require $ROOT . '/src/db.php';
require $ROOT . '/src/auth.php';
require $ROOT . '/src/layout.php';

date_default_timezone_set(getenv('TZ') ?: 'Europe/Moscow');
mb_internal_encoding('UTF-8');
