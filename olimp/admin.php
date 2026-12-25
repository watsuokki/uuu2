<?php require 'config.php';
if (@$_SESSION['role'] != 'admin') { header('Location: index.php'); exit; }
if (isset($_GET['exit'])) { session_destroy(); header('Location: index.php'); exit; }
$tab = $_GET['tab'] ?? 'reg';
$msg = $err = '';
$cats = $conn->query("SELECT * FROM categories");

// --- Регистрация клиента ---
if (isset($_POST['reg'])) {
  $f = $_POST;
  // проверки по заданию
  if (in_array('', $f)) $err = 'Заполните все поля!';
  elseif (!preg_match('/^[а-яА-ЯёЁa-zA-Z]+$/u', $f['surname'].$f['name'].$f['patronymic']))
    $err = 'ФИО — только буквы!';
  elseif (!ctype_digit($f['series']) || !ctype_digit($f['number']))
    $err = 'Серия и номер паспорта — только цифры!';
  else {
    $conn->query("INSERT INTO clients (surname,name,patronymic,gender,birth_date,pass_series,pass_number,pass_date,pass_by,address,bonus_card)
      VALUES ('{$f['surname']}','{$f['name']}','{$f['patronymic']}','{$f['gender']}','{$f['birth']}','{$f['series']}','{$f['number']}','{$f['pdate']}','{$f['pby']}','{$f['addr']}','{$f['bonus']}')");
    $msg = 'Клиент зарегистрирован!';
  }
}

// --- Вселение (договор) ---
if (isset($_POST['dogovor'])) {
  $cid = (int)$_POST['client_id']; $room = (int)$_POST['room'];
  $in = $_POST['in']; $out = $_POST['out'];
  $days = (strtotime($out) - strtotime($in)) / 86400;
  if ($days <= 0) $err = 'Дата выезда должна быть позже заезда!';
  else {
    $cl = $conn->query("SELECT * FROM clients WHERE id=$cid")->fetch_assoc();
    $rm = $conn->query("SELECT * FROM rooms WHERE number=$room")->fetch_assoc();
    $sum = $days * $rm['price'] * (1 - discount($cl['bonus_card']));
    $today = date('Y-m-d');
    $conn->query("INSERT INTO contracts (contract_date,client_id,room_number,date_in,date_out,summa)
      VALUES ('$today',$cid,$room,'$in','$out','$sum')");
    $conn->query("UPDATE rooms SET status='busy' WHERE number=$room");
    $msg = "Договор оформлен! Сумма: $sum руб. ($days сут. со скидкой)";
  }
}
?>
<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8">
<title>Администратор</title><link rel="stylesheet" href="style.css"></head>
<body><header><b>Администратор</b><a href="?exit=1">Выход</a></header>
<div class="wrap"><div class="tabs card">
<a href="?tab=reg" class="<?= $tab=='reg'?'on':'' ?>">Регистрация клиента</a>
<a href="?tab=checkin" class="<?= $tab=='checkin'?'on':'' ?>">Вселение гостя</a>
</div>
<?php if ($msg) echo "<p class='msg'>$msg</p>"; if ($err) echo "<p class='err'>$err</p>"; ?>

<?php if ($tab == 'reg'): ?>
<div class="card"><h3>Регистрация клиента</h3>
<form method="post"><div class="row">
<div><label>Фамилия</label><input name="surname" required></div>
<div><label>Имя</label><input name="name" required></div>
<div><label>Отчество</label><input name="patronymic" required></div>
<div><label>Пол</label><select name="gender"><option>М</option><option>Ж</option></select></div>
<div><label>Дата рождения</label><input type="date" name="birth" required></div>
<div><label>Серия паспорта</label><input name="series" required></div>
<div><label>Номер паспорта</label><input name="number" required></div>
<div><label>Дата выдачи</label><input type="date" name="pdate" required></div>
</div>
<label>Кем выдан</label><input name="pby" required>
<label>Адрес прописки</label><input name="addr" required>
<label>Бонусная карта</label><select name="bonus">
<option>отсутствует</option><option>обычная</option><option>золотая</option><option>платиновая</option></select>
<button name="reg">Сохранить</button></form></div>

<?php else: ?>
<div class="card"><h3>Вселение гостя</h3>
<form method="get" class="noprint"><div class="row">
<div><label>Поиск клиента по фамилии</label><input name="s" value="<?= $_GET['s'] ?? '' ?>"></div>
<div><label>Категория</label><select name="cat"><option value="">Все</option>
<?php $cats->data_seek(0); while ($c = $cats->fetch_assoc())
  echo "<option value='{$c['id']}'>{$c['name']}</option>"; ?></select></div>
<div><label>Цена не дороже</label><input type="number" name="max" placeholder="напр. 5000"></div>
<div><label>Мест</label><input type="number" name="pl" min="1" max="4"></div>
</div><input type="hidden" name="tab" value="checkin"><button>Найти</button></form></div>

<div class="card"><form method="post">
<label>Клиент</label><select name="client_id">
<?php
$s = $_GET['s'] ?? '';
$q = $conn->query("SELECT * FROM clients WHERE surname LIKE '%$s%'");
while ($r = $q->fetch_assoc()) echo "<option value='{$r['id']}'>{$r['surname']} {$r['name']} ({$r['bonus_card']})</option>";
?>
</select>
<label>Свободный номер</label><select name="room">
<?php
$w = "status='free'";
if (!empty($_GET['cat'])) $w .= " AND category_id=" . (int)$_GET['cat'];
if (!empty($_GET['max'])) $w .= " AND price<=" . (float)$_GET['max'];
if (!empty($_GET['pl'])) $w .= " AND places=" . (int)$_GET['pl'];
$q = $conn->query("SELECT rooms.*, categories.name FROM rooms JOIN categories ON categories.id=rooms.category_id WHERE $w");
while ($r = $q->fetch_assoc()) echo "<option value='{$r['number']}'>№{$r['number']} | {$r['name']} | {$r['description']} | {$r['price']} руб. | мест: {$r['places']}</option>";
?>
</select><div class="row">
<div><label>Дата заезда</label><input type="date" name="in" required></div>
<div><label>Дата выезда</label><input type="date" name="out" required></div>
</div><button name="dogovor">Оформить договор</button></form>
<p style="font-size:13px">Сумма = (выезд − заезд) × цена − скидка: обычная 1%, золотая 3%, платиновая 5%</p>
</div>
<?php endif; ?></div></body></html>
