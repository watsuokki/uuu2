<?php
/**
 * Администратор: регистрация клиента и быстрый поиск по фамилии.
 * Функция администратора по заданию (регистрация клиента).
 */
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/bootstrap.php';
require_login('admin');

$pdo = db();
$errors = [];
$values = [
    'surname' => '', 'name' => '', 'middlename' => '',
    'reg_date' => date('Y-m-d'),
    'passport_series' => '', 'passport_number' => '',
    'passport_issued' => '', 'passport_issued_by' => '', 'address' => '',
    'bonus_card' => 'нет',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($values as $key => $default) {
        $values[$key] = trim((string) ($_POST[$key] ?? $default));
    }

    if ($values['surname'] === '') {
        $errors['surname'] = 'Укажите фамилию клиента.';
    } elseif (!preg_match('/^[А-Яа-яЁёA-Za-z\-]{2,60}$/u', $values['surname'])) {
        $errors['surname'] = 'Фамилия: 2–60 букв (допустимы дефис).';
    }
    if ($values['name'] === '') {
        $errors['name'] = 'Укажите имя клиента.';
    } elseif (!preg_match('/^[А-Яа-яЁёA-Za-z\-]{2,60}$/u', $values['name'])) {
        $errors['name'] = 'Имя: 2–60 букв (допустимы дефис).';
    }
    if ($values['middlename'] !== '' && !preg_match('/^[А-Яа-яЁёA-Za-z\-]{2,60}$/u', $values['middlename'])) {
        $errors['middlename'] = 'Отчество: 2–60 букв.';
    }
    if ($values['reg_date'] === '') {
        $errors['reg_date'] = 'Укажите дату регистрации.';
    }
    if ($values['passport_series'] === '' || !preg_match('/^\d{4,10}$/', $values['passport_series'])) {
        $errors['passport_series'] = 'Серия: от 4 до 10 цифр.';
    }
    if ($values['passport_number'] === '' || !preg_match('/^\d{4,10}$/', $values['passport_number'])) {
        $errors['passport_number'] = 'Номер: от 4 до 10 цифр.';
    }
    if ($values['passport_issued'] !== '' && !strtotime($values['passport_issued'])) {
        $errors['passport_issued'] = 'Некорректная дата выдачи.';
    }
    if ($values['passport_issued_by'] === '') {
        $errors['passport_issued_by'] = 'Укажите, кем выдан паспорт.';
    }
    if ($values['address'] === '') {
        $errors['address'] = 'Укажите адрес по прописке.';
    }
    if (!array_key_exists($values['bonus_card'], bonus_cards())) {
        $errors['bonus_card'] = 'Выберите бонусную карту из списка.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO clients
                (surname, name, middlename, reg_date, passport_series, passport_number,
                 passport_issued, passport_issued_by, address, bonus_card)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $values['surname'], $values['name'], $values['middlename'], $values['reg_date'],
            $values['passport_series'], $values['passport_number'],
            $values['passport_issued'] ?: null, $values['passport_issued_by'],
            $values['address'], $values['bonus_card'],
        ]);
        $newId = (int) $pdo->lastInsertId();
        flash_set(
            'success',
            'Клиент ' . $values['surname'] . ' ' . $values['name'] . ' успешно зарегистрирован'
            . ' (ID #' . $newId . '). Сведения зафиксированы в базе данных.'
        );
        redirect('/admin/clients');
    }
}

// Быстрый поиск клиента по фамилии
$q = trim((string) ($_GET['q'] ?? ''));
if ($q !== '') {
    $stmt = $pdo->prepare(
        'SELECT * FROM clients
         WHERE surname LIKE ? OR name LIKE ? OR middlename LIKE ?
         ORDER BY surname, name LIMIT 50'
    );
    $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
    $stmt->execute([$like, $like, $like]);
} else {
    $stmt = $pdo->query('SELECT * FROM clients ORDER BY id DESC LIMIT 50');
}
$clients = $stmt->fetchAll();

$actions = '<a class="btn btn--soft" href="/admin/booking">' . icon('key') . ' Оформить договор</a>';

layout_start(
    'Клиенты гостиницы',
    'Регистрация клиента: паспортные данные и бонусная карта выбираются из формы; поиск по фамилии — в один клик.',
    'clients',
    $actions
);
?>

