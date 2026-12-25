<?php
/**
 * Общая оболочка интерфейса: сайдбар, топбар, всплывающие сообщения.
 * Дизайн: без фотографий — только CSS-градиенты, SVG-иконки и типографика.
 */
declare(strict_types=1);

/** SVG-спрайт иконок (один раз на страницу). */
function svg_sprite(): void
{
    ?>
<svg xmlns="http://www.w3.org/2000/svg" class="sprite" aria-hidden="true">
    <defs>
        <linearGradient id="g-gold" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#E7C878"/><stop offset="1" stop-color="#B98A32"/>
        </linearGradient>
    </defs>
    <symbol id="i-home" viewBox="0 0 24 24"><path d="M3.5 10.8 12 3.6l8.5 7.2"/><path d="M5.5 9.6V20h13V9.6"/><path d="M9.7 20v-5.4h4.6V20"/></symbol>
    <symbol id="i-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.4"/><path d="M2.8 20c.6-3.4 3.2-5.4 6.2-5.4s5.6 2 6.2 5.4"/><path d="M16 5.2a3.4 3.4 0 0 1 0 6.6"/><path d="M17.6 14.9c2.1.7 3.4 2.5 3.7 5.1"/></symbol>
    <symbol id="i-bed" viewBox="0 0 24 24"><path d="M3 18.5V6.5"/><path d="M3 15.5h18v3"/><path d="M21 18.5v-5.7a2.3 2.3 0 0 0-2.3-2.3H9.5V15.5"/><circle cx="6.2" cy="10.7" r="1.9"/></symbol>
    <symbol id="i-checkout" viewBox="0 0 24 24"><path d="M13.5 3.5H19a1.5 1.5 0 0 1 1.5 1.5v14a1.5 1.5 0 0 1-1.5 1.5h-5.5"/><path d="M10 8.2 14.3 12 10 15.8"/><path d="M14 12H3.6"/></symbol>
    <symbol id="i-chart" viewBox="0 0 24 24"><path d="M3.5 20.5h17"/><path d="M6.5 20.5V12"/><path d="M11.5 20.5V5.5"/><path d="M16.5 20.5v-6"/><path d="M21 20.5V9"/></symbol>
    <symbol id="i-logout" viewBox="0 0 24 24"><path d="M9 4.5H5.5A1.5 1.5 0 0 0 4 6v12a1.5 1.5 0 0 0 1.5 1.5H9"/><path d="m16 8 4 4-4 4"/><path d="M20 12H9"/></symbol>
    <symbol id="i-search" viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m20.5 20.5-4.7-4.7"/></symbol>
    <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14"/><path d="M5 12h14"/></symbol>
    <symbol id="i-calendar" viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 9.8h17"/><path d="M8 3.2v3.4"/><path d="M16 3.2v3.4"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="m8.2 12.3 2.6 2.6 5-5.2"/></symbol>
    <symbol id="i-alert" viewBox="0 0 24 24"><path d="M12 4.2 21 19.5H3Z"/><path d="M12 10v4.2"/><circle cx="12" cy="16.9" r=".6" fill="currentColor" stroke="none"/></symbol>
    <symbol id="i-printer" viewBox="0 0 24 24"><path d="M7 8.5V4h10v4.5"/><rect x="4" y="8.5" width="16" height="8.5" rx="1.5"/><path d="M7 14.5h10v5.5H7z"/></symbol>
    <symbol id="i-sheet" viewBox="0 0 24 24"><path d="M6 3.5h8.5L19 8v12.5H6Z"/><path d="M14 3.5V8h5"/><path d="M9 12.5h7"/><path d="M9 16h7"/></symbol>
    <symbol id="i-filter" viewBox="0 0 24 24"><path d="M4 6h16"/><path d="M7 12h10"/><path d="M10 18h4"/></symbol>
    <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/></symbol>
    <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M4.5 12h14"/><path d="m13.5 6.5 6 5.5-6 5.5"/></symbol>
    <symbol id="i-key" viewBox="0 0 24 24"><circle cx="8" cy="15.5" r="4.5"/><path d="m11.5 12.5 8-8"/><path d="M16.5 7.5 19 10"/><path d="m14.5 9.5 2.2 2.2"/></symbol>
    <symbol id="i-doc" viewBox="0 0 24 24"><path d="M6 3.5h9L19 8v12.5H6Z"/><path d="M14 3.5V8h5"/><path d="M9 12h7"/><path d="M9 15.5h7"/><path d="M9 19h4"/></symbol>
    <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3.2 5 6v6c0 4.4 3 7.4 7 8.8 4-1.4 7-4.4 7-8.8V6Z"/><path d="m9 12 2.2 2.2L15.5 10"/></symbol>
</svg>
    <?php
}

function role_label(string $role): string
{
    return match ($role) {
        'admin' => 'Администратор',
        'manager' => 'Управляющий',
        default => $role,
    };
}

