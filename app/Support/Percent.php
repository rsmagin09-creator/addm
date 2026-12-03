<?php

namespace App\Support;

class Percent
{
    /**
     * Метод наибольшего остатка: проценты — целые, сумма ровно 100.
     * Каждому даём целую часть, недостающие до 100 пункты раздаём тем, у кого остаток больше;
     * при равных остатках — тому, кто раньше в массиве (меньший порядковый номер).
     * Считаем в целых числах (count * 100 = q * total + r), чтобы не было ошибок округления float.
     *
     * @param  array<int|string, int>  $counts  ключи в порядке позиций вариантов
     * @return array<int|string, int>
     */
    public static function largestRemainder(array $counts): array
    {
        $total = array_sum($counts);
        if ($total === 0) {
            return array_map(fn () => 0, $counts);
        }

        $result = [];
        $remainders = [];
        $order = 0;
        foreach ($counts as $key => $count) {
            $result[$key] = intdiv($count * 100, $total);
            $remainders[] = ['key' => $key, 'rest' => ($count * 100) % $total, 'order' => $order++];
        }

        usort($remainders, fn ($a, $b) => [$b['rest'], $a['order']] <=> [$a['rest'], $b['order']]);

        $missing = 100 - array_sum($result);
        for ($i = 0; $i < $missing; $i++) {
            $result[$remainders[$i]['key']]++;
        }

        return $result;
    }

    /** Процент от числа респондентов (для multiple), целое */
    public static function of(int $count, int $total): int
    {
        return $total === 0 ? 0 : (int) round($count * 100 / $total);
    }
}
