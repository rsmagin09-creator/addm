<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Одно прохождение опроса
        Schema::create('responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained('polls')->restrictOnDelete();
            // RESTRICT: ссылки удаляются мягко, ответы при этом остаются и помнят ссылку
            $table->foreignId('short_link_id')->nullable()->constrained('short_links')->restrictOnDelete();
            $table->string('ip_address', 45);
            $table->string('user_agent', 512)->nullable();
            // Одноразовый токен формы: защищает от двойной отправки на уровне БД
            $table->string('form_token', 64)->unique();
            $table->dateTime('form_issued_at');
            $table->dateTime('submitted_at');
            $table->unsignedInteger('duration_seconds');
            $table->boolean('is_suspicious')->default(false);
            $table->boolean('is_excluded')->default(false);
            $table->timestamps();

            $table->index(['poll_id', 'submitted_at']);
            $table->index(['poll_id', 'short_link_id']);
            $table->index(['poll_id', 'is_suspicious']);
            $table->index(['poll_id', 'is_excluded']);
        });

        // Ответ на один вопрос. Текст вопроса копируется — «как видел пользователь»
        Schema::create('answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('response_id')->constrained('responses')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->restrictOnDelete();
            $table->string('question_text', 255);
            $table->unsignedTinyInteger('value_int')->nullable();   // scale
            $table->string('value_text', 500)->nullable();          // text

            $table->index(['question_id', 'value_int']);
        });

        // Выбранные варианты (single — один, multiple — несколько). Текст варианта копируется
        Schema::create('answer_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('answer_id')->constrained('answers')->cascadeOnDelete();
            $table->foreignId('option_id')->constrained('options')->restrictOnDelete();
            $table->string('option_text', 128);

            $table->unique(['answer_id', 'option_id']);
            $table->index('option_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answer_options');
        Schema::dropIfExists('answers');
        Schema::dropIfExists('responses');
    }
};
