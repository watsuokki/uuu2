<?php
/**
 * Конфигурация приложения «Олимп».
 *
 * Значения можно переопределить переменными окружения — это удобно при
 * запуске на другом компьютере или в контейнере:
 *
 *   OLIMP_DB_DRIVER=mysql|sqlite|auto   драйвер базы данных
 *   OLIMP_DB_HOST=127.0.0.1             хост MySQL
 *   OLIMP_DB_PORT=3306                  порт MySQL
 *   OLIMP_DB_NAME=OLIMP_1               имя базы данных
 *   OLIMP_DB_USER=root                  пользователь MySQL
 *   OLIMP_DB_PASSWORD=                  пароль MySQL
 *
 * По умолчанию драйвер «auto»: приложение подключается к MySQL (как в XAMPP),
 * а если сервер MySQL недоступен — работает на файле SQLite data/OLIMP_1.db.
 */

declare(strict_types=1);

$config = [
    'app' => [
        'name'        => 'Олимп',
        'timezone'    => 'Europe/Moscow',
        'session_ttl' => 8 * 3600,   // время жизни сессии, секунд
    ],

    'db' => [
        'driver'   => getenv('OLIMP_DB_DRIVER') ?: 'auto',
        'host'     => getenv('OLIMP_DB_HOST') ?: '127.0.0.1',
        'port'     => (int) (getenv('OLIMP_DB_PORT') ?: 3306),
        'database' => getenv('OLIMP_DB_NAME') ?: 'OLIMP_1',
        'user'     => getenv('OLIMP_DB_USER') ?: 'root',
        'password' => getenv('OLIMP_DB_PASSWORD') ?: '',

        // Файл резервной базы (режим SQLite)
        'sqlite_path' => __DIR__ . '/data/OLIMP_1.db',
    ],
];

// Локальные переопределения (не попадают в git): удобно для пароля MySQL.
$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $override = require $local;
    if (is_array($override)) {
        $config = array_replace_recursive($config, $override);
    }
}

return $config;
