<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use Auditable;

    protected $fillable = ['title'];

    protected static function booted(): void
    {
        // Нормализованный заголовок всегда вычисляется из title — подменить его из формы нельзя
        static::saving(function (Category $category) {
            $category->title_normalized = self::normalize($category->title);
        });
    }

    public static function normalize(?string $title): string
    {
        return mb_strtolower(trim((string) $title));
    }

    public function polls(): HasMany
    {
        return $this->hasMany(Poll::class);
    }
}
