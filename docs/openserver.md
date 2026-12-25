# OpenServer + Visual Studio Code

Пошаговая инструкция для Windows: как открыть проект в OpenServer Panel
и работать с кодом в Visual Studio Code.

## Что нужно

| Компонент | Версия | Где включить |
|-----------|--------|--------------|
| OpenServer Panel | 5.3+ или 6.x | `OSPanel.exe` |
| Apache | 2.4 | меню в трее → «Модули» → Apache |
| PHP | **8.0 – 8.3** | меню в трее → «PHP» |
| MySQL или MariaDB | 8.0 / 10.4+ | меню в трее → «MySQL» / «MariaDB» |
| Visual Studio Code | любая актуальная | <https://code.visualstudio.com> |

Проект не требует Composer и сторонних PHP-библиотек.

## 1. Положить проект в домен

Самый предсказуемый вариант — отдельный домен:

```text
OSPanel/
└── domains/
    └── olimp/            ← сюда файлы проекта (index.php, app/, static/ …)
```

Тогда адрес приложения — <http://olimp/>.

Можно и в подпапку существующего домена:

```text
OSPanel/domains/localhost/olimp/
```

Адрес будет <http://localhost/olimp/>. Такой вариант тоже поддерживается:
адреса API и статики вычисляются в `static/js/base.js` от пути к модулю,
а шрифты в CSS подключены относительными ссылками.

> Не открывайте файлы двойным щелчком (`file:///…`): PHP в этом случае
> не выполняется. Нужен именно адрес `http://…`.

## 2. Включить модули и выбрать PHP

1. Щёлкните значок OpenServer в трее.
2. «PHP» → выберите **PHP 8.2** (подойдёт 8.0–8.3).
3. «Модули» → включите **Apache** и **MySQL-8.0** (или MariaDB).
4. «Перезапустить» (Restart).

Проверить версию: создайте на секунду файл `info.php` с кодом
`<?php phpinfo();`, откройте <http://olimp/info.php> и удалите файл.
В OpenServer Panel 6 phpinfo можно посмотреть и через меню «Дополнительно».

## 3. Открыть приложение

<http://olimp/> → экран входа.

| Роль | Логин | Пароль |
|------|-------|--------|
| Администратор | `admin` | `admin` |
| Управляющий | `manager` | `manager` |

При первом запросе приложение само создаст базу **`OLIMP_1`**, таблицы и
демонстрационные данные.

## 4. Настройки базы данных

По умолчанию используются параметры OpenServer:

```text
хост: 127.0.0.1   порт: 3306   пользователь: root   пароль: (пустой)
база: OLIMP_1
```

Если пароль root задан, создайте в корне проекта файл `config.local.php`
(он исключён из git):

```php
<?php
return [
    'db' => [
        'user'     => 'root',
        'password' => 'ваш_пароль',
    ],
];
```

Проверить базу: OpenServer → «Дополнительно» → phpMyAdmin →
слева должна быть база `OLIMP_1` с таблицами `Категория`,
`Гостиничный_номер`, `Клиент`, `Договор`, `Пользователь`.

Если MySQL выключен, приложение не падает: оно переходит на SQLite-файл
`data/OLIMP_1.db`. Чтобы всегда требовать MySQL, укажите драйвер явно:

```php
<?php
return ['db' => ['driver' => 'mysql']];
```

## 5. PHP из командной строки

Скрипты `bin/install.php` и `bin/build-sql.php` запускаются из консоли.
В OpenServer PHP лежит в модулях, например:

```bat
"C:\OSPanel\modules\php\PHP_8.2\php.exe" bin\install.php --reset
```

Версия в пути может отличаться — посмотрите папку `OSPanel\modules\php`.
Чтобы работала короткая команда `php`, добавьте этот путь в `PATH`
(«Изменение переменных среды» → Path) и перезапустите терминал.

Пересоздать базу с демо-данными:

```bat
php bin/install.php --reset
```

