/* Заселение: выбор гостя и свободного номера, расчёт и договор. */

import { api } from "../api.js";
import {
  addDays, avatar, bonusBadge, bonusMeta, closeDrawer, dateRu, emptyState, errorState,
  escapeHtml, icon, money, nightsBetween, number, openDrawer, skeletonPage, todayISO, toast,
} from "../ui.js";

function shortName(fullName) {
  const parts = String(fullName || "").split(/\s+/).filter(Boolean);
  if (parts.length < 2) return fullName;
  return `${parts[0]} ${parts[1][0]}.${parts[2] ? ` ${parts[2][0]}.` : ""}`;
}

const state = {
  clients: [],
  rooms: [],
  clientId: null,
  roomNumber: null,
  checkIn: todayISO(),
  checkOut: addDays(todayISO(), 1),
  roomFilter: "free",
  query: "",
};

function pageMarkup() {
  return `
  <div class="page-head">
    <div class="page-head__text">
      <p class="eyebrow">Новый договор</p>
      <h1>Заселение гостя</h1>
      <p class="page-sub">Выберите гостя и свободный номер — стоимость рассчитается
        автоматически с учётом бонусной карты и срока проживания.</p>
    </div>
    <div class="page-actions">
      <button class="btn btn--ghost" type="button" data-route="contracts">${icon("file")} Все договоры</button>
    </div>
  </div>

  <div class="booking-layout">
    <div class="booking-main">
      <div class="card">
        <div class="step-head">
          <span class="step-num">1</span>
          <h2>Гость</h2>
          <span class="step-hint" id="client-hint">выберите из базы</span>
        </div>
        <div class="client-search">
          <div class="input-group">
            ${icon("search")}
            <input class="input" id="client-search" type="search" autocomplete="off"
                   placeholder="Найти гостя по ФИО или паспорту">
          </div>
        </div>
        <div class="client-list" id="client-list"></div>
      </div>

      <div class="card">
        <div class="step-head">
          <span class="step-num">2</span>
          <h2>Номер</h2>
          <span class="step-hint" id="room-hint"></span>
        </div>
        <div class="room-filter">
          <div class="chips" id="room-filter">
            <button class="chip is-active" type="button" data-room-filter="free">Свободные</button>
            <button class="chip" type="button" data-room-filter="all">Все номера</button>
          </div>
          <span class="tiny muted" id="rooms-summary"></span>
        </div>
        <div class="room-grid" id="room-grid"></div>
      </div>
    </div>

    <aside class="booking-aside">
      <div class="card">
        <div class="card__head">
          <div>
            <p class="eyebrow">Договор</p>
            <h2>Условия</h2>
          </div>
          <span class="pill pill--plain" id="contract-state">черновик</span>
        </div>
        <div class="card__body">
          <div class="form-grid" style="grid-template-columns:1fr;gap:14px">
            <div class="field">
              <label for="check-in">Дата заезда</label>
              <input class="input" id="check-in" type="date" value="${state.checkIn}" min="${todayISO()}">
            </div>
            <div class="field">
              <label for="check-out">Дата выезда</label>
              <input class="input" id="check-out" type="date" value="${state.checkOut}" min="${addDays(state.checkIn, 1)}">
            </div>
          </div>

          <div class="calc" style="margin-top:18px">
            <div class="calc__line"><span>Гость</span><span id="sum-client">—</span></div>
            <div class="calc__line"><span>Номер</span><span id="sum-room">—</span></div>
            <div class="calc__line"><span>Цена за сутки</span><span id="sum-price">—</span></div>
            <div class="calc__line"><span>Суток проживания</span><span id="sum-nights">—</span></div>
            <div class="calc__line"><span>Скидка по карте</span><span id="sum-discount" class="calc__discount">—</span></div>
          </div>

          <div class="calc__total">
            <div>
              <div class="label">К оплате</div>
              <div class="value" id="sum-total">0<small>₽</small></div>
            </div>
            <div class="tiny muted" style="text-align:right;max-width:120px" id="sum-hint">выберите гостя и номер</div>
          </div>

          <div class="calc__note">
            ${icon("shield")} После оформления номер будет отмечен как занятый,
            а договор — активным.
          </div>

          <button class="btn btn--primary btn--block" type="button" id="book-submit" disabled>
            ${icon("key")} Оформить договор
          </button>
        </div>
      </div>
    </aside>
  </div>`;
}

