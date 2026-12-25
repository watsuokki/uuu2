/* Отчёт о доходах: период, группировка по категориям, экспорт в Excel и HTML. */

import { api, downloadReport } from "../api.js";
import {
  dateRu, emptyState, errorState, escapeHtml, icon, money, number, percent, skeletonPage, toast,
  todayISO,
} from "../ui.js";

function firstDayOfMonth(iso) {
  return `${iso.slice(0, 7)}-01`;
}

function shiftMonth(iso, delta) {
  const [year, month] = iso.split("-").map(Number);
  const date = new Date(year, month - 1 + delta, 1);
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-01`;
}

function lastDayOfMonth(iso) {
  const [year, month] = iso.split("-").map(Number);
  const date = new Date(year, month, 0);
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`;
}

function quarterStart(iso) {
  const [year, month] = iso.split("-").map(Number);
  const startMonth = Math.floor((month - 1) / 3) * 3 + 1;
  return `${year}-${String(startMonth).padStart(2, "0")}-01`;
}

function pageMarkup(from, to) {
  return `
  <div class="page-head">
    <div class="page-head__text">
      <p class="eyebrow">Финансы</p>
      <h1>Отчёт о доходах</h1>
      <p class="page-sub">Выручка гостиницы за период с группировкой по категориям номеров.
        Доход учитывается по дате заключения договора.</p>
    </div>
    <div class="page-actions">
      <button class="btn btn--ghost" type="button" data-download="html">${icon("printer")} HTML</button>
      <button class="btn btn--gold" type="button" data-download="xlsx">${icon("download")} Скачать Excel</button>
    </div>
  </div>

  <div class="card" style="margin-bottom:18px">
    <div class="card__body" style="display:flex;justify-content:space-between;gap:18px;flex-wrap:wrap;align-items:flex-end">
      <div class="report-period">
        <div class="field">
          <label for="report-from">Начало периода</label>
          <input class="input" id="report-from" type="date" value="${from}" max="${todayISO()}">
        </div>
        <div class="field">
          <label for="report-to">Окончание периода</label>
          <input class="input" id="report-to" type="date" value="${to}" max="${todayISO()}">
        </div>
        <button class="btn btn--primary" type="button" data-build>${icon("refresh")} Сформировать</button>
      </div>
      <div class="chips" id="report-presets">
        <button class="chip" type="button" data-preset="month">Текущий месяц</button>
        <button class="chip" type="button" data-preset="prev">Прошлый месяц</button>
        <button class="chip" type="button" data-preset="quarter">Квартал</button>
        <button class="chip" type="button" data-preset="year">Год</button>
      </div>
    </div>
  </div>

  <div id="report-body">${skeletonPage()}</div>`;
}

function kpisMarkup(data) {
  const top = data.rows[0];
  return `<div class="report-kpis">
    <div class="report-kpi report-kpi--accent">
      <p class="eyebrow">Доход за период</p>
      <div class="report-kpi__value">${escapeHtml(money(data.total))}</div>
    </div>
    <div class="report-kpi">
      <p class="eyebrow">Договоров</p>
      <div class="report-kpi__value">${number(data.contracts)}<small>шт.</small></div>
    </div>
    <div class="report-kpi">
      <p class="eyebrow">Средний чек</p>
      <div class="report-kpi__value">${escapeHtml(money(data.average))}</div>
    </div>
    <div class="report-kpi">
      <p class="eyebrow">Ведущая категория</p>
      <div class="report-kpi__value" style="font-size:22px">${top ? escapeHtml(top.title) : "—"}</div>
    </div>
  </div>`;
}

function tableMarkup(data) {
  if (!data.rows.length) {
    return `<div class="card">${emptyState({
      iconName: "chart",
      title: "За период доходов нет",
      text: "Выберите другой период — в выбранные даты договоры не заключались.",
    })}</div>`;
  }

  const share = (value) => data.total ? Math.round((value / data.total) * 100) : 0;

  return `<div class="card">
    <div class="card__head">
      <div>
        <p class="eyebrow">Группировка по категориям</p>
        <h2>Доходы по категориям</h2>
      </div>
      <span class="pill pill--plain">${dateRu(data.from)} — ${dateRu(data.to)}</span>
    </div>
    <div class="table-wrap" style="margin-top:16px">
      <table class="table" style="min-width:760px">
        <thead>
          <tr>
            <th style="width:44px">№</th>
            <th>Категория</th>
            <th class="center">Договоров</th>
            <th>Доля</th>
            <th class="num">Сумма оплаты</th>
          </tr>
        </thead>
        <tbody>
          ${data.rows.map((row, index) => `
            <tr>
              <td class="table__muted mono-num">${index + 1}</td>
              <td>
                <span class="table__strong">${escapeHtml(row.title)}</span>
                <span class="table__sub" style="max-width:430px">${escapeHtml(row.description)}</span>
              </td>
              <td class="center mono-num">${row.contracts}</td>
              <td>
                <div class="share">
                  <div class="share__bar"><span style="width:${share(row.total)}%"></span></div>
                  <span class="share__val">${share(row.total)}%</span>
                </div>
              </td>
              <td class="num table__strong">${escapeHtml(money(row.total, true))}</td>
            </tr>`).join("")}
        </tbody>
        <tfoot>
          <tr>
            <td></td>
            <td>Итого за период</td>
            <td class="center">${data.contracts}</td>
            <td>100%</td>
            <td class="num">${escapeHtml(money(data.total, true))}</td>
          </tr>
        </tfoot>
      </table>
    </div>

    <button class="details-toggle" type="button" data-toggle-details aria-expanded="false">
      <span>${icon("file")} Детализация по договорам · ${data.details.length}</span>
      ${icon("chevronDown")}
    </button>
    <div class="details-body" id="report-details">
      <div class="table-wrap" style="max-height:460px;overflow:auto">
        <table class="table" style="min-width:820px">
          <thead>
            <tr>
              <th>Дата</th><th>Договор</th><th>Гость</th><th>Номер</th>
              <th>Период</th><th class="num">Сумма</th>
            </tr>
          </thead>
          <tbody>
            ${data.details.map((item) => `
              <tr>
                <td class="nowrap">${dateRu(item.contract_date)}</td>
                <td class="mono-num">№ ${item.id}</td>
                <td>${escapeHtml(item.client_name)}</td>
                <td>${escapeHtml(item.room_number)} <span class="table__sub" style="display:inline">${escapeHtml(item.category_title)}</span></td>
                <td class="nowrap">${dateRu(item.check_in)} — ${dateRu(item.check_out)}</td>
                <td class="num">${escapeHtml(money(item.total))}</td>
              </tr>`).join("")}
          </tbody>
        </table>
      </div>
    </div>
  </div>`;
}

