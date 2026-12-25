<?php
/**
 * Первоначальное заполнение базы данных OLIMP_1.
 *
 * Демонстрационный набор: 4 категории, 11 номеров, 16 клиентов,
 * 15 договоров (9 закрытых и 6 действующих). Даты договоров
 * рассчитываются относительно текущей даты, поэтому демонстрация
 * всегда выглядит актуальной.
 */

declare(strict_types=1);

final class Seed
{
    /** @var list<array{login: string, password: string, name: string, role: string}> */
    public const USERS = [
        [
            'login' => 'admin', 'password' => 'admin', 'name' => 'Елена Соколова', 'role' => 'admin',
            // bcrypt-хеш пароля admin
            'hash' => '$2y$10$HFdHFgpbBDP3fYLhSMuZju5mlERBQk6vw20Z6BWFGWpA3JX69Z5qG',
        ],
        [
            'login' => 'manager', 'password' => 'manager', 'name' => 'Артём Верещагин', 'role' => 'manager',
            // bcrypt-хеш пароля manager
            'hash' => '$2y$10$sYClG36.fR6BFf7XjkdcPuVyleSG4hdCq2VWS1fXY5R4M856gw51O',
        ],
    ];

    /** @var list<array{code: string, title: string, discount: int, note: string}> */
    public const BONUS_CARDS = [
        ['code' => 'none', 'title' => 'Отсутствует', 'discount' => 0,
         'note' => 'Без бонусной карты'],
        ['code' => 'standard', 'title' => 'Обычная', 'discount' => 1,
         'note' => 'Скидка 1% на проживание'],
        ['code' => 'gold', 'title' => 'Золотая', 'discount' => 3,
         'note' => 'Скидка 3% на проживание'],
        ['code' => 'platinum', 'title' => 'Платиновая', 'discount' => 5,
         'note' => 'Скидка 5% на проживание'],
    ];

    /** @var list<array{name: string, description: string}> */
    public const CATEGORIES = [
        ['name' => 'Стандарт', 'description' =>
            'Одноместный или двухместный номер с базовым набором удобств: '
            . 'кровать, рабочий стол, ванная комната, Wi-Fi.'],
        ['name' => 'Комфорт', 'description' =>
            'Просторный номер с зоной отдыха, панорамным окном '
            . 'и расширенным набором удобств.'],
        ['name' => 'Люкс', 'description' =>
            'Двухкомнатный номер: спальня и гостиная, вид на город, '
            . 'обслуживание в номере.'],
        ['name' => 'Апартаменты', 'description' =>
            'Многокомнатные апартаменты с кухней, столовой зоной '
            . 'и отдельной спальней.'],
    ];

    /** @var list<array{number: string, category: string, description: string, floor: int, capacity: int, price: float}> */
    public const ROOMS = [
        ['number' => '101', 'category' => 'Стандарт', 'floor' => 1, 'capacity' => 1,
         'price' => 4200.0, 'description' => 'Тихий одноместный номер с видом во внутренний двор'],
        ['number' => '102', 'category' => 'Стандарт', 'floor' => 1, 'capacity' => 2,
         'price' => 5400.0, 'description' => 'Двухместный номер с двумя односпальными кроватями'],
        ['number' => '103', 'category' => 'Стандарт', 'floor' => 1, 'capacity' => 2,
         'price' => 5400.0, 'description' => 'Двухместный номер с балконом'],
        ['number' => '104', 'category' => 'Стандарт', 'floor' => 2, 'capacity' => 2,
         'price' => 5600.0, 'description' => 'Двухместный номер с видом на сад'],
        ['number' => '105', 'category' => 'Стандарт', 'floor' => 2, 'capacity' => 2,
         'price' => 5600.0, 'description' => 'Угловой номер с рабочей зоной'],
        ['number' => '201', 'category' => 'Комфорт', 'floor' => 2, 'capacity' => 2,
         'price' => 7800.0, 'description' => 'Просторный номер с диваном и кофемашиной'],
        ['number' => '202', 'category' => 'Комфорт', 'floor' => 2, 'capacity' => 2,
         'price' => 8200.0, 'description' => 'Номер с панорамным окном на город'],
        ['number' => '203', 'category' => 'Комфорт', 'floor' => 3, 'capacity' => 3,
         'price' => 8600.0, 'description' => 'Семейный номер с дополнительным местом'],
        ['number' => '301', 'category' => 'Люкс', 'floor' => 3, 'capacity' => 2,
         'price' => 12800.0, 'description' => 'Люкс с гостиной и видом на набережную'],
        ['number' => '302', 'category' => 'Люкс', 'floor' => 3, 'capacity' => 3,
         'price' => 13400.0, 'description' => 'Люкс с отдельной спальней и террасой'],
        ['number' => '401', 'category' => 'Апартаменты', 'floor' => 4, 'capacity' => 4,
         'price' => 18500.0, 'description' => 'Апартаменты с кухней и столовой зоной'],
    ];