<div class="grid grid--sidebar">
    <div>
        <div class="card mb-24">
            <div class="card__head">
                <div class="card__title"><?= icon('plus') ?> Регистрация клиента</div>
                <span class="chip">шаг 1 · создание карточки</span>
            </div>
            <div class="card__body">
                <?php if ($errors): ?>
                <div class="alert alert--error">
                    <?= icon('alert') ?>
                    <span>Проверьте выделенные поля: <?= e(implode(' ', $errors)) ?></span>
                </div>
                <?php endif; ?>

                <form method="post" autocomplete="off">
                    <?= csrf_field() ?>
                    <div class="form-grid form-grid--3">
                        <label class="field">
                            <span class="field__label">Фамилия<span class="req">*</span></span>
                            <input class="input<?= isset($errors['surname']) ? ' is-error' : '' ?>"
                                   type="text" name="surname" value="<?= e($values['surname']) ?>"
                                   placeholder="Иванов" required>
                            <?php if (isset($errors['surname'])): ?><span class="field__hint text-danger"><?= e($errors['surname']) ?></span><?php endif; ?>
                        </label>
                        <label class="field">
                            <span class="field__label">Имя<span class="req">*</span></span>
                            <input class="input<?= isset($errors['name']) ? ' is-error' : '' ?>"
                                   type="text" name="name" value="<?= e($values['name']) ?>"
                                   placeholder="Сергей" required>
                            <?php if (isset($errors['name'])): ?><span class="field__hint text-danger"><?= e($errors['name']) ?></span><?php endif; ?>
                        </label>
                        <label class="field">
                            <span class="field__label">Отчество</span>
                            <input class="input<?= isset($errors['middlename']) ? ' is-error' : '' ?>"
                                   type="text" name="middlename" value="<?= e($values['middlename']) ?>"
                                   placeholder="Петрович">
                            <?php if (isset($errors['middlename'])): ?><span class="field__hint text-danger"><?= e($errors['middlename']) ?></span><?php endif; ?>
                        </label>

                        <label class="field">
                            <span class="field__label">Дата регистрации<span class="req">*</span></span>
                            <input class="input<?= isset($errors['reg_date']) ? ' is-error' : '' ?>"
                                   type="date" name="reg_date" value="<?= e($values['reg_date']) ?>">
                            <?php if (isset($errors['reg_date'])): ?><span class="field__hint text-danger"><?= e($errors['reg_date']) ?></span><?php endif; ?>
                        </label>
                        <label class="field">
                            <span class="field__label">Серия паспорта<span class="req">*</span></span>
                            <input class="input<?= isset($errors['passport_series']) ? ' is-error' : '' ?>"
                                   type="text" name="passport_series" inputmode="numeric"
                                   value="<?= e($values['passport_series']) ?>" placeholder="4012" maxlength="10">
                            <?php if (isset($errors['passport_series'])): ?><span class="field__hint text-danger"><?= e($errors['passport_series']) ?></span><?php endif; ?>
                        </label>
                        <label class="field">
                            <span class="field__label">Номер паспорта<span class="req">*</span></span>
                            <input class="input<?= isset($errors['passport_number']) ? ' is-error' : '' ?>"
                                   type="text" name="passport_number" inputmode="numeric"
                                   value="<?= e($values['passport_number']) ?>" placeholder="567891" maxlength="10">
                            <?php if (isset($errors['passport_number'])): ?><span class="field__hint text-danger"><?= e($errors['passport_number']) ?></span><?php endif; ?>
                        </label>

                        <label class="field">
                            <span class="field__label">Дата выдачи</span>
                            <input class="input<?= isset($errors['passport_issued']) ? ' is-error' : '' ?>"
                                   type="date" name="passport_issued" value="<?= e($values['passport_issued']) ?>">
                            <?php if (isset($errors['passport_issued'])): ?><span class="field__hint text-danger"><?= e($errors['passport_issued']) ?></span><?php endif; ?>
                        </label>
                        <label class="field span-2">
                            <span class="field__label">Кем выдан паспорт<span class="req">*</span></span>
                            <input class="input<?= isset($errors['passport_issued_by']) ? ' is-error' : '' ?>"
                                   type="text" name="passport_issued_by"
                                   value="<?= e($values['passport_issued_by']) ?>"
                                   placeholder="ОУФМС России по г. Москве">
                            <?php if (isset($errors['passport_issued_by'])): ?><span class="field__hint text-danger"><?= e($errors['passport_issued_by']) ?></span><?php endif; ?>
                        </label>

                        <label class="field span-2">
                            <span class="field__label">Адрес по прописке<span class="req">*</span></span>
                            <input class="input<?= isset($errors['address']) ? ' is-error' : '' ?>"
                                   type="text" name="address" value="<?= e($values['address']) ?>"
                                   placeholder="г. Москва, ул. Тверская, д. 12, кв. 45">
                            <?php if (isset($errors['address'])): ?><span class="field__hint text-danger"><?= e($errors['address']) ?></span><?php endif; ?>
                        </label>
                        <label class="field">
                            <span class="field__label">Бонусная карта<span class="req">*</span></span>
                            <select class="select<?= isset($errors['bonus_card']) ? ' is-error' : '' ?>" name="bonus_card">
                                <?php foreach (bonus_cards() as $card => $pct): ?>
                                <option value="<?= e($card) ?>"<?= $values['bonus_card'] === $card ? ' selected' : '' ?>>
                                    <?= e($card === 'нет' ? 'Отсутствует' : ucfirst($card)) ?><?= $pct > 0 ? ' — скидка ' . $pct . '%' : '' ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="field__hint">Скидка применяется при расчёте стоимости проживания</span>
                        </label>
                    </div>

                    <div class="form-actions">
                        <button class="btn btn--primary" type="submit"><?= icon('check') ?> Зарегистрировать клиента</button>
                        <span class="form-note">Поля со звёздочкой обязательны</span>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <div class="card__title"><?= icon('users') ?> Клиенты гостиницы</div>
                <form class="search" method="get" action="/admin/clients" style="min-width:min(300px,100%)">
                    <?= icon('search') ?>
                    <input class="input" type="search" name="q" value="<?= e($q) ?>"
                           placeholder="Быстрый поиск по фамилии…">
                    <button class="btn btn--soft btn--sm" type="submit" style="margin-left:8px">Найти</button>
                    <?php if ($q !== ''): ?><a class="btn btn--ghost btn--sm" href="/admin/clients">Сброс</a><?php endif; ?>
                </form>
            </div>
            <div class="card__body card__body--flush">
                <?php if (!$clients): ?>
                <div class="empty">
                    <div class="empty__art"><?= icon('users') ?></div>
                    <div class="empty__title"><?= $q !== '' ? 'Ничего не найдено' : 'Клиентов ещё нет' ?></div>
                    <div class="empty__text">
                        <?= $q !== ''
                            ? 'По запросу «' . e($q) . '» клиентов не найдено. Попробуйте другую часть фамилии.'
                            : 'Зарегистрируйте первого клиента — форма выше.' ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Клиент</th>
                                <th>Паспорт</th>
                                <th>Адрес по прописке</th>
                                <th>Бонусная карта</th>
                                <th>Регистрация</th>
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
                                <td class="mono"><?= e($c['passport_series'] . ' ' . $c['passport_number']) ?></td>
                                <td class="small text-muted" style="max-width:260px"><?= e($c['address']) ?></td>
                                <td><?= bonus_badge($c['bonus_card']) ?></td>
                                <td class="num small"><?= e(date_ru($c['reg_date'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($q !== ''): ?>
                <div style="padding:12px 18px;border-top:1px solid var(--line-soft)" class="small text-muted">
                    Найдено: <?= count($clients) ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <aside class="grid" style="gap:18px">
        <div class="card">
            <div class="card__head">
                <div class="card__title"><?= icon('shield') ?> Бонусные карты</div>
            </div>
            <div class="card__body">
                <div class="pick-list">
                    <div class="pick" style="cursor:default">
                        <span class="pick__body">
                            <span class="pick__title">Обычная <span class="badge badge--neutral">−1%</span></span>
                            <span class="pick__meta">Стандартная скидка постоянного гостя</span>
                        </span>
                    </div>
                    <div class="pick" style="cursor:default">
                        <span class="pick__body">
                            <span class="pick__title">Золотая <span class="badge badge--gold">−3%</span></span>
                            <span class="pick__meta">Для гостей с историей проживаний</span>
                        </span>
                    </div>
                    <div class="pick" style="cursor:default">
                        <span class="pick__body">
                            <span class="pick__title">Платиновая <span class="badge badge--violet">−5%</span></span>
                            <span class="pick__meta">Максимальная скидка гостиницы</span>
                        </span>
                    </div>
                </div>
                <p class="small text-muted mt-16">
                    Скидка карты применяется к полной стоимости проживания
                    при заключении договора.
                </p>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <div class="card__title"><?= icon('key') ?> Дальше — договор</div>
            </div>
            <div class="card__body">
                <p class="small text-muted">
                    После регистрации клиента оформьте договор на проживание:
                    быстрый поиск по фамилии, выбор свободного номера и расчёт
                    стоимости со скидкой.
                </p>
                <a class="btn btn--gold btn--block mt-16" href="/admin/booking">Оформить договор <?= icon('arrow') ?></a>
            </div>
        </div>
    </aside>
</div>

<?php layout_end(); ?>
