<?php

namespace Database\Factories;

use App\Domain\Syllabifier\Language;
use App\Models\Text;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Text>
 */
class TextFactory extends Factory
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
            'title' => fake()->sentence(3),
            'language' => fake()->randomElement(Language::cases()),
            'source' => fake()->paragraph(),
            'auto_syllabified' => null,
            'manual_overrides' => null,
        ];
    }

    /**
     * Indicate that the text is in Ukrainian.
     */
    public function ukrainian(): static
    {
        return $this->state(fn (array $attributes) => [
            'language' => Language::Ukrainian,
            'source' => 'Кіт сидить на даху.',
        ]);
    }

    /**
     * Indicate that the text is in English.
     */
    public function english(): static
    {
        return $this->state(fn (array $attributes) => [
            'language' => Language::English,
            'source' => 'The quick brown fox jumps over the lazy dog.',
        ]);
    }
}
