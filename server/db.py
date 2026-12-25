"""Доступ к базе данных OLIMP и первоначальное заполнение.

База данных — SQLite (файл data/olimp.db). Схема описана в db/schema.sql
и полностью соответствует ER-модели из экзаменационного задания:

    Категория (PK ИД_категории)
       └── Гостиничный номер (PK НомерПомещения, FK ИД_категории)
    Клиент (PK ИД_клиента)
       └── Договор (PK №договора, FK ИД_клиента, FK НомерПомещения)
"""

from __future__ import annotations

import hashlib
import os
import secrets
import sqlite3
from datetime import date, datetime, timedelta
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
DB_PATH = Path(os.environ.get("OLIMP_DB", ROOT / "data" / "olimp.db"))
SCHEMA_PATH = ROOT / "db" / "schema.sql"

# --------------------------------------------------------------------------
#  Пользователи
# --------------------------------------------------------------------------

USERS = [
    ("admin", "admin", "Елена Соколова", "admin"),
    ("manager", "manager", "Артём Верещагин", "manager"),
]

BONUS_CARDS = [
    {"code": "none", "title": "Отсутствует", "discount": 0,
     "note": "Без бонусной карты"},
    {"code": "standard", "title": "Обычная", "discount": 1,
     "note": "Скидка 1% на проживание"},
    {"code": "gold", "title": "Золотая", "discount": 3,
     "note": "Скидка 3% на проживание"},
    {"code": "platinum", "title": "Платиновая", "discount": 5,
     "note": "Скидка 5% на проживание"},
]

CATEGORIES = [
    ("Стандарт", "Стандарт",
     "Одноместный или двухместный номер с базовым набором удобств: "
     "кровать, рабочий стол, ванная комната, Wi-Fi."),
    ("Комфорт", "Комфорт",
     "Просторный номер с зоной отдыха, панорамным окном "
     "и расширенным набором удобств."),
    ("Люкс", "Люкс",
     "Двухкомнатный номер: спальня и гостиная, вид на город, "
     "обслуживание в номере."),
    ("Апартаменты", "Апартаменты",
     "Многокомнатные апартаменты с кухней, столовой зоной "
     "и отдельной спальней."),
]

ROOMS = [
    ("101", "Стандарт", "Тихий одноместный номер с видом во внутренний двор", 1, 1, 4200),
    ("102", "Стандарт", "Двухместный номер с двумя односпальными кроватями", 1, 2, 5400),
    ("103", "Стандарт", "Двухместный номер с балконом", 1, 2, 5400),
    ("104", "Стандарт", "Двухместный номер с видом на сад", 2, 2, 5600),
    ("105", "Стандарт", "Угловой номер с рабочей зоной", 2, 2, 5600),
    ("201", "Комфорт", "Просторный номер с диваном и кофемашиной", 2, 2, 7800),
    ("202", "Комфорт", "Номер с панорамным окном на город", 2, 2, 8200),
    ("203", "Комфорт", "Семейный номер с дополнительным местом", 3, 3, 8600),
    ("301", "Люкс", "Люкс с гостиной и видом на набережную", 3, 2, 12800),
    ("302", "Люкс", "Люкс с отдельной спальней и террасой", 3, 3, 13400),
    ("401", "Апартаменты", "Апартаменты с кухней и столовой зоной", 4, 4, 18500),
]

# Фамилия, Имя, Отчество | пол | дата рождения | бонусная карта
CLIENTS = [
    ("Ковалёва Анна Сергеевна", "Ж", "1991-04-12", "platinum"),
    ("Морозов Дмитрий Павлович", "М", "1985-11-03", "gold"),
    ("Лебедева Ольга Игоревна", "Ж", "1994-07-21", "standard"),
    ("Соловьёв Артём Викторович", "М", "1988-02-17", "none"),
    ("Никитина Мария Андреевна", "Ж", "1996-09-30", "gold"),
    ("Волков Сергей Николаевич", "М", "1979-12-08", "standard"),
    ("Егорова Дарья Алексеевна", "Ж", "1999-06-14", "none"),
    ("Романов Илья Максимович", "М", "1992-03-25", "platinum"),
    ("Белова Екатерина Дмитриевна", "Ж", "1987-01-19", "standard"),
    ("Кузнецов Максим Олегович", "М", "1983-08-05", "gold"),
    ("Смирнова Виктория Павловна", "Ж", "1995-10-27", "platinum"),
    ("Орлов Никита Сергеевич", "М", "1990-05-16", "none"),
    ("Зайцева Полина Романовна", "Ж", "1998-02-02", "gold"),
    ("Гусев Андрей Ильич", "М", "1981-04-23", "standard"),
    ("Тарасова Алиса Валерьевна", "Ж", "1993-11-11", "none"),
    ("Фёдоров Кирилл Денисович", "М", "1986-07-07", "platinum"),
]

