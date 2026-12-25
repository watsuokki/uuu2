-- ============================================================
--  OLIMP_1 — база данных гостиничного комплекса «Олимп»
--  СУБД: SQLite 3 (резервный режим для быстрого запуска без MySQL)
--
--  Структура полностью повторяет MySQL-версию (db/schema.mysql.sql)
--  и ER-модель задания: Категория → Гостиничный номер → Договор ← Клиент.
-- ============================================================

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS `Пользователь` (
    `Логин`  TEXT NOT NULL PRIMARY KEY,
    `Пароль` TEXT NOT NULL,
    `ФИО`    TEXT NOT NULL,
    `Роль`   TEXT NOT NULL CHECK (`Роль` IN ('admin', 'manager'))
);

CREATE TABLE IF NOT EXISTS `Категория` (
    `ИД_категории`      INTEGER PRIMARY KEY AUTOINCREMENT,
    `Обозначение`       TEXT NOT NULL UNIQUE,
    `ОписаниеКатегории` TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS `Гостиничный_номер` (
    `НомерПомещения`      TEXT PRIMARY KEY,
    `ИД_категории`        INTEGER NOT NULL REFERENCES `Категория` (`ИД_категории`),
    `Описание`            TEXT NOT NULL,
    `Этаж`                INTEGER NOT NULL,
    `Количество_мест`     INTEGER NOT NULL CHECK (`Количество_мест` > 0),
    `Кол_во_занятых_мест` INTEGER NOT NULL DEFAULT 0 CHECK (`Кол_во_занятых_мест` >= 0),
    `Цена_за_сутки`       REAL NOT NULL CHECK (`Цена_за_сутки` >= 0),
    `Статус`              TEXT NOT NULL DEFAULT 'free' CHECK (`Статус` IN ('free', 'busy'))
);

CREATE TABLE IF NOT EXISTS `Клиент` (
    `ИД_клиента`         INTEGER PRIMARY KEY AUTOINCREMENT,
    `ФамилияИмяОтчество` TEXT NOT NULL,
    `Пол`                TEXT NOT NULL CHECK (`Пол` IN ('М', 'Ж')),
    `ДатаРождения`       TEXT NOT NULL,
    `ПаспортныеДанные`   TEXT NOT NULL,
    `БонуснаяКарта`      TEXT NOT NULL DEFAULT 'none'
                         CHECK (`БонуснаяКарта` IN ('none', 'standard', 'gold', 'platinum')),
    `ДатаРегистрации`    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS `Договор` (
    `№договора`        INTEGER PRIMARY KEY AUTOINCREMENT,
    `ДатаДоговора`     TEXT NOT NULL,
    `ИД_клиента`       INTEGER NOT NULL REFERENCES `Клиент` (`ИД_клиента`),
    `НомерПомещения`   TEXT NOT NULL REFERENCES `Гостиничный_номер` (`НомерПомещения`),
    `ДатаЗаезда`       TEXT NOT NULL,
    `ДатаВыезда`       TEXT NOT NULL,
    `Цена_за_сутки`    REAL NOT NULL,
    `Количество_суток` INTEGER NOT NULL CHECK (`Количество_суток` > 0),
    `Скидка`           INTEGER NOT NULL DEFAULT 0,
    `СуммаОплаты`      REAL NOT NULL,
    `Статус`           TEXT NOT NULL DEFAULT 'active' CHECK (`Статус` IN ('active', 'closed')),
    `Дата_закрытия`    TEXT,
    CHECK (`ДатаВыезда` > `ДатаЗаезда`)
);

CREATE INDEX IF NOT EXISTS `idx_договор_клиент` ON `Договор` (`ИД_клиента`);
CREATE INDEX IF NOT EXISTS `idx_договор_номер` ON `Договор` (`НомерПомещения`);
CREATE INDEX IF NOT EXISTS `idx_договор_дата` ON `Договор` (`ДатаДоговора`);
CREATE INDEX IF NOT EXISTS `idx_договор_выезд` ON `Договор` (`ДатаВыезда`, `Статус`);
CREATE INDEX IF NOT EXISTS `idx_номер_категория` ON `Гостиничный_номер` (`ИД_категории`);
CREATE INDEX IF NOT EXISTS `idx_клиент_фамилия` ON `Клиент` (`ФамилияИмяОтчество`);
