/**
 * Локальный сервер для просмотра интерфейса без установки PHP.
 *
 * Использует PHP 8.3, скомпилированный в WebAssembly (@php-wasm/node):
 * API выполняет настоящий PHP-код приложения, статика отдаётся напрямую.
 * Нужен только для демонстрации в средах, где нет Apache/MySQL;
 * в обычной работе используется XAMPP или `php -S localhost:8000 index.php`.
 *
 *   cd tools/preview && npm install && npm start
 */

import http from 'node:http';
import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { PHP, PHPRequestHandler } from '@php-wasm/universal';
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';

const here = path.dirname(fileURLToPath(import.meta.url));
const root = path.resolve(here, '../..');
const port = Number(process.env.PORT || 8000);

const MIME = {
  '.html': 'text/html; charset=utf-8',
  '.css': 'text/css; charset=utf-8',
  '.js': 'text/javascript; charset=utf-8',
  '.mjs': 'text/javascript; charset=utf-8',
  '.json': 'application/json; charset=utf-8',
  '.svg': 'image/svg+xml',
  '.png': 'image/png',
  '.ico': 'image/x-icon',
  '.woff2': 'font/woff2',
  '.woff': 'font/woff',
  '.txt': 'text/plain; charset=utf-8',
  '.sql': 'application/sql; charset=utf-8',
};

const CACHEABLE = new Set(['.woff2', '.woff', '.svg', '.png', '.ico']);

async function serveStatic(req, res, pathname) {
  let relative = pathname === '/' || pathname === '/index.php'
    ? 'index.html'
    : pathname.replace(/^\/+/, '');
  if (relative.startsWith('static/')) {
    relative = relative.slice('static/'.length);
  } else if (pathname !== '/' && pathname !== '/index.php') {
    return false;
  }

  const file = path.resolve(root, 'static', relative);
  const staticRoot = path.resolve(root, 'static');
  if (!file.startsWith(staticRoot + path.sep)) {
    return false;
  }

  let data;
  try {
    data = await fs.readFile(file);
  } catch {
    return false;
  }

  const extension = path.extname(file).toLowerCase();
  const headers = {
    'Content-Type': MIME[extension] || 'application/octet-stream',
    'Content-Length': data.length,
    'Cache-Control': CACHEABLE.has(extension) ? 'public, max-age=604800' : 'no-cache',
    'X-Content-Type-Options': 'nosniff',
  };

  if (req.method === 'HEAD') {
    res.writeHead(200, headers);
    res.end();
    return true;
  }

  res.writeHead(200, headers);
  res.end(data);
  return true;
}

async function readBody(req) {
  const chunks = [];
  let size = 0;
  for await (const chunk of req) {
    size += chunk.length;
    if (size > 2_000_000) {
      throw new Error('Слишком большой запрос');
    }
    chunks.push(chunk);
  }
  return chunks.length ? Buffer.concat(chunks) : undefined;
}

// Демонстрационный сервер всегда работает на SQLite: MySQL в этой среде нет.
const localConfig = path.join(root, 'config.local.php');
if (!(await fs.access(localConfig).then(() => true, () => false))) {
  await fs.writeFile(
    localConfig,
    `<?php
// Создано tools/preview: демонстрационный сервер работает без MySQL.\nreturn ['db' => ['driver' => 'sqlite']];\n`
  );
}

const php = new PHP(await loadNodeRuntime('8.3', { emscriptenOptions: { processId: 1 } }));
useHostFilesystem(php);

const server = new PHPRequestHandler({
  php,
  documentRoot: root,
  absoluteUrl: `http://127.0.0.1:${port}`,
  // Cookie браузера передаём как есть; встроенный «cookie jar» здесь не нужен
  // и приводил бы к тому, что все посетители делили одну сессию.
  cookieStore: false,
  rewriteRules: [{ match: /^\/api\/(.*)$/, replacement: '/index.php' }],
});

// PHP-запросы выполняются по одному: так сессии и SQLite ведут себя предсказуемо.
let queue = Promise.resolve();
const enqueue = (task) => {
  const next = queue.then(task, task);
  queue = next.catch(() => {});
  return next;
};

const warmup = await php.run({
  code: `<?php
    require "${root}/app/bootstrap.php";
    Database::pdo();
    echo Database::driverTitle();
  `,
});
console.log(`OLIMP · база данных: ${warmup.text.trim() || 'SQLite'}`);

const httpServer = http.createServer(async (req, res) => {
  const url = new URL(req.url, `http://${req.headers.host || '127.0.0.1'}`);
  const pathname = decodeURIComponent(url.pathname);

  try {
    if (!pathname.startsWith('/api/')) {
      if (await serveStatic(req, res, pathname)) {
        return;
      }
      if (pathname !== '/' && !path.extname(pathname)) {
        const html = await fs.readFile(path.join(root, 'static', 'index.html'));
        res.writeHead(200, { 'Content-Type': MIME['.html'], 'Cache-Control': 'no-cache' });
        res.end(req.method === 'HEAD' ? undefined : html);
        return;
      }
      res.writeHead(404, { 'Content-Type': 'text/plain; charset=utf-8' });
      res.end('Файл не найден');
      return;
    }

    const body = await readBody(req);
    const headers = {};
    for (const [name, value] of Object.entries(req.headers)) {
      if (typeof value === 'string') {
        headers[name] = value;
      } else if (Array.isArray(value)) {
        headers[name] = value.join(', ');
      }
    }

    const response = await enqueue(() =>
      server.request({
        url: url.pathname + url.search,
        method: req.method,
        headers,
        body,
      })
    );

    const outHeaders = {};
    for (const [name, values] of Object.entries(response.headers || {})) {
      if (!values || !values.length) continue;
      outHeaders[name] = values.length === 1 ? values[0] : values;
    }
    outHeaders['X-Powered-By'] = 'OLIMP · PHP 8.3 (wasm)';

    const payload = response.bytes || new Uint8Array();
    res.writeHead(response.httpStatusCode || 200, outHeaders);
    res.end(req.method === 'HEAD' ? undefined : Buffer.from(payload));

    if (response.errors) {
      console.error('[PHP]', response.errors);
    }
  } catch (error) {
    console.error('[preview]', error);
    if (!res.headersSent) {
      res.writeHead(500, { 'Content-Type': 'application/json; charset=utf-8' });
    }
    res.end(JSON.stringify({ error: { message: 'Ошибка сервера предпросмотра.', fields: {} } }));
  }
});

httpServer.listen(port, '0.0.0.0', () => {
  console.log(`OLIMP запущен: http://localhost:${port}`);
});

for (const signal of ['SIGINT', 'SIGTERM']) {
  process.on(signal, () => {
    httpServer.close(() => process.exit(0));
  });
}
