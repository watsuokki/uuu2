/* О системе: ER-модель, структура базы, реализованные требования. */

import { downloadSchema } from "../api.js";
import { appUrl } from "../base.js";
import { escapeHtml, icon, toast } from "../ui.js";

const TABLES = [
  {
    name: "Категория",
    db: "справочник",
    fields: [
      ["ИД_категории", "PK"], ["Обозначение", ""], ["ОписаниеКатегории", ""],
    ],
  },
  {
    name: "Гостиничный номер",
    db: "номерной фонд",
    fields: [
      ["НомерПомещения", "PK"], ["ИД_категории", "FK"], ["Описание", ""],
      ["Этаж", ""], ["Кол_во_занятых_мест", ""], ["Количество_мест", ""],
      ["Цена_за_сутки", ""], ["Статус", ""],
    ],
  },
  {
    name: "Клиент",
    db: "гости",
    fields: [
      ["ИД_клиента", "PK"], ["ФамилияИмяОтчество", ""], ["Пол", ""],
      ["ДатаРождения", ""], ["ПаспортныеДанные", ""], ["БонуснаяКарта", ""],
      ["ДатаРегистрации", ""],
    ],
  },
  {
    name: "Договор",
    db: "договоры",
    fields: [
      ["№договора", "PK"], ["ИД_клиента", "FK"], ["НомерПомещения", "FK"],
      ["ДатаДоговора", ""], ["ДатаЗаезда", ""], ["ДатаВыезда", ""],
      ["Цена_за_сутки", ""], ["Количество_суток", ""], ["Скидка", ""],
      ["СуммаОплаты", ""], ["Статус", ""], ["Дата_закрытия", ""],
    ],
  },
  {
    name: "Пользователь",
    db: "служебная",
    fields: [
      ["Логин", "PK"], ["Пароль (хеш)", ""], ["ФИО", ""], ["Роль", ""],
    ],
  },
];

const TASK_MAP = [
  {
    title: "Администратор",
    count: "7 функций",
    items: [
      "Ввод данных клиента в форму регистрации",
      "Проверка вводимых данных и сообщение об ошибке",
      "Запись паспортных сведений и сообщение об успехе",
      "Вывод сведений о номере и дате выезда",
      "Расчёт оплаты с учётом вида бонусной карты",
      "Фиксация договора на проживание",
      "Изменение статуса гостиничного номера",
    ],
  },
  {
    title: "Управляющий",
    count: "3 функции",
    items: [
      "Список гостей с датой выезда — сегодня",
      "Выбор произвольной даты выселения",
      "Фиксация выселения и освобождение номера",
    ],
  },
  {
    title: "Отчёт о доходах",
    count: "4 шага",
    items: [
      "Ввод начала и конца периода",
      "Группировка по категориям номеров",
      "Подсчёт итоговой суммы доходов",
      "Вывод отчёта в Excel или HTML",
    ],
  },
];

const CHECKS = [
  ["Авторизация", "две роли — администратор и управляющий; пароли хранятся в виде bcrypt-хеша."],
  ["Регистрация клиента", "поля ФИО принимают только буквы, серия и номер паспорта — только цифры."],
  ["Паспортные данные", "серия, номер, дата выдачи, кем выдан и адрес хранятся в одном поле таблицы."],
  ["Расчёт оплаты", "цена за сутки × количество суток со скидкой 1, 3 или 5% по бонусной карте."],
  ["Статус номера", "заселение переводит номер в «занят», выселение возвращает «свободен»."],
  ["Выселение", "список гостей на выбранную дату, подтверждение и закрытие договора."],
  ["Отчёт о доходах", "группировка по категориям номеров, количество договоров и итоговая сумма."],
  ["Экспорт", "отчёт выгружается в Excel (.xlsx) и в готовый к печати HTML."],
];

function tableCard(table) {
  return `<div class="table-card">
    <div class="table-card__head">
      <span class="table-card__name">${escapeHtml(table.name)}</span>
      <span class="table-card__count">${escapeHtml(table.db)}</span>
    </div>
    <ul>
      ${table.fields.map(([field, key]) => `
        <li>${key ? `<span class="key-tag${key === "FK" ? " key-tag--fk" : ""}">${key}</span>` : ""}
          <span>${escapeHtml(field)}</span></li>`).join("")}
    </ul>
  </div>`;
}

