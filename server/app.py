#!/usr/bin/env python3
"""OLIMP — информационная система гостиничного комплекса.

Веб-приложение (Python 3, стандартная библиотека) с REST API,
сессионной авторизацией и SQLite-базой данных.

Запуск:  python3 server/app.py --port 8000
"""

from __future__ import annotations

import json
import mimetypes
import os
import re
import secrets
import threading
import time
import traceback
from contextlib import closing
from datetime import date, datetime, timedelta
from email.utils import formatdate
from http.cookies import SimpleCookie
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import parse_qs, quote, urlparse

import db
from exporters import build_report_html, build_report_xlsx

ROOT = Path(__file__).resolve().parent.parent
STATIC_DIR = ROOT / "static"
SESSION_COOKIE = "olimp_session"
SESSION_TTL = 8 * 3600

SESSIONS: dict[str, dict] = {}
SESSIONS_LOCK = threading.Lock()

BONUS_BY_CODE = {card["code"]: card for card in db.BONUS_CARDS}
BONUS_CODES = list(BONUS_BY_CODE)


class ApiError(Exception):
    def __init__(self, status: int, message: str, fields: dict | None = None):
        super().__init__(message)
        self.status = status
        self.message = message
        self.fields = fields or {}


# --------------------------------------------------------------------------
#  Валидация
# --------------------------------------------------------------------------

NAME_RE = re.compile(r"^[А-Яа-яЁёA-Za-z][А-Яа-яЁёA-Za-z-]{1,39}$")
SERIES_RE = re.compile(r"^\d{4}$")
PASSPORT_NUMBER_RE = re.compile(r"^\d{6}$")


def parse_iso_date(value, field: str, human: str) -> date:
    if not isinstance(value, str) or not value.strip():
        raise ApiError(422, f"Заполните поле «{human}».", {field: "Обязательное поле"})
    try:
        parsed = date.fromisoformat(value.strip())
    except ValueError:
        raise ApiError(422, f"Поле «{human}» содержит некорректную дату.", {field: "Некорректная дата"})
    return parsed


def parse_ru_date(value: str, field: str) -> date:
    text = (value or "").strip()
    for fmt in ("%d.%m.%Y", "%Y-%m-%d"):
        try:
            return datetime.strptime(text, fmt).date()
        except ValueError:
            continue
    raise ApiError(422, "Дата выдачи паспорта должна быть в формате ДД.ММ.ГГГГ.",
                   {field: "Формат ДД.ММ.ГГГГ"})


def validate_name(value, field: str, human: str) -> str:
    text = (value or "").strip() if isinstance(value, str) else ""
    if not text:
        raise ApiError(422, f"Заполните поле «{human}».", {field: "Обязательное поле"})
    if not NAME_RE.match(text):
        raise ApiError(422, f"Поле «{human}» должно содержать только буквы (и дефис).",
                       {field: "Только буквы"})
    return text


def validate_text(value, field: str, human: str, min_len: int) -> str:
    text = (value or "").strip() if isinstance(value, str) else ""
    if len(text) < min_len:
        raise ApiError(422, f"Заполните поле «{human}».", {field: f"Не короче {min_len} символов"})
    return text


