<?php
/** Страница 404. */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
http_response_code(404);
$logged = is_logged_in();

if ($logged) {
    layout_start('Страница не найдена', 'Возможно, ссылка устарела или была введена с ошибкой.', '');
    ?>
    <div class="center-page">
        <div class="card center-card">
            <div class="empty__art"><?= icon('search') ?></div>
            <h1>404 — страница не найдена</h1>
            <p>Проверьте адрес или вернитесь на главную страницу рабочего места.</p>
            <a class="btn btn--primary" href="/dashboard"><?= icon('home') ?> На главную</a>
        </div>
    </div>
    <?php
    layout_end();
    exit;
}
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>404 · <?= e($CONFIG['app']['name']) ?></title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<?php svg_sprite(); ?>
<div class="center-page">
    <div class="card center-card">
        <div class="empty__art"><?= icon('search') ?></div>
        <h1>404 — страница не найдена</h1>
        <p>Войдите в систему, чтобы продолжить работу.</p>
        <a class="btn btn--primary" href="/login">Ко входу <?= icon('arrow') ?></a>
    </div>
</div>
</body>
</html>
