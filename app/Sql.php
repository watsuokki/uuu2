<?php
/**
 * Разбор SQL-файла на отдельные инструкции.
 *
 * PDO по-разному относится к многострочным скриптам (MySQL и SQLite ведут
 * себя неодинаково), поэтому схема применяется по одной инструкции.
 */

declare(strict_types=1);

final class Sql
{
    /**
     * @return list<string>
     */
    public static function split(string $sql): array
    {
        // Убираем построчные комментарии «-- …», не затрагивая строковые литералы.
        $lines = preg_split('/\R/u', $sql) ?: [];
        $clean = [];
        foreach ($lines as $line) {
            $trimmed = ltrim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                continue;
            }
            $clean[] = $line;
        }

        $statements = [];
        $buffer = '';
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;

        $text = implode("\n", $clean);
        $length = strlen($text);

        for ($i = 0; $i < $length; $i++) {
            $char = $text[$i];

            if ($char === "'" && !$inDouble && !$inBacktick) {
                $inSingle = !$inSingle;
            } elseif ($char === '"' && !$inSingle && !$inBacktick) {
                $inDouble = !$inDouble;
            } elseif ($char === '`' && !$inSingle && !$inDouble) {
                $inBacktick = !$inBacktick;
            }

            if ($char === ';' && !$inSingle && !$inDouble && !$inBacktick) {
                $statement = trim($buffer);
                if ($statement !== '') {
                    $statements[] = $statement;
                }
                $buffer = '';
                continue;
            }

            $buffer .= $char;
        }

        $tail = trim($buffer);
        if ($tail !== '') {
            $statements[] = $tail;
        }

        return $statements;
    }
}
