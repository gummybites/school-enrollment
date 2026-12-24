<?php

namespace App\Libraries;

use InvalidArgumentException;

/**
 * Money is handled as integer centavos so that no float rounding can creep in.
 */
final class Money
{
    public static function toCents(string $decimal): int
    {
        if (! preg_match('/^(-?)(\d+)(?:\.(\d{1,2}))?$/', trim($decimal), $m)) {
            throw new InvalidArgumentException("Not a money amount: {$decimal}");
        }

        $cents = (int) $m[2] * 100 + (int) str_pad($m[3] ?? '', 2, '0');

        return $m[1] === '-' ? -$cents : $cents;
    }

    public static function toDecimal(int $cents): string
    {
        return sprintf('%s%d.%02d', $cents < 0 ? '-' : '', intdiv(abs($cents), 100), abs($cents) % 100);
    }

    public static function format(int $cents): string
    {
        return ($cents < 0 ? '-₱' : '₱') . number_format(abs($cents) / 100, 2);
    }

    /** Percentage of a non-negative amount, rounded half up to the centavo. */
    public static function percentOf(int $cents, int $percent): int
    {
        return intdiv($cents * $percent + 50, 100);
    }
}
