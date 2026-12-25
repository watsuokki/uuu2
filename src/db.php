<?php
/**
 * Подключение к базе данных OLIMP_1, создание схемы и первоначальное заполнение.
 */
declare(strict_types=1);

/** @var array $CONFIG */
$CONFIG = require __DIR__ . '/config.php';

/** PDO-соединение (ленивая инициализация). */
function db(): PDO
{
    static $pdo = null;
    static $fallback = false;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = $GLOBALS['CONFIG']['db'];
    $driver = $cfg['driver'];

    if ($driver === 'mysql') {
        try {
            $pdo = mysql_connect($cfg['mysql'], $cfg['mysql']['name'], true);
        } catch (PDOException $e) {
            // Базы ещё нет — создаём её и подключаемся заново.
            if ((int) $e->getCode() === 1049 || str_contains($e->getMessage(), 'Unknown database')) {
                $pdo = mysql_connect($cfg['mysql'], null, false);
                $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $cfg['mysql']['name']
                    . '` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $pdo->exec('USE `' . $cfg['mysql']['name'] . '`');
            } else {
                // MySQL недоступен — переходим в демо-режим SQLite.
                $fallback = true;
                $driver = 'sqlite';
            }
        }
    }

    if ($driver === 'sqlite') {
        $dir = dirname($cfg['sqlite_path']);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $pdo = new PDO('sqlite:' . $cfg['sqlite_path'], null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
    }

    if (!$fallback && $driver === 'mysql') {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        // Эмуляция подготовленных выражений — максимальная совместимость.
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
    }

    $GLOBALS['DB_DRIVER_ACTIVE'] = $driver;
    $GLOBALS['DB_FALLBACK'] = $fallback;

    ensure_schema($pdo, $driver, $cfg['schema_dir']);
    ensure_seed($pdo);

    return $pdo;
}

/** Демо-режим (SQLite вместо MySQL)? */
function db_is_fallback(): bool
{
    db();
    return active_driver() !== 'mysql';
}

function active_driver(): string
{
    db();
    return $GLOBALS['DB_DRIVER_ACTIVE'] ?? 'mysql';
}

function mysql_connect(array $cfg, ?string $dbName, bool $withDb): PDO
{
    $dsn = 'mysql:host=' . $cfg['host'] . ';port=' . $cfg['port']
        . ($withDb && $dbName ? ';dbname=' . $dbName : '')
        . ';charset=utf8mb4';
    return new PDO($dsn, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => true,
    ]);
}

/** Разбивает SQL-файл на отдельные запросы (в наших схемах нет процедур). */
function sql_statements(string $sql): array
{
    // Удаляем строки-комментарии вида "-- текст"
    $sql = preg_replace('/--[^\r\n]*/', '', $sql);
    $parts = preg_split('/;\s*(?:\r?\n|$)/', (string) $sql);
    $out = [];
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part !== '') {
            $out[] = $part;
        }
    }
    return $out;
}

/** Создаёт таблицы, если их ещё нет (схема берётся из sql/schema.<driver>.sql). */
function ensure_schema(PDO $pdo, string $driver, string $schemaDir): void
{
    $file = $schemaDir . '/schema.' . $driver . '.sql';
    $check = $driver === 'mysql'
        ? "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'"
        : "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'users'";
    $exists = (int) $pdo->query($check)->fetchColumn();
    if ($exists > 0) {
        return;
    }
    foreach (sql_statements((string) file_get_contents($file)) as $stmt) {
        $pdo->exec($stmt);
    }
}

/** Первичное заполнение БД (задание 1), если таблица пользователей пуста. */
function ensure_seed(PDO $pdo): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count > 0) {
        return;
    }
    require __DIR__ . '/seed.php';
    seed_database($pdo);
}
