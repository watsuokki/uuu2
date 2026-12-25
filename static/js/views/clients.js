/* Клиенты: список гостей, регистрация с проверкой данных. */

import { api } from "../api.js";
import {
  avatar, bonusBadge, bonusMeta, closeDrawer, dateLong, dateRu, debounce, emptyState,
  errorState, escapeHtml, icon, openDrawer, pluralRu, toast,
} from "../ui.js";

const NAME_RE = /^[А-Яа-яЁёA-Za-z][А-Яа-яЁёA-Za-z-]{1,39}$/;
const SERIES_RE = /^\d{4}$/;
const NUMBER_RE = /^\d{6}$/;

const CARD_OPTIONS = [
  { code: "none", title: "Отсутствует", discount: 0 },
  { code: "standard", title: "Обычная", discount: 1 },
  { code: "gold", title: "Золотая", discount: 3 },
  { code: "platinum", title: "Платиновая", discount: 5 },
];

const FILTERS = [
  { code: "", label: "Все гости" },
  { code: "none", label: "Без карты" },
  { code: "standard", label: "Обычная" },
  { code: "gold", label: "Золотая" },
  { code: "platinum", label: "Платиновая" },
];

function passportParts(passport = "") {
  const series = passport.match(/Серия\s+(\d{4})\s+№\s+(\d{6})/);
  const issued = passport.match(/выдан\s+([\d.]+)/);
  return {
    seriesNumber: series ? `${series[1]} ${series[2]}` : "—",
    issued: issued ? issued[1] : "",
  };
}

function ageOf(birthDate) {
  const birth = new Date(`${birthDate}T00:00:00`);
  if (Number.isNaN(birth.getTime())) return "—";
  const now = new Date();
  let age = now.getFullYear() - birth.getFullYear();
  const monthDiff = now.getMonth() - birth.getMonth();
  if (monthDiff < 0 || (monthDiff === 0 && now.getDate() < birth.getDate())) age -= 1;
  return `${age} ${pluralRu(age, "год", "года", "лет")}`;
}

function pageMarkup(ctx) {
  const isAdmin = ctx.user.role === "admin";
  return `
  <div class="page-head">
    <div class="page-head__text">
      <p class="eyebrow">Гостевая база</p>
      <h1>Клиенты</h1>
      <p class="page-sub">Гости гостиницы «Олимп». Вид бонусной карты определяет скидку
        на проживание: обычная — 1%, золотая — 3%, платиновая — 5%.</p>
    </div>
    ${isAdmin ? `<div class="page-actions">
      <button class="btn btn--primary" type="button" data-register>${icon("plus")} Зарегистрировать клиента</button>
    </div>` : ""}
  </div>

  <div class="card">
    <div class="toolbar">
      <div class="input-group">
        ${icon("search")}
        <input class="input" id="client-search" type="search" autocomplete="off"
               placeholder="Поиск по ФИО или паспорту">
      </div>
      <div class="toolbar__meta" id="clients-count">—</div>
    </div>
    <div class="toolbar" style="padding-top:12px;padding-bottom:12px">
      <div class="chips" id="cards-filter">
        ${FILTERS.map((filter, index) => `
          <button class="chip${index === 0 ? " is-active" : ""}" type="button"
                  data-card="${filter.code}">${filter.label}</button>`).join("")}
      </div>
    </div>
    <div id="clients-list"></div>
  </div>`;
}

function rowsMarkup(data, ctx) {
  if (!data.clients.length) {
    return emptyState({
      iconName: "users",
      title: "Гостей не найдено",
      text: "Измените запрос или выберите другую бонусную карту.",
      action: ctx.user.role === "admin"
        ? `<button class="btn btn--ghost" type="button" data-register>${icon("plus")} Зарегистрировать клиента</button>`
        : "",
    });
  }

  return `<div class="table-wrap">
    <table class="table" style="min-width:840px">
      <thead>
        <tr>
          <th>Клиент</th>
          <th>Документ</th>
          <th>Бонусная карта</th>
          <th class="center">Договоры</th>
          <th>В базе с</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        ${data.clients.map((client) => {
          const parts = passportParts(client.passport);
          return `<tr class="is-clickable" data-client-id="${client.id}">
            <td>
              <div class="identity">
                ${avatar(client.full_name)}
                <div class="identity__text">
                  <div class="identity__name">${escapeHtml(client.full_name)}</div>
                  <div class="identity__meta">${client.gender === "Ж" ? "жен." : "муж."} · ${ageOf(client.birth_date)}</div>
                </div>
              </div>
            </td>
            <td>
              <span class="mono-num table__strong">${escapeHtml(parts.seriesNumber)}</span>
              <span class="table__sub">${parts.issued ? `выдан ${escapeHtml(parts.issued)}` : "паспорт РФ"}</span>
            </td>
            <td>${bonusBadge(client.bonus_card)}</td>
            <td class="center mono-num">${client.contracts}</td>
            <td class="table__muted nowrap">${dateRu(String(client.created_at).slice(0, 10))}</td>
            <td class="num">${icon("chevronRight")}</td>
          </tr>`;
        }).join("")}
      </tbody>
    </table>
  </div>`;
}