def clean_client_payload(payload: dict) -> dict:
    errors: dict[str, str] = {}
    values: dict[str, str] = {}

    for key, human in (("surname", "Фамилия"), ("name", "Имя"), ("patronymic", "Отчество")):
        raw = (payload.get(key) or "").strip()
        if not raw:
            errors[key] = "Обязательное поле"
        elif not NAME_RE.match(raw):
            errors[key] = "Только буквы и дефис"
        else:
            values[key] = raw

    gender = payload.get("gender")
    if gender not in ("М", "Ж"):
        errors["gender"] = "Выберите пол"

    birth_raw = payload.get("birth_date")
    birth_date = None
    if not birth_raw:
        errors["birth_date"] = "Обязательное поле"
    else:
        try:
            birth_date = date.fromisoformat(str(birth_raw))
            if birth_date > date.today():
                errors["birth_date"] = "Дата не может быть в будущем"
            elif birth_date.year < 1900:
                errors["birth_date"] = "Проверьте дату рождения"
        except ValueError:
            errors["birth_date"] = "Некорректная дата"

    series = (payload.get("passport_series") or "").strip()
    if not SERIES_RE.match(series):
        errors["passport_series"] = "4 цифры"

    number = (payload.get("passport_number") or "").strip()
    if not PASSPORT_NUMBER_RE.match(number):
        errors["passport_number"] = "6 цифр"

    issue_date = None
    issue_raw = (payload.get("passport_issue_date") or "").strip()
    if not issue_raw:
        errors["passport_issue_date"] = "Обязательное поле"
    else:
        try:
            issue_date = parse_ru_date(issue_raw, "passport_issue_date")
            if issue_date > date.today():
                errors["passport_issue_date"] = "Дата не может быть в будущем"
            elif birth_date and issue_date <= birth_date:
                errors["passport_issue_date"] = "Позже даты рождения"
        except ApiError as exc:
            errors["passport_issue_date"] = exc.fields.get("passport_issue_date", "Некорректная дата")

    issued_by = (payload.get("passport_issued_by") or "").strip()
    if len(issued_by) < 5:
        errors["passport_issued_by"] = "Укажите, кем выдан"

    address = (payload.get("passport_address") or "").strip()
    if len(address) < 8:
        errors["passport_address"] = "Укажите адрес регистрации"

    bonus = payload.get("bonus_card") or "none"
    if bonus not in BONUS_CODES:
        errors["bonus_card"] = "Неизвестный тип карты"

    if errors:
        raise ApiError(422, "Проверьте заполнение полей формы.", errors)

    full_name = " ".join(values[key] for key in ("surname", "name", "patronymic"))
    return {
        "full_name": full_name,
        "gender": gender,
        "birth_date": birth_date.isoformat(),
        "passport": db.passport_string(
            series, number, issue_date.strftime("%d.%m.%Y"), issued_by, address),
        "bonus_card": bonus,
    }


# --------------------------------------------------------------------------
#  Бизнес-логика
# --------------------------------------------------------------------------

def bonus_discount(client: dict) -> int:
    return BONUS_BY_CODE.get(client["bonus_card"], BONUS_BY_CODE["none"])["discount"]


def contract_payload(row) -> dict:
    keys = set(row.keys())
    data = {
        "id": row["id"],
        "contract_date": row["contract_date"],
        "client_id": row["client_id"],
        "room_number": row["room_number"],
        "check_in": row["check_in"],
        "check_out": row["check_out"],
        "price_per_night": row["price_per_night"],
        "nights": row["nights"],
        "discount": row["discount"],
        "total": row["total"],
        "status": row["status"],
        "closed_at": row["closed_at"],
    }
    if "client_name" in keys:
        data["client_name"] = row["client_name"]
    if "bonus_card" in keys:
        data["bonus_card"] = row["bonus_card"]
    if "room_description" in keys:
        data["room_description"] = row["room_description"]
    if "category_title" in keys:
        data["category_title"] = row["category_title"]
    return data


CONTRACT_SELECT = """
    SELECT d.*, c.full_name AS client_name, c.bonus_card AS bonus_card,
           r.description AS room_description, k.title AS category_title
      FROM contracts d
      JOIN clients c ON c.id = d.client_id
      JOIN rooms r ON r.number = d.room_number
      JOIN categories k ON k.id = r.category_id
"""


def fetch_contracts(conn, where: str = "", params: tuple = (), order: str = "d.id DESC") -> list[dict]:
    sql = f"{CONTRACT_SELECT} {where} ORDER BY {order}"
    return [contract_payload(row) for row in conn.execute(sql, params)]


