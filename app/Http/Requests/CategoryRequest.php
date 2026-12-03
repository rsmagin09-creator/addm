<?php

namespace App\Http\Requests;

use App\Models\Category;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // права проверяет политика на маршруте
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('title'))) {
            $this->merge(['title' => trim($this->input('title'))]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => [
                'required', 'string', 'min:3', 'max:255',
                // «Спорт» и « спорт » — дубликаты. Дублируется уникальным индексом title_normalized в БД
                function (string $attribute, mixed $value, Closure $fail) {
                    $query = Category::query()->where('title_normalized', Category::normalize($value));
                    if ($current = $this->route('category')) {
                        $query->whereKeyNot($current->id);
                    }
                    if ($query->exists()) {
                        $fail('Такая категория уже существует.');
                    }
                },
            ],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'заголовок'];
    }
}