    /** @var list<array{fio: string, gender: string, birth: string, card: string}> */
    public const CLIENTS = [
        ['fio' => 'Ковалёва Анна Сергеевна', 'gender' => 'Ж', 'birth' => '1991-04-12', 'card' => 'platinum'],
        ['fio' => 'Морозов Дмитрий Павлович', 'gender' => 'М', 'birth' => '1985-11-03', 'card' => 'gold'],
        ['fio' => 'Лебедева Ольга Игоревна', 'gender' => 'Ж', 'birth' => '1994-07-21', 'card' => 'standard'],
        ['fio' => 'Соловьёв Артём Викторович', 'gender' => 'М', 'birth' => '1988-02-17', 'card' => 'none'],
        ['fio' => 'Никитина Мария Андреевна', 'gender' => 'Ж', 'birth' => '1996-09-30', 'card' => 'gold'],
        ['fio' => 'Волков Сергей Николаевич', 'gender' => 'М', 'birth' => '1979-12-08', 'card' => 'standard'],
        ['fio' => 'Егорова Дарья Алексеевна', 'gender' => 'Ж', 'birth' => '1999-06-14', 'card' => 'none'],
        ['fio' => 'Романов Илья Максимович', 'gender' => 'М', 'birth' => '1992-03-25', 'card' => 'platinum'],
        ['fio' => 'Белова Екатерина Дмитриевна', 'gender' => 'Ж', 'birth' => '1987-01-19', 'card' => 'standard'],
        ['fio' => 'Кузнецов Максим Олегович', 'gender' => 'М', 'birth' => '1983-08-05', 'card' => 'gold'],
        ['fio' => 'Смирнова Виктория Павловна', 'gender' => 'Ж', 'birth' => '1995-10-27', 'card' => 'platinum'],
        ['fio' => 'Орлов Никита Сергеевич', 'gender' => 'М', 'birth' => '1990-05-16', 'card' => 'none'],
        ['fio' => 'Зайцева Полина Романовна', 'gender' => 'Ж', 'birth' => '1998-02-02', 'card' => 'gold'],
        ['fio' => 'Гусев Андрей Ильич', 'gender' => 'М', 'birth' => '1981-04-23', 'card' => 'standard'],
        ['fio' => 'Тарасова Алиса Валерьевна', 'gender' => 'Ж', 'birth' => '1993-11-11', 'card' => 'none'],
        ['fio' => 'Фёдоров Кирилл Денисович', 'gender' => 'М', 'birth' => '1986-07-07', 'card' => 'platinum'],
    ];

