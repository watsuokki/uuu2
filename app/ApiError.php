<?php
/**
 * Ошибка прикладного уровня: код ответа, сообщение для пользователя
 * и (необязательно) ошибки по конкретным полям формы.
 */

declare(strict_types=1);

final class ApiError extends RuntimeException
{
    public int $status;

    /** @var array<string, string> */
    public array $fields;

    /**
     * @param array<string, string> $fields
     */
    public function __construct(int $status, string $message, array $fields = [])
    {
        parent::__construct($message);
        $this->status = $status;
        $this->fields = $fields;
    }

    /**
     * @return array{error: array{message: string, fields: object}}
     */
    public function payload(): array
    {
        return [
            'error' => [
                'message' => $this->getMessage(),
                'fields'  => (object) $this->fields,
            ],
        ];
    }
}
