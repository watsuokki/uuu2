<?php
/**
 * Инициализация приложения: конфигурация, автозагрузка классов,
 * часовой пояс, обработка необработанных исключений.
 */

declare(strict_types=1);

if (!defined('OLIMP_ROOT')) {
    define('OLIMP_ROOT', dirname(__DIR__));
}

if (PHP_VERSION_ID < 80000) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="ru"><meta charset="utf-8"><title>Нужен PHP 8</title>'
        . '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;'
        . 'background:#f4efe4;color:#101e17;font:16px/1.6 "Segoe UI",Arial,sans-serif}'
        . 'div{max-width:560px;padding:40px;border:1px solid #ded7c8;background:#fdfbf6}'
        . 'h1{font:400 30px/1.2 Georgia,serif;margin:0 0 12px}p{color:#6e7469;margin:0 0 10px}'
        . 'code{background:#efe7d6;padding:2px 6px}</style>'
        . '<div><h1>Нужен PHP 8.0 или новее</h1>'
        . '<p>Сейчас используется PHP ' . PHP_VERSION . '. В OpenServer откройте меню'
        . ' в трее → «PHP» и выберите версию 8.0–8.3, затем перезапустите сервер.</p>'
        . '<p>В XAMPP обновите PHP в <code>xampp\php</code> до версии 8.x.</p></div>';
    exit;
}

$config = require OLIMP_ROOT . '/config.php';

date_default_timezone_set($config['app']['timezone']);
mb_internal_encoding('UTF-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require_once OLIMP_ROOT . '/app/ApiError.php';
require_once OLIMP_ROOT . '/app/DatabaseError.php';
require_once OLIMP_ROOT . '/app/Sql.php';
require_once OLIMP_ROOT . '/app/Seed.php';
require_once OLIMP_ROOT . '/app/Database.php';
require_once OLIMP_ROOT . '/app/Http.php';
require_once OLIMP_ROOT . '/app/Validation.php';
require_once OLIMP_ROOT . '/app/Hotel.php';
require_once OLIMP_ROOT . '/app/Reports.php';
require_once OLIMP_ROOT . '/app/Auth.php';
require_once OLIMP_ROOT . '/app/Api.php';
require_once OLIMP_ROOT . '/app/Frontend.php';

define('OLIMP_SESSION_TTL', (int) $config['app']['session_ttl']);

Database::init($config['db']);

/**
 * Единая точка обработки непредвиденных ошибок: пользователь видит
 * аккуратное сообщение, подробности уходят в лог сервера.
 */
set_exception_handler(static function (Throwable $error): void {
    error_log('[OLIMP] ' . $error->getMessage() . "\n" . $error->getTraceAsString());

    $isApi = str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/');
    if ($isApi) {
        Http::json([
            'error' => [
                'message' => 'Внутренняя ошибка сервера. Попробуйте ещё раз.',
                'fields'  => new stdClass(),
            ],
        ], 500);
        return;
    }

    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="ru"><meta charset="utf-8">'
        . '<title>Ошибка · Олимп</title>'
        . '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;'
        . 'background:#f4efe4;color:#101e17;font:16px/1.6 "Segoe UI",Arial,sans-serif}'
        . 'div{max-width:520px;padding:40px;border:1px solid #ded7c8;background:#fdfbf6}'
        . 'h1{font:400 30px/1.2 Georgia,serif;margin:0 0 12px}p{color:#6e7469;margin:0}</style>'
        . '<div><h1>Что-то пошло не так</h1><p>Сервер не смог обработать запрос. '
        . 'Обновите страницу или проверьте настройки базы данных в config.php.</p></div>';
});