    /** @var list<array{series: string, number: string, issued: string, by: string, address: string}> */
    public const PASSPORTS = [
        ['series' => '4510', 'number' => '123456', 'issued' => '14.05.2015',
         'by' => 'ОУФМС России по г. Москве', 'address' => 'г. Москва, ул. Тверская, д. 12, кв. 5'],
        ['series' => '5012', 'number' => '654321', 'issued' => '22.09.2016',
         'by' => 'ОВД Пресненского района г. Москвы', 'address' => 'г. Москва, ул. Красная Пресня, д. 8, кв. 41'],
        ['series' => '4009', 'number' => '112233', 'issued' => '03.03.2014',
         'by' => 'УФМС России по г. Санкт-Петербургу', 'address' => 'г. Санкт-Петербург, Невский пр., д. 44, кв. 9'],
        ['series' => '6014', 'number' => '445566', 'issued' => '18.11.2018',
         'by' => 'ОУФМС России по Ростовской области', 'address' => 'г. Ростов-на-Дону, ул. Пушкинская, д. 27, кв. 16'],
        ['series' => '4516', 'number' => '778899', 'issued' => '07.02.2017',
         'by' => 'ОВД района Арбат г. Москвы', 'address' => 'г. Москва, ул. Арбат, д. 21, кв. 3'],
        ['series' => '4208', 'number' => '990011', 'issued' => '29.06.2013',
         'by' => 'УФМС России по Краснодарскому краю', 'address' => 'г. Краснодар, ул. Красная, д. 155, кв. 72'],
        ['series' => '5018', 'number' => '223344', 'issued' => '12.10.2019',
         'by' => 'ОУФМС России по г. Москве', 'address' => 'г. Москва, ул. Профсоюзная, д. 60, кв. 8'],
        ['series' => '4015', 'number' => '556677', 'issued' => '05.08.2015',
         'by' => 'УФМС России по г. Казани', 'address' => 'г. Казань, ул. Баумана, д. 30, кв. 14'],
        ['series' => '4521', 'number' => '334455', 'issued' => '23.12.2021',
         'by' => 'ОВД Хамовники г. Москвы', 'address' => 'г. Москва, ул. Льва Толстого, д. 14, кв. 22'],
        ['series' => '6010', 'number' => '667788', 'issued' => '16.01.2012',
         'by' => 'ОУФМС России по Свердловской области', 'address' => 'г. Екатеринбург, ул. Ленина, д. 52, кв. 6'],
        ['series' => '4519', 'number' => '889900', 'issued' => '09.04.2020',
         'by' => 'ОВД Тверского района г. Москвы', 'address' => 'г. Москва, ул. Петровка, д. 7, кв. 31'],
        ['series' => '4213', 'number' => '101112', 'issued' => '27.07.2014',
         'by' => 'УФМС России по Самарской области', 'address' => 'г. Самара, ул. Куйбышева, д. 88, кв. 19'],
        ['series' => '5017', 'number' => '131415', 'issued' => '02.06.2018',
         'by' => 'ОУФМС России по г. Москве', 'address' => 'г. Москва, ул. Пятницкая, д. 3, кв. 12'],
        ['series' => '4011', 'number' => '161718', 'issued' => '11.09.2013',
         'by' => 'УФМС России по Нижегородской области', 'address' => 'г. Нижний Новгород, ул. Большая Покровская, д. 40, кв. 5'],
        ['series' => '4520', 'number' => '192021', 'issued' => '30.10.2020',
         'by' => 'ОВД Басманного района г. Москвы', 'address' => 'г. Москва, ул. Покровка, д. 18, кв. 27'],
        ['series' => '6009', 'number' => '222324', 'issued' => '19.02.2010',
         'by' => 'УФМС России по Новосибирской области', 'address' => 'г. Новосибирск, ул. Ленина, д. 12, кв. 34'],
    ];

    /**
     * Сценарии договоров: индекс клиента, номер, сдвиг заезда от сегодня
     * (в сутках), длительность и статус.
     *
     * @var list<array{client: int, room: string, offset: int, nights: int, status: string}>
     */
    public const CONTRACTS = [
        ['client' => 0,  'room' => '101', 'offset' => -75, 'nights' => 3, 'status' => 'closed'],
        ['client' => 1,  'room' => '201', 'offset' => -66, 'nights' => 4, 'status' => 'closed'],
        ['client' => 2,  'room' => '301', 'offset' => -58, 'nights' => 2, 'status' => 'closed'],
        ['client' => 3,  'room' => '102', 'offset' => -45, 'nights' => 5, 'status' => 'closed'],
        ['client' => 4,  'room' => '202', 'offset' => -37, 'nights' => 3, 'status' => 'closed'],
        ['client' => 5,  'room' => '401', 'offset' => -28, 'nights' => 6, 'status' => 'closed'],
        ['client' => 6,  'room' => '103', 'offset' => -20, 'nights' => 2, 'status' => 'closed'],
        ['client' => 7,  'room' => '302', 'offset' => -12, 'nights' => 4, 'status' => 'closed'],
        ['client' => 8,  'room' => '104', 'offset' => -6,  'nights' => 2, 'status' => 'closed'],
        ['client' => 9,  'room' => '203', 'offset' => -2,  'nights' => 4, 'status' => 'active'],
        ['client' => 10, 'room' => '301', 'offset' => -1,  'nights' => 4, 'status' => 'active'],
        ['client' => 11, 'room' => '201', 'offset' => -3,  'nights' => 3, 'status' => 'active'],
        ['client' => 12, 'room' => '102', 'offset' => -2,  'nights' => 2, 'status' => 'active'],
        ['client' => 13, 'room' => '401', 'offset' => 0,   'nights' => 4, 'status' => 'active'],
        ['client' => 14, 'room' => '105', 'offset' => -5,  'nights' => 6, 'status' => 'active'],
    ];

    /**
     * @return array<string, array{code: string, title: string, discount: int, note: string}>
     */
    public static function bonusCards(): array
    {
        $cards = [];
        foreach (self::BONUS_CARDS as $card) {
            $cards[$card['code']] = $card;
        }
        return $cards;
    }

    public static function passportString(string $series, string $number, string $issued,
                                          string $issuedBy, string $address): string
    {
        return sprintf(
            'Серия %s № %s, выдан %s, %s, адрес регистрации: %s',
            $series, $number, $issued, $issuedBy, $address
        );
    }

