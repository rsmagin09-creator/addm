<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * В БД всё хранится в UTC, пользователю показываем и принимаем от него время
 * в часовом поясе варианта (config/polls.php → Asia/Vladivostok).
 */
class LocalTime
{
    public static function tz(): string
    {
        return config('polls.timezone');
    }

    public static function format(?CarbonInterface $value, string $format = 'd.m.Y H:i'): string
    {
        return $value ? $value->copy()->setTimezone(self::tz())->format($format) : '';
    }

    /** Значение для <input type="datetime-local"> */
    public static function toInput(?CarbonInterface $value): string
    {
        return self::format($value, 'Y-m-d\TH:i');
    }

    /** Строка из формы (местное время) → Carbon в UTC */
    public static function parseToUtc(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return Carbon::parse($value, self::tz())->utc();
    }

    /** Начало дня (в поясе варианта) в UTC */
    public static function dayStartUtc(string $date): Carbon
    {
        return Carbon::createFromFormat('Y-m-d', $date, self::tz())->startOfDay()->utc();
    }

    /** Конец дня (в поясе варианта) в UTC */
    public static function dayEndUtc(string $date): Carbon
    {
        return Carbon::createFromFormat('Y-m-d', $date, self::tz())->endOfDay()->utc();
    }

    public static function duration(int $seconds): string
    {
        return sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
    }
}
