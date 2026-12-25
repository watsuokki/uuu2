<?php
/** Авторизация и проверка ролей. */
declare(strict_types=1);

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function user_role(): string
{
    return $_SESSION['user']['role'] ?? '';
}

function try_login(string $login, string $password): bool
{
    $stmt = db()->prepare('SELECT * FROM users WHERE login = ? LIMIT 1');
    $stmt->execute([$login]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'login' => $user['login'],
        'role' => $user['role'],
        'full_name' => $user['full_name'],
    ];
    return true;
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Гард: требует входа (и роли, если указана). */
function require_login(?string $role = null): void
{
    if (!is_logged_in()) {
        flash_set('muted', 'Пожалуйста, войдите в систему.');
        redirect('/login');
    }
    if ($role !== null && user_role() !== $role) {
        http_response_code(403);
        $GLOBALS['REQUIRED_ROLE'] = $role;
        require dirname(__DIR__) . '/public/forbidden.php';
        exit;
    }
}