def get_contract(conn, contract_id: int) -> dict:
    rows = fetch_contracts(conn, "WHERE d.id = ?", (contract_id,))
    if not rows:
        raise ApiError(404, "Договор не найден.")
    return rows[0]


def create_contract(conn, payload: dict) -> dict:
    client_id = payload.get("client_id")
    room_number = payload.get("room_number")
    try:
        client_id = int(client_id)
    except (TypeError, ValueError):
        raise ApiError(422, "Выберите клиента.", {"client_id": "Обязательное поле"})
    if not room_number:
        raise ApiError(422, "Выберите номер.", {"room_number": "Обязательное поле"})

    client = conn.execute("SELECT * FROM clients WHERE id = ?", (client_id,)).fetchone()
    if client is None:
        raise ApiError(422, "Клиент не найден.", {"client_id": "Клиент не найден"})

    room = conn.execute("SELECT * FROM rooms WHERE number = ?", (room_number,)).fetchone()
    if room is None:
        raise ApiError(422, "Номер не найден.", {"room_number": "Номер не найден"})
    if room["status"] != "free":
        raise ApiError(409, f"Номер {room_number} уже занят — выберите другой.",
                       {"room_number": "Номер занят"})

    check_in = parse_iso_date(payload.get("check_in"), "check_in", "Дата заезда")
    check_out = parse_iso_date(payload.get("check_out"), "check_out", "Дата выезда")
    today = date.today()
    if check_in < today:
        raise ApiError(422, "Дата заезда не может быть раньше сегодняшней.",
                       {"check_in": "Дата в прошлом"})
    if check_out <= check_in:
        raise ApiError(422, "Дата выезда должна быть позже даты заезда.",
                       {"check_out": "Позже даты заезда"})
    nights = (check_out - check_in).days
    if nights > 365:
        raise ApiError(422, "Слишком длительный срок проживания.", {"check_out": "Не более 365 суток"})

    discount = bonus_discount(client)
    total = round(nights * room["price"] * (1 - discount / 100), 2)
    cursor = conn.execute(
        """INSERT INTO contracts
           (contract_date, client_id, room_number, check_in, check_out,
            price_per_night, nights, discount, total, status)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')""",
        (today.isoformat(), client_id, room_number, check_in.isoformat(),
         check_out.isoformat(), room["price"], nights, discount, total),
    )
    conn.execute(
        "UPDATE rooms SET status = 'busy', occupied_places = 1 WHERE number = ?",
        (room_number,),
    )
    conn.commit()
    contract = get_contract(conn, cursor.lastrowid)
    contract["client"] = {"id": client["id"], "full_name": client["full_name"],
                          "bonus_card": client["bonus_card"]}
    contract["room"] = {"number": room["number"], "price": room["price"]}
    return contract


def checkout_contract(conn, contract_id: int) -> dict:
    contract = get_contract(conn, contract_id)
    if contract["status"] != "active":
        raise ApiError(409, "По этому договору выселение уже оформлено.")
    conn.execute(
        "UPDATE contracts SET status = 'closed', closed_at = ? WHERE id = ?",
        (datetime.now().replace(microsecond=0).isoformat(sep=" "), contract_id),
    )
    conn.execute(
        "UPDATE rooms SET status = 'free', occupied_places = 0 WHERE number = ?",
        (contract["room_number"],),
    )
    conn.commit()
    return get_contract(conn, contract_id)


