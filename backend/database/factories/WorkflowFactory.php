<?php

namespace Database\Factories;

use App\Models\Workflow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Workflow>
 */
class WorkflowFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'n8n_id' => fake()->unique()->bothify('??????##########'),
            'name' => fake()->randomElement(['Sync', 'Import', 'Notify', 'Backup', 'Report']).' '.fake()->words(2, true),
            'last_execution_at' => null,
        ];
    }
}