Пересобрать готовый SQL-скрипт `db/OLIMP_1.sql`:

```bat
php bin/build-sql.php
```

## 6. Если используется Nginx (без Apache)

OpenServer может работать в режиме «Nginx + PHP-FPM». Файлы `.htaccess`
в этом режиме не читаются, поэтому:

- либо переключите домен на Apache (проще всего),
- либо перенесите правила в конфигурацию домена:

```nginx
server {
    listen 80;
    server_name olimp;
    root "C:/OSPanel/domains/olimp";
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ ^/(app|db|data|bin|tools)/ {
        deny all;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param HTTP_AUTHORIZATION $http_authorization;
        fastcgi_pass 127.0.0.1:9000;   # порт PHP-FPM из настроек OSPanel
    }
}
```

## 7. Частые проблемы

| Симптом | Причина и решение |
|---------|-------------------|
| «Нужен PHP 8.0 или новее» | В меню OpenServer выберите PHP 8.0–8.3 и перезапустите |
| 403 Forbidden | Нет `index.php` в папке домена или отключён Apache |
| 404 на `/api/...` | Не обрабатывается `.htaccess`: включите Apache либо добавьте правила Nginx |
| «Не удалось подключиться к базе OLIMP_1» | MySQL не запущен или неверный пароль в `config.local.php` |
| «Расширение PHP zip не установлено» | В настройках PHP OpenServer включите `zip` (нужно для Excel) |
| Пустая страница, 500 | Посмотрите лог OpenServer: `OSPanel/logs/` (Apache/PHP) |
| Сессия «слетает» | Каталог `data/sessions` должен быть доступен на запись |
| `php` не найден в терминале VS Code | Добавьте путь к PHP OpenServer в `PATH` (см. п. 5) |
| Красивый адрес `http://olimp` без слэша | Apache перенаправит на `http://olimp/`; так и должно быть |

## 8. Visual Studio Code

1. **File → Open Folder…** → папка проекта (`OSPanel/domains/olimp`).
2. При первом открытии VS Code предложит установить рекомендуемые
   расширения (`.vscode/extensions.json`):
   - PHP Intelephense — подсказки и переходы по классам;
   - PHP Debug (Xdebug) — отладка;
   - EditorConfig — единые отступы;
   - Apache Conf — подсветка `.htaccess`;
   - Prettier — форматирование JS/CSS/HTML.
3. Готовые задачи: **Terminal → Run Task…** (или `Ctrl+Shift+B`):
   - «ОЛИМП: установить базу»;
   - «ОЛИМП: пересоздать базу»;
   - «ОЛИМП: запустить сервер (php -S)» — http://localhost:8000 без OpenServer;
   - «ОЛИМП: собрать db/OLIMP_1.sql»;
   - «ОЛИМП: демо-сервер без PHP (php-wasm)» — нужен Node.js.

Если `php` не в `PATH`, откройте `.vscode/tasks.json` и замените
`"command": "php"` на полный путь, например
`"command": "C:/OSPanel/modules/php/PHP_8.2/php.exe"`.

### Отладка через Xdebug

В OpenServer: «PHP» → «Настройки» → конфигурация выбранной версии
(`php.ini`), добавьте:

```ini
[xdebug]
xdebug.mode = debug
xdebug.start_with_request = yes
xdebug.client_host = 127.0.0.1
xdebug.client_port = 9003
```

Перезапустите OpenServer, в VS Code запустите конфигурацию
**«Слушать Xdebug (порт 9003)»** (`F5`) и откройте страницу приложения.
Точки останова в `app/*.php` начнут срабатывать.

## 9. Полезные адреса

```text
http://olimp/                     приложение
http://olimp/api/session          проверка API (JSON)
http://olimp/api/schema.sql       скачать SQL-скрипт (после входа)
```

Демо-данные привязаны к текущей дате: после `php bin/install.php --reset`
договоры, выезды и график выручки снова выглядят актуальными.
