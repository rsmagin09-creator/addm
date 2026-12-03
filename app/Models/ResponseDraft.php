<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Функция H: черновик ответа, привязанный к cookie браузера и короткой ссылке */
class ResponseDraft extends Model
{
    use MassPrunable;

    protected $fillable = ['short_link_id', 'draft_key', 'answers'];

    protected function casts(): array
    {
        return ['answers' => 'array'];
    }

    public function shortLink(): BelongsTo
    {
        return $this->belongsTo(ShortLink::class);
    }

    /** Ещё не истёк (последнее изменение не старше 24 часов) */
    public function scopeAlive(Builder $query): Builder
    {
        return $query->where('updated_at', '>=', now()->subHours(config('polls.draft_lifetime_hours')));
    }

    /** php artisan model:prune удаляет просроченные черновики (запускается планировщиком ежедневно) */
    public function prunable(): Builder
    {
        return static::query()->where('updated_at', '<', now()->subHours(config('polls.draft_lifetime_hours')));
    }
}
