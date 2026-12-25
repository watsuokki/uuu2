/* Точка входа: сессия, оболочка приложения, маршрутизация по ролям. */

import { api, clearToken, onUnauthorized } from "./api.js";
import { avatar, closeDrawer, escapeHtml, icon, toast } from "./ui.js";

import * as ViewLogin from "./views/login.js";
import * as ViewDashboard from "./views/dashboard.js";
import * as ViewClients from "./views/clients.js";
import * as ViewBooking from "./views/booking.js";
import * as ViewContracts from "./views/contracts.js";
import * as ViewCheckout from "./views/checkout.js";
import * as ViewReport from "./views/report.js";
import * as ViewAbout from "./views/about.js";

const state = {
  user: null,
  meta: null,
};

const ROUTES = {
  dashboard: { label: "Обзор", icon: "grid", section: "Работа", roles: ["admin", "manager"], view: ViewDashboard },
  clients: { label: "Клиенты", icon: "users", section: "Работа", roles: ["admin", "manager"], view: ViewClients },
  booking: { label: "Заселение", icon: "key", section: "Работа", roles: ["admin"], view: ViewBooking },
  contracts: { label: "Договоры", icon: "file", section: "Работа", roles: ["admin", "manager"], view: ViewContracts },
  checkout: { label: "Выселение", icon: "door", section: "Сервис", roles: ["manager"], view: ViewCheckout },
  report: { label: "Отчёт о доходах", icon: "chart", section: "Сервис", roles: ["manager"], view: ViewReport },
  about: { label: "О системе", icon: "layers", section: "Справка", roles: ["admin", "manager"], view: ViewAbout },
};

const root = document.getElementById("app");

function allowedRoutes() {
  return Object.entries(ROUTES).filter(([, route]) => route.roles.includes(state.user.role));
}

function navigate(key) {
  if (location.hash === `#/${key}`) renderRoute();
  else location.hash = `#/${key}`;
}

