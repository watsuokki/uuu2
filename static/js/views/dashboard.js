/* Обзор: показатели дня, динамика доходов, загрузка категорий. */

import { api } from "../api.js";
import {
  avatar, bonusBadge, dateLong, dateRu, dateShort, emptyState, errorState, escapeHtml,
  icon, money, monthShort, percent, skeletonPage, statusPill, toast, weekdayLong,
} from "../ui.js";

function greeting() {
  const hour = new Date().getHours();
  if (hour < 5) return "Доброй ночи";
  if (hour < 12) return "Доброе утро";
  if (hour < 18) return "Добрый день";
  return "Добрый вечер";
}

function shortMoney(value) {
  if (value >= 1_000_000) return `${(value / 1_000_000).toFixed(1).replace(".", ",")} млн`;
  if (value >= 1000) return `${Math.round(value / 1000)} тыс.`;
  return String(Math.round(value));
}

function deltaMarkup(current, previous) {
  if (!previous) return `<span>за текущий месяц</span>`;
  const delta = Math.round(((current - previous) / previous) * 100);
  if (!delta) return `<span class="kpi__foot">как в прошлом месяце</span>`;
  const cls = delta > 0 ? "kpi__delta--up" : "kpi__delta--down";
  const arrow = delta > 0 ? "▲" : "▼";
  return `<span class="kpi__delta ${cls}">${arrow} ${Math.abs(delta)}%</span>
          <span>к прошлому месяцу</span>`;
}