def report_data(conn, date_from: date, date_to: date) -> dict:
    rows = conn.execute(
        """SELECT k.title AS title, k.description AS description,
                  COUNT(d.id) AS contracts, COALESCE(SUM(d.total), 0) AS total
             FROM categories k
             JOIN rooms r ON r.category_id = k.id
             JOIN contracts d ON d.room_number = r.number
            WHERE date(d.contract_date) BETWEEN ? AND ?
            GROUP BY k.id
            HAVING COUNT(d.id) > 0
            ORDER BY total DESC""",
        (date_from.isoformat(), date_to.isoformat()),
    )
    categories = [
        {"title": row["title"], "description": row["description"],
         "contracts": row["contracts"], "total": round(row["total"], 2)}
        for row in rows
    ]
    total_sum = round(sum(item["total"] for item in categories), 2)
    total_contracts = sum(item["contracts"] for item in categories)
    details = fetch_contracts(
        conn,
        "WHERE date(d.contract_date) BETWEEN ? AND ?",
        (date_from.isoformat(), date_to.isoformat()),
        "d.contract_date ASC, d.id ASC",
    )
    return {
        "from": date_from.isoformat(),
        "to": date_to.isoformat(),
        "rows": categories,
        "total": total_sum,
        "contracts": total_contracts,
        "average": round(total_sum / total_contracts, 2) if total_contracts else 0,
        "details": details,
    }


def dashboard_data(conn) -> dict:
    today = date.today()
    month_start = today.replace(day=1)
    rooms = conn.execute("SELECT status, COUNT(*) AS count FROM rooms GROUP BY status").fetchall()
    counts = {row["status"]: row["count"] for row in rooms}
    total_rooms = counts.get("free", 0) + counts.get("busy", 0)
    clients_count = conn.execute("SELECT COUNT(*) FROM clients").fetchone()[0]
    active_count = conn.execute(
        "SELECT COUNT(*) FROM contracts WHERE status = 'active'").fetchone()[0]

    month = conn.execute(
        "SELECT COUNT(*) AS contracts, COALESCE(SUM(total), 0) AS total "
        "FROM contracts WHERE date(contract_date) BETWEEN ? AND ?",
        (month_start.isoformat(), today.isoformat()),
    ).fetchone()

    checkouts_today = conn.execute(
        "SELECT COUNT(*) FROM contracts WHERE status = 'active' AND check_out = ?",
        (today.isoformat(),),
    ).fetchone()[0]

    categories = [
        {
            "title": row["title"],
            "total": row["total"],
            "busy": row["busy"],
            "free": row["total"] - row["busy"],
            "min_price": row["min_price"],
        }
        for row in conn.execute(
            """SELECT k.title AS title, COUNT(r.number) AS total,
                      SUM(CASE WHEN r.status = 'busy' THEN 1 ELSE 0 END) AS busy,
                      MIN(r.price) AS min_price
                 FROM categories k JOIN rooms r ON r.category_id = k.id
                GROUP BY k.id ORDER BY min_price"""
        )
    ]

    today_contracts = fetch_contracts(
        conn,
        "WHERE d.status = 'active' AND d.check_out BETWEEN ? AND ?",
        (today.isoformat(), (today + timedelta(days=7)).isoformat()),
        "d.check_out ASC, d.id ASC",
    )

    recent = fetch_contracts(conn, "", (), "d.id DESC LIMIT 6")

    series = []
    cursor = month_start
    for _ in range(6):
        label = cursor
        next_month = (label.replace(day=28) + timedelta(days=4)).replace(day=1)
        total = conn.execute(
            "SELECT COALESCE(SUM(total), 0) FROM contracts "
            "WHERE date(contract_date) >= ? AND date(contract_date) < ?",
            (label.isoformat(), next_month.isoformat()),
        ).fetchone()[0]
        series.append({"month": label.isoformat(), "total": round(total, 2)})
        cursor = (label - timedelta(days=1)).replace(day=1)

    return {
        "today": today.isoformat(),
        "kpi": {
            "free_rooms": counts.get("free", 0),
            "busy_rooms": counts.get("busy", 0),
            "total_rooms": total_rooms,
            "occupancy": round(counts.get("busy", 0) / total_rooms * 100) if total_rooms else 0,
            "clients": clients_count,
            "active_contracts": active_count,
            "month_revenue": round(month["total"], 2),
            "month_contracts": month["contracts"],
            "checkouts_today": checkouts_today,
        },
        "categories": categories,
        "checkouts": today_contracts,
        "recent": recent,
        "revenue_series": list(reversed(series)),
    }


