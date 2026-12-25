<?php
/**
 * Управляющий: просмотр и печать отчёта о доходах гостиницы.
 * Формирование за период с группировкой по категориям номеров,
 * итоговая строка, вывод на печать в формате Excel или HTML.
 */
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/bootstrap.php';
require_login('manager');

$pdo = db();

$from = (string) ($_GET['from'] ?? date('Y-m-01'));
$to = (string) ($_GET['to'] ?? date('Y-m-d'));
if (!strtotime($from)) {
    $from = date('Y-m-01');
}
if (!strtotime($to)) {
    $to = date('Y-m-d');
}
if (strtotime($from) > strtotime($to)) {
    [$from, $to] = [$to, $from];
}
$format = (string) ($_GET['format'] ?? 'html');

/* Данные отчёта: группировка по категориям за период -------------- */
$st = $pdo->prepare(
    'SELECT cat.id, cat.title, cat.price_per_night,
            COUNT(ct.id) AS contracts_cnt,
            COALESCE(SUM(ct.total_amount), 0) AS income
     FROM categories cat
     LEFT JOIN rooms r ON r.category_id = cat.id
     LEFT JOIN contracts ct ON ct.room_id = r.id
         AND ct.contract_date >= ? AND ct.contract_date <= ?
     GROUP BY cat.id, cat.title, cat.price_per_night
     ORDER BY cat.id'
);
$st->execute([$from, $to]);
$rows = $st->fetchAll();

$totalIncome = 0.0;
$totalContracts = 0;
foreach ($rows as $r) {
    $totalIncome += (float) $r['income'];
    $totalContracts += (int) $r['contracts_cnt'];
}

/* Excel (.xls) ---------------------------------------------------- */
if ($format === 'excel') {
    $sheetName = 'Доходы ' . $from . '_' . $to;
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="otchet_dohody_' . $from . '_' . $to . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    ?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<title>Отчёт о доходах</title>
</head>
<body>
<table border="1">
    <tr><th colspan="4">ОТЧЁТ О ДОХОДАХ ГОСТИНИЦЫ «ОЛИМП»</th></tr>
    <tr><td colspan="4">Период: с <?= e(date_ru($from)) ?> по <?= e(date_ru($to)) ?></td></tr>
    <tr>
        <th>Описание категории</th>
        <th>Цена за сутки, ₽</th>
        <th>Количество договоров</th>
        <th>Сумма оплаты, ₽</th>
    </tr>
    <?php foreach ($rows as $r): ?>
    <tr>
        <td><?= e($r['title']) ?></td>
        <td><?= e(number_format((float) $r['price_per_night'], 2, '.', '')) ?></td>
        <td><?= (int) $r['contracts_cnt'] ?></td>
        <td><?= e(number_format((float) $r['income'], 2, '.', '')) ?></td>
    </tr>
    <?php endforeach; ?>
    <tr>
        <th>ИТОГО</th>
        <th></th>
        <th><?= $totalContracts ?></th>
        <th><?= e(number_format($totalIncome, 2, '.', '')) ?></th>
    </tr>
</table>
</body>
</html>
    <?php
    exit;
}