PASSPORTS = [
    ("4510", "123456", "14.05.2015", "ОУФМС России по г. Москве", "г. Москва, ул. Тверская, д. 12, кв. 5"),
    ("5012", "654321", "22.09.2016", "ОВД Пресненского района г. Москвы", "г. Москва, ул. Красная Пресня, д. 8, кв. 41"),
    ("4009", "112233", "03.03.2014", "УФМС России по г. Санкт-Петербургу", "г. Санкт-Петербург, Невский пр., д. 44, кв. 9"),
    ("6014", "445566", "18.11.2018", "ОУФМС России по Ростовской области", "г. Ростов-на-Дону, ул. Пушкинская, д. 27, кв. 16"),
    ("4516", "778899", "07.02.2017", "ОВД района Арбат г. Москвы", "г. Москва, ул. Арбат, д. 21, кв. 3"),
    ("4208", "990011", "29.06.2013", "УФМС России по Краснодарскому краю", "г. Краснодар, ул. Красная, д. 155, кв. 72"),
    ("5018", "223344", "12.10.2019", "ОУФМС России по г. Москве", "г. Москва, ул. Профсоюзная, д. 60, кв. 8"),
    ("4015", "556677", "05.08.2015", "УФМС России по г. Казани", "г. Казань, ул. Баумана, д. 30, кв. 14"),
    ("4521", "334455", "23.12.2021", "ОВД Хамовники г. Москвы", "г. Москва, ул. Льва Толстого, д. 14, кв. 22"),
    ("6010", "667788", "16.01.2012", "ОУФМС России по Свердловской области", "г. Екатеринбург, ул. Ленина, д. 52, кв. 6"),
    ("4519", "889900", "09.04.2020", "ОВД Тверского района г. Москвы", "г. Москва, ул. Петровка, д. 7, кв. 31"),
    ("4213", "101112", "27.07.2014", "УФМС России по Самарской области", "г. Самара, ул. Куйбышева, д. 88, кв. 19"),
    ("5017", "131415", "02.06.2018", "ОУФМС России по г. Москве", "г. Москва, ул. Пятницкая, д. 3, кв. 12"),
    ("4011", "161718", "11.09.2013", "УФМС России по Нижегородской области", "г. Нижний Новгород, ул. Большая Покровская, д. 40, кв. 5"),
    ("4520", "192021", "30.10.2020", "ОВД Басманного района г. Москвы", "г. Москва, ул. Покровка, д. 18, кв. 27"),
    ("6009", "222324", "19.02.2010", "УФМС России по Новосибирской области", "г. Новосибирск, ул. Ленина, д. 12, кв. 34"),
]

# Сценарии договоров: (клиент, номер, заезд относительно сегодня, суток, статус)
CONTRACTS = [
    (0, "101", -75, 3, "closed"),
    (1, "201", -66, 4, "closed"),
    (2, "301", -58, 2, "closed"),
    (3, "102", -45, 5, "closed"),
    (4, "202", -37, 3, "closed"),
    (5, "401", -28, 6, "closed"),
    (6, "103", -20, 2, "closed"),
    (7, "302", -12, 4, "closed"),
    (8, "104", -6, 2, "closed"),
    (9, "203", -2, 4, "active"),
    (10, "301", -1, 4, "active"),
    (11, "201", -3, 3, "active"),
    (12, "102", -2, 2, "active"),
    (13, "401", 0, 4, "active"),
    (14, "105", -5, 6, "active"),
]


def hash_password(password: str) -> str:
    salt = secrets.token_hex(16)
    digest = hashlib.pbkdf2_hmac("sha256", password.encode(), bytes.fromhex(salt), 120_000)
    return f"pbkdf2_sha256$120000${salt}${digest.hex()}"


def verify_password(password: str, stored: str) -> bool:
    try:
        algo, iterations, salt, digest = stored.split("$")
        if algo != "pbkdf2_sha256":
            return False
        calc = hashlib.pbkdf2_hmac("sha256", password.encode(), bytes.fromhex(salt), int(iterations))
        return secrets.compare_digest(calc.hex(), digest)
    except (ValueError, TypeError):
        return False


