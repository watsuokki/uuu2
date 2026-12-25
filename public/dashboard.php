<?php
/** Главная страница рабочего места — сводка по гостинице. */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
require_login();

$pdo = db();
$role = user_role();
$today = date('Y-m-d');
$monthStart = date('Y-m-01');

$stats = [
    'clients' => (int) $pdo->query('SELECT COUNT(*) FROM clients')->fetchColumn(),
    'roomsFree' => (int) $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'свободен'")->fetchColumn(),
    'roomsTotal' => (int) $pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn(),
    'active' => (int) $pdo->query("SELECT COUNT(*) FROM contracts WHERE status = 'активен'")->fetchColumn(),
];
$st = $pdo->prepare("SELECT COUNT(*) FROM contracts WHERE status = 'активен' AND checkout_date <= ?");
$st->execute([$today]);
$stats['checkoutsToday'] = (int) $st->fetchColumn();

$st = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM contracts WHERE contract_date BETWEEN ? AND ?");
$st->execute([$monthStart, $today]);
$stats['incomeMonth'] = (float) $st->fetchColumn();

$st = $pdo->prepare("SELECT COUNT(*) FROM contracts WHERE contract_date BETWEEN ? AND ?");
$st->execute([$monthStart, $today]);
$stats['contractsMonth'] = (int) $st->fetchColumn();

// Последние договоры
$latest = $pdo->query(
    'SELECT ct.*, c.surname, c.name, c.middlename, r.number AS room_number, cat.title AS category
     FROM contracts ct
     JOIN clients c ON c.id = ct.client_id
     JOIN rooms r ON r.id = ct.room_id
     JOIN categories cat ON cat.id = r.category_id
     ORDER BY ct.id DESC LIMIT 6'
)->fetchAll();

// Ближайшие выезды
$st = $pdo->prepare(
    "SELECT ct.id, ct.checkout_date, ct.total_amount, c.surname, c.name, c.middlename, r.number AS room_number
     FROM contracts ct
     JOIN clients c ON c.id = ct.client_id
     JOIN rooms r ON r.id = ct.room_id
     WHERE ct.status = 'активен' AND ct.checkout_date >= ?
     ORDER BY ct.checkout_date ASC, r.number LIMIT 6"
);
$st->execute([$today]);
$soon = $st->fetchAll();

$actions = $role === 'admin'
    ? '<a class="btn btn--gold" href="/admin/booking">' . icon('key') . ' Оформить договор</a>'
      . '<a class="btn btn--primary" href="/admin/clients">' . icon('plus') . ' Регистрация клиента</a>'
    : '<a class="btn btn--primary" href="/manager/checkout">' . icon('checkout') . ' Отметить выселение</a>'
      . '<a class="btn btn--ghost" href="/manager/report">' . icon('chart') . ' Отчёт о доходах</a>';

layout_start(
    'Главная',
    $role === 'admin'
        ? 'Рабочее место администратора: клиенты, договоры и загрузка гостиницы.'
        : 'Рабочее место управляющего: выселения, клиенты и отчётность.',
    'dashboard',
    $actions
);
?>

<div class="stats">
    <div class="stat">
        <div class="stat__icon"><?= icon('users') ?></div>
        <div class="stat__value"><?= $stats['clients'] ?></div>
        <div class="stat__label"><?= e(n_clients($stats['clients'])) ?> в базе</div>
        <div class="stat__hint"><?= icon('arrow', 'icon icon--sm') ?><span>Зарегистрировано</span></div>
    </div>
    <div class="stat">
        <div class="stat__icon stat__icon--green"><?= icon('bed') ?></div>
        <div class="stat__value"><?= $stats['roomsFree'] ?><span class="text-muted" style="font-size:16px;font-weight:600"> / <?= $stats['roomsTotal'] ?></span></div>
        <div class="stat__label">свободных номеров</div>
        <div class="stat__hint"><?= icon('key', 'icon icon--sm') ?><span><?= $stats['roomsTotal'] - $stats['roomsFree'] ?> занято</span></div>
    </div>
    <div class="stat">
        <div class="stat__icon stat__icon--blue"><?= icon('doc') ?></div>
        <div class="stat__value"><?= $stats['active'] ?></div>
        <div class="stat__label">активных договоров</div>
        <div class="stat__hint"><?= icon('calendar', 'icon icon--sm') ?><span><?= $stats['contractsMonth'] ?> <?= e(plural($stats['contractsMonth'], 'заключён', 'заключено', 'заключено')) ?> в этом месяце</span></div>
    </div>
    <div class="stat">
        <div class="stat__icon stat__icon--gold"><?= icon($stats['checkoutsToday'] > 0 ? 'checkout' : 'check') ?></div>
        <div class="stat__value"><?= $stats['checkoutsToday'] ?></div>
        <div class="stat__label">выездов сегодня</div>
        <?php if ($stats['checkoutsToday'] > 0): ?>
        <div class="stat__hint"><?= icon('alert', 'icon icon--sm') ?><span>Требуют отметки о выселении</span></div>
        <?php else: ?>
        <div class="stat__hint text-muted"><?= icon('check', 'icon icon--sm') ?><span>Все выезды обработаны</span></div>
        <?php endif; ?>
    </div>
