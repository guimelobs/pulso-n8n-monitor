<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Execution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PruneExecutionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_removes_history_older_than_the_retention(): void
    {
        $recent = Execution::factory()->create(['finished_at' => now()->subDays(2)]);
        Execution::factory()->count(3)->create(['finished_at' => now()->subDays(40)]);
        Alert::factory()->resolved()->create(['resolved_at' => now()->subDays(40)]);
        $stillOpen = Alert::factory()->create(['first_failed_at' => now()->subDays(40)]);

        $this->artisan('monitor:prune', ['--days' => 30])
            ->expectsOutputToContain('Removed 3 executions and 1 resolved alerts')
            ->assertSuccessful();

        $this->assertModelExists($recent);
        $this->assertModelExists($stillOpen);
        $this->assertSame(1, Execution::query()->count());
    }
}
