/* Тонкая обёртка над fetch + обработка истёкшей сессии. */

import { appUrl } from "./base.js";

export class ApiError extends Error {
  constructor(message, status = 0, fields = {}) {
    super(message);
    this.name = "ApiError";
    this.status = status;
    this.fields = fields;
  }
}

const TOKEN_KEY = "olimp_token";

function tokenStorage() {
  try {
    return window.sessionStorage;
  } catch {
    return null;
  }
}

export function setToken(token) {
  const store = tokenStorage();
  if (!store) return;
  try {
    if (token) store.setItem(TOKEN_KEY, token);
    else store.removeItem(TOKEN_KEY);
  } catch {
    /* приватный режим браузера */
  }
}

export function getToken() {
  const store = tokenStorage();
  if (!store) return null;
  try {
    return store.getItem(TOKEN_KEY);
  } catch {
    return null;
  }
}

export function clearToken() {
  setToken(null);
}

let unauthorizedHandler = null;
export function onUnauthorized(handler) {
  unauthorizedHandler = handler;
}

async function request(method, url, body) {
  let response;
  const headers = body === undefined ? {} : { "Content-Type": "application/json" };
  const token = getToken();
  if (token) headers.Authorization = `Bearer ${token}`;
  try {
    response = await fetch(appUrl(url), {
      method,
      credentials: "same-origin",
      headers,
      body: body === undefined ? undefined : JSON.stringify(body),
    });
  } catch {
    throw new ApiError("Сервер недоступен. Проверьте подключение и попробуйте ещё раз.", 0);
  }

  const text = await response.text();
  let data = null;
  if (text) {
    try {
      data = JSON.parse(text);
    } catch {
      data = null;
    }
  }

  if (!response.ok) {
    const payload = data && data.error ? data.error : {};
    if (response.status === 401 && unauthorizedHandler) unauthorizedHandler();
    throw new ApiError(
      payload.message || "Не удалось выполнить операцию.",
      response.status,
      payload.fields || {},
    );
  }
  return data;
}

export const api = {
  get: (url) => request("GET", url),
  post: (url, body = {}) => request("POST", url, body),
};

async function downloadFile(url) {
  const headers = {};
  const token = getToken();
  if (token) headers.Authorization = `Bearer ${token}`;
  let response;
  try {
    response = await fetch(appUrl(url), { headers, credentials: "same-origin" });
  } catch {
    throw new ApiError("Сервер недоступен. Проверьте подключение.");
  }
  if (!response.ok) {
    let message = "Не удалось сформировать файл.";
    try {
      const data = await response.json();
      if (data && data.error && data.error.message) message = data.error.message;
    } catch {
      /* ответ не JSON */
    }
    if (response.status === 401 && unauthorizedHandler) unauthorizedHandler();
    throw new ApiError(message, response.status);
  }

  const blob = await response.blob();
  const disposition = response.headers.get("Content-Disposition") || "";
  const encoded = disposition.match(/filename\*=UTF-8''([^;]+)/i);
  const plain = disposition.match(/filename="([^"]+)"/i);
  let filename = "otchet";
  try {
    filename = encoded ? decodeURIComponent(encoded[1]) : plain ? plain[1] : filename;
  } catch {
    /* оставляем имя по умолчанию */
  }

  const objectUrl = URL.createObjectURL(blob);
  const link = document.createElement("a");
  link.href = objectUrl;
  link.download = filename;
  document.body.append(link);
  link.click();
  link.remove();
  setTimeout(() => URL.revokeObjectURL(objectUrl), 5000);
  return filename;
}

export async function downloadReport(format, from, to) {
  const params = new URLSearchParams({ from, to });
  return downloadFile(`/api/report.${format}?${params.toString()}`);
}

export async function downloadSchema() {
  return downloadFile("/api/schema.sql");
}
