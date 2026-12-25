<?php
/** Доступ запрещён (роль не совпадает). Подключается и из require_login(). */
declare(strict_types=1);
if (!function_exists('role_label')) {
    require dirname(__DIR__) . '/src/bootstrap.php';
}
http_response_code(403);
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Доступ запрещён · <?= e($GLOBALS['CONFIG']['app']['name'] ?? 'ОЛИМП') ?></title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<?php if (function_exists('svg_sprite')) { svg_sprite(); } ?>
<div class="center-page">
    <div class="card center-card">
        <div class="empty__art" style="background: linear-gradient(145deg, #fbecea, #f7f5ee); color: #c0453b;"><?= icon('shield') ?></div>
        <h1>Доступ запрещён</h1>
        <p>Раздел доступен только для роли «<?= e(role_label((string) ($GLOBALS['REQUIRED_ROLE'] ?? ''))) ?>».
           Вы вошли как «<?= e(role_label(user_role())) ?>».</p>
        <a class="btn btn--primary" href="/dashboard"><?= icon('home') ?> На главную</a>
    </div>
</div>
</body>
</html>
