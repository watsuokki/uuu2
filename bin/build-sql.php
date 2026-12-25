<?php
/**
 * Сборка готового SQL-скрипта db/OLIMP_1.sql для MySQL.
 *
 * Скрипт объединяет структуру таблиц (db/schema.mysql.sql) и первоначальное
 * заполнение из app/Seed.php. Даты демонстрационных договоров записываются
 * через CURDATE()/DATE_ADD, поэтому после импорта база выглядит актуальной.
 *
 *   php bin/build-sql.php
 */

declare(strict_types=1);

// 'wasm' — тестовое окружение php-wasm (WordPress Playground)
if (PHP_SAPI !== 'cli' && PHP_SAPI !== 'wasm') {
    http_response_code(403);
    exit("Скрипт запускается только из командной строки.\n");
}

define('OLIMP_ROOT', dirname(__DIR__));
require OLIMP_ROOT . '/app/Seed.php';

$schema = (string) file_get_contents(OLIMP_ROOT . '/db/schema.mysql.sql');

/**
 * Экранирование строкового литерала MySQL.
 */
function q(string $value): string
{
    return "'" . str_replace("'", "''", $value) . "'";
}

/**
 * Выражение «сегодня + N дней» для MySQL.
 */
function day(int $offset): string
{
    return sprintf('DATE_ADD(CURDATE(), INTERVAL %d DAY)', $offset);
}

$lines = [];
$lines[] = '-- ============================================================';
$lines[] = '--  OLIMP_1 — готовая база данных гостиничного комплекса «Олимп»';
$lines[] = '--  MySQL 8 / MariaDB 10.4+';
$lines[] = '--';
$lines[] = '--  Файл собран командой: php bin/build-sql.php';
$lines[] = '--  Структура: db/schema.mysql.sql · данные: app/Seed.php';
$lines[] = '--';
$lines[] = '--  Импорт: phpMyAdmin → «Импорт» или mysql -u root -p < db/OLIMP_1.sql';
$lines[] = '--  Приложение создаёт эту базу автоматически при первом запуске.';
$lines[] = '-- ============================================================';
$lines[] = '';
$lines[] = 'CREATE DATABASE IF NOT EXISTS `OLIMP_1`';
$lines[] = '    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;';
$lines[] = 'USE `OLIMP_1`;';
$lines[] = '';
$lines[] = rtrim($schema);
$lines[] = '';
$lines[] = '-- ------------------------------------------------------------';
$lines[] = '--  Первоначальное заполнение';
$lines[] = '-- ------------------------------------------------------------';
$lines[] = 'SET NAMES utf8mb4;';
$lines[] = 'START TRANSACTION;';
$lines[] = '';

// --- пользователи ---------------------------------------------------------
$lines[] = '-- Сотрудники (пароли admin и manager)';
foreach (Seed::USERS as $user) {
    $lines[] = sprintf(
        'INSERT INTO `Пользователь` (`Логин`, `Пароль`, `ФИО`, `Роль`) VALUES (%s, %s, %s, %s);',
        q($user['login']),
        q($user['hash']),
        q($user['name']),
        q($user['role'])
    );
}
$lines[] = '';

// --- категории ------------------------------------------------------------
$lines[] = '-- Категории номеров';
foreach (Seed::CATEGORIES as $index => $category) {
    $lines[] = sprintf(
        'INSERT INTO `Категория` (`ИД_категории`, `Обозначение`, `ОписаниеКатегории`) VALUES (%d, %s, %s);',
        $index + 1,
        q($category['name']),
        q($category['description'])
    );
}
$lines[] = '';

// --- номера ---------------------------------------------------------------
$categoryIds = [];
foreach (Seed::CATEGORIES as $index => $category) {
    $categoryIds[$category['name']] = $index + 1;
}
$lines[] = '-- Гостиничные номера';
foreach (Seed::ROOMS as $room) {
    $lines[] = sprintf(
        'INSERT INTO `Гостиничный_номер`
            (`НомерПомещения`, `ИД_категории`, `Описание`, `Этаж`, `Количество_мест`,
             `Кол_во_занятых_мест`, `Цена_за_сутки`, `Статус`)
         VALUES (%s, %d, %s, %d, %d, 0, %s, %s);',
        q($room['number']),
        $categoryIds[$room['category']],
        q($room['description']),
        $room['floor'],
        $room['capacity'],
        number_format($room['price'], 2, '.', ''),
        q('free')
    );
}
$lines[] = '';