function clientOption(client) {
  const meta = bonusMeta(client.bonus_card);
  const selected = state.clientId === client.id;
  return `<button class="client-option${selected ? " is-selected" : ""}" type="button" data-client="${client.id}">
    ${avatar(client.full_name)}
    <span class="client-option__text">
      <span class="client-option__name">${escapeHtml(client.full_name)}</span>
      <span class="client-option__meta">${meta.discount ? `${meta.title} карта · скидка ${meta.discount}%` : "без бонусной карты"}</span>
    </span>
    <span class="check-mark">${icon("check")}</span>
  </button>`;
}

function roomTile(room) {
  const selected = state.roomNumber === room.number;
  const busy = room.status === "busy";
  return `<button class="room${busy ? " is-busy" : ""}${selected ? " is-selected" : ""}"
      type="button" data-room="${escapeHtml(room.number)}" ${busy ? "disabled" : ""}
      title="${escapeHtml(room.description)}">
    <span class="room__selected">${icon("check")}</span>
    <span class="room__number">${escapeHtml(room.number)}</span>
    <span class="room__cat">${escapeHtml(room.category_title)} · ${room.floor} этаж</span>
    <span class="room__meta">
      <span>${room.capacity} ${room.capacity === 1 ? "место" : "места"}</span>
      <span class="room__price">${escapeHtml(money(room.price))}</span>
    </span>
    ${busy ? '<span class="room__status">занят</span>' : ""}
  </button>`;
}

