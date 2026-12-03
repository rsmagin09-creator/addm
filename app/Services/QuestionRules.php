<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\Question;

/**
 * Правила типа вопроса (кол-во вариантов, min/max, N шкалы, уникальность вариантов).
 * Используются и при сохранении опроса (Form Request), и перед публикацией.
 */
class QuestionRules
{
    /**
     * @param  array  $q  ['type', 'min_choices', 'max_choices', 'scale_max', 'options' => [['text' => ...], ...]]
     * @param  string  $prefix  ключ для сообщений об ошибках, например "questions.0"
     * @return array<string, string> ключ поля => сообщение
     */
    public static function check(array $q, string $prefix): array
    {
        $type = QuestionType::tryFrom((string) ($q['type'] ?? ''));
        if ($type === null) {
            return []; // тип проверяется правилом Rule::enum
        }

        $errors = [];
        $options = is_array($q['options'] ?? null) ? array_values($q['options']) : [];

        if (! $type->hasOptions()) {
            if (count($options) > 0) {
                $errors["$prefix.options"] = 'Для этого типа вопроса варианты ответа не задаются.';
            }
            if ($type === QuestionType::Scale && ! in_array((int) ($q['scale_max'] ?? 0), QuestionType::SCALE_VALUES, true)) {
                $errors["$prefix.scale_max"] = 'Для шкалы укажите N = 5 или 10.';
            }

            return $errors;
        }

        $count = count($options);
        if ($count < QuestionType::MIN_OPTIONS || $count > QuestionType::MAX_OPTIONS) {
            $errors["$prefix.options"] = 'Нужно от 2 до 6 вариантов ответа.';
        }

        // Уникальность вариантов в пределах вопроса без учёта регистра
        $seen = [];
        foreach ($options as $j => $option) {
            $key = mb_strtolower(trim((string) ($option['text'] ?? '')));
            if ($key === '') {
                continue;
            }
            if (isset($seen[$key])) {
                $errors["$prefix.options.$j.text"] = 'Такой вариант уже есть в этом вопросе.';
            }
            $seen[$key] = true;
        }

        if ($type === QuestionType::Multiple) {
            $min = filter_var($q['min_choices'] ?? null, FILTER_VALIDATE_INT);
            $max = filter_var($q['max_choices'] ?? null, FILTER_VALIDATE_INT);
            if ($min === false || $min < 1) {
                $errors["$prefix.min_choices"] = 'Минимум выбранных — целое число от 1.';
            } elseif ($max === false || $max < $min) {
                $errors["$prefix.max_choices"] = 'Максимум должен быть не меньше минимума.';
            } elseif ($max > $count) {
                $errors["$prefix.max_choices"] = 'Максимум не может превышать количество вариантов.';
            }
        }

        return $errors;
    }

    /** Проверка уже сохранённого вопроса (перед публикацией) */
    public static function checkModel(Question $question): array
    {
        return self::check([
            'type' => $question->type->value,
            'min_choices' => $question->min_choices,
            'max_choices' => $question->max_choices,
            'scale_max' => $question->scale_max,
            'options' => $question->options->map(fn ($o) => ['text' => $o->text])->all(),
        ], 'q' . $question->id);
    }
}
