<?php
/**
 * Ошибка подключения к базе данных. В отличие от ApiError, сообщение
 * содержит подсказку для администратора (проверить MySQL, логин, пароль).
 */

declare(strict_types=1);

final class DatabaseError extends RuntimeException
{
}
