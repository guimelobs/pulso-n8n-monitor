<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Execution;
use App\Models\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_workflows_include_window_stats_and_open_alert(): void
    {
        $healthy = Workflow::factory()->create(['name' => 'Healthy', 'last_execution_at' => now()->subMinutes(5)]);
        $broken = Workflow::factory()->create(['name' => 'Broken', 'last_execution_at' => now()->subMinute()]);

        Execution::factory()->for($healthy)->count(3)->create(['duration_ms' => 1000, 'finished_at' => now()->subHour()]);
        Execution::factory()->for($healthy)->failed()->create(['finished_at' => now()->subDays(3)]);
        Execution::factory()->for($broken)->failed()->count(2)->create(['finished_at' => now()->subHour()]);
        Alert::factory()->for($broken)->create();
        Alert::factory()->for($healthy)->resolved()->create();

        $this->getJson(route('api.v1.workflows.index', ['hours' => 24]))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Broken')
            ->assertJsonPath('data.0.success_rate', 0)
            ->assertJsonPath('data.0.open_alert.status', 'open')
            ->assertJsonPath('data.1.name', 'Healthy')
            ->assertJsonPath('data.1.executions', 3)
            ->assertJsonPath('data.1.failures', 0)
            ->assertJsonPath('data.1.success_rate', 100)
            ->assertJsonPath('data.1.avg_duration_ms', 1000)
            ->assertJsonPath('data.1.open_alert', null)
            ->assertJsonCount(4, 'data.1.recent')
            ->assertJsonPath('data.1.recent.0.status', 'error')
            ->assertJsonCount(2, 'data.0.recent');
    }

    public function test_executions_can_be_filtered_and_are_paginated(): void
    {
        $workflow = Workflow::factory()->create();
        Execution::factory()->for($workflow)->failed()->count(3)->create();
        Execution::factory()->for($workflow)->count(2)->create();
        Execution::factory()->failed()->create();

        $this->getJson(route('api.v1.executions.index', ['status' => 'error', 'workflow_id' => $workflow->id, 'per_page' => 2]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonMissingPath('data.0.payload');
    }

    public function test_execution_detail_includes_the_payload(): void
    {
        $execution = Execution::factory()->create(['payload' => ['order' => 123]]);

        $this->getJson(route('api.v1.executions.show', $execution))
            ->assertOk()
            ->assertJsonPath('data.payload.order', 123);
    }

    public function test_alerts_list_open_alerts_first(): void
    {
        Alert::factory()->resolved()->create(['last_failed_at' => now()]);
        $open = Alert::factory()->create(['last_failed_at' => now()->subDay()]);

        $this->getJson(route('api.v1.alerts.index'))
            ->assertOk()
            ->assertJsonPath('data.0.id', $open->id);

        $this->getJson(route('api.v1.alerts.index', ['status' => 'resolved']))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'resolved');
    }
}
