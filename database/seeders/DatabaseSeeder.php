<?php

namespace Database\Seeders;

use App\Enums\PollStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Poll;
use App\Models\User;
use App\Services\PollSaver;
use App\Services\ShortLinkService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * php artisan migrate:fresh --seed — учётные записи + данные из папки database/seeders/media.
 */
class DatabaseSeeder extends Seeder
{
    public function run(PollSaver $saver, ShortLinkService $links): void
    {
        // Пароли хранятся только хешем (cast 'hashed' в модели User)
        User::create(['login' => 'admin', 'name' => 'Администратор', 'password' => 'toor', 'role' => UserRole::Admin]);
        User::create(['login' => 'analyst', 'name' => 'Аналитик', 'password' => 'an@lyst-2026', 'role' => UserRole::Analyst]);

        $categories = [];
        foreach ($this->json('categories.json') as $item) {
            $categories[$item['title']] = Category::create(['title' => $item['title']]);
        }

        foreach ($this->json('polls.json') as $item) {
            $poll = $saver->create([
                'title' => $item['title'],
                'description' => $item['description'],
                'category_id' => $categories[$item['category']]->id,
                'questions' => array_map(fn ($q) => [
                    'type' => $q['type'],
                    'text' => $q['text'],
                    'required' => $q['required'] ?? true,
                    'min_choices' => $q['min_choices'] ?? null,
                    'max_choices' => $q['max_choices'] ?? null,
                    'scale_max' => $q['scale_max'] ?? null,
                    'options' => array_map(fn ($text) => ['text' => $text], $q['options'] ?? []),
                ], $item['questions']),
            ]);

            // Даты в media указаны в UTC (суффикс Z) — сохраняем как есть, минуя перевод из местного времени
            $poll->forceFill([
                'status' => PollStatus::from($item['status']),
                'starts_at' => $item['starts_at'] ? Carbon::parse($item['starts_at'])->utc() : null,
                'ends_at' => $item['ends_at'] ? Carbon::parse($item['ends_at'])->utc() : null,
            ])->save();

            // По одной ссылке на каждый опрос, кроме черновиков — чтобы систему можно было сразу проверить
            if ($poll->status !== PollStatus::Draft) {
                $links->create($poll, ['name' => 'Основная ссылка']);
            }
        }
    }

    private function json(string $file): array
    {
        $path = database_path('seeders/media/' . $file);
        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data)) {
            throw new RuntimeException("Не удалось прочитать $path");
        }

        return $data;
    }
}
