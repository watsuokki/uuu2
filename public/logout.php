<?php
/** Выход из системы. */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

logout();
session_start();
flash_set('muted', 'Вы вышли из системы. До новых встреч!');
redirect('/login');
