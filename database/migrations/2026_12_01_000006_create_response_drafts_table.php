<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Функция H (вариант 8): черновик незавершённого прохождения.
     * Отдельная таблица — поэтому черновики не попадают ни в статистику, ни в лимиты, ни в счётчик прохождений.
     */
    public function up(): void
    {
        Schema::create('response_drafts', function (Blueprint $table) {
            $table->id();
            // CASCADE: черновик бесполезен без ссылки (ссылки удаляются мягко, так что физически — только вручную)
            $table->foreignId('short_link_id')->constrained('short_links')->cascadeOnDelete();
            // sha256 от значения cookie браузера — сам ключ в БД не хранится
            $table->char('draft_key', 64);
            $table->json('answers');
            $table->timestamps();

            $table->unique(['short_link_id', 'draft_key']);
            $table->index('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('response_drafts');
    }
};
