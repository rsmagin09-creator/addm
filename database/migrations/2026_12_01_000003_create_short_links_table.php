<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('short_links', function (Blueprint $table) {
            $table->id();
            // RESTRICT: опросы удаляются только мягко, физическое удаление опроса со ссылками запрещено
            $table->foreignId('poll_id')->constrained('polls')->restrictOnDelete();
            // Уникален во всей системе, включая удалённые (soft delete) ссылки. Хранится в верхнем регистре
            $table->string('code', 8)->unique();
            $table->string('name', 64);
            $table->unsignedInteger('max_responses')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('visits_count')->default(0);
            $table->unsignedInteger('responses_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['poll_id', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('short_links');
    }
};
