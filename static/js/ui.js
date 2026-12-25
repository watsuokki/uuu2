/* UI-кит: иконки, форматирование, тосты, панель, подтверждения. */

export const ICONS = {
  grid: '<rect x="3" y="3" width="7.5" height="7.5" rx="2"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="2"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="2"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="2"/>',
  users: '<path d="M15 20v-1.5a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4V20"/><circle cx="8.5" cy="7" r="3.2"/><path d="M16.5 4.2a3.2 3.2 0 0 1 0 6.1"/><path d="M22 20v-1.6a4 4 0 0 0-3-3.8"/>',
  key: '<circle cx="7.5" cy="15.5" r="3.5"/><path d="M10 13 20 3"/><path d="m15.5 7.5 2.5 2.5"/><path d="m18 5 2 2"/>',
  file: '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h4"/>',
  logout: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
  chart: '<path d="M3 3v18h18"/><path d="M7 16v-4"/><path d="M12 16V8"/><path d="M17 16v-7"/>',
  layers: '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/><path d="m3 17.5 9 5 9-5"/>',
  search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/>',
  plus: '<path d="M12 5v14M5 12h14"/>',
  x: '<path d="M6 6l12 12M18 6 6 18"/>',
  check: '<path d="m4 12.5 5 5L20 6.5"/>',
  alert: '<circle cx="12" cy="12" r="9"/><path d="M12 8v4.7"/><circle cx="12" cy="16.4" r=".8" fill="currentColor" stroke="none"/>',
  calendar: '<rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M8 3v4M16 3v4M3 10h18"/>',
  download: '<path d="M12 3v11"/><path d="m7.5 10.5 4.5 4.5 4.5-4.5"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>',
  user: '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
  lock: '<rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
  eye: '<path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12Z"/><circle cx="12" cy="12" r="2.7"/>',
  eyeOff: '<path d="M3 3l18 18"/><path d="M10.6 6.1C11.1 6 11.5 6 12 6c6.4 0 10 6 10 6a17 17 0 0 1-3.2 3.8"/><path d="M6.2 7.7A17.6 17.6 0 0 0 2 12s3.6 6 10 6a9.7 9.7 0 0 0 4-.8"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
  menu: '<path d="M4 7h16M4 12h16M4 17h16"/>',
  bed: '<path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/>',
  arrowLeft: '<path d="M19 12H5"/><path d="m11 18-6-6 6-6"/>',
  arrowRight: '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
  chevronDown: '<path d="m6 9 6 6 6-6"/>',
  chevronRight: '<path d="m9 6 6 6-6 6"/>',
  card: '<rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19"/>',
  door: '<path d="M4 21h16"/><path d="M6 21V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v17"/><circle cx="14.5" cy="12" r="1" fill="currentColor" stroke="none"/>',
  sparkles: '<path d="m12 3 1.7 4.6L18.5 9.3l-4.8 1.7L12 15.7l-1.7-4.7L5.5 9.3l4.8-1.7Z"/><path d="M18.5 15.2 19.4 17.6l2.4.9-2.4.9-.9 2.4-.9-2.4-2.4-.9 2.4-.9Z"/>',
  refresh: '<path d="M21 12a9 9 0 1 1-2.7-6.4"/><path d="M21 3v6h-6"/>',
  printer: '<path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 17h12v4H6z"/>',
  info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5"/><circle cx="12" cy="7.7" r=".8" fill="currentColor" stroke="none"/>',
  shield: '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6Z"/><path d="m9 12 2 2 4-4"/>',
  clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
  ruble: '<path d="M8 20V4h4.5a4.5 4.5 0 0 1 0 9H7"/><path d="M6 16h10"/>',
  percent: '<path d="m19 5-14 14"/><circle cx="7.5" cy="7.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/>',
  arrowUpRight: '<path d="M7 17 17 7"/><path d="M8 7h9v9"/>',
  filter: '<path d="M4 5h16l-6.2 7.4V20l-3.6-2v-5.6Z"/>',
};

export function icon(name, cls = "") {
  const body = ICONS[name] || "";
  return `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
    stroke-linecap="round" stroke-linejoin="round" class="${cls}" aria-hidden="true">${body}</svg>`;
}

