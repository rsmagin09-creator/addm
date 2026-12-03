<?php

namespace App\Services;

use App\Enums\PollStatus;
use App\Enums\QuestionType;
use App\Models\Poll;
use App\Models\Question;
use App\Support\LocalTime;
use Illuminate\Support\Facades\DB;

/**
 * Создание и изменение опроса вместе с вопросами и вариантами — всегда в одной транзакции:
 * если на любом шаге будет исключение, в БД не останется частично сохранённого опроса.
 */
class PollSaver
{
    public function create(array $data): Poll
    {
        return DB::transaction(function () use ($data) {
            $poll = new Poll($this->pollAttributes($data));
            $poll->status = PollStatus::Draft; // новый опрос — всегда черновик
            $poll->save();

            foreach (array_values($data['questions']) as $index => $q) {
                $this->createQuestion($poll, $q, $index + 1);
            }

            return $poll;
        });
    }

    public function update(Poll $poll, array $data, string $mode): Poll
    {
        return DB::transaction(function () use ($poll, $data, $mode) {
            $attributes = $this->pollAttributes($data);
            if ($mode === PollEditGuard::TEXTS) {
                unset($attributes['category_id']);
            }
            $poll->fill($attributes)->save();

            $questions = array_values($data['questions']);
            $mode === PollEditGuard::FULL
                ? $this->syncAll($poll, $questions)
                : $this->updateTexts($poll, $questions, $mode === PollEditGuard::STRUCTURE);

            return $poll;
        });
    }

    private function pollAttributes(array $data): array
    {
        return [
            'title' => trim($data['title']),
            'description' => trim($data['description']),
            'category_id' => (int) $data['category_id'],
            'starts_at' => LocalTime::parseToUtc($data['starts_at'] ?? null),
            'ends_at' => LocalTime::parseToUtc($data['ends_at'] ?? null),
        ];
    }

    /** Черновик: добавляем, удаляем и меняем вопросы и варианты как угодно */
    private function syncAll(Poll $poll, array $questions): void
    {
        $poll->load('questions.options');
        $existing = $poll->questions->keyBy('id');
        $keepIds = [];

        foreach ($questions as $index => $q) {
            $question = isset($q['id']) && $q['id'] !== '' ? $existing->get((int) $q['id']) : null;
            if ($question === null) {
                $this->createQuestion($poll, $q, $index + 1);
                continue;
            }

            $keepIds[] = $question->id;
            $question->fill($this->questionAttributes($q, $index + 1))->save();
            $this->syncOptions($question, $q);
        }

        $existing->except($keepIds)->each(fn (Question $question) => $question->delete());
    }

    private function syncOptions(Question $question, array $q): void
    {
        $existing = $question->options->keyBy('id');
        $keepIds = [];
        $options = QuestionType::from($q['type'])->hasOptions() ? array_values($q['options'] ?? []) : [];

        foreach ($options as $j => $o) {
            $option = isset($o['id']) && $o['id'] !== '' ? $existing->get((int) $o['id']) : null;
            $attributes = ['text' => trim($o['text']), 'position' => $j + 1];
            if ($option === null) {
                $question->options()->create($attributes);
            } else {
                $keepIds[] = $option->id;
                $option->fill($attributes)->save();
            }
        }

        $existing->except($keepIds)->each->delete();
    }

    /** Опубликован/закрыт: меняются только тексты (и порядок, если ответов ещё нет) */
    private function updateTexts(Poll $poll, array $questions, bool $allowReorder): void
    {
        $poll->load('questions.options');
        $existing = $poll->questions->keyBy('id');

        foreach ($questions as $index => $q) {
            $question = $existing->get((int) $q['id']);
            $attributes = ['text' => trim($q['text'])];
            if ($allowReorder) {
                $attributes['position'] = $index + 1;
            }
            $question->fill($attributes)->save();

            $options = $question->options->keyBy('id');
            foreach ((array) ($q['options'] ?? []) as $o) {
                $options->get((int) $o['id'])?->fill(['text' => trim($o['text'])])->save();
            }
        }
    }

    private function createQuestion(Poll $poll, array $q, int $position): Question
    {
        $question = $poll->questions()->create($this->questionAttributes($q, $position));

        if ($question->type->hasOptions()) {
            foreach (array_values($q['options'] ?? []) as $j => $o) {
                $question->options()->create(['text' => trim($o['text']), 'position' => $j + 1]);
            }
        }

        return $question;
    }

    private function questionAttributes(array $q, int $position): array
    {
        $type = QuestionType::from($q['type']);

        return [
            'type' => $type,
            'text' => trim($q['text']),
            'required' => (bool) ($q['required'] ?? true),
            'position' => $position,
            'min_choices' => $type === QuestionType::Multiple ? (int) $q['min_choices'] : null,
            'max_choices' => $type === QuestionType::Multiple ? (int) $q['max_choices'] : null,
            'scale_max' => $type === QuestionType::Scale ? (int) $q['scale_max'] : null,
        ];
    }
}
