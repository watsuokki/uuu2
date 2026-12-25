-- ============================================================
-- Схема базы данных OLIMP_1 (SQLite — демо-режим превью)
-- Полностью повторяет sql/schema.mysql.sql
-- ============================================================
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    login         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role          TEXT NOT NULL,
    full_name     TEXT NOT NULL DEFAULT '',
    created_at    TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE IF NOT EXISTS clients (
    id                 INTEGER PRIMARY KEY AUTOINCREMENT,
    surname            TEXT NOT NULL,
    name               TEXT NOT NULL,
    middlename         TEXT NOT NULL DEFAULT '',
    reg_date           TEXT NOT NULL,
    passport_series    TEXT NOT NULL,
    passport_number    TEXT NOT NULL,
    passport_issued    TEXT NULL,
    passport_issued_by TEXT NOT NULL DEFAULT '',
    address            TEXT NOT NULL DEFAULT '',
    bonus_card         TEXT NOT NULL DEFAULT 'нет',
    created_at         TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);
CREATE INDEX IF NOT EXISTS idx_clients_surname ON clients (surname);

CREATE TABLE IF NOT EXISTS categories (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    title           TEXT NOT NULL,
    price_per_night REAL NOT NULL
);

CREATE TABLE IF NOT EXISTS rooms (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    number      TEXT NOT NULL UNIQUE,
    description TEXT NOT NULL DEFAULT '',
    category_id INTEGER NOT NULL REFERENCES categories (id),
    seats       INTEGER NOT NULL DEFAULT 2,
    status      TEXT NOT NULL DEFAULT 'свободен'
);

CREATE TABLE IF NOT EXISTS contracts (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id     INTEGER NOT NULL REFERENCES clients (id),
    room_id       INTEGER NOT NULL REFERENCES rooms (id),
    contract_date TEXT NOT NULL,
    checkin_date  TEXT NOT NULL,
    checkout_date TEXT NOT NULL,
    base_amount   REAL NOT NULL,
    discount_pct  INTEGER NOT NULL DEFAULT 0,
    total_amount  REAL NOT NULL,
    status        TEXT NOT NULL DEFAULT 'активен'
);
CREATE INDEX IF NOT EXISTS idx_contracts_client ON contracts (client_id);
CREATE INDEX IF NOT EXISTS idx_contracts_room ON contracts (room_id);
CREATE INDEX IF NOT EXISTS idx_contracts_dates ON contracts (contract_date, checkin_date, checkout_date);
