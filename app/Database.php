<?php
/**
 * Подключение к базе данных OLIMP_1.
 *
 * Основной режим — MySQL (XAMPP / OpenServer): приложение само создаёт
 * базу OLIMP_1, таблицы и первоначальные данные при первом запуске.
 * Если MySQL недоступен (или расширение pdo_mysql не установлено),
 * используется SQLite-файл data/OLIMP_1.db с той же структурой.
 */

declare(strict_types=1);

final class Database
{
    /** @var array<string, mixed> */
    private static array $config = [];

    private static ?PDO $pdo = null;

    private static string $driver = '';

    private static bool $installed = false;

    /**
     * @param array<string, mixed> $config
     */
    public static function init(array $config): void
    {
        self::$config = $config;
        self::$pdo = null;
        self::$driver = '';
        self::$installed = false;

        $dir = dirname((string) $config['sqlite_path']);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new DatabaseError('Не удалось создать каталог данных: ' . $dir);
        }
    }

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $preferred = self::resolveDriver();
        try {
            $pdo = $preferred === 'mysql' ? self::connectMysql() : self::connectSqlite();
        } catch (Throwable $error) {
            if (self::configString('driver') === 'auto'
                && $preferred === 'mysql'
                && self::mysqlUnavailable($error)) {
                error_log('[OLIMP] MySQL недоступен, переключаюсь на SQLite: ' . $error->getMessage());
                $preferred = 'sqlite';
                $pdo = self::connectSqlite();
            } else {
                throw new DatabaseError(self::connectionHint($error), 0, $error);
            }
        }

        self::$pdo = $pdo;
        self::$driver = $preferred;

        if (!self::$installed && !self::tableExists($pdo, 'Пользователь')) {
            self::install();
        }
        self::$installed = true;

        return $pdo;
    }

    public static function driver(): string
    {
        if (self::$driver === '') {
            self::pdo();
        }
        return self::$driver;
    }

    public static function driverTitle(): string
    {
        return self::driver() === 'mysql'
            ? 'MySQL · база OLIMP_1'
            : 'SQLite · файл data/OLIMP_1.db';
    }

    /**
     * Пересоздаёт структуру и демонстрационные данные (используется CLI).
     */
    public static function reset(): void
    {
        $pdo = self::pdo();
        $driver = self::driver();

        if ($driver === 'sqlite') {
            foreach (['`Договор`', '`Гостиничный_номер`', '`Клиент`', '`Категория`', '`Пользователь`'] as $table) {
                $pdo->exec('DROP TABLE IF EXISTS ' . $table);
            }
        } else {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            foreach (['`Договор`', '`Гостиничный_номер`', '`Клиент`', '`Категория`', '`Пользователь`'] as $table) {
                $pdo->exec('DROP TABLE IF EXISTS ' . $table);
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }

        self::$installed = false;
        self::install();
        self::$installed = true;
    }

    private static function resolveDriver(): string
    {
        $requested = strtolower(self::configString('driver'));
        if ($requested === 'mysql' || $requested === 'sqlite') {
            return $requested;
        }

        return in_array('mysql', PDO::getAvailableDrivers(), true) ? 'mysql' : 'sqlite';
    }

    private static function connectMysql(): PDO
    {
        $host = self::configString('host');
        $port = (int) self::$config['port'];
        $name = self::databaseName();
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name);

        try {
            return self::mysqlPdo($dsn);
        } catch (PDOException $error) {
            if (!self::isUnknownDatabase($error)) {
                throw $error;
            }
        }

        // Базы ещё нет — создаём её от имени того же пользователя.
        $serverDsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port);
        $server = self::mysqlPdo($serverDsn);
        $server->exec(sprintf(
            'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
            $name
        ));

        return self::mysqlPdo($dsn);
    }

    private static function mysqlPdo(string $dsn): PDO
    {
        return new PDO($dsn, self::configString('user'), (string) (self::$config['password'] ?? ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 3,
        ]);
    }

    private static function connectSqlite(): PDO
    {
        $path = (string) self::$config['sqlite_path'];
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('PRAGMA journal_mode = WAL');
        return $pdo;
    }

    private static function tableExists(PDO $pdo, string $table): bool
    {
        try {
            $pdo->query('SELECT 1 FROM `' . $table . '` LIMIT 1');
            return true;
        } catch (PDOException) {
            return false;
        }
    }

    private static function install(): void
    {
        $pdo = self::$pdo;
        if (!$pdo instanceof PDO) {
            return;
        }

        $file = OLIMP_ROOT . '/db/schema.' . self::driver() . '.sql';
        if (!is_file($file)) {
            throw new DatabaseError('Не найден файл схемы базы данных: ' . $file);
        }

        foreach (Sql::split((string) file_get_contents($file)) as $statement) {
            $pdo->exec($statement);
        }

        Seed::run($pdo);
    }

    /**
     * Различает «сервер MySQL не запущен» (тогда работает SQLite) и
     * «сервер есть, но доступ запрещён» (тогда нужна ошибка с подсказкой).
     */
    private static function mysqlUnavailable(Throwable $error): bool
    {
        $code = (int) ($error->getCode() ?: 0);
        if ($error instanceof PDOException) {
            $driverCode = (int) ($error->errorInfo[1] ?? 0);
            if ($driverCode > 0) {
                $code = $driverCode;
            }
        }
        if (in_array($code, [2002, 2003, 2005, 2006, 2013], true)) {
            return true;
        }

        $message = $error->getMessage();
        foreach ([
            'Connection refused',
            'No such file or directory',
            'server has gone away',
            'getaddrinfo',
            'Name or service not known',
            "Can't connect to",
        ] as $needle) {
            if (stripos($message, $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    private static function isUnknownDatabase(PDOException $error): bool
    {
        $code = (int) ($error->errorInfo[1] ?? 0);
        if ($code === 1049) { // ER_BAD_DB_ERROR
            return true;
        }
        return str_contains($error->getMessage(), 'Unknown database');
    }

    private static function databaseName(): string
    {
        $name = self::configString('database');
        if ($name === '' || preg_match('/^[A-Za-z0-9_]+$/', $name) !== 1) {
            throw new DatabaseError('Некорректное имя базы данных в config.php: ' . $name);
        }
        return $name;
    }

    private static function configString(string $key): string
    {
        return trim((string) (self::$config[$key] ?? ''));
    }

    private static function connectionHint(Throwable $error): string
    {
        $driver = self::configString('driver');
        if ($driver === 'sqlite') {
            return 'Не удалось открыть базу данных SQLite data/OLIMP_1.db. '
                . 'Проверьте права на запись в каталог data. (' . $error->getMessage() . ')';
        }

        return 'Не удалось подключиться к базе данных OLIMP_1. '
            . 'Проверьте, что сервер MySQL запущен, а логин и пароль в config.php верны. '
            . 'Для запуска без MySQL установите драйвер sqlite в config.php. '
            . 'Техническая информация: ' . $error->getMessage();
    }
}