// --- клиенты --------------------------------------------------------------
$lines[] = '-- Клиенты';
foreach (Seed::CLIENTS as $index => $client) {
    $passport = Seed::PASSPORTS[$index % count(Seed::PASSPORTS)];
    $fullPassport = Seed::passportString(
        $passport['series'], $passport['number'], $passport['issued'],
        $passport['by'], $passport['address']
    );
    $lines[] = sprintf(
        'INSERT INTO `Клиент`
            (`ИД_клиента`, `ФамилияИмяОтчество`, `Пол`, `ДатаРождения`,
             `ПаспортныеДанные`, `БонуснаяКарта`, `ДатаРегистрации`)
         VALUES (%d, %s, %s, %s, %s, %s, DATE_ADD(CURDATE(), INTERVAL %d DAY));',
        $index + 1,
        q($client['fio']),
        q($client['gender']),
        q($client['birth']),
        q($fullPassport),
        q($client['card']),
        -(120 - $index * 6)
    );
}
$lines[] = '';

// --- договоры -------------------------------------------------------------
$cards = Seed::bonusCards();
$prices = [];
foreach (Seed::ROOMS as $room) {
    $prices[$room['number']] = $room['price'];
}

$lines[] = '-- Договоры на проживание (9 закрытых и 6 действующих)';
$lines[] = '-- Сумма оплаты = количество суток × цена за сутки × (1 − скидка / 100)';
foreach (Seed::CONTRACTS as $index => $plan) {
    $clientId = $plan['client'] + 1;
    $card = Seed::CLIENTS[$plan['client']]['card'];
    $discount = $cards[$card]['discount'];
    $price = $prices[$plan['room']];
    $nights = $plan['nights'];
    $total = round($nights * $price * (1 - $discount / 100), 2);
    $closedAt = $plan['status'] === 'closed'
        ? sprintf("TIMESTAMP(%s, '12:00:00')", day($plan['offset'] + $nights))
        : 'NULL';

    $lines[] = sprintf(
        'INSERT INTO `Договор`
            (`№договора`, `ДатаДоговора`, `ИД_клиента`, `НомерПомещения`,
             `ДатаЗаезда`, `ДатаВыезда`, `Цена_за_сутки`, `Количество_суток`,
             `Скидка`, `СуммаОплаты`, `Статус`, `Дата_закрытия`)
         VALUES (%d, %s, %d, %s, %s, %s, %s, %d, %d, %s, %s, %s);',
        $index + 1,
        day($plan['offset'] - 2),
        $clientId,
        q($plan['room']),
        day($plan['offset']),
        day($plan['offset'] + $nights),
        number_format($price, 2, '.', ''),
        $nights,
        $discount,
        number_format($total, 2, '.', ''),
        q($plan['status']),
        $closedAt
    );
}
$lines[] = '';

$lines[] = '-- Номера, занятые по действующим договорам';
$busy = [];
foreach (Seed::CONTRACTS as $plan) {
    if ($plan['status'] === 'active') {
        $busy[$plan['room']] = true;
    }
}
foreach (array_keys($busy) as $number) {
    $lines[] = sprintf(
        'UPDATE `Гостиничный_номер`
            SET `Статус` = \'busy\', `Кол_во_занятых_мест` = 1
          WHERE `НомерПомещения` = %s;',
        q((string) $number)
    );
}
$lines[] = '';
$lines[] = 'COMMIT;';
$lines[] = '';

$target = OLIMP_ROOT . '/db/OLIMP_1.sql';
file_put_contents($target, implode("\n", $lines));

printf("Собран файл %s (%d строк).\n", $target, count($lines));
