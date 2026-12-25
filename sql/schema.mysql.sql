-- ============================================================
-- Схема базы данных OLIMP_1 (MySQL / MariaDB) — задание 1
-- Информационная система гостиницы (МД.05)
-- ============================================================
CREATE DATABASE IF NOT EXISTS `OLIMP_1`
    DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `OLIMP_1`;

-- Учётные записи сотрудников (роли: admin — администратор, manager — управляющий)
CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    login         VARCHAR(50)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          VARCHAR(10)  NOT NULL,
    full_name     VARCHAR(120) NOT NULL DEFAULT '',
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_login (login)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Клиенты гостиницы (таблица «Клиент» ER-модели)
CREATE TABLE IF NOT EXISTS clients (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    surname           VARCHAR(60)  NOT NULL,
    name              VARCHAR(60)  NOT NULL,
    middlename        VARCHAR(60)  NOT NULL DEFAULT '',
    reg_date          DATE         NOT NULL,
    passport_series   VARCHAR(10)  NOT NULL,
    passport_number   VARCHAR(10)  NOT NULL,
    passport_issued   DATE         NULL,
    passport_issued_by VARCHAR(160) NOT NULL DEFAULT '',
    address           VARCHAR(200) NOT NULL DEFAULT '',
    bonus_card        VARCHAR(15)  NOT NULL DEFAULT 'нет',
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_clients_surname (surname)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Категории номеров (таблица «Категория» ER-модели)
CREATE TABLE IF NOT EXISTS categories (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(60)   NOT NULL,
    price_per_night DECIMAL(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Гостиничные номера (таблица «Номер» ER-модели)
CREATE TABLE IF NOT EXISTS rooms (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    number      VARCHAR(10)  NOT NULL,
    description VARCHAR(200) NOT NULL DEFAULT '',
    category_id INT UNSIGNED NOT NULL,
    seats       TINYINT UNSIGNED NOT NULL DEFAULT 2,
    status      VARCHAR(10)  NOT NULL DEFAULT 'свободен',
    UNIQUE KEY uq_rooms_number (number),
    KEY idx_rooms_category (category_id),
    CONSTRAINT fk_rooms_category FOREIGN KEY (category_id) REFERENCES categories (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Договоры на проживание (таблица «Договор» ER-модели)
CREATE TABLE IF NOT EXISTS contracts (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id    INT UNSIGNED NOT NULL,
    room_id      INT UNSIGNED NOT NULL,
    contract_date DATE        NOT NULL,          -- дата заключения
    checkin_date  DATE        NOT NULL,          -- дата въезда
    checkout_date DATE        NOT NULL,          -- дата выезда
    base_amount   DECIMAL(10,2) NOT NULL,        -- стоимость без скидки
    discount_pct  TINYINT UNSIGNED NOT NULL DEFAULT 0,
    total_amount  DECIMAL(10,2) NOT NULL,        -- сумма оплаты со скидкой
    status        VARCHAR(12) NOT NULL DEFAULT 'активен',
    KEY idx_contracts_client (client_id),
    KEY idx_contracts_room (room_id),
    KEY idx_contracts_dates (contract_date, checkin_date, checkout_date),
    CONSTRAINT fk_contracts_client FOREIGN KEY (client_id) REFERENCES clients (id),
    CONSTRAINT fk_contracts_room   FOREIGN KEY (room_id)   REFERENCES rooms (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
