/* Договоры: журнал проживания, карточка договора, выселение. */

import { api } from "../api.js";
import {
  avatar, bonusBadge, closeDrawer, confirmDialog, dateRu, emptyState, errorState,
  escapeHtml, icon, money, openDrawer, skeletonPage, statusPill, toast,
} from "../ui.js";

const state = { status: "", query: "" };

function pageMarkup(ctx) {
  const isAdmin = ctx.user.role === "admin";
  return `
  <div class="page-head">
    <div class="page-head__text">
      <p class="eyebrow">Журнал проживания</p>
      <h1>Договоры</h1>
      <p class="page-sub">Все договоры на проживание: активные размещения и закрытые
        после выселения гостей.</p>
    </div>
    ${isAdmin ? `<div class="page-actions">
      <button class="btn btn--primary" type="button" data-route="booking">${icon("key")} Заселить гостя</button>
    </div>` : ""}
  </div>

  <div class="card">
    <div class="toolbar">
      <div class="chips" id="status-filter">
        <button class="chip is-active" type="button" data-status="">Все</button>
        <button class="chip" type="button" data-status="active">Активные</button>
        <button class="chip" type="button" data-status="closed">Закрытые</button>
      </div>
      <div class="toolbar__meta" id="contracts-count">—</div>
    </div>
    <div class="toolbar" style="padding-top:12px;padding-bottom:12px">
      <div class="input-group">
        ${icon("search")}
        <input class="input" id="contract-search" type="search" autocomplete="off"
               placeholder="Номер договора, гость или номер">
      </div>
    </div>
    <div id="contracts-list"></div>
  </div>`;
}

function tableMarkup(contracts) {
  if (!contracts.length) {
    return emptyState({
      iconName: "file",
      title: "Договоров нет",
      text: "Измените фильтр или оформите новое заселение.",
    });
  }
  return `<div class="table-wrap">
    <table class="table" style="min-width:980px">
      <thead>
        <tr>
          <th>Договор</th>
          <th>Гость</th>
          <th>Номер</th>
          <th>Проживание</th>
          <th class="center">Скидка</th>
          <th class="num">Сумма</th>
          <th>Статус</th>
        </tr>
      </thead>
      <tbody>
        ${contracts.map((item) => `
          <tr class="is-clickable" data-contract-id="${item.id}">
            <td>
              <span class="table__strong">№ ${item.id}</span>
              <span class="table__sub">от ${dateRu(item.contract_date)}</span>
            </td>
            <td>
              <div class="identity">
                ${avatar(item.client_name, "avatar--sm")}
                <div class="identity__text">
                  <div class="identity__name">${escapeHtml(item.client_name)}</div>
                  <div class="identity__meta">${bonusBadge(item.bonus_card, { withIcon: false })}</div>
                </div>
              </div>
            </td>
            <td>
              <span class="table__strong">${escapeHtml(item.room_number)}</span>
              <span class="table__sub">${escapeHtml(item.category_title)}</span>
            </td>
            <td>
              <span class="nowrap">${dateRu(item.check_in)} — ${dateRu(item.check_out)}</span>
              <span class="table__sub">${item.nights} сут.</span>
            </td>
            <td class="center">${item.discount ? `−${item.discount}%` : "—"}</td>
            <td class="num table__strong">${escapeHtml(money(item.total))}</td>
            <td>${statusPill(item.status)}</td>
          </tr>`).join("")}
      </tbody>
    </table>
  </div>`;
}

