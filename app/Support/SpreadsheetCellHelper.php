<?php

namespace App\Support;

use DateInterval;
use DateTimeInterface;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\BooleanCell;
use OpenSpout\Common\Entity\Cell\DateIntervalCell;
use OpenSpout\Common\Entity\Cell\DateTimeCell;
use OpenSpout\Common\Entity\Cell\EmptyCell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;

class SpreadsheetCellHelper
{
    /**
     * Convert a scalar/date/null value to a safe OpenSpout Cell.
     * Strings starting with "=" are ALWAYS written as StringCell, never FormulaCell.
     */
    public static function toSafeCell(mixed $value): Cell
    {
        if (is_bool($value)) {
            return new BooleanCell($value, null);
        }

        if ($value === null || $value === '') {
            return new EmptyCell(null, null);
        }

        if (is_int($value) || is_float($value)) {
            return new NumericCell($value, null);
        }

        if ($value instanceof DateTimeInterface) {
            return new DateTimeCell($value, null);
        }

        if ($value instanceof DateInterval) {
            return new DateIntervalCell($value, null);
        }

        if (is_string($value)) {
            return new StringCell($value, null);
        }

        return new StringCell((string) json_encode($value, JSON_UNESCAPED_UNICODE), null);
    }

    /**
     * @param  array<int, mixed>  $values
     */
    public static function toSafeRow(array $values): Row
    {
        return new Row(array_map([self::class, 'toSafeCell'], $values));
    }

    /**
     * Neutralize CSV formula injection prefixes: =, +, -, @, tab, CR.
     */
    public static function neutralizeCsvValue(string $value): string
    {
        if ($value === '') {
            return $value;
        }

        $first = $value[0];
        if (in_array($first, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
