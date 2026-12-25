<?php
// Подключение к БД OLIMP_1 (настройки OpenServer по умолчанию)
$conn = new mysqli('localhost', 'root', '', 'OLIMP_1');
if ($conn->connect_error) die('Ошибка БД: ' . $conn->connect_error);
$conn->set_charset('utf8mb4');
session_start();

// Скидка по бонусной карте
function discount($card) {
  if ($card == 'обычная') return 0.01;
  if ($card == 'золотая') return 0.03;
  if ($card == 'платиновая') return 0.05;
  return 0;
}
