/* Экран входа. */

import { api, setToken } from "../api.js";
import { escapeHtml, icon } from "../ui.js";

const DEMO = [
  { role: "Администратор", login: "admin", password: "admin", note: "клиенты, заселение, договоры" },
  { role: "Управляющий", login: "manager", password: "manager", note: "выселение, отчёт о доходах" },
];

export function render(root, { onSuccess, initialError = "" }) {
  root.innerHTML = `
  <div class="auth">
    <aside class="auth-visual">
      <svg class="auth-ornament" viewBox="0 0 640 640" aria-hidden="true" focusable="false">
        <defs>
          <radialGradient id="olimp-sun" cx="50%" cy="50%" r="50%">
            <stop offset="0%" stop-color="#efdcb4" stop-opacity="0.5"/>
            <stop offset="62%" stop-color="#c6a46c" stop-opacity="0.12"/>
            <stop offset="100%" stop-color="#c6a46c" stop-opacity="0"/>
          </radialGradient>
        </defs>
        <circle cx="320" cy="430" r="168" fill="url(#olimp-sun)"/>
        <g fill="none" stroke="#c6a46c" stroke-width="1">
          <circle cx="320" cy="430" r="60" stroke-opacity="0.5"/>
          <circle cx="320" cy="430" r="96" stroke-opacity="0.38"/>
          <circle cx="320" cy="430" r="136" stroke-opacity="0.27"/>
          <circle cx="320" cy="430" r="180" stroke-opacity="0.2"/>
          <circle cx="320" cy="430" r="228" stroke-opacity="0.14"/>
          <circle cx="320" cy="430" r="280" stroke-opacity="0.09"/>
        </g>
        <g stroke="#f6f0e3" stroke-opacity="0.24" stroke-width="1">
          <path d="M320 370V196"/>
          <path d="M260 430H104"/>
          <path d="M380 430H536"/>
        </g>
        <path d="M320 430l16-16-16-16-16 16z" fill="#c6a46c" fill-opacity="0.85"/>
      </svg>
      <div class="brand">
        <span class="brand__mark">О</span>
        <span class="brand__text">
          <span class="brand__name">Олимп</span>
          <span class="brand__sub">hotel management</span>
        </span>
      </div>
      <div class="auth-quote">
        <p class="eyebrow">Сезон 2026</p>
        <h2>Тишина, свет и точность&nbsp;в&nbsp;каждой детали.</h2>
        <p>Единая система гостиничного комплекса: заселение, договоры,
           выселение гостей и отчёт о доходах — в одном спокойном интерфейсе.</p>
      </div>
      <div class="auth-facts">
        <div><b>11</b>номеров</div>
        <div><b>4</b>категории</div>
        <div><b>1 : N</b>модель данных</div>
      </div>
    </aside>

    <section class="auth-panel">
      <div class="auth-card">
        <p class="eyebrow">Вход в систему</p>
        <h1>Добро пожаловать</h1>
        <p>Авторизуйтесь, чтобы продолжить работу с гостиницей «Олимп».</p>

        <form class="auth-form" id="login-form" novalidate>
          <div id="login-error" aria-live="polite">${
            initialError
              ? `<div class="auth-error">${icon("alert")}<span>${escapeHtml(initialError)}</span></div>`
              : ""
          }</div>
          <div class="field">
            <label for="login">Логин</label>
            <div class="input-group">
              ${icon("user")}
              <input class="input" id="login" name="login" autocomplete="username"
                     placeholder="admin" spellcheck="false" required>
            </div>
          </div>
          <div class="field">
            <label for="password">Пароль</label>
            <div class="input-group">
              ${icon("lock")}
              <input class="input" id="password" name="password" type="password"
                     autocomplete="current-password" placeholder="••••••" required
                     style="padding-right:46px">
              <button class="input-group__action" type="button" id="toggle-password"
                      aria-label="Показать пароль">${icon("eye")}</button>
            </div>
          </div>
          <button class="btn btn--primary btn--block" type="submit" id="login-submit">
            <span>Войти</span>${icon("arrowRight")}
          </button>
        </form>

        <div class="demo-creds">
          <div class="demo-creds__title">${icon("info")} демо-доступ</div>
          ${DEMO.map((item) => `
            <div class="demo-creds__row">
              <span class="demo-creds__role"><b>${escapeHtml(item.role)}</b>${escapeHtml(item.note)}</span>
              <button class="demo-creds__fill" type="button"
                      data-fill-login="${escapeHtml(item.login)}"
                      data-fill-password="${escapeHtml(item.password)}">
                ${escapeHtml(item.login)} / ${escapeHtml(item.password)}
              </button>
            </div>`).join("")}
        </div>

        <p class="auth-foot">Олимп · система управления гостиницей · 2026</p>
      </div>
    </section>
  </div>`;

  const form = root.querySelector("#login-form");
  const errorBox = root.querySelector("#login-error");
  const loginInput = root.querySelector("#login");
  const passwordInput = root.querySelector("#password");
  const submit = root.querySelector("#login-submit");
  const toggle = root.querySelector("#toggle-password");

  toggle.addEventListener("click", () => {
    const visible = passwordInput.type === "text";
    passwordInput.type = visible ? "password" : "text";
    toggle.innerHTML = icon(visible ? "eye" : "eyeOff");
    toggle.setAttribute("aria-label", visible ? "Показать пароль" : "Скрыть пароль");
    passwordInput.focus({ preventScroll: true });
  });

  root.querySelectorAll("[data-fill-login]").forEach((button) => {
    button.addEventListener("click", () => {
      loginInput.value = button.dataset.fillLogin;
      passwordInput.value = button.dataset.fillPassword;
      passwordInput.focus({ preventScroll: true });
    });
  });

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    errorBox.innerHTML = "";
    const login = loginInput.value.trim();
    const password = passwordInput.value;
    if (!login || !password) {
      errorBox.innerHTML = `<div class="auth-error">${icon("alert")}
        <span>Введите логин и пароль.</span></div>`;
      (login ? passwordInput : loginInput).focus();
      return;
    }

    submit.disabled = true;
    submit.innerHTML = `<span>Проверяем…</span>`;
    try {
      const data = await api.post("/api/login", { login, password });
      setToken(data.token);
      submit.innerHTML = `<span>Готово</span>${icon("check")}`;
      await onSuccess(data.user);
    } catch (error) {
      errorBox.innerHTML = `<div class="auth-error">${icon("alert")}
        <span>${escapeHtml(error.message)}</span></div>`;
      submit.disabled = false;
      submit.innerHTML = `<span>Войти</span>${icon("arrowRight")}`;
      passwordInput.select();
    }
  });

  loginInput.focus({ preventScroll: true });
}