function openClientDrawer(client) {
  const parts = passportParts(client.passport);
  const meta = bonusMeta(client.bonus_card);
  const body = `
    <div class="hstack" style="gap:15px;margin-bottom:22px">
      ${avatar(client.full_name, "avatar--lg")}
      <div>
        <div class="serif" style="font-size:24px;line-height:1.15">${escapeHtml(client.full_name)}</div>
        <div class="muted small">${client.gender === "Ж" ? "Женщина" : "Мужчина"} ·
          ${dateLong(client.birth_date)} · ${ageOf(client.birth_date)}</div>
      </div>
    </div>

    <div class="receipt__card">
      <div class="calc__line"><span>Бонусная карта</span><span>${bonusBadge(client.bonus_card, { withIcon: false })}
        ${meta.discount ? `<span class="muted"> · скидка ${meta.discount}%</span>` : ""}</span></div>
      <div class="calc__line"><span>Договоров</span><span>${client.contracts}</span></div>
      <div class="calc__line"><span>Клиент в базе с</span><span>${dateRu(String(client.created_at).slice(0, 10))}</span></div>
      <div class="calc__line"><span>Идентификатор</span><span>№ ${client.id}</span></div>
    </div>

    <p class="eyebrow" style="margin:24px 0 10px">Паспортные данные</p>
    <p class="small" style="color:var(--muted);line-height:1.75">${escapeHtml(client.passport)}</p>
  `;

  openDrawer({
    eyebrow: "Гостевая карта",
    title: `Клиент № ${client.id}`,
    body,
    footer: `<button class="btn btn--ghost" type="button" data-drawer-close>Закрыть</button>`,
  });
}

function registrationMarkup() {
  return `
  <form id="client-form" novalidate>
    <div class="fieldset">
      <div class="fieldset__head">
        <div class="fieldset__title">Личные данные</div>
        <div class="fieldset__hint">как в паспорте</div>
      </div>
      <div class="form-grid">
        <div class="field">
          <label for="surname">Фамилия</label>
          <input class="input" id="surname" name="surname" autocomplete="family-name" placeholder="Ковалёва">
          <p class="error" data-error-for="surname"></p>
        </div>
        <div class="field">
          <label for="name">Имя</label>
          <input class="input" id="name" name="name" autocomplete="given-name" placeholder="Анна">
          <p class="error" data-error-for="name"></p>
        </div>
        <div class="field">
          <label for="patronymic">Отчество</label>
          <input class="input" id="patronymic" name="patronymic" autocomplete="additional-name" placeholder="Сергеевна">
          <p class="error" data-error-for="patronymic"></p>
        </div>
        <div class="field">
          <label for="birth_date">Дата рождения</label>
          <input class="input" id="birth_date" name="birth_date" type="date" max="${new Date().toISOString().slice(0, 10)}">
          <p class="error" data-error-for="birth_date"></p>
        </div>
        <div class="field col-span-2">
          <label>Пол</label>
          <div class="segmented segmented--radio">
            <label><input type="radio" name="gender" value="М"><span>Мужской</span></label>
            <label><input type="radio" name="gender" value="Ж"><span>Женский</span></label>
          </div>
          <p class="error" data-error-for="gender"></p>
        </div>
      </div>
    </div>

    <div class="fieldset">
      <div class="fieldset__head">
        <div class="fieldset__title">Документ</div>
        <div class="fieldset__hint">паспорт РФ</div>
      </div>
      <div class="doc-grid">
        <div class="field">
          <label for="passport_series">Серия</label>
          <input class="input mono-num" id="passport_series" name="passport_series"
                 inputmode="numeric" maxlength="4" placeholder="4510" autocomplete="off">
          <p class="error" data-error-for="passport_series"></p>
        </div>
        <div class="field">
          <label for="passport_number">Номер</label>
          <input class="input mono-num" id="passport_number" name="passport_number"
                 inputmode="numeric" maxlength="6" placeholder="123456" autocomplete="off">
          <p class="error" data-error-for="passport_number"></p>
        </div>
        <div class="field">
          <label for="passport_issue_date">Дата выдачи</label>
          <input class="input" id="passport_issue_date" name="passport_issue_date" type="date"
                 max="${new Date().toISOString().slice(0, 10)}">
          <p class="error" data-error-for="passport_issue_date"></p>
        </div>
        <div class="field span-3">
          <label for="passport_issued_by">Кем выдан</label>
          <input class="input" id="passport_issued_by" name="passport_issued_by"
                 placeholder="ОУФМС России по г. Москве">
          <p class="error" data-error-for="passport_issued_by"></p>
        </div>
        <div class="field span-3">
          <label for="passport_address">Адрес регистрации</label>
          <input class="input" id="passport_address" name="passport_address"
                 placeholder="г. Москва, ул. Тверская, д. 12, кв. 5">
          <p class="error" data-error-for="passport_address"></p>
        </div>
      </div>
    </div>

    <div class="fieldset">
      <div class="fieldset__head">
        <div class="fieldset__title">Бонусная карта</div>
        <div class="fieldset__hint">скидка на проживание</div>
      </div>
      <div class="card-choices">
        ${CARD_OPTIONS.map((card) => `
          <label class="card-choice">
            <input type="radio" name="bonus_card" value="${card.code}" ${card.code === "none" ? "checked" : ""}>
            <span class="card-choice__body">
              <span class="card-choice__top">${icon("card")}<b>${card.title}</b></span>
              <span class="card-choice__disc">${card.discount ? `скидка ${card.discount}%` : "без скидки"}</span>
            </span>
          </label>`).join("")}
      </div>
      <p class="error" data-error-for="bonus_card"></p>
    </div>
  </form>`;
}

