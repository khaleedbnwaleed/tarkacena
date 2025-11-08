<?php
declare(strict_types=1);

namespace App;

class Utils
{
    public static function randomToken(int $length = 32): string
    {
        $bytes = random_bytes((int)ceil($length / 2));
        return substr(bin2hex($bytes), 0, $length);
    }

    public static function h(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }

    public static function formatDate(string $dateTime): string
    {
        $timestamp = strtotime($dateTime);

        if ($timestamp === false) {
            return $dateTime;
        }

        return date('M d, Y H:i', $timestamp);
    }
}
