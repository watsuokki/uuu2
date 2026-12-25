<?php
/**
 * REST API приложения. Все маршруты повторяют контракт интерфейса,
 * поэтому фронтенд работает без изменений.
 */

declare(strict_types=1);

final class Api
{
    public static function handle(): void
    {
        $method = Http::method();

        if ($method === 'OPTIONS') {
            http_response_code(204);
            return;
        }
        if ($method === 'HEAD') {
            $method = 'GET';
        }

        try {
            $pdo = Database::pdo();
            Auth::start();
            self::route($pdo, $method, Http::path());
        } catch (ApiError $error) {
            Http::errorFrom($error);
        } catch (DatabaseError $error) {
            error_log('[OLIMP] ' . $error->getMessage());
            Http::error(500, $error->getMessage());
        } catch (PDOException $error) {
            error_log('[OLIMP] Ошибка базы данных: ' . $error->getMessage());
            Http::error(500, 'Ошибка базы данных. Проверьте настройки подключения в config.php.');
        }
    }

    private static function route(PDO $pdo, string $method, string $path): void
    {
        $route = $method . ' ' . $path;

        switch ($route) {
            case 'POST /api/login':
                $payload = Http::body();
                $login = mb_strtolower(trim(Validation::string($payload, 'login')));
                self::json(Auth::login($pdo, $login, Validation::string($payload, 'password'), OLIMP_SESSION_TTL));
                return;

            case 'POST /api/logout':
                Auth::logout();
                self::json(['ok' => true]);
                return;

            case 'GET /api/session':
                self::json(['user' => Auth::publicUser(Auth::user())]);
                return;

            case 'GET /api/meta':
                Auth::requireUser();
                self::json(Hotel::meta($pdo));
                return;

            case 'GET /api/dashboard':
                Auth::requireUser();
                self::json(Hotel::dashboardData($pdo));
                return;

            case 'GET /api/clients':
                Auth::requireUser('admin', 'manager');
                self::json(Hotel::clients(
                    $pdo,
                    trim((string) Http::query('q', '')),
                    (string) Http::query('card', '')
                ));
                return;

            case 'POST /api/clients':
                $user = Auth::requireUser('admin');
                $client = Hotel::createClient($pdo, Http::body());
                error_log(sprintf('[OLIMP] Клиент зарегистрирован: %s (%s)',
                    $client['full_name'], $user['login']));
                self::json([
                    'client'  => $client,
                    'message' => 'Клиент успешно зарегистрирован.',
                ], 201);
                return;

            case 'GET /api/rooms':
                Auth::requireUser();
                self::json(['rooms' => Hotel::rooms($pdo)]);
                return;

            case 'GET /api/contracts':
                Auth::requireUser();
                $status = (string) Http::query('status', '');
                if ($status === 'active' || $status === 'closed') {
                    self::json(['contracts' => Hotel::fetchContracts(
                        $pdo, 'WHERE d.`Статус` = ?', [$status]
                    )]);
                } else {
                    self::json(['contracts' => Hotel::fetchContracts($pdo)]);
                }
                return;

            case 'POST /api/contracts':
                Auth::requireUser('admin');
                self::json(['contract' => Hotel::createContract($pdo, Http::body())], 201);
                return;

            case 'GET /api/checkout':
                Auth::requireUser('manager');
                self::json(Hotel::checkoutList($pdo, (string) Http::query('date', '')));
                return;

            case 'POST /api/checkout':
                Auth::requireUser('manager');
                $payload = Http::body();
                $contractId = filter_var($payload['contract_id'] ?? null, FILTER_VALIDATE_INT);
                if ($contractId === false || $contractId === null) {
                    throw new ApiError(422, 'Не указан договор.');
                }
                self::json(['contract' => Hotel::checkoutContract($pdo, (int) $contractId)]);
                return;

            case 'GET /api/report':
                Auth::requireUser('manager');
                [$from, $to] = Hotel::reportPeriod(
                    (string) Http::query('from', ''),
                    (string) Http::query('to', '')
                );
                self::json(Hotel::reportData($pdo, $from, $to));
                return;

            case 'GET /api/report.xlsx':
                Auth::requireUser('manager');
                [$from, $to] = Hotel::reportPeriod(
                    (string) Http::query('from', ''),
                    (string) Http::query('to', '')
                );
                $data = Hotel::reportData($pdo, $from, $to);
                Http::download(
                    Reports::xlsx($from, $to, $data['rows']),
                    sprintf('Отчёт_о_доходах_%s_%s.xlsx', $from->format('Y-m-d'), $to->format('Y-m-d')),
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                );
                return;

            case 'GET /api/report.html':
                $user = Auth::requireUser('manager');
                [$from, $to] = Hotel::reportPeriod(
                    (string) Http::query('from', ''),
                    (string) Http::query('to', '')
                );
                $data = Hotel::reportData($pdo, $from, $to);
                Http::download(
                    Reports::html($from, $to, $data['rows'], $user['name'], new DateTimeImmutable('now')),
                    sprintf('Отчёт_о_доходах_%s_%s.html', $from->format('Y-m-d'), $to->format('Y-m-d')),
                    'text/html; charset=utf-8'
                );
                return;

            case 'GET /api/schema.sql':
                Auth::requireUser('admin', 'manager');
                $file = OLIMP_ROOT . '/db/OLIMP_1.sql';
                $body = is_file($file) ? (string) file_get_contents($file) : '';
                if ($body === '') {
                    throw new ApiError(404, 'Скрипт базы данных не найден.');
                }
                Http::download($body, 'OLIMP_1.sql', 'application/sql; charset=utf-8');
                return;
        }

        throw new ApiError(404, 'Запрашиваемый ресурс не найден.');
    }

    private static function json(mixed $data, int $status = 200): void
    {
        Http::json($data, $status);
    }
}
