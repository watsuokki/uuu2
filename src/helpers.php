<?php
/** Общие помощники представления и безопасности. */
declare(strict_types=1);

/** HTML-экранирование. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/** --- Flash-сообщения ---------------------------------------------------- */

function flash_set(string $type, string $text): void
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}

function flash_take(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/** --- CSRF ---------------------------------------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $token = (string) ($_POST['_csrf'] ?? '');
    if (!hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Недействительный токен формы. Обновите страницу и повторите попытку.');
    }
}

/** --- Форматирование ------------------------------------------------------ */

function money(float|int|string $value): string
{
    return number_format((float) $value, 2, ',', ' ') . ' ₽';
}

function date_ru(?string $iso, bool $withYear = true): string
{
    if ($iso === null || $iso === '') {
        return '—';
    }
    $months = [
        1 => 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня',
        'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря',
    ];
    $ts = strtotime($iso);
    if ($ts === false) {
        return e($iso);
    }
    $out = (int) date('j', $ts) . ' ' . $months[(int) date('n', $ts)];
    if ($withYear) {
        $out .= ' ' . date('Y', $ts);
    }
    return $out;
}

function weekday_ru(): string
{
    $days = ['воскресенье', 'понедельник', 'вторник', 'среда', 'четверг', 'пятница', 'суббота'];
    return $days[(int) date('w')];
}

function plural(int $n, string $one, string $few, string $many): string
{
    $mod100 = $n % 100;
    $mod10 = $n % 10;
    if ($mod100 >= 11 && $mod100 <= 14) {
        return $many;
    }
    if ($mod10 === 1) {
        return $one;
    }
    if ($mod10 >= 2 && $mod10 <= 4) {
        return $few;
    }
    return $many;
}

function n_clients(int $n): string
{
    return $n . ' ' . plural($n, 'клиент', 'клиента', 'клиентов');
}

/** Бонусные карты и размер скидки (предметная область задания). */
function bonus_cards(): array
{
    return ['нет' => 0, 'обычная' => 1, 'золотая' => 3, 'платиновая' => 5];
}

function bonus_badge(string $card): string
{
    $map = [
        'нет' => ['muted', 'Без карты'],
        'обычная' => ['neutral', 'Обычная · 1%'],
        'золотая' => ['gold', 'Золотая · 3%'],
        'платиновая' => ['violet', 'Платиновая · 5%'],
    ];
    [$cls, $label] = $map[$card] ?? $map['нет'];
    return '<span class="badge badge--' . $cls . '">' . e($label) . '</span>';
}

function status_badge(string $status): string
{
    $map = [
        'свободен' => ['success', 'Свободен'],
        'занят' => ['danger', 'Занят'],
        'активен' => ['info', 'Активен'],
        'завершён' => ['muted', 'Завершён'],
    ];
    [$cls, $label] = $map[$status] ?? ['muted', $status];
    return '<span class="badge badge--' . $cls . '">' . e($label) . '</span>';
}

/** Монограмма вместо фотографии (задание — без фотографий). */
function monogram(string $surname, string $name): string
{
    $letter = mb_strtoupper(mb_substr($surname, 0, 1));
    $initial = mb_strtoupper(mb_substr($name, 0, 1));
    return '<span class="avatar" aria-hidden="true">'
        . '<span class="avatar__letter">' . e($letter) . '</span>'
        . '<span class="avatar__letter avatar__letter--sub">' . e($initial) . '</span>'
        . '</span>';
}

/** Расчёт по формуле задания: (дата выезда − дата заезда) × цена за сутки, затем скидка карты. */
function calc_contract(string $checkin, string $checkout, float $price, string $bonusCard): array
{
    $nights = (int) round((strtotime($checkout) - strtotime($checkin)) / 86400);
    $base = $nights * $price;
    $pct = bonus_cards()[$bonusCard] ?? 0;
    $total = round($base * (1 - $pct / 100), 2);
    return ['nights' => $nights, 'base' => $base, 'pct' => $pct, 'total' => $total];
}

/** Иконки SVG (спрайт, без внешних файлов и фотографий). */
function icon(string $name, string $cls = 'icon'): string
{
    return '<svg class="' . e($cls) . '" aria-hidden="true"><use href="#i-' . e($name) . '"></use></svg>';
}