export async function render(root, ctx) {
  const today = todayISO();
  let from = firstDayOfMonth(today);
  let to = today;

  root.innerHTML = pageMarkup(from, to);

  const body = root.querySelector("#report-body");
  const fromInput = root.querySelector("#report-from");
  const toInput = root.querySelector("#report-to");
  const presets = root.querySelector("#report-presets");

  function currentPeriod() {
    const fromValue = fromInput.value || firstDayOfMonth(todayISO());
    let toValue = toInput.value || todayISO();
    if (toValue > todayISO()) toValue = todayISO();
    return { fromValue, toValue };
  }

  async function load(highlightPreset = null) {
    const { fromValue, toValue } = currentPeriod();
    if (!fromValue || !toValue) {
      toast("Укажите начало и окончание периода.", { type: "error" });
      return;
    }
    if (toValue < fromValue) {
      toast("Дата окончания не может быть раньше начала периода.", { type: "error" });
      return;
    }
    from = fromValue;
    to = toValue;
    fromInput.value = from;
    toInput.value = to;

    presets.querySelectorAll(".chip").forEach((chip) => {
      chip.classList.toggle("is-active", chip.dataset.preset === highlightPreset);
    });

    body.innerHTML = skeletonPage();
    try {
      const data = await api.get(`/api/report?from=${from}&to=${to}`);
      body.innerHTML = `${kpisMarkup(data)}${tableMarkup(data)}`;

      body.querySelector("[data-toggle-details]")?.addEventListener("click", (event) => {
        const button = event.currentTarget;
        const details = body.querySelector("#report-details");
        const open = button.getAttribute("aria-expanded") === "true";
        button.setAttribute("aria-expanded", String(!open));
        details.classList.toggle("is-open", !open);
      });
    } catch (error) {
      if (error.status === 401) return;
      body.innerHTML = errorState(error.message);
      body.querySelector("[data-retry]")?.addEventListener("click", () => load(highlightPreset));
    }
  }

  root.querySelectorAll("[data-download]").forEach((button) => {
    button.addEventListener("click", async () => {
      const { fromValue, toValue } = currentPeriod();
      if (!fromValue || !toValue || toValue < fromValue) {
        toast("Сначала задайте корректный период отчёта.", { type: "error" });
        return;
      }
      const format = button.dataset.download;
      const original = button.innerHTML;
      button.disabled = true;
      button.innerHTML = "Формируем…";
      try {
        await downloadReport(format, fromValue, toValue);
        toast(format === "xlsx" ? "Отчёт сохранён в Excel." : "Отчёт сохранён в HTML.", {
          title: "Готово",
        });
      } catch (error) {
        toast(error.message, { type: "error" });
      } finally {
        button.disabled = false;
        button.innerHTML = original;
      }
    });
  });

  root.querySelector("[data-build]")?.addEventListener("click", () => load());
  fromInput.addEventListener("change", () => load());
  toInput.addEventListener("change", () => load());

  presets.addEventListener("click", (event) => {
    const chip = event.target.closest("[data-preset]");
    if (!chip) return;
    const now = todayISO();
    const preset = chip.dataset.preset;
    if (preset === "month") {
      fromInput.value = firstDayOfMonth(now);
      toInput.value = now;
    } else if (preset === "prev") {
      const prevStart = shiftMonth(now, -1);
      fromInput.value = prevStart;
      toInput.value = lastDayOfMonth(prevStart);
    } else if (preset === "quarter") {
      fromInput.value = quarterStart(now);
      toInput.value = now;
    } else if (preset === "year") {
      fromInput.value = `${now.slice(0, 4)}-01-01`;
      toInput.value = now;
    }
    load(preset);
  });

  await load();
}
