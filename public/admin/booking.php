<?php
/**
 * Администратор: оформление договора на проживание.
 * 1) быстрый поиск клиента по фамилии;
 * 2) выбор свободного номера с фильтрацией (категория, номер, места, цена);
 * 3) даты въезда/выезда;
 * 4) расчёт стоимости со скидкой бонусной карты;
 * 5) фиксация договора и смена статуса номера.
 */
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/bootstrap.php';
require_login('admin');

$pdo = db();
$today = date('Y-m-d');
$defaultIn = date('Y-m-d', strtotime('+1 day'));
$defaultOut = date('Y-m-d', strtotime('+2 days'));

$errors = [];
$post = [
    'action' => 'create',
    'q' => '', 'fc' => '', 'fn' => '', 'fs' => '', 'fp' => '',
    'client_id' => '', 'room_id' => '',
    'checkin' => $defaultIn, 'checkout' => $defaultOut,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($post as $key => $default) {
        $post[$key] = trim((string) ($_POST[$key] ?? $default));
    }
    $action = $post['action'] === 'search' || $post['action'] === 'filters'
        ? $post['action'] : 'create';
} else {
    $action = '';
}

/* --- Сохранение договора -------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $post['action'] === 'create') {
    csrf_check();

    $clientId = (int) $post['client_id'];
    $roomId = (int) $post['room_id'];
    $checkin = $post['checkin'];
    $checkout = $post['checkout'];

    $client = null;
    if ($clientId > 0) {
        $st = $pdo->prepare('SELECT * FROM clients WHERE id = ?');
        $st->execute([$clientId]);
        $client = $st->fetch() ?: null;
    }
    if (!$client) {
        $errors[] = 'Выберите клиента (шаг 1 — быстрый поиск по фамилии).';
    }

    $room = null;
    if ($roomId > 0) {
        $st = $pdo->prepare(
            'SELECT r.*, c.title AS category_title, c.price_per_night
             FROM rooms r JOIN categories c ON c.id = r.category_id WHERE r.id = ?'
        );
        $st->execute([$roomId]);
        $room = $st->fetch() ?: null;
    }
    if (!$room) {
        $errors[] = 'Выберите свободный номер (шаг 2).';
    } elseif ($room['status'] !== 'свободен') {
        $errors[] = 'Номер ' . $room['number'] . ' уже занят — выберите другой.';
    }

    if (!$checkin || !strtotime($checkin)) {
        $errors[] = 'Укажите дату въезда.';
    }
    if (!$checkout || !strtotime($checkout)) {
        $errors[] = 'Укажите дату выезда.';
    }
    if ($checkin && $checkout && strtotime($checkin) && strtotime($checkout)) {
        if (strtotime($checkin) < strtotime($today)) {
            $errors[] = 'Дата въезда не может быть раньше сегодняшней.';
        }
        if (strtotime($checkout) <= strtotime($checkin)) {
            $errors[] = 'Дата выезда должна быть позже даты въезда (минимум 1 сутки).';
        }
    }

    if (!$errors) {
        $calc = calc_contract($checkin, $checkout, (float) $room['price_per_night'], $client['bonus_card']);

        $stmt = $pdo->prepare(
            'INSERT INTO contracts
                (client_id, room_id, contract_date, checkin_date, checkout_date,
                 base_amount, discount_pct, total_amount, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'активен\')'
        );
        $stmt->execute([
            $clientId, $roomId, $today, $checkin, $checkout,
            $calc['base'], $calc['pct'], $calc['total'],
        ]);
        $contractId = (int) $pdo->lastInsertId();

        // Изменение статуса гостиничного номера: свободен → занят
        $pdo->prepare("UPDATE rooms SET status = 'занят' WHERE id = ?")->execute([$roomId]);

        $disc = $calc['pct'] > 0 ? ' (скидка ' . $calc['pct'] . '% — ' . $client['bonus_card'] . ' карта)' : '';
        flash_set(
            'success',
            'Договор №' . $contractId . ' успешно заключён: ' . $client['surname'] . ' ' . $client['name']
            . ', номер ' . $room['number'] . ', ' . $calc['nights'] . ' '
            . plural($calc['nights'], 'сутки', 'суток', 'суток')
            . ', сумма оплаты ' . money($calc['total']) . $disc
            . '. Номер переведён в статус «занят».'
        );
        redirect('/admin/booking');
    }
}

/* --- Список клиентов (быстрый поиск по фамилии) --------------------------- */
$q = $post['q'];
if ($q !== '') {
    $st = $pdo->prepare(
        'SELECT * FROM clients WHERE surname LIKE ? OR name LIKE ?
         ORDER BY surname, name LIMIT 30'
    );
    $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
    $st->execute([$like, $like]);
} else {
    $st = $pdo->query('SELECT * FROM clients ORDER BY surname, name LIMIT 30');
}
$foundClients = $st->fetchAll();

