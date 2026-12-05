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
            'note_id' => function (array $attributes) {
                return \App\Models\Note::create(['id' => (string) Str::uuid(), 'user_id' => $attributes['user_id'], 'title' => 'Private note', 'content' => '', 'version' => 1])->id;
            },
            'password_hash' => Hash::make('note-password'),
            'revision' => Str::uuid()->toString(),
        ];
    }
}
