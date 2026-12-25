<?php
// ===== НАСТРОЙКИ ПОДКЛЮЧЕНИЯ — меняй только здесь =====
$DB_HOST = '127.0.0.1'; // попробуй 'localhost', если не заработает
$DB_USER = 'root';
$DB_PASS = '';          // если не работает — впиши 'root'
$DB_PORT = 3306;        // порт MySQL из настроек OSPanel (бывает 3306 или 3307)
$DB_NAME = 'OLIMP_1';
// ======================================================

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $DB_PORT);

// Если не подключилось — пробуем другие пароли и порты автоматически
if ($conn->connect_errno) {
  foreach (['', 'root', 'mysql'] as $p) {
    foreach ([3306, 3307, 3308] as $port) {
      $c = @new mysqli($DB_HOST, $DB_USER, $p, $DB_NAME, $port);
      if ($c->connect_errno == 0) { $conn = $c; $DB_PASS = $p; $DB_PORT = $port; break 2; }
    }
  }
}
if ($conn->connect_errno) die("<h3>Нет подключения к MySQL ({$conn->connect_error})</h3>
<p>Открой в браузере <b>db_test.php</b> — он покажет точную причину.<br>
Напр.: <a href='db_test.php'>http://olimp/db_test.php</a></p>");
$conn->set_charset('utf8mb4');
if (session_status() == PHP_SESSION_NONE) session_start();

// Скидка по бонусной карте
function discount($card) {
  if ($card == 'обычная') return 0.01;
  if ($card == 'золотая') return 0.03;
  if ($card == 'платиновая') return 0.05;
  return 0;
}