/* --- Свободные номера + фильтры ------------------------------------------- */
$where = ["r.status = 'свободен'"];
$params = [];
if ($post['fc'] !== '') {
    $where[] = 'r.category_id = ?';
    $params[] = (int) $post['fc'];
}
if ($post['fn'] !== '') {
    $where[] = 'r.number LIKE ?';
    $params[] = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $post['fn']) . '%';
}
if ($post['fs'] !== '') {
    $where[] = 'r.seats >= ?';
    $params[] = (int) $post['fs'];
}
if ($post['fp'] !== '') {
    $where[] = 'c.price_per_night <= ?';
    $params[] = (float) $post['fp'];
}
$st = $pdo->prepare(
    'SELECT r.*, c.title AS category_title, c.price_per_night, c.id AS cat_id
     FROM rooms r JOIN categories c ON c.id = r.category_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY c.price_per_night, r.number'
);
$st->execute($params);
$rooms = $st->fetchAll();

$categories = $pdo->query('SELECT * FROM categories ORDER BY price_per_night')->fetchAll();

$selectedClient = (int) $post['client_id'];
$selectedRoom = (int) $post['room_id'];

layout_start(
    'Оформление договора',
    'Поиск клиента по фамилии → свободные номера с фильтрами → даты и расчёт со скидкой → фиксация в базе данных.',
    'booking'
);
?>

