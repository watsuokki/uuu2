<?php
// Проверка подключения к MySQL. Открой http://olimp/db_test.php
mysqli_report(MYSQLI_REPORT_OFF);
echo "<h2>Проверка MySQL</h2>";
echo "PHP: " . PHP_VERSION . "<br>";
echo "mysqli: " . (extension_loaded('mysqli') ? 'включен' : '<b>ВЫКЛЮЧЕН — включи в настройках OSPanel</b>') . "<br><br>";

$ok = false;
foreach (['127.0.0.1', 'localhost'] as $h) {
  foreach ([3306, 3307, 3308] as $port) {
    foreach (['', 'root'] as $p) {
      $c = @new mysqli($h, 'root', $p, null, $port);
      $pass = ($p === '' ? '(пустой)' : "'$p'");
      if ($c->connect_errno == 0) {
        echo "✅ <b>$h : $port, пароль $pass — ПОДКЛЮЧИЛОСЬ</b><br>";
        $ok = true;
        // есть ли база?
        $r = $c->query("SHOW DATABASES LIKE 'OLIMP_1'");
        echo $r && $r->num_rows ? "✅ База OLIMP_1 найдена<br>" : "❌ Базы OLIMP_1 НЕТ — импортируй db.sql в PhpMyAdmin<br>";
        echo "<br>👉 Впиши в config.php: HOST='$h', PASS=$pass, PORT=$port<br><br>";
      } else {
        echo "❌ $h : $port, пароль $pass — {$c->connect_error}<br>";
      }
    }
  }
}
if (!$ok) echo "<br><b>Вывод: MySQL не отвечает ни на одном порту = он НЕ ЗАПУЩЕН.</b><br>
1. Значок OSPanel должен быть зелёным<br>
2. В настройках OSPanel включи модуль MySQL/MariaDB<br>
3. Перезапусти OSPanel (Остановить → Запустить)";
