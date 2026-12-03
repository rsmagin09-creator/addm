<?php

namespace App\Models;

use App\Enums\QuestionType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    use Auditable;

    protected $fillable = ['type', 'text', 'required', 'position', 'min_choices', 'max_choices', 'scale_max'];

    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'required' => 'boolean',
            'position' => 'integer',
            'min_choices' => 'integer',
            'max_choices' => 'integer',
            'scale_max' => 'integer',
        ];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(Option::class)->orderBy('position')->orderBy('id');
    }
}
