<?php

namespace Database\Factories;

use App\Models\Call;
use App\Models\ResolutionType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\WorkTask>
 */
class WorkTaskFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'call_id' => Call::factory(),
            'resolution_type_id' => ResolutionType::factory(),
            'work_started_at' => fake()->optional()->dateTimeBetween('-30 days', 'now'),
            'work_completed_at' => fake()->optional()->dateTimeBetween('now', '+30 days'),
        ];
    }

    public function unresolved(): static
    {
        return $this->state(['resolution_type_id' => null]);
    }
}
