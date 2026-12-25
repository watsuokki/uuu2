<?php require 'config.php';
if (@$_SESSION['role'] != 'manager') { header('Location: index.php'); exit; }
if (isset($_GET['exit'])) { session_destroy(); header('Location: index.php'); exit; }
$tab = $_GET['tab'] ?? 'out';
$msg = '';

// Выселение: освободить номер
if (isset($_POST['evict'])) {
  $room = (int)$_POST['room'];
  $conn->query("UPDATE rooms SET status='free' WHERE number=$room");
  $msg = "Гость выселен, номер $room свободен!";
}

// Excel-выгрузка отчета
if (isset($_GET['excel'])) {
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename=otchet.csv');
  echo "\xEF\xBB\xBF"; // BOM для Excel
  echo "Категория;Сумма;Договоров\n";
  $s1 = $_GET['s1']; $s2 = $_GET['s2'];
  $q = $conn->query("SELECT c.description, SUM(k.summa) s, COUNT(*) n FROM contracts k
    JOIN rooms r ON r.number=k.room_number JOIN categories c ON c.id=r.category_id
    WHERE k.contract_date BETWEEN '$s1' AND '$s2' GROUP BY c.id");
  $ts = 0; $tn = 0;
  while ($r = $q->fetch_assoc()) { echo "{$r['description']};{$r['s']};{$r['n']}\n"; $ts += $r['s']; $tn += $r['n']; }
  echo "ИТОГО;$ts;$tn\n"; exit;
}
?>
<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8">
<title>Управляющий</title><link rel="stylesheet" href="style.css"></head>
<body><header><b>Управляющий</b><a href="?exit=1">Выход</a></header>
<div class="wrap"><div class="tabs card">
<a href="?tab=out" class="<?= $tab=='out'?'on':'' ?>">Выселение клиента</a>
<a href="?tab=report" class="<?= $tab=='report'?'on':'' ?>">Отчет о доходах</a>
</div>
<?php if ($msg) echo "<p class='msg'>$msg</p>"; ?>

<?php if ($tab == 'out'): ?>
<div class="card"><h3>Отметка о выселении</h3>
<form method="get" class="noprint"><label>Дата выезда</label>
<input type="date" name="d" value="<?= $_GET['d'] ?? date('Y-m-d') ?>">
<input type="hidden" name="tab" value="out"><button>Показать</button></form>
<table><tr><th>№ дог.</th><th>Номер</th><th>ФИО</th><th>Заезд</th><th>Выезд</th><th></th></tr>
<?php
$d = $_GET['d'] ?? date('Y-m-d');
$q = $conn->query("SELECT k.*, cl.surname, cl.name, cl.patronymic FROM contracts k
  JOIN clients cl ON cl.id=k.client_id WHERE k.date_out='$d'");
while ($r = $q->fetch_assoc()) echo "<tr><td>{$r['id']}</td><td>{$r['room_number']}</td>
  <td>{$r['surname']} {$r['name']} {$r['patronymic']}</td><td>{$r['date_in']}</td><td>{$r['date_out']}</td>
  <td><form method='post'><input type='hidden' name='room' value='{$r['room_number']}'>
  <button name='evict'>Выселить</button></form></td></tr>";
?>
</table></div>

<?php else: ?>
<div class="card"><h3>Отчет о доходах</h3>
<form method="get" class="noprint"><div class="row">
<div><label>С</label><input type="date" name="s1" value="<?= $_GET['s1'] ?? date('Y-m-01') ?>"></div>
<div><label>По</label><input type="date" name="s2" value="<?= $_GET['s2'] ?? date('Y-m-d') ?>"></div>
</div><input type="hidden" name="tab" value="report"><button>Сформировать</button></form>
<?php if (isset($_GET['s1'])): ?>
<table><tr><th>Категория</th><th>Сумма оплаты</th><th>Договоров</th></tr>
<?php
$s1 = $_GET['s1']; $s2 = $_GET['s2'];
$q = $conn->query("SELECT c.description, SUM(k.summa) s, COUNT(*) n FROM contracts k
  JOIN rooms r ON r.number=k.room_number JOIN categories c ON c.id=r.category_id
  WHERE k.contract_date BETWEEN '$s1' AND '$s2' GROUP BY c.id");
$ts = 0; $tn = 0;
while ($r = $q->fetch_assoc()) { echo "<tr><td>{$r['description']}</td><td>{$r['s']} руб.</td><td>{$r['n']}</td></tr>"; $ts += $r['s']; $tn += $r['n']; }
echo "<tr><th>ИТОГО</th><th>$ts руб.</th><th>$tn</th></tr>";
?>
</table>
<p class="noprint"><a class="btn" href="?tab=report&s1=<?= $s1 ?>&s2=<?= $s2 ?>&excel=1">Скачать Excel</a>
<button onclick="window.print()">Печать</button></p>
<?php endif; ?></div>
<?php endif; ?></div></body></html>