/* HTML-версия для печати ------------------------------------------ */
if ($format === 'print') {
    ?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Отчёт о доходах · <?= e($from) ?> — <?= e($to) ?></title>
<link rel="stylesheet" href="/assets/style.css">
<style>
  body { background: #fff; }
  .print-sheet { max-width: 860px; margin: 0 auto; padding: 34px 20px; }
  .print-toolbar { display: flex; gap: 10px; justify-content: flex-end; padding: 14px 0; }
  .print-sheet table td, .print-sheet table th { padding: 10px 14px; }
</style>
</head>
<body>
<div class="print-sheet">
    <div class="print-toolbar no-print">
        <button class="btn btn--primary" onclick="window.print()"><?= icon('printer') ?> Печать</button>
        <a class="btn btn--ghost" href="/manager/report?from=<?= e($from) ?>&amp;to=<?= e($to) ?>">К отчёту</a>
    </div>
    <div class="report-doc">
        <div class="report-doc__head">
            <div>
                <h2>Отчёт о доходах гостиницы «ОЛИМП»</h2>
                <p>С формой группировки по категориям гостиничных номеров</p>
            </div>
            <div class="report-doc__stamp">
                <strong>Период отчёта</strong>
                <?= e(date_ru($from)) ?> — <?= e(date_ru($to)) ?>
            </div>
        </div>
        <div class="report-meta">
            <div class="report-meta__item"><span>Категорий</span><strong><?= count($rows) ?></strong></div>
            <div class="report-meta__item"><span>Договоров за период</span><strong><?= $totalContracts ?></strong></div>
            <div class="report-meta__item"><span>Общая сумма доходов</span><strong><?= e(money($totalIncome)) ?></strong></div>
            <div class="report-meta__item"><span>Сформирован</span><strong><?= e(date_ru(date('Y-m-d'))) ?></strong></div>
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>Описание категории</th>
                    <th class="right">Цена за сутки</th>
                    <th class="right">Кол-во договоров</th>
                    <th class="right">Сумма оплаты</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-600"><?= e($r['title']) ?></td>
                    <td class="right num"><?= e(money($r['price_per_night'])) ?></td>
                    <td class="right num"><?= (int) $r['contracts_cnt'] ?></td>
                    <td class="right num fw-600"><?= e(money($r['income'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td>ИТОГО</td>
                    <td class="right"></td>
                    <td class="right num"><?= $totalContracts ?></td>
                    <td class="right num"><?= e(money($totalIncome)) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
</body>
</html>
    <?php
    exit;
}

/* Основная страница отчёта ---------------------------------------- */
layout_start(
    'Отчёт о доходах',
    'Доходы гостиницы за период с группировкой по категориям номеров; итоговая строка и вывод на печать.',
    'report'
);
?>

<div class="filter-bar no-print">
    <form method="get" action="/manager/report" style="display:flex;gap:14px;align-items:flex-end;flex-wrap:wrap;flex:1">
        <div class="field">
            <span class="field__label">Период с</span>
            <input class="input" type="date" name="from" value="<?= e($from) ?>">
        </div>
        <div class="field">
            <span class="field__label">по</span>
            <input class="input" type="date" name="to" value="<?= e($to) ?>">
        </div>
        <button class="btn btn--primary" type="submit"><?= icon('chart') ?> Сформировать</button>
        <a class="btn btn--ghost" href="/manager/report?from=<?= e(date('Y-m-01')) ?>&amp;to=<?= e(date('Y-m-d')) ?>">Текущий месяц</a>
    </form>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a class="btn btn--soft" href="/manager/report?from=<?= e($from) ?>&amp;to=<?= e($to) ?>&amp;format=excel">
            <?= icon('sheet') ?> Excel
        </a>
        <a class="btn btn--soft" href="/manager/report?from=<?= e($from) ?>&amp;to=<?= e($to) ?>&amp;format=print">
            <?= icon('doc') ?> HTML-версия
        </a>
        <button class="btn btn--ghost" type="button" onclick="window.print()"><?= icon('printer') ?> Печать</button>
    </div>
</div>

<div class="card">
    <div class="report-doc">
        <div class="report-doc__head">
            <div>
                <h2>Отчёт о доходах гостиницы «ОЛИМП»</h2>
                <p>Сумма оплаты по номерам каждой категории за указанный период</p>
            </div>
            <div class="report-doc__stamp">
                <strong>Период</strong>
                <?= e(date_ru($from)) ?> — <?= e(date_ru($to)) ?>
            </div>
        </div>

        <div class="report-meta">
            <div class="report-meta__item"><span>Категорий в отчёте</span><strong><?= count($rows) ?></strong></div>
            <div class="report-meta__item"><span>Заключено договоров</span><strong><?= $totalContracts ?></strong></div>
            <div class="report-meta__item"><span>Общая сумма доходов</span><strong><?= e(money($totalIncome)) ?></strong></div>
            <div class="report-meta__item"><span>Сформирован</span><strong><?= e(date_ru(date('Y-m-d'))) ?></strong></div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Описание категории</th>
                        <th class="right">Цена за сутки</th>
                        <th class="right">Количество договоров</th>
                        <th class="right">Сумма оплаты</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                    <tr>
                        <td>
                            <div class="fw-600"><?= e($r['title']) ?></div>
                            <div class="small text-muted">категория №<?= (int) $r['id'] ?></div>
                        </td>
                        <td class="right num"><?= e(money($r['price_per_night'])) ?></td>
                        <td class="right num"><?= (int) $r['contracts_cnt'] ?></td>
                        <td class="right num fw-600 <?= (float) $r['income'] > 0 ? '' : 'text-muted' ?>">
                            <?= e(money($r['income'])) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td>ИТОГО ЗА ПЕРИОД</td>
                        <td class="right"></td>
                        <td class="right num"><?= $totalContracts ?> <?= e(plural($totalContracts, 'договор', 'договора', 'договоров')) ?></td>
                        <td class="right num"><?= e(money($totalIncome)) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <?php if ($totalContracts === 0): ?>
        <div class="empty" style="padding:30px 16px;border-top:1px solid var(--line-soft)">
            <div class="empty__art"><?= icon('chart') ?></div>
            <div class="empty__title">За период договоров нет</div>
            <div class="empty__text">Измените период — и отчёт покажет доходы по категориям.</div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php layout_end(); ?>
