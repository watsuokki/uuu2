/* Выселение: гости с датой выезда на выбранный день. */

import { api } from "../api.js";
import {
  addDays, avatar, bonusBadge, confirmDialog, dateLong, dateRu, emptyState, errorState,
  escapeHtml, icon, money, pluralRu, skeletonPage, statusPill, toast, todayISO,
} from "../ui.js";

function pageMarkup() {
  return `
  <div class="page-head">
    <div class="page-head__text">
      <p class="eyebrow">Служба приёма</p>
      <h1>Выселение гостей</h1>
      <p class="page-sub">Отметьте выселение — договор закроется, а номер освободится
        для следующего заселения.</p>
    </div>
  </div>

  <div class="card">
    <div class="toolbar">
      <div class="date-nav">
        <button class="btn btn--icon btn--ghost" type="button" data-day="-1" aria-label="Предыдущий день">
          ${icon("arrowLeft")}
        </button>
        <input class="input" type="date" id="checkout-date" value="${todayISO()}" aria-label="Дата выселения">
        <button class="btn btn--icon btn--ghost" type="button" data-day="1" aria-label="Следующий день">
          ${icon("arrowRight")}
        </button>
        <button class="btn btn--ghost btn--today" type="button" data-today>Сегодня</button>
      </div>
      <div class="toolbar__meta" id="checkout-date-label"></div>
    </div>
    <div class="summary-strip" id="checkout-summary"></div>
    <div id="checkout-list"></div>
  </div>

  <div class="card" style="margin-top:18px">
    <div class="card__head">
      <div>
        <p class="eyebrow">Расписание</p>
        <h2>Далее по плану</h2>
      </div>
      <span class="pill pill--plain" id="schedule-count">—</span>
    </div>
    <div id="schedule" style="margin-top:12px"></div>
  </div>`;
}

function summaryMarkup(data) {
  return `
    <div class="summary-strip__item">
      <p class="eyebrow">К выселению</p>
      <div class="summary-strip__value">${data.count}<small>${pluralRu(data.count, "гость", "гостя", "гостей")}</small></div>
    </div>
    <div class="summary-strip__item">
      <p class="eyebrow">Сумма по договорам</p>
      <div class="summary-strip__value">${escapeHtml(money(data.total))}</div>
    </div>
    <div class="summary-strip__item">
      <p class="eyebrow">Дата выезда</p>
      <div class="summary-strip__value" style="font-size:20px">${dateLong(data.date)}</div>
    </div>`;
}

function listMarkup(data, date) {
  if (!data.contracts.length) {
    return emptyState({
      iconName: "door",
      title: `На ${dateRu(date)} выселений нет`,
      text: "Выберите другую дату или проверьте расписание ближайших выездов ниже.",
    });
  }

  return `<div class="checkout-list">${data.contracts.map((item) => `
    <div class="checkout-row" data-row="${item.id}">
      ${avatar(item.client_name, "avatar--lg")}
      <div class="checkout-row__main">
        <div class="checkout-row__name">
          ${escapeHtml(item.client_name)}
          ${bonusBadge(item.bonus_card, { withIcon: false })}
        </div>
        <div class="checkout-row__facts">
          <span>Номер <b>${escapeHtml(item.room_number)}</b> · ${escapeHtml(item.category_title)}</span>
          <span>Заезд <b>${dateRu(item.check_in)}</b> → выезд <b>${dateRu(item.check_out)}</b></span>
          <span><b>${item.nights} сут.</b> · договор № ${item.id}</span>
        </div>
      </div>
      <div class="checkout-row__sum">
        <div class="amount">${escapeHtml(money(item.total))}</div>
        <div class="meta">${item.discount ? `скидка ${item.discount}%` : "без скидки"}</div>
      </div>
      <button class="btn btn--gold btn--sm" type="button" data-checkout="${item.id}">
        ${icon("door")} Выселить
      </button>
    </div>`).join("")}</div>`;
}

