<?php

namespace App\Support;

class MoneyFormatter
{
    public static function rupiah(float|int|string|null $amount, bool $withPrefix = true): string
    {
        $value = (float) ($amount ?? 0);
        $negative = $value < 0;
        $formatted = number_format(abs($value), 0, ',', '.');
        $prefix = $withPrefix ? 'Rp ' : '';

        return ($negative ? '-' : '') . $prefix . $formatted;
    }
}
