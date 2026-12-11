<?php

namespace Database\Factories;

use App\Models\Game;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Game>
 */
class GameFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'White Elephant',
            'code' => Game::newCode(),
            'host_key' => Str::random(40),
            'status' => 'setup',
            'show_numbers' => false,
        ];
    }
}