/** Меню для роли. */
function nav_items(string $role): array
{
    $admin = [
        ['dashboard', '/dashboard', 'home', 'Главная'],
        ['clients', '/admin/clients', 'users', 'Клиенты'],
        ['booking', '/admin/booking', 'key', 'Оформление договора'],
    ];
    $manager = [
        ['dashboard', '/dashboard', 'home', 'Главная'],
        ['clients', '/manager/clients', 'users', 'Клиенты'],
        ['checkout', '/manager/checkout', 'checkout', 'Отметка о выселении'],
        ['report', '/manager/report', 'chart', 'Отчёт о доходах'],
    ];
    return $role === 'admin' ? $admin : $manager;
}

/**
 * Начало страницы: каркас + шапка.
 *
 * @param string $title   Заголовок (h1) страницы
 * @param string $subtitle Подзаголовок под h1
 * @param string $activeKey Ключ активного пункта меню
 * @param string $actions HTML кнопок в шапке страницы
 */
function layout_start(string $title, string $subtitle = '', string $activeKey = '', string $actions = ''): void
{
    $user = current_user();
    $role = $user['role'] ?? '';
    $flash = flash_take();
    $fullName = $user['full_name'] ?? '';
    $nameParts = preg_split('/\s+/', trim($fullName)) ?: ['?'];
    ?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e($GLOBALS['CONFIG']['app']['name']) ?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%230C3B32'/%3E%3Cpath d='M9 23V15a7 7 0 0 1 14 0v8' stroke='%23D9B45B' stroke-width='2.6' fill='none' stroke-linecap='round'/%3E%3Cpath d='M7 23h18' stroke='%23D9B45B' stroke-width='2.6' stroke-linecap='round'/%3E%3C/svg%3E">
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<?php svg_sprite(); ?>
<div class="app">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="/dashboard">
            <span class="brand__mark" aria-hidden="true">
                <svg viewBox="0 0 32 32"><path d="M9 23V15a7 7 0 0 1 14 0v8" stroke="url(#g-gold)" stroke-width="2.6" fill="none" stroke-linecap="round"/><path d="M7 23h18" stroke="url(#g-gold)" stroke-width="2.6" stroke-linecap="round"/></svg>
            </span>
            <span class="brand__text">
                <span class="brand__name"><?= e($GLOBALS['CONFIG']['app']['name']) ?></span>
                <span class="brand__sub">гостиница</span>
            </span>
        </a>
        <nav class="nav" aria-label="Основное меню">
            <?php foreach (nav_items($role) as [$key, $href, $ico, $label]): ?>
            <a class="nav__item<?= $key === $activeKey ? ' is-active' : '' ?>" href="<?= e($href) ?>">
                <?= icon($ico) ?><span><?= e($label) ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar__foot">
            <div class="usercard">
                <?= monogram($nameParts[0] ?? '?', $nameParts[1] ?? '') ?>
                <span class="usercard__meta">
                    <strong><?= e($fullName) ?></strong>
                    <span class="usercard__role"><?= e(role_label($role)) ?></span>
                </span>
            </div>
            <a class="btn btn--ghost-dark btn--sm" href="/logout" title="Выйти"><?= icon('logout') ?><span>Выйти</span></a>
        </div>
    </aside>

    <div class="shell">
        <header class="topbar">
            <button class="burger" type="button" data-menu-toggle aria-label="Меню"><?= icon('menu') ?></button>
            <div class="topbar__date">
                <span class="topbar__date-day"><?= e(ucfirst(weekday_ru())) ?>, <?= e(date_ru(date('Y-m-d'))) ?></span>
            </div>
            <?php if (db_is_fallback()): ?>
            <span class="chip chip--demo" title="MySQL недоступен — данные хранятся в SQLite-файле OLIMP_1.sqlite">Демо-режим · SQLite</span>
            <?php endif; ?>
            <a class="topbar__user" href="/dashboard">
                <?= monogram($nameParts[0] ?? '?', $nameParts[1] ?? '') ?>
            </a>
        </header>

        <main class="content">
            <?php if ($flash): ?>
            <div class="alert alert--<?= e($flash['type']) ?>" data-alert>
                <?= icon($flash['type'] === 'success' ? 'check' : ($flash['type'] === 'error' ? 'alert' : 'shield')) ?>
                <span><?= e($flash['text']) ?></span>
                <button class="alert__close" type="button" data-alert-close aria-label="Закрыть">×</button>
            </div>
            <?php endif; ?>

            <div class="page-head">
                <div class="page-head__text">
                    <h1 class="page-title"><?= e($title) ?></h1>
                    <?php if ($subtitle !== ''): ?><p class="page-subtitle"><?= e($subtitle) ?></p><?php endif; ?>
                </div>
                <?php if ($actions !== ''): ?><div class="page-actions"><?= $actions ?></div><?php endif; ?>
            </div>
    <?php
}

/** Конец страницы. */
function layout_end(): void
{
    ?>
        </main>
    </div>
</div>
<div class="sidebar-backdrop" data-menu-toggle></div>
<script src="/assets/app.js"></script>
</body>
</html>
    <?php
}
