<?php require 'config.php';
if (isset($_SESSION['role'])) {
  header('Location: ' . ($_SESSION['role'] == 'admin' ? 'admin.php' : 'manager.php'));
  exit;
}
$err = '';
if ($_POST) {
  $l = $_POST['login']; $p = $_POST['pass'];
  if ($l == 'admin' && $p == 'admin') { $_SESSION['role'] = 'admin'; header('Location: admin.php'); exit; }
  if ($l == 'manager' && $p == 'manager') { $_SESSION['role'] = 'manager'; header('Location: manager.php'); exit; }
  $err = 'Неверный логин или пароль!';
}
?>
<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8">
<title>Гостиница — Вход</title><link rel="stylesheet" href="style.css"></head>
<body><div class="wrap login"><div class="card">
<h2>Гостиница — Вход</h2>
<?php if ($err) echo "<p class='err'>$err</p>"; ?>
<form method="post">
<label>Логин</label><input name="login" required>
<label>Пароль</label><input type="password" name="pass" required>
<button>Войти</button>
</form>
<p style="font-size:13px;color:#666">admin/admin — администратор<br>manager/manager — управляющий</p>
</div></div></body></html>
