<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('polls', function (Blueprint $table) {
            $table->id();
            // RESTRICT: категорию с опросами (в т.ч. удалёнными мягко) удалить нельзя
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('title', 255);
            $table->text('description');
            $table->enum('status', ['draft', 'published', 'closed'])->default('draft');
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('title');
            $table->index('created_at');
            $table->index('deleted_at');
            $table->index(['status', 'ends_at']);
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            // CASCADE: вопросы удаляются вместе с опросом (физически опросы не удаляются — только soft delete)
            $table->foreignId('poll_id')->constrained('polls')->cascadeOnDelete();
            $table->enum('type', ['single', 'multiple', 'scale', 'text']);
            $table->string('text', 255);
            $table->boolean('required')->default(true);
            $table->unsignedInteger('position');
            $table->unsignedTinyInteger('min_choices')->nullable();
            $table->unsignedTinyInteger('max_choices')->nullable();
            $table->unsignedTinyInteger('scale_max')->nullable();
            $table->timestamps();

            $table->index(['poll_id', 'position']);
        });

        Schema::create('options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->string('text', 128);
            $table->unsignedInteger('position');
            $table->timestamps();

            $table->index(['question_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('options');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('polls');
    }
};
