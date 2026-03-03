<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Call>
 */
class CallFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'notes' => fake()->optional()->paragraph(),
            'stage' => fake()->randomElement(['Open', 'In Progress', 'Closed']),
        ];
    }

    public function draft(): static
    {
        return $this->state(['stage' => 'Draft']);
    }

    public function archived(): static
    {
        return $this->state(['stage' => 'Archived']);
    }
}
