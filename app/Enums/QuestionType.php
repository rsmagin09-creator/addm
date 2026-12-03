<?php

namespace App\Enums;

enum QuestionType: string
{
    case Single = 'single';
    case Multiple = 'multiple';
    case Scale = 'scale';
    case Text = 'text';

    public const MIN_OPTIONS = 2;
    public const MAX_OPTIONS = 6;
    public const TEXT_MAX_LENGTH = 500;
    public const SCALE_VALUES = [5, 10];

    public function label(): string
    {
        return match ($this) {
            self::Single => 'Один вариант',
            self::Multiple => 'Несколько вариантов',
            self::Scale => 'Шкала',
            self::Text => 'Свободный ответ',
        };
    }

    public function hasOptions(): bool
    {
        return $this === self::Single || $this === self::Multiple;
    }

    public static function labels(): array
    {
        $result = [];
        foreach (self::cases() as $case) {
            $result[$case->value] = $case->label();
        }

        return $result;
    }
}
