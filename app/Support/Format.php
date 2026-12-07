<?php

namespace App\Support;

class Format
{
    public static function rupiah(int $amount): string
    {
        return 'Rp' . number_format($amount, 0, ',', '.');
    }

    /** 60 -> "1 jam", 1440 -> "1 hari", 90 -> "1 jam 30 menit". */
    public static function duration(int $minutes): string
    {
        if ($minutes >= 1440 && $minutes % 1440 === 0) {
            return intdiv($minutes, 1440) . ' hari';
        }
        if ($minutes >= 60 && $minutes % 60 === 0) {
            return intdiv($minutes, 60) . ' jam';
        }
        if ($minutes > 60) {
            return intdiv($minutes, 60) . ' jam ' . ($minutes % 60) . ' menit';
        }
        return $minutes . ' menit';
    }

    /** 93784 detik -> "1 hari 2 jam 3 menit". */
    public static function remaining(int $seconds): string
    {
        if ($seconds <= 0) {
            return '0 menit';
        }
        $d = intdiv($seconds, 86400);
        $h = intdiv($seconds % 86400, 3600);
        $m = intdiv($seconds % 3600, 60);

        $parts = [];
        if ($d > 0) $parts[] = $d . ' hari';
        if ($h > 0) $parts[] = $h . ' jam';
        if ($m > 0 || !$parts) $parts[] = max($m, 1) . ' menit';

        return implode(' ', $parts);
    }

    /** 0812-3456-7890 / +62 812... -> 62812... (format wa.me). Mengembalikan null bila tidak valid. */
    public static function phone(string $raw): ?string
    {
        $n = preg_replace('/[^0-9+]/', '', $raw) ?? '';

        if (str_starts_with($n, '+62')) {
            $n = '62' . substr($n, 3);
        } elseif (str_starts_with($n, '0')) {
            $n = '62' . substr($n, 1);
        }

        $n = preg_replace('/\D/', '', $n) ?? '';

        return preg_match('/^628[0-9]{7,11}$/', $n) ? $n : null;
    }
}
