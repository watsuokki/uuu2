<?php
// Подключение к БД OLIMP_1 (OpenServer / OSPanel)
// Пробуем стандартные варианты: localhost/127.0.0.1, пароль '' или 'root'
mysqli_report(MYSQLI_REPORT_OFF);
$variants = [
  ['localhost', 'root', ''],
  ['127.0.0.1', 'root', ''],
  ['localhost', 'root', 'root'],
  ['127.0.0.1', 'root', 'root'],
];
$conn = null; $err = '';
foreach ($variants as $v) {
  $c = @new mysqli($v[0], $v[1], $v[2], 'OLIMP_1');
  if ($c->connect_errno == 0) { $conn = $c; break; }
  $err = $c->connect_error;
}
if (!$conn) die("<h3>Нет подключения к MySQL</h3>
<p>Ошибка: $err</p>
<p>Проверь по порядку:<br>
1. OSPanel запущен, значок <b>зелёный</b> (если красный — нажми Запустить)<br>
2. В OSPanel включён модуль <b>MySQL / MariaDB</b> (галочка, статус «запущен»)<br>
3. Открой <b>PhpMyAdmin</b> — если не открывается, значит MySQL не запущен<br>
4. В PhpMyAdmin должна быть база <b>OLIMP_1</b> (импортируй db.sql)<br>
5. Если в PhpMyAdmin вход с другим паролем — впиши его в config.php вместо ''</p>");
$conn->set_charset('utf8mb4');
if (session_status() == PHP_SESSION_NONE) session_start();

// Скидка по бонусной карте
function discount($card) {
  if ($card == 'обычная') return 0.01;
  if ($card == 'золотая') return 0.03;
  if ($card == 'платиновая') return 0.05;
  return 0;
}
