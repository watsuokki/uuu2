-- ============================================================
--  OLIMP_1 — база данных гостиничного комплекса «Олимп»
--  СУБД: MySQL 8 / MariaDB 10.4+ (XAMPP, OpenServer)
--
--  Соответствует ER-модели экзаменационного задания:
--      Категория          (PK ИД_категории)
--        └── Гостиничный номер (PK НомерПомещения, FK ИД_категории)
--      Клиент             (PK ИД_клиента)
--        └── Договор       (PK №договора, FK ИД_клиента, FK НомерПомещения)
--
--  В таблицу «Пользователь» вынесена авторизация сотрудников —
--  служебная сущность приложения, в ER-модель не входит.
--
--  Скрипт выполняется приложением автоматически (app/Database.php),
--  а также может быть импортирован вручную через phpMyAdmin.
-- ============================================================

SET NAMES utf8mb4;

-- Пользователи системы (авторизация и роли)
CREATE TABLE IF NOT EXISTS `Пользователь` (
    `Логин`  VARCHAR(40)  NOT NULL,              -- логин сотрудника
    `Пароль` VARCHAR(255) NOT NULL,              -- bcrypt-хеш пароля
    `ФИО`    VARCHAR(120) NOT NULL,              -- ФИО сотрудника
    `Роль`   VARCHAR(20)  NOT NULL,              -- admin | manager
    PRIMARY KEY (`Логин`),
    CONSTRAINT `chk_Пользователь_Роль` CHECK (`Роль` IN ('admin', 'manager'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Категория номера
CREATE TABLE IF NOT EXISTS `Категория` (
    `ИД_категории`      INT          NOT NULL AUTO_INCREMENT,
    `Обозначение`       VARCHAR(60)  NOT NULL,   -- Стандарт, Комфорт, Люкс…
    `ОписаниеКатегории` TEXT         NOT NULL,
    PRIMARY KEY (`ИД_категории`),
    UNIQUE KEY `uq_Категория_Обозначение` (`Обозначение`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Гостиничный номер
CREATE TABLE IF NOT EXISTS `Гостиничный_номер` (
    `НомерПомещения`       VARCHAR(10)   NOT NULL,  -- номер помещения (101, 201…)
    `ИД_категории`         INT           NOT NULL,
    `Описание`             TEXT          NOT NULL,
    `Этаж`                 INT           NOT NULL,
    `Количество_мест`      INT           NOT NULL,
    `Кол_во_занятых_мест`  INT           NOT NULL DEFAULT 0,
    `Цена_за_сутки`        DECIMAL(10,2) NOT NULL,
    `Статус`               VARCHAR(10)   NOT NULL DEFAULT 'free', -- free | busy
    PRIMARY KEY (`НомерПомещения`),
    KEY `idx_номер_категория` (`ИД_категории`),
    CONSTRAINT `fk_номер_категория` FOREIGN KEY (`ИД_категории`)
        REFERENCES `Категория` (`ИД_категории`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_номер_мест` CHECK (`Количество_мест` > 0),
    CONSTRAINT `chk_номер_занято` CHECK (`Кол_во_занятых_мест` >= 0),
    CONSTRAINT `chk_номер_цена` CHECK (`Цена_за_сутки` >= 0),
    CONSTRAINT `chk_номер_статус` CHECK (`Статус` IN ('free', 'busy'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Клиент
CREATE TABLE IF NOT EXISTS `Клиент` (
    `ИД_клиента`        INT          NOT NULL AUTO_INCREMENT,
    `ФамилияИмяОтчество` VARCHAR(160) NOT NULL,
    `Пол`               CHAR(1)      NOT NULL,        -- М | Ж
    `ДатаРождения`      DATE         NOT NULL,
    `ПаспортныеДанные`  TEXT         NOT NULL,        -- серия, номер, дата выдачи, кем выдан, адрес
    `БонуснаяКарта`     VARCHAR(20)  NOT NULL DEFAULT 'none', -- none | standard | gold | platinum
    `ДатаРегистрации`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`ИД_клиента`),
    KEY `idx_клиент_фамилия` (`ФамилияИмяОтчество`),
    CONSTRAINT `chk_клиент_пол` CHECK (`Пол` IN ('М', 'Ж')),
    CONSTRAINT `chk_клиент_карта`
        CHECK (`БонуснаяКарта` IN ('none', 'standard', 'gold', 'platinum'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Договор на проживание
CREATE TABLE IF NOT EXISTS `Договор` (
    `№договора`        INT           NOT NULL AUTO_INCREMENT,
    `ДатаДоговора`     DATE          NOT NULL,
    `ИД_клиента`       INT           NOT NULL,
    `НомерПомещения`   VARCHAR(10)   NOT NULL,
    `ДатаЗаезда`       DATE          NOT NULL,
    `ДатаВыезда`       DATE          NOT NULL,
    `Цена_за_сутки`    DECIMAL(10,2) NOT NULL,  -- цена на момент оформления
    `Количество_суток` INT           NOT NULL,
    `Скидка`           INT           NOT NULL DEFAULT 0,  -- % по бонусной карте
    `СуммаОплаты`      DECIMAL(12,2) NOT NULL,
    `Статус`           VARCHAR(10)   NOT NULL DEFAULT 'active', -- active | closed
    `Дата_закрытия`    DATETIME      NULL,
    PRIMARY KEY (`№договора`),
    KEY `idx_договор_клиент` (`ИД_клиента`),
    KEY `idx_договор_номер` (`НомерПомещения`),
    KEY `idx_договор_дата` (`ДатаДоговора`),
    KEY `idx_договор_выезд` (`ДатаВыезда`, `Статус`),
    CONSTRAINT `fk_договор_клиент` FOREIGN KEY (`ИД_клиента`)
        REFERENCES `Клиент` (`ИД_клиента`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_договор_номер` FOREIGN KEY (`НомерПомещения`)
        REFERENCES `Гостиничный_номер` (`НомерПомещения`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_договор_срок` CHECK (`ДатаВыезда` > `ДатаЗаезда`),
    CONSTRAINT `chk_договор_суток` CHECK (`Количество_суток` > 0),
    CONSTRAINT `chk_договор_статус` CHECK (`Статус` IN ('active', 'closed'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
