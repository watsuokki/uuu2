-- ============================================================
--  OLIMP — информационная система гостиничного комплекса
--  Схема базы данных (SQLite)
--  Соответствует ER-модели: Категория, Гостиничный номер,
--  Клиент, Договор (+ служебная таблица пользователей).
-- ============================================================

PRAGMA foreign_keys = ON;

-- Пользователи системы (авторизация)
CREATE TABLE IF NOT EXISTS users (
    login        TEXT PRIMARY KEY,              -- логин
    password     TEXT NOT NULL,                 -- pbkdf2-хеш пароля
    full_name    TEXT NOT NULL,                 -- ФИО сотрудника
    role         TEXT NOT NULL                  -- роль: admin | manager
                 CHECK (role IN ('admin', 'manager'))
);

-- Категория номера
CREATE TABLE IF NOT EXISTS categories (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    code         TEXT NOT NULL UNIQUE,          -- Обозначение (Стандарт, Люкс…)
    title        TEXT NOT NULL,                 -- Название категории
    description  TEXT NOT NULL                  -- Описание категории
);

-- Гостиничный номер
CREATE TABLE IF NOT EXISTS rooms (
    number           TEXT PRIMARY KEY,          -- Номер помещения
    category_id      INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    description      TEXT NOT NULL,             -- Описание номера
    floor            INTEGER NOT NULL,          -- Этаж
    capacity         INTEGER NOT NULL           -- Количество мест
                     CHECK (capacity > 0),
    occupied_places  INTEGER NOT NULL DEFAULT 0 -- Кол-во занятых мест
                     CHECK (occupied_places >= 0),
    price            REAL NOT NULL              -- Цена за сутки, ₽
                     CHECK (price >= 0),
    status           TEXT NOT NULL DEFAULT 'free'
                     CHECK (status IN ('free', 'busy'))
);

-- Клиент
CREATE TABLE IF NOT EXISTS clients (
    id            INTEGER PRIMARY KEY AUTOINCREMENT, -- ИД клиента
    full_name     TEXT NOT NULL,                     -- Фамилия Имя Отчество
    gender        TEXT NOT NULL CHECK (gender IN ('М', 'Ж')),
    birth_date    TEXT NOT NULL,                     -- Дата рождения (ISO)
    passport      TEXT NOT NULL,                     -- Паспортные данные (серия, номер, дата выдачи, кем выдан, адрес)
    bonus_card    TEXT NOT NULL DEFAULT 'none'       -- Бонусная карта
                  CHECK (bonus_card IN ('none', 'standard', 'gold', 'platinum')),
    created_at    TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

-- Договор на проживание
CREATE TABLE IF NOT EXISTS contracts (
    id             INTEGER PRIMARY KEY AUTOINCREMENT, -- № договора
    contract_date  TEXT NOT NULL,                     -- Дата договора (ISO)
    client_id      INTEGER NOT NULL REFERENCES clients(id) ON DELETE RESTRICT,
    room_number    TEXT NOT NULL REFERENCES rooms(number) ON DELETE RESTRICT,
    check_in       TEXT NOT NULL,                     -- Дата заезда (ISO)
    check_out      TEXT NOT NULL,                     -- Дата выезда (ISO)
    price_per_night REAL NOT NULL,                    -- Цена за сутки на момент договора
    nights         INTEGER NOT NULL CHECK (nights > 0),-- Количество суток
    discount       INTEGER NOT NULL DEFAULT 0,        -- Скидка по бонусной карте, %
    total          REAL NOT NULL,                     -- Сумма оплаты, ₽
    status         TEXT NOT NULL DEFAULT 'active'     -- Статус: active | closed
                   CHECK (status IN ('active', 'closed')),
    closed_at      TEXT,
    CHECK (check_out > check_in)
);

CREATE INDEX IF NOT EXISTS idx_contracts_client   ON contracts(client_id);
CREATE INDEX IF NOT EXISTS idx_contracts_room     ON contracts(room_number);
CREATE INDEX IF NOT EXISTS idx_contracts_checkout ON contracts(check_out, status);
CREATE INDEX IF NOT EXISTS idx_contracts_date     ON contracts(contract_date);
