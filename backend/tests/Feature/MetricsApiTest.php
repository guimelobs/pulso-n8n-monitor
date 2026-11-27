<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Execution;
use App\Models\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetricsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-27 12:30:00');
    }

    public function test_overview_summarizes_the_window_and_the_previous_one(): void
    {
        $workflow = Workflow::factory()->create();

        foreach ([100, 200, 300, 400, 500, 600, 700, 800, 900, 1000] as $index => $duration) {
            Execution::factory()->for($workflow)->create([
                'duration_ms' => $duration,
                'finished_at' => now()->subHours(1),
                'status' => $index < 2 ? 'error' : 'success',
            ]);
        }

        Execution::factory()->for($workflow)->failed()->create(['finished_at' => now()->subHours(30)]);
        Execution::factory()->create(['finished_at' => now()->subHours(30)]);
        Alert::factory()->create();

        $this->getJson(route('api.v1.metrics.overview', ['hours' => 24]))
            ->assertOk()
            ->assertJsonPath('data.current.total', 10)
            ->assertJsonPath('data.current.error', 2)
            ->assertJsonPath('data.current.success_rate', 80)
            ->assertJsonPath('data.current.avg_duration_ms', 550)
            ->assertJsonPath('data.current.p95_duration_ms', 1000)
            ->assertJsonPath('data.current.active_workflows', 1)
            ->assertJsonPath('data.previous.total', 2)
            ->assertJsonPath('data.previous.success_rate', 50)
            ->assertJsonPath('data.open_alerts', 1);
    }

    public function test_overview_handles_an_empty_window(): void
    {
        $this->getJson(route('api.v1.metrics.overview'))
            ->assertOk()
            ->assertJsonPath('data.current.total', 0)
            ->assertJsonPath('data.current.success_rate', null)
            ->assertJsonPath('data.current.p95_duration_ms', null);
    }

    public function test_timeline_groups_executions_into_buckets(): void
    {
        Execution::factory()->create(['finished_at' => '2026-11-27 11:05:00', 'duration_ms' => 100]);
        Execution::factory()->failed()->create(['finished_at' => '2026-11-27 11:55:00', 'duration_ms' => 300]);
        Execution::factory()->create(['finished_at' => '2026-11-27 12:10:00']);

        $response = $this->getJson(route('api.v1.metrics.timeline', ['hours' => 24]))
            ->assertOk()
            ->assertJsonPath('meta.bucket_minutes', 60);

        $points = collect($response->json('data'))->keyBy('bucket');

        $this->assertSame(['bucket' => '2026-11-27T11:00:00Z', 'success' => 1, 'error' => 1, 'avg_duration_ms' => 200], $points['2026-11-27T11:00:00Z']);
        $this->assertSame(1, $points['2026-11-27T12:00:00Z']['success']);
        $this->assertSame(0, $points['2026-11-27T10:00:00Z']['success']);
        $this->assertSame('2026-11-26T12:00:00Z', $points->keys()->first());
    }

    public function test_the_window_size_is_validated(): void
    {
        $this->getJson(route('api.v1.metrics.overview', ['hours' => 0]))->assertUnprocessable();
        $this->getJson(route('api.v1.metrics.timeline', ['hours' => 9999]))->assertUnprocessable();
    }
}