    /**
     * Заполняет пустую базу демонстрационными данными.
     */
    public static function run(PDO $pdo): void
    {
        $today = new DateTimeImmutable('today');
        $cards = self::bonusCards();
        $pdo->beginTransaction();

        try {
            // --- пользователи -------------------------------------------------
            $insertUser = $pdo->prepare(
                'INSERT INTO `Пользователь` (`Логин`, `Пароль`, `ФИО`, `Роль`) VALUES (?, ?, ?, ?)'
            );
            foreach (self::USERS as $user) {
                $insertUser->execute([
                    $user['login'],
                    $user['hash'],
                    $user['name'],
                    $user['role'],
                ]);
            }

            // --- категории ----------------------------------------------------
            $categoryIds = [];
            $insertCategory = $pdo->prepare(
                'INSERT INTO `Категория` (`ИД_категории`, `Обозначение`, `ОписаниеКатегории`) VALUES (?, ?, ?)'
            );
            foreach (self::CATEGORIES as $index => $category) {
                $id = $index + 1;
                $insertCategory->execute([$id, $category['name'], $category['description']]);
                $categoryIds[$category['name']] = $id;
            }

            // --- номера -------------------------------------------------------
            $prices = [];
            $insertRoom = $pdo->prepare(
                'INSERT INTO `Гостиничный_номер`
                    (`НомерПомещения`, `ИД_категории`, `Описание`, `Этаж`,
                     `Количество_мест`, `Кол_во_занятых_мест`, `Цена_за_сутки`, `Статус`)
                 VALUES (?, ?, ?, ?, ?, 0, ?, \'free\')'
            );
            foreach (self::ROOMS as $room) {
                $insertRoom->execute([
                    $room['number'],
                    $categoryIds[$room['category']],
                    $room['description'],
                    $room['floor'],
                    $room['capacity'],
                    $room['price'],
                ]);
                $prices[$room['number']] = $room['price'];
            }

            // --- клиенты ------------------------------------------------------
            $clientIds = [];
            $clientCards = [];
            $insertClient = $pdo->prepare(
                'INSERT INTO `Клиент`
                    (`ИД_клиента`, `ФамилияИмяОтчество`, `Пол`, `ДатаРождения`,
                     `ПаспортныеДанные`, `БонуснаяКарта`, `ДатаРегистрации`)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            foreach (self::CLIENTS as $index => $client) {
                $passport = self::PASSPORTS[$index % count(self::PASSPORTS)];
                $id = $index + 1;
                $registered = $today->modify(sprintf('-%d days', 120 - $index * 6));
                $insertClient->execute([
                    $id,
                    $client['fio'],
                    $client['gender'],
                    $client['birth'],
                    self::passportString(
                        $passport['series'], $passport['number'], $passport['issued'],
                        $passport['by'], $passport['address']
                    ),
                    $client['card'],
                    $registered->format('Y-m-d') . ' 10:00:00',
                ]);
                $clientIds[$index] = $id;
                $clientCards[$id] = $client['card'];
            }

            // --- договоры -----------------------------------------------------
            $insertContract = $pdo->prepare(
                'INSERT INTO `Договор`
                    (`ДатаДоговора`, `ИД_клиента`, `НомерПомещения`, `ДатаЗаезда`, `ДатаВыезда`,
                     `Цена_за_сутки`, `Количество_суток`, `Скидка`, `СуммаОплаты`, `Статус`, `Дата_закрытия`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $markBusy = $pdo->prepare(
                'UPDATE `Гостиничный_номер` SET `Статус` = \'busy\', `Кол_во_занятых_мест` = 1
                  WHERE `НомерПомещения` = ?'
            );

            foreach (self::CONTRACTS as $plan) {
                $clientId = $clientIds[$plan['client']];
                $checkIn = $today->modify(sprintf('%+d days', $plan['offset']));
                $checkOut = $checkIn->modify(sprintf('+%d days', $plan['nights']));
                $discount = $cards[$clientCards[$clientId]]['discount'];
                $price = $prices[$plan['room']];
                $total = round($plan['nights'] * $price * (1 - $discount / 100), 2);
                $contractDate = $checkIn->modify('-2 days');
                $closedAt = $plan['status'] === 'closed'
                    ? $checkOut->format('Y-m-d') . ' 12:00:00'
                    : null;

                $insertContract->execute([
                    $contractDate->format('Y-m-d'),
                    $clientId,
                    $plan['room'],
                    $checkIn->format('Y-m-d'),
                    $checkOut->format('Y-m-d'),
                    $price,
                    $plan['nights'],
                    $discount,
                    $total,
                    $plan['status'],
                    $closedAt,
                ]);

                if ($plan['status'] === 'active') {
                    $markBusy->execute([$plan['room']]);
                }
            }

            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }
}
