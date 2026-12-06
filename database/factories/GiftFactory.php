<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\Gift;
use App\Models\Player;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Gift>
 */
class GiftFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'game_id' => Game::factory(),
            'name' => fake()->words(2, true),
            'holder_id' => Player::factory(),
            'opened_by_id' => fn (array $attributes) => $attributes['holder_id'],
        ];
    }
}
