<?php

namespace Database\Factories;

use App\Enums\ExecutionStatus;
use App\Models\Execution;
use App\Models\Workflow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Execution>
 */
class ExecutionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $durationMs = fake()->numberBetween(150, 8000);
        $finishedAt = now()->subMinutes(fake()->numberBetween(1, 600));

        return [
            'workflow_id' => Workflow::factory(),
            'n8n_execution_id' => (string) fake()->unique()->numberBetween(1, 9_999_999),
            'status' => ExecutionStatus::Success,
            'mode' => fake()->randomElement(['trigger', 'webhook', 'manual']),
            'started_at' => $finishedAt->copy()->subMilliseconds($durationMs),
            'finished_at' => $finishedAt,
            'duration_ms' => $durationMs,
            'error_message' => null,
            'error_node' => null,
            'payload' => null,
        ];
    }

    /**
     * Indicate that the execution failed.
     */
    public function failed(?string $message = null): static
    {
        return $this->state(fn (): array => [
            'status' => ExecutionStatus::Error,
            'error_message' => $message ?? fake()->randomElement([
                'Request failed with status code 500',
                'ETIMEDOUT: connection timed out',
                'The resource you are requesting could not be found',
            ]),
            'error_node' => fake()->randomElement(['HTTP Request', 'Postgres', 'Code']),
        ]);
    }
}
