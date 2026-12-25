<?php
/**
 * Управляющий: отметка о выселении клиента.
 * Список формируется по договорам с датой выезда, совпадающей с текущей датой.
 */
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/bootstrap.php';
require_login('manager');

$pdo = db();
$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $contractId = (int) ($_POST['contract_id'] ?? 0);

    $st = $pdo->prepare(
        'SELECT ct.*, c.surname, c.name, c.middlename, r.number AS room_number, r.id AS rid
         FROM contracts ct
         JOIN clients c ON c.id = ct.client_id
         JOIN rooms r ON r.id = ct.room_id
         WHERE ct.id = ? AND ct.status = \'активен\''
    );
    $st->execute([$contractId]);
    $contract = $st->fetch();

    if (!$contract) {
        flash_set('error', 'Договор №' . $contractId . ' не найден или уже завершено выселение.');
        redirect('/manager/checkout');
    }

    // Фиксация выселения: договор завершён, статус номера → свободен
    $pdo->prepare("UPDATE contracts SET status = 'завершён' WHERE id = ?")->execute([$contractId]);
    $pdo->prepare("UPDATE rooms SET status = 'свободен' WHERE id = ?")->execute([(int) $contract['rid']]);

    flash_set(
        'success',
        'Выселение отмечено: ' . $contract['surname'] . ' ' . $contract['name']
        . ', номер ' . $contract['room_number'] . ' освобождён. Договор №' . $contractId . ' завершён.'
    );
    redirect('/manager/checkout');
}

// Клиенты, дата выезда которых совпадает с текущей датой (и позднее — просроченные)
$st = $pdo->prepare(
    'SELECT ct.*, c.surname, c.name, c.middlename, c.bonus_card,
            r.number AS room_number, cat.title AS category_title
     FROM contracts ct
     JOIN clients c ON c.id = ct.client_id
     JOIN rooms r ON r.id = ct.room_id
     JOIN categories cat ON cat.id = r.category_id
     WHERE ct.status = \'активен\' AND ct.checkout_date <= ?
     ORDER BY ct.checkout_date ASC, r.number'
);
$st->execute([$today]);
$checkouts = $st->fetchAll();

$overdue = array_filter($checkouts, static fn ($c) => $c['checkout_date'] < $today);

layout_start(
    'Отметка о выселении',
    'Клиенты с датой выезда, совпадающей с текущей датой: выберите запись — статус номера изменится на «свободен».',
    'checkout',
    '<a class="btn btn--ghost" href="/manager/clients">' . icon('users') . ' Список клиентов</a>'
);
?>

<?php if ($overdue): ?>
<div class="alert alert--error">
    <?= icon('alert') ?>
    <span>Просрочено выездов: <?= count($overdue) ?>. Требуется незамедлительная отметка о выселении.</span>
</div>
<?php endif; ?>

<div class="card">
    <div class="card__head">
        <div class="card__title"><?= icon('checkout') ?> Выезды на сегодня, <?= e(date_ru($today)) ?></div>
        <span class="chip <?= $checkouts ? '' : '' ?>">
            <?= icon('calendar', 'icon icon--sm') ?>
            <?= count($checkouts) ?> <?= e(plural(count($checkouts), 'гость', 'гостя', 'гостей')) ?>
        </span>
    </div>
    <div class="card__body card__body--flush">
        <?php if (!$checkouts): ?>
        <div class="empty">
            <div class="empty__art"><?= icon('check') ?></div>
            <div class="empty__title">Сегодня выселений нет</div>
            <div class="empty__text">
                Все гости с датой выезда «<?= e(date_ru($today)) ?>» уже отмечены,
                либо выездов на сегодня не запланировано.
            </div>
            <a class="btn btn--soft mt-10" href="/manager/report">Перейти к отчёту о доходах <?= icon('arrow') ?></a>
        </div>
        <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Договор</th>
                        <th>Клиент</th>
                        <th>Номер</th>
                        <th>Проживание</th>
                        <th class="right">Сумма оплаты</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($checkouts as $ct):
                        $isOverdue = $ct['checkout_date'] < $today; ?>
                    <tr>
                        <td>
                            <span class="mono fw-600">#<?= (int) $ct['id'] ?></span>
                            <?php if ($isOverdue): ?>
                            <div><span class="badge badge--danger">просрочен</span></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="cell-user">
                                <?= monogram($ct['surname'], $ct['name']) ?>
                                <span class="cell-user__text">
                                    <strong><?= e($ct['surname'] . ' ' . $ct['name']) ?></strong>
                                    <span><?= e($ct['middlename']) ?></span>
                                </span>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge--neutral"><?= e($ct['room_number']) ?></span>
                            <div class="small text-muted"><?= e($ct['category_title']) ?></div>
                        </td>
                        <td class="num small">
                            <?= e(date_ru($ct['checkin_date'], false)) ?> — <?= e(date_ru($ct['checkout_date'])) ?>
                            <div class="text-muted"><?= (int) ((strtotime($ct['checkout_date']) - strtotime($ct['checkin_date'])) / 86400) ?> <?= e(plural((int) ((strtotime($ct['checkout_date']) - strtotime($ct['checkin_date'])) / 86400), 'сутки', 'суток', 'суток')) ?></div>
                        </td>
                        <td class="right num fw-600"><?= e(money($ct['total_amount'])) ?></td>
                        <td class="right">
                            <form method="post" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="contract_id" value="<?= (int) $ct['id'] ?>">
                                <button class="btn btn--primary btn--sm" type="submit"
                                        data-confirm="Отметить выселение: <?= e($ct['surname'] . ' ' . $ct['name'] . ', номер ' . $ct['room_number']) ?>?">
                                    <?= icon('checkout') ?> Выселить
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="padding:14px 18px;border-top:1px solid var(--line-soft)" class="small text-muted">
            После отметки договор получит статус «завершён», а номер — «свободен».
        </div>
        <?php endif; ?>
    </div>
</div>

<?php layout_end(); ?>
