/**
 * Dev-сервер превью: обычный HTTP-сервер, который прогоняет запросы
 * через PHP 8.3 (WebAssembly, пакет @php-wasm/node).
 *
 * Сайт при этом остаётся обычным PHP-проектом (public/*.php) —
 * на боевом сервере он работает без этого моста.
 */
import http from 'node:http';
import { readFile, stat } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { PHP } from '@php-wasm/universal';
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';

const TOOLS_DIR = path.dirname(fileURLToPath(import.meta.url));
const PUBLIC_DIR = path.resolve(TOOLS_DIR, '..', 'public');
const PORT = Number(process.env.PORT || 8080);
const HOST = process.env.HOST || '0.0.0.0';

const MIME = {
  '.css': 'text/css; charset=utf-8',
  '.js': 'application/javascript; charset=utf-8',
  '.mjs': 'application/javascript; charset=utf-8',
  '.svg': 'image/svg+xml',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.jpeg': 'image/jpeg',
  '.webp': 'image/webp',
  '.ico': 'image/x-icon',
  '.woff2': 'font/woff2',
  '.woff': 'font/woff',
  '.txt': 'text/plain; charset=utf-8',
  '.json': 'application/json; charset=utf-8',
};

console.log('[php] инициализация PHP 8.3 (WASM)…');
const runtimeId = await loadNodeRuntime('8.3', {
  emscriptenOptions: { processId: 1 },
});
const php = new PHP(runtimeId);
useHostFilesystem(php);
console.log('[php] готов');

/** Очередь запросов: один PHP-инстанс обслуживает запросы строго по одному. */
let queue = Promise.resolve();
function enqueue(task) {
  const next = queue.then(task, task);
  queue = next.catch(() => {});
  return next;
}

function isStatic(filePath) {
  return Object.hasOwn(MIME, path.extname(filePath).toLowerCase());
}

async function fileIfExists(filePath) {
  try {
    const s = await stat(filePath);
    return s.isFile() ? filePath : null;
  } catch {
    return null;
  }
}

/** Разрешает URL в PHP-скрипт public/*.php (как php -S с роутингом). */
async function resolveScript(urlPath) {
  const clean = path.posix.normalize(urlPath).replace(/^\/+/, '');
  const candidates = [];
  if (clean === '' || clean === '.') {
    candidates.push('index.php');
  } else {
    if (clean.endsWith('.php')) candidates.push(clean);
    candidates.push(`${clean}.php`);
    candidates.push(path.posix.join(clean, 'index.php'));
  }
  for (const rel of candidates) {
    const abs = path.resolve(PUBLIC_DIR, rel);
    if (!abs.startsWith(PUBLIC_DIR + path.sep) && abs !== PUBLIC_DIR) continue;
    if (await fileIfExists(abs)) return abs;
  }
  return path.join(PUBLIC_DIR, 'notfound.php');
}

const server = http.createServer(async (req, res) => {
  try {
    const host = req.headers.host || `localhost:${PORT}`;
    const url = new URL(req.url || '/', `http://${host}`);
    const urlPath = decodeURIComponent(url.pathname);

    // Статические файлы отдаём напрямую, минуя PHP.
    if (!urlPath.endsWith('/')) {
      const abs = path.resolve(PUBLIC_DIR, '.' + urlPath);
      if (abs.startsWith(PUBLIC_DIR + path.sep) && isStatic(abs)) {
        const file = await fileIfExists(abs);
        if (file) {
          const data = await readFile(file);
          res.writeHead(200, {
            'content-type': MIME[path.extname(file).toLowerCase()],
            'content-length': data.length,
            'cache-control': 'no-cache',
          });
          res.end(req.method === 'HEAD' ? undefined : data);
          return;
        }
      }
    }

    // Читаем тело запроса (для POST-форм).
    const chunks = [];
    for await (const chunk of req) chunks.push(chunk);
    const body = Buffer.concat(chunks);

    const scriptPath = await resolveScript(urlPath);
    const headers = {};
    for (const [key, value] of Object.entries(req.headers)) {
      if (value === undefined) continue;
      if (key === 'host' || key === 'connection' || key === 'content-length') continue;
      headers[key] = Array.isArray(value) ? value.join(', ') : value;
    }

    const result = await enqueue(() =>
      php.run({
        scriptPath,
        relativeUri: urlPath + (url.search || ''),
        method: req.method || 'GET',
        headers,
        body: new Uint8Array(body),
        env: {
          DB_DRIVER: process.env.DB_DRIVER || 'mysql',
          APP_BASE_URL: process.env.APP_BASE_URL || `http://${host}`,
        },
        $_SERVER: {
          HTTP_HOST: host,
          SERVER_PROTOCOL: 'HTTP/1.1',
          REMOTE_ADDR:
            (req.headers['x-forwarded-for'] || '').split(',')[0].trim() ||
            req.socket.remoteAddress ||
            '127.0.0.1',
          SERVER_PORT: String(PORT),
          REQUEST_SCHEME: 'http',
        },
      }),
    );

    const outHeaders = {};
    let cookies = [];
    for (const [key, value] of Object.entries(result.headers || {})) {
      const k = key.toLowerCase();
      if (k === 'set-cookie') cookies = Array.isArray(value) ? value : [value];
      else outHeaders[k] = Array.isArray(value) ? value.join(', ') : value;
    }
    if (cookies.length) outHeaders['set-cookie'] = cookies;

    const payload = Buffer.from(result.bytes);
    res.writeHead(result.httpStatusCode || 200, {
      ...outHeaders,
      'content-length': payload.length,
    });
    res.end(req.method === 'HEAD' ? undefined : payload);

    if (result.exitCode && result.exitCode !== 0) {
      console.error(`[php] exit=${result.exitCode}`, result.stderr || '');
    }
  } catch (err) {
    console.error('[server] ошибка:', err);
    if (!res.headersSent) {
      res.writeHead(500, { 'content-type': 'text/plain; charset=utf-8' });
    }
    res.end('Internal Server Error');
  }
});

server.listen(PORT, HOST, () => {
  console.log(`[server] http://${HOST}:${PORT} — сайт гостиницы (OLIMP_1)`);
});
