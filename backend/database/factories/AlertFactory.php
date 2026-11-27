<?php

namespace Database\Factories;

use App\Enums\AlertStatus;
use App\Models\Alert;
use App\Models\Workflow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alert>
 */
class AlertFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstFailedAt = now()->subMinutes(fake()->numberBetween(10, 120));

        return [
            'workflow_id' => Workflow::factory(),
            'status' => AlertStatus::Open,
            'failure_count' => 1,
            'last_error_message' => 'Request failed with status code 500',
            'first_failed_at' => $firstFailedAt,
            'last_failed_at' => $firstFailedAt,
            'notified_at' => null,
            'resolved_at' => null,
            'resolved_by' => null,
        ];
    }

    /**
     * Indicate that the alert has been resolved.
     */
    public function resolved(): static
    {
        return $this->state(fn (): array => [
            'status' => AlertStatus::Resolved,
            'resolved_at' => now(),
            'resolved_by' => 'auto',
        ]);
    }
}