# --------------------------------------------------------------------------
#  HTTP
# --------------------------------------------------------------------------

class Handler(BaseHTTPRequestHandler):
    server_version = "OLIMP/1.0"
    protocol_version = "HTTP/1.1"

    # ---- инфраструктура -------------------------------------------------

    def log_message(self, fmt, *args):  # компактный лог
        print(f"[{self.log_date_time_string()}] {self.address_string()} {fmt % args}")

    def _send(self, status: int, body: bytes, content_type: str,
              extra: dict | None = None) -> None:
        self.send_response(status)
        self.send_header("Content-Type", content_type)
        self.send_header("Content-Length", str(len(body)))
        self.send_header("X-Content-Type-Options", "nosniff")
        self.send_header("Referrer-Policy", "same-origin")
        for key, value in (extra or {}).items():
            self.send_header(key, value)
        self.end_headers()
        if self.command != "HEAD":
            self.wfile.write(body)

    def _json(self, data, status: int = 200, extra_headers: dict | None = None) -> None:
        body = json.dumps(data, ensure_ascii=False, default=str).encode("utf-8")
        headers = {"Cache-Control": "no-store"}
        headers.update(extra_headers or {})
        self._send(status, body, "application/json; charset=utf-8", headers)

    def _error(self, error: ApiError) -> None:
        self._json({"error": {"message": error.message, "fields": error.fields}}, error.status)

    def _body(self) -> dict:
        length = int(self.headers.get("Content-Length") or 0)
        if length <= 0:
            return {}
        if length > 1_000_000:
            raise ApiError(413, "Слишком большой запрос.")
        raw = self.rfile.read(length)
        try:
            data = json.loads(raw.decode("utf-8"))
        except (UnicodeDecodeError, json.JSONDecodeError):
            raise ApiError(400, "Некорректный JSON в запросе.")
        if not isinstance(data, dict):
            raise ApiError(400, "Ожидается JSON-объект.")
        return data

    def _cookies(self) -> SimpleCookie:
        cookie = SimpleCookie()
        try:
            cookie.load(self.headers.get("Cookie", ""))
        except Exception:
            pass
        return cookie

    def session_token(self) -> str | None:
        auth = self.headers.get("Authorization", "")
        if auth.lower().startswith("bearer "):
            value = auth[7:].strip()
            if value:
                return value
        morsel = self._cookies().get(SESSION_COOKIE)
        return morsel.value if morsel else None

    def current_user(self) -> dict | None:
        token = self.session_token()
        if not token:
            return None
        with SESSIONS_LOCK:
            session = SESSIONS.get(token)
            if session and session["expires"] > time.time():
                return {**session, "token": token}
            SESSIONS.pop(token, None)
        return None

    def require_user(self, *roles: str) -> dict:
        user = self.current_user()
        if user is None:
            raise ApiError(401, "Требуется авторизация.")
        if roles and user["role"] not in roles:
            raise ApiError(403, "Недостаточно прав для выполнения операции.")
        return user

    # ---- маршрутизация --------------------------------------------------

    def do_OPTIONS(self):
        self._send(204, b"", "text/plain")

    def do_GET(self):
        self._dispatch("GET")

    def do_POST(self):
        self._dispatch("POST")

    def do_HEAD(self):
        self._dispatch("GET")

    def _dispatch(self, method: str):
        parsed = urlparse(self.path)
        path = parsed.path
        query = parse_qs(parsed.query)
        try:
            if path.startswith("/api/"):
                with closing(db.connect()) as conn:
                    self._api(method, path, query, conn)
            else:
                self._static(path)
        except ApiError as exc:
            self._error(exc)
        except BrokenPipeError:
            pass
        except Exception:  # pragma: no cover
            traceback.print_exc()
            try:
                self._error(ApiError(500, "Внутренняя ошибка сервера. Попробуйте ещё раз."))
            except Exception:
                pass

    def _api(self, method: str, path: str, query: dict, conn) -> None:
        route = (method, path)

        if route == ("POST", "/api/login"):
            self._login()
            return
        if route == ("POST", "/api/logout"):
            self._logout()
            return
        if route == ("GET", "/api/session"):
            self._json({"user": self._public_user(self.current_user())})
            return

        if route == ("GET", "/api/meta"):
            self.require_user()
            self._json({
                "today": date.today().isoformat(),
                "bonus_cards": db.BONUS_CARDS,
                "categories": [dict(row) for row in conn.execute(
                    "SELECT id, code, title, description FROM categories ORDER BY id")],
            })
            return

        if route == ("GET", "/api/dashboard"):
            self.require_user()
            self._json(dashboard_data(conn))
            return

        if route == ("GET", "/api/clients"):
            self.require_user("admin", "manager")
            self._clients(conn, query)
            return

        if route == ("POST", "/api/clients"):
            user = self.require_user("admin")
            self._create_client(conn, user)
            return

        if route == ("GET", "/api/rooms"):
            self.require_user()
            rows = conn.execute(
                """SELECT r.number, r.description, r.floor, r.capacity,
                          r.occupied_places, r.price, r.status,
                          k.title AS category_title, k.code AS category_code
                     FROM rooms r JOIN categories k ON k.id = r.category_id
                    ORDER BY r.number"""
            ).fetchall()
            self._json({"rooms": [dict(row) for row in rows]})
            return

        if route == ("GET", "/api/contracts"):
            self.require_user()
            status = (query.get("status") or [""])[0]
            if status in ("active", "closed"):
                self._json({"contracts": fetch_contracts(
                    conn, "WHERE d.status = ?", (status,))})
            else:
                self._json({"contracts": fetch_contracts(conn)})
            return

        if route == ("POST", "/api/contracts"):
            self.require_user("admin")
            payload = self._body()
            self._json({"contract": create_contract(conn, payload)}, 201)
            return

        if route == ("GET", "/api/checkout"):
            self.require_user("manager")
            raw = (query.get("date") or [date.today().isoformat()])[0]
            target = parse_iso_date(raw, "date", "Дата выселения")
            contracts = fetch_contracts(
                conn,
                "WHERE d.status = 'active' AND d.check_out = ?",
                (target.isoformat(),),
                "d.id ASC",
            )
            self._json({
                "date": target.isoformat(),
                "contracts": contracts,
                "count": len(contracts),
                "total": round(sum(item["total"] for item in contracts), 2),
            })
            return

        if route == ("POST", "/api/checkout"):
            self.require_user("manager")
            payload = self._body()
            try:
                contract_id = int(payload.get("contract_id"))
            except (TypeError, ValueError):
                raise ApiError(422, "Не указан договор.")
            contract = checkout_contract(conn, contract_id)
            self._json({"contract": contract})
            return

        if route == ("GET", "/api/report"):
            self.require_user("manager")
            data = report_data(conn, *self._report_period(query))
            self._json(data)
            return

        if route == ("GET", "/api/report.xlsx"):
            user = self.require_user("manager")
            date_from, date_to = self._report_period(query)
            data = report_data(conn, date_from, date_to)
            body = build_report_xlsx(date_from, date_to, data["rows"])
            self._download(
                body,
                f"Отчёт_о_доходах_{date_from.isoformat()}_{date_to.isoformat()}.xlsx",
                "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
            )
            return

        if route == ("GET", "/api/report.html"):
            user = self.require_user("manager")
            date_from, date_to = self._report_period(query)
            data = report_data(conn, date_from, date_to)
            body = build_report_html(date_from, date_to, data["rows"],
                                     user["name"], datetime.now()).encode("utf-8")
            self._download(
                body,
                f"Отчёт_о_доходах_{date_from.isoformat()}_{date_to.isoformat()}.html",
                "text/html; charset=utf-8",
            )
            return

        if route == ("GET", "/api/schema.sql"):
            self.require_user("admin", "manager")
            body = (ROOT / "db" / "schema.sql").read_bytes()
            self._download(body, "OLIMP_schema.sql", "application/sql; charset=utf-8")
            return

        raise ApiError(404, "Запрашиваемый ресурс не найден.")

    # ---- обработчики ----------------------------------------------------

    @staticmethod
    def _public_user(user: dict | None) -> dict | None:
        if not user:
            return None
        return {
            "login": user["login"],
            "name": user["name"],
            "role": user["role"],
            "role_title": "Администратор" if user["role"] == "admin" else "Управляющий",
        }

    def _login(self) -> None:
        payload = self._body()
        login = (payload.get("login") or "").strip().lower()
        password = payload.get("password") or ""
        if not login or not password:
            fields = {}
            if not login:
                fields["login"] = "Обязательное поле"
            if not password:
                fields["password"] = "Обязательное поле"
            raise ApiError(422, "Введите логин и пароль.", fields)
        with closing(db.connect()) as conn:
            row = conn.execute("SELECT * FROM users WHERE login = ?", (login,)).fetchone()
        if row is None or not db.verify_password(password, row["password"]):
            time.sleep(0.25)
            raise ApiError(401, "Неверный логин или пароль. Проверьте раскладку клавиатуры.")

        token = secrets.token_urlsafe(32)
        now = time.time()
        session = {"login": row["login"], "name": row["full_name"], "role": row["role"],
                   "expires": now + SESSION_TTL}
        with SESSIONS_LOCK:
            for key in [k for k, v in SESSIONS.items() if v["expires"] < now]:
                SESSIONS.pop(key, None)
            SESSIONS[token] = session
        cookie = (f"{SESSION_COOKIE}={token}; Path=/; HttpOnly; SameSite=Lax; "
                  f"Max-Age={SESSION_TTL}")
        self._json({"user": self._public_user({**session, "token": token}),
                    "token": token},
                   extra_headers={"Set-Cookie": cookie})

    def _logout(self) -> None:
        token = self.session_token()
        if token:
            with SESSIONS_LOCK:
                SESSIONS.pop(token, None)
        self._json({"ok": True},
                   extra_headers={"Set-Cookie":
                                  f"{SESSION_COOKIE}=; Path=/; HttpOnly; Max-Age=0"})

    def _clients(self, conn, query: dict) -> None:
        search = (query.get("q") or [""])[0].strip()
        card = (query.get("card") or [""])[0]
        clauses, params = [], []
        if search:
            clauses.append("(c.full_name LIKE ? OR c.passport LIKE ?)")
            params.extend([f"%{search}%", f"%{search}%"])
        if card in BONUS_CODES:
            clauses.append("c.bonus_card = ?")
            params.append(card)
        where = ("WHERE " + " AND ".join(clauses)) if clauses else ""
        rows = conn.execute(
            f"""SELECT c.*,
                       (SELECT COUNT(*) FROM contracts d WHERE d.client_id = c.id) AS contracts
                  FROM clients c {where}
                 ORDER BY c.full_name""",
            params,
        ).fetchall()
        clients = []
        for row in rows:
            item = dict(row)
            item["discount"] = BONUS_BY_CODE[row["bonus_card"]]["discount"]
            clients.append(item)
        total = conn.execute("SELECT COUNT(*) FROM clients").fetchone()[0]
        self._json({"clients": clients, "total": total, "found": len(clients)})

    def _create_client(self, conn, user: dict) -> None:
        payload = self._body()
        clean = clean_client_payload(payload)
        cursor = conn.execute(
            """INSERT INTO clients (full_name, gender, birth_date, passport, bonus_card)
               VALUES (?, ?, ?, ?, ?)""",
            (clean["full_name"], clean["gender"], clean["birth_date"],
             clean["passport"], clean["bonus_card"]),
        )
        conn.commit()
        row = conn.execute("SELECT * FROM clients WHERE id = ?", (cursor.lastrowid,)).fetchone()
        client = dict(row)
        client["contracts"] = 0
        client["discount"] = bonus_discount(client)
        self.log_message("Клиент зарегистрирован: %s (%s)", client["full_name"], user["login"])
        self._json({"client": client, "message": "Клиент успешно зарегистрирован."}, 201)

    def _report_period(self, query: dict) -> tuple[date, date]:
        today = date.today()
        default_from = today.replace(day=1)
        raw_from = (query.get("from") or [default_from.isoformat()])[0]
        raw_to = (query.get("to") or [today.isoformat()])[0]
        date_from = parse_iso_date(raw_from, "from", "Дата начала периода")
        date_to = parse_iso_date(raw_to, "to", "Дата окончания периода")
        if date_to < date_from:
            raise ApiError(422, "Дата окончания периода не может быть раньше начала.")
        if (date_to - date_from).days > 366 * 5:
            raise ApiError(422, "Период отчёта не должен превышать 5 лет.")
        if date_to > today:
            date_to = today
        if date_to < date_from:
            raise ApiError(422, "Период отчёта начинается позже сегодняшней даты.")
        return date_from, date_to

    def _download(self, body: bytes, filename: str, content_type: str) -> None:
        ascii_name = re.sub(r"[^A-Za-z0-9._-]", "_", filename)
        disposition = (f"attachment; filename=\"{ascii_name}\"; "
                       f"filename*=UTF-8''{quote(filename)}")
        self._send(200, body, content_type, {
            "Content-Disposition": disposition,
            "Cache-Control": "no-store",
        })

    # ---- статика --------------------------------------------------------

    def _static(self, path: str) -> None:
        relative = path.lstrip("/")
        if relative.startswith("static/"):
            relative = relative[len("static/"):]
        if relative in ("", "index.html"):
            target = STATIC_DIR / "index.html"
        else:
            target = (STATIC_DIR / relative).resolve()
            if STATIC_DIR.resolve() not in target.parents:
                raise ApiError(404, "Файл не найден.")
        if target.is_file():
            content_type = mimetypes.guess_type(str(target))[0] or "application/octet-stream"
            if target.suffix == ".woff2":
                content_type = "font/woff2"
            cache = "public, max-age=604800" if target.suffix in (".woff2", ".jpg", ".png", ".svg") \
                else "no-cache"
            self._send(200, target.read_bytes(), content_type, {
                "Cache-Control": cache,
                "Last-Modified": formatdate(target.stat().st_mtime, usegmt=True),
            })
            return
        if "." not in Path(relative).name:
            self._send(200, (STATIC_DIR / "index.html").read_bytes(),
                       "text/html; charset=utf-8", {"Cache-Control": "no-cache"})
            return
        raise ApiError(404, "Файл не найден.")


def run(host: str = "0.0.0.0", port: int = 8000) -> None:
    db.init_db()
    server = ThreadingHTTPServer((host, port), Handler)
    server.daemon_threads = True
    print(f"OLIMP запущен: http://localhost:{port}  (Ctrl+C — остановить)")
    print(f"База данных: {db.DB_PATH}")
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        print("\nОстановлено.")
    finally:
        server.server_close()


if __name__ == "__main__":
    import argparse

    parser = argparse.ArgumentParser(description="OLIMP — система управления гостиницей")
    parser.add_argument("--host", default=os.environ.get("OLIMP_HOST", "0.0.0.0"))
    parser.add_argument("--port", type=int, default=int(os.environ.get("OLIMP_PORT", 8000)))
    parser.add_argument("--reset", action="store_true", help="пересоздать базу данных")
    args = parser.parse_args()
    db.init_db(force=args.reset)
    run(args.host, args.port)
