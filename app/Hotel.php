<?php
/**
 * Бизнес-логика гостиничного комплекса: клиенты, номера, договоры,
 * выселение, отчёт о доходах и сводка для панели управления.
 */

declare(strict_types=1);

final class Hotel
{
    private const CONTRACT_SELECT = '
        SELECT d.`№договора` AS id,
               d.`ДатаДоговора` AS contract_date,
               d.`ИД_клиента` AS client_id,
               d.`НомерПомещения` AS room_number,
               d.`ДатаЗаезда` AS check_in,
               d.`ДатаВыезда` AS check_out,
               d.`Цена_за_сутки` AS price_per_night,
               d.`Количество_суток` AS nights,
               d.`Скидка` AS discount,
               d.`СуммаОплаты` AS total,
               d.`Статус` AS status,
               d.`Дата_закрытия` AS closed_at,
               c.`ФамилияИмяОтчество` AS client_name,
               c.`БонуснаяКарта` AS bonus_card,
               r.`Описание` AS room_description,
               k.`Обозначение` AS category_title
          FROM `Договор` d
          JOIN `Клиент` c ON c.`ИД_клиента` = d.`ИД_клиента`
          JOIN `Гостиничный_номер` r ON r.`НомерПомещения` = d.`НомерПомещения`
          JOIN `Категория` k ON k.`ИД_категории` = r.`ИД_категории`';

