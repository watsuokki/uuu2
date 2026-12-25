<?php
/**
 * Конфигурация информационной системы гостиницы.
 *
 * База данных по заданию: OLIMP_1 (MySQL).
 * Для демо-режима используется SQLite-файл с тем же именем: storage/OLIMP_1.sqlite
 */
declare(strict_types=1);

$driver = getenv('DB_DRIVER');
$driver = ($driver === false || $driver === '') ? 'mysql' : strtolower($driver);

return [
    'db' => [
        // 'mysql' — боевой режим (задание: БД OLIMP_1); 'sqlite' — демо-режим превью
        'driver' => $driver,
        'mysql' => [
            'host' => getenv('DB_HOST') ?: '127.0.0.1',
            'port' => (int) (getenv('DB_PORT') ?: 3306),
            'name' => getenv('DB_NAME') ?: 'OLIMP_1',
            'user' => getenv('DB_USER') ?: 'root',
            'pass' => getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '',
        ],
        'sqlite_path' => dirname(__DIR__) . '/storage/OLIMP_1.sqlite',
        'schema_dir' => dirname(__DIR__) . '/sql',
    ],
    'app' => [
        'name' => 'ОЛИМП',
        'tagline' => 'Информационная система гостиницы',
        'base_url' => getenv('APP_BASE_URL') ?: '',
    ],
];