export function render(root, ctx) {
  root.innerHTML = `
  <div class="page-head">
    <div class="page-head__text">
      <p class="eyebrow">Справка</p>
      <h1>О системе</h1>
      <p class="page-sub">Веб-реализация экзаменационного задания по ПМ.05
        «Проектирование и разработка информационных систем»: гостиница «Олимп».</p>
    </div>
    <div class="page-actions">
      <button class="btn btn--ghost" type="button" data-schema-download>
        ${icon("download")} Скачать SQL-схему
      </button>
    </div>
  </div>

  <div class="card about-hero">
    <div class="about-hero__text">
      <p class="eyebrow">Назначение</p>
      <h2>Одна система — весь гостевой цикл</h2>
      <p>Администратор регистрирует гостей и оформляет договоры на проживание,
        управляющий отмечает выселение и формирует отчёт о доходах. В основе лежит
        ER-модель из четырёх сущностей: «Категория», «Гостиничный номер», «Клиент»
        и «Договор». Интерфейс сделан как единое веб-приложение: без перезагрузок,
        с проверкой данных и понятными сообщениями об ошибках.</p>
    </div>
    <div class="about-hero__facts">
      <div class="about-fact"><span>Формат</span><b>Веб-приложение</b></div>
      <div class="about-fact"><span>Сервер</span><b>PHP 8 · REST API</b></div>
      <div class="about-fact"><span>База данных</span><b>MySQL · OLIMP_1</b></div>
      <div class="about-fact"><span>Интерфейс</span><b>HTML · CSS · JavaScript</b></div>
      <div class="about-fact"><span>Отчётность</span><b>Excel и HTML</b></div>
    </div>
  </div>

  <div class="card" style="margin-top:18px">
    <div class="card__head">
      <div>
        <p class="eyebrow">По заданию</p>
        <h2>Что реализовано</h2>
      </div>
      <span class="pill pill--gold">ПМ.05</span>
    </div>
    <div class="card__body">
      <div class="checks">
        ${CHECKS.map(([title, text]) => `
          <div class="check-item">${icon("check")}<span><b>${escapeHtml(title)}.</b> ${escapeHtml(text)}</span></div>`).join("")}
      </div>
    </div>
  </div>

  <div class="card" style="margin-top:18px">
    <div class="card__head">
      <div>
        <p class="eyebrow">Чек-лист</p>
        <h2>Пункты задания</h2>
      </div>
      <span class="pill pill--plain">по шагам</span>
    </div>
    <div class="card__body">
      <div class="table-cards">
        ${TASK_MAP.map((group) => `
          <div class="table-card">
            <div class="table-card__head">
              <span class="table-card__name">${escapeHtml(group.title)}</span>
              <span class="table-card__count">${escapeHtml(group.count)}</span>
            </div>
            <ul>
              ${group.items.map((item, index) => `
                <li><span class="key-tag">${index + 1}</span><span>${escapeHtml(item)}</span></li>`).join("")}
            </ul>
          </div>`).join("")}
      </div>
    </div>
  </div>

  <div class="card" style="margin-top:18px">
    <div class="card__head">
      <div>
        <p class="eyebrow">Модель данных</p>
        <h2>ER-диаграмма</h2>
      </div>
      <span class="pill pill--plain">1 : N</span>
    </div>
    <div class="schema-figure">
      <img src="${appUrl("static/img/schema.svg")}" alt="ER-диаграмма: Категория, Гостиничный номер, Клиент, Договор"
           width="1120" height="780">
    </div>
    <p class="schema-caption">Категория содержит номера, номер связан с договорами,
      клиент заключает договоры. Цена за сутки закреплена за номером и фиксируется
      в договоре на момент оформления.</p>
  </div>

  <div class="section-head" style="margin-top:26px">
    <div>
      <p class="eyebrow">Структура</p>
      <h2 style="font-family:var(--font-display);font-size:25px;margin-top:4px">Таблицы базы данных</h2>
    </div>
    <span class="pill pill--plain">5 таблиц</span>
  </div>
  <div class="table-cards">${TABLES.map(tableCard).join("")}</div>

  <div class="card" style="margin-top:18px">
    <div class="card__head">
      <div>
        <p class="eyebrow">Доступ</p>
        <h2>Учётные записи демо-стенда</h2>
      </div>
      ${icon("shield")}
    </div>
    <div class="card__body">
      <div class="credentials-card">
        <div class="credential">
          <p class="credential__role">Администратор</p>
          <p class="credential__login">admin / admin</p>
          <p class="credential__note">Регистрация клиентов, заселение, договоры</p>
        </div>
        <div class="credential">
          <p class="credential__role">Управляющий</p>
          <p class="credential__login">manager / manager</p>
          <p class="credential__note">Выселение гостей, отчёт о доходах, экспорт</p>
        </div>
      </div>
      <p class="tiny muted" style="margin-top:16px;line-height:1.7">
        Данные демонстрационные: ${ctx.user ? escapeHtml(ctx.user.name) : "пользователь"} работает
        с заполненной базой гостиницы. Чтобы вернуть исходное состояние,
        выполните команду <b>php bin/install.php --reset</b>.
      </p>
    </div>
  </div>`;

  root.querySelector("[data-schema-download]")?.addEventListener("click", async (event) => {
    const button = event.currentTarget;
    button.disabled = true;
    try {
      await downloadSchema();
      toast("SQL-схема сохранена.", { title: "Готово" });
    } catch (error) {
      toast(error.message, { type: "error" });
    } finally {
      button.disabled = false;
    }
  });
}