/* ------------------------------------------------------------ формат */

export function escapeHtml(value) {
  return String(value ?? "").replace(/[&<>"']/g, (char) => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
  }[char]));
}

const moneyFormatter = new Intl.NumberFormat("ru-RU", {
  style: "currency",
  currency: "RUB",
  minimumFractionDigits: 0,
  maximumFractionDigits: 0,
});

const moneyFormatterExact = new Intl.NumberFormat("ru-RU", {
  style: "currency",
  currency: "RUB",
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
});

export function money(value, exact = false) {
  const number = Number(value) || 0;
  return (exact ? moneyFormatterExact : moneyFormatter).format(number);
}

export function number(value) {
  return new Intl.NumberFormat("ru-RU").format(Number(value) || 0);
}

export function percent(value, digits = 0) {
  return `${Number(value).toFixed(digits).replace(".", ",")}%`;
}

const MONTHS_GEN = ["января", "февраля", "марта", "апреля", "мая", "июня",
  "июля", "августа", "сентября", "октября", "ноября", "декабря"];
const MONTHS_SHORT = ["янв", "фев", "мар", "апр", "май", "июн",
  "июл", "авг", "сен", "окт", "ноя", "дек"];
const WEEKDAYS = ["воскресенье", "понедельник", "вторник", "среда", "четверг",
  "пятница", "суббота"];

export function parseISO(value) {
  if (!value) return null;
  const [year, month, day] = String(value).slice(0, 10).split("-").map(Number);
  if (!year || !month || !day) return null;
  return new Date(year, month - 1, day);
}

export function todayISO() {
  return toISO(new Date());
}

