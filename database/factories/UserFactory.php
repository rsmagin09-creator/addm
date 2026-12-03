<?php

namespace Database\Factories;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'login' => fake()->unique()->userName(),
            'name' => fake()->name(),
            'password' => 'password',
            'role' => UserRole::Admin,
        ];
    }

    public function analyst(): static
    {
        return $this->state(['role' => UserRole::Analyst]);
    }
}