def connect() -> sqlite3.Connection:
    DB_PATH.parent.mkdir(parents=True, exist_ok=True)
    conn = sqlite3.connect(DB_PATH)
    conn.row_factory = sqlite3.Row
    conn.execute("PRAGMA foreign_keys = ON")
    return conn


def passport_string(series: str, number: str, issue_date: str, issued_by: str, address: str) -> str:
    return (f"Серия {series} № {number}, выдан {issue_date}, {issued_by}, "
            f"адрес регистрации: {address}")


def iso(d: date) -> str:
    return d.isoformat()


def init_db(force: bool = False) -> None:
    """Создаёт схему и выполняет первоначальное заполнение базы данных."""
    if force and DB_PATH.exists():
        DB_PATH.unlink()

    exists = DB_PATH.exists() and DB_PATH.stat().st_size > 0
    conn = connect()
    try:
        conn.executescript(SCHEMA_PATH.read_text(encoding="utf-8"))
        if exists and conn.execute("SELECT COUNT(*) FROM rooms").fetchone()[0] > 0:
            return
        seed(conn)
    finally:
        conn.close()


def seed(conn: sqlite3.Connection) -> None:
    today = date.today()
    now = datetime.now().replace(microsecond=0).isoformat(sep=" ")

    for login, password, full_name, role in USERS:
        conn.execute(
            "INSERT OR REPLACE INTO users (login, password, full_name, role) VALUES (?, ?, ?, ?)",
            (login, hash_password(password), full_name, role),
        )

    for code, title, description in CATEGORIES:
        conn.execute(
            "INSERT OR IGNORE INTO categories (code, title, description) VALUES (?, ?, ?)",
            (code, title, description),
        )

    category_ids = {
        row["code"]: row["id"] for row in conn.execute("SELECT id, code FROM categories")
    }

    for number, category, description, floor, capacity, price in ROOMS:
        conn.execute(
            """INSERT OR REPLACE INTO rooms
               (number, category_id, description, floor, capacity, occupied_places, price, status)
               VALUES (?, ?, ?, ?, ?, 0, ?, 'free')""",
            (number, category_ids[category], description, floor, capacity, price),
        )

    client_rows = []
    for index, (full_name, gender, birth_date, card) in enumerate(CLIENTS):
        series, number, issue_date, issued_by, address = PASSPORTS[index % len(PASSPORTS)]
        passport = passport_string(series, number, issue_date, issued_by, address)
        created = iso(today - timedelta(days=120 - index * 6))
        cur = conn.execute(
            """INSERT INTO clients (full_name, gender, birth_date, passport, bonus_card, created_at)
               VALUES (?, ?, ?, ?, ?, ?)""",
            (full_name, gender, birth_date, passport, card, created + " 10:00:00"),
        )
        client_rows.append(cur.lastrowid)

    discounts = {card["code"]: card["discount"] for card in BONUS_CARDS}
    cards_by_client = {
        row["id"]: row["bonus_card"] for row in conn.execute("SELECT id, bonus_card FROM clients")
    }
    prices = {row["number"]: row["price"] for row in conn.execute("SELECT number, price FROM rooms")}

    for client_index, room, offset, nights, status in CONTRACTS:
        client_id = client_rows[client_index]
        check_in = today + timedelta(days=offset)
        check_out = check_in + timedelta(days=nights)
        discount = discounts[cards_by_client[client_id]]
        price = prices[room]
        total = round(nights * price * (1 - discount / 100), 2)
        contract_date = iso(check_in - timedelta(days=2))
        closed_at = f"{iso(check_out)} 12:00:00" if status == "closed" else None
        conn.execute(
            """INSERT INTO contracts
               (contract_date, client_id, room_number, check_in, check_out,
                price_per_night, nights, discount, total, status, closed_at)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)""",
            (contract_date, client_id, room, iso(check_in), iso(check_out),
             price, nights, discount, total, status, closed_at),
        )
        if status == "active":
            conn.execute(
                "UPDATE rooms SET status = 'busy', occupied_places = 1 WHERE number = ?",
                (room,),
            )

    conn.commit()

    # Служебная проверка целостности демонстрационных данных
    busy = conn.execute("SELECT COUNT(*) FROM rooms WHERE status = 'busy'").fetchone()[0]
    active = conn.execute("SELECT COUNT(*) FROM contracts WHERE status = 'active'").fetchone()[0]
    if busy != active:  # pragma: no cover
        raise RuntimeError(f"Несогласованные данные: занятых номеров {busy}, активных договоров {active}")


if __name__ == "__main__":
    import sys

    init_db(force="--reset" in sys.argv)
    print(f"База данных готова: {DB_PATH}")