export function toISO(dateObj) {
  const year = dateObj.getFullYear();
  const month = String(dateObj.getMonth() + 1).padStart(2, "0");
  const day = String(dateObj.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

export function addDays(iso, days) {
  const dateObj = parseISO(iso) || new Date();
  dateObj.setDate(dateObj.getDate() + days);
  return toISO(dateObj);
}

export function dateRu(iso) {
  const dateObj = parseISO(iso);
  if (!dateObj) return "—";
  return `${String(dateObj.getDate()).padStart(2, "0")}.${String(dateObj.getMonth() + 1).padStart(2, "0")}.${dateObj.getFullYear()}`;
}

export function dateShort(iso) {
  const dateObj = parseISO(iso);
  if (!dateObj) return "—";
  return `${dateObj.getDate()} ${MONTHS_SHORT[dateObj.getMonth()]}`;
}

export function dateLong(iso) {
  const dateObj = parseISO(iso);
  if (!dateObj) return "—";
  return `${dateObj.getDate()} ${MONTHS_GEN[dateObj.getMonth()]} ${dateObj.getFullYear()}`;
}

export function weekdayLong(iso) {
  const dateObj = parseISO(iso);
  if (!dateObj) return "";
  const name = WEEKDAYS[dateObj.getDay()];
  return name.charAt(0).toUpperCase() + name.slice(1);
}

export function monthShort(iso) {
  const dateObj = parseISO(iso);
  return dateObj ? MONTHS_SHORT[dateObj.getMonth()] : "";
}

export function nightsBetween(from, to) {
  const start = parseISO(from);
  const end = parseISO(to);
  if (!start || !end) return 0;
  const diff = Math.round((end - start) / 86_400_000);
  return diff > 0 ? diff : 0;
}

export function pluralRu(count, one, few, many) {
  const n = Math.abs(count) % 100;
  const n1 = n % 10;
  if (n > 10 && n < 20) return many;
  if (n1 > 1 && n1 < 5) return few;
  if (n1 === 1) return one;
  return many;
}

export function initials(fullName) {
  const parts = String(fullName || "").trim().split(/\s+/).filter(Boolean);
  return `${(parts[0] || "")[0] || "?"}${(parts[1] || "")[0] || ""}`.toUpperCase();
}

export function avatar(fullName, cls = "") {
  return `<span class="avatar ${cls}">${escapeHtml(initials(fullName))}</span>`;
}

export const BONUS = {
  none: { title: "Отсутствует", discount: 0, cls: "none" },
  standard: { title: "Обычная", discount: 1, cls: "standard" },
  gold: { title: "Золотая", discount: 3, cls: "gold" },
  platinum: { title: "Платиновая", discount: 5, cls: "platinum" },
};

export function bonusMeta(code) {
  return BONUS[code] || BONUS.none;
}

export function bonusBadge(code, { withIcon = true } = {}) {
  const meta = bonusMeta(code);
  if (!meta.discount) {
    return `<span class="bonus bonus--none" title="Бонусная карта отсутствует">${withIcon ? icon("card") : ""}нет карты</span>`;
  }
  return `<span class="bonus bonus--${meta.cls}" title="${escapeHtml(meta.title)} карта">
    ${withIcon ? icon("card") : ""}${escapeHtml(meta.title)}
    <span class="bonus__discount">−${meta.discount}%</span></span>`;
}

export function statusPill(status) {
  if (status === "free") return '<span class="pill pill--free">Свободен</span>';
  if (status === "busy") return '<span class="pill pill--busy">Занят</span>';
  if (status === "active") return '<span class="pill pill--active">Активен</span>';
  if (status === "closed") return '<span class="pill pill--closed">Закрыт</span>';
  return `<span class="pill pill--plain">${escapeHtml(status)}</span>`;
}

export function nightsLabel(n) {
  return `${n} сут.`;
}

/* ------------------------------------------------------------ тосты */

export function toast(message, { title = "", type = "success", duration = 4600 } = {}) {
  const root = document.getElementById("toast-root");
  if (!root) return;
  const el = document.createElement("div");
  el.className = `toast ${type === "error" ? "toast--error" : ""}`;
  el.setAttribute("role", "status");
  el.innerHTML = `<span class="toast__icon">${icon(type === "error" ? "alert" : "check")}</span>
    <span class="toast__text">${title ? `<b>${escapeHtml(title)}</b>` : ""}${escapeHtml(message)}</span>`;
  root.append(el);
  const remove = () => {
    el.classList.add("is-leaving");
    setTimeout(() => el.remove(), 320);
  };
  const timer = setTimeout(remove, duration);
  el.addEventListener("click", () => {
    clearTimeout(timer);
    remove();
  });
}

/* -------------------------------------------------- панель (drawer) */

let drawerEl = null;
let drawerScrim = null;
let drawerKeyHandler = null;

export function closeDrawer(immediate = false) {
  if (!drawerEl) return;
  const el = drawerEl;
  const scrim = drawerScrim;
  drawerEl = null;
  drawerScrim = null;
  if (drawerKeyHandler) document.removeEventListener("keydown", drawerKeyHandler);
  drawerKeyHandler = null;
  el.classList.remove("is-open");
  scrim.classList.remove("is-visible");
  document.body.style.overflow = "";
  const cleanup = () => {
    el.remove();
    scrim.remove();
  };
  if (immediate) cleanup();
  else setTimeout(cleanup, 420);
}

export function openDrawer({ eyebrow = "", title, body = "", footer = "", narrow = false, onMount }) {
  closeDrawer(true);
  const layer = document.getElementById("layer-root");
  const scrim = document.createElement("div");
  scrim.className = "scrim";
  const el = document.createElement("aside");
  el.className = `drawer${narrow ? " drawer--narrow" : ""}`;
  el.setAttribute("role", "dialog");
  el.setAttribute("aria-modal", "true");
  el.setAttribute("aria-label", title);
  el.innerHTML = `
    <div class="drawer__head">
      <div class="grow">
        ${eyebrow ? `<p class="eyebrow">${escapeHtml(eyebrow)}</p>` : ""}
        <h2>${escapeHtml(title)}</h2>
      </div>
      <button class="icon-btn" type="button" data-drawer-close aria-label="Закрыть панель">${icon("x")}</button>
    </div>
    <div class="drawer__body">${body}</div>
    ${footer ? `<div class="drawer__foot">${footer}</div>` : ""}`;

  layer.append(scrim, el);
  document.body.style.overflow = "hidden";

  drawerKeyHandler = (event) => {
    if (event.key === "Escape") closeDrawer();
  };
  document.addEventListener("keydown", drawerKeyHandler);
  scrim.addEventListener("click", () => closeDrawer());
  el.addEventListener("click", (event) => {
    if (event.target.closest("[data-drawer-close]")) closeDrawer();
  });

  drawerEl = el;
  drawerScrim = scrim;
  requestAnimationFrame(() => {
    scrim.classList.add("is-visible");
    el.classList.add("is-open");
  });
  if (onMount) onMount(el, { close: closeDrawer });
  setTimeout(() => {
    const focusable = el.querySelector("input:not([type=hidden]), select, textarea, .drawer__foot .btn");
    if (focusable) focusable.focus({ preventScroll: true });
  }, 280);
  return el;
}

/* --------------------------------------------------- подтверждение */

export function confirmDialog({
  title,
  text = "",
  confirmLabel = "Подтвердить",
  cancelLabel = "Отмена",
  tone = "danger",
  iconName = "door",
}) {
  return new Promise((resolve) => {
    const layer = document.getElementById("layer-root");
    const wrap = document.createElement("div");
    wrap.className = "modal";
    wrap.innerHTML = `
      <div class="modal__panel" role="dialog" aria-modal="true" aria-label="${escapeHtml(title)}">
        <div class="modal__icon">${icon(iconName)}</div>
        <h3>${escapeHtml(title)}</h3>
        ${text ? `<p>${text}</p>` : ""}
        <div class="modal__actions">
          <button class="btn btn--ghost" type="button" data-cancel>${escapeHtml(cancelLabel)}</button>
          <button class="btn ${tone === "danger" ? "btn--danger" : "btn--primary"}" type="button" data-confirm>
            ${escapeHtml(confirmLabel)}</button>
        </div>
      </div>`;
    layer.append(wrap);
    document.body.style.overflow = "hidden";
    const finish = (value) => {
      wrap.classList.remove("is-open");
      document.removeEventListener("keydown", onKey);
      document.body.style.overflow = document.querySelector(".drawer") ? "hidden" : "";
      setTimeout(() => wrap.remove(), 260);
      resolve(value);
    };
    const onKey = (event) => {
      if (event.key === "Escape") finish(false);
    };
    document.addEventListener("keydown", onKey);
    wrap.addEventListener("click", (event) => {
      if (event.target === wrap) finish(false);
      if (event.target.closest("[data-cancel]")) finish(false);
      if (event.target.closest("[data-confirm]")) finish(true);
    });
    requestAnimationFrame(() => {
      wrap.classList.add("is-open");
      wrap.querySelector("[data-confirm]")?.focus({ preventScroll: true });
    });
  });
}

/* ------------------------------------------------------ состояния */

export function skeletonPage() {
  return `<div class="sk-page">
    <div class="skeleton" style="height:64px;max-width:420px"></div>
    <div class="sk-row">
      <div class="skeleton sk-kpi"></div><div class="skeleton sk-kpi"></div>
      <div class="skeleton sk-kpi"></div><div class="skeleton sk-kpi"></div>
    </div>
    <div class="skeleton sk-block"></div>
  </div>`;
}

export function emptyState({ iconName = "sparkles", title, text = "", action = "" }) {
  return `<div class="empty">
    <div class="empty__icon">${icon(iconName)}</div>
    <h3>${escapeHtml(title)}</h3>
    ${text ? `<p>${escapeHtml(text)}</p>` : ""}
    ${action}
  </div>`;
}

export function errorState(message, retryLabel = "Повторить") {
  return `<div class="card">${emptyState({
    iconName: "alert",
    title: "Не удалось загрузить данные",
    text: message,
    action: `<button class="btn btn--ghost" type="button" data-retry>${icon("refresh")}${escapeHtml(retryLabel)}</button>`,
  })}</div>`;
}

export function debounce(fn, delay = 260) {
  let timer = null;
  return (...args) => {
    clearTimeout(timer);
    timer = setTimeout(() => fn(...args), delay);
  };
}
