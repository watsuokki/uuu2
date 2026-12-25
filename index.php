<?php
/**
 * ОЛИМП — информационная система гостиничного комплекса.
 *
 * Единая точка входа: маршруты /api/* обрабатывает REST-контроллер,
 * остальные запросы — отдача интерфейса.
 *
 * Запуск без веб-сервера:  php -S localhost:8000 index.php
 * Apache/XAMPP:            проект в htdocs, см. .htaccess
 */

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$path = Http::path();

if (str_starts_with($path, '/api/')) {
    Api::handle();
    exit;
}

Frontend::serve($path);