function openContractDrawer(item, ctx, onChanged) {
  const base = item.price_per_night * item.nights;
  const isManager = ctx.user.role === "manager";
  const canCheckout = isManager && item.status === "active";

  const body = `
    <div class="hstack" style="justify-content:space-between;margin-bottom:18px">
      <div class="hstack" style="gap:12px">
        ${avatar(item.client_name, "avatar--lg")}
        <div>
          <div class="serif" style="font-size:23px">${escapeHtml(item.client_name)}</div>
          <div class="hstack" style="gap:8px;margin-top:4px">
            ${bonusBadge(item.bonus_card)}
            <span class="tiny muted">гость № ${item.client_id}</span>
          </div>
        </div>
      </div>
      ${statusPill(item.status)}
    </div>

    <div class="receipt__card">
      <div class="calc__line"><span>Номер</span><span>${escapeHtml(item.room_number)} · ${escapeHtml(item.category_title)}</span></div>
      <div class="calc__line"><span>Описание номера</span><span style="max-width:230px;text-align:right;font-weight:500;color:var(--muted)">${escapeHtml(item.room_description)}</span></div>
      <div class="calc__line"><span>Заезд</span><span>${dateRu(item.check_in)}</span></div>
      <div class="calc__line"><span>Выезд</span><span>${dateRu(item.check_out)}</span></div>
      <div class="calc__line"><span>Суток проживания</span><span>${item.nights}</span></div>
    </div>

    <p class="eyebrow" style="margin:24px 0 10px">Оплата</p>
    <div class="receipt__card">
      <div class="calc__line"><span>Цена за сутки</span><span>${escapeHtml(money(item.price_per_night))}</span></div>
      <div class="calc__line"><span>Без скидки</span><span>${escapeHtml(money(base, true))}</span></div>
      <div class="calc__line"><span>Скидка по карте</span><span class="calc__discount">${item.discount ? `−${item.discount}%` : "нет"}</span></div>
      <div class="calc__line"><span>Сумма оплаты</span><span class="serif" style="font-size:21px">${escapeHtml(money(item.total, true))}</span></div>
    </div>

    <p class="eyebrow" style="margin:24px 0 10px">Оформление</p>
    <div class="receipt__card">
      <div class="calc__line"><span>Дата договора</span><span>${dateRu(item.contract_date)}</span></div>
      <div class="calc__line"><span>Выселение</span><span>${item.closed_at ? escapeHtml(String(item.closed_at).slice(0, 16)) : "не оформлено"}</span></div>
    </div>`;

  openDrawer({
    eyebrow: "Договор на проживание",
    title: `№ ${item.id}`,
    body,
    footer: `
      <button class="btn btn--ghost" type="button" data-drawer-close>Закрыть</button>
      ${canCheckout ? `<button class="btn btn--danger" type="button" data-checkout>
        ${icon("door")} Выселить гостя</button>` : ""}`,
    onMount(el) {
      el.querySelector("[data-checkout]")?.addEventListener("click", async () => {
        const confirmed = await confirmDialog({
          title: "Выселить гостя?",
          text: `Договор № ${item.id} будет закрыт, номер ${escapeHtml(item.room_number)} освободится и станет доступен для заселения.`,
          confirmLabel: "Выселить",
          cancelLabel: "Остаётся",
          iconName: "door",
        });
        if (!confirmed) return;
        try {
          const data = await api.post("/api/checkout", { contract_id: item.id });
          closeDrawer();
          toast(`Номер ${data.contract.room_number} свободен.`, {
            title: "Гость выселен",
          });
          onChanged?.();
        } catch (error) {
          toast(error.message, { type: "error" });
        }
      });
    },
  });
}

export async function render(root, ctx) {
  state.status = "";
  state.query = "";
  root.innerHTML = pageMarkup(ctx);
  const list = root.querySelector("#contracts-list");
  const count = root.querySelector("#contracts-count");
  const search = root.querySelector("#contract-search");
  const filters = root.querySelector("#status-filter");

  let contracts = [];
  let sequence = 0;

  async function load() {
    const current = ++sequence;
    list.innerHTML = `<div style="padding:22px"><div class="skeleton" style="height:44px"></div></div>`;
    try {
      const data = await api.get("/api/contracts");
      if (current !== sequence) return;
      contracts = data.contracts;
      apply();
    } catch (error) {
      if (current !== sequence) return;
      list.innerHTML = errorState(error.message);
      list.querySelector("[data-retry]")?.addEventListener("click", load);
    }
  }

  function apply() {
    const query = state.query.toLowerCase();
    const filtered = contracts.filter((item) => {
      const byStatus = !state.status || item.status === state.status;
      const byQuery = !query
        || String(item.id).includes(query)
        || item.client_name.toLowerCase().includes(query)
        || String(item.room_number).toLowerCase().includes(query);
      return byStatus && byQuery;
    });
    const total = filtered.reduce((sum, item) => sum + item.total, 0);
    count.textContent = `${filtered.length} из ${contracts.length} · ${money(total)}`;
    list.innerHTML = tableMarkup(filtered);
    list.querySelectorAll("[data-contract-id]").forEach((row) => {
      row.addEventListener("click", () => {
        const item = contracts.find((entry) => String(entry.id) === row.dataset.contractId);
        if (item) openContractDrawer(item, ctx, load);
      });
    });
  }

  search.addEventListener("input", () => {
    state.query = search.value.trim();
    apply();
  });

  filters.addEventListener("click", (event) => {
    const chip = event.target.closest("[data-status]");
    if (!chip) return;
    filters.querySelectorAll(".chip").forEach((item) => item.classList.remove("is-active"));
    chip.classList.add("is-active");
    state.status = chip.dataset.status;
    apply();
  });

  await load();
}
