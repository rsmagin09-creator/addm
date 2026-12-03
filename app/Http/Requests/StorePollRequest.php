<?php

namespace App\Http\Requests;

use App\Enums\QuestionType;
use App\Services\QuestionRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // права проверяет политика на маршруте
    }

    protected function prepareForValidation(): void
    {
        // «Обязательный вопрос» по умолчанию включён
        $questions = $this->input('questions');
        if (is_array($questions)) {
            foreach ($questions as $i => $q) {
                if (is_array($q) && ! array_key_exists('required', $q)) {
                    $questions[$i]['required'] = true;
                }
            }
            $this->merge(['questions' => $questions]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],

            'questions' => ['required', 'array', 'min:1'],
            'questions.*' => ['array'],
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.type' => ['required', Rule::enum(QuestionType::class)],
            'questions.*.text' => ['required', 'string', 'min:3', 'max:255'],
            'questions.*.required' => ['boolean'],
            'questions.*.min_choices' => ['nullable', 'integer', 'min:1'],
            'questions.*.max_choices' => ['nullable', 'integer', 'min:1'],
            'questions.*.scale_max' => ['nullable', 'integer', Rule::in(QuestionType::SCALE_VALUES)],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*' => ['array'],
            'questions.*.options.*.id' => ['nullable', 'integer'],
            'questions.*.options.*.text' => ['required', 'string', 'max:128'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                // Правила типа вопроса: кол-во вариантов, min/max, N шкалы, уникальность вариантов
                $questions = $this->input('questions');
                if (is_array($questions)) {
                    foreach ($questions as $i => $q) {
                        if (is_array($q)) {
                            foreach (QuestionRules::check($q, "questions.$i") as $key => $message) {
                                $validator->errors()->add($key, $message);
                            }
                        }
                    }
                }

                // Если заданы обе даты — окончание строго позже начала
                $start = $this->dateOrNull('starts_at');
                $end = $this->dateOrNull('ends_at');
                if ($start && $end && $end->lte($start)) {
                    $validator->errors()->add('ends_at', 'Окончание должно быть позже начала.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'заголовок',
            'description' => 'описание',
            'category_id' => 'категория',
            'starts_at' => 'начало',
            'ends_at' => 'окончание',
            'questions' => 'вопросы',
            'questions.*.type' => 'тип',
            'questions.*.text' => 'вопрос',
            'questions.*.options.*.text' => 'вариант ответа',
            'questions.*.min_choices' => 'минимум',
            'questions.*.max_choices' => 'максимум',
            'questions.*.scale_max' => 'N',
        ];
    }

    private function dateOrNull(string $key): ?Carbon
    {
        $value = $this->input($key);
        if (! is_string($value) || trim($value) === '' || strtotime($value) === false) {
            return null;
        }

        return Carbon::parse($value);
    }
}
