<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\Poll;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Poll>
 */
class PollFactory extends Factory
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
            'question' => 'Should we show everyone\'s numbers?',
            'options' => ['Yes', 'No'],
            'show_on_display' => false,
        ];
    }

    public function onDisplay(): static
    {
        return $this->state(['show_on_display' => true]);
    }
}