function readForm(form) {
  const data = Object.fromEntries(new FormData(form).entries());
  return {
    surname: (data.surname || "").trim(),
    name: (data.name || "").trim(),
    patronymic: (data.patronymic || "").trim(),
    gender: data.gender || "",
    birth_date: data.birth_date || "",
    passport_series: (data.passport_series || "").trim(),
    passport_number: (data.passport_number || "").trim(),
    passport_issue_date: data.passport_issue_date || "",
    passport_issued_by: (data.passport_issued_by || "").trim(),
    passport_address: (data.passport_address || "").trim(),
    bonus_card: data.bonus_card || "none",
  };
}

function validate(values) {
  const errors = {};
  const today = new Date();
  today.setHours(0, 0, 0, 0);

  ["surname", "name", "patronymic"].forEach((key) => {
    if (!values[key]) errors[key] = "Обязательное поле";
    else if (!NAME_RE.test(values[key])) errors[key] = "Только буквы и дефис";
  });

  if (!values.gender) errors.gender = "Выберите пол";

  if (!values.birth_date) {
    errors.birth_date = "Обязательное поле";
  } else {
    const birth = new Date(`${values.birth_date}T00:00:00`);
    if (Number.isNaN(birth.getTime())) errors.birth_date = "Некорректная дата";
    else if (birth > today) errors.birth_date = "Дата не может быть в будущем";
    else if (birth.getFullYear() < 1900) errors.birth_date = "Проверьте дату рождения";
  }

  if (!SERIES_RE.test(values.passport_series)) errors.passport_series = "4 цифры";
  if (!NUMBER_RE.test(values.passport_number)) errors.passport_number = "6 цифр";

  if (!values.passport_issue_date) {
    errors.passport_issue_date = "Обязательное поле";
  } else {
    const issue = new Date(`${values.passport_issue_date}T00:00:00`);
    if (Number.isNaN(issue.getTime())) errors.passport_issue_date = "Некорректная дата";
    else if (issue > today) errors.passport_issue_date = "Дата не может быть в будущем";
    else if (values.birth_date && issue <= new Date(`${values.birth_date}T00:00:00`)) {
      errors.passport_issue_date = "Позже даты рождения";
    }
  }

  if (values.passport_issued_by.length < 5) errors.passport_issued_by = "Укажите, кем выдан";
  if (values.passport_address.length < 8) errors.passport_address = "Укажите адрес регистрации";

  return errors;
}