</div>

<?php if ($role === 'manager'): ?>
<div class="card mb-24">
    <div class="card__body" style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;background:linear-gradient(120deg,#faf3e3,#fff 55%);border-radius:var(--radius);">
        <div class="stat__icon stat__icon--gold" style="margin:0"><?= icon('chart') ?></div>
        <div style="flex:1;min-width:200px">
            <div class="fw-600">Доход за текущий месяц</div>
            <div class="text-muted small">Сумма оплаты по договорам, заключённым с <?= e(date_ru($monthStart)) ?></div>
        </div>
        <div style="font-size:26px;font-weight:750;letter-spacing:-.02em;font-variant-numeric:tabular-nums;"><?= e(money($stats['incomeMonth'])) ?></div>
        <a class="btn btn--ghost" href="/manager/report">К отчёту <?= icon('arrow') ?></a>
    </div>
</div>
<?php endif; ?>

<div class="grid grid--sidebar">
    <div class="card">
        <div class="card__head">
            <div class="card__title"><?= icon('doc') ?> Последние договоры</div>
            <span class="chip"><?= icon('calendar', 'icon icon--sm') ?> всего <?= count($latest) ?></span>
        </div>
        <div class="card__body card__body--flush">
            <?php if (!$latest): ?>
            <div class="empty">
                <div class="empty__art"><?= icon('doc') ?></div>
                <div class="empty__title">Договоров пока нет</div>
                <div class="empty__text">Оформите первый договор на проживание — он появится в этом списке.</div>
            </div>
            <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>№</th>
                            <th>Клиент</th>
                            <th>Номер</th>
                            <th>Проживание</th>
                            <th class="right">Сумма</th>
                            <th>Статус</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($latest as $row): ?>
                        <tr>
                            <td class="mono">#<?= (int) $row['id'] ?></td>
                            <td>
                                <div class="cell-user">
                                    <?= monogram($row['surname'], $row['name']) ?>
                                    <span class="cell-user__text">
                                        <strong><?= e($row['surname'] . ' ' . $row['name']) ?></strong>
                                        <span><?= e($row['middlename']) ?></span>
                                    </span>
                                </div>
                            </td>
                            <td><span class="badge badge--neutral"><?= e($row['room_number']) ?></span> <span class="text-muted small"><?= e($row['category']) ?></span></td>
                            <td class="num small"><?= e(date_ru($row['checkin_date'], false)) ?> — <?= e(date_ru($row['checkout_date'])) ?></td>
                            <td class="right num fw-600"><?= e(money($row['total_amount'])) ?></td>
                            <td><?= status_badge($row['status']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <div class="card__title"><?= icon('calendar') ?> Ближайшие выезды</div>
        </div>
        <div class="card__body">
            <?php if (!$soon): ?>
            <div class="empty" style="padding:24px 8px">
                <div class="empty__art"><?= icon('check') ?></div>
                <div class="empty__title">Выездов не ожидается</div>
                <div class="empty__text">В ближайшее время все гости остаются в гостинице.</div>
            </div>
            <?php else: ?>
            <div class="pick-list">
                <?php foreach ($soon as $row):
                    $isToday = $row['checkout_date'] <= $today; ?>
                <div class="pick" style="cursor:default<?= $isToday ? ';border-color:rgba(192,69,59,.35);background:#fdf7f6' : '' ?>">
                    <?= monogram($row['surname'], $row['name']) ?>
                    <span class="pick__body">
                        <span class="pick__title">
                            <?= e($row['surname'] . ' ' . $row['name']) ?>
                            <?php if ($isToday): ?><span class="badge badge--danger">сегодня</span><?php endif; ?>
                        </span>
                        <span class="pick__meta">Номер <?= e($row['room_number']) ?> · до <?= e(date_ru($row['checkout_date'], false)) ?></span>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if ($role === 'manager'): ?>
            <a class="btn btn--soft btn--block mt-16" href="/manager/checkout">Отметить выселение <?= icon('arrow') ?></a>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php layout_end(); ?>
