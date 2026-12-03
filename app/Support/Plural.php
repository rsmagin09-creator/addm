<?php

namespace App\Support;

class Plural
{
    /**
     * Склонение существительного после числа: 1 ответ, 3 ответа, 5 ответов, 21 ответ, 111 ответов.
     */
    public static function ru(int $n, string $one, string $few, string $many): string
    {
        $n = abs($n);
        $mod100 = $n % 100;
        $mod10 = $n % 10;

        if ($mod100 >= 11 && $mod100 <= 14) {
            return $many;
        }
        if ($mod10 === 1) {
            return $one;
        }
        if ($mod10 >= 2 && $mod10 <= 4) {
            return $few;
        }

        return $many;
    }

    public static function answers(int $n): string
    {
        return $n . ' ' . self::ru($n, 'ответ', 'ответа', 'ответов');
    }

    public static function polls(int $n): string
    {
        return $n . ' ' . self::ru($n, 'опрос', 'опроса', 'опросов');
    }
}
