<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            // RESTRICT: пользователя, у которого есть записи журнала, удалить нельзя — журнал неизменяем
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 32);          // created / updated / deleted
            $table->string('entity_type', 64);     // Poll, Question, Category ...
            $table->unsignedBigInteger('entity_id');
            $table->string('ip_address', 45)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->dateTime('created_at');

            $table->index(['entity_type', 'entity_id']);
            $table->index('created_at');
        });

        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 64);
            $table->char('token_hash', 64)->unique(); // sha256, сам токен не хранится
            $table->dateTime('last_used_at')->nullable();
            $table->dateTime('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_tokens');
        Schema::dropIfExists('audit_logs');
    }
};
