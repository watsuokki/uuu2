<?php
/**
 * Проверка данных форм.
 *
 * Все ошибки собираются в массив «поле → сообщение», чтобы интерфейс мог
 * подсветить конкретные поля формы, а не только показать общий текст.
 */

declare(strict_types=1);

final class Validation
{
    private const NAME_PATTERN = '/^[А-Яа-яЁёA-Za-z][А-Яа-яЁёA-Za-z-]{1,39}$/u';

    public static function parseIsoDate(mixed $value, string $field, string $human): DateTimeImmutable
    {
        $text = is_string($value) ? trim($value) : '';
        if ($text === '') {
            throw new ApiError(422, sprintf('Заполните поле «%s».', $human), [$field => 'Обязательное поле']);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $text) !== 1) {
            throw new ApiError(422, sprintf('Поле «%s» содержит некорректную дату.', $human),
                [$field => 'Некорректная дата']);
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $text);
        if (!$date instanceof DateTimeImmutable || $date->format('Y-m-d') !== $text) {
            throw new ApiError(422, sprintf('Поле «%s» содержит некорректную дату.', $human),
                [$field => 'Некорректная дата']);
        }

        return $date;
    }

    public static function parseRuDate(mixed $value, string $field): DateTimeImmutable
    {
        $text = is_string($value) ? trim($value) : '';
        foreach (['!d.m.Y', '!Y-m-d'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $text);
            $errors = DateTimeImmutable::getLastErrors();
            $valid = $date instanceof DateTimeImmutable
                && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
            if ($valid) {
                return $date;
            }
        }

        throw new ApiError(422, 'Дата выдачи паспорта должна быть в формате ДД.ММ.ГГГГ.',
            [$field => 'Формат ДД.ММ.ГГГГ']);
    }

    public static function name(string $value, string $field, string $human): string
    {
        $text = trim($value);
        if ($text === '') {
            throw new ApiError(422, sprintf('Заполните поле «%s».', $human), [$field => 'Обязательное поле']);
        }
        if (preg_match(self::NAME_PATTERN, $text) !== 1) {
            throw new ApiError(422, sprintf('Поле «%s» должно содержать только буквы (и дефис).', $human),
                [$field => 'Только буквы']);
        }
        return $text;
    }

    public static function text(string $value, string $field, string $human, int $min): string
    {
        $text = trim($value);
        if (mb_strlen($text) < $min) {
            throw new ApiError(422, sprintf('Заполните поле «%s».', $human),
                [$field => sprintf('Не короче %d символов', $min)]);
        }
        return $text;
    }

    /**
     * Приводит данные формы регистрации клиента к полям базы.
     *
     * @param array<string, mixed> $payload
     * @return array{full_name: string, gender: string, birth_date: string, passport: string, bonus_card: string}
     */
    public static function client(array $payload): array
    {
        /** @var array<string, string> $errors */
        $errors = [];
        /** @var array<string, string> $values */
        $values = [];

        foreach (['surname' => 'Фамилия', 'name' => 'Имя', 'patronymic' => 'Отчество'] as $key => $human) {
            $raw = trim(self::string($payload, $key));
            if ($raw === '') {
                $errors[$key] = 'Обязательное поле';
            } elseif (preg_match(self::NAME_PATTERN, $raw) !== 1) {
                $errors[$key] = 'Только буквы и дефис';
            } else {
                $values[$key] = $raw;
            }
        }

        $gender = self::string($payload, 'gender');
        if ($gender !== 'М' && $gender !== 'Ж') {
            $errors['gender'] = 'Выберите пол';
        }

        $birthDate = null;
        $birthRaw = trim(self::string($payload, 'birth_date'));
        if ($birthRaw === '') {
            $errors['birth_date'] = 'Обязательное поле';
        } else {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $birthRaw);
            if (!$parsed instanceof DateTimeImmutable || $parsed->format('Y-m-d') !== $birthRaw) {
                $errors['birth_date'] = 'Некорректная дата';
            } elseif ($parsed > new DateTimeImmutable('today')) {
                $errors['birth_date'] = 'Дата не может быть в будущем';
            } elseif ((int) $parsed->format('Y') < 1900) {
                $errors['birth_date'] = 'Проверьте дату рождения';
            } else {
                $birthDate = $parsed;
            }
        }

        $series = trim(self::string($payload, 'passport_series'));
        if (preg_match('/^\d{4}$/', $series) !== 1) {
            $errors['passport_series'] = '4 цифры';
        }

        $number = trim(self::string($payload, 'passport_number'));
        if (preg_match('/^\d{6}$/', $number) !== 1) {
            $errors['passport_number'] = '6 цифр';
        }

        $issueDate = null;
        $issueRaw = trim(self::string($payload, 'passport_issue_date'));
        if ($issueRaw === '') {
            $errors['passport_issue_date'] = 'Обязательное поле';
        } else {
            try {
                $issueDate = self::parseRuDate($issueRaw, 'passport_issue_date');
                if ($issueDate > new DateTimeImmutable('today')) {
                    $errors['passport_issue_date'] = 'Дата не может быть в будущем';
                } elseif ($birthDate instanceof DateTimeImmutable && $issueDate <= $birthDate) {
                    $errors['passport_issue_date'] = 'Позже даты рождения';
                }
            } catch (ApiError $error) {
                $errors['passport_issue_date'] = $error->fields['passport_issue_date'] ?? 'Некорректная дата';
            }
        }

        $issuedBy = trim(self::string($payload, 'passport_issued_by'));
        if (mb_strlen($issuedBy) < 5) {
            $errors['passport_issued_by'] = 'Укажите, кем выдан';
        }

        $address = trim(self::string($payload, 'passport_address'));
        if (mb_strlen($address) < 8) {
            $errors['passport_address'] = 'Укажите адрес регистрации';
        }

        $bonus = self::string($payload, 'bonus_card');
        if ($bonus === '') {
            $bonus = 'none';
        }
        if (!array_key_exists($bonus, Seed::bonusCards())) {
            $errors['bonus_card'] = 'Неизвестный тип карты';
        }

        if ($errors !== []) {
            throw new ApiError(422, 'Проверьте заполнение полей формы.', $errors);
        }

        $fullName = $values['surname'] . ' ' . $values['name'] . ' ' . $values['patronymic'];

        return [
            'full_name'   => $fullName,
            'gender'      => $gender,
            'birth_date'  => $birthDate->format('Y-m-d'),
            'passport'    => Seed::passportString(
                $series,
                $number,
                $issueDate->format('d.m.Y'),
                $issuedBy,
                $address
            ),
            'bonus_card'  => $bonus,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function string(array $payload, string $key): string
    {
        $value = $payload[$key] ?? '';
        if (is_string($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        return '';
    }
}
