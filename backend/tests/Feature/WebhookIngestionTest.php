<?php

namespace Tests\Feature;

use App\Enums\ExecutionStatus;
use App\Models\Execution;
use App\Models\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookIngestionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['monitor.token' => 'secret-token']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'workflow_id' => 'wf123',
            'workflow_name' => 'Sync CRM',
            'execution_id' => '9001',
            'status' => 'success',
            'mode' => 'trigger',
            'started_at' => '2026-11-27T10:00:00.000Z',
            'finished_at' => '2026-11-27T10:00:02.500Z',
        ], $overrides);
    }

    public function test_it_rejects_requests_without_a_valid_token(): void
    {
        $this->postJson(route('api.v1.webhooks.n8n'), $this->payload())->assertUnauthorized();

        $this->postJson(route('api.v1.webhooks.n8n'), $this->payload(), ['X-Monitor-Token' => 'wrong'])->assertUnauthorized();

        $this->assertDatabaseCount('executions', 0);
    }

    public function test_it_refuses_all_requests_when_no_token_is_configured(): void
    {
        config(['monitor.token' => null]);

        $this->postJson(route('api.v1.webhooks.n8n'), $this->payload(), ['X-Monitor-Token' => ''])->assertServiceUnavailable();
    }

    public function test_it_records_an_execution_and_creates_the_workflow(): void
    {
        $response = $this->postJson(route('api.v1.webhooks.n8n'), $this->payload(), ['X-Monitor-Token' => 'secret-token']);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'success')
            ->assertJsonPath('data.duration_ms', 2500)
            ->assertJsonPath('data.workflow.name', 'Sync CRM');

        $workflow = Workflow::query()->sole();
        $this->assertSame('wf123', $workflow->n8n_id);
        $this->assertSame('2026-11-27 10:00:02', $workflow->last_execution_at->format('Y-m-d H:i:s'));
    }

    public function test_reporting_the_same_execution_twice_is_idempotent(): void
    {
        $headers = ['X-Monitor-Token' => 'secret-token'];

        $this->postJson(route('api.v1.webhooks.n8n'), $this->payload(), $headers)->assertCreated();
        $this->postJson(route('api.v1.webhooks.n8n'), $this->payload(['workflow_name' => 'Sync CRM v2']), $headers)->assertOk();

        $this->assertDatabaseCount('executions', 1);
        $this->assertSame('Sync CRM v2', Workflow::query()->sole()->name);
    }

    public function test_it_accepts_the_minimal_error_trigger_payload(): void
    {
        $this->postJson(route('api.v1.webhooks.n8n'), [
            'workflow_id' => 42,
            'workflow_name' => 'Import orders',
            'execution_id' => '',
            'status' => 'error',
            'error_message' => 'ETIMEDOUT',
            'error_node' => 'HTTP Request',
        ], ['X-Monitor-Token' => 'secret-token'])->assertCreated();

        $execution = Execution::query()->sole();
        $this->assertSame(ExecutionStatus::Error, $execution->status);
        $this->assertStringStartsWith('auto-', $execution->n8n_execution_id);
        $this->assertNull($execution->duration_ms);
        $this->assertSame('42', $execution->workflow->n8n_id);
    }

    public function test_timestamps_with_an_offset_are_stored_in_utc(): void
    {
        $this->postJson(route('api.v1.webhooks.n8n'), $this->payload([
            'started_at' => '2026-11-27T08:56:00.000-03:00',
            'finished_at' => '2026-11-27T08:56:03.000-03:00',
        ]), ['X-Monitor-Token' => 'secret-token'])
            ->assertCreated()
            ->assertJsonPath('data.started_at', '2026-11-27T11:56:00Z')
            ->assertJsonPath('data.finished_at', '2026-11-27T11:56:03Z')
            ->assertJsonPath('data.duration_ms', 3000);

        $this->assertSame('2026-11-27 11:56:03', Execution::query()->sole()->getRawOriginal('finished_at'));
    }

    public function test_it_validates_the_payload(): void
    {
        $this->postJson(route('api.v1.webhooks.n8n'), [
            'status' => 'exploded',
            'started_at' => '2026-11-27T10:00:05Z',
            'finished_at' => '2026-11-27T10:00:00Z',
        ], ['X-Monitor-Token' => 'secret-token'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['workflow_id', 'workflow_name', 'status', 'finished_at']);
    }
}