    public static function bonusDiscount(string $code): int
    {
        $cards = Seed::bonusCards();
        return $cards[$code]['discount'] ?? 0;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public static function contractPayload(array $row): array
    {
        $data = [
            'id'              => (int) $row['id'],
            'contract_date'   => (string) $row['contract_date'],
            'client_id'       => (int) $row['client_id'],
            'room_number'     => (string) $row['room_number'],
            'check_in'        => (string) $row['check_in'],
            'check_out'       => (string) $row['check_out'],
            'price_per_night' => round((float) $row['price_per_night'], 2),
            'nights'          => (int) $row['nights'],
            'discount'        => (int) $row['discount'],
            'total'           => round((float) $row['total'], 2),
            'status'          => (string) $row['status'],
            'closed_at'       => $row['closed_at'] !== null ? (string) $row['closed_at'] : null,
        ];

        foreach (['client_name', 'bonus_card', 'room_description', 'category_title'] as $key) {
            if (array_key_exists($key, $row)) {
                $data[$key] = (string) $row[$key];
            }
        }

        return $data;
    }

    /**
     * @param list<mixed> $params
     * @return list<array<string, mixed>>
     */
    public static function fetchContracts(PDO $pdo, string $where = '', array $params = [],
                                          string $order = 'd.`№договора` DESC'): array
    {
        $sql = self::CONTRACT_SELECT . ' ' . $where . ' ORDER BY ' . $order;
        $statement = $pdo->prepare($sql);
        $statement->execute($params);

        return array_map(
            static fn (array $row): array => self::contractPayload($row),
            $statement->fetchAll()
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function getContract(PDO $pdo, int $contractId): array
    {
        $rows = self::fetchContracts($pdo, 'WHERE d.`№договора` = ?', [$contractId]);
        if ($rows === []) {
            throw new ApiError(404, 'Договор не найден.');
        }
        return $rows[0];
    }

    /**
     * Оформление договора: проверка дат, расчёт суммы со скидкой,
     * фиксация занятости номера.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public static function createContract(PDO $pdo, array $payload): array
    {
        $clientId = filter_var($payload['client_id'] ?? null, FILTER_VALIDATE_INT);
        if ($clientId === false || $clientId === null) {
            throw new ApiError(422, 'Выберите клиента.', ['client_id' => 'Обязательное поле']);
        }

        $roomNumber = $payload['room_number'] ?? '';
        $roomNumber = is_string($roomNumber) ? trim($roomNumber) : '';
        if ($roomNumber === '') {
            throw new ApiError(422, 'Выберите номер.', ['room_number' => 'Обязательное поле']);
        }

        $client = self::findClient($pdo, $clientId);
        if ($client === null) {
            throw new ApiError(422, 'Клиент не найден.', ['client_id' => 'Клиент не найден']);
        }

        $room = self::findRoom($pdo, $roomNumber);
        if ($room === null) {
            throw new ApiError(422, 'Номер не найден.', ['room_number' => 'Номер не найден']);
        }
        if ($room['status'] !== 'free') {
            throw new ApiError(409, sprintf('Номер %s уже занят — выберите другой.', $roomNumber),
                ['room_number' => 'Номер занят']);
        }

        $checkIn = Validation::parseIsoDate($payload['check_in'] ?? null, 'check_in', 'Дата заезда');
        $checkOut = Validation::parseIsoDate($payload['check_out'] ?? null, 'check_out', 'Дата выезда');
        $today = new DateTimeImmutable('today');

        if ($checkIn < $today) {
            throw new ApiError(422, 'Дата заезда не может быть раньше сегодняшней.',
                ['check_in' => 'Дата в прошлом']);
        }
        if ($checkOut <= $checkIn) {
            throw new ApiError(422, 'Дата выезда должна быть позже даты заезда.',
                ['check_out' => 'Позже даты заезда']);
        }

        $nights = (int) $checkIn->diff($checkOut)->days;
        if ($nights > 365) {
            throw new ApiError(422, 'Слишком длительный срок проживания.',
                ['check_out' => 'Не более 365 суток']);
        }

        $discount = self::bonusDiscount($client['bonus_card']);
        $price = round((float) $room['price'], 2);
        $total = round($nights * $price * (1 - $discount / 100), 2);

        $pdo->beginTransaction();
        try {
            $statement = $pdo->prepare(
                'INSERT INTO `Договор`
                    (`ДатаДоговора`, `ИД_клиента`, `НомерПомещения`, `ДатаЗаезда`, `ДатаВыезда`,
                     `Цена_за_сутки`, `Количество_суток`, `Скидка`, `СуммаОплаты`, `Статус`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'active\')'
            );
            $statement->execute([
                $today->format('Y-m-d'),
                $clientId,
                $roomNumber,
                $checkIn->format('Y-m-d'),
                $checkOut->format('Y-m-d'),
                $price,
                $nights,
                $discount,
                $total,
            ]);
            $contractId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'UPDATE `Гостиничный_номер`
                    SET `Статус` = \'busy\', `Кол_во_занятых_мест` = 1
                  WHERE `НомерПомещения` = ?'
            )->execute([$roomNumber]);

            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }

        $contract = self::getContract($pdo, $contractId);
        $contract['client'] = [
            'id'         => (int) $client['id'],
            'full_name'  => $client['full_name'],
            'bonus_card' => $client['bonus_card'],
        ];
        $contract['room'] = [
            'number' => $room['number'],
            'price'  => $price,
        ];

        return $contract;
    }

    /**
     * Расторжение договора (выселение гостя).
     *
     * @return array<string, mixed>
     */
    public static function checkoutContract(PDO $pdo, int $contractId): array
    {
        $contract = self::getContract($pdo, $contractId);
        if ($contract['status'] !== 'active') {
            throw new ApiError(409, 'По этому договору выселение уже оформлено.');
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'UPDATE `Договор` SET `Статус` = \'closed\', `Дата_закрытия` = ?
                  WHERE `№договора` = ?'
            )->execute([(new DateTimeImmutable('now'))->format('Y-m-d H:i:s'), $contractId]);

            $pdo->prepare(
                'UPDATE `Гостиничный_номер`
                    SET `Статус` = \'free\', `Кол_во_занятых_мест` = 0
                  WHERE `НомерПомещения` = ?'
            )->execute([$contract['room_number']]);

            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }

        return self::getContract($pdo, $contractId);
    }

    /**
     * Отчёт о доходах с группировкой по категориям номеров.
     *
     * @return array<string, mixed>
     */
    public static function reportData(PDO $pdo, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $statement = $pdo->prepare(
            'SELECT k.`Обозначение` AS title,
                    k.`ОписаниеКатегории` AS description,
                    COUNT(d.`№договора`) AS contracts,
                    COALESCE(SUM(d.`СуммаОплаты`), 0) AS total
               FROM `Категория` k
               JOIN `Гостиничный_номер` r ON r.`ИД_категории` = k.`ИД_категории`
               JOIN `Договор` d ON d.`НомерПомещения` = r.`НомерПомещения`
              WHERE d.`ДатаДоговора` BETWEEN ? AND ?
              GROUP BY k.`ИД_категории`, k.`Обозначение`, k.`ОписаниеКатегории`
             HAVING COUNT(d.`№договора`) > 0
              ORDER BY total DESC'
        );
        $statement->execute([$from->format('Y-m-d'), $to->format('Y-m-d')]);

        $rows = [];
        $totalSum = 0.0;
        $totalContracts = 0;
        foreach ($statement->fetchAll() as $row) {
            $sum = round((float) $row['total'], 2);
            $count = (int) $row['contracts'];
            $rows[] = [
                'title'       => (string) $row['title'],
                'description' => (string) $row['description'],
                'contracts'   => $count,
                'total'       => $sum,
            ];
            $totalSum += $sum;
            $totalContracts += $count;
        }
        $totalSum = round($totalSum, 2);

        return [
            'from'      => $from->format('Y-m-d'),
            'to'        => $to->format('Y-m-d'),
            'rows'      => $rows,
            'total'     => $totalSum,
            'contracts' => $totalContracts,
            'average'   => $totalContracts > 0 ? round($totalSum / $totalContracts, 2) : 0,
            'details'   => self::fetchContracts(
                $pdo,
                'WHERE d.`ДатаДоговора` BETWEEN ? AND ?',
                [$from->format('Y-m-d'), $to->format('Y-m-d')],
                'd.`ДатаДоговора` ASC, d.`№договора` ASC'
            ),
        ];
    }

    /**
     * Данные для стартовой панели: показатели, категории, выезды, график.
     *
     * @return array<string, mixed>
     */
    public static function dashboardData(PDO $pdo): array
    {
        $today = new DateTimeImmutable('today');
        $monthStart = $today->modify('first day of this month');

        $counts = ['free' => 0, 'busy' => 0];
        foreach ($pdo->query('SELECT `Статус` AS status, COUNT(*) AS count
                                FROM `Гостиничный_номер` GROUP BY `Статус`')->fetchAll() as $row) {
            $counts[(string) $row['status']] = (int) $row['count'];
        }
        $totalRooms = $counts['free'] + $counts['busy'];

        $clientsCount = (int) $pdo->query('SELECT COUNT(*) FROM `Клиент`')->fetchColumn();
        $activeCount = (int) $pdo->query(
            'SELECT COUNT(*) FROM `Договор` WHERE `Статус` = \'active\''
        )->fetchColumn();

        $month = $pdo->prepare(
            'SELECT COUNT(*) AS contracts, COALESCE(SUM(`СуммаОплаты`), 0) AS total
               FROM `Договор` WHERE `ДатаДоговора` BETWEEN ? AND ?'
        );
        $month->execute([$monthStart->format('Y-m-d'), $today->format('Y-m-d')]);
        $monthRow = $month->fetch() ?: ['contracts' => 0, 'total' => 0];

        $checkoutsToday = $pdo->prepare(
            'SELECT COUNT(*) FROM `Договор`
              WHERE `Статус` = \'active\' AND `ДатаВыезда` = ?'
        );
        $checkoutsToday->execute([$today->format('Y-m-d')]);
        $checkoutsTodayCount = (int) $checkoutsToday->fetchColumn();

        $categories = [];
        foreach ($pdo->query(
            'SELECT k.`Обозначение` AS title,
                    COUNT(r.`НомерПомещения`) AS total,
                    SUM(CASE WHEN r.`Статус` = \'busy\' THEN 1 ELSE 0 END) AS busy,
                    MIN(r.`Цена_за_сутки`) AS min_price
               FROM `Категория` k
               JOIN `Гостиничный_номер` r ON r.`ИД_категории` = k.`ИД_категории`
              GROUP BY k.`ИД_категории`, k.`Обозначение`
              ORDER BY min_price'
        )->fetchAll() as $row) {
            $total = (int) $row['total'];
            $busy = (int) $row['busy'];
            $categories[] = [
                'title'     => (string) $row['title'],
                'total'     => $total,
                'busy'      => $busy,
                'free'      => $total - $busy,
                'min_price' => round((float) $row['min_price'], 2),
            ];
        }

        $checkouts = self::fetchContracts(
            $pdo,
            'WHERE d.`Статус` = \'active\' AND d.`ДатаВыезда` BETWEEN ? AND ?',
            [$today->format('Y-m-d'), $today->modify('+7 days')->format('Y-m-d')],
            'd.`ДатаВыезда` ASC, d.`№договора` ASC'
        );

        $recent = self::fetchContracts($pdo, '', [], 'd.`№договора` DESC LIMIT 6');

        $series = [];
        $cursor = $monthStart;
        $revenue = $pdo->prepare(
            'SELECT COALESCE(SUM(`СуммаОплаты`), 0) FROM `Договор`
              WHERE `ДатаДоговора` >= ? AND `ДатаДоговора` < ?'
        );
        for ($i = 0; $i < 6; $i++) {
            $next = $cursor->modify('first day of next month');
            $revenue->execute([$cursor->format('Y-m-d'), $next->format('Y-m-d')]);
            $series[] = [
                'month' => $cursor->format('Y-m-d'),
                'total' => round((float) $revenue->fetchColumn(), 2),
            ];
            $cursor = $cursor->modify('-1 day')->modify('first day of this month');
        }

        return [
            'today' => $today->format('Y-m-d'),
            'kpi'   => [
                'free_rooms'       => $counts['free'],
                'busy_rooms'       => $counts['busy'],
                'total_rooms'      => $totalRooms,
                'occupancy'        => $totalRooms > 0
                    ? (int) round($counts['busy'] / $totalRooms * 100)
                    : 0,
                'clients'          => $clientsCount,
                'active_contracts' => $activeCount,
                'month_revenue'    => round((float) $monthRow['total'], 2),
                'month_contracts'  => (int) $monthRow['contracts'],
                'checkouts_today'  => $checkoutsTodayCount,
            ],
            'categories'     => $categories,
            'checkouts'      => $checkouts,
            'recent'         => $recent,
            'revenue_series' => array_reverse($series),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function rooms(PDO $pdo): array
    {
        $rows = $pdo->query(
            'SELECT r.`НомерПомещения` AS number,
                    r.`Описание` AS description,
                    r.`Этаж` AS floor,
                    r.`Количество_мест` AS capacity,
                    r.`Кол_во_занятых_мест` AS occupied_places,
                    r.`Цена_за_сутки` AS price,
                    r.`Статус` AS status,
                    k.`Обозначение` AS category_title,
                    k.`Обозначение` AS category_code
               FROM `Гостиничный_номер` r
               JOIN `Категория` k ON k.`ИД_категории` = r.`ИД_категории`
              ORDER BY r.`НомерПомещения`'
        )->fetchAll();

        return array_map(static fn (array $row): array => [
            'number'          => (string) $row['number'],
            'description'     => (string) $row['description'],
            'floor'           => (int) $row['floor'],
            'capacity'        => (int) $row['capacity'],
            'occupied_places' => (int) $row['occupied_places'],
            'price'           => round((float) $row['price'], 2),
            'status'          => (string) $row['status'],
            'category_title'  => (string) $row['category_title'],
            'category_code'   => (string) $row['category_code'],
        ], $rows);
    }

    /**
     * @return array{clients: list<array<string, mixed>>, total: int, found: int}
     */
    public static function clients(PDO $pdo, string $search = '', string $card = ''): array
    {
        $rows = $pdo->query(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM `Договор` d
                      WHERE d.`ИД_клиента` = c.`ИД_клиента`) AS contracts
               FROM `Клиент` c
              ORDER BY c.`ФамилияИмяОтчество`'
        )->fetchAll();

        $clients = [];
        foreach ($rows as $row) {
            $client = [
                'id'          => (int) $row['ИД_клиента'],
                'full_name'   => (string) $row['ФамилияИмяОтчество'],
                'gender'      => (string) $row['Пол'],
                'birth_date'  => (string) $row['ДатаРождения'],
                'passport'    => (string) $row['ПаспортныеДанные'],
                'bonus_card'  => (string) $row['БонуснаяКарта'],
                'created_at'  => (string) $row['ДатаРегистрации'],
                'contracts'   => (int) $row['contracts'],
                'discount'    => self::bonusDiscount((string) $row['БонуснаяКарта']),
            ];

            if ($card !== '' && $client['bonus_card'] !== $card) {
                continue;
            }
            if ($search !== ''
                && mb_stripos($client['full_name'], $search) === false
                && mb_stripos($client['passport'], $search) === false) {
                continue;
            }

            $clients[] = $client;
        }

        return [
            'clients' => $clients,
            'total'   => (int) $pdo->query('SELECT COUNT(*) FROM `Клиент`')->fetchColumn(),
            'found'   => count($clients),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public static function createClient(PDO $pdo, array $payload): array
    {
        $clean = Validation::client($payload);

        $statement = $pdo->prepare(
            'INSERT INTO `Клиент`
                (`ФамилияИмяОтчество`, `Пол`, `ДатаРождения`, `ПаспортныеДанные`,
                 `БонуснаяКарта`, `ДатаРегистрации`)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $clean['full_name'],
            $clean['gender'],
            $clean['birth_date'],
            $clean['passport'],
            $clean['bonus_card'],
            (new DateTimeImmutable('now'))->format('Y-m-d H:i:s'),
        ]);

        $id = (int) $pdo->lastInsertId();
        $row = self::findClient($pdo, $id);
        if ($row === null) {
            throw new ApiError(500, 'Не удалось сохранить клиента.');
        }

        return $row + ['contracts' => 0];
    }

    /**
     * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}
     */
    public static function reportPeriod(string $rawFrom, string $rawTo): array
    {
        $today = new DateTimeImmutable('today');
        $defaultFrom = $today->modify('first day of this month');

        $from = Validation::parseIsoDate($rawFrom !== '' ? $rawFrom : $defaultFrom->format('Y-m-d'),
            'from', 'Дата начала периода');
        $to = Validation::parseIsoDate($rawTo !== '' ? $rawTo : $today->format('Y-m-d'),
            'to', 'Дата окончания периода');

        if ($to < $from) {
            throw new ApiError(422, 'Дата окончания периода не может быть раньше начала.');
        }
        if ((int) $from->diff($to)->days > 366 * 5) {
            throw new ApiError(422, 'Период отчёта не должен превышать 5 лет.');
        }
        if ($to > $today) {
            $to = $today;
        }
        if ($to < $from) {
            throw new ApiError(422, 'Период отчёта начинается позже сегодняшней даты.');
        }

        return [$from, $to];
    }

    /**
     * @return array<string, mixed>
     */
    public static function meta(PDO $pdo): array
    {
        $categories = [];
        foreach ($pdo->query(
            'SELECT `ИД_категории` AS id, `Обозначение` AS code, `Обозначение` AS title,
                    `ОписаниеКатегории` AS description
               FROM `Категория` ORDER BY `ИД_категории`'
        )->fetchAll() as $row) {
            $categories[] = [
                'id'          => (int) $row['id'],
                'code'        => (string) $row['code'],
                'title'       => (string) $row['title'],
                'description' => (string) $row['description'],
            ];
        }

        return [
            'today'       => (new DateTimeImmutable('today'))->format('Y-m-d'),
            'bonus_cards' => Seed::BONUS_CARDS,
            'categories'  => $categories,
            'database'    => [
                'name'   => 'OLIMP_1',
                'driver' => Database::driver(),
                'title'  => Database::driverTitle(),
            ],
        ];
    }

    /**
     * @return array{date: string, contracts: list<array<string, mixed>>, count: int, total: float}
     */
    public static function checkoutList(PDO $pdo, string $rawDate): array
    {
        $today = new DateTimeImmutable('today');
        $date = $rawDate !== ''
            ? Validation::parseIsoDate($rawDate, 'date', 'Дата выселения')
            : $today;

        $contracts = self::fetchContracts(
            $pdo,
            'WHERE d.`Статус` = \'active\' AND d.`ДатаВыезда` = ?',
            [$date->format('Y-m-d')],
            'd.`№договора` ASC'
        );

        $total = 0.0;
        foreach ($contracts as $contract) {
            $total += (float) $contract['total'];
        }

        return [
            'date'      => $date->format('Y-m-d'),
            'contracts' => $contracts,
            'count'     => count($contracts),
            'total'     => round($total, 2),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function findClient(PDO $pdo, int $id): ?array
    {
        $statement = $pdo->prepare(
            'SELECT `ИД_клиента` AS id, `ФамилияИмяОтчество` AS full_name, `Пол` AS gender,
                    `ДатаРождения` AS birth_date, `ПаспортныеДанные` AS passport,
                    `БонуснаяКарта` AS bonus_card, `ДатаРегистрации` AS created_at
               FROM `Клиент` WHERE `ИД_клиента` = ?'
        );
        $statement->execute([$id]);
        $row = $statement->fetch();
        if (!$row) {
            return null;
        }

        return [
            'id'         => (int) $row['id'],
            'full_name'  => (string) $row['full_name'],
            'gender'     => (string) $row['gender'],
            'birth_date' => (string) $row['birth_date'],
            'passport'   => (string) $row['passport'],
            'bonus_card' => (string) $row['bonus_card'],
            'created_at' => (string) $row['created_at'],
            'discount'   => self::bonusDiscount((string) $row['bonus_card']),
        ];
    }

    /**
     * @return array{number: string, price: float, status: string}|null
     */
    private static function findRoom(PDO $pdo, string $number): ?array
    {
        $statement = $pdo->prepare(
            'SELECT `НомерПомещения` AS number, `Цена_за_сутки` AS price, `Статус` AS status
               FROM `Гостиничный_номер` WHERE `НомерПомещения` = ?'
        );
        $statement->execute([$number]);
        $row = $statement->fetch();
        if (!$row) {
            return null;
        }

        return [
            'number' => (string) $row['number'],
            'price'  => (float) $row['price'],
            'status' => (string) $row['status'],
        ];
    }
}
