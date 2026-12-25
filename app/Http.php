<?php
/**
 * Помощники HTTP-слоя: JSON-ответы, ошибки, скачивание файлов.
 */

declare(strict_types=1);

final class Http
{
    /**
     * @param mixed $data
     * @param array<string, string> $headers
     */
    public static function json(mixed $data, int $status = 200, array $headers = []): void
    {
        $body = json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
        if ($body === false) {
            $body = '{"error":{"message":"Не удалось сформировать ответ.","fields":{}}}';
            $status = 500;
        }

        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        foreach ($headers as $name => $value) {
            header($name . ': ' . $value);
        }
        echo $body;
    }

    public static function error(int $status, string $message, array $fields = []): void
    {
        self::json([
            'error' => [
                'message' => $message,
                'fields'  => (object) $fields,
            ],
        ], $status);
    }

    public static function errorFrom(ApiError $error): void
    {
        self::json($error->payload(), $error->status);
    }

    /**
     * Отдаёт файл как вложение (Excel, HTML, SQL).
     */
    public static function download(string $body, string $filename, string $contentType): void
    {
        $ascii = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'report';
        $disposition = sprintf(
            'attachment; filename="%s"; filename*=UTF-8\'\'%s',
            $ascii,
            rawurlencode($filename)
        );

        http_response_code(200);
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: ' . $disposition);
        header('Content-Length: ' . strlen($body));
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        echo $body;
    }

    /**
     * Тело запроса как JSON-объект.
     *
     * @return array<string, mixed>
     */
    public static function body(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || $raw === '') {
            return [];
        }
        if (strlen($raw) > 1_000_000) {
            throw new ApiError(413, 'Слишком большой запрос.');
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new ApiError(400, 'Некорректный JSON в запросе.');
        }
        if ($data !== [] && array_keys($data) === range(0, count($data) - 1)) {
            throw new ApiError(400, 'Ожидается JSON-объект.');
        }

        return $data;
    }

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function path(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? $path : '/';

        // Приложение может лежать в подпапке (http://localhost/olimp/):
        // отрезаем префикс каталога, в котором находится index.php.
        $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        $base = rtrim(dirname($script), '/');
        if ($base !== '' && $base !== '/' && $base !== '.'
            && ($path === $base || str_starts_with($path, $base . '/'))) {
            $path = substr($path, strlen($base));
            if ($path === '' || $path === false) {
                $path = '/';
            }
        }

        return $path;
    }

    public static function query(string $key, ?string $default = null): ?string
    {
        $value = $_GET[$key] ?? null;
        if (is_array($value)) {
            $value = reset($value);
        }
        if (!is_string($value) || $value === '') {
            return $default;
        }
        return $value;
    }

    public static function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        $value = $_SERVER[$key] ?? null;

        // Apache в режиме CGI/FPM иногда не передаёт Authorization в $_SERVER —
        // забираем заголовок через getallheaders(), если он доступен.
        if (($value === null || $value === '') && function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                foreach ($headers as $headerName => $headerValue) {
                    if (strcasecmp((string) $headerName, $name) === 0 && is_string($headerValue)) {
                        $value = $headerValue;
                        break;
                    }
                }
            }
        }

        if ($value === null && strtoupper($name) === 'CONTENT_TYPE') {
            $value = $_SERVER['CONTENT_TYPE'] ?? null;
        }

        return is_string($value) && $value !== '' ? $value : null;
    }
}