function currentKey() {
  return (location.hash.replace(/^#\/?/, "") || "dashboard").split("?")[0];
}

function setBadge(kind, value) {
  document.querySelectorAll(`[data-badge="${kind}"]`).forEach((el) => {
    el.textContent = value;
    el.hidden = !value;
  });
}

/* ------------------------------------------------------------- оболочка */

function shellMarkup(user) {
  const items = allowedRoutes();
  const sections = [...new Set(items.map(([, route]) => route.section))];
  const nav = sections.map((section) => `
    <p class="sidebar__section">${escapeHtml(section)}</p>
    <div class="nav">
      ${items.filter(([, route]) => route.section === section).map(([key, route]) => `
        <button class="nav__item" type="button" data-route="${key}" data-nav="${key}">
          ${icon(route.icon)}<span>${escapeHtml(route.label)}</span>
          <span class="nav__badge" data-badge="${key}" hidden></span>
        </button>`).join("")}
    </div>`).join("");

  return `
  <div class="shell">
    <aside class="sidebar" id="sidebar">
      <div class="brand">
        <span class="brand__mark">О</span>
        <span class="brand__text">
          <span class="brand__name">Олимп</span>
          <span class="brand__sub">hotel management</span>
        </span>
      </div>
      <nav aria-label="Основная навигация">${nav}</nav>
      <div class="sidebar__foot">
        <div class="user-card">
          ${avatar(user.name)}
          <div class="user-card__text">
            <div class="user-card__name">${escapeHtml(user.name)}</div>
            <div class="user-card__role">${escapeHtml(user.role_title)}</div>
          </div>
          <button class="icon-btn" type="button" data-logout title="Выйти" aria-label="Выйти из системы">
            ${icon("logout")}
          </button>
        </div>
      </div>
    </aside>
    <div class="scrim scrim--nav" id="nav-scrim"></div>
    <main class="main">
      <div class="mobilebar">
        <button class="icon-btn" type="button" data-menu aria-label="Открыть меню">${icon("menu")}</button>
        <div class="brand">
          <span class="brand__mark">О</span>
          <span class="brand__text">
            <span class="brand__name">Олимп</span>
            <span class="brand__sub">hotel management</span>
          </span>
        </div>
        <div class="mobilebar__user">${avatar(user.name, "avatar--sm")}</div>
      </div>
      <section class="page" id="page"></section>
    </main>
  </div>`;
}

function buildContext() {
  return {
    user: state.user,
    meta: state.meta,
    navigate,
    setBadge,
    refresh: () => renderRoute(),
  };
}

function updateNav(key) {
  document.querySelectorAll("[data-nav]").forEach((el) => {
    el.classList.toggle("is-active", el.dataset.nav === key);
    if (el.dataset.nav === key) el.setAttribute("aria-current", "page");
    else el.removeAttribute("aria-current");
  });
}

function renderRoute() {
  if (!state.user) return;
  let key = currentKey();
  let route = ROUTES[key];
  if (!route) {
    navigate("dashboard");
    return;
  }
  if (!route.roles.includes(state.user.role)) {
    const fallback = allowedRoutes()[0]?.[0] || "dashboard";
    navigate(fallback);
    return;
  }
  updateNav(key);
  document.getElementById("sidebar")?.classList.remove("is-open");
  document.getElementById("nav-scrim")?.classList.remove("is-visible");

  const page = document.getElementById("page");
  if (!page) return;
  page.innerHTML = "";
  page.classList.remove("fade-in");
  void page.offsetWidth;
  page.classList.add("fade-in");
  window.scrollTo(0, 0);
  route.view.render(page, buildContext());
}

function enterApp(user) {
  state.user = user;
  api
    .get("/api/meta")
    .then((meta) => {
      state.meta = meta;
      root.innerHTML = shellMarkup(user);
      bindShell();
      renderRoute();
    })
    .catch((error) => {
      toast(error.message || "Не удалось загрузить данные системы.", { type: "error" });
      showLogin();
    });
}

function showLogin(errorMessage = "") {
  state.user = null;
  state.meta = null;
  clearToken();
  closeDrawer(true);
  root.innerHTML = "";
  ViewLogin.render(root, {
    initialError: errorMessage,
    onSuccess: (user) => enterApp(user),
  });
}

let shellBound = false;

function bindShell() {
  if (shellBound) return;
  shellBound = true;
  document.addEventListener("click", (event) => {
    const nav = event.target.closest("[data-route]");
    if (nav) {
      event.preventDefault();
      closeDrawer();
      navigate(nav.dataset.route);
      return;
    }
    if (event.target.closest("[data-logout]")) {
      api.post("/api/logout").finally(() => {
        clearToken();
        showLogin("");
        history.replaceState(null, "", location.pathname);
        toast("Вы вышли из системы.", { title: "До встречи" });
      });
      return;
    }
    if (event.target.closest("[data-menu]")) {
      document.getElementById("sidebar")?.classList.add("is-open");
      document.getElementById("nav-scrim")?.classList.add("is-visible");
      return;
    }
    if (event.target.closest("#nav-scrim")) {
      document.getElementById("sidebar")?.classList.remove("is-open");
      document.getElementById("nav-scrim")?.classList.remove("is-visible");
    }
  });

  window.addEventListener("hashchange", renderRoute);
}

onUnauthorized(() => {
  if (!state.user) return;
  clearToken();
  toast("Сессия истекла — войдите снова.", { type: "error" });
  showLogin();
});

window.addEventListener("keydown", (event) => {
  if (event.key === "Escape") {
    document.getElementById("sidebar")?.classList.remove("is-open");
    document.getElementById("nav-scrim")?.classList.remove("is-visible");
  }
});

async function boot() {
  try {
    const session = await api.get("/api/session");
    if (session && session.user) enterApp(session.user);
    else showLogin();
  } catch (error) {
    showLogin(error.message);
  }
}

boot();
