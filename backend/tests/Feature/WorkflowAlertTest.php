<?php

namespace Tests\Feature;

use App\Enums\AlertStatus;
use App\Jobs\SendAlertNotification;
use App\Models\Alert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WorkflowAlertTest extends TestCase
{
    use RefreshDatabase;

    private int $executionCounter = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'monitor.token' => 'secret-token',
            'monitor.alerts.failure_threshold' => 2,
            'monitor.alerts.webhook_url' => 'https://hooks.example.test/alerts',
        ]);

        $this->travelTo(now()->startOfHour());
    }

    private function report(string $status, string $errorMessage = 'boom'): void
    {
        $this->travel(1)->minutes();

        $this->postJson(route('api.v1.webhooks.n8n'), [
            'workflow_id' => 'wf1',
            'workflow_name' => 'Billing',
            'execution_id' => (string) ++$this->executionCounter,
            'status' => $status,
            'error_message' => $errorMessage,
        ], ['X-Monitor-Token' => 'secret-token'])->assertSuccessful();
    }

    public function test_consecutive_failures_share_one_alert_and_notify_at_the_threshold(): void
    {
        Bus::fake();

        $this->report('error', 'first');
        Bus::assertNothingDispatched();

        $this->report('error', 'second');
        $this->report('error', 'third');

        $alert = Alert::query()->sole();
        $this->assertSame(AlertStatus::Open, $alert->status);
        $this->assertSame(3, $alert->failure_count);
        $this->assertSame('third', $alert->last_error_message);
        $this->assertNotNull($alert->notified_at);

        Bus::assertDispatchedAfterResponseTimes(SendAlertNotification::class, 1);
        Bus::assertDispatchedAfterResponse(
            SendAlertNotification::class,
            fn (SendAlertNotification $job): bool => $job->event === SendAlertNotification::Opened,
        );
    }

    public function test_a_success_resolves_the_alert_and_sends_a_recovery_message(): void
    {
        Bus::fake();

        $this->report('error');
        $this->report('error');
        $this->report('success');

        $alert = Alert::query()->sole();
        $this->assertSame(AlertStatus::Resolved, $alert->status);
        $this->assertSame('auto', $alert->resolved_by);

        Bus::assertDispatchedAfterResponse(
            SendAlertNotification::class,
            fn (SendAlertNotification $job): bool => $job->event === SendAlertNotification::Recovered,
        );

        $this->report('error');
        $this->assertSame(2, Alert::query()->count(), 'A new failure opens a fresh alert.');
    }

    public function test_recovery_before_the_threshold_does_not_notify(): void
    {
        Bus::fake();

        $this->report('error');
        $this->report('success');

        Bus::assertNothingDispatched();
        $this->assertSame(AlertStatus::Resolved, Alert::query()->sole()->status);
    }

    public function test_a_late_report_of_an_older_execution_does_not_change_the_alert(): void
    {
        Bus::fake();

        $this->report('error');

        $this->postJson(route('api.v1.webhooks.n8n'), [
            'workflow_id' => 'wf1',
            'workflow_name' => 'Billing',
            'execution_id' => 'old-one',
            'status' => 'success',
            'finished_at' => now()->subHour()->toIso8601String(),
        ], ['X-Monitor-Token' => 'secret-token'])->assertCreated();

        $this->assertSame(AlertStatus::Open, Alert::query()->sole()->status);
    }

    public function test_the_notification_job_posts_to_the_webhook(): void
    {
        Http::fake();

        $alert = Alert::factory()->create(['failure_count' => 3, 'last_error_message' => 'Rate limit']);

        (new SendAlertNotification($alert, SendAlertNotification::Opened))->handle();

        Http::assertSent(fn ($request): bool => $request->url() === 'https://hooks.example.test/alerts'
            && str_contains($request['text'], 'falhou 3x')
            && $request['content'] === $request['text']
            && $request['alert']['id'] === $alert->id);
    }

    public function test_an_alert_can_be_resolved_manually(): void
    {
        $alert = Alert::factory()->create();

        $this->patchJson(route('api.v1.alerts.resolve', $alert))
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonPath('data.resolved_by', 'manual');
    }
}
