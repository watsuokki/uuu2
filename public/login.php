<?php
/** Страница входа в систему. */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

if (is_logged_in()) {
    redirect('/dashboard');
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = trim((string) ($_POST['login'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if ($login === '' || $password === '') {
        $error = 'Заполните логин и пароль.';
    } elseif (try_login($login, $password)) {
        flash_set('success', 'Добро пожаловать! Вы вошли как ' . role_label(user_role()) . '.');
        redirect('/dashboard');
    } else {
        $error = 'Неверный логин или пароль. Проверьте введённые данные.';
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Вход · <?= e($CONFIG['app']['name']) ?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%230C3B32'/%3E%3Cpath d='M9 23V15a7 7 0 0 1 14 0v8' stroke='%23D9B45B' stroke-width='2.6' fill='none' stroke-linecap='round'/%3E%3Cpath d='M7 23h18' stroke='%23D9B45B' stroke-width='2.6' stroke-linecap='round'/%3E%3C/svg%3E">
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<?php svg_sprite(); ?>
<div class="auth">
    <div class="auth__art">
        <div class="auth__brand">
            <span class="brand__mark" aria-hidden="true">
                <svg viewBox="0 0 32 32"><path d="M9 23V15a7 7 0 0 1 14 0v8" stroke="url(#g-gold)" stroke-width="2.6" fill="none" stroke-linecap="round"/><path d="M7 23h18" stroke="url(#g-gold)" stroke-width="2.6" stroke-linecap="round"/></svg>
            </span>
            <span class="brand__text">
                <span class="brand__name"><?= e($CONFIG['app']['name']) ?></span>
                <span class="brand__sub">гостиница</span>
            </span>
        </div>

        <div>
            <h2 class="auth__headline">Управление гостиницей — <em>просто и точно</em></h2>
            <p class="auth__lead">
                Регистрация клиентов, бронирование номеров, отметки о выселении
                и отчётность о доходах — в одной информационной системе.
            </p>
            <div class="auth__features">
                <div class="auth__feature"><?= icon('users') ?><span>Клиенты, паспортные данные и бонусные карты</span></div>
                <div class="auth__feature"><?= icon('key') ?><span>Договоры с автоматическим расчётом и скидками</span></div>
                <div class="auth__feature"><?= icon('chart') ?><span>Отчёт о доходах с группировкой по категориям</span></div>
            </div>
        </div>

        <div class="auth__foot">
            <?= icon('shield', 'icon icon--sm') ?>
            <span>МД.05 · Проектирование и разработка информационных систем · БД OLIMP_1</span>
        </div>
    </div>

    <div class="auth__form-side">
        <div class="auth__card">
            <div class="auth__card-head">
                <h1>Вход в систему</h1>
                <p>Введите учётные данные сотрудника гостиницы</p>
            </div>

            <?php if ($error): ?>
            <div class="alert alert--error" data-alert>
                <?= icon('alert') ?><span><?= e($error) ?></span>
                <button class="alert__close" type="button" data-alert-close aria-label="Закрыть">×</button>
            </div>
            <?php endif; ?>

            <form class="auth__fields" method="post" autocomplete="off">
                <?= csrf_field() ?>
                <label class="field">
                    <span class="field__label">Логин</span>
                    <input class="input<?= $error ? ' is-error' : '' ?>" type="text" name="login"
                           value="<?= e($_POST['login'] ?? '') ?>" placeholder="admin" autofocus required>
                </label>
                <label class="field">
                    <span class="field__label">Пароль</span>
                    <input class="input<?= $error ? ' is-error' : '' ?>" type="password" name="password"
                           placeholder="••••••••" required>
                </label>
                <button class="btn btn--primary btn--lg btn--block" type="submit">
                    Войти <?= icon('arrow') ?>
                </button>
            </form>

            <div class="auth__demo">
                <div class="auth__demo-title"><?= icon('key', 'icon icon--sm') ?><span>Учётные записи для демонстрации</span></div>
                <div>Администратор: <strong>admin</strong> / <strong>admin</strong></div>
                <div>Управляющий: <strong>manager</strong> / <strong>manager</strong></div>
            </div>
        </div>
    </div>
</div>
<script src="/assets/app.js"></script>
</body>
</html>