export async function render(root, ctx) {
  root.innerHTML = skeletonPage();

  try {
    const [clientsData, roomsData] = await Promise.all([
      api.get("/api/clients"),
      api.get("/api/rooms"),
    ]);
    state.clients = clientsData.clients;
    state.rooms = roomsData.rooms;
    state.clientId = null;
    state.roomNumber = null;
    state.checkIn = todayISO();
    state.checkOut = addDays(state.checkIn, 1);
    state.roomFilter = "free";
    state.query = "";
  } catch (error) {
    if (error.status === 401) return;
    root.innerHTML = errorState(error.message);
    root.querySelector("[data-retry]")?.addEventListener("click", () => render(root, ctx));
    return;
  }

  root.innerHTML = pageMarkup();

  const listBox = root.querySelector("#client-list");
  const gridBox = root.querySelector("#room-grid");
  const searchInput = root.querySelector("#client-search");
  const roomHint = root.querySelector("#room-hint");
  const roomsSummary = root.querySelector("#rooms-summary");
  const submit = root.querySelector("#book-submit");
  const checkInInput = root.querySelector("#check-in");
  const checkOutInput = root.querySelector("#check-out");

  function currentClient() {
    return state.clients.find((client) => client.id === state.clientId) || null;
  }

  function currentRoom() {
    return state.rooms.find((room) => room.number === state.roomNumber) || null;
  }

  function renderClients() {
    const query = state.query.toLowerCase();
    const filtered = state.clients.filter((client) =>
      !query || client.full_name.toLowerCase().includes(query)
      || String(client.passport).toLowerCase().includes(query));
    listBox.innerHTML = filtered.length
      ? filtered.map(clientOption).join("")
      : `<div class="tiny muted" style="padding:20px 12px">Гость не найден. Зарегистрируйте его в разделе «Клиенты».</div>`;
    root.querySelector("#client-hint").textContent = currentClient()
      ? shortName(currentClient().full_name)
      : state.clients.length ? `${state.clients.length} гостей в базе` : "база пуста";
  }

  function renderRooms() {
    const free = state.rooms.filter((room) => room.status === "free");
    const list = state.roomFilter === "all" ? state.rooms : free;
    gridBox.innerHTML = list.length
      ? list.map(roomTile).join("")
      : emptyState({ iconName: "bed", title: "Свободных номеров нет", text: "Все номера заняты. Освободите номер в разделе «Выселение»." });
    roomHint.textContent = `${free.length} из ${state.rooms.length} свободно`;
    roomsSummary.textContent = state.roomFilter === "free"
      ? "показаны только свободные номера"
      : "занятые номера отмечены и недоступны";
  }

  function nights() {
    return nightsBetween(state.checkIn, state.checkOut);
  }

  function total() {
    const room = currentRoom();
    const client = currentClient();
    const count = nights();
    if (!room || !client || !count) return 0;
    const discount = bonusMeta(client.bonus_card).discount;
    return Math.round(count * room.price * (1 - discount / 100) * 100) / 100;
  }

  function refreshSummary() {
    const client = currentClient();
    const room = currentRoom();
    const count = nights();
    const discount = client ? bonusMeta(client.bonus_card).discount : 0;

    root.querySelector("#sum-client").textContent = client ? shortName(client.full_name) : "—";
    root.querySelector("#sum-room").textContent = room ? `${room.number} · ${room.category_title}` : "—";
    root.querySelector("#sum-price").textContent = room ? money(room.price) : "—";
    root.querySelector("#sum-nights").textContent = count ? `${count} сут.` : "—";
    root.querySelector("#sum-discount").textContent = client
      ? (discount ? `−${discount}%` : "нет карты")
      : "—";

    const sum = total();
    root.querySelector("#sum-total").innerHTML = `${escapeHtml(money(sum))}`;

    const ready = Boolean(client && room && count && sum > 0);
    submit.disabled = !ready;
    const hint = root.querySelector("#sum-hint");
    if (!client) hint.textContent = "выберите гостя";
    else if (!room) hint.textContent = "выберите номер";
    else if (!count) hint.textContent = "проверьте даты";
    else hint.textContent = `${count} × ${money(room.price)}`;
  }

  function markClientSelection() {
    listBox.querySelectorAll("[data-client]").forEach((option) => {
      option.classList.toggle("is-selected", Number(option.dataset.client) === state.clientId);
    });
    const client = currentClient();
    root.querySelector("#client-hint").textContent = client
      ? shortName(client.full_name)
      : state.clients.length ? `${state.clients.length} гостей в базе` : "база пуста";
  }

  function markRoomSelection() {
    gridBox.querySelectorAll("[data-room]").forEach((tile) => {
      tile.classList.toggle("is-selected", tile.dataset.room === state.roomNumber);
    });
  }

  listBox.addEventListener("click", (event) => {
    const option = event.target.closest("[data-client]");
    if (!option) return;
    state.clientId = Number(option.dataset.client);
    markClientSelection();
    refreshSummary();
  });

  gridBox.addEventListener("click", (event) => {
    const tile = event.target.closest("[data-room]");
    if (!tile || tile.disabled) return;
    state.roomNumber = tile.dataset.room;
    markRoomSelection();
    refreshSummary();
  });

  searchInput.addEventListener("input", () => {
    state.query = searchInput.value.trim();
    renderClients();
  });

  root.querySelectorAll("[data-room-filter]").forEach((chip) => {
    chip.addEventListener("click", () => {
      root.querySelectorAll("[data-room-filter]").forEach((item) => item.classList.remove("is-active"));
      chip.classList.add("is-active");
      state.roomFilter = chip.dataset.roomFilter;
      renderRooms();
    });
  });

  checkInInput.addEventListener("change", () => {
    state.checkIn = checkInInput.value || todayISO();
    if (checkInInput.value < todayISO()) {
      state.checkIn = todayISO();
    }
    checkInInput.value = state.checkIn;
    checkOutInput.min = addDays(state.checkIn, 1);
    if (!state.checkOut || state.checkOut <= state.checkIn) {
      state.checkOut = addDays(state.checkIn, 1);
      checkOutInput.value = state.checkOut;
    }
    refreshSummary();
  });

  checkOutInput.addEventListener("change", () => {
    state.checkOut = checkOutInput.value;
    refreshSummary();
  });

  function openReceipt(contract) {
    const body = `
      <div class="receipt">
        <div class="receipt__icon">${icon("check")}</div>
        <h3>Договор № ${contract.id} оформлен</h3>
        <p class="receipt__sub">Гость заселён, номер ${escapeHtml(contract.room_number)}
          отмечен как занятый.</p>
        <div class="receipt__card">
          <div class="calc__line"><span>Гость</span><span>${escapeHtml(contract.client.full_name)}</span></div>
          <div class="calc__line"><span>Номер</span><span>${escapeHtml(contract.room_number)} · ${escapeHtml(contract.category_title || "")}</span></div>
          <div class="calc__line"><span>Период</span><span>${dateRu(contract.check_in)} — ${dateRu(contract.check_out)}</span></div>
          <div class="calc__line"><span>Суток</span><span>${contract.nights}</span></div>
          <div class="calc__line"><span>Цена за сутки</span><span>${escapeHtml(money(contract.price_per_night))}</span></div>
          <div class="calc__line"><span>Скидка</span><span class="calc__discount">${contract.discount ? `−${contract.discount}%` : "нет"}</span></div>
          <div class="calc__line"><span>Сумма оплаты</span><span class="serif" style="font-size:20px">${escapeHtml(money(contract.total, true))}</span></div>
          <div class="calc__line"><span>Дата договора</span><span>${dateRu(contract.contract_date)}</span></div>
          <div class="calc__line"><span>Статус</span><span>${contract.status === "active" ? "активен" : "закрыт"}</span></div>
        </div>
      </div>`;

    openDrawer({
      eyebrow: "Проведено",
      title: "Договор на проживание",
      body,
      footer: `<button class="btn btn--ghost" type="button" data-again>Заселить ещё</button>
              <button class="btn btn--primary" type="button" data-route="contracts">К договорам</button>`,
      onMount(el) {
        el.querySelector("[data-again]")?.addEventListener("click", () => {
          closeDrawer();
          resetForm();
        });
      },
    });
  }

  function resetForm() {
    state.clientId = null;
    state.roomNumber = null;
    state.checkIn = todayISO();
    state.checkOut = addDays(state.checkIn, 1);
    checkInInput.value = state.checkIn;
    checkOutInput.value = state.checkOut;
    checkOutInput.min = addDays(state.checkIn, 1);
    renderClients();
    refreshSummary();
    reloadRooms();
  }

  async function reloadRooms() {
    try {
      const data = await api.get("/api/rooms");
      state.rooms = data.rooms;
      renderRooms();
    } catch (error) {
      toast(error.message, { type: "error" });
    }
  }

  submit.addEventListener("click", async () => {
    if (submit.disabled) return;
    submit.disabled = true;
    const original = submit.innerHTML;
    submit.innerHTML = "Оформляем договор…";
    try {
      const data = await api.post("/api/contracts", {
        client_id: state.clientId,
        room_number: state.roomNumber,
        check_in: state.checkIn,
        check_out: state.checkOut,
      });
      renderClients();
      await reloadRooms();
      openReceipt(data.contract);
    } catch (error) {
      toast(error.message, { type: "error", title: "Договор не оформлен" });
      await reloadRooms();
      if (error.fields && error.fields.room_number) {
        state.roomNumber = null;
        renderRooms();
      }
    } finally {
      submit.innerHTML = original;
      refreshSummary();
    }
  });

  renderClients();
  renderRooms();
  refreshSummary();
}
