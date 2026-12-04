<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Throwable;

final class Formatters
{
    /**
     * Format nominal sebagai Rupiah, mis. 1250000 -> "Rp 1.250.000".
     * Nilai kosong ditampilkan sebagai tanda hubung agar tidak menyesatkan.
     */
    public static function rupiah(int|float|string|null $amount): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }

        $value = round((float) $amount, 2);
        $negative = $value < 0;
        $absolute = abs($value);
        $decimals = fmod($absolute, 1.0) === 0.0 ? 0 : 2;

        $formatted = number_format($absolute, $decimals, ',', '.');

        return ($negative ? '-Rp ' : 'Rp ').$formatted;
    }

    /**
     * Format tanggal sebagai dd-mm-yyyy (NFR-10).
     */
    public static function date(CarbonInterface|string|null $value, string $fallback = '—'): string
    {
        $date = self::parseDate($value);

        return $date?->format('d-m-Y') ?? $fallback;
    }

    /**
     * Format tanggal dan waktu sebagai dd-mm-yyyy HH:mm.
     */
    public static function dateTime(CarbonInterface|string|null $value, string $fallback = '—'): string
    {
        $date = self::parseDate($value);

        return $date?->format('d-m-Y H:i') ?? $fallback;
    }

    private static function parseDate(CarbonInterface|string|null $value): ?CarbonInterface
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return $value instanceof CarbonInterface ? $value : Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
