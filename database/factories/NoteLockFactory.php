<?php

namespace Database\Factories;

use App\Models\NoteLock;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<NoteLock>
 */
class NoteLockFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'note_id' => fake()->unique()->numberBetween(1, 10000000),
            'password_hash' => Hash::make('note-password'),
            'revision' => Str::uuid()->toString(),
        ];
    }
}