<form method="post" id="booking-form">
    <?= csrf_field() ?>
    <input type="hidden" name="client_id" id="client-id-input" value="<?= $selectedClient ?: '' ?>">
    <input type="hidden" name="room_id" id="room-id-input" value="<?= $selectedRoom ?: '' ?>">

    <div class="steps no-print">
        <span class="step is-active"><span class="step__n">1</span> Клиент</span>
        <span class="step is-active"><span class="step__n">2</span> Номер</span>
        <span class="step is-active"><span class="step__n">3</span> Даты и расчёт</span>
        <span class="step"><span class="step__n">4</span> Подтверждение</span>
    </div>

    <?php if ($errors): ?>
    <div class="alert alert--error">
        <?= icon('alert') ?>
        <span><?= e(implode(' ', $errors)) ?></span>
        <button class="alert__close" type="button" data-alert-close aria-label="Закрыть">×</button>
    </div>
    <?php endif; ?>

    <div class="grid grid--sidebar">
        <div>
            <!-- Шаг 1: клиент -->
            <div class="card mb-24">
                <div class="card__head">
                    <div class="card__title"><?= icon('users') ?> Шаг 1 · Клиент</div>
                    <span class="chip">быстрый поиск по фамилии</span>
                </div>
                <div class="card__body">
                    <div class="filter-bar" style="margin-bottom:16px;box-shadow:none;border:0;padding:0;background:transparent">
                        <div class="field field--wide">
                            <span class="field__label">Фамилия (или имя) клиента</span>
                            <div class="search">
                                <?= icon('search') ?>
                                <input class="input" type="text" name="q" id="client-q"
                                       value="<?= e($q) ?>" placeholder="Например: Иванов">
                            </div>
                        </div>
                        <button class="btn btn--soft" type="submit" name="action" value="search">Найти</button>
                    </div>

                    <?php if (!$foundClients): ?>
                    <div class="empty" style="padding:26px 12px">
                        <div class="empty__art"><?= icon('search') ?></div>
                        <div class="empty__title">Клиенты не найдены</div>
                        <div class="empty__text">
                            <?= $q !== '' ? 'Уточните фамилию или зарегистрируйте нового клиента.' : 'Клиенты не зарегистрированы.' ?>
                            <div class="mt-10"><a class="btn btn--soft btn--sm" href="/admin/clients"><?= icon('plus') ?> Регистрация клиента</a></div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="pick-list" id="client-picks">
                        <?php foreach ($foundClients as $c): ?>
                        <label class="pick">
                            <input type="radio" name="client_id" value="<?= (int) $c['id'] ?>"
                                   data-card="<?= e($c['bonus_card']) ?>"
                                   data-fio="<?= e($c['surname'] . ' ' . $c['name'] . ' ' . $c['middlename']) ?>"
                                   <?= $selectedClient === (int) $c['id'] ? 'checked' : '' ?>>
                            <?= monogram($c['surname'], $c['name']) ?>
                            <span class="pick__body">
                                <span class="pick__title">
                                    <?= e($c['surname'] . ' ' . $c['name'] . ' ' . $c['middlename']) ?>
                                    <?= bonus_badge($c['bonus_card']) ?>
                                </span>
                                <span class="pick__meta">
                                    Паспорт <?= e($c['passport_series'] . ' ' . $c['passport_number']) ?>
                                    · ID #<?= (int) $c['id'] ?>
                                </span>
                            </span>
                            <span class="pick__price">
                                <?= bonus_cards()[$c['bonus_card']] > 0 ? '−' . bonus_cards()[$c['bonus_card']] . '%' : '0%' ?>
                                <span>скидка</span>
                            </span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($q === '' && count($foundClients) >= 30): ?>
                    <p class="small text-muted mt-10">Показаны первые 30 клиентов — уточните фамилию для точного поиска.</p>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Шаг 2: номера -->
            <div class="card mb-24">
                <div class="card__head">
                    <div class="card__title"><?= icon('bed') ?> Шаг 2 · Свободные номера</div>
                    <span class="chip"><?= count($rooms) ?> <?= e(plural(count($rooms), 'номер', 'номера', 'номеров')) ?> найдено</span>
                </div>
                <div class="card__body">
                    <div class="filter-bar" id="room-filter-form" style="box-shadow:none;margin-bottom:16px">
                        <div class="field">
                            <span class="field__label">Категория</span>
                            <select class="select" name="fc" id="f-category">
                                <option value="">Все категории</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" <?= $post['fc'] === (string) $cat['id'] ? 'selected' : '' ?>>
                                    <?= e($cat['title']) ?> · <?= e(money($cat['price_per_night'])) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <span class="field__label">Номер комнаты</span>
                            <input class="input" type="text" name="fn" id="f-number" value="<?= e($post['fn']) ?>" placeholder="напр. 201">
                        </div>
                        <div class="field">
                            <span class="field__label">Мест, от</span>
                            <input class="input" type="number" name="fs" id="f-seats" min="1" max="10"
                                   value="<?= e($post['fs']) ?>" placeholder="2">
                        </div>
                        <div class="field">
                            <span class="field__label">Цена до, ₽/сут</span>
                            <input class="input" type="number" name="fp" id="f-price" min="0" step="100"
                                   value="<?= e($post['fp']) ?>" placeholder="6000">
                        </div>
                        <button class="btn btn--soft" type="submit" name="action" value="filters"><?= icon('filter') ?> Применить</button>
                    </div>

                    <?php if (!$rooms): ?>
                    <div class="empty" id="room-picks-empty">
                        <div class="empty__art"><?= icon('bed') ?></div>
                        <div class="empty__title">Подходящих номеров нет</div>
                        <div class="empty__text">Измените критерии фильтрации или дождитесь освобождения номеров.</div>
                    </div>
                    <?php else: ?>
                    <div class="pick-list" id="room-picks">
                        <?php foreach ($rooms as $r): ?>
                        <label class="pick"
                               data-category="<?= (int) $r['cat_id'] ?>"
                               data-number="<?= e($r['number']) ?>"
                               data-seats="<?= (int) $r['seats'] ?>"
                               data-price="<?= e((string) $r['price_per_night']) ?>">
                            <input type="radio" name="room_id" value="<?= (int) $r['id'] ?>"
                                   data-price="<?= e((string) $r['price_per_night']) ?>"
                                   <?= $selectedRoom === (int) $r['id'] ? 'checked' : '' ?>>
                            <span class="pick__body">
                                <span class="pick__title">
                                    Номер <?= e($r['number']) ?>
                                    <span class="badge badge--neutral"><?= e($r['category_title']) ?></span>
                                    <span class="text-muted small"><?= (int) $r['seats'] ?> <?= e(plural((int) $r['seats'], 'место', 'места', 'мест')) ?></span>
                                </span>
                                <span class="pick__meta"><?= e($r['description']) ?></span>
                            </span>
                            <span class="pick__price">
                                <?= e(number_format((float) $r['price_per_night'], 0, ',', ' ')) ?> ₽
                                <span>за сутки</span>
                            </span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="small text-muted mt-10" id="room-picks-empty" style="display:none">
                        Подходящих номеров не найдено — измените фильтры.
                    </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Шаг 3: даты -->
            <div class="card">
                <div class="card__head">
                    <div class="card__title"><?= icon('calendar') ?> Шаг 3 · Даты пребывания</div>
                    <span class="chip">формула: (выезд − заезд) × цена</span>
                </div>
                <div class="card__body">
                    <div class="form-grid">
                        <label class="field">
                            <span class="field__label">Дата въезда<span class="req">*</span></span>
                            <input class="input" type="date" name="checkin" id="checkin"
                                   min="<?= e($today) ?>" value="<?= e($post['checkin']) ?>" required>
                        </label>
                        <label class="field">
                            <span class="field__label">Дата выезда<span class="req">*</span></span>
                            <input class="input" type="date" name="checkout" id="checkout"
                                   min="<?= e($defaultIn) ?>" value="<?= e($post['checkout']) ?>" required>
                        </label>
                    </div>
                    <p class="small text-muted mt-10">
                        Стоимость = количество суток × цена за сутки; скидка бонусной карты
                        (обычная 1%, золотая 3%, платиновая 5%) применяется к итоговой сумме.
                    </p>
                    <div class="form-actions">
                        <button class="btn btn--gold btn--lg" type="submit" name="action" value="create">
                            <?= icon('check') ?> Оформить договор
                        </button>
                        <span class="form-note">Данные будут зафиксированы в базе OLIMP_1</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Панель расчёта -->
        <aside>
            <div class="totals">
                <div class="totals__title">Расчёт стоимости</div>
                <div class="totals__row">
                    <span>Клиент</span>
                    <strong id="out-client">не выбран</strong>
                </div>
                <div class="totals__row">
                    <span>Номер</span>
                    <strong id="out-room">не выбран</strong>
                </div>
                <div class="totals__row">
                    <span>Сутки</span>
                    <strong id="out-nights">—</strong>
                </div>
                <div class="totals__row">
                    <span>Стоимость без скидки</span>
                    <strong id="out-base">—</strong>
                </div>
                <div class="totals__row">
                    <span>Скидка карты</span>
                    <strong id="out-discount">—</strong>
                </div>
                <div class="totals__row totals__row--grand">
                    <span>К оплате</span>
                    <strong id="out-total">—</strong>
                </div>
                <p class="totals__hint" id="totals-hint">Выберите номер и укажите даты пребывания</p>
            </div>
        </aside>
    </div>
</form>

<script>
/* Подпись выбранного клиента/номера в панели расчёта + синхронизация скрытых полей */
(function () {
  var form = document.getElementById('booking-form');
  if (!form) return;
  var clientInput = document.getElementById('client-id-input');
  var roomInput = document.getElementById('room-id-input');

  function sync() {
    var client = form.querySelector('input[name="client_id"]:checked');
    var room = form.querySelector('input[name="room_id"]:checked');
    clientInput.value = client ? client.value : '';
    roomInput.value = room ? room.value : '';

    var outClient = document.getElementById('out-client');
    if (outClient) {
      outClient.textContent = client ? (client.getAttribute('data-fio') || 'выбран') : 'не выбран';
    }
    var outRoom = document.getElementById('out-room');
    if (outRoom) {
      if (room) {
        var label = room.closest('.pick');
        var title = label ? label.querySelector('.pick__title') : null;
        outRoom.textContent = title ? title.textContent.trim().replace(/\s+/g, ' ').slice(0, 42) : 'выбран';
      } else {
        outRoom.textContent = 'не выбран';
      }
    }
  }
  form.addEventListener('change', sync);
  sync();
})();
</script>

<?php layout_end(); ?>
