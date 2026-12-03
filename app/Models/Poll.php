<?php

namespace App\Models;

use App\Enums\PollStatus;
use App\Models\Concerns\Auditable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Poll extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['category_id', 'title', 'description', 'status', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return [
            'status' => PollStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position')->orderBy('id');
    }

    /** Короткие ссылки (имя links — для scopeBindings маршрута {link}) */
    public function links(): HasMany
    {
        return $this->hasMany(ShortLink::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(PollResponse::class);
    }

    public function isDraft(): bool
    {
        return $this->status === PollStatus::Draft;
    }

    public function hasResponses(): bool
    {
        return $this->responses()->exists();
    }

    public function hasStarted(CarbonInterface $now): bool
    {
        return $this->starts_at === null || $this->starts_at->lte($now);
    }

    public function hasEnded(CarbonInterface $now): bool
    {
        return $this->ends_at !== null && $this->ends_at->lte($now);
    }

    public function isRunningAt(CarbonInterface $now): bool
    {
        return $this->hasStarted($now) && ! $this->hasEnded($now);
    }
}
