<?php
/** Управляющий: просмотр списка клиентов. */
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/bootstrap.php';
require_login('manager');

$pdo = db();

$q = trim((string) ($_GET['q'] ?? ''));
if ($q !== '') {
    $st = $pdo->prepare(
        'SELECT c.*,
                (SELECT COUNT(*) FROM contracts ct WHERE ct.client_id = c.id) AS stays,
                (SELECT MAX(ct.checkout_date) FROM contracts ct WHERE ct.client_id = c.id) AS last_stay
         FROM clients c
         WHERE c.surname LIKE ? OR c.name LIKE ? OR c.middlename LIKE ?
         ORDER BY c.surname, c.name LIMIT 100'
    );
    $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
    $st->execute([$like, $like, $like]);
} else {
    $st = $pdo->query(
        'SELECT c.*,
                (SELECT COUNT(*) FROM contracts ct WHERE ct.client_id = c.id) AS stays,
                (SELECT MAX(ct.checkout_date) FROM contracts ct WHERE ct.client_id = c.id) AS last_stay
         FROM clients c ORDER BY c.surname, c.name LIMIT 100'
    );
}
$clients = $st->fetchAll();
$total = (int) $pdo->query('SELECT COUNT(*) FROM clients')->fetchColumn();

layout_start(
    'Список клиентов',
    'Просмотр сведений о клиентах гостиницы: паспортные данные, бонусные карты и история проживаний.',
    'clients',
    '<a class="btn btn--ghost" href="/manager/report">' . icon('chart') . ' Отчёт о доходах</a>'
);
?>

<div class="filter-bar">
    <form class="search field--wide" method="get" action="/manager/clients" style="flex:1 1 320px;display:flex;align-items:center;gap:10px">
        <?= icon('search') ?>
        <input class="input" type="search" name="q" value="<?= e($q) ?>"
               placeholder="Поиск по фамилии, имени или отчеству…">
        <button class="btn btn--soft" type="submit">Найти</button>
        <?php if ($q !== ''): ?><a class="btn btn--ghost" href="/manager/clients">Сброс</a><?php endif; ?>
    </form>
    <span class="chip"><?= icon('users', 'icon icon--sm') ?> <?= e(n_clients($total)) ?> в базе</span>
</div>

<div class="card">
    <div class="card__head">
        <div class="card__title"><?= icon('users') ?> Клиенты гостиницы</div>
        <span class="small text-muted">показано <?= count($clients) ?></span>
    </div>
    <div class="card__body card__body--flush">
        <?php if (!$clients): ?>
        <div class="empty">
            <div class="empty__art"><?= icon('users') ?></div>
            <div class="empty__title"><?= $q !== '' ? 'Ничего не найдено' : 'Клиентов пока нет' ?></div>
            <div class="empty__text">
                <?= $q !== '' ? 'По запросу «' . e($q) . '» ничего не найдено. Попробуйте другую фамилию.' : 'Клиенты появятся после регистрации администратором.' ?>
            </div>
        </div>
        <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Клиент</th>
                        <th>Паспортные данные</th>
                        <th>Адрес по прописке</th>
                        <th>Бонусная карта</th>
                        <th>Проживаний</th>
                        <th>Последний выезд</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clients as $c): ?>
                    <tr>
                        <td>
                            <div class="cell-user">
                                <?= monogram($c['surname'], $c['name']) ?>
                                <span class="cell-user__text">
                                    <strong><?= e($c['surname'] . ' ' . $c['name']) ?></strong>
                                    <span><?= e($c['middlename']) ?> · ID #<?= (int) $c['id'] ?></span>
                                </span>
                            </div>
                        </td>
                        <td>
                            <div class="mono"><?= e($c['passport_series'] . ' ' . $c['passport_number']) ?></div>
                            <div class="small text-muted">
                                <?= e($c['passport_issued'] ? date_ru($c['passport_issued']) : 'дата не указана') ?>
                            </div>
                        </td>
                        <td class="small text-muted" style="max-width:250px"><?= e($c['address']) ?></td>
                        <td><?= bonus_badge($c['bonus_card']) ?></td>
                        <td class="num"><?= (int) $c['stays'] ?></td>
                        <td class="num small"><?= $c['last_stay'] ? e(date_ru($c['last_stay'], false)) : '—' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php layout_end(); ?>
