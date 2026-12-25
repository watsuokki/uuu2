<?php
/**
 * Авторизация и сессии.
 *
 * Сессии хранятся в data/sessions: файл на токен, внутри — логин, имя, роль
 * и срок действия. Такой подход не зависит от настроек session.* на хостинге
 * и одинаково работает за Apache, встроенным сервером PHP и php-wasm.
 * Токен передаётся cookie olimp_session и/или заголовком Authorization:
 * Bearer <токен> (нужно во встроенных окружениях, где cookie блокируются).
 */

declare(strict_types=1);

final class Auth
{
    private const COOKIE = 'olimp_session';

    /** @var array{login: string, name: string, role: string}|null */
    private static ?array $user = null;

    private static ?string $token = null;

    private static bool $loaded = false;

    public static function start(): void
    {
        self::load();
    }

    /**
     * @return array{login: string, name: string, role: string}|null
     */
    public static function user(): ?array
    {
        self::load();
        return self::$user;
    }

    /**
     * @return array{login: string, name: string, role: string}
     */
    public static function requireUser(string ...$roles): array
    {
        $user = self::user();
        if ($user === null) {
            throw new ApiError(401, 'Требуется авторизация.');
        }
        if ($roles !== [] && !in_array($user['role'], $roles, true)) {
            throw new ApiError(403, 'Недостаточно прав для выполнения операции.');
        }
        return $user;
    }

    /**
     * @return array{user: array<string, string>, token: string}
     */
    public static function login(PDO $pdo, string $login, string $password, int $ttl): array
    {
        if ($login === '' || $password === '') {
            $fields = [];
            if ($login === '') {
                $fields['login'] = 'Обязательное поле';
            }
            if ($password === '') {
                $fields['password'] = 'Обязательное поле';
            }
            throw new ApiError(422, 'Введите логин и пароль.', $fields);
        }

        $statement = $pdo->prepare(
            'SELECT `Логин` AS login, `Пароль` AS password, `ФИО` AS full_name, `Роль` AS role
               FROM `Пользователь` WHERE `Логин` = ?'
        );
        $statement->execute([mb_strtolower($login)]);
        $row = $statement->fetch();

        if (!$row || !password_verify($password, (string) $row['password'])) {
            usleep(250_000);
            throw new ApiError(401, 'Неверный логин или пароль. Проверьте раскладку клавиатуры.');
        }

        $token = bin2hex(random_bytes(32));
        $session = [
            'login'   => (string) $row['login'],
            'name'    => (string) $row['full_name'],
            'role'    => (string) $row['role'],
            'expires' => time() + $ttl,
        ];
        self::write($token, $session);

        self::$loaded = true;
        self::$token = $token;
        self::$user = self::normalize($session);

        setcookie(self::COOKIE, $token, [
            'expires'  => time() + $ttl,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => self::isHttps(),
        ]);

        self::gc($ttl);

        return [
            'user'  => self::publicUser(self::$user),
            'token' => $token,
        ];
    }

    public static function logout(): void
    {
        $token = self::token();
        if ($token !== null) {
            @unlink(self::path($token));
        }

        self::$loaded = true;
        self::$user = null;
        self::$token = null;

        setcookie(self::COOKIE, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => self::isHttps(),
        ]);
    }

    /**
     * @param array{login: string, name: string, role: string}|null $user
     * @return array<string, string>|null
     */
    public static function publicUser(?array $user): ?array
    {
        if ($user === null) {
            return null;
        }

        return [
            'login'      => $user['login'],
            'name'       => $user['name'],
            'role'       => $user['role'],
            'role_title' => $user['role'] === 'admin' ? 'Администратор' : 'Управляющий',
        ];
    }

    private static function load(): void
    {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;

        $token = self::token();
        if ($token === null) {
            return;
        }

        $session = self::read($token);
        if ($session === null) {
            return;
        }

        self::$token = $token;
        self::$user = $session;
    }

    private static function token(): ?string
    {
        $bearer = self::bearerToken();
        if ($bearer !== null && self::isValidToken($bearer)) {
            return $bearer;
        }

        $cookie = $_COOKIE[self::COOKIE] ?? null;
        if (is_string($cookie) && self::isValidToken($cookie)) {
            return $cookie;
        }

        return null;
    }

    private static function isValidToken(string $token): bool
    {
        return preg_match('/^[a-f0-9]{64}$/', $token) === 1;
    }

    private static function bearerToken(): ?string
    {
        $header = Http::header('Authorization');
        if ($header === null) {
            return null;
        }
        if (preg_match('/^Bearer\s+(.+)$/i', trim($header), $matches) !== 1) {
            return null;
        }
        return trim($matches[1]);
    }

    private static function path(string $token): string
    {
        return OLIMP_ROOT . '/data/sessions/' . hash('sha256', $token) . '.json';
    }

    /**
     * @param array{login: string, name: string, role: string, expires: int} $session
     */
    private static function write(string $token, array $session): void
    {
        $dir = OLIMP_ROOT . '/data/sessions';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Не удалось создать каталог сессий: ' . $dir);
        }

        $json = json_encode($session, JSON_UNESCAPED_UNICODE);
        if ($json === false || file_put_contents(self::path($token), $json, LOCK_EX) === false) {
            throw new RuntimeException('Не удалось сохранить сессию.');
        }
    }

    /**
     * @return array{login: string, name: string, role: string}|null
     */
    private static function read(string $token): ?array
    {
        $file = self::path($token);
        if (!is_file($file)) {
            return null;
        }

        $raw = file_get_contents($file);
        if ($raw === false) {
            return null;
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return null;
        }

        if ((int) ($data['expires'] ?? 0) < time()) {
            @unlink($file);
            return null;
        }

        return self::normalize($data);
    }

    /**
     * @param array<string, mixed> $data
     * @return array{login: string, name: string, role: string}
     */
    private static function normalize(array $data): array
    {
        return [
            'login' => (string) ($data['login'] ?? ''),
            'name'  => (string) ($data['name'] ?? ''),
            'role'  => (string) ($data['role'] ?? ''),
        ];
    }

    /**
     * Удаляет просроченные файлы сессий (не чаще, чем в 1 случае из 20).
     */
    private static function gc(int $ttl): void
    {
        if (random_int(1, 20) !== 1) {
            return;
        }

        $dir = OLIMP_ROOT . '/data/sessions';
        $files = glob($dir . '/*.json') ?: [];
        $limit = time() - max($ttl, 3600) * 2;
        foreach ($files as $file) {
            $mtime = @filemtime($file);
            if ($mtime !== false && $mtime < $limit) {
                @unlink($file);
            }
        }
    }

    private static function isHttps(): bool
    {
        return (($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }
}
