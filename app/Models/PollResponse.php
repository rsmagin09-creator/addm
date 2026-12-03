<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Одно прохождение опроса (таблица responses) */
class PollResponse extends Model
{
    use Auditable;

    protected $table = 'responses';

    // Создаётся только сервисом прохождения; админ может менять лишь is_excluded
    protected $fillable = ['is_excluded'];

    protected function casts(): array
    {
        return [
            'form_issued_at' => 'datetime',
            'submitted_at' => 'datetime',
            'duration_seconds' => 'integer',
            'is_suspicious' => 'boolean',
            'is_excluded' => 'boolean',
        ];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class)->withTrashed();
    }

    /** Ссылка может быть удалена — показываем её всё равно */
    public function shortLink(): BelongsTo
    {
        return $this->belongsTo(ShortLink::class)->withTrashed();
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class, 'response_id');
    }
}