function scheduleMarkup(contracts, date) {
  const upcoming = contracts
    .filter((item) => item.check_out > date && item.status === "active")
    .sort((a, b) => a.check_out.localeCompare(b.check_out) || a.id - b.id)
    .slice(0, 6);

  if (!upcoming.length) {
    return `<div class="empty" style="padding:34px 24px">
      <div class="empty__icon">${icon("clock")}</div>
      <h3>Расписание свободно</h3>
      <p>После выбранной даты активных выездов нет.</p>
    </div>`;
  }

  return `<div class="mini-list">${upcoming.map((item) => `
    <div class="mini-list__row">
      <div class="grow" style="min-width:0">
        <div class="mini-list__title">${escapeHtml(item.client_name)}</div>
        <div class="mini-list__meta">Номер ${escapeHtml(item.room_number)} · ${escapeHtml(item.category_title)}</div>
      </div>
      <div class="tiny muted nowrap">${dateRu(item.check_out)}</div>
      <div class="mini-list__amount">${escapeHtml(money(item.total))}</div>
      ${statusPill(item.status)}
    </div>`).join("")}</div>`;
}

export async function render(root, ctx) {
  root.innerHTML = skeletonPage();
  let date = todayISO();
  let data = { contracts: [], count: 0, total: 0, date };
  let activeContracts = [];
  let busy = false;

  root.innerHTML = pageMarkup();
  const listBox = root.querySelector("#checkout-list");
  const summaryBox = root.querySelector("#checkout-summary");
  const dateInput = root.querySelector("#checkout-date");
  const dateLabel = root.querySelector("#checkout-date-label");
  const scheduleBox = root.querySelector("#schedule");
  const scheduleCount = root.querySelector("#schedule-count");

  async function loadAll() {
    listBox.innerHTML = `<div style="padding:22px"><div class="skeleton" style="height:52px"></div></div>`;
    scheduleBox.innerHTML = `<div style="padding:16px"><div class="skeleton" style="height:40px"></div></div>`;
    try {
      const [checkoutData, contractsData] = await Promise.all([
        api.get(`/api/checkout?date=${date}`),
        api.get("/api/contracts?status=active"),
      ]);
      data = checkoutData;
      activeContracts = contractsData.contracts;
      renderAll();
    } catch (error) {
      if (error.status === 401) return;
      listBox.innerHTML = errorState(error.message);
      listBox.querySelector("[data-retry]")?.addEventListener("click", loadAll);
      scheduleBox.innerHTML = "";
    }
  }

  function renderAll() {
    dateInput.value = date;
    dateLabel.textContent = `${dateLong(date)} · ${data.count} ${pluralRu(data.count, "договор", "договора", "договоров")}`;
    summaryBox.innerHTML = summaryMarkup(data);
    listBox.innerHTML = listMarkup(data, date);
    scheduleBox.innerHTML = scheduleMarkup(activeContracts, date);
    const upcoming = activeContracts.filter((item) => item.check_out > date).length;
    scheduleCount.textContent = `${upcoming} впереди`;

    listBox.querySelectorAll("[data-checkout]").forEach((button) => {
      button.addEventListener("click", () => checkout(Number(button.dataset.checkout)));
    });
  }

  async function checkout(contractId) {
    const item = data.contracts.find((entry) => entry.id === contractId);
    if (!item || busy) return;
    const confirmed = await confirmDialog({
      title: "Выселить гостя?",
      text: `Договор № ${item.id} будет закрыт, номер ${escapeHtml(item.room_number)} освободится. Гость: ${escapeHtml(item.client_name)}.`,
      confirmLabel: "Выселить",
      cancelLabel: "Отмена",
      iconName: "door",
    });
    if (!confirmed) return;

    busy = true;
    try {
      const result = await api.post("/api/checkout", { contract_id: contractId });
      toast(`Номер ${result.contract.room_number} освобождён и готов к заселению.`, {
        title: "Выселение оформлено",
      });
      const row = listBox.querySelector(`[data-row="${contractId}"]`);
      row?.animate(
        [{ opacity: 1, transform: "translateY(0)" }, { opacity: 0, transform: "translateY(-4px)" }],
        { duration: 220, easing: "ease-out" },
      );
      await loadAll();
      ctx.setBadge("checkout", data.count);
    } catch (error) {
      toast(error.message, { type: "error" });
    } finally {
      busy = false;
    }
  }

  async function go(newDate) {
    date = newDate;
    dateInput.value = date;
    await loadAll();
  }

  dateInput.addEventListener("change", () => {
    if (dateInput.value) go(dateInput.value);
  });

  root.querySelectorAll("[data-day]").forEach((button) => {
    button.addEventListener("click", () => go(addDays(date, Number(button.dataset.day))));
  });

  root.querySelector("[data-today]")?.addEventListener("click", () => go(todayISO()));

  await loadAll();
}