function view(data, ctx) {
  const { kpi, categories, checkouts, recent, revenue_series: series } = data;
  const user = ctx.user;
  const first = user.name.split(" ")[0] || user.name;
  const isManager = user.role === "manager";

  const dots = [
    ...Array.from({ length: kpi.busy_rooms }, () => '<span class="kpi__dot kpi__dot--busy" title="Занят"></span>'),
    ...Array.from({ length: kpi.free_rooms }, () => '<span class="kpi__dot kpi__dot--free" title="Свободен"></span>'),
  ].join("");

  const last = series[series.length - 1] || { total: 0 };
  const previous = series[series.length - 2] || { total: 0 };
  const seriesTotal = series.reduce((sum, item) => sum + item.total, 0);
  const maxBar = Math.max(...series.map((item) => item.total), 1);

  const bars = series.map((item, index) => {
    const height = Math.max(3, Math.round((item.total / maxBar) * 100));
    const current = index === series.length - 1;
    return `<div class="bar-col${current ? " bar-col--current" : ""}">
      <span class="bar-col__value">${shortMoney(item.total)}</span>
      <div class="bar" style="height:${height}%"
           title="${escapeHtml(dateLong(item.month))}: ${escapeHtml(money(item.total, true))}"></div>
    </div>`;
  }).join("");

  const barLabels = series.map((item) => `<span>${monthShort(item.month)}</span>`).join("");

  const categoryRows = categories.map((category) => {
    const load = category.total ? Math.round((category.busy / category.total) * 100) : 0;
    return `<div class="category-row">
      <div class="category-row__top">
        <span class="category-row__title">${escapeHtml(category.title)}</span>
        <span class="category-row__meta">${category.busy} / ${category.total} занято · от ${escapeHtml(money(category.min_price))}</span>
      </div>
      <div class="meter"><span style="width:${load}%"></span></div>
    </div>`;
  }).join("");

  const upcoming = checkouts.slice(0, 5);
  const upcomingMarkup = upcoming.length
    ? `<div class="mini-list">${upcoming.map((item) => `
        <div class="mini-list__row">
          ${avatar(item.client_name)}
          <div class="grow" style="min-width:0">
            <div class="mini-list__title">${escapeHtml(item.client_name)}</div>
            <div class="mini-list__meta">Номер ${escapeHtml(item.room_number)} · ${escapeHtml(item.category_title)} · выезд ${dateShort(item.check_out)}</div>
          </div>
          <div class="mini-list__amount">${escapeHtml(money(item.total))}</div>
        </div>`).join("")}</div>`
    : emptyState({
        iconName: "door",
        title: "Выездов нет",
        text: "В ближайшие семь дней гости не выезжают.",
      });

  const recentMarkup = recent.length
    ? `<div class="mini-list">${recent.map((item) => `
        <div class="mini-list__row">
          <div class="grow" style="min-width:0">
            <div class="mini-list__title">№ ${item.id} · ${escapeHtml(item.client_name)}</div>
            <div class="mini-list__meta">${escapeHtml(item.room_number)} · ${dateRu(item.check_in)} — ${dateRu(item.check_out)}</div>
          </div>
          <div class="mini-list__amount">${escapeHtml(money(item.total))}</div>
          ${statusPill(item.status)}
        </div>`).join("")}</div>`
    : emptyState({ iconName: "file", title: "Договоров пока нет" });

  return `
  <div class="page-head">
    <div class="page-head__text">
      <p class="eyebrow">${escapeHtml(weekdayLong(data.today))}, ${escapeHtml(dateLong(data.today))}</p>
      <h1>${greeting()}, ${escapeHtml(first)}</h1>
      <p class="page-sub">Сегодня в гостинице ${kpi.busy_rooms} занятых номеров,
        ${kpi.checkouts_today} выездов и ${kpi.free_rooms} свободных номеров к заселению.</p>
    </div>
    <div class="page-actions">
      ${isManager
        ? `<button class="btn btn--primary" type="button" data-route="checkout">${icon("door")} Оформить выселение</button>
           <button class="btn btn--ghost" type="button" data-route="report">${icon("chart")} Отчёт о доходах</button>`
        : `<button class="btn btn--primary" type="button" data-route="booking">${icon("key")} Заселить гостя</button>
           <button class="btn btn--ghost" type="button" data-route="clients">${icon("users")} Клиенты</button>`}
    </div>
  </div>

  <div class="kpi-grid">
    <div class="kpi">
      <div class="kpi__label"><span class="eyebrow">Свободные номера</span>${icon("bed")}</div>
      <div class="kpi__value">${kpi.free_rooms}<small>из ${kpi.total_rooms}</small></div>
      <div class="kpi__foot"><span class="kpi__dots">${dots}</span></div>
    </div>
    <div class="kpi">
      <div class="kpi__label"><span class="eyebrow">Загрузка</span>${icon("chart")}</div>
      <div class="hstack" style="justify-content:space-between;align-items:flex-end">
        <div class="kpi__value">${kpi.occupancy}<small>%</small></div>
        <div class="donut donut--sm" style="--value:${kpi.occupancy}" aria-hidden="true"></div>
      </div>
      <div class="kpi__foot">${kpi.busy_rooms} из ${kpi.total_rooms} номеров занято</div>
    </div>
    <div class="kpi">
      <div class="kpi__label"><span class="eyebrow">Выручка за месяц</span>${icon("ruble")}</div>
      <div class="kpi__value" style="font-size:30px">${escapeHtml(money(kpi.month_revenue))}</div>
      <div class="kpi__foot">${deltaMarkup(kpi.month_revenue, previous.total)}</div>
    </div>
    <div class="kpi">
      <div class="kpi__label"><span class="eyebrow">Выселения сегодня</span>${icon("door")}</div>
      <div class="kpi__value">${kpi.checkouts_today}</div>
      <div class="kpi__foot">
        ${isManager
          ? `<button class="link" type="button" data-route="checkout" style="background:none;border:0;border-bottom:1px solid rgba(169,131,76,.45);padding:0;cursor:pointer">Открыть список</button>`
          : "Оформляет управляющий"}
      </div>
    </div>
  </div>

  <div class="layout-2">
    <div class="card">
      <div class="card__head">
        <div>
          <p class="eyebrow">Финансы</p>
          <h2>Доход по месяцам</h2>
        </div>
        <div style="text-align:right">
          <p class="eyebrow" style="margin-bottom:2px">за полгода</p>
          <div class="serif" style="font-size:22px">${escapeHtml(money(seriesTotal))}</div>
        </div>
      </div>
      <div class="chart">
        <div class="bars">${bars}</div>
        <div class="bar-labels">${barLabels}</div>
      </div>
    </div>

    <div class="card">
      <div class="card__head">
        <div>
          <p class="eyebrow">Номерной фонд</p>
          <h2>Категории</h2>
        </div>
        <span class="pill pill--plain">${kpi.total_rooms} номеров</span>
      </div>
      <div class="card__body">
        <div class="category-list">${categoryRows}</div>
      </div>
    </div>
  </div>

  <div class="layout-2 layout-2--even" style="margin-top:18px">
    <div class="card">
      <div class="card__head" style="align-items:center">
        <div>
          <p class="eyebrow">Ближайшие семь дней</p>
          <h2>Выезды гостей</h2>
        </div>
        ${isManager ? `<button class="btn btn--quiet btn--sm" type="button" data-route="checkout">Все ${icon("arrowRight")}</button>` : ""}
      </div>
      <div style="margin-top:12px">${upcomingMarkup}</div>
    </div>

    <div class="card">
      <div class="card__head" style="align-items:center">
        <div>
          <p class="eyebrow">Журнал</p>
          <h2>Последние договоры</h2>
        </div>
        <button class="btn btn--quiet btn--sm" type="button" data-route="contracts">Все ${icon("arrowRight")}</button>
      </div>
      <div style="margin-top:12px">${recentMarkup}</div>
    </div>
  </div>`;
}

export async function render(root, ctx) {
  root.innerHTML = skeletonPage();
  try {
    const data = await api.get("/api/dashboard");
    ctx.setBadge("checkout", data.kpi.checkouts_today);
    root.innerHTML = view(data, ctx);
  } catch (error) {
    if (error.status === 401) return;
    root.innerHTML = errorState(error.message);
    root.querySelector("[data-retry]")?.addEventListener("click", () => render(root, ctx));
    toast(error.message, { type: "error" });
  }
}
