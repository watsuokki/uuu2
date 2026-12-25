<?php
/** Корневая страница: направляет по роли. */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

if (!is_logged_in()) {
    redirect('/login');
}
redirect('/dashboard');