function showErrors(form, errors) {
  form.querySelectorAll("[data-error-for]").forEach((node) => {
    node.textContent = "";
  });
  form.querySelectorAll(".field--error").forEach((node) => node.classList.remove("field--error"));

  const fields = Object.keys(errors);
  fields.forEach((key) => {
    const node = form.querySelector(`[data-error-for="${key}"]`);
    if (!node) return;
    node.textContent = errors[key];
    const wrapper = node.closest(".field");
    if (wrapper) wrapper.classList.add("field--error");
  });

  if (fields.length) {
    const first = form.querySelector(`[data-error-for="${fields[0]}"]`);
    const input = first?.closest(".field")?.querySelector("input");
    input?.focus({ preventScroll: false });
    first?.scrollIntoView({ block: "center", behavior: "smooth" });
  }
}

function openRegistration(ctx, onSaved) {
  const footer = `
    <button class="btn btn--ghost" type="button" data-drawer-close>Отмена</button>
    <button class="btn btn--primary" type="submit" form="client-form" id="client-submit">
      ${icon("check")} Зарегистрировать
    </button>`;

  openDrawer({
    eyebrow: "Новый гость",
    title: "Регистрация клиента",
    body: registrationMarkup(),
    footer,
    onMount(el) {
      const form = el.querySelector("#client-form");
      const submit = el.querySelector("#client-submit");

      const series = form.querySelector("#passport_series");
      const number = form.querySelector("#passport_number");
      series.addEventListener("input", () => {
        series.value = series.value.replace(/\D/g, "").slice(0, 4);
        if (series.value.length === 4) number.focus();
      });
      number.addEventListener("input", () => {
        number.value = number.value.replace(/\D/g, "").slice(0, 6);
      });

      form.addEventListener("submit", async (event) => {
        event.preventDefault();
        const values = readForm(form);
        const errors = validate(values);
        if (Object.keys(errors).length) {
          showErrors(form, errors);
          return;
        }
        showErrors(form, {});
        submit.disabled = true;
        const original = submit.innerHTML;
        submit.innerHTML = "Сохраняем…";
        try {
          const data = await api.post("/api/clients", values);
          closeDrawer();
          toast(data.message, { title: "Клиент добавлен" });
          onSaved?.(data.client);
        } catch (error) {
          if (error.fields && Object.keys(error.fields).length) showErrors(form, error.fields);
          toast(error.message, { type: "error" });
          submit.disabled = false;
          submit.innerHTML = original;
        }
      });
    },
  });
}

export async function render(root, ctx) {
  root.innerHTML = pageMarkup(ctx);

  const list = root.querySelector("#clients-list");
  const count = root.querySelector("#clients-count");
  const search = root.querySelector("#client-search");
  const filters = root.querySelector("#cards-filter");

  const viewState = { q: "", card: "" };
  let sequence = 0;

  async function load(highlightId = null) {
    const current = ++sequence;
    list.innerHTML = `<div style="padding:22px"><div class="skeleton" style="height:44px"></div></div>`;
    const params = new URLSearchParams();
    if (viewState.q) params.set("q", viewState.q);
    if (viewState.card) params.set("card", viewState.card);
    try {
      const data = await api.get(`/api/clients?${params.toString()}`);
      if (current !== sequence) return;
      count.textContent = `${data.found} из ${data.total} гостей`;
      list.innerHTML = rowsMarkup(data, ctx);
      if (highlightId) {
        const row = list.querySelector(`[data-client-id="${highlightId}"]`);
        if (row) {
          row.classList.add("is-new");
          row.scrollIntoView({ block: "center", behavior: "smooth" });
        }
      }
      list.querySelectorAll("[data-client-id]").forEach((row) => {
        row.addEventListener("click", () => {
          const client = data.clients.find((item) => String(item.id) === row.dataset.clientId);
          if (client) openClientDrawer(client);
        });
      });
      list.querySelectorAll("[data-register]").forEach((button) => {
        button.addEventListener("click", () => openRegistration(ctx, (client) => load(client.id)));
      });
    } catch (error) {
      if (current !== sequence) return;
      list.innerHTML = errorState(error.message);
      list.querySelector("[data-retry]")?.addEventListener("click", () => load());
    }
  }

  search.addEventListener("input", debounce(() => {
    viewState.q = search.value.trim();
    load();
  }, 280));

  filters.addEventListener("click", (event) => {
    const chip = event.target.closest("[data-card]");
    if (!chip) return;
    filters.querySelectorAll(".chip").forEach((item) => item.classList.remove("is-active"));
    chip.classList.add("is-active");
    viewState.card = chip.dataset.card;
    load();
  });

  const register = root.querySelector("[data-register]");
  register?.addEventListener("click", () => openRegistration(ctx, (client) => load(client.id)));

  await load();
}
