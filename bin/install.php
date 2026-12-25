<?php
/**
 * Установка базы данных OLIMP_1 из командной строки.
 *
 *   php bin/install.php            создать базу, таблицы и демо-данные
 *   php bin/install.php --reset    пересоздать базу с нуля
 */

declare(strict_types=1);

// 'wasm' — тестовое окружение php-wasm (WordPress Playground)
if (PHP_SAPI !== 'cli' && PHP_SAPI !== 'wasm') {
    http_response_code(403);
    exit("Скрипт запускается только из командной строки.\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

$reset = in_array('--reset', $argv ?? [], true);

try {
    if ($reset) {
        Database::reset();
    }
    $pdo = Database::pdo();

    if ($reset) {
        echo "База данных пересоздана.\n";
    }

    printf("Драйвер: %s\n", Database::driverTitle());
    foreach ([
        'Пользователь' => 'Пользователь',
        'Категория' => 'Категория',
        'Гостиничный_номер' => 'Гостиничный_номер',
        'Клиент' => 'Клиент',
        'Договор' => 'Договор',
    ] as $label => $table) {
        $count = (int) $pdo->query('SELECT COUNT(*) FROM `' . $table . '`')->fetchColumn();
        printf("  %-22s %d\n", $label . ':', $count);
    }

    echo "\nГотово. Демо-доступ: admin/admin и manager/manager.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Ошибка: ' . $error->getMessage() . "\n");
    exit(1);
}
