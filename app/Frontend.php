<?php
/**
 * Отдача статических файлов интерфейса.
 *
 * На Apache статику обычно отдаёт сам веб-сервер, но при запуске встроенным
 * сервером PHP (`php -S localhost:8000 index.php`) все запросы приходят сюда —
 * поэтому файлы отдаются этим классом с корректными типами и кешированием.
 */

declare(strict_types=1);

final class Frontend
{
    private const MIME = [
        'html' => 'text/html; charset=utf-8',
        'css'  => 'text/css; charset=utf-8',
        'js'   => 'text/javascript; charset=utf-8',
        'mjs'  => 'text/javascript; charset=utf-8',
        'json' => 'application/json; charset=utf-8',
        'svg'  => 'image/svg+xml',
        'png'  => 'image/png',
        'ico'  => 'image/x-icon',
        'woff2' => 'font/woff2',
        'woff' => 'font/woff',
        'txt'  => 'text/plain; charset=utf-8',
        'sql'  => 'application/sql; charset=utf-8',
    ];

    public static function serve(string $path): void
    {
        if ($path === '/' || $path === '/index.html' || $path === '/index.php') {
            self::sendFile(OLIMP_ROOT . '/static/index.html', 'no-cache');
            return;
        }

        if ($path === '/favicon.ico') {
            http_response_code(204);
            return;
        }

        if (str_starts_with($path, '/static/')) {
            $relative = rawurldecode(substr($path, strlen('/static/')));
            if ($relative === '' || str_contains($relative, '..')) {
                self::notFound();
                return;
            }

            $file = realpath(OLIMP_ROOT . '/static/' . $relative);
            $root = realpath(OLIMP_ROOT . '/static');
            if ($file === false || $root === false || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) {
                self::notFound();
                return;
            }

            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            $cache = in_array($extension, ['woff2', 'woff', 'svg', 'png', 'ico'], true)
                ? 'public, max-age=604800'
                : 'no-cache';
            self::sendFile($file, $cache);
            return;
        }

        // Маршруты вида /clients или /report — отдаём оболочку приложения.
        if (!str_contains(basename($path), '.')) {
            self::sendFile(OLIMP_ROOT . '/static/index.html', 'no-cache');
            return;
        }

        self::notFound();
    }

    private static function sendFile(string $file, string $cacheControl): void
    {
        if (!is_file($file)) {
            self::notFound();
            return;
        }

        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $type = self::MIME[$extension] ?? 'application/octet-stream';
        $size = filesize($file);

        http_response_code(200);
        header('Content-Type: ' . $type);
        if ($size !== false) {
            header('Content-Length: ' . $size);
        }
        header('Cache-Control: ' . $cacheControl);
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        readfile($file);
    }

    private static function notFound(): void
    {
        http_response_code(404);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="ru"><meta charset="utf-8"><title>404 · Олимп</title>'
            . '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;'
            . 'background:#f4efe4;color:#101e17;font:16px/1.6 "Segoe UI",Arial,sans-serif}'
            . 'div{text-align:center}h1{font:400 42px/1.1 Georgia,serif;margin:0 0 10px}'
            . 'p{color:#6e7469;margin:0 0 22px}a{color:#a9834c}</style>'
            . '<div><h1>Страница не найдена</h1><p>Проверьте адрес или вернитесь на главную.</p>'
            . '<a href="/">На главную</a></div>';
    }
}
