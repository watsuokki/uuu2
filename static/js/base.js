/* Базовый адрес приложения.
 *
 * Проект может лежать и в корне домена (http://olimp/), и в подпапке
 * (http://localhost/olimp/). Адрес вычисляется по пути к самому модулю,
 * поэтому все ссылки на API и статику остаются корректными.
 */

function detectBase() {
  if (typeof document === "undefined") return "/";

  const script = document.querySelector('script[src*="static/js/"]');
  if (script && script.src) {
    try {
      return new URL("../../", script.src).href;
    } catch {
      /* переходим к запасному варианту */
    }
  }

  try {
    return new URL("./", document.baseURI).href;
  } catch {
    return "/";
  }
}

export const BASE = detectBase();

export function appUrl(path) {
  const clean = String(path).replace(/^\/+/, "");
  try {
    return new URL(clean, BASE).href;
  } catch {
    return "/" + clean;
  }
}
